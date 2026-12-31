<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * v0.87.0 — «استعلام‌ها» — the paid INQUIRY layer of seller verification,
 * rebuilt as a SERVICE registry (owner request: «سرویس دهنده های استعلام رو
 * محدود نکن فقط به شاهکار، در قسمت اطلاعات فروشنده سرویس شاهکار (کدملی و
 * شماره موبایل) برسی و در قسمت کارت ها زمانی که کارت جدید اضافه میشه باید
 * هر سرویس بررسی کارت و کدملی بررسی بشه که متعلق به فروشنده باشه»):
 *
 *   SERVICE_SHAHKAR — «شاهکار»: does the MOBILE belong to the national code?
 *     (used by «اطلاعات شخصی» — a match permanently locks the code)
 *   SERVICE_CARD — «تطبیق کارت و کد ملی»: does the BANK CARD belong to the
 *     seller? (used when a new bank card is added — a match stamps
 *     bank_cards.card_verified_at)
 *
 * Each service is configured SEPARATELY from «تنظیمات فروشگاه‌ها →
 * استعلام‌ها»: its own enable switch, provider select, API key and optional
 * endpoint override. The provider registry is extensible — adding a
 * provider is one PROVIDERS entry + one call branch, nothing hard-coded
 * anywhere else.
 *
 * Providers (both are listings on the شاهراه marketplace, shahrah.dev):
 *
 *   nirweb-zohal — «نیر وب» riding the Zohal gateway (service.zohal.io):
 *     POST …/inquiry/shahkar                    {mobile, national_code}
 *     POST …/inquiry/check_card_with_national_code  {card_number, national_code, birth_date}
 *     → envelope {"response_body":{"data":{…},"message","error_code"},"result"}
 *       with the answer boolean in the `matched` field. RESPONDS FROM ANY
 *       HOST (verified: answers 401-JSON from foreign IPs in ~1.3s) — this
 *       is the provider to use when the site is hosted abroad.
 *
 *   shahrah-jibit — «احرازپلاس» riding Jibit directly (napi.jibit.ir):
 *     GET /ide/v1/services/matching?nationalCode=…&mobileNumber=…
 *     → {"matched": true|false}. ⚠️ Jibit DROPS every TCP connection from
 *     foreign IPs (verified 1405/10: timeout from DE/FI datacenters, always
 *     answers from Iranian ones) — on a foreign host this provider always
 *     reports «سرویس موقتاً در دسترس نیست». Kept for Iranian hosting.
 *
 * Legacy compatibility: v0.86.0 stored provider 'shahrah' — normalized to
 * 'shahrah-jibit'; the shahkar credentials keep their historic setting
 * keys (shops.inquiry_shahrah_key / _url) so the key the owner already
 * pasted keeps working after the upgrade.
 */
final class IdentityInquiry
{
    /* ───────────────────────── services ───────────────────────── */

    public const SERVICE_SHAHKAR = 'shahkar';

    public const SERVICE_CARD = 'card';

    public const SERVICES = [
        self::SERVICE_SHAHKAR => 'شاهکار (تطبیق کد ملی و شمارهٔ موبایل)',
        self::SERVICE_CARD => 'تطبیق کارت بانکی و کد ملی',
    ];

    /* ───────────────────────── providers ───────────────────────── */

    /** provider key => registry entry. Extensible — one entry + one call branch. */
    public const PROVIDERS = [
        'nirweb-zohal' => [
            'label' => 'نیر وب (زیرساخت زحل)',
            'services' => [self::SERVICE_SHAHKAR, self::SERVICE_CARD],
            'hint' => 'گیت‌وی زحل — از سرورهای خارج از ایران هم پاسخ می‌دهد؛ برای هاست خارجی پیشنهاد می‌شود.',
            'docs' => 'shahrah.dev/marketplace/nirweb/shahkar · shahrah.dev/marketplace/nirweb/card-national',
        ],
        'shahrah-jibit' => [
            'label' => 'شاهراه — احرازپلاس (زیرساخت جیبیت)',
            'services' => [self::SERVICE_SHAHKAR],
            'hint' => 'جیبیت فقط از سرورهای داخل ایران پاسخ می‌دهد؛ روی هاست خارج اتصال برقرار نمی‌شود.',
            'docs' => 'shahrah.dev/marketplace/ehraz-plus/matching',
        ],
    ];

    /** Historic keys the v0.86.0 panel wrote — mapped forward. */
    private const PROVIDER_ALIASES = [
        'shahrah' => 'shahrah-jibit',
    ];

    /** Documented default endpoint per provider per service. */
    private const PROVIDER_ENDPOINTS = [
        'nirweb-zohal' => [
            self::SERVICE_SHAHKAR => 'https://service.zohal.io/api/v0/services/inquiry/shahkar',
            self::SERVICE_CARD => 'https://service.zohal.io/api/v0/services/inquiry/check_card_with_national_code',
        ],
        'shahrah-jibit' => [
            self::SERVICE_SHAHKAR => 'https://napi.jibit.ir/ide/v1/services/matching',
        ],
    ];

    /** Settings keys per service (historic shahkar keys kept for back-compat). */
    private const SERVICE_KEYS = [
        self::SERVICE_SHAHKAR => [
            'enabled' => 'shops.inquiry_shahkar_enabled',
            'provider' => 'shops.inquiry_provider',
            'api_key' => 'shops.inquiry_shahrah_key',
            'url' => 'shops.inquiry_shahrah_url',
        ],
        self::SERVICE_CARD => [
            'enabled' => 'shops.inquiry_card_enabled',
            'provider' => 'shops.inquiry_card_provider',
            'api_key' => 'shops.inquiry_card_key',
            'url' => 'shops.inquiry_card_url',
        ],
    ];

    /** Default enable-state when the setting row is missing. */
    private const SERVICE_ENABLED_DEFAULTS = [
        self::SERVICE_SHAHKAR => true,
        self::SERVICE_CARD => false,
    ];

    /** Default provider when the setting row is missing. */
    private const SERVICE_PROVIDER_DEFAULTS = [
        self::SERVICE_SHAHKAR => 'nirweb-zohal',
        self::SERVICE_CARD => 'nirweb-zohal',
    ];

    /** Seconds before the paid call is abandoned (providers list ~1.6s avg). */
    public const TIMEOUT = 20;

    /* ─────────────────────── configuration ─────────────────────── */

    /** The global master switch — OFF means NOTHING calls a paid API anywhere. */
    public static function enabled(): bool
    {
        return (bool) Setting::get('shops.inquiry_enabled', false);
    }

    /** Per-service enable (master switch ANDed). */
    public static function serviceEnabled(string $service): bool
    {
        if (! isset(self::SERVICE_KEYS[$service])) {
            return false;
        }

        return self::enabled() && (bool) Setting::get(
            self::SERVICE_KEYS[$service]['enabled'],
            self::SERVICE_ENABLED_DEFAULTS[$service],
        );
    }

    /**
     * The configured provider of one service — legacy keys normalized,
     * unsupported (service, provider) pairs fall back to the default.
     */
    public static function provider(string $service): string
    {
        if (! isset(self::SERVICE_KEYS[$service])) {
            return self::SERVICE_PROVIDER_DEFAULTS[self::SERVICE_SHAHKAR];
        }

        $stored = (string) Setting::get(self::SERVICE_KEYS[$service]['provider'], '');

        $stored = self::PROVIDER_ALIASES[$stored] ?? $stored;

        if ($stored === ''
            || ! isset(self::PROVIDERS[$stored])
            || ! in_array($service, self::PROVIDERS[$stored]['services'], true)) {
            $stored = self::SERVICE_PROVIDER_DEFAULTS[$service];
        }

        return $stored;
    }

    /** The provider's API key of one service ('' = unset). */
    public static function apiKey(string $service = self::SERVICE_SHAHKAR): string
    {
        if (! isset(self::SERVICE_KEYS[$service])) {
            return '';
        }

        return trim((string) Setting::get(self::SERVICE_KEYS[$service]['api_key'], ''));
    }

    /** Endpoint override of one service, or the provider's documented default. */
    public static function endpoint(string $service = self::SERVICE_SHAHKAR): string
    {
        if (! isset(self::SERVICE_KEYS[$service])) {
            return '';
        }

        $custom = trim((string) Setting::get(self::SERVICE_KEYS[$service]['url'], ''));

        if ($custom !== '') {
            return $custom;
        }

        return self::PROVIDER_ENDPOINTS[self::provider($service)][$service] ?? '';
    }

    /** v0.86.0 compat — the shahkar service fully usable? */
    public static function active(string $service = self::SERVICE_SHAHKAR): bool
    {
        return self::serviceEnabled($service) && self::apiKey($service) !== '';
    }

    /** The providers the admin may pick for one service (registry filtered). */
    public static function providersFor(string $service): array
    {
        return array_filter(
            self::PROVIDERS,
            fn (array $provider): bool => in_array($service, $provider['services'], true),
        );
    }

    /** The documented default endpoint of ONE provider+service pair ('' = none). */
    public static function defaultEndpoint(string $service, string $provider): string
    {
        return self::PROVIDER_ENDPOINTS[$provider][$service] ?? '';
    }

    /* ───────────────────── شاهکار — کد ملی ↔ موبایل ───────────────────── */

    /**
     * One paid matching call — «کد ملی و شمارهٔ موبایل مطلقاً به یک نفر
     * هستند یا خیر». NEVER called speculatively: the seller panel runs it
     * only for a valid, unlocked, changed-or-unverified national code.
     *
     * @return array{ok: bool, matched: bool|null, message: string, status: int, body: string}
     *                                                                                         ok=true → a definitive answer is in `matched`;
     *                                                                                         ok=false → nothing usable (message is the honest Persian
     *                                                                                         reason — the caller saves WITHOUT locking and without
     *                                                                                         blocking).
     */
    public static function match(string $nationalCode, string $mobile): array
    {
        $key = self::apiKey(self::SERVICE_SHAHKAR);

        if ($key === '') {
            return self::failure('کلید API سرویس استعلام تنظیم نشده است — از تنظیمات فروشگاه‌ها تکمیل کنید.');
        }

        $code = (string) SellerIdentity::normalizeNationalCode($nationalCode);
        $phone = (string) SellerIdentity::normalizeMobile($mobile);

        if ($code === '' || $phone === '') {
            return self::failure('کد ملی یا شمارهٔ موبایل برای استعلام معتبر نیست.');
        }

        $provider = self::provider(self::SERVICE_SHAHKAR);
        $endpoint = self::endpoint(self::SERVICE_SHAHKAR);

        try {
            if ($provider === 'nirweb-zohal') {
                // مستندات نیر وب: POST JSON با کلیدهای mobile و national_code
                $response = Http::withToken($key)
                    ->acceptJson()
                    ->timeout(self::TIMEOUT)
                    ->post($endpoint, [
                        'mobile' => $phone,
                        'national_code' => $code,
                    ]);
            } else {
                // مستندات احرازپلاس/جیبیت: GET با پارامترهای nationalCode و mobileNumber
                $response = Http::withToken($key)
                    ->acceptJson()
                    ->timeout(self::TIMEOUT)
                    ->get($endpoint, [
                        'nationalCode' => $code,
                        'mobileNumber' => $phone,
                    ]);
            }
        } catch (Throwable $e) {
            return self::connectionFailure($e, $provider);
        }

        return self::parseMatchingResponse($response, $provider);
    }

    /* ─────────────────── کارت بانکی ↔ کد ملی ─────────────────── */

    /**
     * One paid card-ownership call — «کارت بانکی متعلق به همین کد ملی است
     * یا خیر». Fired when the seller adds a new bank card (only when the
     * card service is configured; a match stamps the card as verified).
     *
     * The nirweb-zohal service also needs the seller's Jalali birth date —
     * without it nothing usable can be asked for (honest failure, the card
     * is still saved — just unstamped).
     *
     * @return array{ok: bool, matched: bool|null, message: string, status: int, body: string}
     */
    public static function matchCard(string $nationalCode, string $cardNumber, ?Carbon $birthDate): array
    {
        $key = self::apiKey(self::SERVICE_CARD);

        if ($key === '') {
            return self::failure('کلید API سرویس استعلام کارت تنظیم نشده است — از تنظیمات فروشگاه‌ها تکمیل کنید.');
        }

        $code = (string) SellerIdentity::normalizeNationalCode($nationalCode);
        $card = preg_replace('/\D+/', '', Fmt::toLatin($cardNumber));

        if ($code === '' || strlen($card) !== 16) {
            return self::failure('کد ملی یا شمارهٔ کارت برای استعلام معتبر نیست.');
        }

        $provider = self::provider(self::SERVICE_CARD);

        if ($provider === 'shahrah-jibit') {
            return self::failure('این سرویس‌دهنده استعلام کارت بانکی را پشتیبانی نمی‌کند — سرویس‌دهندهٔ «نیر وب» را انتخاب کنید.');
        }

        if ($birthDate === null) {
            return self::failure('تاریخ تولد فروشنده در «اطلاعات شخصی» ثبت نشده است — سرویس تطبیق کارت به تاریخ تولد نیاز دارد.');
        }

        [$jy, $jm, $jd] = JDate::toJalali(
            (int) $birthDate->format('Y'),
            (int) $birthDate->format('n'),
            (int) $birthDate->format('j'),
        );

        try {
            $response = Http::withToken($key)
                ->acceptJson()
                ->timeout(self::TIMEOUT)
                ->post(self::endpoint(self::SERVICE_CARD), [
                    'card_number' => $card,
                    'national_code' => $code,
                    'birth_date' => sprintf('%04d/%02d/%02d', $jy, $jm, $jd),
                ]);
        } catch (Throwable $e) {
            return self::connectionFailure($e, $provider);
        }

        return self::parseMatchingResponse($response, $provider);
    }

    /* ─────────────────── پاسخ‌گویی مشترک ─────────────────── */

    /**
     * Unify the two envelope dialects into one verdict:
     *   jibit  → {"matched": bool}
     *   zohal  → {"response_body":{"data":{…},"message","error_code"},"result":…}
     * the answer boolean being `matched` (checked at the three depths the
     * two providers are documented/observed to use).
     */
    private static function parseMatchingResponse($response, string $provider): array
    {
        $status = (int) $response->status();
        $body = mb_substr(trim((string) $response->body()), 0, 400);

        if ($status === 401 || $status === 403
            || ($response->json('response_body.error_code') ?? '') === 'not_authenticated') {
            return self::failure('کلید API سرویس استعلام نامعتبر است یا دسترسی ندارد.', $status, $body);
        }

        if ($status === 429) {
            return self::failure('محدودیت تعداد درخواست‌های استعلام — کمی بعد دوباره تلاش کنید.', $status, $body);
        }

        if (! $response->successful()) {
            return self::failure('سرویس استعلام پاسخ ناموفق داد (کد '.$status.').', $status, $body);
        }

        $matched = $response->json('matched');

        if (! is_bool($matched)) {
            $matched = $response->json('response_body.matched');
        }

        if (! is_bool($matched)) {
            $matched = $response->json('response_body.data.matched');
        }

        if (! is_bool($matched)) {
            $errorCode = (string) ($response->json('response_body.error_code') ?? '');
            $providerMessage = (string) ($response->json('response_body.message') ?? '');

            $message = 'پاسخ سرویس استعلام قابل تفسیر نبود.';

            if ($errorCode !== '' || $providerMessage !== '') {
                $message .= ' پیام سرویس‌دهنده: '.trim($providerMessage.' '.$errorCode);
            }

            return self::failure($message, $status, $body);
        }

        return ['ok' => true, 'matched' => $matched, 'message' => '', 'status' => $status, 'body' => $body];
    }

    /**
     * «سرویس موقتاً در دسترس نیست» with an honest ROOT CAUSE: the dominant
     * real-world reason (verified against the providers, 1405/10) is the
     * foreign-host geo-block of Jibit — so the failure text points at the
     * concrete fix (switch to the Zohal-backed provider) instead of a
     * dead-end «بعداً تلاش کنید».
     */
    private static function connectionFailure(Throwable $e, string $provider): array
    {
        $detail = mb_substr($e->getMessage(), 0, 220);

        $message = 'اتصال به سرویس‌دهندهٔ استعلام برقرار نشد («'.(self::PROVIDERS[$provider]['label'] ?? $provider).'» — '.$detail.').';

        if ($provider === 'shahrah-jibit') {
            $message .= ' جیبیت درخواست‌های سرورهای خارج از ایران را رد می‌کند؛ اگر هاست سایت خارج است، سرویس‌دهندهٔ «نیر وب (زیرساخت زحل)» را انتخاب کنید.';
        } else {
            $message .= ' اتصال سرور به اینترنت یا آدرس سرویس‌دهنده را بررسی کنید.';
        }

        return self::failure($message, 0, '');
    }

    /** A uniform unusable-answer record (status 0 = never reached the wire). */
    private static function failure(string $message, int $status = 0, string $body = ''): array
    {
        return ['ok' => false, 'matched' => null, 'message' => $message, 'status' => $status, 'body' => $body];
    }

    /* ───────────────── دکمهٔ «آزمایش اتصال» پنل مدیریت ───────────────── */

    /**
     * One REAL paid call with the provider's own documented sample data,
     * using the values currently typed in the admin form (they may not be
     * saved yet) — the honest wiring check that turns «موقتاً در دسترس
     * نیست» into a diagnosable state. Returns the verdict + raw response
     * snippet; the caller toasts it.
     *
     * @return array{ok: bool, matched: bool|null, message: string, status: int, body: string}
     */
    public static function test(string $service, string $provider, string $key, string $endpoint): array
    {
        if (trim($key) === '') {
            return self::failure('کلید API خالی است — کلید را از پنل سرویس‌دهنده بگیرید و وارد کنید.');
        }

        $endpoint = trim($endpoint) !== ''
            ? trim($endpoint)
            : (self::PROVIDER_ENDPOINTS[$provider][$service] ?? '');

        if ($endpoint === '') {
            return self::failure('آدرس API سرویس تعیین نشده است — سرویس‌دهنده را انتخاب کنید یا آدرس را دستی وارد کنید.');
        }

        if ($service === self::SERVICE_CARD) {
            if ($provider !== 'nirweb-zohal') {
                return self::failure('این سرویس‌دهنده استعلام کارت بانکی را پشتیبانی نمی‌کند.');
            }

            try {
                // نمونهٔ مستندات: کارتِ لان‌معتبر + کد ملی + تاریخ تولد جلالی
                $response = Http::withToken($key)
                    ->acceptJson()
                    ->timeout(self::TIMEOUT)
                    ->post($endpoint, [
                        'card_number' => '6037691234567899',
                        'national_code' => '4421046612',
                        'birth_date' => '1381/04/08',
                    ]);
            } catch (Throwable $e) {
                return self::connectionFailure($e, $provider);
            }

            return self::parseMatchingResponse($response, $provider);
        }

        try {
            // نمونهٔ مستندات احرازپلاس: nationalCode=4421046612 · mobileNumber=09130971306
            if ($provider === 'nirweb-zohal') {
                $response = Http::withToken($key)
                    ->acceptJson()
                    ->timeout(self::TIMEOUT)
                    ->post($endpoint, [
                        'mobile' => '09130971306',
                        'national_code' => '4421046612',
                    ]);
            } else {
                $response = Http::withToken($key)
                    ->acceptJson()
                    ->timeout(self::TIMEOUT)
                    ->get($endpoint, [
                        'nationalCode' => '4421046612',
                        'mobileNumber' => '09130971306',
                    ]);
            }
        } catch (Throwable $e) {
            return self::connectionFailure($e, $provider);
        }

        return self::parseMatchingResponse($response, $provider);
    }
}
