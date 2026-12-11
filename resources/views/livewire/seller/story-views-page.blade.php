<div class="ip-fade-up">

    {{-- ───────── Sticky page header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/90">
        <div class="flex items-center justify-between px-4 py-3">
            <div class="flex items-center gap-2.5">
                <span class="grid size-10 place-items-center rounded-2xl bg-gradient-to-br from-primary-500 to-primary-700 text-white shadow-lg shadow-primary-600/30">
                    <x-icon name="zap" class="size-5" />
                </span>
                <div>
                    <div class="text-sm font-extrabold leading-5">بازدید استوری‌ها</div>
                    <div class="text-[11px] text-slate-400">آمار بازدید، لایک و نظر استوری‌های فروشگاه</div>
                </div>
            </div>
            <div class="flex items-center gap-1">
                <x-seller-notif-bell />
                <a href="{{ route('seller.reports') }}" wire:navigate
                   class="grid size-10 place-items-center rounded-xl text-slate-500 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بازگشت به گزارش‌ها">
                    <x-icon name="arrow-right" class="size-5" />
                </a>
            </div>
        </div>
    </div>

    <div class="px-4 pt-4 pb-8">

        {{-- کاشی‌های خلاصه + نمودار + فهرست — ناحیهٔ داده، فرزند #[Lazy] جدای صفحه:
             پوستهٔ صفحه (هدر و بازگشت) لحظه‌ای رندر می‌شود و فقط این بخش با
             اسکلت هم‌اندازهٔ خودش بعد از لود می‌آید --}}
        <livewire:seller.story-views-list :shop-id="$shopId" wire:key="story-views-list" />
    </div>
</div>
