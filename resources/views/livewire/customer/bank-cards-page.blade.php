<div class="ip-fade-up">
    {{-- ───────── Sticky in-feed header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-slate-50/95 px-4 py-3 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-950/95">
        <div class="flex items-center gap-2.5">
            <a href="{{ route('shop.profile') }}" wire:navigate
               class="grid size-10 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800"
               aria-label="بازگشت به پروفایل">
                <x-icon name="arrow-left" class="size-5" />
            </a>
            <div>
                <div class="text-sm font-extrabold leading-5">کارت بانکی من</div>
                <div class="text-[11px] text-slate-400">مقصد واریزِ برداشت از کیف پول — فقط یک کارت</div>
            </div>
        </div>
    </div>

    <div class="px-4 pt-4">
        @if (! auth('customer')->check())
            <div class="mt-10 rounded-2xl border border-dashed border-slate-300 p-10 text-center dark:border-slate-700">
                <p class="text-sm font-extrabold">برای ثبت کارت وارد شوید.</p>
            </div>
        @else
            {{-- ── the ONE card (or the empty state) ── --}}
            @if ($card)
                <div class="rounded-3xl bg-gradient-to-br {{ $card->cardTheme() }} p-5 text-white shadow-xl shadow-primary-900/20">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-extrabold opacity-90">{{ $card->bankName() }}</span>
                        <x-icon name="credit-card" class="size-5 opacity-80" />
                    </div>
                    <div class="mt-6 text-lg font-extrabold tracking-[0.18em]" dir="ltr">{{ $card->formattedCard() }}</div>
                    <div class="mt-3 flex items-end justify-between">
                        <div>
                            <div class="text-[8.5px] font-bold uppercase opacity-70">صاحب کارت</div>
                            <div class="mt-0.5 text-[11px] font-extrabold">{{ $card->holder_name }}</div>
                        </div>
                        <div class="text-left">
                            <div class="text-[8.5px] font-bold uppercase opacity-70">شبا</div>
                            <div class="mt-0.5 text-[10px] font-extrabold tracking-wide" dir="ltr">{{ $card->formattedSheba() }}</div>
                        </div>
                    </div>
                </div>

                <div class="mt-3 grid grid-cols-2 gap-2.5">
                    <button type="button" wire:click="openEdit({{ $card->id }})"
                            class="flex items-center justify-center gap-1.5 rounded-2xl bg-primary-600 py-3 text-[11px] font-extrabold text-white shadow-lg shadow-primary-600/25 transition hover:bg-primary-700 active:scale-95">
                        <x-icon name="edit" class="size-4" />
                        ویرایش کارت
                    </button>
                    <button type="button" wire:click="deleteCard({{ $card->id }})" wire:confirm="کارت بانکی حذف شود؟"
                            class="flex items-center justify-center gap-1.5 rounded-2xl border border-rose-200 bg-rose-50 py-3 text-[11px] font-extrabold text-rose-600 transition hover:bg-rose-100 active:scale-95 dark:border-rose-900 dark:bg-rose-950/30 dark:text-rose-400">
                        <x-icon name="trash" class="size-4" />
                        حذف کارت
                    </button>
                </div>

                <p class="mt-3 rounded-2xl bg-sky-50 p-3 text-[9.5px] font-semibold leading-5 text-sky-700 dark:bg-sky-950/30 dark:text-sky-300">
                    این کارت مقصد واریزِ «برداشت از کیف پول» است؛ مبلغ برداشت پس از تأیید مدیر به همین کارت واریز می‌شود. درخواست‌های در انتظار تأیید با کارتِ ثبت‌شدهٔ زمانِ درخواست پرداخت می‌شوند.
                </p>
            @else
                <div class="rounded-3xl border border-dashed border-slate-300 bg-white p-8 text-center dark:border-slate-700 dark:bg-slate-900">
                    <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-slate-100 dark:bg-slate-800">
                        <x-icon name="credit-card" class="size-7 text-slate-300 dark:text-slate-600" />
                    </span>
                    <p class="mt-3 text-xs font-extrabold">هنوز کارت بانکی ثبت نکرده‌اید</p>
                    <p class="mt-1 text-[10px] leading-5 text-slate-400">برای برداشت از کیف پول، یک کارت به نام خودتان ثبت کنید (فقط یک کارت مجاز است).</p>
                    <button type="button" wire:click="openAdd"
                            class="mx-auto mt-4 flex w-full max-w-56 items-center justify-center gap-1.5 rounded-xl bg-primary-600 py-3 text-xs font-extrabold text-white shadow-lg shadow-primary-600/25 transition hover:bg-primary-700 active:scale-95">
                        <x-icon name="plus" class="size-4" />
                        افزودن کارت بانکی
                    </button>
                </div>
            @endif

            <div class="pb-2"></div>
        @endif
    </div>

    {{-- ═══════════════ افزودن/ویرایش کارت (فقط یک کارت) ═══════════════ --}}
    <x-modal-panel open="$wire.addOpen" maxWidth="sm" wire:key="cc-card-modal">
        <x-slot:header>
            <div class="flex items-center justify-between px-4 py-3">
                <h2 class="flex items-center gap-2 text-xs font-extrabold">
                    <span class="grid size-8 place-items-center rounded-xl bg-primary-100 text-primary-600 dark:bg-primary-950/60 dark:text-primary-300">
                        <x-icon name="credit-card" class="size-4" />
                    </span>
                    {{ $editId ? 'ویرایش کارت بانکی' : 'افزودن کارت بانکی' }}
                </h2>
            </div>
        </x-slot:header>

        <div class="p-4">
            <label class="text-[10px] font-extrabold text-slate-500">نام و نام خانوادگی صاحب کارت</label>
            <input type="text" wire:model="cardName" placeholder="مثلاً: سارا محمدی" maxlength="60"
                   class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-xs outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
            @error('cardName') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror

            <label class="mt-3 block text-[10px] font-extrabold text-slate-500">شماره کارت (۱۶ رقم)</label>
            <div class="relative mt-1.5">
                <input type="text" inputmode="numeric" wire:model="cardNumber" placeholder="0000 0000 0000 0000" maxlength="19" dir="ltr"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-sm font-extrabold tracking-widest outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                @if ($cardValid !== null)
                    <span class="absolute inset-y-0 end-3 grid place-items-center {{ $cardValid ? 'text-emerald-500' : 'text-rose-500' }}">
                        <x-icon name="{{ $cardValid ? 'check' : 'circle-x' }}" class="size-4" />
                    </span>
                @endif
            </div>
            @error('cardNumber') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
            @if ($cardDigits !== '' && mb_strlen($cardDigits) > 0 && Banking::bankName($cardDigits) !== 'نامشخص')
                <p class="mt-1 text-[9.5px] font-bold text-slate-400">بانک: {{ Banking::bankName($cardDigits) }}</p>
            @endif

            <label class="mt-3 block text-[10px] font-extrabold text-slate-500">شماره شبا</label>
            <div class="relative mt-1.5 flex items-center">
                <span class="rounded-s-xl border border-e-0 border-slate-200 bg-slate-100 px-3 py-3 text-xs font-extrabold text-slate-500 dark:border-slate-700 dark:bg-slate-800" dir="ltr">IR</span>
                <input type="text" inputmode="numeric" wire:model="shebaDigits" placeholder="۶۲۴ رقمی" maxlength="24" dir="ltr"
                       class="flex-1 rounded-e-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-sm font-extrabold tracking-widest outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                @if ($shebaValid !== null)
                    <span class="absolute inset-y-0 end-3 grid place-items-center {{ $shebaValid ? 'text-emerald-500' : 'text-rose-500' }}">
                        <x-icon name="{{ $shebaValid ? 'check' : 'circle-x' }}" class="size-4" />
                    </span>
                @endif
            </div>
            @error('shebaDigits') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror

            <button type="button" wire:click="submitCard" wire:loading.attr="disabled" wire:target="submitCard"
                    class="mt-5 flex w-full items-center justify-center gap-2 rounded-2xl bg-primary-600 py-3.5 text-xs font-extrabold text-white shadow-lg shadow-primary-600/30 transition hover:bg-primary-700 active:scale-[0.98] disabled:opacity-60">
                <x-icon name="check" class="size-4" />
                ذخیره کارت
            </button>
        </div>
    </x-modal-panel>
</div>
