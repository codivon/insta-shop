<?php

namespace App\Livewire\Customer\Auth;

use App\Models\Customer;
use App\Services\OtpService;
use App\Support\ActivityLogger;
use App\Support\AdminNotifier;
use App\Support\Captcha;
use App\Support\Fmt;
use App\Support\Phone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.mobile-auth')]
#[Title('ورود مشتری')]
class PhoneLogin extends Component
{
    /** phone | code */
    public string $step = 'phone';

    public string $phone = '';

    public string $code = '';

    public ?string $devCode = null;

    public int $resendIn = 0;

    /** Where the login wall intercepted the visitor (persisted across the OTP steps). */
    public ?string $intent = null;

    /* ── ربات‌گیر (v0.33.0): customer_login context ── */
    public string $captcha = '';

    public string $captchaToken = '';

    /* ── honeypot — must arrive empty ── */
    public string $website = '';

    public function mount(): void
    {
        // Flash from AuthenticatePanel — grabbed into a component property
        // NOW, because the flash itself would expire before verify() runs.
        // v0.89.0 — consumed (forgotten) right away so a stale intent from
        // an old visit can never hijack a later unrelated login.
        $this->intent = session('auth-intent');
        session()->forget('auth-intent');

        Captcha::stampForm('customer_login');
        $this->regenerateCaptcha();
    }

    public function getCaptchaFieldProperty(): array
    {
        return Captcha::field('customer_login');
    }

    public function regenerateCaptcha(): void
    {
        $this->captcha = '';
        $this->captchaToken = '';

        Captcha::issue('customer_login');
    }

    protected function rules(): array
    {
        return $this->step === 'phone'
            ? ['phone' => ['required', 'string']]
            : ['code' => ['required', 'digits:6']];
    }

    protected function messages(): array
    {
        return [
            'phone.required' => 'شماره موبایل را وارد کنید.',
            'phone.string' => 'شماره موبایل نامعتبر است.',
            'code.required' => 'کد تأیید را وارد کنید.',
            'code.digits' => 'کد تأیید باید ۶ رقم باشد.',
        ];
    }

    /** Step 1 — request the OTP */
    public function sendOtp(): void
    {
        $this->resetErrorBag();
        $this->validate();

        /* ── ربات‌گیر (v0.33.0): honeypot — silent, humans always pass ── */
        if (! Captcha::honeypotPassed($this->website)) {
            $this->addError('phone', 'درخواست شما به‌عنوان ربات شناسایی و مسدود شد.');

            return;
        }

        $normalized = Phone::normalize($this->phone);

        if (! Phone::isValid($normalized)) {
            $this->addError('phone', 'شماره موبایل ایران را صحیح وارد کنید (مثال: ۰۹۱۲۳۴۵۶۷۸۹).');

            return;
        }

        // v0.67.0 — «تغییر شماره» / بازگشت به مرحلهٔ شماره، زنجیرهٔ کدِ همان
        // شماره را باطل نمی‌کند: تا وقتی کول‌داونِ آخرین کد سرریز است هیچ
        // کد تازه‌ای ارسال نمی‌شود و کاربر با زمانِ باقی‌ماندهٔ همان کد به
        // گام کد برمی‌گردد (owner: «همون زمانی که سپری شده برای ارسال کد
        // را باید نمایش دهد و از اول شروع نشه و کد ارسال نشه» — زمان هر کد
        // در دیتابیس ذخیره می‌شود و شمارندهٔ بعدی از همان حقیقت خوانده
        // می‌شود). این چک پیش از تایم‌ترپ/کپچاست تا کاربر واقعی بدون حل
        // دوبارهٔ کپچا به شمارنده برسد؛ گارد سوءاستفادهٔ ارسال همان کول‌داون
        // سمت سرور + سهمیه‌های ساعتی OtpService است.
        $remaining = app(OtpService::class)->cooldownRemaining($normalized, 'customer');

        if ($remaining > 0) {
            $this->phone = $normalized;
            $this->resendIn = $remaining;
            $this->step = 'code';
            $this->dispatch('otp-countdown', seconds: $remaining);

            return;
        }

        /* ── ربات‌گیر (v0.33.0): time trap → captcha ── */
        if (! Captcha::timeTrapPassed('customer_login')) {
            $this->addError('phone', 'ارسال فرم بیش از حد سریع بود — دوباره تلاش کنید.');

            return;
        }

        if (! $this->captchaOk()) {
            return;
        }

        // SECURITY: a blocked customer must not receive OTPs (harassment via
        // SMS + code burn) — reject BEFORE issuing/sending any code.
        if (Customer::query()->where('phone', $normalized)->where('status', 'blocked')->exists()) {
            $this->addError('phone', 'حساب شما مسدود شده است. با پشتیبانی تماس بگیرید.');

            return;
        }

        $result = app(OtpService::class)->send($normalized, 'customer');

        if (! $result['ok']) {
            if ($result['retry_after'] !== null) {
                $this->phone = $normalized;
                $this->resendIn = $result['retry_after'];
                $this->step = 'code';
                $this->dispatch('otp-countdown', seconds: $result['retry_after']);
            } else {
                $this->addError('phone', $result['error'] ?? 'ارسال کد ناموفق بود.');
            }

            return;
        }

        $this->phone = $normalized;
        $this->devCode = $result['dev_code'];
        // v0.66.0 — tiered countdown: 120s after the first code, 300s after
        // resends. v0.67.0 — both tiers read the admin's تنظیمات پیامک.
        $this->resendIn = $result['next_resend_in'] ?? OtpService::resendSeconds();
        $this->step = 'code';
        $this->code = '';
        $this->dispatch('otp-countdown', seconds: $this->resendIn);
    }

    /**
     * v0.66.0 — dedicated resend action behind «ارسال مجدد کد».
     *
     * The button used to call sendOtp() — which re-validated the EMPTY code
     * box (step = 'code' ⇒ rule code.required) and raised «کد تأیید را وارد
     * کنید» while the countdown never restarted (frozen timer). Resend is
     * NOT a phone-form submit: no phone validation, no honeypot/captcha —
     * the server-side cooldown + hourly quotas in OtpService are the abuse
     * guard. The countdown ALWAYS restarts (success or cooldown-reject), so
     * the timer can never freeze again.
     */
    public function resendOtp(): void
    {
        if ($this->step !== 'code' || $this->phone === '') {
            return; // nothing to resend — stay silent, no validation round-trip
        }

        $this->resetErrorBag(); // clear «کد تأیید را وارد کنید» and friends

        $result = app(OtpService::class)->send($this->phone, 'customer');

        if (! $result['ok']) {
            if ($result['retry_after'] !== null) {
                // still cooling down — restart the countdown from server truth
                $this->resendIn = $result['retry_after'];
                $this->dispatch('otp-countdown', seconds: $result['retry_after']);
            } else {
                $this->addError('code', $result['error'] ?? 'ارسال کد ناموفق بود.');
            }

            return;
        }

        $this->devCode = $result['dev_code'];
        $this->code = ''; // the previous code was invalidated — start fresh
        $this->resendIn = $result['next_resend_in'] ?? OtpService::resendSeconds();
        $this->dispatch('otp-countdown', seconds: $this->resendIn);
    }

    /** The robot check (local or cloud driver) of the customer_login context. */
    protected function captchaOk(): bool
    {
        if (! Captcha::enabled('customer_login')) {
            return true;
        }

        $field = $this->captchaField;

        $ok = $field['provider'] !== ''
            ? Captcha::verifyCloud($field['provider'], $this->captchaToken)
            : Captcha::verify('customer_login', $this->captcha);

        // one-time challenge — a fresh one is issued whatever the outcome
        $this->regenerateCaptcha();

        if ($ok) {
            return true;
        }

        $this->addError('captcha', 'کد امنیتی درست نیست.');

        return false;
    }

    /** Fill the code box from the on-screen test code (log driver). */
    public function autofillTestCode(): void
    {
        if ($this->devCode === null) {
            return;
        }

        $this->code = $this->devCode;
        $this->resetErrorBag('code');
        $this->dispatch('otp-autofilled');
    }

    /** Step 2 — verify & login (or auto-register) */
    public function verify(): void
    {
        $this->resetErrorBag();
        $this->validate();

        $result = app(OtpService::class)->verify($this->phone, 'customer', $this->code, 'login');

        if (! $result['ok']) {
            // قفل تلاش‌ها — failed OTP attempts count against the customer scope
            [$lockEnabled, $lockMax, $lockMinutes] = Captcha::lockout('customer');

            if ($lockEnabled) {
                $key = 'customer-login:'.sha1($this->phone.'|'.(string) request()->ip());

                RateLimiter::hit($key, $lockMinutes * 60);

                if (RateLimiter::tooManyAttempts($key, $lockMax)) {
                    $this->addError('code', 'تلاش‌های ناموفق بیش از حد مجاز است — ورود برای '
                        .Fmt::fa((int) ceil(RateLimiter::availableIn($key) / 60)).' دقیقه قفل شد.');

                    return;
                }
            }

            $this->addError('code', $result['error'] ?? 'کد نامعتبر است.');

            return;
        }

        RateLimiter::clear('customer-login:'.sha1($this->phone.'|'.(string) request()->ip()));

        $customer = Customer::firstOrCreate(
            ['phone' => $this->phone],
            ['status' => 'active', 'phone_verified_at' => now()],
        );

        // wasCreated → a brand-new visitor just became a customer
        if ($customer->wasRecentlyCreated) {
            ActivityLogger::log('customer.new', 'مشتری جدید ثبت‌نام کرد — '.Fmt::fa($this->phone), subject: $customer);

            AdminNotifier::notify(
                'customer.new',
                'مشتری جدید 👤',
                'شماره '.Fmt::fa($this->phone).' ثبت‌نام کرد.',
                route('admin.users.customers.show', $customer->id),
                'user',
                $customer,
            );
        }

        if ($customer->status === 'blocked') {
            $this->addError('code', 'حساب شما مسدود شده است. با پشتیبانی تماس بگیرید.');

            return;
        }

        $customer->forceFill([
            'phone_verified_at' => $customer->phone_verified_at ?? now(),
            'last_login_at' => now(),
        ])->save();

        // SECURITY: session-bound login (no 5-year remember cookie). The
        // customer session itself lives 30 days (config/panels.php), so the
        // UX is unchanged — but a stolen cookie can no longer outlive it.
        Auth::guard('customer')->login($customer, remember: false);
        session()->regenerate();

        // The guest cart (shared cookie) is merged by MergeGuestCart
        // middleware on the very next request — no action needed here.

        // Return the customer to where the login wall intercepted them
        // (usually «ادامه و پرداخت» / checkout) instead of the home feed —
        // the owner's rule: «اگر مشتری، در ادامه سبد خرید لاگین یا ثبت نام
        // کرد، به همون مرحله بعد از سبد خرید بره مستقیم».
        // v0.89.0 — the redirect is built from the intent's PATH ONLY and
        // resolved on the CURRENT host: browsing via www.mallona.ir while
        // APP_URL is mallona.ir (or vice versa) used to fail the old
        // full-URL prefix check and bounced the customer to the home feed
        // right after login. A path can never be cross-origin, so this is
        // safe against the client-tamperable property too.
        $fallback = route('shop.home');
        $intent = (string) ($this->intent ?? '');

        $path = is_string(parse_url($intent, PHP_URL_PATH)) ? (string) parse_url($intent, PHP_URL_PATH) : '';
        $query = parse_url($intent, PHP_URL_QUERY);
        $safeIntent = str_starts_with($path, '/')
            ? $path.(is_string($query) && $query !== '' ? '?'.$query : '')
            : '';

        $this->redirect(
            $safeIntent !== '' ? $safeIntent : $fallback,
            navigate: true,
        );
    }

    /** Step back to phone entry */
    public function backToPhone(): void
    {
        $this->step = 'phone';
        $this->code = '';
        $this->devCode = null;
        $this->resendIn = 0;
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.customer.auth.phone-login', [
            'captchaField' => $this->captchaField,
        ]);
    }
}
