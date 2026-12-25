<div class="ip-lazy-single-root">
    {{-- v0.55.0 multi-root fix — Livewire فقط ریشهٔ اول را track می‌کند؛ در جزایر
         #[Lazy] روی resume، siblingهای سطح‌بالا دور ریخته می‌شدند (داده‌های بعد از
         کارت اول ناپدید می‌شدند). کل ویو در یک ریشهٔ واحد پیچیده شد. --}}
{{-- جزیرهٔ فید صفحهٔ دسته‌بندی — رندر فرزند Lazy یعنی
     App\Livewire\Customer\CategoryShowFeed.
     حالت‌ها (از والد می‌آیند):
       mode="results" → هنگام جستجو: تیتر «نتایج جستجو» + شمارش + شبکه + sentinel
       mode="feed"    → شاخهٔ پرمحصول: تیتر «همهٔ محصولات» + شمارش + شبکه + sentinel
       mode="empty"   → شاخهٔ خالی: همان حالت خالی مونولیت
       mode="idle"    → شاخهٔ ≤ ۸ محصول: ریشهٔ خالی (نمایش‌ها را جزیرهٔ دیگر
                        نشان داده — مثل مونولیت بخش فیدی رندر نمی‌شد)
     کارت‌ها از همان پارشال product-mini-card صفحهٔ قبلی رندر می‌شوند. --}}
@if ($mode === 'results')
    {{-- گاردِ ریشه: کامنتِ بین دایرکتیو و تگ ریشه (توضیح در home-stats-skeleton) --}}
    <div>
        {{-- ───────── Search results replace the showcases ───────── --}}
        <div class="mt-5 flex items-center justify-between">
            <h2 class="flex items-center gap-1.5 text-sm font-extrabold">
                <x-icon name="search" class="size-4 text-primary-600 dark:text-primary-400" />
                نتایج جستجو
            </h2>
            <span class="text-[11px] font-semibold text-slate-400">{{ \App\Support\Fmt::toFa($total) }} محصول</span>
        </div>

        @if ($products->isNotEmpty())
            <div class="mt-3 grid grid-cols-2 gap-3">
                @foreach ($products as $product)
                    @include('livewire.partials.product-mini-card', ['key' => 'found-'.$product->id])
                @endforeach
            </div>

            @if ($hasMore && $products->isNotEmpty())
                <div x-data
                     x-init="new IntersectionObserver((entries) => { if (entries[0].isIntersecting) $wire.call('loadMore') }, { rootMargin: '260px' }).observe($el)"
                     class="mt-6 grid place-items-center py-2"
                     wire:loading.delay.class="opacity-0" wire:loading.delay.remove.class="opacity-100" wire:target="loadMore">
                    <span class="inline-block size-6 animate-spin rounded-full border-2 border-primary-600 border-t-transparent"></span>
                </div>
            @endif
        @else
            <div class="mt-3 rounded-2xl border border-dashed border-slate-300 p-8 text-center dark:border-slate-700">
                <x-icon name="search" class="mx-auto size-8 text-slate-300 dark:text-slate-600" />
                <p class="mt-3 text-xs font-bold text-slate-500 dark:text-slate-400">چیزی مطابق «{{ trim($search) }}» در این دسته‌بندی پیدا نشد.</p>
            </div>
        @endif
    </div>
@elseif ($mode === 'feed')
    {{-- گاردِ ریشه: کامنتِ بین دایرکتیو و تگ ریشه --}}
    <div>
        {{-- ───────── The whole branch feed, infinite scroll ───────── --}}
        <div class="mt-6 flex items-center justify-between">
            <h2 class="flex items-center gap-1.5 text-sm font-extrabold">
                <x-icon name="layout-grid" class="size-4 text-slate-500 dark:text-slate-400" />
                همهٔ محصولات
            </h2>
            <span class="text-[11px] font-semibold text-slate-400">{{ \App\Support\Fmt::toFa($total) }} محصول</span>
        </div>
        <div class="mt-3 grid grid-cols-2 gap-3">
            @foreach ($products as $product)
                @include('livewire.partials.product-mini-card', ['key' => 'prod-'.$product->id])
            @endforeach
        </div>

        @if ($hasMore && $products->isNotEmpty())
            <div x-data
                 x-init="new IntersectionObserver((entries) => { if (entries[0].isIntersecting) $wire.call('loadMore') }, { rootMargin: '260px' }).observe($el)"
                 class="mt-6 grid place-items-center py-2"
                 wire:loading.delay.class="opacity-0" wire:loading.delay.remove.class="opacity-100" wire:target="loadMore">
                <span class="inline-block size-6 animate-spin rounded-full border-2 border-primary-600 border-t-transparent"></span>
            </div>
        @endif
    </div>
@elseif ($mode === 'empty')
    {{-- گاردِ ریشه: کامنتِ بین دایرکتیو و تگ ریشه --}}
    <div>
        <div class="mt-5 rounded-2xl border border-dashed border-slate-300 p-8 text-center dark:border-slate-700">
            <x-icon name="package" class="mx-auto size-8 text-slate-300 dark:text-slate-600" />
            <p class="mt-3 text-xs font-bold text-slate-500 dark:text-slate-400">هنوز محصولی در این دسته‌بندی عرضه نشده است.</p>
        </div>
    </div>
@else
    {{-- گاردِ ریشه: کامنتِ بین دایرکتیو و تگ ریشه --}}
    <div></div>
@endif
</div>
