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
 * MANDATES ApiKey authentication. Per the official REST docs
 * (docs.melipayamak.com), the request shape stays
 * POST https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber
 * with {username, password, text, to, bodyId} — but «password» must now
 * carry the WEB-SERVICE API KEY generated in the panel (تنظیمات وب‌سرویس),
 * no longer the panel login password. The body is sent as JSON
 * (Content-Type: application/json; charset=utf-8) exactly as the current
 * docs' cURL samples do. The stored settings key moved from
 * sms.mellipayamak.password to sms.mellipayamak.api_key so the field label
 * in the admin panel matches what MeliPayamak actually expects; the legacy
 * password value (which now only ever yields RetStatus=35) is ignored.
 * Known failure codes from the docs are mapped to actionable Persian
 * messages (-112…-108 IP/web-service ACLs, -110 ApiKey mandatory, -4 bad
 * BodyId, -5 pattern-variable mismatch, 0 bad credentials, 2 no credit,
 * 19 daily API cap, RetStatus=35 invalid data…).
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
            // Pattern mode — proven sendByBaseNumber flow: the segment
            // values joined with «;» in template-variable order.
            $segments = array_values($message->data);

            if ($segments === []) {
                return SmsResult::failure('ملی‌پیامک: پترن (BodyId='.$bodyId.') بدون مقدار متغیر رها شده است.');
            }

            // v0.60.0 — JSON body per the current official docs (the old
            // form-encoded SDK shape predates the ApiKey migration).
            // «password» carries the API key; bodyId stays an integer when
            // the stored pattern code is numeric (docs type) and keeps its
            // raw form otherwise.
            $response = Http::timeout(15)
                ->asJson()
                ->withHeaders(['Content-Type' => 'application/json; charset=utf-8'])
                ->post(
                    'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber',
                    [
                        'username' => $username,
                        'password' => $apiKey,
                        'text' => implode(';', $segments),
                        'to' => $to,
                        'bodyId' => ctype_digit($bodyId) ? (int) $bodyId : $bodyId,
                    ],
                );

            $json = $response->json() ?? [];

            // Non-JSON / empty body (network-level failure surfaced as a
            // failed response instead of an exception) — keep it explicit
            // instead of a cryptic «خطای ناشناخته».
            if ($json === [] || ! array_key_exists('RetStatus', $json)) {
                return SmsResult::failure(
                    'ملی‌پیامک: پاسخ نامعتبر از سرور (خطای اتصال یا شبکه) — '.substr(trim((string) $response->body()), 0, 120),
                    $json,
                );
            }

            if (! $response->successful() || (($json['RetStatus'] ?? null) != 1 || strtoupper((string) ($json['StrRetStatus'] ?? '')) !== 'OK')) {
                return SmsResult::failure(
                    'ملی‌پیامک: '.$this->describeFailure($json),
                    $json,
                );
            }

            return SmsResult::success(
                providerMessageId: (string) ($json['Value'] ?? ''),
                raw: $json,
            );
        } catch (ConnectionException $e) {
            return SmsResult::failure('ملی‌پیامک: خطای اتصال — '.$e->getMessage());
        } catch (\Throwable $e) {
            return SmsResult::failure('ملی‌پیامک: '.$e->getMessage());
        }
    }

    /** Map the documented failure shape to an actionable Persian message. */
    private function describeFailure(array $json): string
    {
        $value = (string) ($json['Value'] ?? '');
        $retStatus = (string) ($json['RetStatus'] ?? '?');
        $ret35 = $retStatus === '35';

        if (($message = self::VALUE_ERRORS[$value] ?? null) !== null) {
            // RetStatus=35 is the signature of the ApiKey-migration auth
            // rejection — always append the guidance even when the Value
            // code already carries its own meaning.
            return $message.' (کد: '.$value.')'.($ret35 ? ' — '.self::RET_35_HINT : '');
        }

        if ($ret35) {
            return self::RET_35_HINT;
        }

        return 'خطای ناشناخته (Value='.$value.', RetStatus='.$retStatus.')';
    }
}
