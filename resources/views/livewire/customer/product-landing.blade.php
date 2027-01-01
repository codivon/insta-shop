{{-- ═══════════════════════════════════════════════════════════
  Fast-order landing (/p/{id}) — v0.94.0 REDESIGN (owner:
  «دکمهٔ افزودن به سبد رفته زیر و ظاهر خوبی نداره — یا منو پایین
  رو حذف کن یا فکر بهتر… ظاهر این صفحه رو زیبا و مدرن کن»).

  This is a FOCUSED page now: the customer layout hides the tab
  bar + footer here (customer.blade.php → product.landing in
  $focusedShell) and <main> does not scroll — THIS component owns
  an inner scroller and pins its own add-to-cart bar on the very
  bottom edge (plain flex sibling = immune to rubber-band
  overscroll), exactly like the product page's buy bar. The
  «بازگشت به فروشنده» pill is hidden here too (seller-return-fab).

  One job, one tap: image + specs + variant picker + «افزودن به
  سبد» — for variant-less products the add is direct.
════════════════════════════════════════════════════════════ --}}
@php
    // Hero gallery: main image first, the rest of the album after (deduped).
    $heroImages = collect([$this->product->mainImage])->filter()
        ->merge($gallery)
        ->unique('id')
        ->values();

    $cartCount = \App\Models\Cart::forVisitor(auth('customer')->user())?->countDistinct() ?? 0;
@endphp
<div class="ip-fade-up flex h-full min-h-0 flex-col">

    {{-- Everything scrollable lives in THIS inner container; the CTA bar
         below is a plain flex sibling → pinned by the page shell itself. --}}
    <div class="scroll-slim min-h-0 flex-1 overflow-y-auto overscroll-contain">

        {{-- ── sticky mini header ── --}}
        <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/90">
            <div class="flex items-center gap-2 px-4 py-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-primary-500 via-primary-600 to-primary-800 text-white shadow-lg shadow-primary-600/30">
                    <x-icon name="zap" class="size-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <div class="text-sm font-extrabold leading-5">خرید سریع</div>
                    <div class="mt-0.5 flex min-w-0 items-center gap-1 text-[11px] text-slate-400">
                        <x-icon name="store" class="size-3 shrink-0" />
                        <span class="truncate">{{ $this->shopName }}</span>
                    </div>
                </div>
                <a href="{{ route('shop.home') }}" wire:navigate
                   class="grid size-9 shrink-0 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-primary-600 dark:hover:bg-slate-800"
                   aria-label="خانه" title="فروشگاه {{ $this->shopName }}">
                    <x-icon name="home" class="size-4.5" />
                </a>
                <a href="{{ route('shop.cart') }}" wire:navigate
                   class="relative grid size-9 shrink-0 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-primary-600 dark:hover:bg-slate-800"
                   aria-label="سبد خرید">
                    <x-icon name="cart" class="size-4.5" />
                    <span data-cart-badge
                          class="absolute right-0 top-0.5 grid min-w-4 place-items-center rounded-full bg-primary-600 px-1 text-[9px] font-bold text-white shadow {{ $cartCount === 0 ? 'hidden' : '' }}"
                          data-count="{{ $cartCount }}">{{ \App\Support\Fmt::toFa($cartCount) }}</span>
                </a>
            </div>
        </div>

        <div class="px-4 pt-4">

            {{-- ── hero gallery (Alpine: tap a thumb to swap the hero) ── --}}
            <div class="rounded-3xl border border-slate-200 bg-white p-3 shadow-sm dark:border-slate-800 dark:bg-slate-900"
                 x-data="{ hero: 0 }">
                <div class="relative overflow-hidden rounded-2xl bg-slate-100 dark:bg-slate-800">
                    <div class="aspect-[4/3] w-full">
                        @foreach ($heroImages as $i => $image)
                            <img src="{{ $image->url() }}" alt="{{ $this->product->name }}" loading="{{ $i === 0 ? 'eager' : 'lazy' }}"
                                 x-show="hero === {{ $i }}" x-cloak
                                 class="size-full object-cover {{ $i === 0 ? '' : 'hidden' }}">
                        @endforeach
                        @if ($heroImages->isEmpty())
                            <span class="grid size-full place-items-center">
                                <x-icon name="package" class="size-12 text-slate-300" />
                            </span>
                        @endif
                    </div>
                    @if ($this->displayStock > 0)
                        <span class="absolute right-3 top-3 inline-flex items-center gap-1 rounded-full bg-emerald-500/95 px-2.5 py-1 text-[10px] font-black text-white shadow-lg">
                            <x-icon name="check" class="size-3" />
                            موجود
                        </span>
                    @else
                        <span class="absolute inset-0 grid place-items-center bg-slate-950/55 text-xs font-extrabold text-white backdrop-blur-[2px]">
                            ناموجود
                        </span>
                    @endif
                    @if ($this->displayDiscountPercent > 0)
                        <span class="absolute left-3 top-3 inline-flex items-center rounded-full bg-gradient-to-l from-rose-600 to-orange-500 px-2.5 py-1 text-[10px] font-black text-white shadow-lg">
                            {{ \App\Support\Fmt::toFa($this->displayDiscountPercent) }}٪ تخفیف
                        </span>
                    @endif
                </div>

                @if ($heroImages->count() > 1)
                    <div class="scroll-slim mt-3 flex gap-2 overflow-x-auto pb-0.5">
                        @foreach ($heroImages as $i => $image)
                            <button type="button" x-on:click="hero = {{ $i }}"
                                    :class="hero === {{ $i }} ? 'ring-2 ring-primary-500 ring-offset-2 ring-offset-white dark:ring-offset-slate-900' : 'opacity-60 hover:opacity-100'"
                                    class="h-14 w-14 shrink-0 overflow-hidden rounded-xl border border-slate-200 transition dark:border-slate-700"
                                    aria-label="تصویر {{ \App\Support\Fmt::toFa($i + 1) }} از {{ $this->product->name }}">
                                <img src="{{ $image->url() }}" alt="" loading="lazy" class="size-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- ── product identity + price ── --}}
            <div class="mt-3 rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h1 class="text-[15px] font-black leading-7">{{ $this->product->name }}</h1>
                @if ($this->product->category)
                    <span class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-[10.5px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-300">
                        <x-icon name="package" class="size-3" />
                        {{ $this->product->category->name }}
                    </span>
                @endif

                <div class="mt-3 flex flex-wrap items-end justify-between gap-2 border-t border-dashed border-slate-200 pt-3 dark:border-slate-700">
                    <div>
                        @if ($this->displayDiscountPercent > 0)
                            <div class="flex items-center gap-2">
                                <span class="text-[11px] font-bold text-slate-400 line-through">{{ \App\Support\Fmt::money($this->displayOriginalPrice) }}</span>
                                <span class="rounded-lg bg-rose-100 px-1.5 py-0.5 text-[10px] font-black text-rose-600 dark:bg-rose-950/50 dark:text-rose-300">{{ \App\Support\Fmt::toFa($this->displayDiscountPercent) }}٪</span>
                            </div>
                        @endif
                        <div class="mt-0.5 flex items-baseline gap-1.5">
                            <span class="text-xl font-black text-primary-700 dark:text-primary-300">{{ \App\Support\Fmt::money($this->displayPrice) }}</span>
                            <span class="text-[10px] font-bold text-slate-400">تومان</span>
                        </div>
                    </div>
                    <span class="rounded-xl bg-primary-50 px-3 py-1.5 text-[10px] font-bold text-primary-600 dark:bg-primary-950/50 dark:text-primary-300">
                        {{ $this->hasVariants ? 'قیمت تنوع انتخابی' : 'قیمت نهایی' }}
                    </span>
                </div>
            </div>

            {{-- ── variants — ONLY the sharing seller's (v0.89.0) ── --}}
            @if ($this->hasVariants)
                <div class="mt-3 rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="flex items-center gap-2 text-xs font-extrabold">
                        <span class="grid size-7 place-items-center rounded-lg bg-primary-100 text-primary-600 dark:bg-primary-950/60 dark:text-primary-400">
                            <x-icon name="sliders" class="size-3.5" />
                        </span>
                        انتخاب تنوع
                        <span class="text-[9px] font-bold text-slate-400">— فقط تنوع‌های فروشندهٔ این لینک</span>
                    </h2>
                    <div class="mt-3 grid gap-2">
                        @foreach ($variants as $variant)
                            @php $stock = $this->stockOf($variant); @endphp
                            <button type="button" wire:click="selectVariant({{ $variant->id }})"
                                    @disabled($stock < 1)
                                    class="flex items-center gap-3 rounded-2xl border p-3.5 text-right transition {{ $this->selectedVariantId === $variant->id
                                        ? 'border-primary-500 bg-primary-50/70 ring-2 ring-primary-500/25 dark:bg-primary-950/40'
                                        : 'border-slate-200 bg-white hover:border-primary-300 dark:border-slate-700 dark:bg-slate-900' }}
                                        {{ $stock < 1 ? 'opacity-45' : '' }}">
                                {{-- radio dot — the visible selection state --}}
                                <span class="grid size-5 shrink-0 place-items-center rounded-full border-2 {{ $this->selectedVariantId === $variant->id
                                    ? 'border-primary-600 bg-primary-600 text-white'
                                    : 'border-slate-300 bg-white dark:border-slate-600 dark:bg-slate-800' }}">
                                    @if ($this->selectedVariantId === $variant->id)
                                        <x-icon name="check" class="size-3" />
                                    @endif
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-[12px] font-extrabold">{{ $variant->label() ?: 'تنوع' }}</span>
                                    <span class="mt-0.5 block text-[10px] font-bold {{ $stock > 0 ? 'text-slate-400' : 'text-rose-400' }}">
                                        {{ $stock > 0 ? 'موجودی: '.\App\Support\Fmt::fa($stock) : 'ناموجود' }}
                                    </span>
                                </span>
                                <span class="shrink-0 text-left">
                                    @if ($variant->isDiscountActive())
                                        <span class="block text-[10px] text-slate-400 line-through">{{ \App\Support\Fmt::money($variant->price) }}</span>
                                    @endif
                                    <span class="block text-xs font-black text-primary-700 dark:text-primary-300">{{ \App\Support\Fmt::money($variant->finalPrice()) }}</span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="mt-3 flex items-start gap-2.5 rounded-3xl border border-dashed border-primary-300 bg-primary-50/60 p-4 text-[11px] font-bold leading-5 text-primary-800 dark:border-primary-800 dark:bg-primary-950/30 dark:text-primary-300">
                    <x-icon name="zap" class="mt-0.5 size-4 shrink-0" />
                    این محصول تنوع ندارد — با یک لمس به سبد خرید اضافه می‌شود.
                </div>
            @endif

            {{-- ── specs ── --}}
            @if (trim((string) $this->product->description) !== '')
                <div class="mt-3 rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="flex items-center gap-2 text-xs font-extrabold">
                        <span class="grid size-7 place-items-center rounded-lg bg-primary-100 text-primary-600 dark:bg-primary-950/60 dark:text-primary-400">
                            <x-icon name="file-text" class="size-3.5" />
                        </span>
                        مشخصات محصول
                    </h2>
                    <p class="mt-2.5 whitespace-pre-line text-[11.5px] leading-6 text-slate-600 dark:text-slate-300">{{ $this->product->description }}</p>
                </div>
            @endif

            {{-- just-added CTA — for ORDER SPEED the next step is one tap away --}}
            @if ($this->justAdded)
                <a href="{{ route('shop.checkout') }}" wire:navigate
                   class="mt-3 flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-500 to-emerald-600 py-3.5 text-xs font-extrabold text-white shadow-lg shadow-emerald-600/30 transition hover:from-emerald-600 hover:to-emerald-700 active:scale-[0.98]">
                    <x-icon name="circle-check" class="size-4" />
                    ثبت شد — ادامه و پرداخت
                    <x-icon name="chevron-left" class="size-3.5" />
                </a>
            @endif

            <div class="h-4"></div>
        </div>
    </div><!-- /scrollable content -->

    {{-- ── pinned bottom bar — add to cart (replaces the tab bar on this
          page; a plain flex sibling OUTSIDE the scroll container) ── --}}
    <div class="z-30 shrink-0 border-t border-slate-200/80 bg-white/95 shadow-[0_-8px_24px_-16px_rgba(15,23,42,0.25)] backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/95">
        <div class="mx-auto flex w-full max-w-[430px] items-center gap-3 px-4 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))]">
            <div class="shrink-0">
                <div class="text-[9px] font-bold text-slate-400">مبلغ پرداخت</div>
                <div class="text-sm font-black text-primary-700 dark:text-primary-300">{{ \App\Support\Fmt::money($this->displayPrice) }} <span class="text-[9px] font-bold text-slate-400">تومان</span></div>
            </div>
            <button type="button" wire:click="addToCart" wire:loading.attr="disabled" wire:target="addToCart"
                    @disabled($this->displayStock < 1 || ($this->hasVariants && $this->selectedVariantId === null))
                    class="flex flex-1 items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-primary-500 via-primary-600 to-primary-800 py-3.5 text-xs font-extrabold text-white shadow-lg shadow-primary-600/30 transition hover:from-primary-600 hover:via-primary-700 hover:to-primary-900 active:scale-[0.98] disabled:pointer-events-none disabled:from-slate-200 disabled:via-slate-200 disabled:to-slate-200 disabled:text-slate-400 disabled:shadow-none dark:disabled:from-slate-800 dark:disabled:via-slate-800 dark:disabled:to-slate-800 dark:disabled:text-slate-500">
                <span wire:loading wire:target="addToCart" class="inline-block size-3.5 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                <span wire:loading.remove wire:target="addToCart"><x-icon name="cart" class="size-4" /></span>
                {{ $this->displayStock < 1
                    ? 'ناموجود'
                    : ($this->hasVariants && $this->selectedVariantId === null
                        ? 'یک تنوع را انتخاب کنید'
                        : ($this->hasVariants ? 'افزودن به سبد خرید' : 'افزودن مستقیم به سبد')) }}
            </button>
        </div>
    </div>

    {{-- toast --}}
    <div x-data="{ show: false, msg: '' }"
         @product-toast.window="msg = $event.detail.message; show = true; setTimeout(() => show = false, 2600)"
         x-show="show" x-transition.opacity
         class="fixed bottom-24 left-1/2 z-50 -translate-x-1/2 rounded-2xl bg-slate-900 px-4 py-2.5 text-[11px] font-bold text-white shadow-2xl dark:bg-slate-800"
         x-cloak x-text="msg"></div>
</div>
