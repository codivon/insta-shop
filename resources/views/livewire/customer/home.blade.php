<div class="ip-fade-up">
    {{-- ───────── Sticky in-feed header — Basalam-style search pill ─────────
         STATIC chrome (v0.42.0): painted with the page HTML, never behind a
         skeleton. `search` lives here and streams into the HomeFeed island
         via a #[Reactive] prop, so a debounced keystroke re-renders only
         that island — the showcase islands below are stubbed server-side
         and never re-render while typing. --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-slate-50/95 px-4 py-2.5 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-950/95">
        <div class="flex items-center gap-2">
            <label class="flex flex-1 items-center gap-2.5 rounded-full border border-slate-200 bg-white py-2 pe-2 ps-2 shadow-md shadow-slate-200/60 focus-within:border-primary-400 dark:border-slate-800 dark:bg-slate-900 dark:shadow-none">
                <span class="grid size-8 shrink-0 place-items-center rounded-full bg-gradient-to-br from-primary-500 to-primary-700 text-white shadow-md shadow-primary-600/30">
                    <x-icon name="bag" class="size-4" />
                </span>
                <input type="search" wire:model.live.debounce.400ms="search" placeholder="جستجو در {{ \App\Support\Theme::resolve()['app_name'] }}…"
                       aria-label="جستجو در {{ \App\Support\Theme::resolve()['app_name'] }}"
                       class="w-full bg-transparent text-xs font-semibold outline-none placeholder:text-slate-400">
                <x-theme-toggle class="size-8 shrink-0 rounded-full text-slate-400" />
            </label>
        </div>
    </div>

    <div class="px-4 pt-3">
        {{-- Everything the search REPLACES hides behind wire:show instead of
             @if: the islands stay mounted while searching (their queries are
             frozen) and clearing the search reveals them INSTANTLY instead of
             re-streaming skeletons. The feed island lives OUTSIDE this
             wrapper — it is the search-results surface itself. --}}
        <div wire:show="$wire.search === ''">
            {{-- ── Basalam-style orange promo strip ── --}}
            <a href="{{ route('shop.categories') }}" wire:navigate
               class="mb-4 flex items-center justify-between rounded-2xl bg-gradient-to-l from-orange-600 via-orange-500 to-amber-500 px-3.5 py-2.5 text-white shadow-lg shadow-orange-500/25 transition active:scale-[0.98]">
                <span class="text-[11px] font-extrabold">🛍️ خرید مستقیم از فروشگاه‌های اینستاگرامی — بدون واسطه</span>
                <x-icon name="chevron-left" class="size-4 shrink-0 opacity-90" />
            </a>

            {{-- ── بنر «فروشنده شو» (v0.49.0) — admin-configurable recruit
                 strip: entices the visitor to open their OWN Instagram shop
                 and lands on the seller REGISTER tab via ?mode=register.
                 Text + visibility live in تنظیمات عمومی (shop.seller_cta_*),
                 Setting::get is memoized + forever-cached (one read/request).
                 Logged-in sellers never see it (recruiting the already
                 recruited makes no sense). Same geometry as the orange strip
                 above — only the gradient differs. ── --}}
            @php($sellerCtaText = trim((string) \App\Models\Setting::get('shop.seller_cta_text', '')))
            {{-- sellerAcrossPanels (NOT auth('seller')) — the seller session
                 lives in a per-panel cookie and is invisible to auth() here;
                 this is the same helper the «بازگشت به فروشنده» FAB uses. --}}
            @if (\App\Models\Setting::get('shop.seller_cta_enabled', false) && $sellerCtaText !== '' && ! \App\Support\PanelAuth::sellerAcrossPanels())
                <a href="{{ route('seller.login', ['mode' => 'register']) }}" wire:navigate
                   class="mb-4 flex items-center justify-between rounded-2xl bg-gradient-to-l from-fuchsia-600 via-primary-600 to-orange-500 px-3.5 py-2.5 text-white shadow-lg shadow-primary-500/25 transition active:scale-[0.98]">
                    <span class="text-[11px] font-extrabold">{{ $sellerCtaText }}</span>
                    <x-icon name="chevron-left" class="size-4 shrink-0 opacity-90" />
                </a>
            @endif

            {{-- ── story rings — Lazy island (customer.home-rings): opens the
                 nested viewer via the global `open-stories` event ── --}}
            <livewire:customer.home-rings wire:key="home-rings" />

            {{-- ── hero banner slider + نردبان‌ها strip — Lazy island ── --}}
            <livewire:customer.home-showcase part="top" wire:key="home-showcase-top" />

            {{-- ── Basalam-style category grid (۷ دستهٔ اصلی + همه) ──
                 STATIC chrome — reference data cached 300s as plain arrays
                 (Home::getTopCategoriesProperty), so it paints with the page. --}}
            @if ($topCategories !== [])
                <div class="mt-5">
                    <h3 class="text-sm font-extrabold">خرید بر اساس دسته‌بندی</h3>
                    <div class="mt-3 grid grid-cols-4 gap-2">
                        @foreach ($topCategories as $topCategory)
                            <a href="{{ route('shop.categories.show', $topCategory['id']) }}" wire:navigate wire:key="cat-{{ $topCategory['id'] }}"
                               class="flex flex-col items-center gap-1.5 rounded-2xl border border-slate-200 bg-white p-2.5 shadow-sm transition hover:shadow-md active:scale-95 dark:border-slate-800 dark:bg-slate-900">
                                <span class="grid size-12 place-items-center overflow-hidden rounded-full bg-slate-50 dark:bg-slate-800">
                                    @if (filled($topCategory['image']))
                                        <img src="{{ $topCategory['image'] }}" alt="{{ $topCategory['name'] }}" loading="lazy" class="size-9 object-contain">
                                    @else
                                        <x-icon name="layout-grid" class="size-5 text-slate-400" />
                                    @endif
                                </span>
                                <span class="w-full truncate text-center text-[9.5px] font-bold leading-3.5 text-slate-600 dark:text-slate-300">{{ $topCategory['name'] }}</span>
                            </a>
                        @endforeach
                        <a href="{{ route('shop.categories') }}" wire:navigate
                           class="flex flex-col items-center gap-1.5 rounded-2xl border border-primary-200 bg-primary-50/60 p-2.5 shadow-sm transition hover:shadow-md active:scale-95 dark:border-primary-900 dark:bg-primary-950/30">
                            <span class="grid size-12 place-items-center rounded-full bg-primary-100 text-primary-600 dark:bg-primary-900/60 dark:text-primary-300">
                                <x-icon name="layout-grid" class="size-5" />
                            </span>
                            <span class="w-full truncate text-center text-[9.5px] font-bold leading-3.5 text-primary-700 dark:text-primary-300">همهٔ دسته‌ها</span>
                        </a>
                    </div>
                </div>
            @endif

            {{-- ── flash sale + banner cards + فروشگاه‌های فعال — Lazy island ── --}}
            <livewire:customer.home-showcase part="bottom" wire:key="home-showcase-bottom" />
        </div>

        {{-- ── product feed + search results — Lazy island (customer.home-feed):
             owns the shop-results scroller, the feed header + sort, the grid,
             the infinite-scroll sentinel and the empty states. `search` rides
             in reactively from the pill above. ──

             B6 (first-keystroke race): `:search="$search"` is the PRIMARY
             sync channel — on every request that contains BOTH components,
             the parent renders first (child stub) and BaseReactive::hydrate
             hands the CURRENT value to the #[Reactive] child. The one case it
             cannot cover is a keystroke fired while the island is still
             pre-lazy-load: a `isLazy && !hasBeenLazyLoaded` child is excluded
             from the parent's request bundle, and the island's own lazy mount
             runs with PAGE-RENDER-FROZEN tag params — so the typed value is
             lost until the next keystroke. The @script below closes that gap
             (see HomeFeed::mount). --}}
        <livewire:customer.home-feed :search="$search" wire:key="home-feed" />
    </div>

    {{-- ── Instagram-style story viewer (opens from the rings island via the
         global `open-stories` event — dispatches are a global bus, so the
         island→sibling hop works exactly like the old parent→child one) ── --}}
    @livewire('customer.story-viewer')

    {{-- toast — z-[130]: must float ABOVE the story viewer (z-[100]) —
         the guest «وارد حساب خود شوید» hint fires from the nested viewer
         and used to render BENEATH its opaque overlay (invisible). --}}
    <div x-data="{ show: false, msg: '' }"
         @home-toast.window="msg = $event.detail.message; show = true; setTimeout(() => show = false, 2600)"
         @story-toast.window="msg = $event.detail.message; show = true; setTimeout(() => show = false, 2600)"
         x-show="show" x-transition.opacity
         class="fixed bottom-24 left-1/2 z-[130] w-72 -translate-x-1/2 rounded-2xl bg-slate-900/95 px-4 py-3 text-center text-[11px] font-bold text-white shadow-2xl dark:bg-slate-800/95"
         x-cloak>
        <span x-text="msg"></span>
    </div>

    {{-- B6 — feed-island lazy-mount race guard (see HomeFeed::mount +
         the comment above the feed island tag). The feed announces what it
         was mounted with; if the pill's CURRENT search has moved past it
         (typed while the island was still a pre-lazy skeleton), one parent
         $refresh() re-delivers the value through the normal #[Reactive]
         channel. Listener lives on THIS component's own root ($wire.$el)
         so wire:navigate discards it with the page — no window leak, and
         the event cannot fire from any other page. --}}
    @script
    <script>
        $wire.$el.addEventListener('ip-home-feed-ready', (event) => {
            const mountedWith = String(event.detail?.search ?? '');
            const current = String($wire.get('search') ?? '');

            // Loop guard: equal ⇒ nothing to recover; the feed's mount()
            // dispatch is one-shot, so a $refresh can never re-trigger it.
            if (mountedWith === current) return;

            $wire.$refresh();
        });
    </script>
    @endscript
</div>
