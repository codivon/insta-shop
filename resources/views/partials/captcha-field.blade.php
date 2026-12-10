{{--
    ربات‌گیر widget (v0.33.0) — renders the challenge of ONE context via
    App\Support\Captcha::field($context). Used by the seller/customer OTP
    login forms (mobile-auth layout). Properties: $context (string),
    $field (array from Captcha::field()).
    The parent component must have: public string $captcha, public string
    $captchaToken, public string $website, and check Captcha on submit.
--}}
@if (\App\Support\Captcha::enabled($context))
    <div>
        <label for="captcha-{{ $context }}" class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">
            کد امنیتی (ربات نیستید؟)
        </label>

        @if ($field['provider'] !== '')
            <div class="overflow-hidden rounded-2xl">
                @if ($field['provider'] === 'turnstile')
                    <div class="cf-turnstile" data-sitekey="{{ $field['site_key'] }}" data-callback="captchaTokenCb"></div>
                @elseif ($field['provider'] === 'recaptcha')
                    <div class="g-recaptcha" data-sitekey="{{ $field['site_key'] }}" data-callback="captchaTokenCb"></div>
                @elseif ($field['provider'] === 'hcaptcha')
                    <div class="h-captcha" data-sitekey="{{ $field['site_key'] }}" data-callback="captchaTokenCb"></div>
                @endif
            </div>
            <script>
                function captchaTokenCb(token) {
                    const el = document.querySelector('[wire\\:model="captchaToken"]');
                    if (el) el.value = token;
                    el?.dispatchEvent(new Event('input'));
                }
            </script>
            @if ($field['provider'] === 'turnstile')
                <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
            @elseif ($field['provider'] === 'recaptcha')
                <script src="https://www.google.com/recaptcha/api.js" async defer></script>
            @elseif ($field['provider'] === 'hcaptcha')
                <script src="https://js.hcaptcha.com/1/api.js" async defer></script>
            @endif
        @elseif ($field['image'] !== '')
            <div class="flex items-center gap-2">
                <img src="{{ $field['image'] }}" alt="کد امنیتی" width="190" height="60"
                     wire:key="captcha-img-{{ $context }}"
                     class="h-[48px] w-[150px] shrink-0 select-none rounded-xl border border-dashed border-primary-300 object-cover dark:border-primary-800"
                     draggable="false">
                <input id="captcha-{{ $context }}" type="tel" inputmode="numeric" dir="ltr"
                       placeholder="کد را وارد کنید" maxlength="6" autocomplete="off" spellcheck="false"
                       class="h-[48px] w-full rounded-xl border border-slate-300 bg-white px-3 text-center text-sm font-bold shadow-sm outline-none transition placeholder:text-slate-300 focus:border-primary-500 focus:ring-4 focus:ring-primary-500/15 dark:border-slate-700 dark:bg-slate-950 dark:placeholder:text-slate-600"
                       wire:model="captcha">
            </div>
        @else
            <div class="flex items-center gap-2">
                <span class="flex h-[48px] w-[150px] shrink-0 select-none items-center justify-center overflow-hidden rounded-xl border border-dashed border-primary-300 bg-primary-50 dark:border-primary-800 dark:bg-primary-950/40">
                    {!! $field['svg'] !!}
                </span>
                <input id="captcha-{{ $context }}" type="tel" inputmode="numeric" dir="ltr"
                       placeholder="پاسخ را وارد کنید" maxlength="6" autocomplete="off" spellcheck="false"
                       class="h-[48px] w-full rounded-xl border border-slate-300 bg-white px-3 text-center text-sm font-bold shadow-sm outline-none transition placeholder:text-slate-300 focus:border-primary-500 focus:ring-4 focus:ring-primary-500/15 dark:border-slate-700 dark:bg-slate-950 dark:placeholder:text-slate-600"
                       wire:model="captcha">
            </div>
        @endif

        @error('captcha') <p class="mt-1.5 text-[11px] font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
    </div>
@endif
