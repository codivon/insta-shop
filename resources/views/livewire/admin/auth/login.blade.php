<div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-900/5 dark:border-slate-800 dark:bg-slate-900">

    {{-- honeypot — invisible to humans, autofilled by bots --}}
    @include('partials.honeypot')

    {{-- ═══════════ STEP 2: two-factor code ═══════════ --}}
    @if ($step === 'code')
        <form wire:submit="verifyTwoFactor" class="space-y-4" x-data="{ countdown: {{ \App\Support\AdminTwoFactor::resendIn() }}, tick() { if (this.countdown > 0) setTimeout(() => { this.countdown--; this.tick() }, 1000) }, init() { this.tick(); window.addEventListener('otp-countdown', (e) => { this.countdown = (e.detail ?? {}).seconds ?? 0 }) } }" x-init="init()">
            <div class="flex items-center gap-2 rounded-2xl border border-primary-200 bg-primary-50 px-4 py-3 text-xs font-bold text-primary-700 dark:border-primary-900 dark:bg-primary-950/40 dark:text-primary-300">
                <x-icon name="smartphone" class="size-4 shrink-0" />
                کد ۶ رقمی به {{ \App\Support\AdminTwoFactor::channelLabel() }} ارسال شد — {{ \App\Support\Fmt::fa(\App\Support\AdminTwoFactor::codeTtlMinutes()) }} دقیقه اعتبار دارد.
            </div>

            <div>
                <label for="twoFactorCode" class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">کد تأیید دومرحله‌ای</label>
                <input id="twoFactorCode" type="tel" inputmode="numeric" pattern="[0-9]*" dir="ltr"
                       placeholder="------"
                       maxlength="6" autocomplete="one-time-code" autocapitalize="none" spellcheck="false"
                       class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-center text-lg font-black tracking-[0.4em] shadow-sm outline-none transition placeholder:text-slate-300 focus:border-primary-500 focus:ring-4 focus:ring-primary-500/15 dark:border-slate-700 dark:bg-slate-950 dark:placeholder:text-slate-600"
                       wire:model="twoFactorCode" required autofocus>
                @error('twoFactorCode') <p class="mt-1.5 text-[11px] font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-2xl bg-primary-600 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-primary-600/25 transition hover:bg-primary-700 active:scale-[.98] disabled:opacity-60"
                    wire:loading.attr="disabled" wire:target="verifyTwoFactor">
                <span wire:loading wire:target="verifyTwoFactor" class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                تأیید و ورود
            </button>

            <div class="flex items-center justify-between text-xs">
                <button type="button" wire:click="resendTwoFactor" x-show="countdown === 0" wire:loading.attr="disabled" wire:target="resendTwoFactor"
                        class="font-bold text-primary-600 transition hover:text-primary-700 dark:text-primary-400">
                    ارسال مجدد کد
                </button>
                <span x-show="countdown > 0" class="text-slate-400">ارسال مجدد تا <span x-text="countdown"></span> ثانیه دیگر</span>
                <button type="button" wire:click="backToPassword" class="font-semibold text-slate-400 transition hover:text-slate-600">
                    بازگشت
                </button>
            </div>
        </form>
    @else
        {{-- ═══════════ STEP 1: password ═══════════ --}}
        <form wire:submit="login" class="space-y-4">
            <div>
                <label for="email" class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">ایمیل</label>
                <input id="email" type="email" dir="ltr" autocomplete="email"
                       placeholder="admin@example.com"
                       class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-left text-sm font-bold shadow-sm outline-none transition placeholder:text-slate-300 focus:border-primary-500 focus:ring-4 focus:ring-primary-500/15 dark:border-slate-700 dark:bg-slate-950 dark:placeholder:text-slate-600"
                       wire:model="email" required autofocus>
                @error('email') <p class="mt-1.5 text-[11px] font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">رمز عبور</label>
                <input id="password" type="password" dir="ltr" autocomplete="current-password"
                       placeholder="••••••••"
                       class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-left text-sm font-bold shadow-sm outline-none transition placeholder:text-slate-300 focus:border-primary-500 focus:ring-4 focus:ring-primary-500/15 dark:border-slate-700 dark:bg-slate-950 dark:placeholder:text-slate-600"
                       wire:model="password" required>
                @error('password') <p class="mt-1.5 text-[11px] font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            {{-- ── robot check — the platform-wide Captcha service:
                 noisy PNG / SVG math with Persian digits / cloud widget.
                 Rendered ONLY when the admin enabled the ربات‌گیر for this
                 point in Developer Settings → امنیت. --}}
            @if (\App\Support\Captcha::enabled('admin_login'))
                <div>
                    <label for="captcha" class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">کد امنیتی (ربات نیستید؟)</label>
                    @if ($captchaField['provider'] !== '')
                        @php($widgetIds = ['hcaptcha' => 'h-captcha-response', 'turnstile' => 'cf-turnstile-response', 'recaptcha' => 'g-recaptcha-response'])
                        <div x-data="{ token: '' }"
                             x-on:livewire:navigated.window="location.reload()"
                             class="flex items-center gap-2">
                            @if ($captchaField['provider'] === 'turnstile')
                                <div class="cf-turnstile" data-sitekey="{{ $captchaField['site_key'] }}"
                                     data-callback="adminCaptchaToken"></div>
                            @elseif ($captchaField['provider'] === 'recaptcha')
                                <div class="g-recaptcha" data-sitekey="{{ $captchaField['site_key'] }}"
                                     data-callback="adminCaptchaToken"></div>
                            @elseif ($captchaField['provider'] === 'hcaptcha')
                                <div class="h-captcha" data-sitekey="{{ $captchaField['site_key'] }}"
                                     data-callback="adminCaptchaToken"></div>
                            @endif
                            <input type="hidden" wire:model="captchaToken" value="">
                        </div>
                        <script>
                            function adminCaptchaToken(token) {
                                const el = document.querySelector('[wire\\:model="captchaToken"]');
                                if (el) el.value = token;
                                el?.dispatchEvent(new Event('input'));
                            }
                        </script>
                        @if ($captchaField['provider'] === 'turnstile')
                            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                        @elseif ($captchaField['provider'] === 'recaptcha')
                            <script src="https://www.google.com/recaptcha/api.js" async defer></script>
                        @elseif ($captchaField['provider'] === 'hcaptcha')
                            <script src="https://js.hcaptcha.com/1/api.js" async defer></script>
                        @endif
                    @elseif ($captchaField['image'] !== '')
                        <div class="flex items-center gap-2">
                            <img src="{{ $captchaField['image'] }}" alt="کد امنیتی" width="190" height="60"
                                 wire:key="captcha-img"
                                 class="h-[52px] w-[164px] shrink-0 select-none rounded-2xl border border-dashed border-primary-300 object-cover dark:border-primary-800"
                                 draggable="false">
                            <input id="captcha" type="tel" inputmode="numeric" pattern="[0-9]*" dir="ltr"
                                   placeholder="کد را وارد کنید"
                                   maxlength="6" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false"
                                   class="h-[52px] w-full rounded-2xl border border-slate-300 bg-white px-4 text-center text-sm font-bold shadow-sm outline-none transition placeholder:text-slate-300 focus:border-primary-500 focus:ring-4 focus:ring-primary-500/15 dark:border-slate-700 dark:bg-slate-950 dark:placeholder:text-slate-600"
                                   wire:model="captcha">
                            <button type="button" wire:click="regenerateCaptcha" wire:loading.attr="disabled" wire:target="regenerateCaptcha"
                                    class="grid size-[52px] shrink-0 place-items-center rounded-2xl border border-slate-200 text-slate-400 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-700 dark:hover:text-primary-400"
                                    aria-label="تعویض کد امنیتی" title="تعویض کد امنیتی">
                                <x-icon name="rotate" class="size-4.5" />
                            </button>
                        </div>
                    @else
                        <div class="flex items-center gap-2">
                            <span class="flex h-[52px] w-[164px] shrink-0 select-none items-center justify-center overflow-hidden rounded-2xl border border-dashed border-primary-300 bg-primary-50 dark:border-primary-800 dark:bg-primary-950/40">
                                {!! $captchaField['svg'] !!}
                            </span>
                            <input id="captcha" type="tel" inputmode="numeric" pattern="[0-9]*" dir="ltr"
                                   placeholder="پاسخ را وارد کنید"
                                   maxlength="6" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false"
                                   class="h-[52px] w-full rounded-2xl border border-slate-300 bg-white px-4 text-center text-sm font-bold shadow-sm outline-none transition placeholder:text-slate-300 focus:border-primary-500 focus:ring-4 focus:ring-primary-500/15 dark:border-slate-700 dark:bg-slate-950 dark:placeholder:text-slate-600"
                                   wire:model="captcha">
                            <button type="button" wire:click="regenerateCaptcha" wire:loading.attr="disabled" wire:target="regenerateCaptcha"
                                    class="grid size-[52px] shrink-0 place-items-center rounded-2xl border border-slate-200 text-slate-400 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-700 dark:hover:text-primary-400"
                                    aria-label="تعویض کد امنیتی" title="تعویض کد امنیتی">
                                <x-icon name="rotate" class="size-4.5" />
                            </button>
                        </div>
                    @endif
                    @error('captcha') <p class="mt-1.5 text-[11px] font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>
            @endif

            <label class="flex cursor-pointer items-center gap-2 text-xs font-bold text-slate-500 dark:text-slate-400">
                <input type="checkbox" wire:model="remember"
                       class="size-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500/30 dark:border-slate-600 dark:bg-slate-950">
                مرا به خاطر بسپار
            </label>

            <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-2xl bg-primary-600 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-primary-600/25 transition hover:bg-primary-700 active:scale-[.98] disabled:opacity-60"
                    wire:loading.attr="disabled" wire:target="login">
                <span wire:loading wire:target="login" class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                ورود به پنل مدیریت
            </button>
        </form>
    @endif

    <p class="mt-4 text-center text-[11px] text-slate-400">
        <a href="{{ route('landing') }}" class="font-semibold transition hover:text-primary-600 dark:hover:text-primary-400">بازگشت به صفحه اصلی</a>
    </p>
</div>

@once
    @push('scripts')
        <script>
            /* v0.64.0 — WEB OTP + AUTO-SUBMIT for the admin two-factor step
               (owner: «سمت ورود پنل مدیریت هم یه کاری کن خودش از sms بخونه»).
               The «admin.two_factor» SMS now ends with the machine line
               «@mallona.ir #{code}» (the owner's exact panel pattern —
               repeated {1}), so Android Chrome binds the code to this
               origin through the WebOTP API and iOS Safari 16+ offers it
               via autocomplete="one-time-code" (already on the input).
               The 2FA step appears through a Livewire morph (password →
               code), so a MutationObserver watches for #twoFactorCode and
               starts the listener the moment the box lands — same shape as
               the customer/seller OTP views. Unsupported browsers stay
               manual and silent. */
            let adminWebOtpAbort = null;

            function startAdminWebOtp() {
                if (! ('OTPCredential' in window)) return;

                adminWebOtpAbort?.abort(); // a resend supersedes the old listener
                adminWebOtpAbort = new AbortController();
                const stop = () => adminWebOtpAbort?.abort();

                window.addEventListener('pagehide', stop, { once: true });
                document.addEventListener('livewire:navigate', stop, { once: true });

                navigator.credentials.get({
                    otp: { transport: ['sms'] },
                    signal: adminWebOtpAbort.signal,
                }).then((credential) => {
                    const code = (credential?.code ?? '').replace(/\D/g, '');
                    const box  = document.getElementById('twoFactorCode');
                    if (! code || ! box) return;
                    box.value = code;
                    box.dispatchEvent(new Event('input', { bubbles: true }));
                }).catch(() => { /* aborted / unsupported — manual entry stays */ });
            }

            /* v0.49 parity — AUTO-SUBMIT the moment the 6th digit lands
               (typed, pasted or WebOTP-filled): the admin should never
               have to hunt for the تأیید button. Same 150ms settle tick. */
            function adminAutoSubmitOtp(box) {
                const form = box && box.closest && box.closest('form');
                if (! form) return;
                if (form.dataset.otpAuto === '1') return;
                form.dataset.otpAuto = '1';
                setTimeout(() => {
                    form.dataset.otpAuto = '';
                    form.requestSubmit
                        ? form.requestSubmit()
                        : form.dispatchEvent(new Event('submit', { cancelable: true }));
                }, 150);
            }

            document.addEventListener('input', (e) => {
                const el = e.target;
                if (! el || el.id !== 'twoFactorCode') return;
                if (el.value.replace(/\D/g, '').length < 6) return;
                adminAutoSubmitOtp(el);
            });

            // watch for the 2FA box appearing through Livewire morphs
            const armAdminOtp = () => {
                if (! document.getElementById('twoFactorCode')) return;
                startAdminWebOtp();
            };

            armAdminOtp(); // a pending challenge on mount

            const adminOtpObserver = new MutationObserver(armAdminOtp);

            adminOtpObserver.observe(document.body, { childList: true, subtree: true });
        </script>
    @endpush
@endonce
