{{-- اسکلت رتبه‌بندی بازدید — placeholder فرزند #[Lazy] یعنی ProductViewsList.
     هم‌شکل رندر واقعی: دو چیپ خلاصه + ردیف فیلتر بازه + نوار جستجو +
     ۴ ردیف رتبه‌بندی، تا صفحه هنگام جایگزینی نپرد. --}}
<div aria-hidden="true">
    <div class="grid grid-cols-2 gap-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-3 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <span class="ip-skel block h-2.5 w-24 rounded-full"></span>
            <span class="ip-skel mt-1.5 block h-4 w-16 rounded-full"></span>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-3 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <span class="ip-skel block h-2.5 w-28 rounded-full" style="animation-delay: .05s"></span>
            <span class="ip-skel mt-1.5 block h-4 w-14 rounded-full" style="animation-delay: .1s"></span>
        </div>
    </div>

    <div class="mt-4 flex rounded-xl bg-slate-100 p-1 dark:bg-slate-800">
        @foreach ([0, 1, 2, 3, 4] as $i)
            <span class="ip-skel mx-0.5 h-7 flex-1 rounded-lg" style="animation-delay: {{ $i * 0.05 }}s"></span>
        @endforeach
    </div>

    <span class="ip-skel mt-3 block h-11 rounded-2xl" style="animation-delay: .3s"></span>

    <div class="mt-4 space-y-2">
        @foreach ([0, 1, 2, 3] as $i)
            <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-2.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <span class="ip-skel w-5 shrink-0 text-center" style="animation-delay: {{ 0.36 + $i * 0.08 }}s">&nbsp;</span>
                <span class="ip-skel size-11 shrink-0 rounded-xl" style="animation-delay: {{ 0.4 + $i * 0.08 }}s"></span>
                <div class="min-w-0 flex-1 space-y-1.5">
                    <span class="ip-skel block h-3 w-36 rounded-full" style="animation-delay: {{ 0.44 + $i * 0.08 }}s"></span>
                    <span class="ip-skel block h-2.5 w-24 rounded-full" style="animation-delay: {{ 0.48 + $i * 0.08 }}s"></span>
                </div>
                <span class="ip-skel h-7 w-16 shrink-0 rounded-xl" style="animation-delay: {{ 0.52 + $i * 0.08 }}s"></span>
            </div>
        @endforeach
    </div>
</div>
