<div class="ip-fade-up">
    @php
        $handle = $shop->seller?->instagram_username ?: $shop->instagram_username;
        $activeCat = $categories->firstWhere('id', $catId);
        $filtersActive = $catId > 0 || $q !== '' || $sort !== 'newest';
        $sorts = [
            'newest'    => 'جدیدترین',
            'cheap'     => 'ارزان‌ترین',
            'expensive' => 'گران‌ترین',
            'popular'   => 'پربازدیدترین',
            'discount'  => 'تخفیف‌دار',
        ];
    @endphp

    {{-- ═══════════════ Sticky shop header ═══════════════ --}}
    <header class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/85 backdrop-blur-xl dark:border-slate-800 dark:bg-slate-950/85">
        <div class="mx-auto flex h-14 max-w-6xl items-center justify-between gap-3 px-4 sm:h-16 sm:px-6">
            <a href="{{ url()->current() }}" class="flex min-w-0 items-center gap-2.5">
                @if ($shop->logo_path)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($shop->logo_path) }}" alt="لوگوی {{ $shop->name }}"
                         class="size-9 shrink-0 rounded-xl object-cover shadow-sm">
                @else
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-primary-500 to-primary-700 text-white shadow-lg shadow-primary-600/30">
                        <x-icon name="store" class="size-4.5" />
                    </span>
                @endif
                <span class="truncate text-sm font-extrabold sm:text-base">{{ $shop->name }}</span>
            </a>

            <div class="flex shrink-0 items-center gap-1.5">
                @if ($handle)
                    <a href="https://instagram.com/{{ $handle }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex h-9 items-center gap-1.5 rounded-xl bg-gradient-to-l from-[#f9ce34] via-[#ee2a7b] to-[#6228d7] px-3 text-[11px] font-extrabold text-white shadow-md shadow-fuchsia-500/25 transition hover:opacity-90 active:scale-95">
                        <x-icon name="instagram" class="size-4" />
                        <span class="hidden sm:inline">اینستاگرام</span>
                    </a>
                @endif

                {{-- live cart badge (guest-friendly: shared-cookie cart) --}}
                <a href="{{ route('shop.cart') }}" wire:navigate
                   class="relative grid size-9 place-items-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:border-primary-300 hover:text-primary-600 active:scale-95 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"
                   aria-label="سبد خرید">
                    <x-icon name="cart" class="size-4.5" />
                    <span data-cart-badge
                          class="absolute -right-1 -top-1 grid min-w-4 place-items-center rounded-full bg-primary-600 px-1 text-[9px] font-bold text-white shadow {{ $cartCount === 0 ? 'hidden' : '' }}"
                          data-count="{{ $cartCount }}">{{ \App\Support\Fmt::toFa($cartCount) }}</span>
                </a>

                <x-theme-toggle class="size-9 text-slate-500" />
            </div>
        </div>
    </header>

    {{-- ═══════════════ HERO ═══════════════ --}}
    <section class="relative">
        <div class="relative h-40 overflow-hidden sm:h-56 lg:h-64">
            @if ($shop->banner_path)
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($shop->banner_path) }}" alt="بنر {{ $shop->name }}"
                     class="size-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/60 via-transparent to-transparent" aria-hidden="true"></div>
            @else
                <div class="relative size-full bg-gradient-to-bl from-primary-700 via-primary-600 to-primary-500">
                    <div class="pointer-events-none absolute inset-0 opacity-30" aria-hidden="true">
                        <div class="absolute -top-10 left-1/4 size-48 rounded-full bg-white/25 blur-3xl"></div>
                        <div class="absolute -bottom-14 right-1/5 size-56 rounded-full bg-fuchsia-400/25 blur-3xl"></div>
                        <div class="absolute top-6 right-1/2 size-32 rounded-full bg-amber-300/25 blur-2xl"></div>
                    </div>
                </div>
            @endif
        </div>

        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            {{-- relative z-10 → the logo block paints ABOVE the banner/gradient hero
                (the banner wrapper is `relative` and would otherwise cover it) --}}
            <div class="relative z-10 -mt-12 flex flex-col items-center text-center sm:-mt-14">
                {{-- logo --}}
                <div class="grid size-24 shrink-0 place-items-center overflow-hidden rounded-3xl border-4 border-white bg-white shadow-xl shadow-slate-900/10 sm:size-28 dark:border-slate-950 dark:bg-slate-900">
                    @if ($shop->logo_path)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($shop->logo_path) }}" alt="لوگوی {{ $shop->name }}" class="size-full object-cover">
                    @else
                        <span class="text-3xl font-black text-primary-600 dark:text-primary-400">{{ mb_substr($shop->name, 0, 1) }}</span>
                    @endif
                </div>

                {{-- name + badge --}}
                <h1 class="mt-3 flex items-center gap-1.5 text-lg font-black sm:text-2xl">
                    {{ $shop->name }}
                    <span class="grid size-5 place-items-center rounded-full bg-emerald-500 text-white shadow-sm sm:size-6" title="فروشگاه فعال و تأییدشده">
                        <x-icon name="check" class="size-3 sm:size-3.5" />
                    </span>
                </h1>

                {{-- handle + status --}}
                <div class="mt-2 flex flex-wrap items-center justify-center gap-2">
                    @if ($handle)
                        <span class="inline-flex items-center gap-1 rounded-full bg-gradient-to-l from-fuchsia-500/10 to-amber-500/10 px-2.5 py-1 text-[10px] font-extrabold text-fuchsia-600 sm:text-[11px] dark:text-fuchsia-400" dir="ltr">
                            <x-icon name="instagram" class="size-3" />
                            {{ '@'.$handle }}
                        </span>
                    @endif
                    <span class="inline-flex items-center gap-1.5 text-[10px] font-bold text-emerald-600 sm:text-[11px] dark:text-emerald-400">
                        <span class="relative flex size-2">
                            <span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-60"></span>
                            <span class="relative inline-flex size-2 rounded-full bg-emerald-500"></span>
                        </span>
                        فروشگاه فعال و تأییدشده
                    </span>
                    @if ($identityVerified)
                        {{-- v0.84.0 — نشان اعتماد: مدیر، مدارک احراز هویت این فروشنده را تأیید کرده است --}}
                        <span class="inline-flex items-center gap-1 rounded-full bg-teal-100 px-2.5 py-1 text-[10px] font-extrabold text-teal-700 sm:text-[11px] dark:bg-teal-950/50 dark:text-teal-300" title="مدیر سایت، اطلاعات شخصی و مدارک این فروشنده را تأیید کرده است">
                            <x-icon name="shield-check" class="size-3" />
                            هویت فروشنده احراز شده
                        </span>
                    @endif
                </div>

                @if ($shop->about)
                    <p class="mt-3 max-w-2xl text-xs leading-6 text-slate-500 sm:text-sm sm:leading-7 dark:text-slate-400">{{ $shop->about }}</p>
                @endif

                {{-- CTA row --}}
                <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                    @if ($handle)
                        <a href="https://instagram.com/{{ $handle }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 rounded-2xl bg-gradient-to-l from-[#f9ce34] via-[#ee2a7b] to-[#6228d7] px-4 py-2.5 text-[11px] font-extrabold text-white shadow-lg shadow-fuchsia-500/30 transition hover:opacity-90 active:scale-95 sm:text-xs">
                            <x-icon name="instagram" class="size-4" />
                            دنبال کردن در اینستاگرام
                        </a>
                    @endif
                    <button type="button" x-data="{ copied: false }"
                            @click="navigator.clipboard && navigator.clipboard.writeText('{{ $storefrontUrl }}').then(() => { copied = true; setTimeout(() => copied = false, 1800) })"
                            class="inline-flex items-center gap-1.5 rounded-2xl border border-slate-300 bg-white px-4 py-2.5 text-[11px] font-extrabold text-slate-600 shadow-sm transition hover:border-primary-300 hover:text-primary-600 active:scale-95 sm:text-xs dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                        <span x-show="!copied" class="flex items-center gap-1.5"><x-icon name="copy" class="size-3.5" /> کپی آدرس فروشگاه</span>
                        <span x-show="copied" x-cloak class="flex items-center gap-1.5 text-emerald-500"><x-icon name="circle-check" class="size-3.5" /> کپی شد</span>
                    </button>

                    {{-- owner shortcut: this seller is viewing their own shop --}}
                    @if ((\App\Support\PanelAuth::sellerAcrossPanels()?->id ?? 0) === (int) $shop->seller_id)
                        <a href="{{ route('seller.home') }}" wire:navigate
                           class="inline-flex items-center gap-1.5 rounded-2xl bg-primary-600 px-4 py-2.5 text-[11px] font-extrabold text-white shadow-lg shadow-primary-600/30 transition hover:bg-primary-700 active:scale-95 sm:text-xs">
                            <x-icon name="store" class="size-4" />
                            بازگشت به پنل فروشندگی
                        </a>
                    @endif
                </div>

                {{-- stats --}}
                <div class="mt-5 grid w-full max-w-md grid-cols-2 divide-x divide-x-reverse divide-slate-200 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:divide-slate-800 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-col items-center gap-0.5 p-3 sm:p-4">
                        <span class="flex items-center gap-1 text-base font-black text-primary-600 sm:text-xl dark:text-primary-400">
                            <x-icon name="package" class="size-4 text-slate-300 dark:text-slate-600" />
                            {{ \App\Support\Fmt::toFa($stats['products']) }}
                        </span>
                        <span class="text-[9px] font-bold text-slate-400 sm:text-[10px]">محصول</span>
                    </div>
                    <div class="flex flex-col items-center gap-0.5 p-3 sm:p-4">
                        <span class="flex items-center gap-1 text-base font-black text-primary-600 sm:text-xl dark:text-primary-400">
                            <x-icon name="eye" class="size-4 text-slate-300 dark:text-slate-600" />
                            {{ \App\Support\Fmt::toFa($stats['views']) }}
                        </span>
                        <span class="text-[9px] font-bold text-slate-400 sm:text-[10px]">بازدید</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ═══════════════ Story rings — EVERY story is its own ring (STOREFRONT-ONLY) ═══════════════
         Client: «استوری‌هایی که فروشنده می‌گذارد در خود فروشگاه هم نمایش داده شود — ۵ استوری
         انگار ۵ تا اکانت استوری گذاشته؛ فقط اینجا، نه بقیه جاها». Each ring's face = the
         story's picked icon (add-story modal) → media (image) → shop logo fallback.
         Tapping a ring opens the viewer AT that story. ═══════════════ --}}
    @if ($storefrontStories->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 pt-5 sm:px-6" aria-label="استوری‌های فروشگاه">
            <div class="scroll-slim -mx-1 flex gap-3 overflow-x-auto px-1 pb-2 sm:gap-4">
                @foreach ($storefrontStories as $story)
                    @php
                        $sfSeen = in_array($story->id, $storefrontSeenIds, true);
                        $sfIcon = $story->iconUrl()
                            ?? ($story->shop->logo_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($story->shop->logo_path) : null);
                        $sfLabel = $story->product?->name !== null && $story->product?->name !== ''
                            ? $story->product->name
                            : trim((string) \Illuminate\Support\Str::words(trim((string) $story->caption), 3, '…'));
                    @endphp
                    <button type="button" wire:click="openStoryAt({{ $loop->index }})"
                            wire:key="sf-story-{{ $story->id }}"
                            class="group relative w-[4.75rem] shrink-0 text-center transition active:scale-95 sm:w-24"
                            aria-label="نمایش استوری {{ \App\Support\Fmt::fa($loop->iteration) }}">
                        <span class="relative inline-grid place-items-center rounded-full p-[3px] {{ $sfSeen ? 'bg-slate-300 dark:bg-slate-700' : 'bg-gradient-to-tr from-amber-400 via-rose-500 to-primary-600' }}">
                            <span class="grid size-16 place-items-center overflow-hidden rounded-full bg-white p-[3px] sm:size-20 dark:bg-slate-950">
                                @if ($sfIcon)
                                    <img src="{{ $sfIcon }}" alt="استوری {{ \App\Support\Fmt::fa($loop->iteration) }} {{ $shop->name }}" loading="lazy"
                                         class="size-full rounded-full object-cover">
                                @else
                                    <span class="grid size-full place-items-center bg-gradient-to-br from-primary-500 to-primary-700 text-white">
                                        <x-icon name="store" class="size-6" />
                                    </span>
                                @endif
                            </span>
                            @if ($story->isVideo())
                                <span class="absolute bottom-0 left-1/2 grid size-5 -translate-x-1/2 place-items-center rounded-full bg-slate-900/85 text-white shadow ring-2 ring-white dark:ring-slate-950">
                                    <x-icon name="play" class="size-2.5" />
                                </span>
                            @endif
                        </span>
                        <span class="mt-1.5 block truncate text-[10px] font-bold text-slate-600 sm:text-[11px] dark:text-slate-300">
                            {{ $sfLabel !== '' ? $sfLabel : 'استوری '.\App\Support\Fmt::fa($loop->iteration) }}
                        </span>
                    </button>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ═══════════════ فروش ویژه — SPECIAL SALE (dedicated, with live countdown) ═══════════════ --}}
    @if ($special->isNotEmpty() && ! $filtersActive)
        <section class="cv-auto mx-auto max-w-6xl px-4 pt-7 sm:px-6" aria-label="فروش ویژه">
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-bl from-rose-600 via-rose-500 to-orange-500 p-4 shadow-xl shadow-rose-500/25 sm:p-5">
                {{-- decorative glow --}}
                <div class="pointer-events-none absolute inset-0 opacity-25" aria-hidden="true">
                    <div class="absolute -top-10 left-10 size-36 rounded-full bg-white/30 blur-3xl"></div>
                    <div class="absolute -bottom-14 right-1/4 size-44 rounded-full bg-amber-300/30 blur-3xl"></div>
                </div>

                <div class="relative flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="grid size-10 place-items-center rounded-2xl bg-white/20 backdrop-blur">
                            <x-icon name="flame" class="size-5" />
                        </span>
                        <div>
                            <h2 class="flex items-center gap-1.5 text-base font-black text-white sm:text-lg">
                                فروش ویژه
                                <span class="relative flex size-2">
                                    <span class="absolute inline-flex size-full animate-ping rounded-full bg-white opacity-70"></span>
                                    <span class="relative inline-flex size-2 rounded-full bg-white"></span>
                                </span>
                            </h2>
                            <p class="text-[10.5px] font-bold text-rose-50/90 sm:text-[11px]">فرصت محدود — تا پایان زمان باقی‌مانده</p>
                        </div>
                    </div>

                    {{-- live countdown to the soonest deadline --}}
                    @if ($specialDeadlineMs)
                        <div x-data="sfCountdown({{ $specialDeadlineMs }})" class="flex items-center gap-1.5" dir="ltr" aria-label="زمان باقی‌مانده فروش ویژه">
                            <span class="grid min-w-9 place-items-center rounded-xl bg-white/20 px-1.5 py-1 text-center backdrop-blur">
                                <b class="font-mono text-sm font-black leading-4 text-white" x-text="pad(d)" :aria-label="d + ' روز'">۰۰</b>
                                <i class="text-[7.5px] font-bold not-italic text-rose-50/80">روز</i>
                            </span>
                            <span class="text-white/60">:</span>
                            <span class="grid min-w-9 place-items-center rounded-xl bg-white/20 px-1.5 py-1 text-center backdrop-blur">
                                <b class="font-mono text-sm font-black leading-4 text-white" x-text="pad(h)">۰۰</b>
                                <i class="text-[7.5px] font-bold not-italic text-rose-50/80">ساعت</i>
                            </span>
                            <span class="text-white/60">:</span>
                            <span class="grid min-w-9 place-items-center rounded-xl bg-white/20 px-1.5 py-1 text-center backdrop-blur">
                                <b class="font-mono text-sm font-black leading-4 text-white" x-text="pad(m)">۰۰</b>
                                <i class="text-[7.5px] font-bold not-italic text-rose-50/80">دقیقه</i>
                            </span>
                            <span class="text-white/60">:</span>
                            <span class="grid min-w-9 place-items-center rounded-xl bg-white px-1.5 py-1 text-center shadow-md">
                                <b class="font-mono text-sm font-black leading-4 text-rose-600" x-text="pad(s)">۰۰</b>
                                <i class="text-[7.5px] font-bold not-italic text-rose-500/80">ثانیه</i>
                            </span>
                        </div>
                    @endif
                </div>

                {{-- special products slider --}}
                <div class="scrollbar-hide relative -mx-4 mt-4 flex snap-x snap-mandatory gap-3 overflow-x-auto px-4 pb-1 sm:-mx-5 sm:px-5" data-slider-track>
                    @foreach ($special as $product)
                        @include('livewire.storefront.partials.product-card', ['product' => $product, 'isFav' => in_array($product->id, $favoriteIds), 'prefix' => 'special', 'variant' => 'special'])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ═══════════════ PRODUCT SLIDERS (only without active filters) ═══════════════ --}}
    @unless ($filtersActive)
        @php
            $sliders = [
                ['key' => 'newest', 'title' => 'جدیدترین محصولات', 'icon' => 'sparkles',   'items' => $newest,     'accent' => 'from-primary-500 to-primary-700'],
                ['key' => 'discount', 'title' => 'تخفیف‌های ویژه', 'icon' => 'coins',       'items' => $discounted, 'accent' => 'from-rose-500 to-rose-700', 'onlyIf' => $discounted->isNotEmpty()],
                ['key' => 'popular', 'title' => 'پربازدیدترین‌ها',  'icon' => 'trending-up', 'items' => $popular,    'accent' => 'from-amber-500 to-orange-600', 'onlyIf' => $popular->isNotEmpty()],
            ];
        @endphp
        @foreach ($sliders as $slider)
            @if (! isset($slider['onlyIf']) || $slider['onlyIf'])
                @if ($slider['items']->isNotEmpty())
                    <section class="cv-auto mx-auto max-w-6xl px-4 pt-8 sm:px-6" aria-label="{{ $slider['title'] }}">
                        <div class="flex items-center justify-between pb-3">
                            <div class="flex items-center gap-2">
                                <span class="grid size-7 place-items-center rounded-lg bg-gradient-to-bl text-white shadow-md {{ $slider['accent'] }}">
                                    <x-icon name="{{ $slider['icon'] }}" class="size-3.5" />
                                </span>
                                <h2 class="text-sm font-extrabold sm:text-base">{{ $slider['title'] }}</h2>
                            </div>
                            <div class="hidden items-center gap-1 lg:flex" x-data
                                 aria-hidden="true">
                                <button type="button"
                                        @click="$el.closest('section').querySelector('[data-slider-track]').scrollBy({ left: 320, behavior: 'smooth' })"
                                        class="grid size-8 place-items-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300"
                                        aria-label="اسلاید قبلی">
                                    <x-icon name="chevron-right" class="size-4" />
                                </button>
                                <button type="button"
                                        @click="$el.closest('section').querySelector('[data-slider-track]').scrollBy({ left: -320, behavior: 'smooth' })"
                                        class="grid size-8 place-items-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300"
                                        aria-label="اسلاید بعدی">
                                    <x-icon name="chevron-left" class="size-4" />
                                </button>
                            </div>
                        </div>

                        <div class="scrollbar-hide -mx-4 flex snap-x snap-mandatory gap-3 overflow-x-auto px-4 pb-2 sm:mx-0 sm:px-0" data-slider-track>
                            @foreach ($slider['items'] as $product)
                                @include('livewire.storefront.partials.product-card', ['product' => $product, 'isFav' => in_array($product->id, $favoriteIds), 'prefix' => $slider['key'], 'variant' => 'slide'])
                            @endforeach
                        </div>
                    </section>
                @endif
            @endif
        @endforeach
    @endunless

    {{-- ═══════════════ ALL PRODUCTS + FILTERS ═══════════════ --}}
    <section id="sf-products" class="mx-auto max-w-6xl scroll-mt-20 px-4 pb-16 pt-8 sm:px-6">
        <div class="flex items-center justify-between pb-3">
            <div class="flex items-center gap-2">
                <span class="grid size-7 place-items-center rounded-lg bg-primary-600/10 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                    <x-icon name="store" class="size-3.5" />
                </span>
                <h2 class="text-sm font-extrabold sm:text-base">{{ $activeCat?->name ?: 'همه محصولات' }}</h2>
            </div>
            <span class="text-[11px] font-bold text-slate-400">{{ \App\Support\Fmt::toFa($grid->count()) }} محصول</span>
        </div>

        {{-- toolbar: search + filters + sort chips --}}
        <div class="flex flex-col gap-2.5 rounded-3xl border border-slate-200 bg-white p-3 shadow-sm sm:flex-row sm:items-center dark:border-slate-800 dark:bg-slate-900">
            <label class="flex flex-1 items-center gap-2 rounded-2xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 transition focus-within:border-primary-400 focus-within:bg-white dark:border-slate-700 dark:bg-slate-800">
                <x-icon name="search" class="size-4 shrink-0 text-slate-400" />
                <input type="search" wire:model.live.debounce.400ms="q" placeholder="جستجو در محصولات…"
                       class="w-full bg-transparent text-xs outline-none placeholder:text-slate-400">
            </label>

            {{-- v0.42.0 wave-4 — $filterBlocks is materialised only while the
                 modal is open; the BUTTON's visibility keys off the cheap
                 publishedFilters list instead. --}}
            @if ($publishedFilters->isNotEmpty())
                <button type="button" wire:click="openFilters" wire:key="open-filters"
                        class="relative inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl border px-3.5 py-2 text-[10.5px] font-extrabold transition active:scale-95 {{ $specPicksCount > 0
                            ? 'border-primary-600 bg-primary-600 text-white shadow-md shadow-primary-600/25'
                            : 'border-slate-200 bg-slate-100 text-slate-500 hover:bg-slate-200 hover:text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}">
                    <x-icon name="filter" class="size-3.5" />
                    فیلترها
                    @if ($specPicksCount > 0)
                        <span class="grid min-w-4 place-items-center rounded-full bg-white px-1 text-[8.5px] font-black text-primary-700">{{ \App\Support\Fmt::toFa($specPicksCount) }}</span>
                    @endif
                </button>
            @endif

            <div class="scrollbar-hide -mx-1 flex gap-1.5 overflow-x-auto px-1" role="group" aria-label="مرتب‌سازی">
                @foreach ($sorts as $key => $label)
                    <button type="button" wire:key="sort-{{ $key }}"
                            wire:click="$set('sort', '{{ $key }}')"
                            class="shrink-0 rounded-xl px-3 py-2 text-[10.5px] font-extrabold transition active:scale-95 {{ $sort === $key ? 'bg-primary-600 text-white shadow-md shadow-primary-600/25' : 'bg-slate-100 text-slate-500 hover:bg-slate-200 hover:text-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- grid --}}
        <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            @forelse ($grid as $product)
                @include('livewire.storefront.partials.product-card', ['product' => $product, 'isFav' => in_array($product->id, $favoriteIds), 'prefix' => 'grid', 'variant' => 'grid'])
            @empty
                <div class="col-span-2 flex flex-col items-center gap-3 rounded-3xl border border-dashed border-slate-300 py-12 text-center sm:col-span-3 lg:col-span-4 dark:border-slate-700">
                    <span class="grid size-16 place-items-center rounded-3xl bg-primary-50 text-primary-400 dark:bg-primary-950">
                        <x-icon name="package" class="size-8" />
                    </span>
                    @if ($q !== '' || $catId > 0 || $sort === 'discount')
                        <p class="text-sm font-extrabold">محصولی پیدا نشد</p>
                        <p class="max-w-[280px] text-xs leading-6 text-slate-400">با این فیلترها محصولی نیست؛ فیلترها را پاک کنید یا عبارت دیگری ببینید.</p>
                        <button type="button" wire:click="$set('catId', 0); $set('q', ''); $set('sort', 'newest')"
                                class="rounded-xl bg-primary-600 px-4 py-2 text-[11px] font-extrabold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700">
                            پاک کردن فیلترها
                        </button>
                    @else
                        <p class="text-sm font-extrabold">این فروشگاه هنوز محصولی منتشر نکرده است</p>
                        <p class="max-w-[280px] text-xs leading-6 text-slate-400">به‌زودی اولین محصولات اینجا نمایش داده می‌شوند.</p>
                    @endif
                </div>
            @endforelse
        </div>

        {{-- lazy-load sentinel: auto-load on scroll + a manual fallback
             button for when IntersectionObserver can't fire (old browsers,
             JS hiccups, print rendering…) --}}
        @if ($hasMore && $grid->isNotEmpty())
            <div x-data
                 x-init="new IntersectionObserver((entries, obs) => { if (entries[0].isIntersecting) $wire.call('loadMore') }, { rootMargin: '320px' }).observe($el)"
                 class="mt-6 grid place-items-center gap-3 py-2">
                <span wire:loading wire:target="loadMore" class="inline-block size-6 animate-spin rounded-full border-2 border-primary-600 border-t-transparent"></span>

                <button type="button" wire:click="loadMore" wire:loading.attr="disabled" wire:target="loadMore"
                        class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-white px-6 py-3 text-[11px] font-extrabold text-slate-600 shadow-sm transition hover:border-primary-300 hover:text-primary-600 active:scale-95 disabled:opacity-60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-primary-800 dark:hover:text-primary-400">
                    <span wire:loading.remove wire:target="loadMore"><x-icon name="plus" class="size-3.5" /></span>
                    بارگذاری محصولات بیشتر
                </button>
            </div>
        @endif
    </section>

    {{-- ═══════════════ فیلترها modal (batch 72) ═══════════════ --}}
    <x-modal-panel open="$wire.showFilters" maxWidth="md"
                   labelledby="sf-filters-title"
                   closeJs="__ipOpen = false; $wire.closeFilters()">

        <x-slot:header>
            <div class="flex items-center justify-between px-4 py-3">
                <h2 id="sf-filters-title" class="flex items-center gap-2 text-xs font-extrabold">
                    <span class="grid size-8 place-items-center rounded-xl bg-primary-100 text-primary-600 dark:bg-primary-950/60 dark:text-primary-400">
                        <x-icon name="filter" class="size-4" />
                    </span>
                    فیلتر محصولات
                </h2>
                <button type="button" class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-rose-500 dark:hover:bg-slate-800"
                        x-on:click="__ipOpen = false; $wire.closeFilters()" aria-label="بستن">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
        </x-slot:header>

        <div class="p-4">
            @forelse ($filterBlocks as $row)
                <div class="mb-4" wire:key="fb-{{ $row['filter']->id }}">
                    <p class="mb-2 flex items-center gap-1.5 text-[11px] font-extrabold">
                        <x-icon name="layers" class="size-3.5 text-primary-500" />
                        {{ $row['filter']->title }}
                    </p>

                    <div class="space-y-3">
                        @foreach ($row['blocks'] as $block)
                            <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-3 dark:border-slate-700 dark:bg-slate-800/40" wire:key="fblock-{{ $block['key'] }}">
                                <p class="mb-2 text-[10px] font-extrabold text-slate-500 dark:text-slate-400">{{ $block['label'] }}</p>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($block['values'] as $value)
                                        @php $picked = in_array($value, (array) ($specPicks[$block['key']] ?? []), true); @endphp
                                        <button type="button" data-ip-pick wire:click="toggleSpecPick('{{ $block['key'] }}', '{{ $value }}')" wire:key="spv-{{ $row['filter']->id }}-{{ $loop->parent->index }}-{{ $loop->index }}"
                                                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-[10px] font-extrabold transition active:scale-95 {{ $picked
                                                    ? 'border-primary-600 bg-primary-600 text-white shadow-md shadow-primary-600/25'
                                                    : 'border-slate-200 bg-white text-slate-600 hover:border-primary-300 hover:text-primary-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300' }}">
                                            @if (($block['colors'][$value] ?? null) !== null)
                                                <span class="inline-block size-2.5 shrink-0 rounded-full border border-black/10" style="background: {{ $block['colors'][$value] }}"></span>
                                            @endif
                                            {{ $value }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 p-8 text-center dark:border-slate-700">
                    <p class="text-xs font-extrabold">فیلتری فعال نیست</p>
                    <p class="mt-1 text-[10px] text-slate-400">فروشنده هنوز فیلتری برای فروشگاهش نساخته است.</p>
                </div>
            @endforelse
        </div>

        <x-slot:footer>
            <div class="flex items-center gap-2 px-4 py-3">
                <button type="button" wire:click="clearSpecPicks" wire:loading.attr="disabled"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-extrabold text-slate-500 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                    پاک کردن ({{ \App\Support\Fmt::toFa($specPicksCount) }})
                </button>
                <button type="button" x-on:click="__ipOpen = false; $wire.closeFilters()"
                        class="flex-1 rounded-xl bg-primary-600 py-2.5 text-[11px] font-extrabold text-white shadow-lg shadow-primary-600/25 transition hover:bg-primary-700 active:scale-95">
                    مشاهده نتایج
                </button>
            </div>
        </x-slot:footer>
    </x-modal-panel>

    {{-- ═══════════════ story viewer (opens from the rings above — storefront ONLY) ═══════════════ --}}
    @livewire('customer.story-viewer')

    {{-- ═══════════════ toast — z-[130]: floats ABOVE the story viewer
                         (z-[100]) so the guest login hint stays visible ═══════════════ --}}
    <div x-data="{ show: false, msg: '' }"
         @storefront-toast.window="msg = $event.detail.message; show = true; setTimeout(() => show = false, 2600)"
         @story-toast.window="msg = $event.detail.message; show = true; setTimeout(() => show = false, 2600)"
         x-show="show" x-transition.opacity
         class="fixed bottom-8 left-1/2 z-[130] w-72 -translate-x-1/2 rounded-2xl bg-slate-900/95 px-4 py-3 text-center text-[11px] font-bold text-white shadow-2xl dark:bg-slate-800/95"
         x-cloak>
        <span x-text="msg"></span>
    </div>
</div>
