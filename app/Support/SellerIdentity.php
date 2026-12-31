<?php

namespace App\Support;

use App\Models\Seller;
use App\Models\SellerVerification;
use App\Models\SellerVerificationFile;
use App\Models\Setting;

/**
 * v0.84.0 — «احراز هویت فروشنده» — the single source of the admin-defined
 * schema and the completeness rules.
 *
 * The OWNER asks «از یک راهی فروشنده را تایید کنم … فقط بتونیم از پنل
 * مدیریت شخصی سازی کنم» — so the whole schema is settings-driven:
 *
 *   shops.verification_enabled  (boolean) — master switch. When OFF nothing
 *     renders anywhere (no checklist step, no profile page entry, no badge).
 *   shops.verification_personal (json) — which of the 4 fixed personal
 *     fields are REQUIRED: {first_name,last_name,national_code,birth_date}.
 *     All four are always visible on the page; only requiredness is set here.
 *   shops.verification_documents (json) — the admin-built document/license
 *     list: [{id,label,type:text|number|image,required,active}].
 *
 * Completeness = every REQUIRED personal field answered + every ACTIVE
 * required document field answered (text/number non-empty, image has a
 * stored file). Optional fields never block.
 */
final class SellerIdentity
{
    /** The 4 fixed personal fields (labels) — always on the page. */
    public const PERSONAL_FIELDS = [
        'first_name' => 'نام',
        'last_name' => 'نام خانوادگی',
        'national_code' => 'کد ملی',
        'birth_date' => 'تاریخ تولد',
    ];

    /** Required-by-default map (تاریخ تولد optional). */
    public const PERSONAL_DEFAULTS = [
        'first_name' => true,
        'last_name' => true,
        'national_code' => true,
        'birth_date' => false,
    ];

    /** Admin-selectable document field types. */
    public const FIELD_TYPES = [
        'text' => 'متن',
        'number' => 'عدد',
        'image' => 'تصویر (مدرک)',
    ];

    /* ───────────────────────── schema ───────────────────────── */

    /** Master switch — «دریافت مدارک و مجوزها» in تنظیمات فروشگاه‌ها. */
    public static function enabled(): bool
    {
        return (bool) Setting::get('shops.verification_enabled', false);
    }

    /**
     * Personal requiredness — stored json merged over the defaults, so a
     * missing/partial/corrupt row degrades to the sensible defaults.
     *
     * @return array<string, bool> key => required
     */
    public static function personalRequired(): array
    {
        $stored = Setting::get('shops.verification_personal', null);
        $out = self::PERSONAL_DEFAULTS;

        if (is_array($stored)) {
            foreach ($out as $key => $default) {
                if (array_key_exists($key, $stored)) {
                    $out[$key] = (bool) $stored[$key];
                }
            }
        }

        return $out;
    }

    /**
     * The admin-built document fields, sanitized. Invalid rows (no id, no
     * label, unknown type) are dropped; unknown keys ignored — a corrupt
     * setting can never 500 the seller panel.
     *
     * @param  bool  $onlyActive  keep only active fields (the seller form
     *                            uses active-only; the admin review shows all)
     * @return array<int, array{id: string, label: string, type: string, required: bool, active: bool}>
     */
    public static function documentFields(bool $onlyActive = false): array
    {
        $stored = Setting::get('shops.verification_documents', []);

        if (! is_array($stored)) {
            return [];
        }

        $out = [];

        foreach ($stored as $row) {
            if (! is_array($row)) {
                continue;
            }

            $id = isset($row['id']) ? trim((string) $row['id']) : '';
            $label = isset($row['label']) ? trim((string) $row['label']) : '';
            $type = isset($row['type']) ? (string) $row['type'] : 'text';

            if ($id === '' || $label === '' || ! isset(self::FIELD_TYPES[$type])) {
                continue;
            }

            $field = [
                'id' => $id,
                'label' => $label,
                'type' => $type,
                'required' => (bool) ($row['required'] ?? false),
                'active' => (bool) ($row['active'] ?? true),
            ];

            if ($onlyActive && ! $field['active']) {
                continue;
            }

            $out[] = $field;
        }

        return $out;
    }

    /* ───────────────────────── answers ───────────────────────── */

    /** The seller's verification row (null = never opened the page). */
    public static function forSeller(int $sellerId): ?SellerVerification
    {
        return SellerVerification::query()->where('seller_id', $sellerId)->first();
    }

    /** One row per seller — created lazily when the seller opens the page. */
    public static function ensureForSeller(Seller $seller): SellerVerification
    {
        return SellerVerification::query()->firstOrCreate(['seller_id' => $seller->id]);
    }

    /**
     * Personal answers as key => present (non-empty). National code counts
     * as present only when it is a VALID 10-digit code; a broken/garbage
     * value would otherwise satisfy the checklist while the page itself
     * rejects the submit.
     */
    private static function personalPresent(SellerVerification $verification): array
    {
        return [
            'first_name' => trim((string) $verification->first_name) !== '',
            'last_name' => trim((string) $verification->last_name) !== '',
            'national_code' => $verification->national_code !== null
                && self::isValidNationalCode($verification->national_code),
            'birth_date' => $verification->birth_date !== null,
        ];
    }

    /** The document answer row of one field (null = never answered). */
    public static function answerFor(SellerVerification $verification, string $fieldId): ?SellerVerificationFile
    {
        if ($verification->relationLoaded('files')) {
            return $verification->files->firstWhere('field_id', $fieldId);
        }

        return SellerVerificationFile::query()
            ->where('seller_verification_id', $verification->id)
            ->where('field_id', $fieldId)
            ->first();
    }

    /** Is this document field answered? (text/number non-empty · image has file) */
    public static function answerPresent(SellerVerificationFile $answer): bool
    {
        if ($answer->type === 'image') {
            return $answer->file_path !== null && $answer->file_path !== '';
        }

        return trim((string) $answer->value) !== '';
    }

    /**
     * Labels of every REQUIRED item still missing — the honest «چه چیز کم است»
     * list for the submit guard, the checklist step and the page banner.
     *
     * @return array<string> فارسی لیبل‌ها
     */
    public static function missingRequired(SellerVerification $verification): array
    {
        $missing = [];

        $required = self::personalRequired();
        $present = self::personalPresent($verification);

        foreach (self::PERSONAL_FIELDS as $key => $label) {
            if ($required[$key] && ! $present[$key]) {
                $missing[] = $label;
            }
        }

        foreach (self::documentFields(onlyActive: true) as $field) {
            if (! $field['required']) {
                continue;
            }

            $answer = self::answerFor($verification, $field['id']);

            if ($answer === null || ! self::answerPresent($answer)) {
                $missing[] = $field['label'];
            }
        }

        return $missing;
    }

    /** Every required item answered? (data-only — status lives on the row) */
    public static function isComplete(SellerVerification $verification): bool
    {
        return self::missingRequired($verification) === [];
    }

    /**
     * The «تکمیل پروفایل» onboarding step is done when the profile carries
     * no missing required item AND is not sitting in the rejected state
     * (a rejection means the seller must come back and fix it).
     */
    public static function checklistDone(int $sellerId): bool
    {
        $verification = self::forSeller($sellerId);

        if ($verification === null) {
            return false;
        }

        if ($verification->status === SellerVerification::STATUS_REJECTED) {
            return false;
        }

        return self::isComplete($verification);
    }

    /** Drop the seller-home checklist memo (same contract as the other steps). */
    public static function flushOnboarding(?int $sellerId): void
    {
        SellerOnboarding::flush($sellerId);
    }

    /* ───────────────────────── validation ───────────────────────── */

    /**
     * Iranian national ID (کد ملی) — exactly 10 latin digits + the official
     * positional checksum (ده رقم، رقم آخر = باقیماندهٔ ضرب‌های 10..2 mod 11).
     * Accepts Persian/Arabic digit input (FaNorm-style normalization).
     */
    public static function isValidNationalCode(string $code): bool
    {
        $code = Fmt::toLatin($code);

        if (! preg_match('/^\d{10}$/', $code)) {
            return false;
        }

        // همهٔ ارقام یکسان نیستند (۰۰۰۰۰۰۰۰۰۰ … الگوهای تکراری باطل‌اند).
        if (preg_match('/^(\d)\1{9}$/', $code)) {
            return false;
        }

        $sum = 0;

        for ($i = 0; $i < 9; $i++) {
            $sum += ((int) $code[$i]) * (10 - $i);
        }

        $remainder = $sum % 11;
        $check = (int) $code[9];

        return $remainder < 2 ? $check === $remainder : $check === 11 - $remainder;
    }

    /** Normalized latin-digit form of a national code input (or null). */
    public static function normalizeNationalCode(?string $code): ?string
    {
        $code = Fmt::toLatin((string) $code);

        return preg_match('/^\d{10}$/', $code) ? $code : null;
    }
}
