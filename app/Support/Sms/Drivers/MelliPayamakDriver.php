<?php

namespace App\Support\Sms\Drivers;

use App\Models\Setting;
use App\Support\Phone;
use App\Support\Sms\Contracts\SmsDriver;
use App\Support\Sms\SmsMessage;
use App\Support\Sms\SmsResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * MelliPayamak — ملی‌پیامک.
 *
 * v0.18.1 ported from the customer's proven implementation: the message
 * goes through BaseServiceNumber (ordered segments joined with «;») using
 * the pattern BodyId stored in the SMS-template registry (مرکز پیامک).
 *
 * v0.58.0 — PATTERN-ONLY: the free-text SendSMS fallback was removed.
 * «ارسال پیامک بدون پترن امکان‌پذیر نیست» — a message without a BodyId
 * fails with a clear Persian error instead of hitting a dead endpoint.
 *
 * v0.60.0 — API-KEY AUTH (owner report: panel RetStatus=35 + «الزام
 * استفاده از ApiKey به جای رمز عبور در استفاده از API»): MeliPayamak now
 * MANDATES ApiKey authentication. The REST «password» parameter must
 * carry the WEB-SERVICE API KEY generated in the panel (تنظیمات
 * وب‌سرویس), no longer the panel login password. The stored settings key
 * moved from sms.mellipayamak.password to sms.mellipayamak.api_key so the
 * field label in the admin panel matches what MeliPayamak actually
 * expects; the legacy password value (which now only ever yields
 * RetStatus=35) is ignored. Known failure codes are mapped to actionable
 * Persian messages (-112…-108 IP/web-service ACLs, -110 ApiKey mandatory,
 * -4 bad BodyId, -5 pattern-variable mismatch, 0 bad credentials, 2 no
 * credit, 19 daily API cap, RetStatus=35 invalid data…).
 *
 * v0.61.0 — TRANSPORT FIX (owner report after v0.60.0: «پاسخ نامعتبر از
 * سرور — <!DOCTYPE … <TITLE>Bad Request»): the JSON body v0.60.0 introduced
 * never reached MeliPayamak's application on the owner's host — the POST
 * was rejected at the transport level with the IIS http.sys HTML «Bad
 * Request» page. The official SDK the owner pointed at (melipayamak/php
 * 2.0.5, wrapped by melipayamak-laravel) sends BaseServiceNumber as
 * FORM-URLENCODED (SmsRest::execute → http_build_query →
 * application/x-www-form-urlencoded) — exactly the shape that previously
 * delivered app-level JSON (RetStatus=35) from the owner's own server.
 * The request is back to application/x-www-form-urlencoded, verbatim from
 * the official SDK contract {username, password, text, to, bodyId}, with
 * «password» = ApiKey. bodyId goes out verbatim (form values are strings,
 * like the SDK). A plain-HTML response (rejected by a WAF/proxy/host
 * firewall before the API) now carries its own actionable Persian hint.
 *
 * v0.67.0 — SEGMENT CONTRACT FIX (owner report: panel Value=-5 + call-log
 * «متغیرها با توجه به متن پیشفرض بدرستی ارسال نشده است»): the official
 * docs define the BaseServiceNumber values as one array slot PER
 * OCCURRENCE of the variable in the approved pattern text — the owner's
 * OTP patterns repeat the code variable (…↵@mallona.ir #{1}), so the
 * payload is code;minutes;code (3 values), not code;minutes (2). The
 * distinct-variable payload of v0.64–v0.66 was rejected by the panel's
 * validator. Two safety nets on top:
 *   1. on Value=-5 the send is retried ONCE with the DEDUPED
 *      (distinct-variable) payload — covers a panel pattern that was
 *      normalized to distinct variables at approval time;
 *   2. RetStatus=35 turned out to be the panel's generic InvalidData
 *      status that rides along with EVERY app-level rejection (the
 *      official docs' own error sample is Value=-1/RetStatus=35, and a
 *      dummy-credential probe returns Value=0/RetStatus=35) — the ApiKey
 *      guidance is now appended only where credentials are the actual
 *      problem (Value=0 or an undocumented Value), never next to -5/-4/…
 *      which have their own precise guidance.
 *
 * Settings: sms.mellipayamak.username, sms.mellipayamak.api_key
 */
class MelliPayamakDriver implements SmsDriver
{
    /** @var array<string, string> BaseServiceNumber «Value» codes → Persian guidance (official docs) */
    private const VALUE_ERRORS = [
        '-112' => 'دسترسی وب‌سرویس برای این حساب غیرفعال است — در پنل ملی‌پیامک فعال کنید.',
        '-111' => 'IP سرور مجاز نیست — در پنل ملی‌پیامک (تنظیمات وب‌سرویس) IP سرور سایت را مجاز کنید.',
        '-110' => 'استفاده از ApiKey الزامی است — در فیلد «کلید API (ApiKey)» باید کلید API از تنظیمات وب‌سرویس پنل ملی‌پیامک وارد شود، نه رمز ورود پنل.',
        '-109' => 'تنظیم IP مجاز برای API الزامی است — در پنل ملی‌پیامک IP سرور سایت را در تنظیمات وب‌سرویس ثبت کنید.',
        '-108' => 'IP سرور به‌دلیل تلاش ناموفق مسدود شده است — از پنل ملی‌پیامک رفع مسدودی کنید.',
        '-10' => 'ارسال لینک در متغیرهای الگو مجاز نیست.',
        '-6' => 'خطای داخلی سامانه ملی‌پیامک — بعداً دوباره تلاش کنید.',
        '-5' => 'متن ارسالی با متغیرهای الگوی پنل همخوانی ندارد — تعداد و ترتیب متغیرهای قالب را با الگوی تأییدشده در پنل ملی‌پیامک یکسان کنید.',
        '-4' => 'کد پترن (BodyId) صحیح نیست یا هنوز در پنل ملی‌پیامک تأیید نشده است.',
        '-3' => 'خط ارسال در سامانه تعریف نشده است.',
        '-2' => 'در هر فراخوانی فقط یک شماره موبایل قابل ارسال است.',
        '-1' => 'دسترسی به وب‌سرویس خدماتی (BaseServiceNumber) برای این حساب غیرفعال است — در پنل ملی‌پیامک فعال کنید.',
        '0' => 'نام کاربری یا کلید API صحیح نیست (رمز ورود پنل به‌جای کلید API پذیرفته نمی‌شود).',
        '2' => 'اعتبار پنل ملی‌پیامک کافی نیست.',
        '6' => 'سامانه ملی‌پیامک در حال به‌روزرسانی است.',
        '7' => 'متن حاوی کلمه فیلترشده است.',
        '10' => 'حساب ملی‌پیامک فعال نیست.',
        '11' => 'ارسال انجام نشد.',
        '12' => 'مدارک حساب ملی‌پیامک کامل نیست.',
        '18' => 'شماره موبایل گیرنده معتبر نیست.',
        '19' => 'سقف ارسال روزانه API تکمیل شده است.',
    ];

    /** Shown whenever the panel answers RetStatus=35 (the ApiKey-migration symptom the owner hit). */
    private const RET_35_HINT = 'درخواست نامعتبر (RetStatus=35): ملی‌پیامک اکنون فقط با ApiKey احراز هویت می‌کند — کلید API را از تنظیمات وب‌سرویس پنل ملی‌پیامک بگیرید و در فیلد «کلید API (ApiKey)» تنظیمات پیامک وارد کنید؛ رمز ورود پنل قبلاً پذیرفته نمی‌شود.';

    public function name(): string
    {
        return 'mellipayamak';
    }

    public function label(): string
    {
        return 'ملی‌پیامک (پترن BaseServiceNumber)';
    }

    public function settingsFields(): array
    {
        return [
            'username' => ['نام کاربری پنل', true],
            // v0.60.0 — the REST «password» parameter must carry the
            // web-service API key now; a third meta slot adds a hint under
            // the input so the admin never pastes the login password again.
            'api_key' => [
                'کلید API (ApiKey) — از تنظیمات وب‌سرویس پنل',
                true,
                'الزام جدید ملی‌پیامک: ارسال فقط با کلید API انجام می‌شود و رمز ورود پنل قبلاً پذیرفته نمی‌شود (خطای RetStatus=35). کلید API را از پنل ملی‌پیامک → تنظیمات وب‌سرویس بسازید/کپی کنید و همین‌جا وارد کنید.',
            ],
        ];
    }

    public function patternBased(): bool
    {
        return true;
    }

    public function send(SmsMessage $message): SmsResult
    {
        $username = trim((string) Setting::get('sms.mellipayamak.username', ''));
        $apiKey = trim((string) Setting::get('sms.mellipayamak.api_key', ''));
        $bodyId = (string) $message->template;
        $to = Phone::toLocal($message->to);

        if ($username === '' || $apiKey === '') {
            return SmsResult::failure('تنظیمات ملی‌پیامک ناقص است — نام کاربری و «کلید API (ApiKey)» را در تنظیمات پیامک وارد کنید. کلید API از پنل ملی‌پیامک → تنظیمات وب‌سرویس گرفته می‌شود؛ رمز ورود پنل به‌جای آن پذیرفته نمی‌شود.');
        }

        if ($bodyId === '') {
            return SmsResult::failure('کد پترن (BodyId) برای این پیامک تنظیم نشده است — در «قالب‌های پیامک» فیلد «کد قرار گرفتن در پنل پیامک» را پر کنید؛ ارسال بدون پترن امکان‌پذیر نیست.');
        }

        try {
            // v0.67.0 — ONE VALUE PER OCCURRENCE of the pattern's variables
            // (official docs: each variable occurrence is one array slot;
            // the panel repeats the value into every occurrence itself).
            // Messages built without a body (legacy paths) fall back to the
            // declared-variable order.
            $segments = $message->patternSegments !== []
                ? $message->patternSegments
                : array_values($message->data);

            if ($segments === []) {
                return SmsResult::failure('ملی‌پیامک: پترن (BodyId='.$bodyId.') بدون مقدار متغیر رها شده است.');
            }

            $result = $this->callBaseServiceNumber(
                $username, $apiKey, $bodyId, $to,
                implode(';', $segments),
                ['segment_contract' => 'per-occurrence', 'segment_count' => count($segments)],
            );

            // v0.67.0 — Value=-5 safety net: the approved pattern may have
            // been normalized to DISTINCT variables at approval time. Retry
            // ONCE with the deduped payload (first-occurrence order) before
            // giving up — the retry never duplicates a delivered SMS because
            // -5 means the panel rejected the request before sending.
            $distinct = array_values(array_unique($segments));

            if (! $result->ok
                && ($result->raw['Value'] ?? null) === '-5'
                && $distinct !== $segments) {
                $result = $this->callBaseServiceNumber(
                    $username, $apiKey, $bodyId, $to,
                    implode(';', $distinct),
                    ['segment_contract' => 'distinct-fallback', 'segment_count' => count($distinct)],
                );
            }

            return $result;
        } catch (ConnectionException $e) {
            return SmsResult::failure('ملی‌پیامک: خطای اتصال — '.$e->getMessage());
        } catch (\Throwable $e) {
            return SmsResult::failure('ملی‌پیامک: '.$e->getMessage());
        }
    }

    /**
     * One BaseServiceNumber round-trip: form-urlencoded body verbatim from
     * the official SDK (melipayamak/php 2.0.5, SmsRest::execute →
     * http_build_query) — the JSON body of v0.60.0 was rejected at
     * transport level on the owner's host with IIS «Bad Request» HTML.
     * «password» carries the web-service ApiKey (panel mandate); bodyId
     * goes out verbatim like the SDK. $meta rides the SmsResult raw payload
     * (audit row) — never the segment VALUES themselves (the live OTP code
     * must not leak into sms_logs.meta).
     */
    private function callBaseServiceNumber(
        string $username,
        string $apiKey,
        string $bodyId,
        string $to,
        string $text,
        array $meta,
    ): SmsResult {
        // v0.61.0 — FORM-URLENCODED body verbatim from the official SDK.
        $response = Http::timeout(15)
            ->asForm()
            ->post(
                'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber',
                [
                    'username' => $username,
                    'password' => $apiKey,
                    'text' => $text,
                    'to' => $to,
                    'bodyId' => $bodyId,
                ],
            );

        $json = $response->json() ?? [];

        // Non-JSON / empty body (network-level failure surfaced as a
        // failed response instead of an exception) — keep it explicit
        // instead of a cryptic «خطای ناشناخته». An HTML body means the
        // request was rejected BEFORE the API (WAF/proxy/host firewall
        // — e.g. the IIS «Bad Request» page the owner's host showed).
        if ($json === [] || ! array_key_exists('RetStatus', $json)) {
            $body = trim((string) $response->body());
            $hint = '';

            if (str_starts_with(strtoupper($body), '<!DOCTYPE') || str_starts_with(strtoupper($body), '<HTML')) {
                $hint = ' — سرور به‌جای پاسخ API یک صفحهٔ HTML برگرداند؛ یعنی درخواست پیش از رسیدن به سامانهٔ ملی‌پیامک در مسیر شبکه یا فایروال رد شده است. چند دقیقه بعد دوباره تلاش کنید و در صورت تکرار، با پشتیبانی هاست دسترسی خروجی HTTPS سرور به rest.payamak-panel.com را بررسی کنید.';
            }

            return SmsResult::failure(
                'ملی‌پیامک: پاسخ نامعتبر از سرور (خطای اتصال یا شبکه) — '.substr($body, 0, 120).$hint,
                $meta,
            );
        }

        if (! $response->successful() || (($json['RetStatus'] ?? null) != 1 || strtoupper((string) ($json['StrRetStatus'] ?? '')) !== 'OK')) {
            return SmsResult::failure(
                'ملی‌پیامک: '.$this->describeFailure($json),
                $json + $meta,
            );
        }

        return SmsResult::success(
            providerMessageId: (string) ($json['Value'] ?? ''),
            raw: $json + $meta,
        );
    }

    /** Map the documented failure shape to an actionable Persian message. */
    private function describeFailure(array $json): string
    {
        $value = (string) ($json['Value'] ?? '');
        $retStatus = (string) ($json['RetStatus'] ?? '?');
        $ret35 = $retStatus === '35';

        if (($message = self::VALUE_ERRORS[$value] ?? null) !== null) {
            // v0.67.0 — RetStatus=35 is the panel's GENERIC InvalidData
            // status: it rides along with every app-level rejection (the
            // official docs' own error sample is Value=-1/RetStatus=35; a
            // dummy-credential probe returns Value=0/RetStatus=35). The
            // ApiKey guidance therefore belongs ONLY where credentials are
            // the actual problem (Value=0 = bad username/ApiKey) — for -5,
            // -4, … the specific guidance stands alone, so the owner is
            // never sent hunting for API-key issues on a validation error.
            $authHint = $value === '0' ? ' — '.self::RET_35_HINT : '';

            return $message.' (کد: '.$value.')'.$authHint;
        }

        if ($ret35) {
            return self::RET_35_HINT;
        }

        return 'خطای ناشناخته (Value='.$value.', RetStatus='.$retStatus.')';
    }
}
