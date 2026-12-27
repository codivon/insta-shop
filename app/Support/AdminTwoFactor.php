<?php

namespace App\Support;

use App\Models\Admin;
use App\Models\Setting;
use App\Services\OtpService;
use App\Support\Sms\SmsTemplates;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;

/**
 * v0.33.0 — Admin two-factor authentication (ورود دومرحله‌ای مدیر).
 *
 * After the password check succeeds, a 6-digit one-time code is required
 * (۵ تلاش در ۵ دقیقه، ارسال مجدد هر ۱ دقیقه). Delivery channels — chosen
 * in Developer Settings → امنیت → 2FA:
 *   email — the admin's registered e-mail (Laravel Mail)
 *   sms   — the «شماره تلفن مدیر» from security.two_factor.admin_phone
 *           through the «admin.two_factor» SMS template (مرکز پیامک،
 *           pattern-based like every other provider send — v0.58.0)
 *   both  — simultaneously
 *
 * SECURITY: the code is stored in the session ONLY as an HMAC digest
 * (same scheme as OtpService) — a leaked session dump reveals nothing.
 * The pending login is identified by the admin id in the session; a
 * successful verify() hands the id to Auth::loginUsingId().
 */
class AdminTwoFactor
{
    public const SESSION_PENDING = 'two_factor_pending_admin';

    public const SESSION_CODE = 'two_factor_code_digest';

    public const SESSION_ISSUED_AT = 'two_factor_issued_at';

    public const SESSION_EMAIL_SENT = 'two_factor_email_ok';

    /**
     * v0.64.0 — the code validity follows the same admin knob as the login
     * OTP (تنظیمات پیامک → «اعتبار کد ورود (OTP) — دقیقه»): the number in
     * the SMS («اعتبار: {minutes} دقیقه») is ALWAYS the number the verify
     * window actually enforces (fallback = OtpService::EXPIRY_MINUTES = 5).
     */
    public static function codeTtlMinutes(): int
    {
        return OtpService::expiryMinutes();
    }

    public const MAX_ATTEMPTS = 5;

    public const RESEND_SECONDS = 60;

    /** Master switch. */
    public static function enabled(): bool
    {
        try {
            if (! SchemaReady::check('settings')) {
                return false;
            }

            return (bool) Setting::get('security.two_factor.enabled', false);
        } catch (\Throwable) {
            return false;
        }
    }

    /** email | sms | both */
    public static function channel(): string
    {
        try {
            $channel = (string) Setting::get('security.two_factor.channel', 'email');
        } catch (\Throwable) {
            $channel = 'email';
        }

        return in_array($channel, ['email', 'sms', 'both'], true) ? $channel : 'email';
    }

    /** Admin mobile for the SMS channel (Developer Settings → 2FA). */
    public static function adminPhone(): string
    {
        try {
            return Phone::normalize((string) Setting::get('security.two_factor.admin_phone', ''));
        } catch (\Throwable) {
            return '';
        }
    }

    /** A pending 2FA challenge is on the table? */
    public static function pending(): bool
    {
        return Session::get(self::SESSION_PENDING) !== null;
    }

    /**
     * Generate + deliver the code for a password-verified admin.
     *
     * @return array{ok: bool, error: ?string}
     */
    public static function issue(Admin $admin): array
    {
        $channel = self::channel();

        $email = trim((string) $admin->email);
        $phone = self::adminPhone();

        if (in_array($channel, ['email', 'both'], true) && $email === '') {
            return ['ok' => false, 'error' => 'کانال ایمیل فعال است اما هیچ ایمیلی برای این مدیر ثبت نشده — کانال دیگری را انتخاب یا ایمیل مدیر را تکمیل کنید.'];
        }

        if (in_array($channel, ['sms', 'both'], true) && $phone === '') {
            return ['ok' => false, 'error' => 'کانال پیامک فعال است اما «شماره تلفن مدیر» تنظیم نشده — آن را در همین بخش وارد کنید.'];
        }

        $code = (string) random_int(100000, 999999);
        $minutes = self::codeTtlMinutes();

        Session::put(self::SESSION_PENDING, $admin->id);
        Session::put(self::SESSION_CODE, hash_hmac('sha256', $code, (string) config('app.key')));
        Session::put(self::SESSION_ISSUED_AT, now()->timestamp);

        $errors = [];

        if (in_array($channel, ['email', 'both'], true)) {
            try {
                Mail::raw(self::emailBody($code), function ($message) use ($admin) {
                    $message->to((string) $admin->email)
                        ->subject('کد ورود دومرحله‌ای — '.config('app.name'));
                });

                Session::put(self::SESSION_EMAIL_SENT, true);
            } catch (\Throwable $e) {
                report($e);

                $errors[] = 'ارسال ایمیل ناموفق بود.';
            }
        }

        if (in_array($channel, ['sms', 'both'], true)) {
            // v0.58.0 — through the «قالب‌های پیامک» center like every other
            // send: editable body, own pattern code, audit row + skipped
            // status when the admin disabled the template.
            $result = SmsTemplates::send(
                'admin.two_factor',
                $phone,
                ['code' => $code, 'minutes' => (string) $minutes],
                'admin',
            );

            if (! $result->ok) {
                $errors[] = 'ارسال پیامک ناموفق بود: '.($result->error ?: 'خطای ناشناخته');
            }
        }

        if ($errors !== []) {
            // never leave a usable code behind a failed delivery
            self::reset();

            return ['ok' => false, 'error' => implode(' ', $errors).' کد صادر نشد — تنظیمات ارسال را بررسی کنید.'];
        }

        ActivityLogger::log('security.two_factor', 'کد ورود دومرحله‌ای برای «'.$admin->name.'» ارسال شد (کانال: '.self::channelLabel().')');

        return ['ok' => true, 'error' => null];
    }

    /** Seconds until a resend is allowed (0 = allowed now). */
    public static function resendIn(): int
    {
        $issuedAt = (int) Session::get(self::SESSION_ISSUED_AT, 0);

        if ($issuedAt === 0) {
            return 0;
        }

        return max(0, self::RESEND_SECONDS - (now()->timestamp - $issuedAt));
    }

    /**
     * Verify a typed code. Consumes the challenge on success; failed
     * attempts are capped (۵ تلاش در ۵ دقیقه per session+IP).
     */
    public static function verify(string $code): bool
    {
        $limiterKey = 'two-factor:'.sha1(Session::getId().'|'.(string) request()->ip());

        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_ATTEMPTS)) {
            return false;
        }

        $digest = (string) Session::get(self::SESSION_CODE, '');
        $issuedAt = (int) Session::get(self::SESSION_ISSUED_AT, 0);

        if ($digest === '' || $issuedAt === 0) {
            return false;
        }

        if ((now()->timestamp - $issuedAt) > self::codeTtlMinutes() * 60) {
            self::reset();

            return false;
        }

        $typed = hash_hmac('sha256', Captcha::normalizeDigits($code), (string) config('app.key'));

        if (! hash_equals($digest, $typed)) {
            RateLimiter::hit($limiterKey, self::codeTtlMinutes() * 60);

            return false;
        }

        self::reset();
        RateLimiter::clear($limiterKey);

        return true;
    }

    /** Drop the pending challenge (logout / password step re-run). */
    public static function reset(): void
    {
        Session::forget([
            self::SESSION_PENDING,
            self::SESSION_CODE,
            self::SESSION_ISSUED_AT,
            self::SESSION_EMAIL_SENT,
        ]);
    }

    public static function channelLabel(): string
    {
        return match (self::channel()) {
            'sms' => 'پیامک',
            'both' => 'ایمیل + پیامک',
            default => 'ایمیل',
        };
    }

    protected static function emailBody(string $code): string
    {
        return "کد ورود دومرحله‌ای شما:\n\n".$code."\n\nاین کد تا ".self::codeTtlMinutes()." دقیقه اعتبار دارد و فقط یک‌بار قابل استفاده است.\nاگر شما درخواست این کد نداده‌اید، رمز عبور خود را فوراً تغییر دهید.";
    }
}
