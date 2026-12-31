<div class="ip-fade-up flex h-full min-h-0 flex-col">
    {{-- Everything scrollable lives in THIS inner container; the buy bar
         below is a plain flex sibling of the page shell → it can never be
         dragged up by the mobile rubber-band overscroll. --}}
    <div class="scroll-slim min-h-0 flex-1 overflow-y-auto overscroll-contain">
    {{-- ───────── Sticky in-feed header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-slate-50/95 px-4 py-3 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-950/95">
        <div class="flex items-center justify-between gap-2">
            <a href="{{ $backUrl }}" wire:navigate
               class="grid size-10 place-items-center rounded-xl text-slate-500 transition hover:bg-slate-100 dark:hover:bg-slate-800"
               aria-label="بازگشت">
                <x-icon name="arrow-left" class="size-5" />
            </a>
            {{-- clickable store chip → the seller's storefront (icon + ellipsis on long names) --}}
            <a href="{{ $storeUrl }}" wire:navigate
               class="group flex min-w-0 flex-1 items-center justify-center gap-1.5 rounded-full px-2 py-1.5 transition hover:bg-slate-100 dark:hover:bg-slate-800"
               title="مشاهده فروشگاه {{ $product->shop?->name }}">
                <span class="grid size-6 shrink-0 place-items-center rounded-lg bg-primary-100 text-primary-600 transition group-hover:bg-primary-600 group-hover:text-white dark:bg-primary-950/60 dark:text-primary-400">
                    <x-icon name="store" class="size-3.5" />
                </span>
                <span class="min-w-0 truncate text-xs font-bold text-slate-600 transition group-hover:text-primary-600 dark:text-slate-300 dark:group-hover:text-primary-400">{{ $product->shop?->name }}</span>
                <x-icon name="chevron-left" class="size-3 shrink-0 text-slate-400 transition group-hover:-translate-x-0.5 group-hover:text-primary-500" />
            </a>
            <div class="flex shrink-0 items-center gap-0.5">
                {{-- live cart badge in the page header --}}
                <a href="{{ route('shop.cart') }}" wire:navigate
                   class="relative grid size-10 place-items-center rounded-xl text-slate-500 transition hover:bg-slate-100 hover:text-primary-600 dark:hover:bg-slate-800"
                   aria-label="سبد خرید">
                    <x-icon name="cart" class="size-5" />
                    <span data-cart-badge
                          class="absolute right-0.5 top-0.5 grid min-w-4 place-items-center rounded-full bg-primary-600 px-1 text-[9px] font-bold text-white shadow {{ $cartCount === 0 ? 'hidden' : '' }}"
                          data-count="{{ $cartCount }}">{{ \App\Support\Fmt::toFa($cartCount) }}</span>
                </a>
                <button type="button" wire:click="toggleFavorite"
                        class="grid size-10 place-items-center rounded-xl transition hover:bg-slate-100 dark:hover:bg-slate-800 {{ $isFavorite ? 'text-rose-500' : 'text-slate-400 hover:text-rose-400' }}"
                        aria-label="{{ $isFavorite ? 'حذف از علاقه‌مندی‌ها' : 'افزودن به علاقه‌مندی‌ها' }}">
                    <x-icon name="heart" class="size-5 {{ $isFavorite ? 'fill-current' : '' }}" />
                </button>
            </div>
        </div>
    </div>

    @php $specialActive = $product->isSpecialActive(); @endphp

    <div class="px-4 pt-4">
        {{-- ── فروش ویژه — بالای تصویر (special sale, above the image) ── --}}
        @if ($specialActive)
            @if ($specialEndsMs)
                <div x-data="sfCountdown({{ $specialEndsMs }})"
                     class="relative mb-3 overflow-hidden rounded-2xl bg-gradient-to-l from-rose-600 via-rose-500 to-orange-500 p-3.5 shadow-lg shadow-rose-500/25">
                    <div class="pointer-events-none absolute inset-0 opacity-25" aria-hidden="true">
                        <div class="absolute -top-8 left-6 size-24 rounded-full bg-white/30 blur-2xl"></div>
                        <div class="absolute -bottom-10 right-8 size-28 rounded-full bg-amber-300/30 blur-2xl"></div>
                    </div>

                    <div class="relative flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-white/20 backdrop-blur">
                                <x-icon name="timer" class="size-4 text-white" />
                            </span>
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-white px-2 py-0.5 text-[9px] font-black text-rose-600 shadow-sm">
                                        <x-icon name="flame" class="size-2.5" />
                                        فروش ویژه
                                    </span>
                                    <span class="text-[10px] font-extrabold text-white">پیشنهاد محدود!</span>
                                </div>
                                <div class="mt-0.5 text-[9px] font-bold text-rose-50/85">تا پایان زمان باقی‌مانده فرصت دارید</div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1" dir="ltr">
                            <span class="grid min-w-8 place-items-center rounded-lg bg-white/20 px-1 py-1 backdrop-blur">
                                <b class="font-mono text-[13px] font-black leading-4 text-white" x-text="pad(d)">۰۰</b>
                                <i class="text-[6.5px] font-bold not-italic text-rose-50/80">روز</i>
                            </span>
                            <span class="text-white/60">:</span>
                            <span class="grid min-w-8 place-items-center rounded-lg bg-white/20 px-1 py-1 backdrop-blur">
                                <b class="font-mono text-[13px] font-black leading-4 text-white" x-text="pad(h)">۰۰</b>
                                <i class="text-[6.5px] font-bold not-italic text-rose-50/80">ساعت</i>
                            </span>
                            <span class="text-white/60">:</span>
                            <span class="grid min-w-8 place-items-center rounded-lg bg-white/20 px-1 py-1 backdrop-blur">
                                <b class="font-mono text-[13px] font-black leading-4 text-white" x-text="pad(m)">۰۰</b>
                                <i class="text-[6.5px] font-bold not-italic text-rose-50/80">دقیقه</i>
                            </span>
                            <span class="text-white/60">:</span>
                            <span class="grid min-w-8 place-items-center rounded-lg bg-white px-1 py-1 shadow-md">
                                <b class="font-mono text-[13px] font-black leading-4 text-rose-600" x-text="pad(s)">۰۰</b>
                                <i class="text-[6.5px] font-bold not-italic text-rose-500/80">ثانیه</i>
                            </span>
                        </div>
                    </div>

                    <p class="relative mt-2.5 rounded-xl bg-white/15 px-2.5 py-1.5 text-center text-[9.5px] font-bold text-white backdrop-blur"
                       x-show="over" x-cloak>
                        فروش ویژه پایان یافت — قیمت عادی اعمال شد
                    </p>
                </div>
            @else
                <div class="mb-3 flex items-center gap-2 rounded-2xl bg-gradient-to-l from-rose-600 to-orange-500 px-3.5 py-2.5 shadow-lg shadow-rose-500/25">
                    <span class="grid size-7 place-items-center rounded-lg bg-white/20 backdrop-blur">
                        <x-icon name="flame" class="size-3.5 text-white" />
                    </span>
                    <span class="text-[11px] font-black text-white">فروش ویژه — پیشنهاد محدود!</span>
                    <span class="mr-auto rounded-full bg-white px-2 py-0.5 text-[9px] font-black text-rose-600">ویژه</span>
                </div>
            @endif
        @endif

        {{-- ── گالری — اسلایدر لمسی (scroll-snap) + مودال بزرگ‌نمایی ── --}}
        <div x-data="productGallery({{ count($gallery) }})" class="relative">
            <div x-ref="track"
                 @scroll.passive="onTrackScroll"
                 class="scrollbar-hide flex snap-x snap-mandatory overflow-x-auto overscroll-x-contain rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                @if (count($gallery) > 0)
                    @foreach ($gallery as $img)
                        <div class="min-w-full snap-center" wire:key="slide-{{ $img['id'] }}">
                            <img src="{{ $img['url'] }}" alt="{{ $product->name }} — تصویر {{ \App\Support\Fmt::toFa($loop->iteration) }}"
                                 @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif
                                 draggable="false"
                                 class="h-64 w-full select-none object-contain">
                        </div>
                    @endforeach
                @else
                    <div class="grid h-64 min-w-full place-items-center">
                        <x-icon name="package" class="size-16 text-slate-300 dark:text-slate-600" />
                    </div>
                @endif
            </div>

            @if (count($gallery) > 1)
                {{-- dot indicators (tap to jump — instant, no server roundtrip) --}}
                <div class="absolute inset-x-0 bottom-2 flex items-center justify-center gap-1.5">
                    @foreach ($gallery as $img)
                        <button type="button" @click="goTo({{ $loop->index }})"
                                aria-label="رفتن به تصویر {{ \App\Support\Fmt::toFa($loop->iteration) }}"
                                :class="active === {{ $loop->index }} ? 'w-4 bg-white shadow' : 'w-1.5 bg-white/60 hover:bg-white/90'"
                                class="h-1.5 rounded-full transition-all"></button>
                    @endforeach
                </div>
            @endif

            {{-- zoom (بزرگ‌نمایی) — opens the fullscreen modal --}}
            @if (count($gallery) > 0)
                <button type="button" @click="openZoom()"
                        class="absolute left-2.5 top-2.5 grid size-9 place-items-center rounded-xl bg-slate-950/45 text-white shadow-lg backdrop-blur transition hover:bg-slate-950/70 active:scale-95"
                        aria-label="مشاهده تصویر در اندازه بزرگ" title="بزرگ‌نمایی تصویر">
                    <x-icon name="zoom-in" class="size-4.5" />
                </button>
            @endif

            {{-- ── مودال تصویر بزرگ — swipe + دکمه بستن در بالا سمت راست ── --}}
            <div x-show="zoom" x-cloak
                 x-transition.opacity.duration.200ms
                 @keydown.escape.window="closeZoom()"
                 class="fixed inset-0 z-[80] flex flex-col bg-slate-950/95 backdrop-blur-sm"
                 role="dialog" aria-modal="true" aria-label="تصویر بزرگ محصول">
                <div class="flex shrink-0 items-center justify-between p-3 pt-[max(0.75rem,env(safe-area-inset-top))]">
                    {{-- RTL: the FIRST child sits at the top-RIGHT → close button there --}}
                    <button type="button" @click="closeZoom()"
                            class="grid size-10 place-items-center rounded-full bg-white/10 text-white shadow-lg backdrop-blur transition hover:bg-white/20 active:scale-90"
                            aria-label="بستن تصویر بزرگ">
                        <x-icon name="x" class="size-5" />
                    </button>
                    <span class="rounded-full bg-white/10 px-3 py-1 text-[11px] font-bold text-white/90"
                          x-show="count > 1" x-text="fa(zoomIndex + 1) + ' از ' + fa(count)"></span>
                </div>

                <div x-ref="zoomTrack"
                     @scroll.passive="onZoomScroll"
                     class="scrollbar-hide flex h-full w-full snap-x snap-mandatory overflow-x-auto overscroll-contain overflow-y-hidden">
                    @foreach ($gallery as $img)
                        <div class="flex h-full min-w-full snap-center items-center justify-center p-2">
                            <img src="{{ $img['url'] }}" alt="{{ $product->name }} — تصویر {{ \App\Support\Fmt::toFa($loop->iteration) }}"
                                 loading="lazy" draggable="false"
                                 class="max-h-full max-w-full select-none object-contain">
                        </div>
                    @endforeach
                </div>

                @if (count($gallery) > 1)
                    <div class="absolute inset-x-0 bottom-[max(1.25rem,env(safe-area-inset-bottom))] flex items-center justify-center gap-1.5">
                        @foreach ($gallery as $img)
                            <button type="button" @click="goToZoom({{ $loop->index }})"
                                    :class="zoomIndex === {{ $loop->index }} ? 'w-5 bg-white' : 'w-1.5 bg-white/40 hover:bg-white/70'"
                                    class="h-1.5 rounded-full transition-all"></button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ── info ── --}}
    <div class="px-4 pt-4">
        <h1 class="text-base font-extrabold leading-7">{{ $product->name }}</h1>

        <div class="mt-2 flex flex-wrap items-center gap-2 text-[10px]">
            @if ($product->category)
                <span class="rounded-full bg-slate-100 px-2.5 py-1 font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-300">{{ $product->category->name }}</span>
            @endif
            <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-300">
                <x-icon name="eye" class="size-3" /> {{ \App\Support\Fmt::toFa($product->views) }} بازدید
            </span>
            <span class="rounded-full px-2.5 py-1 font-bold {{ $isDownloadable || $displayStock > 0 ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400' : 'bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:text-rose-400' }}">
                @if ($isDownloadable)
                    دانلودی — دسترسی فوری
                @elseif ($displayStock < 1)
                    ناموجود
                @elseif ($product->shop?->show_stock)
                    {{-- exact quantity only with the seller's approval --}}
                    {{ $displayStock <= 3 ? 'تنها '.\App\Support\Fmt::toFa($displayStock).' عدد باقی مانده' : \App\Support\Fmt::toFa($displayStock).' عدد موجود' }}
                @else
                    موجود
                @endif
            </span>
        </div>

        {{-- ── انتخاب تنوع — گزینه‌های گرد برای هر ویژگی (رنگ / سایز / گارانتی …)
                ارزان‌ترین ترکیب موجود پیش‌فرض است و قیمت لحظه‌ای تغییر می‌کند ── --}}
        @if ($variantMatrix->isNotEmpty())
            <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="flex items-center gap-1.5 text-xs font-extrabold">
                        <span class="grid size-6 place-items-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-950/50 dark:text-primary-400">
                            <x-icon name="layers" class="size-3" />
                        </span>
                        انتخاب تنوع
                    </h3>
                    @if ($selectedVariant)
                        <span class="max-w-40 truncate rounded-full bg-primary-50 px-2 py-0.5 text-[9px] font-bold text-primary-600 dark:bg-primary-950/40 dark:text-primary-400">{{ $selectedVariant->label() }}</span>
                    @else
                        <span class="rounded-full bg-rose-50 px-2 py-0.5 text-[9px] font-bold text-rose-500 dark:bg-rose-950/40 dark:text-rose-400">این ترکیب موجود نیست</span>
                    @endif
                </div>

                @foreach ($variantMatrix as $attr)
                    <div class="mt-3.5">
                        <div class="mb-2 flex items-center gap-1 text-[10.5px] font-extrabold text-slate-500 dark:text-slate-400">
                            @if ($attr['type'] === 'color')
                                <x-icon name="palette" class="size-3" />
                            @endif
                            {{ $attr['name'] }}
                        </div>

                        <div class="flex flex-wrap gap-2" role="group" aria-label="{{ $attr['name'] }}">
                            @foreach ($attr['options'] as $optIndex => $opt)
                                @php $picked = ($picks[$attr['key']] ?? null) === $opt['key']; @endphp
                                <button type="button"
                                        wire:click="selectOption({{ $attr['id'] }}, {{ $optIndex }})"
                                        @disabled(! $opt['available'])
                                        title="{{ $opt['label'] }}{{ $opt['available'] && ! $opt['inStock'] ? ' — ناموجود' : '' }}"
                                        aria-pressed="{{ $picked ? 'true' : 'false' }}"
                                        aria-label="انتخاب {{ $attr['name'] }} {{ $opt['label'] }}"
                                        class="inline-flex items-center gap-1.5 rounded-full border py-1 transition active:scale-95
                                               {{ $picked
                                                   ? 'border-primary-600 bg-primary-600/10 ring-2 ring-primary-500/40 dark:border-primary-500 dark:bg-primary-500/15'
                                                   : 'border-slate-200 bg-white hover:border-primary-300 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-primary-700' }}
                                               {{ ! $opt['available'] ? 'pointer-events-none opacity-35 grayscale' : (! $opt['inStock'] ? 'opacity-60' : '') }}">
                                    @if ($attr['type'] === 'color')
                                        <span class="relative grid size-7 shrink-0 place-items-center rounded-full border border-slate-900/10 shadow-inner"
                                              style="background: {{ $opt['hex'] ?: '#e2e8f0' }}">
                                            @if ($picked)
                                                <x-icon name="check" class="size-3.5 text-white drop-shadow-[0_1px_1px_rgba(0,0,0,0.65)]" />
                                            @endif
                                        </span>
                                        <span class="pl-2 text-[10px] font-extrabold {{ $picked ? 'text-primary-700 dark:text-primary-300' : 'text-slate-600 dark:text-slate-300' }}">{{ $opt['label'] }}</span>
                                    @else
                                        <span class="px-3.5 py-1.5 text-[10.5px] font-extrabold {{ $picked ? 'text-primary-700 dark:text-primary-300' : 'text-slate-600 dark:text-slate-300' }}">
                                            {{ $opt['label'] }}
                                            @if ($opt['available'] && ! $opt['inStock'])
                                                <span class="text-[8.5px] font-bold text-rose-400">(ناموجود)</span>
                                            @endif
                                        </span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                {{-- ویژگی‌های متنی (مثل حکاکی) — فقط نمایش، انتخاب نیستند --}}
                @if ($textNotes)
                    <div class="mt-3.5 flex flex-wrap gap-1.5 border-t border-dashed border-slate-200 pt-3 dark:border-slate-700">
                        @foreach ($textNotes as $note)
                            <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-[9.5px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-300">
                                <x-icon name="edit" class="size-2.5" />
                                {{ $note['name'] }}: {{ $note['text'] }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>
        @elseif ($variants->isNotEmpty())
            {{-- حالت قدیمی: تنوع‌ها بدون ویژگی انتخابی → کارت‌های ترکیبی کامل --}}
            <div class="mt-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-extrabold">انتخاب تنوع</h3>
                    @if ($selectedVariant)
                        <span class="max-w-44 truncate rounded-full bg-primary-50 px-2 py-0.5 text-[9px] font-bold text-primary-600 dark:bg-primary-950/40 dark:text-primary-400">{{ $selectedVariant->label() }}</span>
                    @endif
                </div>

                <div class="mt-2 grid grid-cols-2 gap-2">
                    @foreach ($variants as $variant)
                        <button type="button" wire:click="selectLegacyVariant({{ $variant->id }})" @disabled($variant->stock < 1)
                                class="rounded-2xl border p-2.5 text-right transition {{ $selectedVariant && $selectedVariant->id === $variant->id
                                    ? 'border-primary-500 bg-primary-50 ring-1 ring-primary-500 dark:border-primary-500 dark:bg-primary-950/40'
                                    : 'border-slate-200 bg-white hover:border-primary-300 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-primary-700' }}
                                {{ $variant->stock < 1 ? 'cursor-not-allowed opacity-50' : '' }}"
                                aria-pressed="{{ $selectedVariant && $selectedVariant->id === $variant->id ? 'true' : 'false' }}" aria-label="انتخاب {{ $variant->label() }}">
                            <div class="line-clamp-1 text-[11px] font-bold">{{ $variant->label() }}</div>
                            <div class="mt-1.5 flex items-center justify-between gap-1">
                                <span class="text-[10px] font-extrabold text-primary-600 dark:text-primary-400">{{ \App\Support\Fmt::money($variant->finalPrice()) }}</span>
                                @if ($variant->isDiscountActive())
                                    <span class="rounded-full bg-rose-500 px-1.5 py-0.5 text-[8px] font-black text-white">٪{{ \App\Support\Fmt::toFa($variant->discount_percent) }}</span>
                                @endif
                                <span class="text-[8.5px] font-bold {{ $variant->stock > 0 ? 'text-slate-400' : 'text-rose-500' }}">{{ $variant->stock > 0 ? \App\Support\Fmt::toFa($variant->stock).' عدد' : 'ناموجود' }}</span>
                            </div>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- ── قیمت (واکنش‌گرا به پیشنهادِ انتخاب‌شده — v0.80.0) ── ──
            کادر قیمت روی «پیشنهادِ فعال» سوار است: تنوعِ فروشنده‌ای که
            قاعدهٔ تنظیمات (یا کلیک مشتری روی ردیف فروشنده) آن را انتخاب
            کرده — ممکن است فروشندهٔ دیگری از همین کالا باشد. ── --}}
        @php
            $unit = $displayPrice;
            $unitOriginal = null;

            if ($selectedVariant && $selectedVariant->isDiscountActive()) {
                $unitOriginal = (int) $selectedVariant->price;
            } elseif ($effectiveProduct->compare_at_price > 0 && $effectiveProduct->compare_at_price > $unit) {
                $unitOriginal = (int) $effectiveProduct->compare_at_price;
            }

            $unitOff = $unitOriginal ? (int) round(100 - ($unit / $unitOriginal * 100)) : 0;
            $offerShop = $effectiveProduct->shop;
            $showSellerChip = $offers->count() > 1 && $offerShop !== null;
        @endphp
        <div class="mt-4 flex items-end justify-between rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div>
                @if ($unitOriginal)
                    <div class="flex items-center gap-2">
                        <span class="rounded-full bg-rose-500 px-2 py-0.5 text-[9px] font-bold text-white">٪{{ \App\Support\Fmt::toFa($unitOff) }} تخفیف</span>
                        <span class="text-[11px] text-slate-400 line-through">{{ \App\Support\Fmt::fa($unitOriginal) }}</span>
                    </div>
                @endif
                <div class="mt-1 text-lg font-extrabold text-primary-600 dark:text-primary-400">
                    {{ \App\Support\Fmt::fa($unit) }}
                    <span class="text-[10px] font-semibold text-slate-400">تومان</span>
                </div>
            </div>
            @if ($showSellerChip)
                <span class="flex flex-col items-end gap-1">
                    <span class="rounded-xl bg-slate-100 px-2 py-1 text-[9px] font-bold text-slate-400 dark:bg-slate-800">قیمت واحد</span>
                    <span class="flex items-center gap-1 rounded-xl bg-primary-50 px-2 py-1 text-[9px] font-extrabold text-primary-600 dark:bg-primary-950/40 dark:text-primary-300">
                        <x-icon name="store" class="size-3" />
                        فروشنده: {{ $offerShop?->name }}
                    </span>
                </span>
            @else
                <span class="rounded-xl bg-slate-100 px-2 py-1 text-[9px] font-bold text-slate-400 dark:bg-slate-800">قیمت واحد</span>
            @endif
        </div>

        {{-- ── فروشندگانِ این تنوع (کاتالوگ مشترک — v0.80.0) ──
            زیر کادر قیمت و بالای توضیحات: همهٔ فروشندگانی که همین ترکیبِ
            انتخاب‌شده را دارند، مرتب بر قاعدهٔ تنظیمات (پیش‌فرض کمترین
            قیمت). کلیک روی هر ردیف = پیشنهاد همان فروشنده به‌صورت
            لحظه‌ای روی کادر قیمت می‌نشیند و افزودن به سبد هم از سبدِ
            همان فروشنده ثبت می‌شود. اگر فروشندهٔ این تنوع فقط یکی
            باشد، کل بخش نمایش داده نمی‌شود. ──
            v0.82.0 — دکمهٔ «N فروشنده دیگر» مودالِ «فروشندگان این کالا»
            (الگوی دیجی‌کالا) را باز می‌کند: کارتِ هر فروشنده با نام و
            امتیاز پلتفرم، ویژگی‌هایی که خودش وارد کرده، قیمت و دکمهٔ
            افزودن به سبد خریدِ همان فروشنده. ── --}}
        @if ($offers->count() > 1)
            <div class="mt-3" x-data="{ sellersOpen: false }">
                <div wire:key="offers-{{ $effectiveProduct->id }}" class="rounded-2xl border border-slate-200/80 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <x-icon name="store" class="size-4 text-primary-500" />
                            <h3 class="text-xs font-extrabold">فروشندگان این {{ $variantMatrix->isNotEmpty() ? 'تنوع' : 'کالا' }}</h3>
                            <span class="text-[10px] font-bold text-slate-400">{{ \App\Support\Fmt::toFa($offers->count()) }} فروشنده</span>
                        </div>
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[8.5px] font-bold text-slate-400 dark:bg-slate-800">پیش‌فرض: {{ $ruleLabel }}</span>
                    </div>
                    <div class="space-y-1.5">
                        @foreach ($offers as $offerIndex => $offer)
                            @php
                                $offerVariant = $offer['variant'];
                                $offerProduct = $offer['product'];
                                $offerPrice = $offerVariant ? $offerVariant->finalPrice() : (int) $offerProduct->price;
                                $offerStock = $offerVariant ? $offerVariant->stock : (int) $offerProduct->stock;
                                $isSelected = $selectedOffer['variant']?->id === $offerVariant?->id;
                                $offerShopName = $offerProduct->shop?->name ?: 'فروشگاه';
                            @endphp
                            <button type="button"
                                    wire:click="selectOffer({{ $offerVariant?->id ?? 0 }})"
                                    wire:key="offer-{{ $offerProduct->id }}-{{ $offerVariant?->id ?? 0 }}"
                                    @class([
                                        'flex w-full items-center justify-between gap-2 rounded-xl border px-3 py-2.5 text-right transition active:scale-[0.99]',
                                        'border-primary-500 bg-primary-50/70 ring-1 ring-primary-400 dark:border-primary-500 dark:bg-primary-950/30' => $isSelected,
                                        'border-slate-200/80 bg-slate-50/60 hover:border-primary-300 hover:bg-primary-50/40 dark:border-slate-700 dark:bg-slate-800/40 dark:hover:border-primary-700 dark:hover:bg-primary-950/20' => ! $isSelected,
                                        'cursor-not-allowed opacity-60' => $offerStock < 1 && ! $isDownloadable,
                                    ])
                                    aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                    aria-label="انتخاب فروشنده {{ $offerShopName }}">
                                <span class="flex min-w-0 items-center gap-2">
                                    <span class="grid size-7 shrink-0 place-items-center rounded-lg bg-primary-600 text-[9px] font-black text-white">
                                        {{ mb_substr($offerShopName, 0, 1) }}
                                    </span>
                                    <span class="min-w-0">
                                        <span class="flex items-center gap-1">
                                            <span class="truncate text-[10.5px] font-extrabold leading-4">{{ $offerShopName }}</span>
                                            @if ($offerProduct->shop?->is_featured)
                                                <span class="rounded-full bg-amber-100 px-1.5 py-0.5 text-[8px] font-black text-amber-600 dark:bg-amber-950/60 dark:text-amber-300">منتخب</span>
                                            @endif
                                            @if ($isSelected)
                                                <span class="rounded-full bg-primary-600 px-1.5 py-0.5 text-[8px] font-black text-white">پیشنهاد فعال</span>
                                            @endif
                                        </span>
                                        <span class="mt-0.5 block text-[9px] font-bold {{ $offerStock > 0 || $isDownloadable ? 'text-slate-400' : 'text-rose-500' }}">
                                            {{ $isDownloadable || $offerStock > 0 ? 'موجود در انبار فروشنده' : 'ناموجود' }}
                                        </span>
                                    </span>
                                </span>
                                <span class="flex shrink-0 items-center gap-1.5">
                                    <span class="text-[10.5px] font-extrabold {{ $isSelected ? 'text-primary-700 dark:text-primary-300' : 'text-slate-600 dark:text-slate-300' }}">{{ \App\Support\Fmt::money($offerPrice) }}</span>
                                    <span class="text-[8px] font-bold text-slate-400">تومان</span>
                                    @if (! $isSelected)
                                        <x-icon name="chevron-left" class="size-3.5 text-slate-400" />
                                    @endif
                                </span>
                            </button>
                        @endforeach
                    </div>

                    {{-- v0.82.0 — دکمهٔ «N فروشنده دیگر» → مودالِ فروشندگان این کالا --}}
                    <button type="button" x-on:click="sellersOpen = true"
                            class="mt-2.5 flex w-full items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white py-2.5 text-[11px] font-extrabold text-primary-600 transition hover:border-primary-300 hover:bg-primary-50/50 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-primary-700 dark:hover:bg-primary-950/20"
                            aria-haspopup="dialog" :aria-expanded="sellersOpen">
                        <x-icon name="store" class="size-3.5" />
                        {{ \App\Support\Fmt::toFa($offers->count() - 1) }} فروشنده دیگر
                        <x-icon name="chevron-left" class="size-3.5 text-slate-400" />
                    </button>
                </div>

                {{-- ── مودال «فروشندگان این کالا» (v0.82.0 — الگوی دیجی‌کالا) ──
                    کارتِ هر فروشنده: لوگو/نام + بج منتخب، امتیازِ پلتفرم
                    (ستاره‌ها)، ویژگی‌هایی که خودِ فروشنده برای تنوعش وارد
                    کرده، وضعیت موجودی، قیمت و دکمهٔ افزودن به سبدِ همان
                    فروشنده. انتخابِ هر کارت سبد را همان‌جا ثبت می‌کند و
                    مودال باز می‌ماند تا مشتری بتواند بین فروشندگان مقایسه کند. ── --}}
                <x-modal-panel open="sellersOpen" max-width="md" z-class="z-[75]" labelledby="sellers-modal-title" in-frame
                               close-js="sellersOpen = false">
                    <x-slot:header>
                        <div class="flex items-center justify-between px-5 py-4">
                            <h3 id="sellers-modal-title" class="flex items-center gap-2 text-sm font-extrabold">
                                <span class="grid size-8 place-items-center rounded-xl bg-primary-600/10 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                                    <x-icon name="store" class="size-4" />
                                </span>
                                فروشندگان این کالا
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-black text-slate-500 dark:bg-slate-800 dark:text-slate-300">{{ \App\Support\Fmt::toFa($offers->count()) }} فروشنده</span>
                            </h3>
                            <button type="button" x-on:click="sellersOpen = false"
                                    class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بستن">
                                <x-icon name="x" class="size-4" />
                            </button>
                        </div>
                    </x-slot:header>

                    <div class="space-y-2.5 px-5 py-5">
                        @foreach ($offers as $offerIndex => $offer)
                            @php
                                $mVariant   = $offer['variant'];
                                $mProduct   = $offer['product'];
                                $mShop      = $mProduct->shop;
                                $mShopName  = $mShop?->name ?: 'فروشگاه';
                                $mPrice     = $mVariant ? $mVariant->finalPrice() : (int) $mProduct->price;
                                $mOriginal  = ($mVariant && $mVariant->isDiscountActive()) ? (int) $mVariant->price : null;
                                $mOff       = $mOriginal && $mOriginal > 0 ? (int) round(100 - ($mPrice / $mOriginal * 100)) : 0;
                                $mStock     = $mVariant ? (int) $mVariant->stock : (int) $mProduct->stock;
                                $mActive    = $selectedOffer['variant']?->id === $mVariant?->id;
                                $mScore     = (int) ($mShop?->admin_score ?? 0);
                                // ویژگی‌هایی که خودِ فروشنده برای این تنوع وارد کرده
                                $mPicks     = collect();
                                foreach ($mVariant?->values ?? [] as $mValue) {
                                    $mAttr = $mValue->attribute;

                                    if (! $mAttr) {
                                        continue;
                                    }

                                    $mLabel = $mAttr->type === 'text'
                                        ? trim((string) $mValue->value_text)
                                        : trim((string) ($mValue->value?->value ?? ''));

                                    if ($mLabel === '') {
                                        continue;
                                    }

                                    $mPicks[] = ['name' => $mAttr->name, 'label' => $mLabel, 'hex' => $mValue->value?->color_hex];
                                }
                            @endphp
                            <div wire:key="seller-card-{{ $mProduct->id }}-{{ $mVariant?->id ?? 0 }}"
                                 @class([
                                     'rounded-2xl border p-3 transition',
                                     'border-primary-400 bg-primary-50/40 ring-1 ring-primary-300 dark:border-primary-600 dark:bg-primary-950/25' => $mActive,
                                     'border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900' => ! $mActive,
                                 ])>
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-2.5">
                                        <span class="grid size-10 shrink-0 place-items-center overflow-hidden rounded-xl border border-slate-100 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                                            @if ($mShop?->logo_path)
                                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($mShop->logo_path) }}" alt="{{ $mShopName }}" class="size-full object-cover">
                                            @else
                                                <span class="text-[11px] font-black text-slate-500 dark:text-slate-300">{{ mb_substr($mShopName, 0, 1) }}</span>
                                            @endif
                                        </span>
                                        <span class="min-w-0">
                                            <span class="flex flex-wrap items-center gap-1">
                                                <span class="truncate text-[12px] font-extrabold leading-5">{{ $mShopName }}</span>
                                                @if ($mShop?->is_featured)
                                                    <span class="rounded-full bg-amber-100 px-1.5 py-0.5 text-[8px] font-black text-amber-600 dark:bg-amber-950/60 dark:text-amber-300">منتخب</span>
                                                @endif
                                                @if ($mActive)
                                                    <span class="rounded-full bg-primary-600 px-1.5 py-0.5 text-[8px] font-black text-white">پیشنهاد فعال</span>
                                                @endif
                                            </span>
                                            @if ($mScore > 0)
                                                <span class="mt-1 flex items-center gap-1" title="امتیاز پلتفرم: {{ \App\Support\Fmt::toFa($mScore) }} از ۵">
                                                    @for ($s = 1; $s <= 5; $s++)
                                                        <x-icon name="star" @class(['size-3', $s <= $mScore ? 'text-amber-400' : 'text-slate-200 dark:text-slate-700']) />
                                                    @endfor
                                                    <span class="text-[9px] font-bold text-slate-400">{{ \App\Support\Fmt::toFa($mScore) }} از ۵</span>
                                                </span>
                                            @elseif ($mShop?->seller?->status === 'approved')
                                                <span class="mt-1 flex items-center gap-1 text-[9px] font-bold text-emerald-600 dark:text-emerald-400">
                                                    <x-icon name="circle-check" class="size-3" />
                                                    فروشندهٔ تأییدشده
                                                </span>
                                            @endif
                                        </span>
                                    </div>
                                    <div class="shrink-0 text-left">
                                        @if ($mOriginal)
                                            <div class="text-[9px] font-bold text-slate-400 line-through">{{ \App\Support\Fmt::fa($mOriginal) }}</div>
                                        @endif
                                        <div class="text-[13px] font-black leading-5 text-primary-600 dark:text-primary-400">
                                            {{ \App\Support\Fmt::fa($mPrice) }}
                                            <span class="text-[9px] font-bold text-slate-400">تومان</span>
                                        </div>
                                        @if ($mOff > 0)
                                            <div class="mt-0.5 text-left">
                                                <span class="rounded-full bg-rose-500 px-1.5 py-0.5 text-[8px] font-black text-white">٪{{ \App\Support\Fmt::toFa($mOff) }}</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- ویژگی‌هایی که خودِ فروشنده وارد کرده --}}
                                @if ($mPicks->isNotEmpty())
                                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                                        @foreach ($mPicks->take(6) as $mPick)
                                            <span class="flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[9px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                                @if ($mPick['hex'])
                                                    <span class="size-2.5 rounded-full border border-slate-300" style="background: {{ $mPick['hex'] }}"></span>
                                                @endif
                                                {{ $mPick['name'] }}: {{ $mPick['label'] }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="mt-2.5 flex items-center justify-between gap-2">
                                    <span class="text-[9px] font-bold {{ ($mStock > 0 || $isDownloadable) ? 'text-slate-400' : 'text-rose-500' }}">
                                        {{ $isDownloadable || $mStock > 0 ? 'موجود در انبار فروشنده' : 'ناموجود' }}
                                    </span>
                                    @if (! $isDownloadable && $mStock < 1)
                                        <span class="inline-flex cursor-not-allowed items-center justify-center gap-1.5 rounded-xl bg-slate-200 px-4 py-2 text-[10px] font-extrabold text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                            <x-icon name="cart" class="size-3.5" />
                                            افزودن به سبد خرید
                                        </span>
                                    @else
                                        <button type="button" wire:click="addToCart({{ $mVariant?->id ?? 0 }})" wire:loading.attr="disabled"
                                                wire:target="addToCart({{ $mVariant?->id ?? 0 }})"
                                                class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-rose-500 px-4 py-2 text-[10px] font-extrabold text-white shadow-md shadow-rose-500/25 transition hover:bg-rose-600 active:scale-[0.97] disabled:opacity-50">
                                            <x-icon name="cart" class="size-3.5" />
                                            افزودن به سبد خرید
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-modal-panel>
            </div>
        @endif

        {{-- ── امکان خرید اقساطی (v0.30.0 — بج کوچک مدرن مثل نمونهٔ اسنپ‌پی) ── --}}
        @if (count($this->bnplShowcase) > 0)
            <div class="mt-3 space-y-2">
                @foreach ($this->bnplShowcase as $bnpl)
                    <div class="flex items-center gap-3 rounded-2xl border border-violet-100 bg-violet-50/60 p-3 dark:border-violet-900/60 dark:bg-violet-950/25"
                         wire:key="bnpl-badge-{{ $bnpl['gateway'] }}">
                        <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-white p-1 shadow-sm dark:bg-slate-800">
                            @include('partials.gateway-logo', ['gateway' => $bnpl['gateway']])
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5 text-xs font-extrabold text-slate-700 dark:text-slate-200">
                                امکان خرید اقساطی با {{ $bnpl['label'] }}
                            </div>
                            <div class="mt-1 flex flex-wrap items-center gap-x-1.5 text-[10.5px] font-bold text-violet-600 dark:text-violet-300">
                                <span>پرداخت در {{ \App\Support\Fmt::fa($bnpl['installments']) }} قسط {{ str_contains($bnpl['feeLabel'], 'بدون') ? 'بدون کارمزد' : '' }}</span>
                                <span aria-hidden="true">·</span>
                                <span>هر قسط از {{ \App\Support\Fmt::fa($bnpl['per']) }} تومان</span>
                            </div>
                            @if (! str_contains($bnpl['feeLabel'], 'بدون'))
                                <div class="mt-0.5 text-[9px] font-semibold text-amber-600 dark:text-amber-400">با {{ $bnpl['feeLabel'] }} — فقط هنگام پرداخت اقساطی</div>
                            @endif
                        </div>
                        <x-icon name="calendar-clock" class="size-4 shrink-0 text-violet-400" />
                    </div>
                @endforeach
            </div>
        @endif

        {{-- ── تب توضیحات / مشخصات ── --}}
        @php
            $specGroups = collect($product->specifications ?? [])->filter(
                fn ($group) => trim((string) ($group['name'] ?? '')) !== ''
                    || collect($group['items'] ?? [])->contains(fn ($item) => trim((string) ($item['title'] ?? '')) !== ''),
            )->values();
        @endphp
        <div class="mt-4" x-data="{ tab: 'desc' }">
            <div class="flex gap-1 rounded-2xl bg-slate-100 p-1 dark:bg-slate-800" role="tablist" aria-label="اطلاعات محصول">
                <button type="button" @click="tab = 'desc'" :aria-selected="tab === 'desc'" role="tab"
                        class="flex-1 rounded-xl py-2 text-[11px] font-extrabold transition"
                        :class="tab === 'desc'
                            ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white'
                            : 'text-slate-500 hover:text-slate-700 dark:text-slate-400'">
                    توضیحات
                </button>
                <button type="button" @click="tab = 'specs'" :aria-selected="tab === 'specs'" role="tab"
                        class="flex-1 rounded-xl py-2 text-[11px] font-extrabold transition"
                        :class="tab === 'specs'
                            ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white'
                            : 'text-slate-500 hover:text-slate-700 dark:text-slate-400'">
                    مشخصات
                </button>
            </div>

            <div class="mt-3" x-show="tab === 'desc'" role="tabpanel" aria-label="توضیحات محصول">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                    @if ($product->description)
                        <p class="whitespace-pre-line text-xs leading-6 text-slate-500 dark:text-slate-400">{{ $product->description }}</p>
                    @else
                        <div class="py-4 text-center">
                            <x-icon name="file-text" class="mx-auto size-7 text-slate-300 dark:text-slate-600" />
                            <p class="mt-2 text-[11px] font-bold text-slate-400">توضیحی برای این محصول ثبت نشده است.</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="mt-3" x-show="tab === 'specs'" x-cloak role="tabpanel" aria-label="مشخصات محصول">
                @if ($specGroups->isNotEmpty())
                    <div class="space-y-3">
                        @foreach ($specGroups as $group)
                            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                                @if (trim((string) ($group['name'] ?? '')) !== '')
                                    <div class="border-b border-dashed border-slate-200 bg-slate-50/80 px-3.5 py-2 text-[11px] font-extrabold text-slate-700 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
                                        {{ $group['name'] }}
                                    </div>
                                @endif
                                <dl class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @foreach (($group['items'] ?? []) as $item)
                                        @continue(trim((string) ($item['title'] ?? '')) === '')
                                        <div class="flex items-start justify-between gap-3 px-3.5 py-2">
                                            <dt class="shrink-0 text-[10.5px] font-bold text-slate-400">{{ $item['title'] }}</dt>
                                            <dd class="text-left text-[10.5px] font-semibold leading-5 text-slate-600 dark:text-slate-300">{{ $item['value'] }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                        <div class="py-4 text-center">
                            <x-icon name="list" class="mx-auto size-7 text-slate-300 dark:text-slate-600" />
                            <p class="mt-2 text-[11px] font-bold text-slate-400">مشخصاتی برای این محصول ثبت نشده است.</p>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- ── محصولات مرتبط (related products slider) ── --}}
        @if ($related->isNotEmpty())
            <div class="mt-5">
                <div class="mb-2 flex items-center justify-between">
                    <h3 class="text-xs font-extrabold">محصولات مرتبط</h3>
                    <span class="text-[10px] font-bold text-slate-400">{{ \App\Support\Fmt::toFa($related->count()) }} محصول</span>
                </div>
                <div class="scroll-slim -mx-4 flex snap-x gap-3 overflow-x-auto px-4 pb-2">
                    @foreach ($related as $rel)
                        <a href="{{ $rel->publicUrl() }}" wire:navigate wire:key="related-{{ $rel->id }}"
                           class="group w-32 shrink-0 snap-start overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
                            <div class="relative grid h-28 place-items-center overflow-hidden bg-slate-100 dark:bg-slate-800">
                                @if ($rel->mainImage)
                                    <img src="{{ $rel->mainImage->url() }}" alt="{{ $rel->name }}" loading="lazy"
                                         class="size-full object-cover transition duration-300 group-hover:scale-105">
                                @else
                                    <x-icon name="package" class="size-8 text-slate-300 dark:text-slate-600" />
                                @endif
                                @if ($rel->isSpecialActive())
                                    <span class="absolute right-1.5 top-1.5 flex items-center gap-0.5 rounded-full bg-gradient-to-l from-rose-600 to-orange-500 px-1.5 py-0.5 text-[8px] font-black text-white shadow">
                                        <x-icon name="flame" class="size-2" /> ویژه
                                    </span>
                                @endif
                                @if ($rel->type === \App\Models\Product::TYPE_PHYSICAL && $rel->stock < 1)
                                    <span class="absolute inset-0 grid place-items-center bg-slate-950/55 text-[10px] font-extrabold text-white backdrop-blur-[2px]">ناموجود</span>
                                @endif
                            </div>
                            <div class="p-2">
                                <div class="line-clamp-1 min-h-4 text-[10.5px] font-bold leading-4 transition group-hover:text-primary-600 dark:group-hover:text-primary-400">{{ $rel->name }}</div>
                                <div class="mt-1 text-[11px] font-extrabold text-primary-600 dark:text-primary-400">
                                    {{ \App\Support\Fmt::moneyShort($rel->price) }}
                                    <span class="text-[8px] font-bold text-slate-400">تومان</span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="h-5"></div>
    </div><!-- /px-4 info wrapper -->

    </div><!-- /scrollable content -->

    {{-- ───────── Pinned bottom buy bar (replaces the tab bar on this page)
          A plain flex sibling OUTSIDE the scroll container → pinned by the
          page shell itself, immune to mobile overscroll rubber-banding. ───────── --}}
    <div class="z-30 shrink-0 {{ $specialActive
        ? 'border-t border-rose-400/40 bg-gradient-to-l from-rose-600 via-rose-500 to-orange-500 shadow-[0_-8px_24px_-12px_rgba(225,29,72,0.55)]'
        : 'border-t border-slate-200/80 bg-white/95 shadow-[0_-8px_24px_-16px_rgba(15,23,42,0.25)] backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/95' }}">
        <div class="flex items-center gap-3 px-4 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))]">
            {{-- price / summary zone --}}
            <div class="min-w-0">
                @if ($specialActive)
                    <span class="inline-flex items-center gap-1 rounded-full bg-white px-2 py-0.5 text-[9px] font-black text-rose-600 shadow-sm">
                        <x-icon name="flame" class="size-2.5" />
                        ویژه
                    </span>
                @endif
                <div class="flex items-baseline gap-1.5">
                    <span class="text-base font-black {{ $specialActive ? 'text-white' : 'text-primary-600 dark:text-primary-400' }}">
                        {{ \App\Support\Fmt::fa($unit) }}
                    </span>
                    <span class="text-[9px] font-bold {{ $specialActive ? 'text-rose-50/85' : 'text-slate-400' }}">تومان</span>
                    @if ($unitOriginal)
                        <span class="text-[9px] font-semibold {{ $specialActive ? 'text-rose-100/80' : 'text-slate-400' }} line-through">{{ \App\Support\Fmt::fa($unitOriginal) }}</span>
                    @endif
                </div>
                @if ($cartQty > 0)
                    <div class="mt-0.5 text-[9px] font-bold {{ $specialActive ? 'text-rose-50/90' : 'text-slate-400' }}">
                        {{ \App\Support\Fmt::toFa($cartQty) }} عدد در سبد — مجموع {{ \App\Support\Fmt::money($unit * $cartQty) }}
                    </div>
                @endif
            </div>

            {{-- action zone: add button ⇄ quantity stepper (instant) --}}
            <div class="ms-auto shrink-0">
                @if (! $isDownloadable && $displayStock < 1)
                    <span class="inline-flex cursor-not-allowed items-center justify-center gap-2 rounded-2xl bg-slate-200 px-6 py-3 text-xs font-extrabold text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                        ناموجود
                    </span>
                @elseif ($cartQty === 0)
                    <button type="button" wire:click="addToCart" wire:loading.attr="disabled" wire:target="addToCart"
                            class="inline-flex items-center justify-center gap-2 rounded-2xl px-5 py-3 text-xs font-extrabold shadow-lg transition active:scale-[0.97]
                                   {{ $specialActive
                                       ? 'bg-white text-rose-600 shadow-rose-900/20 hover:bg-rose-50'
                                       : 'bg-primary-600 text-white shadow-primary-600/30 hover:bg-primary-700' }} disabled:opacity-50">
                        <x-icon name="cart" class="size-4" />
                        افزودن به سبد خرید
                    </button>
                @else
                    <div class="flex items-center gap-1 rounded-2xl border p-1 {{ $specialActive ? 'border-white/40 bg-white/15 backdrop-blur' : 'border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900' }}">
                        <button type="button" wire:click="cartIncrement" @disabled($cartQty >= $purchaseCap)
                                class="grid size-8 place-items-center rounded-xl transition {{ $specialActive ? 'text-white hover:bg-white/20 disabled:opacity-40' : 'text-slate-500 hover:bg-slate-100 disabled:opacity-30 dark:hover:bg-slate-800' }}"
                                aria-label="افزایش تعداد در سبد">
                            <x-icon name="plus" class="size-4" />
                        </button>
                        <span class="min-w-8 text-center text-sm font-black {{ $specialActive ? 'text-white' : '' }}">{{ \App\Support\Fmt::toFa($cartQty) }}</span>
                        <button type="button" wire:click="cartDecrement"
                                class="grid size-8 place-items-center rounded-xl transition {{ $specialActive ? 'text-white hover:bg-white/20' : 'text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                                aria-label="کاهش تعداد در سبد">
                            @if ($cartQty <= 1)
                                <x-icon name="trash" class="size-3.5" />
                            @else
                                <x-icon name="minus" class="size-4" />
                            @endif
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- toast --}}
    <div x-data="{ show: false, msg: '' }"
         @product-toast.window="msg = $event.detail.message; show = true; setTimeout(() => show = false, 2600)"
         x-show="show" x-transition.opacity
         class="fixed bottom-24 left-1/2 z-40 w-72 -translate-x-1/2 rounded-2xl bg-slate-900/95 px-4 py-3 text-center text-[11px] font-bold text-white shadow-2xl dark:bg-slate-800/95"
         x-cloak>
        <span x-text="msg"></span>
    </div>
</div>
