<div class="ip-fade-up">
    {{-- ───────── Sticky in-feed header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-slate-50/95 px-4 py-3 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-950/95">
        <div class="flex items-center gap-2.5">
            <span class="grid size-10 place-items-center rounded-2xl bg-rose-100 text-rose-600 dark:bg-rose-950/50 dark:text-rose-400">
                <x-icon name="heart" class="size-5" />
            </span>
            <div>
                <div class="text-sm font-extrabold leading-5">علاقه‌مندی‌ها</div>
                <div class="text-[11px] text-slate-400">{{ \App\Support\Fmt::toFa($favoritesCount) }} محصول ذخیره‌شده</div>
            </div>
        </div>
    </div>

    <div class="px-4 pt-4">
        {{-- list — data lives in the #[Lazy] child FavoritesList (heart/remove/cart actions included) --}}
        <livewire:customer.favorites-list wire:key="favorites-list" />
    </div>

    {{-- toast --}}
    <div x-data="{ show: false, msg: '' }"
         @fav-toast.window="msg = $event.detail.message; show = true; setTimeout(() => show = false, 2600)"
         x-show="show" x-transition.opacity
         class="fixed bottom-24 left-1/2 z-40 w-72 -translate-x-1/2 rounded-2xl bg-slate-900/95 px-4 py-3 text-center text-[11px] font-bold text-white shadow-2xl dark:bg-slate-800/95"
         x-cloak>
        <span x-text="msg"></span>
    </div>
</div>
