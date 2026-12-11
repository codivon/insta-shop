<div class="ip-fade-up">
    {{-- ───────── Sticky page header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/90">
        <div class="flex items-center justify-between px-4 py-3">
            <div class="flex items-center gap-2.5">
                <span class="grid size-10 place-items-center rounded-2xl bg-gradient-to-br from-primary-500 to-primary-700 text-white shadow-lg shadow-primary-600/30">
                    <x-icon name="chart" class="size-5" />
                </span>
                <div>
                    <div class="text-sm font-extrabold leading-5">گزارش‌ها</div>
                    <div class="text-[11px] text-slate-400">فروش و بازدید فروشگاه</div>
                </div>
            </div>
            <div class="flex items-center gap-1">
                <x-seller-notif-bell />
                <a href="{{ route('seller.profile') }}" wire:navigate
                   class="grid size-10 place-items-center rounded-xl text-slate-500 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بازگشت">
                    <x-icon name="arrow-right" class="size-5" />
                </a>
            </div>
        </div>
    </div>

    {{-- دادهٔ گزارش‌ها (دو نمودار + تب‌های بازه + فیلدهای تاریخ + خروجی CSV +
         آمار کلی + پربازدیدترین‌ها + سفارش‌ها) در فرزند #[Lazy] یعنی
         ReportsCharts پس از لود صفحه رندر می‌شود؛ هدر و پوستهٔ صفحه لحظه‌ای
         است — client: «هدر، عنوان ها، متن ها، دکمه ها، فلد ها جزو موارد
         ثابت هستند». تب‌ها/فیلدهای تاریخ داخل فرزند‌اند چون مستقیماً
         کوئری همان نمودار را می‌رانند (کارت‌ها با داده درهم‌تنیده‌اند). --}}
    <div class="px-4 pt-4 pb-8">
        <livewire:seller.reports-charts :shop-id="$shopId" wire:key="reports-charts" />
    </div>
</div>
