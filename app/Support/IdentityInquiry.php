<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;

/**
 * v0.86.0 — «استعلام‌ها» — the identity INQUIRY layer of the seller
 * verification («احراز هویت شاهکار»: does the mobile number belong to the
 * same person as the national ID?).
 *
 * Owner request: «وقتی کد ملی را وارد میکند، کد ملی باید استعلام شود که
 * با شماره موبایل مطلقاً به یک نفر هست یا خیر … یک پرووایدر به اسم شاهراه
 * اضافه کن» — the whole thing is admin-driven from
 * «تنظیمات فروشگاه‌ها → استعلام‌ها»:
 *
 *   shops.inquiry_enabled        (boolean) — the master switch. When OFF
 *     nothing anywhere calls a paid API (استعلام‌ها هزینه‌بردار هستند).
 *   shops.inquiry_provider       (text)    — which provider; only
 *     'shahrah' exists for now (const PROVIDERS drives the admin select).
 *   shops.inquiry_shahrah_key    (text)    — the provider's API key.
 *   shops.inquiry_shahrah_url    (text)    — optional endpoint override;
 *     empty = the provider's documented default.
 *
 * Shahrah (shahrah.dev, marketplace listing «احراز هویت شاهکار / matching»
 * — technical docs): GET {endpoint}?nationalCode=…&mobileNumber=… with
 * `Authorization: Bearer <key>` → {"matched": true|false} — true means the
 * mobile number is registered to the holder of the national code.
 *
 * Every call costs money, so the CALLER (IdentityPage::save) only fires
 * this when the seller's national code is present, still unlocked and the
 * seller has a phone — a matched result permanently locks the code (and
 * a locked code never triggers another inquiry until the admin unlocks it
 * after a support ticket).
 */
final class IdentityInquiry
{
    /** Admin-selectable providers — one for now, the select grows per need. */
    public const PROVIDERS = [
        'shahrah' => 'شاهراه (شاهکار)',
    ];

    /** Documented default of the shahrah matching service. */
    public const SHAHRAH_ENDPOINT = 'https://napi.jibit.ir/ide/v1/services/matching';

    /** Seconds before the paid call is abandoned (owner asked for honest UX, the provider lists ~1.6s avg). */
    public const TIMEOUT = 20;

    /** Is the inquiry feature switched ON in the admin panel? (credentials not checked) */
    public static function enabled(): bool
    {
        return (bool) Setting::get('shops.inquiry_enabled', false);
    }

    /** Selected provider key ('shahrah'), or 'shahrah' when unset/corrupt. */
    public static function provider(): string
    {
        $provider = (string) Setting::get('shops.inquiry_provider', 'shahrah');

        return isset(self::PROVIDERS[$provider]) ? $provider : 'shahrah';
    }

    /** The provider's API key (stored in settings by the admin). */
    public static function apiKey(): string
    {
        return trim((string) Setting::get('shops.inquiry_shahrah_key', ''));
    }

    /** Endpoint override or the provider default. */
    public static function endpoint(): string
    {
        $custom = trim((string) Setting::get('shops.inquiry_shahrah_url', ''));

        return $custom !== '' ? $custom : self::SHAHRAH_ENDPOINT;
    }

    /** Fully usable? (switch ON *and* the key the admin must paste is present) */
    public static function active(): bool
    {
        return self::enabled() && self::apiKey() !== '';
    }

    /**
     * One paid matching call — «کد ملی و شماره موبایل مطلقاً به یک نفر
     * هستند یا خیر». NEVER called speculatively: the seller panel runs it
     * only for a valid, unlocked, changed-or-unverified national code.
     *
     * @param  string  $nationalCode  10 latin digits (caller normalizes)
     * @param  string  $mobile  0-prefixed 11 digits (caller normalizes)
     * @return array{ok: bool, matched: bool|null, message: string}
     *                                                              ok=true  → a definitive answer is in `matched`
     *                                                              ok=false → the service answered nothing usable (message is the
     *                                                              honest Persian reason; the caller saves WITHOUT
     *                                                              locking and without blocking the draft).
     */
    public static function match(string $nationalCode, string $mobile): array
    {
        $key = self::apiKey();

        if ($key === '') {
            return [
                'ok' => false,
                'matched' => null,
                'message' => 'کلید API سرویس استعلام تنظیم نشده است — از تنظیمات فروشگاه‌ها تکمیل کنید.',
            ];
        }

        $code = (string) SellerIdentity::normalizeNationalCode($nationalCode);
        $phone = (string) SellerIdentity::normalizeMobile($mobile);

        if ($code === '' || $phone === '') {
            return [
                'ok' => false,
                'matched' => null,
                'message' => 'کد ملی یا شمارهٔ موبایل برای استعلام معتبر نیست.',
            ];
        }

        try {
            $response = Http::withToken($key)
                ->acceptJson()
                ->timeout(self::TIMEOUT)
                ->get(self::endpoint(), [
                    'nationalCode' => $code,
                    'mobileNumber' => $phone,
                ]);
        } catch (\Throwable) {
            return [
                'ok' => false,
                'matched' => null,
                'message' => 'سرویس استعلام موقتاً در دسترس نیست — بعداً دوباره ذخیره کنید.',
            ];
        }

        if ($response->status() === 401 || $response->status() === 403) {
            return [
                'ok' => false,
                'matched' => null,
                'message' => 'کلید API سرویس استعلام نامعتبر است یا دسترسی ندارد.',
            ];
        }

        if ($response->status() === 429) {
            return [
                'ok' => false,
                'matched' => null,
                'message' => 'محدودیت تعداد درخواست‌های استعلام — کمی بعد دوباره ذخیره کنید.',
            ];
        }

        if (! $response->successful()) {
            return [
                'ok' => false,
                'matched' => null,
                'message' => 'سرویس استعلام پاسخ ناموفق داد (کد '.$response->status().').',
            ];
        }

        $matched = $response->json('matched');

        if (! is_bool($matched)) {
            $matched = $response->json('data.matched');
        }

        if (! is_bool($matched)) {
            return [
                'ok' => false,
                'matched' => null,
                'message' => 'پاسخ سرویس استعلام قابل تفسیر نبود.',
            ];
        }

        return ['ok' => true, 'matched' => $matched, 'message' => ''];
    }
}
