{{-- فهرست کارت‌های بانکی — رندر فرزند #[Lazy] یعنی App\Livewire\Seller\BankCardsList
     پس از لود صفحه؛ پوستهٔ صفحه (هدر، دکمهٔ افزودن، مودال افزودن کارت) لحظه‌ای
     رندر می‌شود — client: «هدر، عنوان ها، متن ها، دکمه ها، فلد ها جزو موارد ثابت
     هستند». مارک‌آپ فهرست عیناً از صفحهٔ والد منتقل شده است. --}}
<div class="mt-4 space-y-3">
    @forelse ($cards as $card)
        <div wire:key="card-{{ $card->id }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            {{-- visual card --}}
            <div class="relative overflow-hidden bg-gradient-to-bl p-4 text-white {{ $card->cardTheme() }}">
                <div class="pointer-events-none absolute inset-0 opacity-25" aria-hidden="true">
                    <div class="absolute -top-6 left-8 size-28 rounded-full bg-white/30 blur-2xl"></div>
                    <div class="absolute -bottom-10 right-6 size-32 rounded-full bg-white/20 blur-2xl"></div>
                </div>

                <div class="relative flex items-start justify-between">
                    <div class="flex items-center gap-2">
                        <span class="grid size-8 place-items-center rounded-xl bg-white/20 backdrop-blur">
                            <x-icon name="credit-card" class="size-4" />
                        </span>
                        <span class="text-[11px] font-extrabold">{{ $card->bankName() }}</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        {{-- v0.87.0 — مالکیت کارت با استعلام کد ملی --}}
                        @if ($card->isVerified())
                            <span class="inline-flex items-center gap-1 rounded-full bg-white/25 px-2 py-0.5 text-[9px] font-black backdrop-blur" title="مالکیت کارت با استعلام کد ملی تأیید شد">
                                <x-icon name="shield-check" class="size-3" />
                                تأییدشده
                            </span>
                        @endif
                        {{-- v0.89.0 — مالکیت شبا با استعلام کد ملی --}}
                        @if ($card->isShebaVerified())
                            <span class="inline-flex items-center gap-1 rounded-full bg-white/25 px-2 py-0.5 text-[9px] font-black backdrop-blur" title="مالکیت شبا با استعلام کد ملی تأیید شد">
                                <x-icon name="shield-check" class="size-3" />
                                شبا ✅
                            </span>
                        @endif
                        @if ($card->is_default)
                            <span class="rounded-full bg-white/25 px-2 py-0.5 text-[9px] font-black backdrop-blur">پیش‌فرض برداشت</span>
                        @endif
                    </div>
                </div>

                {{-- number: masked ↔ revealed --}}
                <div class="relative mt-3 flex items-center justify-between gap-2" x-data="{ show: false }">
                    <span class="font-mono text-[15px] font-extrabold tracking-[0.14em]" x-show="!show">{{ $card->maskedCard() }}</span>
                    <span class="font-mono text-[15px] font-extrabold tracking-[0.14em]" x-show="show" x-cloak>{{ $card->formattedCard() }}</span>
                    <button type="button" @click="show = !show"
                            class="grid size-7 shrink-0 place-items-center rounded-lg bg-white/15 transition hover:bg-white/25"
                            :aria-pressed="show" aria-label="نمایش/مخفی کردن شماره کارت">
                        <x-icon name="eye" class="size-3.5" />
                    </button>
                </div>

                <div class="relative mt-2.5 flex items-center justify-between">
                    <span class="truncate text-[11px] font-bold">{{ $card->full_name }}</span>
                    <span class="flex items-center gap-1 text-[10px] font-semibold opacity-80">
                        <x-icon name="user" class="size-3" />
                        صاحب کارت
                    </span>
                </div>
            </div>

            {{-- sheba row --}}
            <div class="flex items-center justify-between gap-2 px-4 py-2.5" x-data="{ copied: false }">
                <div class="flex min-w-0 items-center gap-1.5">
                    <span class="shrink-0 rounded-lg bg-slate-100 px-1.5 py-0.5 text-[9px] font-black text-slate-500 dark:bg-slate-800 dark:text-slate-300">شبا</span>
                    <span class="truncate font-mono text-[10.5px] font-bold text-slate-500 dark:text-slate-300" dir="ltr">{{ $card->formattedSheba() }}</span>
                </div>
                <button type="button"
                        @click="navigator.clipboard && navigator.clipboard.writeText('{{ $card->sheba }}'); copied = true; setTimeout(() => copied = false, 1600)"
                        class="flex shrink-0 items-center gap-1 rounded-lg px-2 py-1 text-[9.5px] font-bold text-primary-600 transition hover:bg-primary-50 dark:text-primary-400 dark:hover:bg-primary-950/50">
                    <span x-show="!copied">کپی</span>
                    <span x-show="copied" x-cloak class="text-emerald-500">کپی شد ✓</span>
                    <x-icon name="copy" class="size-3" />
                </button>
            </div>

            {{-- delete confirm --}}
            @if ($confirmDeleteId === $card->id)
                <div class="flex items-center justify-between gap-2 border-t border-rose-100 bg-rose-50 px-4 py-2.5 dark:border-rose-900/50 dark:bg-rose-950/30">
                    <p class="text-[10px] font-bold text-rose-600 dark:text-rose-300">این کارت حذف شود؟</p>
                    <div class="flex items-center gap-1.5">
                        <button type="button" wire:click="cancelDelete"
                                class="rounded-lg px-2.5 py-1.5 text-[10px] font-bold text-slate-500 transition hover:bg-slate-200/60 dark:hover:bg-slate-800">
                            انصراف
                        </button>
                        <button type="button" wire:click="deleteCard({{ $card->id }})" wire:loading.attr="disabled" wire:target="deleteCard"
                                class="rounded-lg bg-rose-600 px-2.5 py-1.5 text-[10px] font-extrabold text-white transition hover:bg-rose-700">
                            بله، حذف کن
                        </button>
                    </div>
                </div>
            @else
                <div class="flex items-center justify-end gap-1 border-t border-slate-100 px-3 py-1.5 dark:border-slate-800">
                    @unless ($card->is_default)
                        <button type="button" wire:click="makeDefault({{ $card->id }})" wire:loading.attr="disabled" wire:target="makeDefault"
                                class="flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-[10px] font-bold text-primary-600 transition hover:bg-primary-50 dark:text-primary-400 dark:hover:bg-primary-950/50">
                            <x-icon name="star" class="size-3.5" />
                            پیش‌فرض برداشت
                        </button>
                    @endunless
                    <button type="button" wire:click="askDelete({{ $card->id }})"
                            class="flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-[10px] font-bold text-rose-500 transition hover:bg-rose-50 dark:hover:bg-rose-950/40">
                        <x-icon name="trash" class="size-3.5" />
                        حذف
                    </button>
                </div>
            @endif
        </div>
    @empty
        <div class="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-slate-300 py-12 text-center dark:border-slate-700">
            <span class="grid size-16 place-items-center rounded-2xl bg-primary-50 text-primary-400 dark:bg-primary-950">
                <x-icon name="credit-card" class="size-8" />
            </span>
            <p class="text-sm font-extrabold">هنوز کارتی ثبت نکرده‌اید</p>
            <p class="max-w-[270px] text-xs leading-6 text-slate-400">
                با افزودن کارت، موقع درخواست برداشت از کیف پول شماره شبا به‌صورت خودکار پر می‌شود.
            </p>
        </div>
    @endforelse
</div>
