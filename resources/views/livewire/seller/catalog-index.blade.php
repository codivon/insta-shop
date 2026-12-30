<div class="ip-fade-up"
     x-data="{ catOpen: false }">

    {{-- ───────── Sticky page header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/90">
        <div class="flex items-center justify-between px-4 py-3">
            <div class="flex items-center gap-2.5">
                <a href="{{ route('seller.shop') }}" wire:navigate
                   class="grid size-10 place-items-center rounded-2xl border border-slate-200 bg-white text-slate-500 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"
                   aria-label="بازگشت به فروشگاه من">
                    <x-icon name="arrow-right" class="size-5" />
                </a>
                <div>
                    <div class="text-sm font-extrabold leading-5">کاتالوگ محصولات</div>
                    <div class="text-[11px] text-slate-400">کالاهای موجود پلتفرم — قبل از افزودن، اینجا بررسی کنید</div>
                </div>
            </div>
            <x-theme-toggle class="size-10 text-slate-500" />
        </div>
    </div>

    <div class="px-4 pt-4">

        {{-- ───────── راهنمای کوتاه ───────── --}}
        <div class="mb-3 flex items-start gap-2.5 rounded-2xl border border-primary-200 bg-gradient-to-l from-primary-50/80 to-transparent p-3.5 dark:border-primary-900 dark:from-primary-950/30">
            <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-primary-600 text-white shadow-md shadow-primary-600/25">
                <x-icon name="search" class="size-4" />
            </span>
            <p class="text-[10.5px] leading-5 text-slate-600 dark:text-slate-300">
                اگر کالایی که می‌خواهید بفروشید از قبل اینجا هست، <b class="text-primary-700 dark:text-primary-300">دوباره نسازید</b>؛
                با «شما هم بفروشید» به همان کالا بپیوندید و فقط قیمت و تنوع‌های خودتان را اضافه کنید.
            </p>
        </div>

        {{-- ───────── جست‌وجو ───────── --}}
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 right-3 grid place-items-center text-slate-400">
                <x-icon name="search" class="size-4" />
            </span>
            <input type="search" wire:model.live.debounce.500ms="search"
                   placeholder="مثال: گوشی سامسونگ a55"
                   class="w-full rounded-2xl border border-slate-200 bg-white py-3 pe-4 ps-11 text-xs font-semibold outline-none transition placeholder:text-slate-400 focus:border-primary-400 focus:ring-2 focus:ring-primary-500/20 dark:border-slate-700 dark:bg-slate-900">
            <span wire:loading wire:target="search" class="absolute inset-y-0 left-3 grid place-items-center">
                <span class="size-4 animate-spin rounded-full border-2 border-primary-300 border-t-primary-600"></span>
            </span>
        </div>

        {{-- ───────── دسته‌بندی‌ها (چیپ افقی) ───────── --}}
        <div class="scroll-slim mt-3 flex gap-1.5 overflow-x-auto pb-1">
            <button type="button" wire:click="$set('categoryId', 0)"
                    class="shrink-0 rounded-full px-3.5 py-1.5 text-[10px] font-extrabold transition {{ $categoryId === 0
                        ? 'bg-primary-600 text-white shadow-md shadow-primary-600/25'
                        : 'border border-slate-200 bg-white text-slate-500 hover:border-primary-300 hover:text-primary-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300' }}">
                همه
            </button>
            @foreach ($categories as $category)
                <button type="button" wire:click="$set('categoryId', {{ $category->id }})"
                        class="shrink-0 rounded-full px-3.5 py-1.5 text-[10px] font-extrabold transition {{ $categoryId === $category->id
                            ? 'bg-primary-600 text-white shadow-md shadow-primary-600/25'
                            : 'border border-slate-200 bg-white text-slate-500 hover:border-primary-300 hover:text-primary-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300' }}"
                        wire:key="cat-{{ $category->id }}">
                    {{ $category->name }}
                </button>
            @endforeach
        </div>

        {{-- ───────── مرتب‌سازی ───────── --}}
        <div class="mt-2 grid grid-cols-4 gap-1.5" role="group" aria-label="مرتب‌سازی کاتالوگ">
            @foreach (['newest' => 'جدیدترین', 'cheap' => 'ارزان‌ترین', 'expensive' => 'گران‌ترین', 'sellers' => 'پرفروش'] as $key => $label)
                <button type="button" wire:click="$set('sort', '{{ $key }}')"
                        class="rounded-xl px-1 py-2 text-[9.5px] font-extrabold transition {{ $sort === $key
                            ? 'bg-slate-900 text-white dark:bg-slate-700'
                            : 'border border-slate-200 bg-white text-slate-500 hover:text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300' }}"
                        wire:key="sort-{{ $key }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- ───────── فهرست کالاها ───────── --}}
        <div class="mt-3 space-y-2.5">
            @forelse ($rows as $row)
                <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm transition hover:border-primary-200 dark:border-slate-800 dark:bg-slate-900" wire:key="cat-{{ $row->id }}">
                    <div class="flex items-start gap-3">
                        {{-- تصویر --}}
                        <div class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-2xl border border-slate-100 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                            @if ($row->mainImage)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($row->mainImage->path) }}" alt="{{ $row->name }}"
                                     class="size-full object-cover">
                            @else
                                <x-icon name="package" class="size-6 text-slate-300" />
                            @endif
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <p class="min-w-0 flex-1 truncate text-[12px] font-extrabold leading-5" title="{{ $row->name }}">{{ $row->name }}</p>
                                <span class="shrink-0 rounded-full bg-primary-50 px-2 py-0.5 text-[9px] font-black text-primary-700 dark:bg-primary-950 dark:text-primary-300">
                                    {{ \App\Support\Fmt::toFa(1 + (int) ($sellerCounts[$row->id] ?? 0)) }} فروشنده
                                </span>
                            </div>

                            <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[10px] font-bold text-slate-400">
                                <span class="inline-flex items-center gap-1">
                                    <x-icon name="store" class="size-3" />
                                    {{ $row->shop?->name ?: 'فروشگاه' }}
                                </span>
                                @if ($row->category)
                                    <span>·</span>
                                    <span>{{ $row->category->name }}</span>
                                @endif
                                <span>·</span>
                                <span>{{ \App\Support\Fmt::toFa((int) ($variantCounts[$row->id] ?? 0)) }} تنوع</span>
                            </div>

                            <div class="mt-1.5 flex items-center justify-between gap-2">
                                @if ($joinedMap->has($row->id))
                                    <span class="text-[10px] font-extrabold text-emerald-600 dark:text-emerald-400">
                                        از {{ \App\Support\Fmt::money((int) $row->price) }}
                                    </span>
                                    <a href="{{ route('seller.products.edit', $joinedMap[$row->id]) }}" wire:navigate
                                       class="flex shrink-0 items-center gap-1.5 rounded-xl border border-emerald-300 bg-emerald-50 px-3 py-2 text-[10px] font-extrabold text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                        <x-icon name="circle-check" class="size-3.5" />
                                        فروش شما — ویرایش تنوع‌ها
                                    </a>
                                @else
                                    <span class="text-[10px] font-extrabold text-slate-500 dark:text-slate-300">
                                        از {{ \App\Support\Fmt::money((int) $row->price) }}
                                    </span>
                                    <a href="{{ route('seller.products.join', $row->id) }}" wire:navigate
                                       class="flex shrink-0 items-center gap-1.5 rounded-xl bg-gradient-to-l from-fuchsia-600 via-primary-600 to-orange-500 px-3 py-2 text-[10px] font-extrabold text-white shadow-md shadow-primary-600/25 transition hover:brightness-105 active:scale-95">
                                        <x-icon name="plus" class="size-3.5" />
                                        شما هم بفروشید
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 px-4 py-10 text-center dark:border-slate-700">
                    <x-icon name="search" class="mx-auto size-8 text-slate-300" />
                    <p class="mt-3 text-xs font-extrabold text-slate-500 dark:text-slate-300">
                        @if (trim($search) !== '')
                            چیزی با این عنوان در کاتالوگ نیست
                        @else
                            هنوز کالایی در کاتالوگ نیست
                        @endif
                    </p>
                    <p class="mx-auto mt-1.5 max-w-[240px] text-[10px] leading-5 text-slate-400">
                        می‌توانید اولین فروشندهٔ این کالا باشید؛ بعداً فروشندگان دیگر با «شما هم بفروشید» به آن می‌پیوندند.
                    </p>
                    <a href="{{ route('seller.products.create') }}" wire:navigate
                       class="mt-4 inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-[10px] font-extrabold text-slate-600 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                        <x-icon name="plus" class="size-3.5" />
                        افزودن محصول جدید
                    </a>
                </div>
            @endforelse
        </div>

        {{-- بارگذاری بیشتر (sentinel همان الگوی ShopProducts) --}}
        @if ($hasMore)
            <div class="py-4 text-center"
                 x-init="new IntersectionObserver((entries) => { if (entries[0].isIntersecting) $wire.call('loadMore') }, { rootMargin: '260px' }).observe($el)">
                <span class="inline-block size-6 animate-spin rounded-full border-2 border-primary-300 border-t-primary-600"
                      wire:loading.delay.class="opacity-0" wire:loading.delay.remove.class="opacity-100" wire:target="loadMore"></span>
            </div>
        @endif
    </div>
</div>
