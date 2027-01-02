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
 *     list: [{id,label,type,required,active}] where type is one of
 *     FIELD_TYPES (متن/متن بلند/عدد/موبایل/ایمیل/لینک/تصویر) — the seller
 *     panel validates each answer by its type (v0.85.0).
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

    /** Icon (x-icon name) per fixed personal field — admin settings card. */
    public const PERSONAL_FIELD_ICONS = [
        'first_name' => 'user',
        'last_name' => 'users',
        'national_code' => 'qr-code',
        'birth_date' => 'calendar',
    ];

    /* ── v0.95.0 — «عکس سلفی با کارت ملی» ──────────────────────────
     *
     * Owner: «میخوام یک مورد دیگه به مدارک و مجوزها اضافه کنی و به صورت
     * پیشفرض در لیست دریافت مدارک و مجوزها (احراز هویت فروشنده) باشد،
     * و قابلیت نمایش و عدم نمایش و اجباری بودن و نبودن را دارا باشه».
     *
     * The field is a DEFAULT ROW of the admin-built document list: it is
     * merged into documentFields() whenever the stored JSON lacks it, so
     * fresh AND existing installs get it without a migration. The admin
     * toggles its نمایش (active) / اجباری (required) like any other row —
     * only the row itself cannot be deleted (it re-merges on next read).
     * Default required = FALSE: an APPROVED seller is read-only and could
     * otherwise never satisfy a newly-required document again.
     *
     * The seller panel shows a clickable «راهنمای گرفتن عکس سلفی را حتما
     * بخوانید» banner above the upload of THIS field; the guide text is
     * admin-editable (selfieGuideText / shops.selfie_guide_text) and
     * falls back to SELFIE_GUIDE_DEFAULT when the setting is empty. */
    public const SELFIE_FIELD_ID = 'selfie_card';

    public const SELFIE_FIELD_LABEL = 'عکس سلفی با کارت ملی';

    /** Default row of the document list (visible, optional). */
    public const SELFIE_FIELD_DEFAULT = [
        'id' => self::SELFIE_FIELD_ID,
        'label' => self::SELFIE_FIELD_LABEL,
        'type' => 'image',
        'required' => false,
        'active' => true,
    ];

    /** Setting key of the admin-editable guide text. */
    public const SELFIE_GUIDE_SETTING = 'shops.selfie_guide_text';

    /** Public asset shown inside the guide modal (the owner's illustration). */
    public const SELFIE_GUIDE_IMAGE = '/images/guide/selfie-card.jpg';

    /** The default guide text — adapted for Mallona (was copied from another site). */
    public const SELFIE_GUIDE_DEFAULT = <<<'TXT'
    نکات مهم جهت تهیهٔ عکس احراز هویت:

    - کارت ملی خود را به‌گونه‌ای در دست بگیرید که مشخصات آن کاملاً واضح و خوانا باشد.
    - متن زیر باید به‌صورت دست‌نویس روی کاغذ نوشته شود و نام کامل به‌همراه تاریخ و امضا به‌صورت واضح در زیر آن قید شود:

    «ضمن مطالعه و تأیید قوانین استفاده از خدمات مالونا، مدارک به‌جهت احراز هویت در این سایت ارسال گردیده است. همچنین متعهد می‌شوم حساب کاربری و مدارک خود را در اختیار اشخاص غیر قرار ندهم.»

    نام و نام خانوادگی:
    تاریخ:
    امضا:

    سایر نکات مهم:

    - از نوشتن متن با ماژیک خودداری کنید.
    - مدارک باید کاملاً خوانا و واضح باشند؛ عکس‌های تار و ناخوانا تأیید نمی‌شوند.
    - تصاویر نباید به‌صورت آینه‌ای یا معکوس باشند.
    - کارت ملی را روی فرم تعهد نچسبانید.
    - رعایت حجاب اسلامی برای بانوان الزامی است.
    TXT;

    /**
     * Admin-selectable document field types — each maps to a distinct
     * validation on the seller panel (v0.85.0: «تایپ هارو بیشتر کن که بر
     * اساس تایپ در پنل فروشنده بتونیم اعتبار سنجی کنیم»).
     */
    public const FIELD_TYPES = [
        'text' => 'متن',
        'textarea' => 'متن بلند',
        'number' => 'عدد',
        'mobile' => 'شماره موبایل',
        'email' => 'ایمیل',
        'url' => 'لینک اینترنتی',
        'image' => 'تصویر (مدرک)',
    ];

    /** Types answered as TEXT (value column) — everything except image. */
    public const VALUE_TYPES = ['text', 'textarea', 'number', 'mobile', 'email', 'url'];

    /** Types rendered LTR (latin) in panels and never digit-fa'd. */
    public const LTR_TYPES = ['mobile', 'email', 'url'];

    /** Persian/Arabic digit map — digit conversion WITHOUT stripping letters (Fmt::toLatin strips!). */
    private const DIGIT_MAP = [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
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

        // v0.95.0 — «عکس سلفی با کارت ملی» is a DEFAULT member of the list:
        // whenever the stored JSON does not carry it (a PRE-0.95 install or
        // an emptied list), the default row is appended. The check happens
        // on the RAW stored rows — before the onlyActive filter — so a
        // deactivated selfie stays deactivated for the seller form and is
        // never resurrected there (only the admin view sees it, to re-enable).
        $selfieStored = false;

        foreach ($stored as $row) {
            if (is_array($row)
                && isset($row['id'])
                && trim((string) $row['id']) === self::SELFIE_FIELD_ID
                && isset($row['label'])
                && trim((string) $row['label']) !== '') {
                $selfieStored = true;

                break;
            }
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

        // the default selfie row joins ONLY when nothing stored it — and,
        // for the seller form (onlyActive), only while its default state is
        // an active one (a stored-but-deactivated selfie never resurrects)
        if (! $selfieStored && (! $onlyActive || self::SELFIE_FIELD_DEFAULT['active'])) {
            $out[] = self::SELFIE_FIELD_DEFAULT;
        }

        return $out;
    }

    /**
     * The guide text of the «عکس سلفی با کارت ملی» banner — the admin's
     * stored text when non-empty, otherwise SELFIE_GUIDE_DEFAULT.
     */
    public static function selfieGuideText(): string
    {
        $stored = Setting::get(self::SELFIE_GUIDE_SETTING, null);

        if (is_string($stored) && trim($stored) !== '') {
            return trim($stored);
        }

        return self::SELFIE_GUIDE_DEFAULT;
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

    /* ───────────────── per-type answer validation (v0.85.0) ───────────────── */

    /**
     * Laravel rule-set for one document answer of the given type — the
     * single source the seller panel validates against («بر اساس تایپ
     * اعتبار سنجی کنیم»). Closures carry the field label for honest
     * Persian error messages.
     *
     * @return array<int, string|\Closure>
     */
    public static function valueRulesFor(string $type, ?string $label = null): array
    {
        $name = $label !== null && $label !== '' ? '«'.$label.'»' : 'این فیلد';

        return match ($type) {
            'textarea' => ['nullable', 'string', 'max:450'],
            'number' => [
                'nullable', 'string', 'max:20',
                static function (string $attribute, mixed $value, \Closure $fail) use ($name): void {
                    $raw = trim((string) $value);

                    if ($raw === '') {
                        return;
                    }

                    // جداکننده‌های رایج حذف، سپس باید «فقط رقم» (فارسی/عربی/لاتین) بماند —
                    // حروف و نمادهای دیگر هرگز پذیرفته نمی‌شوند.
                    $compact = preg_replace('/[\s\-.،٬,]/u', '', $raw);

                    if ($compact !== '' && $compact !== null && ! preg_match('/^[0-9\x{06F0}-\x{06F9}\x{0660}-\x{0669}]+$/u', $compact)) {
                        $fail($name.' باید فقط عدد باشد (ارقام فارسی هم قابل قبول است).');
                    }
                },
            ],
            'mobile' => [
                'nullable', 'string', 'max:20',
                static function (string $attribute, mixed $value, \Closure $fail) use ($name): void {
                    if (trim((string) $value) !== '' && self::normalizeMobile((string) $value) === null) {
                        $fail($name.' باید شمارهٔ موبایل معتبر باشد — مثل ۰۹۱۲۳۴۵۶۷۸۹.');
                    }
                },
            ],
            'email' => ['nullable', 'string', 'email:filter', 'max:190'],
            'url' => [
                'nullable', 'string', 'max:450',
                static function (string $attribute, mixed $value, \Closure $fail) use ($name): void {
                    if (trim((string) $value) !== '' && self::urlWithScheme((string) $value) === null) {
                        $fail($name.' باید آدرس اینترنتی معتبر باشد — مثل instagram.com/myshop.');
                    }
                },
            ],
            default => ['nullable', 'string', 'max:200'], // text
        };
    }

    /**
     * Per-rule error messages for one answer type — keyed by RULE NAME
     * (max/email/…); the caller prefixes the field's attribute path.
     *
     * @return array<string, string>
     */
    public static function valueMessagesFor(string $type, string $label): array
    {
        $q = '«'.$label.'»';

        return match ($type) {
            'textarea' => ['max' => $q.' حداکثر ۴۵۰ کاراکتر است.'],
            'number' => ['max' => $q.' حداکثر ۲۰ رقم است.'],
            'mobile' => ['max' => $q.' حداکثر ۲۰ رقم است.'],
            'email' => [
                'max' => $q.' حداکثر ۱۹۰ کاراکتر است.',
                'email' => $q.' باید یک ایمیل معتبر باشد (مثلاً name@example.com).',
            ],
            'url' => ['max' => $q.' حداکثر ۴۵۰ کاراکتر است.'],
            'text' => ['max' => $q.' حداکثر ۲۰۰ کاراکتر است.'],
            default => [],
        };
    }

    /**
     * Persist-form of one answer, per its type: latin digits for number,
     * canonical 0-prefixed mobile, trimmed text otherwise (called AFTER
     * validation, so an invalid mobile can never reach here silently —
     * it degrades to '' and the row is dropped).
     */
    public static function normalizeValueFor(string $type, ?string $raw): string
    {
        $raw = (string) $raw;

        return match ($type) {
            'number' => Fmt::toLatin(trim($raw)),
            'mobile' => (string) self::normalizeMobile($raw),
            default => trim($raw),
        };
    }

    /** Storage cap per type — the value column is varchar(500). */
    public static function valueCapFor(string $type): int
    {
        return match ($type) {
            'text' => 200,
            'number' => 20,
            'mobile' => 15,
            'email' => 190,
            default => 450, // textarea + url
        };
    }

    /**
     * Canonical 0-prefixed form of an Iranian mobile — accepts Persian
     * digits, +98 / 0098 / bare-98 prefixes, spaces, dashes and brackets:
     * «+98 912 345 6789» → 09123456789. Null when it is not a mobile.
     * Only DIGITS are converted (never letter-stripping) — a letter
     * anywhere makes it invalid.
     */
    public static function normalizeMobile(?string $raw): ?string
    {
        $v = strtr((string) $raw, self::DIGIT_MAP);
        $v = preg_replace('/[\s\-().]/', '', $v);
        $v = preg_replace('/^(?:\+|00)?98/', '', $v);

        if ($v !== '' && ! str_starts_with($v, '0')) {
            $v = '0'.$v;
        }

        return preg_match('/^09\d{9}$/', $v) ? $v : null;
    }

    /** URL with a scheme prepended when the seller typed it bare. */
    public static function urlWithScheme(?string $url): ?string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return null;
        }

        if (! preg_match('#^https?://#i', $url)) {
            $url = 'https://'.$url;
        }

        return filter_var($url, FILTER_VALIDATE_URL) !== false ? $url : null;
    }

    /** Icon (x-icon name) per document type — admin review + seller form. */
    public static function typeIcon(string $type): string
    {
        return match ($type) {
            'textarea' => 'list',
            'number' => 'hash',
            'mobile' => 'smartphone',
            'email' => 'mail',
            'url' => 'external-link',
            'image' => 'image',
            default => 'file-text', // text
        };
    }

    /** One-line hint under each seller answer input, per type. */
    public static function typeHint(string $type): string
    {
        return match ($type) {
            'text' => 'حداکثر ۲۰۰ کاراکتر',
            'textarea' => 'حداکثر ۴۵۰ کاراکتر',
            'number' => 'فقط رقم (حداکثر ۲۰ رقم) — ارقام فارسی هم قابل قبول است',
            'mobile' => '۱۱ رقم و با ۰۹ شروع می‌شود — ارقام فارسی و ۹۸+ هم قابل قبول است',
            'email' => 'مثلاً name@example.com',
            'url' => 'با یا بدون https:// — مثل instagram.com/myshop',
            default => '',
        };
    }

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
