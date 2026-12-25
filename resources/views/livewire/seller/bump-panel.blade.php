<div class="ip-lazy-single-root">
    {{-- v0.55.0 multi-root fix — Livewire فقط ریشهٔ اول را track می‌کند؛ در جزایر
         #[Lazy] روی resume، siblingهای سطح‌بالا دور ریخته می‌شدند (داده‌های بعد از
         کارت اول ناپدید می‌شدند). کل ویو در یک ریشهٔ واحد پیچیده شد. --}}
{{-- دادهٔ نردبان فروشنده — رندر فرزند #[Lazy] یعنی App\Livewire\Seller\BumpPanel
     پس از لود صفحه؛ پوستهٔ صفحه (هدر + مودال خرید نردبان فروشگاه با همهٔ
     فلد‌ها) لحظه‌ای رندر می‌شود — client: «هدر، عنوان ها، متن ها، دکمه ها،
     فلد ها جزو موارد ثابت هستند». مارک‌آپ عیناً از صفحهٔ والد منتقل شده؛
     تنها تغییر لازم: دکمهٔ خرید کارت فروشگاه رویداد ip-bump-open-shop-buy
     را به والد می‌فرستد (مودال تأیید خرید روی والد است). --}}

{{-- ───────── hero card ───────── --}}
<div class="relative overflow-hidden rounded-2xl bg-gradient-to-bl from-orange-600 via-orange-500 to-amber-400 p-5 text-white shadow-xl shadow-orange-500/25">
    <div class="pointer-events-none absolute inset-0 opacity-20" aria-hidden="true">
        <div class="absolute -top-8 left-6 size-36 rounded-full bg-white/30 blur-2xl"></div>
        <div class="absolute -bottom-12 right-10 size-40 rounded-full bg-white/20 blur-2xl"></div>
    </div>

    <div class="relative">
        <p class="flex items-center gap-1.5 text-[11px] font-bold text-orange-100">
            <x-icon name="rocket" class="size-3.5" />
            مثل دیوار — برای مدت مشخص، در صدر صفحهٔ اول
        </p>
        <div class="mt-1.5 flex items-baseline gap-1.5">
            <span class="text-2xl font-black tracking-tight">{{ \App\Support\Fmt::toFa($activeCount) }}</span>
            <span class="text-xs font-bold text-orange-100">نردبان فعال</span>
        </div>
        <p class="mt-1 text-[10px] text-orange-100/90">نردبان‌شده‌ها در صدر صفحهٔ اول همهٔ مشتری‌ها دیده می‌شوند.</p>

        <div class="mt-4 rounded-2xl bg-white/15 px-3 py-2.5 backdrop-blur">
            <div class="flex items-center justify-between text-[11px] font-bold">
                <span class="text-orange-100">موجودی کیف پول شما</span>
                <span>{{ \App\Support\Fmt::money($walletBalance) }}</span>
            </div>
        </div>
    </div>
</div>

@if (! $enabled)
    <div class="mt-3 flex items-start gap-2 rounded-2xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-[11px] font-semibold leading-5 text-amber-700 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-300">
        <x-icon name="info" class="mt-0.5 size-4 shrink-0" />
        نردبان فعلاً توسط مدیر فعال نشده است. بعداً سر بزنید.
    </div>
@endif

{{-- ───────── نردبانِ خودِ فروشگاه (v0.25.0) ───────── --}}
@if ($enabled)
    <h2 class="mt-5 mb-2 flex items-center gap-2 text-xs font-extrabold text-slate-500 dark:text-slate-400">
        <x-icon name="store" class="size-4 text-orange-500" />
        نردبان فروشگاه
    </h2>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center gap-3 p-3.5">
            <span class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-2xl bg-slate-100 dark:bg-slate-800">
                @if ($shop->logo_path)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($shop->logo_path) }}" alt="لوگوی {{ $shop->name }}" loading="lazy" class="size-full object-cover">
                @else
                    <span class="text-base font-black text-primary-600 dark:text-primary-400">{{ mb_substr($shop->name, 0, 1) }}</span>
                @endif
            </span>
            <span class="min-w-0 flex-1">
                <span class="flex items-center gap-1.5">
                    <span class="truncate text-xs font-extrabold">{{ $shop->name }}</span>
                    @if ($shopBump)
                        <span class="shrink-0 rounded-full bg-orange-100 px-2 py-0.5 text-[9px] font-black text-orange-700 dark:bg-orange-950/60 dark:text-orange-300">نردبان فعال</span>
                    @endif
                </span>
                <span class="mt-0.5 block text-[10px] leading-5 text-slate-400">
                    @if ($shopBump)
                        تا {{ \App\Support\JDate::date($shopBump->ends_at) }} در صدر فروشگاه‌های صفحهٔ اول — {{ \App\Support\Fmt::toFa($shopBump->daysLeft()) }} روز مانده
                    @else
                        فروشگاهت را مدتی در صدر لیست فروشگاه‌های صفحهٔ اول نشان بده
                    @endif
                </span>
            </span>
        </div>

        <div class="border-t border-slate-100 px-3.5 py-2.5 dark:border-slate-800">
            <button type="button" wire:click="requestShopBuy"
                    class="flex w-full items-center justify-center gap-2 rounded-2xl py-2.5 text-xs font-extrabold text-white shadow-md transition active:scale-[.98] {{ $shopBump ? 'bg-gradient-to-l from-orange-500 to-amber-500 shadow-orange-500/25 hover:from-orange-600 hover:to-amber-600' : 'bg-gradient-to-l from-orange-600 to-amber-500 shadow-orange-500/30 hover:from-orange-700 hover:to-amber-600' }}">
                <x-icon name="rocket" class="size-4" />
                {{ $shopBump ? 'تمدید / افزایش نردبان فروشگاه' : 'خرید طرح نردبان برای فروشگاه' }}
            </button>
        </div>
    </div>
@endif

{{-- ───────── نردبان‌شده‌ها (جستجو + lazy load) — فقط وقتی نردبان فعال است ───────── --}}
@if ($enabled)
    <h2 class="mt-6 mb-2 flex items-center justify-between gap-2 text-xs font-extrabold text-slate-500 dark:text-slate-400">
        <span class="flex items-center gap-2">
            <x-icon name="rocket" class="size-4 text-orange-500" />
            نردبان‌شده‌ها
        </span>
        <span class="text-[10px] font-bold text-slate-400">خرید نردبان جدید از کارت محصول در «فروشگاه من»</span>
    </h2>

    <input type="text" wire:model.live.debounce.300ms="bumpSearch" placeholder="جستجوی محصول در نردبان‌ها…"
           class="w-full rounded-2xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs shadow-sm focus:border-orange-400 focus:outline-none dark:border-slate-800 dark:bg-slate-900">

    <div class="mt-2 transition" wire:loading.class="opacity-40 pointer-events-none" wire:target="bumpSearch">
        @if (count($bumpRows) > 0)
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                @foreach ($bumpRows as $row)
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-3.5 py-3 last:border-0 dark:border-slate-800" wire:key="bumprow-{{ $row->id }}">
                        <span class="flex min-w-0 items-center gap-2.5">
                            <span class="grid size-9 shrink-0 place-items-center overflow-hidden rounded-xl bg-slate-100 dark:bg-slate-800">
                                @if ($row->product?->mainImage)
                                    <img src="{{ $row->product->mainImage->url() }}" alt="{{ $row->product->name }}" loading="lazy" class="size-full object-cover">
                                @else
                                    <x-icon name="package" class="size-4 text-slate-300" />
                                @endif
                            </span>
                            <span class="min-w-0">
                                <span class="block truncate text-[11px] font-extrabold">{{ $row->product?->name ?? 'محصول حذف‌شده' }}</span>
                                <span class="block text-[9px] text-slate-400">{{ \App\Support\JDate::date($row->starts_at) }} تا {{ \App\Support\JDate::date($row->ends_at) }} · {{ $row->sourceLabel() }}</span>
                            </span>
                        </span>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[9px] font-black {{ $row->isActive()
                            ? 'bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300'
                            : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                            {{ $row->isActive() ? \App\Support\Fmt::toFa($row->daysLeft()).' روز مانده' : 'پایان یافته' }}
                        </span>
                    </div>
                @endforeach
            </div>
        @else
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center dark:border-slate-700 dark:bg-slate-900">
                @if (trim($bumpSearch) !== '')
                    <p class="text-xs font-bold text-slate-500 dark:text-slate-300">نردبانی با این جستجو پیدا نشد.</p>
                @else
                    <p class="text-xs font-bold text-slate-500 dark:text-slate-300">هنوز نردبانی نداری.</p>
                    <p class="mt-1 text-[10px] leading-5 text-slate-400">از صفحهٔ «فروشگاه من»، روی کارت هر محصول دکمهٔ «نردبان» را بزن.</p>
                @endif
            </div>
        @endif

        {{-- lazy-load sentinel (IntersectionObserver → bump-load-more) --}}
        <div
            x-data="{}"
            x-init="new IntersectionObserver((entries) => { if (entries[0].isIntersecting) $wire.call('loadMore') }, { rootMargin: '260px' }).observe($el)"
            class="{{ $hasMore ? 'mt-4 flex justify-center py-2' : 'hidden' }}"
            wire:loading.delay.class="opacity-0" wire:loading.delay.remove.class="opacity-100" wire:target="loadMore"
            aria-hidden="true">
            <span class="inline-block size-6 animate-spin rounded-full border-2 border-orange-500 border-t-transparent"></span>
        </div>
    </div>
@endif
</div>
