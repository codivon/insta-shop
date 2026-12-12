{{-- جزیرهٔ فید محصول خانهٔ مشتری — رندر فرزند Lazy یعنی App\Livewire\Customer\HomeFeed.
     جستجو به‌صورت reactive از والد (صفحهٔ اصلی) اینجا می‌رسد؛ کلاس‌های بخش‌های
     منتقل‌شده عیناً از مونولیت home.blade.php کپی شده‌اند (بدون تغییر ظاهری). --}}
<div>
    {{-- ── shop results — client v0.17.15: «اسم فروشندگان یا آیدی فروشندگان
         یا فروشگاه‌ها را هم در جستجو داشته باشیم و در نتیجه جستجو، فروشگاه
         هم اضافه بشه» — matching shops (name / @handle / seller name)
         appear above the matching products. --}}
    @if ($search !== '' && $searchShops->isNotEmpty())
        <div class="mt-6" aria-label="فروشگاه‌های یافت‌شده">
            <h3 class="text-sm font-extrabold">فروشگاه‌ها</h3>
            <div class="scroll-slim mt-3 flex gap-3 overflow-x-auto pb-1">
                @foreach ($searchShops as $searchShop)
                    <a href="{{ $searchShop->storefrontUrl() }}" wire:navigate wire:key="sshop-{{ $searchShop->id }}"
                       class="flex w-52 shrink-0 items-center gap-2.5 rounded-2xl border p-3 shadow-sm transition hover:shadow-md active:scale-[0.98] {{ array_key_exists($searchShop->id, $shopBumpEnds)
                           ? 'border-orange-300 bg-gradient-to-b from-orange-50/80 to-white dark:border-orange-900/60 dark:from-orange-950/20 dark:to-slate-900'
                           : 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900' }}">
                        @if ($searchShop->logo_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($searchShop->logo_path) }}"
                                 alt="لوگوی {{ $searchShop->name }}" loading="lazy"
                                 class="size-11 shrink-0 rounded-full object-cover ring-2 ring-slate-100 dark:ring-slate-800">
                        @else
                            <span class="grid size-11 shrink-0 place-items-center rounded-full bg-gradient-to-br from-primary-500 to-primary-700 text-sm font-black text-white">{{ mb_substr($searchShop->name, 0, 1) }}</span>
                        @endif
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-1">
                                <span class="truncate text-xs font-extrabold">{{ $searchShop->name }}</span>
                                {{-- نشانِ نردبانِ فروشگاه (v0.25.0) --}}
                                @if (array_key_exists($searchShop->id, $shopBumpEnds))
                                    <span class="shrink-0 rounded-full bg-gradient-to-l from-orange-500 to-amber-500 px-1.5 py-0.5 text-[8px] font-black text-white shadow-sm" title="نردبان فعال">
                                        <x-icon name="rocket" class="size-2.5" />
                                    </span>
                                @endif
                            </span>
                            <span class="mt-0.5 flex items-center gap-1 text-[9.5px] font-semibold text-slate-400">
                                @if ($searchShop->storefrontHandle())
                                    <x-icon name="instagram" class="size-3 shrink-0" /><span class="truncate">{{ $searchShop->storefrontHandle() }}</span>
                                @endif
                            </span>
                            <span class="mt-0.5 block text-[9.5px] font-bold text-primary-600 dark:text-primary-400">{{ \App\Support\Fmt::toFa($searchShop->products_count) }} محصول</span>
                        </span>
                        <x-icon name="chevron-left" class="size-4 shrink-0 text-slate-300" />
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ── product feed (search results replace everything above) ── --}}
    <div class="mt-6 flex items-center justify-between gap-2">
        <h3 class="text-sm font-extrabold">
            {{ $search !== '' ? 'نتیجه جستجو' : 'محصولات' }}
        </h3>
        <div class="flex items-center gap-2">
            <span class="text-[11px] font-semibold text-slate-400">
                {{ \App\Support\Fmt::toFa($products->count()) }} محصول
            </span>
            <select wire:model.live="sort" aria-label="مرتب‌سازی"
                    class="rounded-xl border border-slate-200 bg-white px-2 py-1.5 text-[10px] font-semibold text-slate-600 shadow-sm outline-none dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
                <option value="newest">جدیدترین</option>
                <option value="popular">پربازدید</option>
                <option value="cheap">ارزان‌ترین</option>
                <option value="expensive">گران‌ترین</option>
            </select>
        </div>
    </div>

    <div class="mt-3 grid grid-cols-2 gap-3">
        @forelse ($products as $product)
            @php
                $isFav = in_array($product->id, $favoriteIds);
                $discount = $product->compare_at_price > 0 && $product->compare_at_price > $product->price
                    ? (int) round(100 - ($product->price / $product->compare_at_price * 100))
                    : 0;
            @endphp
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
                <a href="{{ $product->publicUrl() }}" wire:navigate class="block">
                    <div class="relative grid h-32 place-items-center overflow-hidden bg-slate-100 dark:bg-slate-800">
                        @if ($product->mainImage)
                            <img src="{{ $product->mainImage->url() }}" alt="{{ $product->name }}" loading="lazy"
                                 class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                        @else
                            <x-icon name="package" class="size-9 text-slate-300 dark:text-slate-600" />
                        @endif
                        @if ($discount > 0)
                            <span class="absolute right-2 top-2 rounded-full bg-rose-500 px-2 py-0.5 text-[9px] font-bold text-white shadow">٪{{ \App\Support\Fmt::toFa($discount) }}</span>
                        @endif
                        {{-- آیکونِ نردبان روی محصولاتِ نردبان‌شده (v0.25.0) --}}
                        @if (in_array($product->id, $bumpProductIds))
                            <span class="absolute left-2 top-2 flex items-center gap-0.5 rounded-full bg-gradient-to-l from-orange-500 to-amber-500 px-1.5 py-0.5 text-[8px] font-black text-white shadow" title="نردبان شده">
                                <x-icon name="rocket" class="size-2.5" />
                                نردبان
                            </span>
                        @endif
                        @if ($product->type === \App\Models\Product::TYPE_PHYSICAL && $product->stock < 1)
                            <span class="absolute inset-0 grid place-items-center bg-slate-900/50 text-[11px] font-bold text-white">ناموجود</span>
                        @endif
                    </div>
                </a>
                <div class="space-y-1.5 p-2.5">
                    <a href="{{ $product->publicUrl() }}" wire:navigate class="line-clamp-2 block min-h-8 text-xs font-bold leading-5 hover:text-primary-600 dark:hover:text-primary-400">
                        {{ $product->name }}
                    </a>
                    <div class="truncate text-[10px] text-slate-400">از {{ $product->shop?->name }}</div>
                    <div class="flex items-end justify-between pt-1">
                        <div>
                            @if ($discount > 0)
                                <div class="text-[9px] text-slate-400 line-through">{{ \App\Support\Fmt::fa($product->compare_at_price) }}</div>
                            @endif
                            <div class="text-xs font-extrabold text-primary-600 dark:text-primary-400">
                                {{ \App\Support\Fmt::moneyShort($product->price) }} <span class="text-[9px] font-bold text-slate-400">تومان</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" wire:click="toggleFavorite({{ $product->id }})"
                                    class="grid size-7 place-items-center rounded-lg border border-slate-200 transition active:scale-90 dark:border-slate-700 {{ $isFav ? 'text-rose-500' : 'text-slate-400 hover:text-rose-400' }}"
                                    aria-label="{{ $isFav ? 'حذف از علاقه‌مندی‌ها' : 'افزودن به علاقه‌مندی‌ها' }}">
                                <x-icon name="heart" class="size-3.5 {{ $isFav ? 'fill-current' : '' }}" />
                            </button>
                            @if ($product->variants_count > 0)
                                <a href="{{ $product->publicUrl() }}" wire:navigate
                                   class="grid size-7 place-items-center rounded-lg bg-primary-600 text-white shadow-md shadow-primary-600/30 transition active:scale-90"
                                   aria-label="مشاهده و انتخاب تنوع" title="انتخاب تنوع در صفحه محصول">
                                    <x-icon name="layers" class="size-3.5" />
                                </a>
                            @else
                                <button type="button" wire:click="addToCart({{ $product->id }})" @disabled($product->type !== \App\Models\Product::TYPE_DOWNLOADABLE && $product->stock < 1)
                                        class="grid size-7 place-items-center rounded-lg bg-primary-600 text-white shadow-md shadow-primary-600/30 transition active:scale-90 disabled:opacity-40 disabled:shadow-none"
                                        aria-label="افزودن به سبد خرید">
                                    <x-icon name="plus" class="size-3.5" />
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-2 rounded-2xl border border-dashed border-slate-300 p-8 text-center dark:border-slate-700">
                <x-icon name="search" class="mx-auto size-8 text-slate-300 dark:text-slate-600" />
                <p class="mt-3 text-xs font-bold text-slate-500 dark:text-slate-400">
                    @if ($search !== '')
                        محصولی برای «{{ $search }}» پیدا نشد.
                    @else
                        هنوز محصولی برای نمایش وجود ندارد.
                    @endif
                </p>
            </div>
        @endforelse
    </div>

    {{-- lazy-load sentinel (IntersectionObserver → home-load-more) —
         client v0.17.15: «وقتی محصول در حال بارگذاری هست بنویسه در حال
         بارگذاری تا کاربر بدونه باید منتظر بمونه» — the old wire:loading
         classes were INVERTED (added opacity-0 while loading → the
         spinner was hidden exactly when needed and visible when idle);
         now a spinner + «در حال بارگذاری…» pill shows only during the
         loadMore commit, same wording as the seller/admin pages. --}}
    @if ($hasMore && $products->isNotEmpty())
        <div x-data
             x-init="new IntersectionObserver((entries) => { if (entries[0].isIntersecting) $wire.call('loadMore') }, { rootMargin: '260px' }).observe($el)"
             class="mt-6 grid place-items-center py-3">
            <div wire:loading wire:target="loadMore"
                 class="flex items-center gap-2 rounded-full bg-primary-50 px-4 py-2 text-primary-600 shadow-sm dark:bg-primary-950/40 dark:text-primary-300">
                <span class="inline-block size-4 animate-spin rounded-full border-2 border-current border-t-transparent" aria-hidden="true"></span>
                <span class="text-[11px] font-extrabold">در حال بارگذاری محصولات…</span>
            </div>
        </div>
    @endif

    <div class="pb-2"></div>
</div>
