{{-- اسکلت گزارش‌ها — placeholder فرزند #[Lazy] یعنی ReportsCharts.
     هم‌شکل رندر واقعی: کارت نمودار فروش (تب + فیلدهای تاریخ + میله‌ها)
     + نوار لینک استوری + کارت نمودار بازدید، تا صفحه هنگام جایگزینی نپرد. --}}
<div aria-hidden="true">
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="ip-skel size-7 rounded-xl"></span>
                <span class="ip-skel h-3.5 w-20 rounded-full"></span>
            </div>
            <span class="ip-skel h-7 w-24 rounded-xl"></span>
        </div>
        <div class="mt-3 flex rounded-xl bg-slate-100 p-1 dark:bg-slate-800">
            @foreach ([0, 1, 2, 3] as $i)
                <span class="ip-skel mx-0.5 h-6 flex-1 rounded-lg" style="animation-delay: {{ $i * 0.06 }}s"></span>
            @endforeach
        </div>
        <div class="mt-3 grid grid-cols-2 gap-2">
            <span class="ip-skel h-16 rounded-2xl"></span>
            <span class="ip-skel h-16 rounded-2xl" style="animation-delay: .06s"></span>
        </div>
        <div class="mt-3 grid grid-cols-2 gap-2">
            <span class="ip-skel h-11 rounded-xl"></span>
            <span class="ip-skel h-11 rounded-xl" style="animation-delay: .1s"></span>
        </div>
        <div class="mt-4 flex h-28 items-end gap-1.5" dir="ltr">
            @foreach (range(1, 7) as $i)
                <span class="ip-skel min-w-7 flex-1 rounded-t-lg" style="height: {{ 30 + ($i * 9) % 60 }}%; animation-delay: {{ 0.12 + $i * 0.05 }}s"></span>
            @endforeach
        </div>
    </div>

    <div class="mt-5 flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <span class="ip-skel size-11 shrink-0 rounded-2xl"></span>
        <div class="min-w-0 flex-1 space-y-2">
            <span class="ip-skel block h-3 w-24 rounded-full"></span>
            <span class="ip-skel block h-2.5 w-48 rounded-full"></span>
        </div>
    </div>

    <div class="mt-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="ip-skel size-7 rounded-xl"></span>
                <span class="ip-skel h-3.5 w-28 rounded-full"></span>
            </div>
            <span class="ip-skel h-7 w-24 rounded-xl"></span>
        </div>
        <div class="mt-3 flex rounded-xl bg-slate-100 p-1 dark:bg-slate-800">
            @foreach ([0, 1, 2, 3] as $i)
                <span class="ip-skel mx-0.5 h-6 flex-1 rounded-lg" style="animation-delay: {{ 0.2 + $i * 0.06 }}s"></span>
            @endforeach
        </div>
        <div class="mt-3 grid grid-cols-2 gap-2">
            <span class="ip-skel h-16 rounded-2xl"></span>
            <span class="ip-skel h-16 rounded-2xl" style="animation-delay: .26s"></span>
        </div>
        <div class="mt-3 grid grid-cols-2 gap-2">
            <span class="ip-skel h-11 rounded-xl"></span>
            <span class="ip-skel h-11 rounded-xl" style="animation-delay: .3s"></span>
        </div>
        <div class="mt-4 flex h-24 items-end gap-1.5" dir="ltr">
            @foreach (range(1, 7) as $i)
                <span class="ip-skel min-w-7 flex-1 rounded-t-lg" style="height: {{ 28 + ($i * 13) % 62 }}%; animation-delay: {{ 0.34 + $i * 0.05 }}s"></span>
            @endforeach
        </div>
    </div>
</div>
