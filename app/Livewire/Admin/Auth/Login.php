<?php

namespace App\Livewire\Admin\Auth;

use App\Models\Admin;
use App\Support\ActivityLogger;
use App\Support\AdminNotifier;
use App\Support\AdminTwoFactor;
use App\Support\Captcha;
use App\Support\Fmt;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin login — v0.33.0: robot check is now the platform-wide Captcha
 * service (image / SVG math / hCaptcha / Turnstile / reCAPTCHA, chosen per
 * Developer Settings → امنیت → ربات‌گیر) and after the password check a
 * 6-digit two-factor code (email/SMS/both) can be required.
 *
 * Brute-force guard (قفل تلاش‌ها): configurable in Developer Settings →
 * امنیت → قفل تلاش‌ها (security.lockout.admin.*).
 *
 * SECURITY (three independent buckets — one leaked bucket must never
 * mean unlimited guessing):
 *  - email+IP   : the classic per-administrator bucket
 *  - email only : distributed attacks (IP rotation) still hit a
 *                 GLOBAL ceiling per account
 *  - IP only    : one source hammering many accounts is capped
 */
#[Layout('layouts.admin-auth')]
#[Title('ورود مدیر')]
class Login extends Component
{
    /** password | code — the 2FA step */
    public string $step = 'password';

    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    /* ── robot check — the answer lives ONLY in the session ── */
    public string $captcha = '';

    /** hCaptcha / Turnstile / reCAPTCHA widget response (cloud drivers) */
    public string $captchaToken = '';

    /* ── honeypot — must arrive empty (bots autofill it) ── */
    public string $website = '';

    /* ── 2FA code step ── */
    public string $twoFactorCode = '';

    public function mount(): void
    {
        // A 2FA challenge may already be pending (refresh / Livewire reload).
        if (AdminTwoFactor::pending()) {
            $this->step = 'code';
        }

        $this->regenerateCaptcha();
        Captcha::stampForm('admin_login');
    }

    /**
     * Fresh challenge for the CURRENT driver of the admin_login context.
     */
    public function regenerateCaptcha(): void
    {
        $this->captcha = '';
        $this->captchaToken = '';

        Captcha::issue('admin_login');
    }

    /** Render data for the blade (driver + image/svg/site key). */
    public function getCaptchaFieldProperty(): array
    {
        return Captcha::field('admin_login');
    }

    protected function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    protected function messages(): array
    {
        return [
            'email.required' => 'ایمیل را وارد کنید.',
            'email.email' => 'ایمیل معتبر وارد کنید.',
            'password.required' => 'رمز عبور را وارد کنید.',
        ];
    }

    protected function limiterKeys(): array
    {
        $email = sha1(mb_strtolower(trim($this->email)));
        $ip = sha1((string) request()->ip());

        return [
            'admin-login:'.sha1($email.'|'.$ip),
            'admin-login-email:'.$email,
            'admin-login-ip:'.$ip,
        ];
    }

    protected function lockoutConfig(): array
    {
        [$enabled, $max, $minutes] = Captcha::lockout('admin');

        return [$enabled, $max, $minutes];
    }

    /* ══════════════════════════ STEP 1: password ══════════════════════════ */

    public function login(): void
    {
        $this->resetErrorBag();
        $this->validate();

        /* ── honeypot — a filled field is proof of bot intent ── */
        if (! Captcha::honeypotPassed($this->website)) {
            $this->addError('email', 'درخواست شما به‌عنوان ربات شناسایی و مسدود شد.');

            return;
        }

        /* ── time trap — submissions faster than humanly possible are rejected ── */
        if (! Captcha::timeTrapPassed('admin_login')) {
            $this->addError('captcha', 'ارسال فرم بیش از حد سریع بود — دوباره تلاش کنید.');

            return;
        }

        /* ── robot check first — captcha failures are throttled per IP ── */
        if (! $this->checkCaptcha()) {
            return;
        }

        [$enabled, $max, $minutes] = $this->lockoutConfig();

        $keys = $this->limiterKeys();

        if ($enabled) {
            // email-only bucket gets a wider ceiling (one admin from several IPs
            // is normal); the IP-only bucket covers many-accounts-one-source.
            $ceilings = [$max, $max * 3, $max * 6];

            foreach (array_map(null, $keys, $ceilings) as [$key, $ceiling]) {
                if (RateLimiter::tooManyAttempts($key, $ceiling)) {
                    $seconds = max(
                        RateLimiter::availableIn($key),
                        RateLimiter::availableIn($keys[0]),
                    );

                    $this->notifyLockoutOnce($keys[0], $minutes);

                    $this->addError('email', 'به دلیل تلاش‌های ناموفق مکرر، ورود موقتاً قفل شده است. لطفاً '
                        .Fmt::fa((int) ceil($seconds / 60)).' دقیقه دیگر دوباره تلاش کنید.');

                    return;
                }
            }
        }

        $ok = Auth::guard('admin')->validate(
            ['email' => $this->email, 'password' => $this->password],
        );

        if (! $ok) {
            if ($enabled) {
                foreach (array_map(null, $keys, [$max, $max * 3, $max * 6]) as [$key, $ceiling]) {
                    RateLimiter::hit($key, $minutes * 60);
                }

                $left = max(0, $max - RateLimiter::attempts($keys[0]));

                $this->addError('email', 'ایمیل یا رمز عبور نادرست است.'
                    .($left > 0 && $left <= 2 ? ' '.Fmt::fa($left).' تلاش باقی مانده است.' : ''));
            } else {
                $this->addError('email', 'ایمیل یا رمز عبور نادرست است.');
            }

            // a failed attempt must NEVER keep the same captcha alive
            $this->regenerateCaptcha();

            return;
        }

        /** @var Admin $admin */
        $admin = Admin::query()->where('email', mb_strtolower(trim($this->email)))->first();

        /* ── STEP 2: two-factor — the session is NOT authenticated yet ── */
        if (AdminTwoFactor::enabled() && $admin !== null) {
            $result = AdminTwoFactor::issue($admin);

            if ($result['ok']) {
                $this->step = 'code';
                $this->twoFactorCode = '';

                return;
            }

            AdminTwoFactor::reset();
            $this->addError('email', $result['error'] ?? 'ارسال کد دومرحله‌ای ناموفق بود.');

            return;
        }

        $this->completeLogin($admin);
    }

    /* ══════════════════════════ STEP 2: 2FA code ══════════════════════════ */

    public function verifyTwoFactor(): void
    {
        $this->resetErrorBag();
        $this->validate(['twoFactorCode' => ['required', 'digits:6']], [
            'twoFactorCode.required' => 'کد تأیید را وارد کنید.',
            'twoFactorCode.digits' => 'کد تأیید باید ۶ رقم باشد.',
        ]);

        $adminId = session(AdminTwoFactor::SESSION_PENDING);

        $admin = $adminId ? Admin::find($adminId) : null;

        if ($admin === null) {
            $this->step = 'password';
            $this->addError('email', 'نشست ورود منقضی شده است — دوباره وارد شوید.');

            return;
        }

        if (! AdminTwoFactor::verify($this->twoFactorCode)) {
            $this->addError('twoFactorCode', 'کد وارد شده نادرست است یا منقضی شده (حداکثر ۵ تلاش در ۵ دقیقه).');

            return;
        }

        $this->completeLogin($admin);
    }

    /** Resend the 2FA code (v0.67.0 — tiered cooldown: first 120s, then 300s). */
    public function resendTwoFactor(): void
    {
        if (AdminTwoFactor::resendIn() > 0) {
            $this->addError('twoFactorCode', 'برای ارسال مجدد '.Fmt::fa(AdminTwoFactor::resendIn()).' ثانیه صبر کنید.');

            return;
        }

        $adminId = session(AdminTwoFactor::SESSION_PENDING);

        $admin = $adminId ? Admin::find($adminId) : null;

        if ($admin === null) {
            $this->step = 'password';

            return;
        }

        $result = AdminTwoFactor::issue($admin);

        if (! $result['ok']) {
            $this->addError('twoFactorCode', $result['error'] ?? 'ارسال مجدد ناموفق بود.');

            return;
        }

        // v0.67.0 — the countdown restarts from SERVER truth (the new tier:
        // 300s after any resend) instead of the stale client-side number.
        $this->dispatch('otp-countdown', seconds: AdminTwoFactor::resendIn());
    }

    /** Go back to the password step (drop the pending challenge). */
    public function backToPassword(): void
    {
        AdminTwoFactor::reset();
        $this->step = 'password';
        $this->twoFactorCode = '';
        $this->resetErrorBag();
        $this->regenerateCaptcha();
    }

    /* ══════════════════════════ internals ══════════════════════════ */

    /**
     * The robot check for every submit path: local drivers verify the typed
     * answer; cloud drivers verify the widget token server-side (fail-closed).
     */
    protected function checkCaptcha(): bool
    {
        if (! Captcha::enabled('admin_login')) {
            return true;
        }

        $field = Captcha::field('admin_login');

        if ($field['provider'] !== '') {
            $ok = Captcha::verifyCloud($field['provider'], $this->captchaToken);
        } else {
            $ok = Captcha::verify('admin_login', $this->captcha);
        }

        if ($ok) {
            return true;
        }

        $captchaKey = 'admin-captcha-fail:'.sha1((string) request()->ip());

        RateLimiter::hit($captchaKey, 600);

        if (RateLimiter::tooManyAttempts($captchaKey, 15)) {
            $this->addError('captcha', 'تلاش‌های ناموفق بیش از حد مجاز است. چند دقیقه دیگر دوباره تلاش کنید.');
        } else {
            $this->addError('captcha', 'کد امنیتی درست نیست.');
            $this->regenerateCaptcha();
        }

        return false;
    }

    /** The user passed every gate — authenticate, log and redirect. */
    protected function completeLogin(?Admin $admin): void
    {
        if ($admin === null) {
            $this->addError('email', 'کاربر یافت نشد.');

            return;
        }

        Auth::guard('admin')->login($admin, $this->remember);

        session()->regenerate();

        $admin->forceFill(['last_login_at' => now()])->save();

        ActivityLogger::log('auth.login', 'مدیر «'.$admin->name.'» وارد پنل مدیریت شد');

        $this->redirect(route('admin.dashboard'), navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.auth.login', [
            'captchaField' => $this->captchaField,
        ]);
    }

    /**
     * Notify about a lockout ONCE per lockout window — an attacker hammering
     * a locked account must not be able to flood the admin notification feed.
     */
    protected function notifyLockoutOnce(string $primaryKey, int $minutes): void
    {
        $flag = 'admin-lockout-notified:'.sha1($primaryKey);

        if (! Cache::add($flag, true, now()->addMinutes($minutes))) {
            return;
        }

        ActivityLogger::log('security.lockout', 'ورود پنل مدیریت موقتاً قفل شد — تلاش‌های ناموفق مکرر برای '.$this->email);

        AdminNotifier::notify(
            'security.lockout',
            'قفل ورود پنل مدیریت 🔒',
            'تلاش‌های ناموفق مکرر برای '.$this->email.' — ورود '.Fmt::fa($minutes).' دقیقه قفل شد.',
            route('admin.developer.settings'),
            'shield',
        );
    }
}
