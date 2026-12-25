<div class="ip-fade-up">
    {{-- ───────── Sticky in-feed header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-slate-50/95 px-4 py-3 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-950/95">
        <div class="flex items-center gap-2.5">
            <span class="grid size-10 place-items-center rounded-2xl bg-primary-100 text-primary-700 dark:bg-primary-950 dark:text-primary-300">
                <x-icon name="bag" class="size-5" />
            </span>
            <div>
                <div class="text-sm font-extrabold leading-5">سفارش‌های فروشگاه</div>
                <div class="text-[11px] text-slate-400">مدیریت سفارش‌ها، جزئیات و وضعیت ارسال</div>
            </div>
            <x-seller-notif-bell class="ms-auto" />
        </div>
    </div>

    <div class="px-4 pt-4">
        {{-- ── status filter chips — ثابت (client: «هدر و دکمه ها جزو ثابت هستند») ── --}}
        <div class="scroll-slim -mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
            @foreach ([['all', 'همه'], ['paid', 'پرداخت‌شده'], ['pending', 'در انتظار'], ['failed', 'ناموفق'], ['canceled', 'لغو شده']] as [$value, $label])
                <button type="button" wire:click="$set('statusFilter', '{{ $value }}')"
                        class="shrink-0 rounded-full px-4 py-2 text-[11px] font-bold transition {{ $statusFilter === $value
                                ? 'bg-primary-600 text-white shadow-md shadow-primary-600/25'
                                : 'border border-slate-200 bg-white text-slate-500 hover:border-primary-300 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- v0.53.0 — خروجی سفارش‌ها (CSV) --}}
        <button type="button" wire:click="exportOrdersCsv"
                class="mt-2 inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-extrabold text-slate-600 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
            <x-icon name="file-text" class="size-3.5" />
            خروجی سفارش‌ها (CSV)
        </button>

        {{-- ── سفارش‌ها — فرزند Lazy جدا: هدر و چیپ‌های فیلتر ثابت‌اند و
             لحظه‌ای در HTML صفحه می‌آیند؛ فقط بخش نمایش سفارش‌ها (کارت‌ها +
             مودال‌های جزئیات/وضعیت ارسال/لغو) بعد از لود با اسکلت
             هم‌اندازهٔ خودش جاری می‌شود — client: «فقط قسمت پایین که سفارش
             هارو نمایش میده لودینگ داشته باشه». فیلتر فعال روی همین والد
             می‌ماند و به‌صورت prop به فرزند می‌رسد (فرزند روی تغییر prop
             دوباره رندر می‌کند). ── --}}
        <livewire:seller.orders-list wire:key="seller-orders-list" :status-filter="$statusFilter" />
    </div>
</div>
