<div class="ip-fade-up">
    {{-- ───────── Sticky page header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/90">
        <div class="flex items-center justify-between px-4 py-3">
            <div class="flex items-center gap-2.5">
                <span class="grid size-10 place-items-center rounded-2xl bg-gradient-to-br from-orange-400 to-orange-600 text-white shadow-lg shadow-orange-500/30">
                    <x-icon name="rocket" class="size-5" />
                </span>
                <div>
                    <div class="text-sm font-extrabold leading-5">نردبان</div>
                    <div class="text-[11px] text-slate-400">فروشگاه و محصولت را در صدر صفحهٔ اول ببر</div>
                </div>
            </div>
            <x-theme-toggle class="size-10 text-slate-500" />
        </div>
    </div>

    <div class="px-4 pt-4 pb-8">
        {{-- flash toast --}}
        @if (session('bump-flash'))
            <div class="mb-3 flex items-center gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-bold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300" x-data x-init="setTimeout(() => $el.remove(), 4000)">
                <x-icon name="circle-check" class="size-4" />
                {{ session('bump-flash') }}
            </div>
        @endif

        {{-- ───────── hero / disabled notice / کارت نردبان فروشگاه /
             فهرست نردبان‌شده‌ها — داده در فرزند #[Lazy] یعنی BumpPanel
             پس از لود صفحه رندر می‌شود؛ پوستهٔ صفحه و مودال خرید لحظه‌ای‌اند.
             دکمهٔ خرید کارت فروشگاه رویداد ip-bump-open-shop-buy را به
             مودال همین صفحه می‌فرستد ───────── --}}
        <livewire:seller.bump-panel :seller-id="$sellerId" :shop-id="$shopId" :enabled="$enabled" wire:key="bump-panel" />
    </div>

    {{-- ───────── shop purchase confirm modal ───────── --}}
    <x-modal-panel open="$wire.buyShopOpen" max-width="sm" labelledby="buy-shop-bump-title" in-frame
                   close-js="__ipOpen = false; $wire.closeShopBuy()">
        <x-slot:header>
            <div class="flex items-center justify-between px-5 py-4">
                <h3 id="buy-shop-bump-title" class="flex items-center gap-2 text-sm font-extrabold">
                    <span class="grid size-8 place-items-center rounded-xl bg-orange-600/10 text-orange-600 dark:bg-orange-500/15 dark:text-orange-400">
                        <x-icon name="store" class="size-4" />
                    </span>
                    خرید نردبان فروشگاه
                </h3>
                <button type="button" x-on:click="__ipOpen = false; $wire.closeShopBuy()"
                        class="grid size-8 place-items-center rounded-xl text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بستن">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
        </x-slot:header>

        <div class="p-5">
            <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/50">
                <span class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-xl bg-slate-100 dark:bg-slate-800">
                    @if ($shop->logo_path)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($shop->logo_path) }}" alt="لوگوی {{ $shop->name }}" class="size-full object-cover">
                    @else
                        <span class="text-lg font-black text-primary-600 dark:text-primary-400">{{ mb_substr($shop->name, 0, 1) }}</span>
                    @endif
                </span>
                <span class="min-w-0">
                    <span class="block truncate text-xs font-extrabold">{{ $shop->name }}</span>
                    <span class="mt-0.5 block text-[10px] text-slate-400">فروشگاه شما در صدر لیست فروشگاه‌های صفحهٔ اول</span>
                </span>
            </div>

            <div class="mt-4">
                <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400">طرح نردبان را انتخاب کنید</span>
                <div class="mt-1.5 grid gap-2">
                    @foreach ($plans as $plan)
                        <button type="button" wire:click="setShopPlan({{ $plan->id }})"
                                class="flex items-center justify-between gap-2 rounded-xl border px-3 py-2.5 transition {{ $buyShopPlan?->id === $plan->id
                                    ? 'border-orange-500 bg-orange-50 shadow-sm dark:border-orange-700 dark:bg-orange-950/30'
                                    : 'border-slate-200 hover:border-orange-300 dark:border-slate-700' }}">
                            <span class="flex min-w-0 items-center gap-2 text-start">
                                <span class="grid size-8 shrink-0 place-items-center rounded-lg {{ $buyShopPlan?->id === $plan->id ? 'bg-orange-500 text-white' : 'bg-orange-100 text-orange-600 dark:bg-orange-950/50 dark:text-orange-400' }}">
                                    <x-icon name="rocket" class="size-4" />
                                </span>
                                <span class="min-w-0">
                                    <span class="block truncate text-[11px] font-extrabold">{{ $plan->title }}</span>
                                    <span class="block text-[9px] text-slate-400">{{ $plan->daysLabel() }} در صدر فروشگاه‌های صفحهٔ اول</span>
                                </span>
                            </span>
                            <span class="shrink-0 text-[11px] font-black text-orange-600 dark:text-orange-400">{{ \App\Support\Fmt::money($plan->price) }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="mt-4 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-xs dark:border-slate-800 dark:bg-slate-800/50">
                <div class="flex justify-between py-1">
                    <span class="text-slate-400">هزینهٔ طرح انتخابی</span>
                    <span class="font-extrabold text-orange-600 dark:text-orange-400">{{ \App\Support\Fmt::money($buyShopPlan?->price ?? 0) }}</span>
                </div>
                <div class="flex justify-between py-1">
                    <span class="text-slate-400">موجودی فعلی</span>
                    <span class="font-bold">{{ \App\Support\Fmt::money($walletBalance) }}</span>
                </div>
                <div class="mt-1 flex justify-between border-t border-dashed border-slate-200 pt-2 dark:border-slate-700">
                    <span class="text-slate-400">پس از خرید</span>
                    <span class="font-bold">{{ \App\Support\Fmt::money(max(0, $walletBalance - (int) ($buyShopPlan?->price ?? 0))) }}</span>
                </div>
            </div>

            <p class="mt-3 rounded-xl bg-orange-50 px-3 py-2 text-[10px] leading-5 text-orange-700 dark:bg-orange-950/30 dark:text-orange-300">
                اگر همین حالا نردبان فعال داشته باشید، روزهای جدید به انتهای آن اضافه می‌شوند (تمدید انباشتی).
            </p>

            @if ($errors->has('buyShop'))
                <p class="mt-2 rounded-xl bg-rose-50 px-3 py-2 text-[10px] font-bold text-rose-600 dark:bg-rose-950/30 dark:text-rose-300">{{ $errors->first('buyShop') }}</p>
            @endif

            <div class="mt-4 grid grid-cols-2 gap-2">
                <button type="button" x-on:click="__ipOpen = false; $wire.closeShopBuy()"
                        class="rounded-2xl border border-slate-200 py-3 text-xs font-extrabold text-slate-500 transition hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">
                    انصراف
                </button>
                <button type="button" wire:click="confirmShopBuy" wire:loading.attr="disabled" wire:target="confirmShopBuy" {{ ($buyShopPlan === null || $walletBalance < (int) ($buyShopPlan?->price ?? 0)) ? 'disabled' : '' }}
                        class="rounded-2xl py-3 text-xs font-extrabold transition active:scale-[.98] disabled:opacity-50 {{ $buyShopPlan !== null && $walletBalance >= (int) ($buyShopPlan?->price ?? 0) ? 'bg-gradient-to-l from-orange-500 to-amber-500 text-white shadow-lg shadow-orange-500/25' : 'bg-slate-200 text-slate-400 dark:bg-slate-800' }}">
                    پرداخت و فعال‌سازی
                </button>
            </div>
            @if ($buyShopPlan !== null && $walletBalance < (int) $buyShopPlan->price)
                <p class="mt-2 text-center text-[10px] font-bold text-amber-600 dark:text-amber-400">موجودی کافی نیست — از کیف پول شارژ کنید یا طرح ارزان‌تری انتخاب کنید.</p>
            @endif
        </div>
    </x-modal-panel>
</div>
