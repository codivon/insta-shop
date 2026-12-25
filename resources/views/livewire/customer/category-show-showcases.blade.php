<div class="ip-lazy-single-root">
    {{-- v0.55.0 multi-root fix — Livewire فقط ریشهٔ اول را track می‌کند؛ در جزایر
         #[Lazy] روی resume، siblingهای سطح‌بالا دور ریخته می‌شدند (داده‌های بعد از
         کارت اول ناپدید می‌شدند). کل ویو در یک ریشهٔ واحد پیچیده شد. --}}
{{-- جزیرهٔ نمایش‌های صفحهٔ دسته‌بندی — رندر فرزند Lazy یعنی
     App\Livewire\Customer\CategoryShowShowcases.
     حالت‌ها (از والد می‌آیند):
       mode="idle"      → هنگام جستجو یا شاخهٔ خالی: ریشهٔ خالی (بدون کوئری)
       mode="showcases" → پرفروش‌ترین‌ها + جدیدترین‌ها (شاخهٔ پرمحصول)
       mode="small"     → فقط پرفروش‌ترین‌ها + شمارش کل (شاخهٔ ≤ ۸ محصول)
     کارت‌ها از همان پارشال product-mini-card صفحهٔ قبلی رندر می‌شوند. --}}
@if ($mode === 'showcases')
    {{-- گاردِ ریشه: کامنتِ بین دایرکتیو و تگ ریشه (توضیح در home-stats-skeleton) --}}
    <div>
        {{-- ───────── Showcase ۱: best-sellers of the branch ───────── --}}
        <div class="mt-5 flex items-center justify-between">
            <h2 class="flex items-center gap-1.5 text-sm font-extrabold">
                <x-icon name="flame" class="size-4 text-rose-500" />
                پرفروش‌ترین‌ها
            </h2>
        </div>
        <div class="mt-3 grid grid-cols-2 gap-3">
            @foreach ($bestSellers as $product)
                @include('livewire.partials.product-mini-card', ['key' => 'best-'.$product->id])
            @endforeach
        </div>

        {{-- ───────── Showcase ۲: freshest of the branch ───────── --}}
        <div class="mt-6 flex items-center justify-between">
            <h2 class="flex items-center gap-1.5 text-sm font-extrabold">
                <x-icon name="clock" class="size-4 text-primary-600 dark:text-primary-400" />
                جدیدترین‌ها
            </h2>
        </div>
        <div class="mt-3 grid grid-cols-2 gap-3">
            @foreach ($newest as $product)
                @include('livewire.partials.product-mini-card', ['key' => 'new-'.$product->id])
            @endforeach
        </div>
    </div>
@elseif ($mode === 'small')
    {{-- گاردِ ریشه: کامنتِ بین دایرکتیو و تگ ریشه --}}
    <div>
        {{-- ───────── Small branch: one sales-ordered section ───────── --}}
        <div class="mt-5 flex items-center justify-between">
            <h2 class="flex items-center gap-1.5 text-sm font-extrabold">
                <x-icon name="flame" class="size-4 text-rose-500" />
                پرفروش‌ترین‌ها
            </h2>
            <span class="text-[11px] font-semibold text-slate-400">{{ \App\Support\Fmt::toFa($total) }} محصول</span>
        </div>
        <div class="mt-3 grid grid-cols-2 gap-3">
            @foreach ($bestSellers as $product)
                @include('livewire.partials.product-mini-card', ['key' => 'best-'.$product->id])
            @endforeach
        </div>
    </div>
@else
    {{-- گاردِ ریشه: کامنتِ بین دایرکتیو و تگ ریشه --}}
    <div></div>
@endif
</div>
