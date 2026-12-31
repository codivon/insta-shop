<?php

namespace App\Livewire\Seller\Auth;

use App\Models\Seller;
use App\Models\Setting;
use App\Models\Shop;
use App\Services\OtpService;
use App\Support\ActivityLogger;
use App\Support\AdminNotifier;
use App\Support\Captcha;
use App\Support\Growth;
use App\Support\Phone;
use App\Support\Subscription\SubscriptionService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.mobile-auth')]
#[Title('ورود فروشنده')]
class PhoneAuth extends Component
{
    /** login | register */
    public string $mode = 'login';

    /** phone | code */
    public string $step = 'phone';

    public string $phone = '';

    public string $instagram = '';

    public string $code = '';

    public ?string $devCode = null;

    /** null = unchecked, true = taken, false = available (register mode) */
    public ?bool $instagramTaken = null;

    public int $resendIn = 0;

    /* ── ربات‌گیر (v0.33.0): seller_login / register contexts ── */
    public string $captcha = '';

    public string $captchaToken = '';

    /* ── honeypot — must arrive empty ── */
    public string $website = '';

    public function mount(): void
    {
        // v0.49.0 — deep-link the register tab: the /shop «فروشنده شو» CTA
        // banner lands here with ?mode=register (client: banner باید «به صفحهٔ
        // ثبت‌نام فروشنده هدایت بشه»). Anything else stays on login.
        if (request()->query('mode') === 'register') {
            $this->mode = 'register';
        }

        Captcha::stampForm('seller_login');
        Captcha::stampForm('register');
        $this->regenerateCaptcha();
    }

    /** The captcha context of the CURRENT form (register vs login). */
    public function getCaptchaContextProperty(): string
    {
        return $this->mode === 'register' ? 'register' : 'seller_login';
    }

    public function getCaptchaFieldProperty(): array
    {
        return Captcha::field($this->captchaContext);
    }

    public function regenerateCaptcha(): void
    {
        $this->captcha = '';
        $this->captchaToken = '';

        Captcha::issue('seller_login');
        Captcha::issue('register');
    }

    protected function rules(): array
    {
        if ($this->step === 'code') {
            return ['code' => ['required', 'digits:6']];
        }

        return match ($this->mode) {
            'register' => [
                'phone' => ['required', 'string'],
                'instagram' => ['required', 'string', 'min:2', 'max:80', 'regex:/^[a-zA-Z0-9._]+$/u'],
            ],
            default => [
                'phone' => ['required', 'string'],
            ],
        };
    }

    protected function messages(): array
    {
        return [
            'phone.required' => 'شماره موبایل را وارد کنید.',
            'instagram.required' => 'شناسه اینستاگرام فروشگاه را وارد کنید.',
            'instagram.regex' => 'شناسه اینستاگرام فقط می‌تواند حروف انگلیسی، عدد، نقطه و زیرخط باشد.',
            'instagram.min' => 'شناسه اینستاگرام حداقل ۲ کاراکتر است.',
            'instagram.max' => 'شناسه اینستاگرام حداکثر ۸۰ کاراکتر است.',
            'code.required' => 'کد تأیید را وارد کنید.',
            'code.digits' => 'کد تأیید باید ۶ رقم باشد.',
        ];
    }

    public function updatedInstagram(string $value): void
    {
        $this->instagram = ltrim(strtolower(trim($value)), '@');
        $this->peekInstagram();
    }

    /** Live uniqueness feedback while typing the shop handle. */
    protected function peekInstagram(): void
    {
        $this->instagramTaken = null;

        if ($this->mode !== 'register' || $this->instagram === '') {
            return;
        }

        if (! preg_match('/^[a-zA-Z0-9._]{2,80}$/', $this->instagram)) {
            return; // format errors surface on submit
        }

        $this->instagramTaken = Seller::query()
            ->where('instagram_username', $this->instagram)
            ->exists();
    }

    /** Step 1 — request the OTP (login: any seller phone; register: new seller) */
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

        $purpose = $this->mode === 'register' ? 'register' : 'login';

        // v0.67.0 — «تغییر اطلاعات» / بازگشت به مرحلهٔ شماره، زنجیرهٔ کدِ
        // همان شماره را باطل نمی‌کند: تا وقتی کول‌داونِ آخرین کد سرریز است
        // هیچ کد تازه‌ای ارسال نمی‌شود و کاربر با زمانِ باقی‌ماندهٔ همان کد
        // به گام کد برمی‌گردد (owner: «همون زمانی که سپری شده برای ارسال کد
        // را باید نمایش دهد و از اول شروع نشه و کد ارسال نشه» — زمان هر کد
        // در دیتابیس ذخیره می‌شود و شمارندهٔ بعدی از همان حقیقت خوانده
        // می‌شود). این چک پیش از تایم‌ترپ/کپچاست تا کاربر واقعی بدون حل
        // دوبارهٔ کپچا به شمارنده برسد؛ گارد سوءاستفادهٔ ارسال همان کول‌داون
        // سمت سرور + سهمیه‌های ساعتی OtpService است.
        $remaining = app(OtpService::class)->cooldownRemaining($normalized, 'seller', $purpose);

        if ($remaining > 0) {
            $this->phone = $normalized;
            $this->resendIn = $remaining;
            $this->step = 'code';
            $this->dispatch('otp-countdown', seconds: $remaining);

            return;
        }

        /* ── ربات‌گیر (v0.33.0): time trap → captcha ── */
        if (! Captcha::timeTrapPassed($this->captchaContext)) {
            $this->addError('phone', 'ارسال فرم بیش از حد سریع بود — دوباره تلاش کنید.');

            return;
        }

        if (! $this->captchaOk()) {
            return;
        }

        // SECURITY: a suspended seller must not receive OTPs — reject BEFORE
        // issuing/sending any code (harassment guard + no status oracle).
        if ($this->mode !== 'register'
            && Seller::query()->where('phone', $normalized)->where('status', 'suspended')->exists()) {
            $this->addError('phone', 'حساب فروشندگی شما تعلیق شده است. با پشتیبانی تماس بگیرید.');

            return;
        }

        if ($this->mode === 'register') {
            $phoneTaken = Seller::where('phone', $normalized)->exists();
            if ($phoneTaken) {
                $this->addError('phone', 'این شماره قبلاً ثبت شده است. وارد شوید یا شماره دیگری بزنید.');

                return;
            }

            $instaTaken = Seller::where('instagram_username', $this->instagram)->exists();
            if ($instaTaken) {
                $this->addError('instagram', 'این شناسه اینستاگرام قبلاً استفاده شده است.');

                return;
            }
        } else {
            // Login — the seller must already exist. Decide BEFORE the code
            // goes out: the user must never see «کد ارسال شد» for a number
            // that can never log in (the old flow only failed at verify()).
            $seller = Seller::where('phone', $normalized)->first();

            if (! $seller) {
                $this->addError('phone', 'فروشنده‌ای با این شماره ثبت نشده است. ابتدا ثبت‌نام کنید.');

                return;
            }

            if ($seller->status === 'suspended') {
                $this->addError('phone', 'حساب فروشندگی شما تعلیق شده است. با پشتیبانی تماس بگیرید.');

                return;
            }
        }

        $result = app(OtpService::class)->send($normalized, 'seller', $purpose);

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
     * NOT a phone-form submit: no phone/instagram validation, no honeypot/
     * captcha — the server-side cooldown + hourly quotas in OtpService are
     * the abuse guard. The countdown ALWAYS restarts (success or cooldown-
     * reject), so the timer can never freeze again.
     */
    public function resendOtp(): void
    {
        if ($this->step !== 'code' || $this->phone === '') {
            return; // nothing to resend — stay silent, no validation round-trip
        }

        $this->resetErrorBag(); // clear «کد تأیید را وارد کنید» and friends

        $purpose = $this->mode === 'register' ? 'register' : 'login';

        $result = app(OtpService::class)->send($this->phone, 'seller', $purpose);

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

    /** The robot check of the current context (local or cloud driver). */
    protected function captchaOk(): bool
    {
        if (! Captcha::enabled($this->captchaContext)) {
            return true;
        }

        $field = $this->captchaField;

        $ok = $field['provider'] !== ''
            ? Captcha::verifyCloud($field['provider'], $this->captchaToken)
            : Captcha::verify($this->captchaContext, $this->captcha);

        // one-time challenge — a fresh one is issued whatever the outcome,
        // so a re-rendered form never carries a consumed puzzle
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

    /** Step 2 — verify; on register also create the seller record */
    public function verify(): void
    {
        $this->resetErrorBag();
        $this->validate();

        $purpose = $this->mode === 'register' ? 'register' : 'login';
        $result = app(OtpService::class)->verify($this->phone, 'seller', $this->code, $purpose);

        if (! $result['ok']) {
            $this->addError('code', $result['error'] ?? 'کد نامعتبر است.');

            return;
        }

        if ($this->mode === 'register') {
            // v0.84.0 — گاردِ ثبتِ تکراری در لحظهٔ verify (دابل‌کلیک / مسابقهٔ
            // دو ثبت‌نام هم‌زمان): sendOtp فقط هنگام ارسال کد چک می‌کند؛ اگر
            // بینِ ارسالِ کد و ثبت، شماره/شناسه به هر دلیل ثبت شده باشد، اینجا
            // باید پیامِ دوستانه بیاید نه خطای ۵۰۰ UNIQUE (گزارش E2E مرورگری).
            if (Seller::query()->where('phone', $this->phone)->exists()) {
                $this->addError('phone', 'این شماره در همین فاصله ثبت شد. وارد شوید.');

                return;
            }

            $instaTakenNow = Seller::query()
                ->where('instagram_username', $this->instagram)
                ->exists();

            if ($instaTakenNow) {
                $this->addError('instagram', 'این شناسه اینستاگرام در همین فاصله ثبت شده — دیگری را امتحان کنید.');

                return;
            }

            // «تایید خودکار فروشنده» (batch 79): when the admin enables it,
            // new sellers skip the pending queue entirely.
            $autoApproved = (bool) Setting::get('shops.auto_approve_seller', false);

            $seller = Seller::create([
                'phone' => $this->phone,
                'instagram_username' => $this->instagram,
                'status' => $autoApproved ? 'approved' : 'pending',
                'phone_verified_at' => now(),
                // (v0.20.0) dead key removed — last_login_at is not fillable;
                // the real write happens via forceFill below on first login.
            ]);

            // v0.53.0 — «دورهٔ معرفی مالونا»: precedence intro → trial →
            // legacy auto-free toggle. See SubscriptionService::grantWelcome().
            SubscriptionService::grantWelcome($seller);

            // v0.53.0 — funnel step 3: ثبت‌نام واقعی (seller_registered)
            Growth::trackSeller(Growth::SELLER_REGISTERED, $seller);

            ActivityLogger::log(
                'seller.new',
                'فروشنده جدید ثبت‌نام کرد — @'.$this->instagram
                    .($autoApproved ? ' (تایید خودکار)' : ' (در انتظار تایید)')
                    .' + اشتراک خوش‌آمدگویی فعال شد',
                subject: $seller,
                after: ['status' => $autoApproved ? 'approved' : 'pending'],
            );

            AdminNotifier::notify(
                'seller.new',
                'فروشنده جدید 🏪 @'.$this->instagram,
                ($autoApproved ? 'با تایید خودکار فعال شد.' : 'در انتظار تایید شماست.')
                    .' · اشتراک خوش‌آمدگویی فعال شد.',
                route('admin.users.sellers'),
                'store',
                $seller,
            );
        } else {
            $seller = Seller::where('phone', $this->phone)->first();

            if (! $seller) {
                $this->addError('code', 'فروشنده‌ای با این شماره یافت نشد. ثبت‌نام کنید.');

                return;
            }

            if ($seller->status === 'suspended') {
                $this->addError('code', 'حساب فروشندگی شما تعلیق شده است. با پشتیبانی تماس بگیرید.');

                return;
            }

            $seller->forceFill(['last_login_at' => now()])->save();
        }

        // SECURITY: session-bound login — seller sessions live 7 days
        // (see config/panels.php); a stolen cookie can no longer outlive the
        // session via a 5-year remember token. Re-auth is one cheap OTP.
        Auth::guard('seller')->login($seller, remember: false);
        session()->regenerate();

        // Every seller owns exactly one shop — create it on first login
        // (sellers may build their catalog while still pending approval).
        Shop::ensureForSeller($seller);

        $this->redirect(route('seller.home'), navigate: true);
    }

    public function setMode(string $mode): void
    {
        $this->mode = $mode === 'register' ? 'register' : 'login';
        $this->step = 'phone';
        $this->code = '';
        $this->devCode = null;
        $this->instagramTaken = null;
        $this->resetErrorBag();
        $this->regenerateCaptcha();
    }

    public function backToPhone(): void
    {
        $this->step = 'phone';
        $this->code = '';
        $this->devCode = null;
        $this->resendIn = 0;
        $this->resetErrorBag();
    }

    /** Countdown tick (wire:poll.1000ms) for the resend window */
    public function tick(): void
    {
        if ($this->resendIn > 0) {
            $this->resendIn--;
        }
    }

    public function render()
    {
        return view('livewire.seller.auth.phone-auth', [
            'captchaField' => $this->captchaField,
            'captchaContext' => $this->captchaContext,
        ]);
    }
}
