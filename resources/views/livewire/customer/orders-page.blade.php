<div class="ip-fade-up">
    {{-- ───────── Sticky in-feed header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-slate-50/95 px-4 py-3 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-950/95">
        <div class="flex items-center gap-2.5">
            <a href="{{ route('shop.profile') }}" wire:navigate
               class="grid size-10 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800"
               aria-label="بازگشت به پروفایل">
                <x-icon name="arrow-left" class="size-5" />
            </a>
            <div>
                <div class="text-sm font-extrabold leading-5">سفارش‌های من</div>
                <div class="text-[11px] text-slate-400">تاریخچه خرید و پیگیری سفارش‌ها</div>
            </div>
        </div>
    </div>

    <div class="px-4 pt-4">
        {{-- list — data lives in the #[Lazy] child OrdersList --}}
        <livewire:customer.orders-list wire:key="orders-list" />
    </div>
</div>
