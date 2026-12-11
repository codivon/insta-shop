<div class="ip-fade-up">
    {{-- ───────── Sticky page header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-slate-50/95 px-4 py-3 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-950/95">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="grid size-10 place-items-center rounded-2xl bg-gradient-to-br from-fuchsia-500 to-rose-600 text-white shadow-lg shadow-rose-500/30">
                    <x-icon name="tag" class="size-5" />
                </span>
                <div>
                    <div class="text-sm font-extrabold leading-5">کدهای تخفیف</div>
                    <div class="text-[11px] text-slate-400">کدهای خرید فروشگاه شما</div>
                </div>
            </div>
            <x-seller-notif-bell class="ms-auto" />
            <a href="{{ route('seller.discounts.create') }}" wire:navigate
               class="flex items-center gap-1.5 rounded-2xl bg-primary-600 px-3.5 py-2.5 text-[11px] font-extrabold text-white shadow-lg shadow-primary-600/25 transition hover:bg-primary-700 active:scale-95">
                <x-icon name="plus" class="size-4" />
                تخفیف جدید
            </a>
        </div>
    </div>

    <div class="px-4 pt-4">
        @if (session('discount-flash'))
            <div class="mb-3 flex items-center gap-2 rounded-2xl border border-emerald-200 bg-emerald-50/80 px-3.5 py-2.5 text-[11px] font-bold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-300">
                <x-icon name="circle-check" class="size-4" />
                {{ session('discount-flash') }}
            </div>
        @endif

        {{-- stats + list — ناحیهٔ داده، فرزند #[Lazy] جدای صفحه: پوستهٔ صفحه
             (هدر/دکمه‌ها/فلش) لحظه‌ای رندر می‌شود و فقط این بخش با اسکلت
             هم‌اندازهٔ خودش بعد از لود می‌آید --}}
        <livewire:seller.discount-list :shop-id="$shopId" wire:key="discount-list" />

        <div class="pb-2"></div>
    </div>
</div>
