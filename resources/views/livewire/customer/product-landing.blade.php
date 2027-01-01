<div class="ip-fade-up">
    {{-- ── sticky mini header ── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/90">
        <div class="flex items-center justify-between px-4 py-3">
            <div class="flex min-w-0 items-center gap-2.5">
                <span class="grid size-10 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-primary-500 to-primary-700 text-white shadow-lg shadow-primary-600/30">
                    <x-icon name="zap" class="size-5" />
                </span>
                <div class="min-w-0">
                    <div class="text-sm font-extrabold leading-5">خرید سریع</div>
                    <div class="truncate text-[11px] text-slate-400">{{ $this->shopName }}</div>
                </div>
            </div>
            <a href="{{ route('shop.cart') }}" wire:navigate
               class="flex shrink-0 items-center gap-1.5 rounded-xl bg-primary-600 px-3.5 py-2 text-[11px] font-extrabold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700">
                <x-icon name="cart" class="size-4" />
                سبد خرید
            </a>
        </div>
    </div>

    <div class="px-4 pt-4 pb-40">

        {{-- ── product identity ── --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex gap-4">
                <span class="grid size-28 shrink-0 place-items-center overflow-hidden rounded-2xl bg-slate-100 dark:bg-slate-800">
                    @if ($this->product->mainImage)
                        <img src="{{ $this->product->mainImage->url() }}" alt="{{ $this->product->name }}" class="size-full object-cover">
                    @else
                        <x-icon name="package" class="size-9 text-slate-300" />
                    @endif
                </span>
                <div class="min-w-0 flex-1">
                    <h1 class="text-sm font-extrabold leading-6">{{ $this->product->name }}</h1>
                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[10px]">
                        @if ($this->product->category)
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-300">{{ $this->product->category->name }}</span>
                        @endif
                        <span class="rounded-full px-2 py-0.5 font-bold {{ $this->displayStock > 0
                            ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                            : 'bg-rose-100 text-rose-600 dark:bg-rose-950/50 dark:text-rose-300' }}">
                            {{ $this->displayStock > 0 ? 'موجود' : 'ناموجود' }}
                        </span>
                    </div>
                    {{-- price box --}}
                    <div class="mt-2 flex items-end gap-2">
                        @if ($this->displayDiscountPercent > 0)
                            <span class="rounded-lg bg-rose-500 px-1.5 py-0.5 text-[10px] font-black text-white">{{ \App\Support\Fmt::toFa($this->displayDiscountPercent) }}٪</span>
                            <span class="text-[11px] text-slate-400 line-through">{{ \App\Support\Fmt::money($this->displayOriginalPrice) }}</span>
                        @endif
                    </div>
                    <div class="mt-0.5 text-lg font-black text-primary-700 dark:text-primary-300">{{ \App\Support\Fmt::money($this->displayPrice) }}</div>
                </div>
            </div>

            {{-- gallery strip --}}
            @if ($gallery->count() > 1)
                <div class="scroll-slim mt-3 flex gap-2 overflow-x-auto">
                    @foreach ($gallery as $image)
                        <img src="{{ $image->url() }}" alt="{{ $this->product->name }}" loading="lazy"
                             class="h-16 w-16 shrink-0 rounded-xl border border-slate-200 object-cover dark:border-slate-700">
                    @endforeach
                </div>
            @endif
        </div>

        {{-- ── variants — ONLY the sharing seller's (v0.89.0) ── --}}
        @if ($this->hasVariants)
            <div class="mt-4 rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h2 class="flex items-center gap-2 text-xs font-extrabold">
                    <x-icon name="sliders" class="size-4 text-primary-500" />
                    انتخاب تنوع
                    <span class="text-[9px] font-bold text-slate-400">— فقط تنوع‌های فروشندهٔ این لینک</span>
                </h2>
                <div class="mt-3 grid gap-2">
                    @foreach ($variants as $variant)
                        @php $stock = $this->stockOf($variant); @endphp
                        <button type="button" wire:click="selectVariant({{ $variant->id }})"
                                @disabled($stock < 1)
                                class="flex items-center justify-between gap-2 rounded-2xl border p-3 text-right transition {{ $this->selectedVariantId === $variant->id
                                    ? 'border-primary-500 bg-primary-50/70 ring-2 ring-primary-500/20 dark:bg-primary-950/40'
                                    : 'border-slate-200 bg-white hover:border-primary-300 dark:border-slate-700 dark:bg-slate-900' }}
                                    {{ $stock < 1 ? 'opacity-45' : '' }}">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-[11.5px] font-extrabold">{{ $variant->label() ?: 'تنوع' }}</span>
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
            <div class="mt-4 flex items-start gap-2.5 rounded-3xl border border-dashed border-primary-300 bg-primary-50/60 p-4 text-[11px] font-bold leading-5 text-primary-800 dark:border-primary-800 dark:bg-primary-950/30 dark:text-primary-300">
                <x-icon name="info" class="mt-0.5 size-4 shrink-0" />
                این محصول تنوع ندارد — با یک لمس به سبد خرید اضافه می‌شود.
            </div>
        @endif

        {{-- ── specs ── --}}
        @if (trim((string) $this->product->description) !== '')
            <div class="mt-4 rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h2 class="flex items-center gap-2 text-xs font-extrabold">
                    <x-icon name="file-text" class="size-4 text-primary-500" />
                    مشخصات محصول
                </h2>
                <p class="mt-2 whitespace-pre-line text-[11.5px] leading-6 text-slate-600 dark:text-slate-300">{{ $this->product->description }}</p>
            </div>
        @endif

        {{-- just-added CTA — for ORDER SPEED the next step is one tap away --}}
        @if ($this->justAdded)
            <a href="{{ route('shop.checkout') }}" wire:navigate
               class="mt-4 flex w-full items-center justify-center gap-2 rounded-2xl bg-emerald-600 py-3.5 text-xs font-extrabold text-white shadow-lg shadow-emerald-600/30 transition hover:bg-emerald-700 active:scale-[0.98]">
                <x-icon name="circle-check" class="size-4" />
                ثبت شد — ادامه و پرداخت
            </a>
        @endif

        <div class="pb-2"></div>
    </div>

    {{-- ── fixed bottom bar — add to cart ── --}}
    <div class="fixed inset-x-0 bottom-14 z-30 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/95"
         style="max-width: 480px; margin-inline: auto;">
        <div class="flex items-center gap-3">
            <div class="shrink-0 text-left">
                <div class="text-[9px] font-bold text-slate-400">قیمت نهایی</div>
                <div class="text-sm font-black text-primary-700 dark:text-primary-300">{{ \App\Support\Fmt::money($this->displayPrice) }}</div>
            </div>
            <button type="button" wire:click="addToCart" wire:loading.attr="disabled" wire:target="addToCart"
                    @disabled($this->displayStock < 1 || ($this->hasVariants && $this->selectedVariantId === null))
                    class="flex flex-1 items-center justify-center gap-2 rounded-2xl bg-primary-600 py-3 text-xs font-extrabold text-white shadow-lg shadow-primary-600/30 transition hover:bg-primary-700 active:scale-[0.98] disabled:pointer-events-none disabled:bg-slate-200 disabled:text-slate-400 disabled:shadow-none dark:disabled:bg-slate-800 dark:disabled:text-slate-500">
                <span wire:loading wire:target="addToCart" class="inline-block size-3.5 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                <span wire:loading.remove wire:target="addToCart"><x-icon name="cart" class="size-4" /></span>
                {{ $this->hasVariants ? 'افزودن به سبد خرید' : 'افزودن مستقیم به سبد' }}
            </button>
        </div>
    </div>

    {{-- toast --}}
    <div x-data="{ show: false, msg: '' }"
         @product-toast.window="msg = $event.detail.message; show = true; setTimeout(() => show = false, 2600)"
         x-show="show" x-transition.opacity
         class="fixed bottom-32 left-1/2 z-50 -translate-x-1/2 rounded-2xl bg-slate-900 px-4 py-2.5 text-[11px] font-bold text-white shadow-2xl dark:bg-slate-800"
         x-cloak x-text="msg"></div>
</div>
