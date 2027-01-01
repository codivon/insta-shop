<div class="ip-fade-up">
    {{-- ───────── Sticky page header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/90">
        <div class="flex items-center justify-between px-4 py-3">
            <div class="flex items-center gap-2.5">
                <span class="grid size-10 place-items-center rounded-2xl bg-gradient-to-br from-primary-500 to-primary-700 text-white shadow-lg shadow-primary-600/30">
                    <x-icon name="credit-card" class="size-5" />
                </span>
                <div>
                    <div class="text-sm font-extrabold leading-5">کارت‌های بانکی</div>
                    <div class="text-[11px] text-slate-400">حساب‌های واریز و برداشت شما</div>
                </div>
            </div>
            <div class="flex items-center gap-1">
                <x-seller-notif-bell />
                <a href="{{ route('seller.profile') }}" wire:navigate
                   class="grid size-10 place-items-center rounded-xl text-slate-500 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بازگشت">
                    <x-icon name="arrow-right" class="size-5" />
                </a>
            </div>
        </div>
    </div>

    <div class="px-4 pt-4 pb-8">

        {{-- ───────── add CTA ───────── --}}
        @if ($cardsCount === 0)
            {{-- v0.28.0 — الزام کارت بانکی برای پرداخت تسهیمی --}}
            <div class="mb-3 flex items-start gap-2 rounded-2xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-[11px] font-semibold leading-5 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                <x-icon name="git-fork" class="mt-0.5 size-3.5 shrink-0" />
                <span>
                    اگر مدیر فروشگاه «پرداخت تسهیمی» را فعال کند، سهم فروش شما هنگام خرید مستقیماً از درگاه بانکی به شبا یا حساب شما واریز می‌شود؛ برای اینکه این مسیر برای فروشگاه شما کار کند، حداقل یک کارت بانکی ثبت کنید. فروشگاهی که کارتی نداشته باشد، سهمش به‌صورت خودکار به کیف پولش واریز می‌شود.
                </span>
            </div>
        @endif
        <button type="button" wire:click="openAdd"
                class="flex w-full items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-primary-300 bg-primary-50/60 py-3.5 text-xs font-extrabold text-primary-600 transition hover:border-primary-400 hover:bg-primary-50 active:scale-[.98] dark:border-primary-800 dark:bg-primary-950/30 dark:text-primary-300 dark:hover:bg-primary-950/50">
            <x-icon name="plus" class="size-4" />
            افزودن کارت جدید
            <span class="text-[10px] font-bold text-primary-400">({{ \App\Support\Fmt::fa($cardsCount) }} از {{ \App\Support\Fmt::fa(\App\Livewire\Seller\BankCardsPage::MAX_CARDS) }})</span>
        </button>

        {{-- ───────── cards — data lives in the #[Lazy] child BankCardsList
             (الگوی صفحهٔ پروفایل: پوسته لحظه‌ای، فهرست کارت‌ها لزی) ───────── --}}
        <livewire:seller.bank-cards-list :seller-id="$sellerId" wire:key="bank-cards-list" />

        {{-- hint --}}
        <div class="mt-4 flex items-start gap-2.5 rounded-2xl border border-primary-200 bg-primary-50/70 p-3.5 text-[11px] leading-6 text-primary-800 dark:border-primary-900 dark:bg-primary-950/40 dark:text-primary-300">
            <x-icon name="shield" class="mt-0.5 size-4 shrink-0" />
            <span>
                اطلاعات کارت فقط برای واریز برداشت‌ها استفاده می‌شود و نزد {{ \App\Support\Theme::resolve()['app_name'] }} محفوظ است. صحت شماره کارت و شبا هنگام ثبت به‌صورت خودکار بررسی می‌شود.
            </span>
        </div>
    </div>

    {{-- ═══════════════════ ADD CARD MODAL ═══════════════════ --}}
    <div x-data="{ acOpen: $wire.addOpen }" x-on:cards-close-add.window="acOpen = false">
        <x-modal-panel open="$wire.addOpen" max-width="sm" labelledby="add-card-modal-title" in-frame
                       close-js="__ipOpen = false; $wire.closeAdd()">

            <x-slot:header>
                <div class="flex items-center justify-between px-5 py-4">
                    <h3 id="add-card-modal-title" class="flex items-center gap-2 text-sm font-extrabold">
                        <span class="grid size-8 place-items-center rounded-xl bg-primary-600/10 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                            <x-icon name="credit-card" class="size-4" />
                        </span>
                        افزودن کارت بانکی
                    </h3>
                    <button type="button" x-on:click="__ipOpen = false; $wire.closeAdd()"
                            class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بستن">
                        <x-icon name="x" class="size-4" />
                    </button>
                </div>
            </x-slot:header>

            {{-- All formatting / live checks run 100% in the browser (Alpine) —
                 zero network roundtrips while typing, so the input stays instant.
                 wire:model is DEFERRED on purpose: the values reach the server
                 only when the form is submitted, and submitCard() normalizes
                 (Persian digits, spacing, Luhn, mod-97) again server-side. --}}
            <form wire:submit="submitCard" x-data="{
                        cardRaw: '',
                        shebaRaw: '',
                        bins: @js(\App\Support\Banking::bins()),
                        toLatin(v) {
                            return String(v).replace(/[۰-۹٠-٩]/g, (ch) => {
                                const f = '۰۱۲۳۴۵۶۷۸۹'.indexOf(ch);
                                return String(f > -1 ? f : '٠١٢٣٤٥٦٧٨٩'.indexOf(ch));
                            });
                        },
                        fmtCard(e) {
                            const d = this.toLatin(e.target.value).replace(/\D/g, '').slice(0, 16);
                            e.target.value = d.replace(/(\d{4})(?=\d)/g, '$1 ');
                            this.cardRaw = d;
                        },
                        fmtSheba(e) {
                            const d = this.toLatin(e.target.value).replace(/\D/g, '').slice(0, 24);
                            e.target.value = d;
                            this.shebaRaw = d;
                        },
                        luhn(d) {
                            if (d.length !== 16) return null;
                            let sum = 0;
                            for (let i = 0; i < 16; i++) {
                                let n = +d[15 - i];
                                if (i % 2 === 1) { n *= 2; if (n > 9) n -= 9; }
                                sum += n;
                            }
                            return sum % 10 === 0;
                        },
                        get cardValid() { return this.luhn(this.cardRaw); },
                        get bankName() {
                            for (const [bin, name] of Object.entries(this.bins)) {
                                if (this.cardRaw.startsWith(bin)) return name;
                            }
                            return 'کارت بانکی';
                        },
                        get shebaValid() {
                            if (this.shebaRaw.length !== 24) return null;
                            const rearranged = this.shebaRaw.slice(2) + 'IR' + this.shebaRaw.slice(0, 2);
                            let num = '';
                            for (const ch of rearranged) {
                                num += /[A-Z]/.test(ch) ? String(ch.charCodeAt(0) - 55) : ch;
                            }
                            let mod = 0;
                            for (const chunk of num.match(/\d{1,9}/g) || []) {
                                mod = Number(String(mod) + chunk) % 97;
                            }
                            return mod === 1;
                        },
                        fa(n) { return String(n).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]); },
                    }"
                     x-effect="if ($wire.addOpen) { cardRaw = ''; shebaRaw = ''; }"
                     class="space-y-4 px-5 py-5">

                {{-- v0.89.0 — گامِ اولِ صاحب سایت: تا «اطلاعات شخصی» احراز نشده،
                     کارت ثبت نمی‌شود — بنرِ صادقِ داخلِ مودال مسیر را نشان می‌دهد. --}}
                @if ($this->identityGate)
                    <div class="flex items-start gap-2.5 rounded-2xl border border-amber-300 bg-amber-50 px-3.5 py-3 text-[11px] font-bold leading-5 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                        <x-icon name="shield" class="mt-0.5 size-4 shrink-0" />
                        <span>
                             {{ $this->identityGate }} 
                            <a href="{{ route('seller.profile.identity') }}" wire:navigate
                               class="mt-1.5 flex items-center justify-center gap-1.5 rounded-xl bg-amber-600 px-3 py-2 text-[10.5px] font-extrabold text-white transition hover:bg-amber-700">
                                رفتن به «اطلاعات شخصی»
                            </a>
                        </span>
                    </div>
                @endif

                <label class="block">
                    <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">نام و نام خانوادگی صاحب کارت <span class="text-rose-500">*</span></span>
                    <input type="text" wire:model="cardName" placeholder="مثلاً: مهدی رضایی" maxlength="60"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs outline-none transition placeholder:text-slate-400 focus:border-primary-400 focus:bg-white focus:ring-2 focus:ring-primary-500/20 dark:border-slate-700 dark:bg-slate-800 dark:focus:bg-slate-800">
                    @error('cardName') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                </label>

                <label class="block">
                    <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">شماره کارت ۱۶ رقمی <span class="text-rose-500">*</span></span>
                    <div class="relative">
                        <input type="text" inputmode="numeric" dir="ltr" wire:model="cardNumber" x-on:input="fmtCard($event)"
                               placeholder="6104 3378 1234 5678" maxlength="19" autocomplete="off"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-left font-mono text-xs font-extrabold tracking-[0.14em] outline-none transition placeholder:tracking-normal placeholder:text-slate-400 focus:border-primary-400 focus:bg-white focus:ring-2 focus:ring-primary-500/20 dark:border-slate-700 dark:bg-slate-800 dark:focus:bg-slate-800">
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 rounded-md bg-slate-200/80 px-1.5 py-0.5 font-mono text-[9px] font-black text-slate-500 dark:bg-slate-700 dark:text-slate-300"
                              x-show="cardRaw.length > 0" x-cloak x-text="fa(cardRaw.length) + '/۱۶'"></span>
                    </div>
                    <p class="mt-1.5 flex items-center gap-1 text-[10px] font-bold" x-show="cardRaw.length === 16" x-cloak
                       :class="cardValid ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500'">
                        <x-icon name="circle-check" class="size-3" x-show="cardValid" />
                        <x-icon name="alert" class="size-3" x-show="!cardValid" x-cloak />
                        <span x-text="bankName + (cardValid ? ' — شماره کارت معتبر است' : ' — رقم کنترل کارت اشتباه است')"></span>
                    </p>
                    @error('cardNumber') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    <p class="mt-1.5 text-[9.5px] text-slate-400">رقم‌ها هنگام تایپ خودکار ۴ رقم ۴ رقم جدا می‌شوند و در سیستم یکپارچه (بدون فاصله) ذخیره می‌شوند.</p>
                </label>

                <label class="block">
                    <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">شماره شبا <span class="text-rose-500">*</span></span>
                    {{-- dir="ltr" on the group → the fixed «IR» prefix sits on the LEFT,
                        exactly where it appears on the printed cheque / bank app. --}}
                    <div dir="ltr" class="flex items-stretch overflow-hidden rounded-xl border border-slate-200 bg-slate-50 transition focus-within:border-primary-400 focus-within:bg-white focus-within:ring-2 focus-within:ring-primary-500/20 dark:border-slate-700 dark:bg-slate-800 dark:focus-within:bg-slate-800">
                        <span class="grid shrink-0 place-items-center border-r border-slate-200 bg-slate-100 px-3.5 font-mono text-xs font-black tracking-wider text-slate-500 dark:border-slate-600 dark:bg-slate-700/70 dark:text-slate-300">IR</span>
                        <input type="text" inputmode="numeric" wire:model="shebaDigits" x-on:input="fmtSheba($event)"
                               placeholder="062980000000123456789001" maxlength="24" autocomplete="off"
                               class="w-full min-w-0 border-0 bg-transparent px-3 py-2.5 text-left font-mono text-xs font-extrabold tracking-[0.1em] outline-none placeholder:text-slate-400">
                        <span class="grid shrink-0 place-items-center pl-3 pr-1 font-mono text-[9px] font-black text-slate-400"
                              x-show="shebaRaw.length > 0" x-cloak x-text="fa(shebaRaw.length) + '/۲۴'"></span>
                    </div>
                    <p class="mt-1.5 flex items-center gap-1 text-[10px] font-bold" x-show="shebaRaw.length === 24" x-cloak
                       :class="shebaValid ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500'">
                        <x-icon name="circle-check" class="size-3" x-show="shebaValid" />
                        <x-icon name="alert" class="size-3" x-show="!shebaValid" x-cloak />
                        <span x-text="shebaValid ? 'شماره شبا معتبر است' : 'رقم‌های کنترل شبا اشتباه است'"></span>
                    </p>
                    @error('shebaDigits') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    <p class="mt-1.5 text-[9.5px] leading-5 text-slate-400">
                        پیشوند IR ثابت است؛ فقط ۲۴ رقم بعد از آن را وارد کنید (شبا را از اپ بانک کپی کنید و بدون IR بچسبانید).
                    </p>
                </label>

                <button type="submit" wire:loading.attr="disabled"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-primary-600 px-4 py-3 text-xs font-bold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 disabled:opacity-50">
                    <span wire:loading wire:target="submitCard" class="inline-block size-3.5 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                    ثبت کارت
                </button>
            </form>
        </x-modal-panel>
    </div>
</div>
