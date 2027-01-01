<div class="mx-auto flex w-full max-w-sm flex-1 flex-col">
    <h1 class="text-xl font-extrabold">
        {{ $step === 'phone' ? 'ورود | ثبت‌نام' : 'کد تأیید' }}
    </h1>
    <p class="mt-2 text-xs leading-6 text-slate-500 dark:text-slate-400">
        {{ $step === 'phone'
            ? 'شماره موبایل خود را وارد کنید؛ کد تأیید برایتان پیامک می‌شود.'
            : 'کد ۶ رقمی ارسال‌شده به شماره '.\App\Support\Phone::pretty($phone).' را وارد کنید.' }}
    </p>

    {{-- ───────── Step 1: phone ───────── --}}
    @if ($step === 'phone')
        <form wire:submit="sendOtp" class="mt-6 space-y-4">
            @include('partials.honeypot')
            @include('partials.captcha-field', ['context' => 'customer_login', 'field' => $captchaField])
            <div>
                <label for="phone" class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">شماره موبایل</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 grid place-items-center text-slate-400">
                        <x-icon name="phone" class="size-4.5" />
                    </span>
                    <input id="phone" type="tel" inputmode="tel" dir="ltr" autocomplete="tel"
                           placeholder="0912 345 6789"
                           class="w-full rounded-2xl border border-slate-300 bg-white py-3.5 pl-11 pr-4 text-left text-sm font-bold tracking-wider shadow-sm outline-none transition placeholder:text-slate-300 focus:border-primary-500 focus:ring-4 focus:ring-primary-500/15 dark:border-slate-700 dark:bg-slate-900 dark:placeholder:text-slate-600"
                           wire:model="phone" required autofocus>
                </div>
                @error('phone') <p class="mt-1.5 text-[11px] font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-2xl bg-primary-600 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-primary-600/25 transition hover:bg-primary-700 active:scale-[.98] disabled:opacity-60"
                    wire:loading.attr="disabled" wire:target="sendOtp">
                <span wire:loading wire:target="sendOtp" class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                دریافت کد تأیید
            </button>
        </form>
    @endif

    {{-- ───────── Step 2: code ───────── --}}
    @if ($step === 'code')
        <form wire:submit="verify" class="mt-6 space-y-4">
            <div>
                <label for="code" class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">کد تأیید</label>
                <input id="code" type="text" inputmode="numeric" dir="ltr" maxlength="6" autocomplete="one-time-code"
                       placeholder="······"
                       class="w-full rounded-2xl border border-slate-300 bg-white py-4 text-center text-2xl font-black tracking-[.6em] text-slate-800 shadow-sm outline-none transition placeholder:tracking-[.6em] placeholder:text-slate-300 focus:border-primary-500 focus:ring-4 focus:ring-primary-500/15 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:placeholder:text-slate-600"
                       wire:model="code" required autofocus>
                @error('code') <p class="mt-1.5 text-[11px] font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            {{-- test-mode code (SMS driver = log) — click to auto-fill --}}
            @if ($devCode)
                <button type="button" wire:click="autofillTestCode"
                        class="ip-fade-up flex w-full items-center justify-between gap-3 rounded-2xl border-2 border-dashed border-amber-300 bg-amber-50/80 px-4 py-3 text-right transition hover:border-amber-400 hover:bg-amber-50 active:scale-[.99] dark:border-amber-700 dark:bg-amber-950/40"
                        aria-label="پر کردن خودکار کد تست">
                    <div>
                        <div class="flex items-center gap-1.5 text-[10px] font-black text-amber-700 dark:text-amber-300">
                            <x-icon name="info" class="size-3.5" />
                            حالت آزمایشی پیامک — کد شما:
                        </div>
                        <div class="mt-1.5 flex gap-1" dir="ltr">
                            @foreach (str_split($devCode) as $digit)
                                <span class="grid size-7 place-items-center rounded-lg bg-white text-sm font-black text-primary-700 shadow-sm dark:bg-slate-900 dark:text-primary-300">{{ $digit }}</span>
                            @endforeach
                        </div>
                        <div class="mt-1.5 text-[9px] font-bold text-amber-600/80 dark:text-amber-400/80">روی این کادر بزنید تا خودکار پر شود</div>
                    </div>
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-amber-400/90 text-white shadow-md shadow-amber-400/30">
                        <x-icon name="chevron-left" class="size-4" />
                    </span>
                </button>
            @endif

            <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-2xl bg-primary-600 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-primary-600/25 transition hover:bg-primary-700 active:scale-[.98] disabled:opacity-60"
                    wire:loading.attr="disabled" wire:target="verify">
                <span wire:loading wire:target="verify" class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                ورود به فروشگاه
            </button>

            <div class="flex items-center justify-between text-[11px] font-bold">
                <button type="button" wire:click="backToPhone" class="flex items-center gap-1 text-slate-500 transition hover:text-slate-700 dark:hover:text-slate-300">
                    <x-icon name="arrow-left" class="size-3.5" />
                    تغییر شماره
                </button>
                {{-- client-side countdown (no wire:poll — a concurrent poll request can
                     revert the rotated session cookie right after login) --}}
                <div class="text-slate-400">
                    <span class="otp-wait">ارسال مجدد تا <b class="otp-cd text-primary-600 dark:text-primary-400" dir="ltr">۱۲۰</b> ثانیه</span>
                    <button type="button" wire:click="resendOtp"
                            class="otp-resend hidden text-primary-600 transition hover:text-primary-700 dark:text-primary-400"
                            wire:loading.attr="disabled" wire:target="resendOtp">
                        ارسال مجدد کد
                    </button>
                </div>
            </div>
        </form>
    @endif
</div>

@once
    @push('scripts')
        <script>
        /* v0.92.0 — the whole script now lives inside an IIFE. wire:navigate
           re-executes body scripts on every page swap, and the previous
           top-level `let webOtpAbort` / function declarations crashed the
           SECOND execution with «Identifier 'webOtpAbort' has already been
           declared» — an Uncaught SyntaxError thrown from inside Livewire's
           swapCurrentPageWithNewHtml (document.body.replaceWith), which
           aborted the swap and froze navigation until a full reload.
           Closure-scoping makes re-execution safe. window.__otpCd stays
           explicitly global on purpose: the countdown timer must survive
           re-runs and be clearable by the next run. */
        (function () {
            document.addEventListener('otp-countdown', (event) => {
                let seconds = event.detail?.seconds ?? 0;
                const wait   = document.querySelector('.otp-wait');
                const resend = document.querySelector('.otp-resend');
                const num    = document.querySelector('.otp-cd');

                startWebOtp(); // v0.62.0 — listen for the arriving OTP SMS
                if (!wait || !resend) return;

                const fa = (n) => String(n).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);
                wait.classList.remove('hidden');
                resend.classList.add('hidden');
                num && (num.textContent = fa(seconds));

                clearInterval(window.__otpCd);
                window.__otpCd = setInterval(() => {
                    seconds--;
                    if (seconds <= 0) {
                        clearInterval(window.__otpCd);
                        wait.classList.add('hidden');
                        resend.classList.remove('hidden');
                    } else {
                        num && (num.textContent = fa(seconds));
                    }
                }, 1000);
            });

            // gentle pop on the code box when the test code gets auto-filled
            document.addEventListener('otp-autofilled', () => {
                const box = document.getElementById('code');
                if (! box) return;
                box.classList.remove('otp-pop');
                void box.offsetWidth;
                box.classList.add('otp-pop');
                box.focus();
                autoSubmitOtp(box); // filled code = submitted code (v0.49.0)
            });

            /* v0.49.0 — AUTO-SUBMIT: the moment the 6th digit lands (typed or
               pasted) the form submits itself — the client should never have
               to hunt for the submit button (client: «وقتی کد تأیید پیامک‌شده
               را وارد می‌کنیم خودکار سابمیت بشه»). Same shape as the seller
               phone-auth view — keep the two in sync. The per-form flag
               swallows the keystroke burst after the 6th digit; the 150ms
               tick lets the last deferred wire:model value settle. */
            function autoSubmitOtp(box) {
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
                if (! el || el.id !== 'code') return;
                if (el.value.replace(/\D/g, '').length < 6) return;
                autoSubmitOtp(el);
            });

            /* v0.62.0 — WebOTP (خواندن خودکار کد از پیامک، درخواست صاحب سایت:
               «کد را خودکار وقتی پیام میاد بخونه و وارد کنه و خودکار سابمیت بشه»).
               The OTP SMS ends with the machine line «@mallona.ir #{code}»
               (template otp_login + the ملی‌پیامک panel pattern). Android
               Chrome binds it to this origin through the WebOTP API and
               iOS Safari 16+ offers it natively via autocomplete="one-time-code"
               — the code lands in the box and the existing 6-digit
               auto-submit above fires (wire:model syncs through the
               dispatched input event). Needs HTTPS on mallona.ir; on
               unsupported browsers everything stays manual and silent. */
            let webOtpAbort = null;

            function startWebOtp() {
                if (! ('OTPCredential' in window)) return;

                webOtpAbort?.abort(); // a resend supersedes the old listener
                webOtpAbort = new AbortController();
                const stop = () => webOtpAbort?.abort();

                window.addEventListener('pagehide', stop, { once: true });
                document.addEventListener('livewire:navigate', stop, { once: true });

                navigator.credentials.get({
                    otp: { transport: ['sms'] },
                    signal: webOtpAbort.signal,
                }).then((credential) => {
                    const code = (credential?.code ?? '').replace(/\D/g, '');
                    const box  = document.getElementById('code');
                    if (! code || ! box) return;
                    box.value = code;
                    box.dispatchEvent(new Event('input', { bubbles: true })); // wire:model sync
                    document.dispatchEvent(new Event('otp-autofilled')); // pop + focus + auto-submit
                }).catch(() => { /* aborted / unsupported — manual entry stays */ });
            }
        })();
        </script>
    @endpush
@endonce
