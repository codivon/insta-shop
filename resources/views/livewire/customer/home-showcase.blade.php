{{-- جزیره‌های نمایشی خانهٔ مشتری — رندر فرزند Lazy یعنی App\Livewire\Customer\HomeShowcase.
     دو جزیره از همین کامپوننت روی صفحه نشسته‌اند (کلاس‌ها عیناً از مونولیت
     home.blade.php منتقل شده‌اند):
       part="top"    → اسلایدر بنر / بنر پیش‌فرض + نوار «نردبان‌ها»
       part="bottom" → نوار «پیشنهاد شگفت‌انگیز» + بنرهای ۲×۲ + «فروشگاه‌های فعال»
     (شبکهٔ دسته‌بندی‌ها بین این دو جزیره می‌نشیند — کروم ثابت والد — تا ترتیب
     DOM صفحهٔ قبلی دقیقاً حفظ شود.) --}}
@if ($part === 'top')
    {{-- گاردِ ریشه: کامنتِ بین دایرکتیو و تگ ریشه (توضیح در home-stats-skeleton) --}}
    <div>
        {{-- ── hero banner slider (admin-managed) or default promo ── --}}
        @if ($banners->isNotEmpty())
            {{-- touch swipe: horizontal pan drags the track live (tx in px),
                 a ≥40px flick commits to the next/prev slide; `touch-pan-y`
                 keeps vertical page scrolling native. Track stays LTR so
                 translateX math is the classic carousel.
                 ⚠️ B5 fix: wire:key on THIS element is load-bearing — the
                 island streams a skeleton first, then Livewire morphs the real
                 subtree in. An UNKEYED div gets attribute-merged onto the
                 skeleton's already-Alpine-processed ip-skel div: its x-bind/
                 x-init expressions evaluate with NO x-data scope (the skeleton
                 pairing ran Alpine's clone pass on a detached tree) →
                 «slide/dragging is not defined» ×6, dead dots (w-1.5/w-4 never
                 applied → width 0), empty track transform and a scope-less
                 auto-advance interval that throws every 5s. The key makes the
                 morph key-mismatch → swap in this whole x-data subtree as a
                 FRESH DOM tree, which Alpine initializes top-down (x-data
                 scope exists before any x-bind/x-init of the track/dots
                 evaluates). n comes from the server-rendered slide count. --}}
            <div wire:key="home-hero-slider" x-data="{
                     slide: 0, n: {{ $banners->count() }},
                     go(i) { this.slide = (i + this.n) % this.n },
                     tx: 0, dragging: false, sx: 0,
                     tStart(e) { this.dragging = true; this.sx = e.touches[0].clientX; this.tx = 0 },
                     tMove(e) { if (this.dragging) this.tx = e.touches[0].clientX - this.sx },
                     tEnd() {
                         if (! this.dragging) return;
                         this.dragging = false;
                         if (Math.abs(this.tx) > 40) this.go(this.slide + (this.tx < 0 ? 1 : -1));
                         this.tx = 0;
                     }
                 }"
                 x-init="{{ $banners->count() > 1 ? 'let t = setInterval(() => { if (! $el.isConnected) { clearInterval(t); return } go(slide + 1) }, 5000)' : '' }}"
                 class="relative overflow-hidden rounded-2xl shadow-xl"
                 @touchstart="tStart" @touchmove="tMove" @touchend="tEnd"
                 aria-label="اسلایدر بنر">
                <div dir="ltr"
                     class="flex select-none ease-out"
                     :class="dragging ? 'transition-none' : 'transition-transform duration-500'"
                     :style="'transform: translateX(calc(-' + (slide * 100) + '% + ' + tx + 'px))'"
                     style="touch-action: pan-y">
                    @foreach ($banners as $banner)
                        <div wire:key="banner-slide-{{ $banner->id }}" class="w-full shrink-0">
                            @if ($banner->link_url)
                                <a href="{{ $banner->link_url }}" class="block" draggable="false">
                                    <img src="{{ $banner->imageUrl() }}" alt="{{ $banner->title ?: 'بنر' }}" loading="lazy" draggable="false"
                                         class="aspect-[12/5] w-full object-cover">
                                </a>
                            @else
                                <img src="{{ $banner->imageUrl() }}" alt="{{ $banner->title ?: 'بنر' }}" loading="lazy" draggable="false"
                                     class="aspect-[12/5] w-full object-cover">
                            @endif
                        </div>
                    @endforeach
                </div>
                @if ($banners->count() > 1)
                    <div class="absolute inset-x-0 bottom-2.5 flex items-center justify-center gap-1.5">
                        @foreach ($banners as $dot)
                            <button type="button" x-on:click="go({{ $loop->index }})"
                                    class="h-1.5 rounded-full transition-all"
                                    x-bind:class="slide === {{ $loop->index }} ? 'w-4 bg-white' : 'w-1.5 bg-white/50'"
                                    aria-label="اسلاید {{ \App\Support\Fmt::fa($loop->index + 1) }}"></button>
                        @endforeach
                    </div>
                @endif
            </div>
        @else
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-primary-700 via-primary-600 to-primary-500 p-4 text-white shadow-xl shadow-primary-600/25">
                <div class="pointer-events-none absolute inset-0 opacity-20" aria-hidden="true">
                    <div class="absolute -top-6 left-4 size-32 rounded-full bg-white/30 blur-2xl"></div>
                </div>
                <p class="relative text-[11px] text-primary-100">🛍️ خرید مستقیم از فروشگاه‌های اینستاگرامی</p>
                <h2 class="relative mt-1 text-base font-extrabold leading-7">محصولات فروشنده‌های<br>تأییدشده را همین‌جا بخر</h2>
                <a href="#shops" class="relative mt-3 inline-block rounded-xl bg-white px-4 py-2 text-[11px] font-bold text-primary-700 shadow-md transition active:scale-95">
                    دیدن فروشگاه‌ها
                </a>
                <div class="absolute -left-4 bottom-0 grid size-24 place-items-center opacity-90" aria-hidden="true">
                    <x-icon name="bag" class="size-20 text-white/25" />
                </div>
            </div>
        @endif

        {{-- ── نردبان‌ها (v0.23.0 — Divar-style top strip) ──
             products whose seller bought a running bump window;
             the strip only renders while at least one bump is alive. --}}
        @if ($bumpProducts->isNotEmpty())
            <div class="mt-5 overflow-hidden rounded-2xl border border-orange-200 bg-gradient-to-l from-orange-50 to-amber-50/50 shadow-sm dark:border-orange-900/60 dark:from-orange-950/20 dark:to-amber-950/10" aria-label="نردبان‌ها">
                <div class="flex items-center justify-between px-3.5 pt-2.5">
                    <span class="flex items-center gap-1.5 text-xs font-black text-orange-700 dark:text-orange-300">
                        <span class="grid size-6 place-items-center rounded-lg bg-gradient-to-br from-orange-500 to-amber-500 text-white shadow-sm">
                            <x-icon name="rocket" class="size-3.5" />
                        </span>
                        نردبان‌ها
                    </span>
                    <span class="text-[9.5px] font-bold text-orange-600/70 dark:text-orange-400/70">نمایش در صدر صفحهٔ اول</span>
                </div>

                <div class="scroll-slim flex gap-2.5 overflow-x-auto p-2.5">
                    @foreach ($bumpProducts as $bumpProduct)
                        <a href="{{ $bumpProduct->publicUrl() }}" wire:navigate wire:key="bump-{{ $bumpProduct->id }}"
                           class="group w-28 shrink-0 overflow-hidden rounded-xl border border-orange-200/70 bg-white p-1.5 shadow-sm transition hover:shadow-md active:scale-95 dark:border-orange-900/50 dark:bg-slate-900">
                            <div class="relative grid aspect-square place-items-center overflow-hidden rounded-lg bg-slate-100 dark:bg-slate-800">
                                @if ($bumpProduct->mainImage)
                                    <img src="{{ $bumpProduct->mainImage->url() }}" alt="{{ $bumpProduct->name }}" loading="lazy" class="size-full object-cover transition duration-300 group-hover:scale-105">
                                @else
                                    <x-icon name="package" class="size-8 text-slate-300 dark:text-slate-600" />
                                @endif
                                <span class="absolute end-1 top-1 rounded-full bg-gradient-to-l from-orange-500 to-amber-500 px-1.5 py-0.5 text-[8px] font-black text-white shadow">نردبان</span>
                            </div>
                            <p class="mt-1.5 line-clamp-1 px-0.5 text-[10px] font-bold text-slate-600 dark:text-slate-300">{{ $bumpProduct->name }}</p>
                            <div class="mt-0.5 flex items-baseline gap-1.5 px-0.5 pb-0.5">
                                <span class="text-[11px] font-black text-orange-600 dark:text-orange-400">{{ \App\Support\Fmt::moneyShort($bumpProduct->price) }}</span>
                                <span class="text-[8.5px] font-bold text-slate-400">تومان</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@else
    {{-- گاردِ ریشه: کامنتِ بین دایرکتیو و تگ ریشه --}}
    <div x-data="{
            flashLeft: {{ (int) max(0, now()->diffInSeconds(now()->endOfDay())) }},
            faNum(n) { return String(Math.max(0, n)).padStart(2, '0').replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]) }
         }"
         x-init="setInterval(() => { if (flashLeft > 0) flashLeft-- }, 1000)">
        {{-- ── Basalam-style flash sale strip + countdown + discounted scroller ── --}}
        @if ($flashProducts->isNotEmpty())
            <div class="mt-5" aria-label="پیشنهاد شگفت‌انگیز">
                <div class="flex items-center justify-between rounded-2xl bg-gradient-to-l from-rose-600 via-orange-500 to-amber-500 px-3.5 py-2.5 shadow-lg shadow-orange-500/20">
                    <span class="flex items-center gap-1.5 text-xs font-black text-white">
                        <x-icon name="zap" class="size-4" />
                        پیشنهاد شگفت‌انگیز
                    </span>
                    <span class="flex items-center gap-1 text-rose-600" dir="ltr" role="timer" aria-label="زمان باقی‌مانده امروز">
                        <span class="rounded-lg bg-white/95 px-1.5 py-0.5 text-[11px] font-black tabular-nums" x-text="faNum(Math.floor(flashLeft / 3600))">…</span>
                        <span class="text-[11px] font-black text-white/90">:</span>
                        <span class="rounded-lg bg-white/95 px-1.5 py-0.5 text-[11px] font-black tabular-nums" x-text="faNum(Math.floor(flashLeft / 60) % 60)">…</span>
                        <span class="text-[11px] font-black text-white/90">:</span>
                        <span class="rounded-lg bg-white/95 px-1.5 py-0.5 text-[11px] font-black tabular-nums" x-text="faNum(flashLeft % 60)">…</span>
                    </span>
                </div>

                <div class="scroll-slim mt-3 flex gap-2.5 overflow-x-auto pb-1">
                    @foreach ($flashProducts as $flashProduct)
                        @php
                            $flashDiscount = $flashProduct->compare_at_price > 0 && $flashProduct->compare_at_price > $flashProduct->price
                                ? (int) round(100 - ($flashProduct->price / $flashProduct->compare_at_price * 100))
                                : 0;
                        @endphp
                        <a href="{{ $flashProduct->publicUrl() }}" wire:navigate wire:key="flash-{{ $flashProduct->id }}"
                           class="group w-28 shrink-0 overflow-hidden rounded-2xl border border-slate-200 bg-white p-2 shadow-sm transition hover:shadow-md active:scale-95 dark:border-slate-800 dark:bg-slate-900">
                            <div class="relative grid aspect-square place-items-center overflow-hidden rounded-xl bg-slate-100 dark:bg-slate-800">
                                @if ($flashProduct->mainImage)
                                    <img src="{{ $flashProduct->mainImage->url() }}" alt="{{ $flashProduct->name }}" loading="lazy" class="size-full object-cover transition duration-300 group-hover:scale-105">
                                @else
                                    <x-icon name="package" class="size-8 text-slate-300 dark:text-slate-600" />
                                @endif
                                @if ($flashDiscount > 0)
                                    <span class="absolute start-1.5 top-1.5 rounded-full bg-rose-500 px-1.5 py-0.5 text-[9px] font-black text-white shadow">٪{{ \App\Support\Fmt::toFa($flashDiscount) }}</span>
                                @endif
                            </div>
                            <p class="mt-1.5 line-clamp-1 text-[10px] font-bold text-slate-600 dark:text-slate-300">{{ $flashProduct->name }}</p>
                            <div class="mt-0.5 flex items-baseline gap-1.5">
                                <span class="text-[11px] font-black text-rose-600 dark:text-rose-400">{{ \App\Support\Fmt::moneyShort($flashProduct->price) }}</span>
                                <span class="text-[8.5px] font-bold text-slate-400">تومان</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- ── banner cards 2×2 grid (admin-managed) ── --}}
        @if ($homeBanners->isNotEmpty())
            <div class="mt-5 grid grid-cols-2 gap-2.5" aria-label="بنرها">
                @foreach ($homeBanners as $homeBanner)
                    <a href="{{ $homeBanner->link_url ?? '#' }}" @if ($homeBanner->link_url) wire:navigate @endif wire:key="hbanner-{{ $homeBanner->id }}"
                       class="group relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md active:scale-95 dark:border-slate-800 dark:bg-slate-900">
                        <img src="{{ $homeBanner->imageUrl() }}" alt="{{ $homeBanner->title ?: 'بنر' }}" loading="lazy"
                             class="aspect-[4/3] w-full object-cover transition duration-300 group-hover:scale-[1.03]">
                        @if ($homeBanner->title)
                            <span class="absolute inset-x-0 bottom-0 truncate bg-gradient-to-t from-black/70 to-transparent px-2.5 pb-2 pt-6 text-[10px] font-extrabold text-white">{{ $homeBanner->title }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif

        {{-- ── Basalam-style shop spotlight («پیشنهادهای امروز بازار») ── --}}
        <div id="shops" class="mt-6 flex items-center justify-between">
            <h3 class="text-sm font-extrabold">فروشگاه‌های فعال</h3>
            <span class="text-[11px] font-semibold text-slate-400">{{ \App\Support\Fmt::toFa($shopsCount) }} فروشگاه</span>
        </div>

        <div class="scroll-slim mt-3 flex gap-3 overflow-x-auto pb-1">
            @forelse ($spotlightShops as $shop)
                @php $storeUrl = $shop->storefrontHandle() ? $shop->storefrontUrl() : null; @endphp
                <a href="{{ $storeUrl ?? '#' }}" @if ($storeUrl) wire:navigate @else aria-disabled="true" @endif wire:key="spot-{{ $shop->id }}"
                   class="w-60 shrink-0 rounded-2xl border p-3 shadow-sm transition hover:shadow-md {{ array_key_exists($shop->id, $shopBumpEnds)
                       ? 'border-orange-300 bg-gradient-to-b from-orange-50/80 to-white dark:border-orange-900/60 dark:from-orange-950/20 dark:to-slate-900'
                       : 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900' }} {{ $storeUrl ? 'active:scale-[0.98]' : 'pointer-events-none opacity-60' }}">
                    <div class="flex items-center gap-2.5">
                        @if ($shop->logo_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($shop->logo_path) }}" alt="لوگوی {{ $shop->name }}" loading="lazy" class="size-10 rounded-full object-cover ring-2 ring-slate-100 dark:ring-slate-800">
                        @else
                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-gradient-to-br from-primary-500 to-primary-700 text-sm font-black text-white">{{ mb_substr($shop->name, 0, 1) }}</span>
                        @endif
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-1">
                                <span class="truncate text-xs font-extrabold">{{ $shop->name }}</span>
                                {{-- نشانِ نردبانِ فروشگاه (v0.25.0) --}}
                                @if (array_key_exists($shop->id, $shopBumpEnds))
                                    <span class="flex shrink-0 items-center gap-0.5 rounded-full bg-gradient-to-l from-orange-500 to-amber-500 px-1.5 py-0.5 text-[8px] font-black text-white shadow-sm">
                                        <x-icon name="rocket" class="size-2.5" />
                                        نردبان
                                    </span>
                                @endif
                            </span>
                            <span class="mt-0.5 flex items-center gap-1 text-[9.5px] text-slate-400">
                                @if ($shop->instagram_username)
                                    <x-icon name="instagram" class="size-3" />{{ $shop->instagram_username }}
                                @else
                                    {{ \App\Support\Fmt::toFa($shop->products_count) }} محصول فعال
                                @endif
                            </span>
                        </span>
                        <x-icon name="chevron-left" class="size-4 shrink-0 text-slate-300" />
                    </div>
                    <div class="mt-2.5 flex gap-1.5">
                        @foreach ($shop->spotlight_products as $spotProduct)
                            <span class="relative grid flex-1 place-items-center overflow-hidden rounded-lg bg-slate-100 dark:bg-slate-800" title="{{ $spotProduct->name }}">
                                @if ($spotProduct->mainImage)
                                    <img src="{{ $spotProduct->mainImage->url() }}" alt="{{ $spotProduct->name }}" loading="lazy" class="aspect-square size-full object-cover">
                                @else
                                    <x-icon name="package" class="size-5 text-slate-300 dark:text-slate-600" />
                                @endif
                            </span>
                        @endforeach
                    </div>
                    <div class="mt-2.5 flex items-center justify-between text-[10px]">
                        <span class="font-bold text-slate-400">{{ \App\Support\Fmt::toFa($shop->products_count) }} محصول</span>
                        <span class="inline-flex items-center gap-0.5 font-extrabold text-primary-600 dark:text-primary-400">مشاهدهٔ فروشگاه</span>
                    </div>
                </a>
            @empty
                <div class="w-full rounded-2xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-400 dark:border-slate-700">
                    فعلاً فروشگاه فعالی وجود ندارد.
                </div>
            @endforelse
        </div>
    </div>
@endif
