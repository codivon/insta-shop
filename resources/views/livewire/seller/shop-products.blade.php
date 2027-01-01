{{-- ناحیهٔ محصولات صفحهٔ «فروشگاه من» — رندر فرزند #[Lazy] یعنی
     App\Livewire\Seller\ShopProducts پس از لود صفحه (split R2-3)؛ کارت
     فروشگاه، ۳ دکمهٔ میان‌بر و فیلد جستجو (روی والد) لحظه‌ای رندر می‌شوند.
     چیپ‌های دسته‌بندی و فیلترهای وضعیت/موجودی/فروش ویژه فقط همین لیست را
     می‌رانند پس داخل همین فرزند هستند. جستجو به‌صورت prop از والد می‌رسد.
     اسکلت placeholder هم‌اندازه:
     livewire/partials/shop-products-skeleton.blade.php --}}
<div>
    {{-- ───────── list-driving filters (sticky under the shell's search bar) ───────── --}}
    <div class="sticky top-[127px] z-10 -mx-4 bg-slate-50/95 px-4 pb-3 backdrop-blur dark:bg-slate-950/95">
        {{-- category chips (horizontal scroll) — فاصلهٔ بالای آن را pb-3
             نوار جستجوی والد می‌سازد (جای mt-2.5 بلوک قبلی) --}}
        <div class="scroll-slim -mx-4 flex gap-2 overflow-x-auto px-4 pb-1">
            <button type="button" wire:click="$set('categoryFilter', 0)" data-ip-pick data-ip-group="seller-cat"
                    data-ip-pick-class="bg-primary-600 text-white shadow shadow-primary-600/30"
                    class="shrink-0 rounded-full px-3 py-1.5 text-[11px] font-bold transition {{ $categoryFilter === 0 ? 'bg-primary-600 text-white shadow shadow-primary-600/30' : 'border border-slate-200 bg-white text-slate-500 hover:border-primary-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300' }}">
                همه دسته‌ها
            </button>
            @foreach ($categories as $cat)
                <button type="button" wire:click="$set('categoryFilter', {{ $cat->id }})" data-ip-pick data-ip-group="seller-cat"
                        data-ip-pick-class="bg-primary-600 text-white shadow shadow-primary-600/30"
                        class="shrink-0 rounded-full px-3 py-1.5 text-[11px] font-bold transition {{ $categoryFilter === $cat->id ? 'bg-primary-600 text-white shadow shadow-primary-600/30' : 'border border-slate-200 bg-white text-slate-500 hover:border-primary-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300' }}">
                    {{ $cat->name }}
                    <span class="opacity-60">{{ \App\Support\Fmt::fa($cat->products_count) }}</span>
                </button>
            @endforeach
        </div>

        {{-- status + stock segmented controls --}}
        <div class="mt-1.5 grid grid-cols-2 gap-2">
            <div class="flex rounded-xl bg-slate-100 p-1 dark:bg-slate-800" role="group" aria-label="فیلتر وضعیت انتشار">
                @foreach (['all' => 'همه', 'published' => 'منتشرشده', 'draft' => 'پیش‌نویس'] as $key => $label)
                    <button type="button" wire:click="$set('statusFilter', '{{ $key }}')" data-ip-pick data-ip-group="seller-status"
                            data-ip-pick-class="bg-white text-primary-600 shadow-sm dark:bg-slate-900 dark:text-primary-400"
                            class="flex-1 rounded-lg py-1.5 text-[10px] font-bold transition {{ $statusFilter === $key ? 'bg-white text-primary-600 shadow-sm dark:bg-slate-900 dark:text-primary-400' : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
            <div class="flex rounded-xl bg-slate-100 p-1 dark:bg-slate-800" role="group" aria-label="فیلتر موجودی">
                @foreach (['all' => 'همه', 'in' => 'موجود', 'out' => 'ناموجود'] as $key => $label)
                    <button type="button" wire:click="$set('stockFilter', '{{ $key }}')" data-ip-pick data-ip-group="seller-stock"
                            data-ip-pick-class="bg-white text-primary-600 shadow-sm dark:bg-slate-900 dark:text-primary-400"
                            class="flex-1 rounded-lg py-1.5 text-[10px] font-bold transition {{ $stockFilter === $key ? 'bg-white text-primary-600 shadow-sm dark:bg-slate-900 dark:text-primary-400' : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- special-sale filter (فروش ویژه) --}}
        <div class="mt-2 flex rounded-xl border border-rose-200 bg-rose-50/70 p-1 dark:border-rose-900/60 dark:bg-rose-950/30" role="group" aria-label="فیلتر فروش ویژه">
            @foreach (['all' => 'همه محصولات', 'special' => 'فروش ویژه', 'plain' => 'غیر ویژه'] as $key => $label)
                <button type="button" wire:click="$set('specialFilter', '{{ $key }}')" data-ip-pick data-ip-group="seller-special"
                        data-ip-pick-class="bg-white text-rose-600 shadow-sm dark:bg-slate-900 dark:text-rose-400"
                        class="flex flex-1 items-center justify-center gap-1 rounded-lg py-1.5 text-[10px] font-bold transition {{ $specialFilter === $key ? 'bg-white text-rose-600 shadow-sm dark:bg-slate-900 dark:text-rose-400' : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300' }}">
                    @if ($key === 'special')
                        <x-icon name="flame" class="size-3" />
                    @endif
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- ───────── Product grid (lazy loaded) ───────── --}}
    <div class="mt-1 transition" wire:loading.class="opacity-40 pointer-events-none" wire:target="search, categoryFilter, statusFilter, stockFilter, specialFilter">
        @forelse ($products as $product)
            <div class="group relative mt-3 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
                <a href="{{ route('seller.products.edit', $product) }}" wire:navigate class="block">
                    <div class="flex gap-3 p-3">
                        {{-- thumbnail --}}
                        <div class="relative size-20 shrink-0 overflow-hidden rounded-xl bg-slate-100 dark:bg-slate-800">
                            @if ($product->mainImage)
                                <img src="{{ $product->mainImage->url() }}" alt="{{ $product->name }}" loading="lazy"
                                     class="size-full object-cover transition duration-300 group-hover:scale-105">
                            @else
                                <span class="grid size-full place-items-center text-slate-300 dark:text-slate-600">
                                    <x-icon name="image" class="size-7" />
                                </span>
                            @endif
                            {{-- نردبان فعال (v0.25.0) — وقتی محصول در صدر صفحهٔ اول است --}}
                            @if ($bumpEnabled && in_array($product->id, $bumpedProductIds))
                                <span class="absolute bottom-1 end-1 flex items-center gap-0.5 rounded-full bg-gradient-to-l from-orange-500 to-amber-500 px-1.5 py-0.5 text-[8px] font-black text-white shadow-sm">
                                    <x-icon name="rocket" class="size-2.5" />
                                    نردبان فعال
                                </span>
                            @endif
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <div class="truncate text-xs font-extrabold">{{ $product->name }}</div>
                                <div class="flex shrink-0 items-center gap-1">
                                    @if ($product->is_special && $product->isSpecialActive())
                                        <span class="flex items-center gap-0.5 rounded-full bg-gradient-to-l from-rose-600 to-orange-500 px-2 py-0.5 text-[9px] font-black text-white shadow-sm shadow-rose-500/30">
                                            <x-icon name="flame" class="size-2.5" />
                                            ویژه
                                        </span>
                                    @endif
                                    @if ($product->canonical_product_id)
                                        <span class="flex items-center gap-0.5 rounded-full bg-primary-100 px-2 py-0.5 text-[9px] font-black text-primary-700 dark:bg-primary-950 dark:text-primary-300" title="فروشِ شما از کالای مشترکِ کاتالوگ — فقط تنوع‌ها ویرایش می‌شود">
                                            <x-icon name="layers" class="size-2.5" />
                                            کاتالوگ مشترک
                                        </span>
                                    @endif
                                    <span class="rounded-full px-2 py-0.5 text-[9px] font-bold {{ $product->status === 'published'
                                        ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'
                                        : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                                        {{ $product->status === 'published' ? 'منتشرشده' : 'پیش‌نویس' }}
                                    </span>
                                </div>
                            </div>

                            <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[10px] font-semibold text-slate-400">
                                <span class="flex items-center gap-1">
                                    <x-icon name="tag" class="size-3" />
                                    {{ $product->category?->name ?? 'بدون دسته' }}
                                </span>
                                <span>·</span>
                                <span class="{{ $product->stock === 0 ? 'font-bold text-rose-500' : ($product->stock <= 3 ? 'font-bold text-amber-500' : '') }}">
                                    {{ $product->stock === 0 ? 'ناموجود' : 'موجودی: '.\App\Support\Fmt::fa($product->stock) }}
                                </span>
                                <span>·</span>
                                <span>{{ \App\Support\Fmt::fa($product->views) }} بازدید</span>
                            </div>

                            <div class="mt-1.5 flex items-baseline gap-1.5">
                                <span class="text-sm font-black text-primary-600 dark:text-primary-400">{{ \App\Support\Fmt::fa($product->price) }}</span>
                                <span class="text-[10px] font-semibold text-slate-400">تومان</span>
                                @if ($product->compare_at_price > 0)
                                    <del class="text-[10px] text-slate-400">{{ \App\Support\Fmt::fa($product->compare_at_price) }}</del>
                                @endif
                            </div>
                        </div>
                    </div>
                </a>

                {{-- quick actions --}}
                <div class="flex items-center justify-end gap-1 border-t border-slate-100 px-3 py-1.5 dark:border-slate-800">
                    {{-- v0.89.0 — «لینک فروش»: صفحهٔ خریدِ سریع فقط با تنوع‌های همین فروشنده --}}
                    @if ($product->status === 'published')
                        <button type="button" wire:click="openShare({{ $product->id }})"
                                class="flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-[10px] font-bold text-slate-500 transition hover:bg-primary-50 hover:text-primary-600 dark:hover:bg-primary-950/40 dark:hover:text-primary-400"
                                title="لینک خریدِ سریع — فقط تنوع‌های شما را نشان می‌دهد؛ برای گذاشتن در بایو و استوری اینستاگرام">
                            <x-icon name="link" class="size-3.5" />
                            لینک فروش
                        </button>
                    @endif
                    {{-- نردبان (v0.25.0) — فقط وقتی در مدیریت فعال است و محصول منتشرشده است --}}
                    @if ($bumpEnabled && $product->status === 'published')
                        <button type="button" wire:click="openBuy({{ $product->id }})"
                                class="flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-[10px] font-bold transition {{ in_array($product->id, $bumpedProductIds)
                                    ? 'text-orange-600 hover:bg-orange-50 dark:text-orange-400 dark:hover:bg-orange-950/40'
                                    : 'text-slate-500 hover:bg-orange-50 hover:text-orange-600 dark:hover:bg-orange-950/40 dark:hover:text-orange-400' }}"
                                title="{{ in_array($product->id, $bumpedProductIds) ? 'تمدید/افزودن نردبان' : 'نردبان کردن این محصول' }}">
                            <x-icon name="rocket" class="size-3.5" />
                            {{ in_array($product->id, $bumpedProductIds) ? 'تمدید نردبان' : 'نردبان' }}
                        </button>
                    @endif
                    <button type="button" wire:click="togglePublish({{ $product->id }})"
                            class="flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-[10px] font-bold transition {{ $product->status === 'published'
                                ? 'text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800'
                                : 'text-primary-600 hover:bg-primary-50 dark:text-primary-400 dark:hover:bg-primary-950' }}"
                            title="{{ $product->status === 'published' ? 'بردن به پیش‌نویس' : 'انتشار محصول' }}">
                        <x-icon name="{{ $product->status === 'published' ? 'eye-off' : 'eye' }}" class="size-3.5" />
                        {{ $product->status === 'published' ? 'لغو انتشار' : 'انتشار' }}
                    </button>
                    <a href="{{ route('seller.products.edit', $product) }}" wire:navigate
                       class="flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-[10px] font-bold text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800"
                       title="{{ $product->canonical_product_id ? 'فقط تنوع‌های خودتان قابل ویرایش است — اطلاعات کالا دستِ فروشندهٔ اصلی است' : 'ویرایش کامل محصول' }}">
                        <x-icon name="edit" class="size-3.5" />
                        {{ $product->canonical_product_id ? 'ویرایش تنوع' : 'ویرایش' }}
                    </a>
                    <button type="button" wire:click="removeProduct({{ $product->id }})" wire:confirm="{{ $product->canonical_product_id
                        ? 'فروشِ شما از این کالای کاتالوگ حذف شود؟'
                        : 'محصول «'.$product->name.'» حذف شود؟ این عمل قابل بازگشت نیست.' }}"
                            class="flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-[10px] font-bold text-rose-500 transition hover:bg-rose-50 dark:hover:bg-rose-950/40">
                        <x-icon name="trash" class="size-3.5" />
                        حذف
                    </button>
                </div>
            </div>
        @empty
            {{-- empty state --}}
            <div class="mt-4 flex flex-col items-center gap-3 rounded-2xl border border-dashed border-slate-300 py-12 text-center dark:border-slate-700">
                <span class="grid size-16 place-items-center rounded-2xl bg-primary-50 text-primary-400 dark:bg-primary-950">
                    <x-icon name="{{ ($search !== '' || $categoryFilter !== 0 || $statusFilter !== 'all' || $stockFilter !== 'all' || $specialFilter !== 'all') ? 'search' : 'package' }}" class="size-8" />
                </span>
                <p class="text-sm font-extrabold">
                    {{ ($search !== '' || $categoryFilter !== 0 || $statusFilter !== 'all' || $stockFilter !== 'all' || $specialFilter !== 'all') ? 'محصولی با این فیلترها پیدا نشد' : 'هنوز محصولی ندارید' }}
                </p>
                @if ($search !== '' || $categoryFilter !== 0 || $statusFilter !== 'all' || $stockFilter !== 'all' || $specialFilter !== 'all')
                    <button type="button" wire:click="resetFilters"
                            class="flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-600 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                        <x-icon name="rotate" class="size-3.5" />
                        حذف فیلترها
                    </button>
                @else
                    <p class="max-w-[240px] text-xs leading-6 text-slate-400">اولین محصولت را اضافه کن تا فروشگاهت زنده شود 🚀</p>
                @endif
            </div>
        @endforelse

        {{-- lazy-load sentinel (IntersectionObserver → shop-load-more) --}}
        <div
            x-data="{}"
            x-init="new IntersectionObserver((entries) => { if (entries[0].isIntersecting) $wire.call('loadMore') }, { rootMargin: '260px' }).observe($el)"
            class="{{ $hasMore ? 'mt-4 flex justify-center py-2' : 'hidden' }}"
            wire:loading.delay.class="opacity-0" wire:loading.delay.remove.class="opacity-100" wire:target="loadMore"
            aria-hidden="true">
            <span class="inline-block size-6 animate-spin rounded-full border-2 border-primary-500 border-t-transparent"></span>
        </div>
    </div>

    {{-- ───────── purchase confirm modal (نردبان محصول — v0.25.0) ───────── --}}
    <x-modal-panel open="$wire.buyOpen" max-width="sm" labelledby="buy-bump-title" in-frame
                   close-js="__ipOpen = false; $wire.closeBuy()">
        <x-slot:header>
            <div class="flex items-center justify-between px-5 py-4">
                <h3 id="buy-bump-title" class="flex items-center gap-2 text-sm font-extrabold">
                    <span class="grid size-8 place-items-center rounded-xl bg-orange-600/10 text-orange-600 dark:bg-orange-500/15 dark:text-orange-400">
                        <x-icon name="rocket" class="size-4" />
                    </span>
                    خرید نردبان
                </h3>
                <button type="button" x-on:click="__ipOpen = false; $wire.closeBuy()"
                        class="grid size-8 place-items-center rounded-xl text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بستن">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
        </x-slot:header>

        <div class="p-5">
            @if ($buyProduct)
                <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/50">
                    <span class="block size-14 shrink-0 overflow-hidden rounded-xl bg-slate-100 dark:bg-slate-800">
                        @if ($buyProduct->mainImage)
                            <img src="{{ $buyProduct->mainImage->url() }}" alt="{{ $buyProduct->name }}" class="size-full object-cover">
                        @else
                            <span class="grid size-full place-items-center text-slate-300"><x-icon name="image" class="size-5" /></span>
                        @endif
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-xs font-extrabold">{{ $buyProduct->name }}</span>
                        <span class="mt-0.5 block text-[10px] text-slate-400">{{ \App\Support\Fmt::moneyShort($buyProduct->price) }} تومان</span>
                    </span>
                </div>

                <div class="mt-4">
                    <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400">طرح نردبان را انتخاب کنید</span>
                    <div class="mt-1.5 grid gap-2">
                        @foreach ($bumpPlans as $plan)
                            <button type="button" wire:click="setBuyPlan({{ $plan->id }})"
                                    class="flex items-center justify-between gap-2 rounded-xl border px-3 py-2.5 transition {{ $buyPlan?->id === $plan->id
                                        ? 'border-orange-500 bg-orange-50 shadow-sm dark:border-orange-700 dark:bg-orange-950/30'
                                        : 'border-slate-200 hover:border-orange-300 dark:border-slate-700' }}">
                                <span class="flex min-w-0 items-center gap-2 text-start">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-lg {{ $buyPlan?->id === $plan->id ? 'bg-orange-500 text-white' : 'bg-orange-100 text-orange-600 dark:bg-orange-950/50 dark:text-orange-400' }}">
                                        <x-icon name="rocket" class="size-4" />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block truncate text-[11px] font-extrabold">{{ $plan->title }}</span>
                                        <span class="block text-[9px] text-slate-400">{{ $plan->daysLabel() }} در صدر صفحهٔ اول</span>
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
                        <span class="font-extrabold text-orange-600 dark:text-orange-400">{{ \App\Support\Fmt::money($buyPlan?->price ?? 0) }}</span>
                    </div>
                    <div class="flex justify-between py-1">
                        <span class="text-slate-400">موجودی فعلی</span>
                        <span class="font-bold">{{ \App\Support\Fmt::money($walletBalance) }}</span>
                    </div>
                    <div class="mt-1 flex justify-between border-t border-dashed border-slate-200 pt-2 dark:border-slate-700">
                        <span class="text-slate-400">پس از خرید</span>
                        <span class="font-bold">{{ \App\Support\Fmt::money(max(0, $walletBalance - (int) ($buyPlan?->price ?? 0))) }}</span>
                    </div>
                </div>

                <p class="mt-3 rounded-xl bg-orange-50 px-3 py-2 text-[10px] leading-5 text-orange-700 dark:bg-orange-950/30 dark:text-orange-300">
                    محصول در نوار «نردبان‌ها» صدر صفحهٔ اول نمایش داده می‌شود. اگر همین محصول نردبان فعال داشته باشد، روزهای جدید به انتهای آن اضافه می‌شوند.
                </p>

                @if ($errors->has('buy'))
                    <p class="mt-2 rounded-xl bg-rose-50 px-3 py-2 text-[10px] font-bold text-rose-600 dark:bg-rose-950/30 dark:text-rose-300">{{ $errors->first('buy') }}</p>
                @endif

                <div class="mt-4 grid grid-cols-2 gap-2">
                    <button type="button" x-on:click="__ipOpen = false; $wire.closeBuy()"
                            class="rounded-2xl border border-slate-200 py-3 text-xs font-extrabold text-slate-500 transition hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">
                        انصراف
                    </button>
                    <button type="button" wire:click="confirmBuy" wire:loading.attr="disabled" wire:target="confirmBuy" {{ ($buyPlan === null || $walletBalance < (int) ($buyPlan?->price ?? 0)) ? 'disabled' : '' }}
                            class="rounded-2xl py-3 text-xs font-extrabold transition active:scale-[.98] disabled:opacity-50 {{ $buyPlan !== null && $walletBalance >= (int) ($buyPlan?->price ?? 0) ? 'bg-gradient-to-l from-orange-500 to-amber-500 text-white shadow-lg shadow-orange-500/25' : 'bg-slate-200 text-slate-400 dark:bg-slate-800' }}">
                        پرداخت و فعال‌سازی
                    </button>
                </div>
                @if ($buyPlan !== null && $walletBalance < (int) $buyPlan->price)
                    <p class="mt-2 text-center text-[10px] font-bold text-amber-600 dark:text-amber-400">موجودی کافی نیست — از کیف پول شارژ کنید یا طرح ارزان‌تری انتخاب کنید.</p>
                @endif
            @endif
        </div>
    </x-modal-panel>

    {{-- ───────── v0.89.0 — share-link modal (لینک فروش / خریدِ سریع) ───────── --}}
    <div x-data="{ copied: false }" x-effect="copied = false; if ($wire.shareProductId) { setTimeout(() => navigator.clipboard?.writeText($wire.shareUrl).catch(() => {}), 50); }">
        <x-modal-panel open="$wire.shareProductId !== null" max-width="sm" labelledby="share-link-title" in-frame
                       close-js="$wire.closeShare()">
            <x-slot:header>
                <div class="flex items-center justify-between px-5 py-4">
                    <h3 id="share-link-title" class="flex items-center gap-2 text-sm font-extrabold">
                        <span class="grid size-8 place-items-center rounded-xl bg-primary-600/10 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                            <x-icon name="link" class="size-4" />
                        </span>
                        لینک فروش این محصول
                    </h3>
                    <button type="button" x-on:click="__ipOpen = false; $wire.closeShare()"
                            class="grid size-8 place-items-center rounded-xl text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بستن">
                        <x-icon name="x" class="size-4" />
                    </button>
                </div>
            </x-slot:header>

            <div class="p-5">
                <p class="text-[11px] leading-6 text-slate-500 dark:text-slate-400">
                    این لینک را در بایو، استوری یا پست‌های اینستاگرام بگذارید. بازکنندهٔ لینک یک <b class="text-slate-700 dark:text-slate-200">صفحهٔ خریدِ سریع</b> می‌بیند: تصویر و مشخصات همین محصول، فقط تنوع‌های <b class="text-slate-700 dark:text-slate-200">فروشگاه شما</b>، و با یک لمس به سبد خرید اضافه می‌شود (محصولِ بدون تنوع مستقیم به سبد می‌رود).
                </p>

                <div class="mt-3 flex items-stretch gap-2" dir="ltr">
                    <input type="text" readonly value="{{ $this->shareUrl }}"
                           class="w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-left font-mono text-[11px] font-bold text-slate-600 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    <button type="button" @click="navigator.clipboard?.writeText('{{ $this->shareUrl }}'); copied = true; setTimeout(() => copied = false, 2200); $wire.dispatch('panel-toast', { type: 'success', message: 'لینک فروش کپی شد. ✅' })"
                            class="shrink-0 rounded-xl bg-primary-600 px-4 text-[10.5px] font-extrabold text-white transition hover:bg-primary-700">
                        <span x-show="!copied">کپی</span>
                        <span x-show="copied" x-cloak>✓</span>
                    </button>
                </div>

                <p class="mt-3 rounded-xl bg-slate-50 px-3 py-2 text-[10px] leading-5 text-slate-400 dark:bg-slate-800/60">
                    نشانی کوتاه است: <span dir="ltr">{{ parse_url(url('/'), PHP_URL_HOST) }}/p/{{ $this->shareProductId }}</span>
                </p>
            </div>
        </x-modal-panel>
    </div>

</div>