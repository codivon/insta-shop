<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * v0.88.0 — «استعلام‌ها» — the paid INQUIRY layer of seller verification,
 * collapsed to ONE provider after the owner's correction:
 *
 * «نمیخواستم که قسمت استعلام‌ها (هویتی و بانکی) را جدا کنی و نمیخواستم که
 * یک پرووایدر استعلام جدید اضافه کنی، اون پرووایدر شاهراه خودش هر دو کار رو
 * انجام میده، کلا بیشتر پرووایدرهای استعلام این دو کار رو انجام میدهند …
 * پس پرووایدر نیر وب رو حذف کن».
 *
 * The v0.87.0 «نیر وب (زحل)» driver is GONE and the two-service provider
 * split is GONE. One provider — «شاهراه» (shahrah.dev marketplace) — serves
 * BOTH inquiries with ONE API key:
 *
 *   SERVICE_SHAHKAR — «تطبیق کد ملی و شمارهٔ موبایل» (used by «اطلاعات
 *     شخصی»; a match permanently locks the national code):
 *     GET https://api.shahrah.dev/api/v1/service/ehraz-plus/matching
 *         ?nationalCode=…&mobileNumber=…      header: x-api-key
 *     → {"matched": true|false} (probed live 1405/10: a bad key answers
 *       401 {"message":"Invalid API Key","error":"Unauthorized","statusCode":401})
 *
 *   SERVICE_CARD — «تطبیق کارت بانکی و کد ملی» (fired when a new bank
 *     card is added; a match stamps bank_cards.card_verified_at):
 *     POST https://api.shahrah.dev/api/v1/service/nirweb/card-national
 *         {card_number, national_code, birth_date "YYYY/MM/DD" جلالی}
 *     → {"matched": true|false, message, error_code} (docs tab of
 *       shahrah.dev/marketplace/nirweb/card-national)
 *
 *   SERVICE_SHEBA — «تطبیق کد ملی و شماره شبا» (v0.89.0 — third matching
 *     type the owner asked for; fired when a new bank card's SHEBA is
 *     added; a match stamps bank_cards.sheba_verified_at):
 *     POST https://api.shahrah.dev/api/v1/service/nirweb/sheba-national
 *         {IBAN "IR…", national_code, birth_date "YYYY/MM/DD" جلالی}
 *     (the try page of shahrah.dev/marketplace/nirweb/sheba-national —
 *       screenshot of the owner — shows POST + x-api-key + this exact
 *       JSON body; probed live 1405/10/11: /api/v1/… answers 401
 *       "Invalid API Key" for a bad key while /api/v and /api/vv 404 —
 *       the try page's «vv» is the site's own typo, v1 is real.)
 *
 * THE ROOT CAUSE of the owner's «سرویس موقتا در دسترس نیست» report is
 * fixed here: v0.86/0.87 sent the key as `Authorization: Bearer …` (and
 * v0.86 pointed at napi.jibit.ir, which drops foreign IPs) while the
 * Shahrah gateway authenticates with the `x-api-key` header — every call
 * answered «Invalid API Key».
 *
 * The admin panel shows ONE استعلام‌ها card: the provider select, the ONE
 * API key, and the two matching types as CHECKBOXES (each enable/disable
 * is persisted live). The provider registry stays extensible — adding a
 * future provider is one PROVIDERS entry + one call branch.
 *
 * Legacy compatibility: v0.86 stored provider 'shahrah' and v0.87 wrote
 * 'nirweb-zohal'/'shahrah-jibit' — all normalized to 'shahrah'; the ONE
 * key keeps its historic setting key (shops.inquiry_shahrah_key) the
 * owner already filled, and a v0.87 card-only key (shops.inquiry_card_key)
 * is honored as a fallback until the shared key is set.
 */
final class IdentityInquiry
{
    /* ───────────────────────── services ───────────────────────── */

    public const SERVICE_SHAHKAR = 'shahkar';

    public const SERVICE_CARD = 'card';

    public const SERVICE_SHEBA = 'sheba';

    public const SERVICES = [
        self::SERVICE_SHAHKAR => 'شاهکار (تطبیق کد ملی و شمارهٔ موبایل)',
        self::SERVICE_CARD => 'تطبیق کارت بانکی و کد ملی',
        self::SERVICE_SHEBA => 'تطبیق کد ملی و شماره شبا',
    ];

    /* ───────────────────────── providers ───────────────────────── */

    /** provider key => registry entry. Extensible — one entry + one call branch. */
    public const PROVIDERS = [
        'shahrah' => [
            'label' => 'شاهراه (shahrah.dev)',
            'services' => [self::SERVICE_SHAHKAR, self::SERVICE_CARD, self::SERVICE_SHEBA],
            'hint' => 'بازارچهٔ shahrah.dev — هر سه استعلامِ هویتی و بانکی با یک کلید API زده می‌شود و از هر هاستی پاسخ می‌گیرد.',
            'docs' => 'shahrah.dev/marketplace/ehraz-plus/matching · shahrah.dev/marketplace/nirweb/card-national · shahrah.dev/marketplace/nirweb/sheba-national',
        ],
    ];

    /** Legacy provider values of v0.86/0.87 panels — mapped forward. */
    private const PROVIDER_ALIASES = [
        'shahrah' => 'shahrah',
        'shahrah-jibit' => 'shahrah',
        'nirweb-zohal' => 'shahrah',
    ];

    /** Documented default endpoint per provider per service. */
    private const PROVIDER_ENDPOINTS = [
        'shahrah' => [
            self::SERVICE_SHAHKAR => 'https://api.shahrah.dev/api/v1/service/ehraz-plus/matching',
            self::SERVICE_CARD => 'https://api.shahrah.dev/api/v1/service/nirweb/card-national',
            self::SERVICE_SHEBA => 'https://api.shahrah.dev/api/v1/service/nirweb/sheba-national',
        ],
    ];

    /**
     * Settings keys per service. The provider AND the API key are SHARED
     * (one شاهراه account serves both services); each service keeps only
     * its enable switch and its optional endpoint override.
     */
    private const SERVICE_KEYS = [
        self::SERVICE_SHAHKAR => [
            'enabled' => 'shops.inquiry_shahkar_enabled',
            'provider' => 'shops.inquiry_provider',
            'api_key' => 'shops.inquiry_shahrah_key',
            'url' => 'shops.inquiry_shahrah_url',
        ],
        self::SERVICE_CARD => [
            'enabled' => 'shops.inquiry_card_enabled',
            'provider' => 'shops.inquiry_provider',
            'api_key' => 'shops.inquiry_shahrah_key',
            'url' => 'shops.inquiry_card_url',
        ],
        self::SERVICE_SHEBA => [
            'enabled' => 'shops.inquiry_sheba_enabled',
            'provider' => 'shops.inquiry_provider',
            'api_key' => 'shops.inquiry_shahrah_key',
            'url' => 'shops.inquiry_sheba_url',
        ],
    ];

    /** The v0.87 per-service card key — legacy fallback for the shared key. */
    private const LEGACY_CARD_KEY = 'shops.inquiry_card_key';

    /** Default enable-state when the setting row is missing. */
    private const SERVICE_ENABLED_DEFAULTS = [
        self::SERVICE_SHAHKAR => true,
        self::SERVICE_CARD => false,
        self::SERVICE_SHEBA => false,
    ];

    /** Default provider when the setting row is missing. */
    private const SERVICE_PROVIDER_DEFAULT = 'shahrah';

    /** Seconds before the paid call is abandoned (gateway lists ~3s avg). */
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

    /** The ONE configured provider — legacy values normalized. */
    public static function provider(string $service = self::SERVICE_SHAHKAR): string
    {
        if (! isset(self::SERVICE_KEYS[$service])) {
            return self::SERVICE_PROVIDER_DEFAULT;
        }

        $stored = (string) Setting::get(self::SERVICE_KEYS[$service]['provider'], '');

        $stored = self::PROVIDER_ALIASES[$stored] ?? $stored;

        if ($stored === '' || ! isset(self::PROVIDERS[$stored])) {
            $stored = self::SERVICE_PROVIDER_DEFAULT;
        }

        return $stored;
    }

    /**
     * The provider's API key — SHARED by both services. A v0.87
     * card-only key is honored until the shared key is set.
     */
    public static function apiKey(string $service = self::SERVICE_SHAHKAR): string
    {
        if (! isset(self::SERVICE_KEYS[$service])) {
            return '';
        }

        $key = trim((string) Setting::get(self::SERVICE_KEYS[$service]['api_key'], ''));

        if ($key !== '' || $service !== self::SERVICE_CARD) {
            return $key;
        }

        return trim((string) Setting::get(self::LEGACY_CARD_KEY, ''));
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

    /** Fully usable service? (enabled AND the shared key present) */
    public static function active(string $service = self::SERVICE_SHAHKAR): bool
    {
        return self::serviceEnabled($service) && self::apiKey($service) !== '';
    }

    /** The providers the admin may pick (registry — both services today). */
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

    /* ───────────────── شاهکار — کد ملی ↔ موبایل ───────────────── */

    /**
     * One paid matching call — «کد ملی و شمارهٔ موبایل مطلقاً به یک نفر
     * هستند یا خیر». NEVER called speculatively: the seller panel runs it
     * only for a valid, unlocked national code, and when the service is
     * unusable the SAVE ITSELF is blocked (v0.88.0 owner rule — a failed
     * inquiry must never let «مرحلهٔ تکمیل اطلاعات» pass).
     *
     * @return array{ok: bool, matched: bool|null, message: string, status: int, body: string}
     *                                                                                         ok=true → a definitive answer is in `matched`;
     *                                                                                         ok=false → nothing usable (message is the honest Persian reason).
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

        // مستندات شاهراه (ehraz-plus/matching): GET با nationalCode/mobileNumber و هدرِ x-api-key
        try {
            $response = Http::withHeaders(['x-api-key' => $key])
                ->acceptJson()
                ->timeout(self::TIMEOUT)
                ->get(self::endpoint(self::SERVICE_SHAHKAR), [
                    'nationalCode' => $code,
                    'mobileNumber' => $phone,
                ]);
        } catch (Throwable $e) {
            return self::connectionFailure($e);
        }

        return self::parseMatchingResponse($response);
    }

    /* ─────────────────── کارت بانکی ↔ کد ملی ─────────────────── */

    /**
     * One paid card-ownership call — «کارت بانکی متعلق به همین کد ملی است
     * یا خیر». Fired when the seller adds a new bank card (only when the
     * card service is configured; a match stamps the card as verified).
     *
     * The documented nirweb/card-national service needs the Jalali birth
     * date too — without it nothing usable can be asked for (honest
     * failure, the card is still saved — just unstamped).
     *
     * @return array{ok: bool, matched: bool|null, message: string, status: int, body: string}
     */
    public static function matchCard(string $nationalCode, string $cardNumber, ?Carbon $birthDate): array
    {
        $key = self::apiKey(self::SERVICE_CARD);

        if ($key === '') {
            return self::failure('کلید API سرویس استعلام تنظیم نشده است — از تنظیمات فروشگاه‌ها تکمیل کنید.');
        }

        $code = (string) SellerIdentity::normalizeNationalCode($nationalCode);
        $card = preg_replace('/\D+/', '', Fmt::toLatin($cardNumber));

        if ($code === '' || strlen($card) !== 16) {
            return self::failure('کد ملی یا شمارهٔ کارت برای استعلام معتبر نیست.');
        }

        if ($birthDate === null) {
            return self::failure('تاریخ تولد فروشنده در «اطلاعات شخصی» ثبت نشده است — سرویس تطبیق کارت به تاریخ تولد نیاز دارد.');
        }

        [$jy, $jm, $jd] = JDate::toJalali(
            (int) $birthDate->format('Y'),
            (int) $birthDate->format('n'),
            (int) $birthDate->format('j'),
        );

        // مستندات شاهراه (nirweb/card-national): POST با card_number/national_code/birth_date جلالی
        try {
            $response = Http::withHeaders(['x-api-key' => $key])
                ->acceptJson()
                ->timeout(self::TIMEOUT)
                ->post(self::endpoint(self::SERVICE_CARD), [
                    'card_number' => $card,
                    'national_code' => $code,
                    'birth_date' => sprintf('%04d/%02d/%02d', $jy, $jm, $jd),
                ]);
        } catch (Throwable $e) {
            return self::connectionFailure($e);
        }

        return self::parseMatchingResponse($response);
    }

    /* ─────────────────── شبا ↔ کد ملی (v0.89.0) ─────────────────── */

    /**
     * One paid sheba-ownership call — «شماره شبا متعلق به همین کد ملی است
     * یا خیر». Fired when the seller adds a new bank card (only when the
     * SHEBA service is configured; a match stamps bank_cards.sheba_verified_at).
     *
     * Body contract of the owner's screenshot of the try page (POST,
     * x-api-key, Content-Type: application/json):
     *   {"IBAN": "IR…", "birth_date": "1370/12/30", "national_code": "…"}
     * the IBAN key is written exactly as the try page renders it.
     *
     * @return array{ok: bool, matched: bool|null, message: string, status: int, body: string}
     */
    public static function matchSheba(string $nationalCode, string $sheba, ?Carbon $birthDate): array
    {
        $key = self::apiKey(self::SERVICE_SHEBA);

        if ($key === '') {
            return self::failure('کلید API سرویس استعلام تنظیم نشده است — از تنظیمات فروشگاه‌ها تکمیل کنید.');
        }

        $code = (string) SellerIdentity::normalizeNationalCode($nationalCode);
        $iban = preg_replace('/[^A-Za-z0-9]+/', '', Fmt::toLatin($sheba));

        if (strtoupper((string) substr($iban, 0, 2)) === 'IR') {
            $iban = substr($iban, 2);
        }

        if ($code === '' || ! preg_match('/^\d{24}$/', (string) $iban)) {
            return self::failure('کد ملی یا شماره شبا برای استعلام معتبر نیست.');
        }

        if ($birthDate === null) {
            return self::failure('تاریخ تولد فروشنده در «اطلاعات شخصی» ثبت نشده است — سرویس تطبیق شبا به تاریخ تولد نیاز دارد.');
        }

        [$jy, $jm, $jd] = JDate::toJalali(
            (int) $birthDate->format('Y'),
            (int) $birthDate->format('n'),
            (int) $birthDate->format('j'),
        );

        // مستندات/تستِ آنلاین شاهراه (nirweb/sheba-national): POST با IBAN/نشنال_کد/بیرث_دیت جلالی
        try {
            $response = Http::withHeaders(['x-api-key' => $key])
                ->acceptJson()
                ->timeout(self::TIMEOUT)
                ->post(self::endpoint(self::SERVICE_SHEBA), [
                    'IBAN' => 'IR'.$iban,
                    'national_code' => $code,
                    'birth_date' => sprintf('%04d/%02d/%02d', $jy, $jm, $jd),
                ]);
        } catch (Throwable $e) {
            return self::connectionFailure($e);
        }

        return self::parseMatchingResponse($response);
    }

    /* ─────────────────── پاسخ‌گویی مشترک ─────────────────── */

    /**
     * Unify the Shahrah answer into one verdict: the boolean lives in
     * `matched`; failures ride the gateway envelope
     * {"message","error","statusCode"} (probed live: 401 Invalid API Key)
     * or the service envelope {message, error_code} — the provider's own
     * words are appended so «سرویس موقتاً در دسترس نیست» is never the
     * whole story.
     */
    private static function parseMatchingResponse($response): array
    {
        $status = (int) $response->status();
        $body = mb_substr(trim((string) $response->body()), 0, 400);

        $providerMessage = trim((string) ($response->json('message')
            ?? $response->json('response_body.message')
            ?? ''));

        if ($status === 401) {
            return self::failure('کلید API سرویس استعلام نامعتبر است.'
                .($providerMessage !== '' ? ' پیام سرویس‌دهنده: '.$providerMessage : ''), $status, $body);
        }

        if ($status === 403) {
            // کلید سرِ جایش است ولی به این سرویس دسترسی ندارد — سرویس‌های
            // بازارچهٔ شاهراه خرید/فعال‌سازی جداگانه دارند؛ همین رایج‌ترین
            // «خطا»ی کارت/شبا وقتی کلیدِ شاهکار خریده شده ولی سرویسِ بانکی نه.
            return self::failure('کلید API معتبر است ولی به این سرویس دسترسی ندارد — در پنل سرویس‌دهنده (بازارچهٔ شاهراه) دسترسی یا خریدِ همین سرویس را برای کلیدِ خود فعال کنید.'
                .($providerMessage !== '' ? ' پیام سرویس‌دهنده: '.$providerMessage : ''), $status, $body);
        }

        if ($status === 429) {
            return self::failure('محدودیت تعداد درخواست‌های استعلام — کمی بعد دوباره تلاش کنید.', $status, $body);
        }

        if (! $response->successful()) {
            return self::failure('سرویس استعلام پاسخ ناموفق داد (کد '.$status.').'
                .($providerMessage !== '' ? ' پیام سرویس‌دهنده: '.$providerMessage : ''), $status, $body);
        }

        $matched = $response->json('matched');

        if (! is_bool($matched)) {
            $matched = $response->json('response_body.matched');
        }

        if (! is_bool($matched)) {
            $matched = $response->json('response_body.data.matched');
        }

        if (! is_bool($matched)) {
            $errorCode = (string) ($response->json('error_code')
                ?? $response->json('response_body.error_code')
                ?? '');

            $message = 'پاسخ سرویس استعلام قابل تفسیر نبود.';

            if ($providerMessage !== '' || $errorCode !== '') {
                $message .= ' پیام سرویس‌دهنده: '.trim($providerMessage.' '.$errorCode);
            }

            return self::failure($message, $status, $body);
        }

        return ['ok' => true, 'matched' => $matched, 'message' => '', 'status' => $status, 'body' => $body];
    }

    /**
     * «اتصال برقرار نشد» with the honest root cause (timeout/DNS/…) —
     * Shahrah's gateway answers from any host, so no geo-block advice.
     */
    private static function connectionFailure(Throwable $e): array
    {
        $detail = mb_substr($e->getMessage(), 0, 220);

        return self::failure(
            'اتصال به سرویس‌دهندهٔ استعلام «شاهراه» برقرار نشد ('.$detail.') — اتصال سرور به اینترنت یا آدرس سرویس‌دهنده را بررسی کنید؛ اگر مشکل ادامه داشت، از پشتیبانی shahrah.dev تیکت بزنید.',
            0,
            '',
        );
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
     * saved yet) — the honest wiring check. Returns the verdict + raw
     * response snippet; the caller toasts it.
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

        try {
            if ($service === self::SERVICE_CARD) {
                // نمونهٔ مستندات nirweb/card-national: کارتِ نمونه + کد ملی + تاریخ تولد جلالی
                $response = Http::withHeaders(['x-api-key' => $key])
                    ->acceptJson()
                    ->timeout(self::TIMEOUT)
                    ->post($endpoint, [
                        'card_number' => '6037691234567899',
                        'national_code' => '4421046612',
                        'birth_date' => '1381/04/08',
                    ]);
            } elseif ($service === self::SERVICE_SHEBA) {
                // نمونهٔ صفحهٔ تستِ آنلاین nirweb/sheba-national (اسکرین‌شات صاحب سایت)
                $response = Http::withHeaders(['x-api-key' => $key])
                    ->acceptJson()
                    ->timeout(self::TIMEOUT)
                    ->post($endpoint, [
                        'IBAN' => 'IR062980000000123456789001',
                        'national_code' => '4421046612',
                        'birth_date' => '1381/04/08',
                    ]);
            } else {
                // نمونهٔ مستندات ehraz-plus/matching: nationalCode=4421046612 · mobileNumber=09130971306
                $response = Http::withHeaders(['x-api-key' => $key])
                    ->acceptJson()
                    ->timeout(self::TIMEOUT)
                    ->get($endpoint, [
                        'nationalCode' => '4421046612',
                        'mobileNumber' => '09130971306',
                    ]);
            }
        } catch (Throwable $e) {
            return self::connectionFailure($e);
        }

        return self::parseMatchingResponse($response);
    }
}
