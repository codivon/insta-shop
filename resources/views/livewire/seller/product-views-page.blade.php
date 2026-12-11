<div class="ip-fade-up">
    {{-- ───────── Sticky page header (پوستهٔ ثابت — لحظه‌ای) ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/90">
        <div class="flex items-center justify-between px-4 py-3">
            <div class="flex items-center gap-2.5">
                <a href="{{ route('seller.reports') }}" wire:navigate
                   class="grid size-10 shrink-0 place-items-center rounded-xl text-slate-500 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بازگشت">
                    <x-icon name="arrow-right" class="size-5" />
                </a>
                <div>
                    <div class="text-sm font-extrabold leading-5">گزارش بازدید محصولات</div>
                    <div class="text-[11px] text-slate-400">رتبه‌بندی کامل، جستجو و فیلتر</div>
                </div>
            </div>
            <div class="flex items-center gap-1">
                <x-seller-notif-bell />
            </div>
        </div>
    </div>

    {{-- دادهٔ رتبه‌بندی (چیپ‌های خلاصه + فیلتر بازه + جستجو/مرتب‌سازی +
         فهرست لزی) در فرزند #[Lazy] یعنی ProductViewsList پس از لود صفحه
         رندر می‌شود — client: «هدر، عنوان ها، متن ها، دکمه ها، فلد ها جزو
         موارد ثابت هستند». فیلترها داخل فرزند‌اند چون مستقیماً کوئری همان
         فهرست را می‌رانند (شاخهٔ تصمیم‌گیری الگو). --}}
    <div class="px-4 pt-4 pb-8">
        <livewire:seller.product-views-list :shop-id="$shopId" wire:key="product-views-list" />
    </div>
</div>
