{{-- اسکلت ناحیهٔ دادهٔ «بازدید استوری‌ها» — placeholder فرزند #[Lazy]
     یعنی StoryViewsList. هم‌اندازهٔ رندر واقعی (۴ کاشی خلاصه + کارت نمودار
     + ردیف‌های فهرست) است تا صفحه هنگام جایگزینی نپرد. --}}
<div aria-hidden="true">
    <div class="grid grid-cols-4 gap-2">
        @foreach ([0, 1, 2, 3] as $i)
            <span class="ip-skel h-[92px] rounded-2xl" style="animation-delay: {{ $i * 0.08 }}s"></span>
        @endforeach
    </div>

    <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between gap-2">
            <span class="ip-skel h-4 w-28 rounded-full" style="animation-delay: .3s"></span>
            <span class="ip-skel h-3 w-24 rounded-full" style="animation-delay: .36s"></span>
        </div>
        <div class="mt-4 flex h-36 items-end gap-1.5">
            @foreach ([60, 35, 80, 45, 70, 30, 55, 90, 40, 65, 25, 75, 50, 85] as $j => $h)
                <span class="ip-skel w-full max-w-9 rounded-t-md" style="height: {{ $h }}%; animation-delay: {{ 0.4 + $j * 0.03 }}s"></span>
            @endforeach
        </div>
    </div>

    <div class="mt-4 space-y-2">
        @foreach (range(1, 3) as $i)
            <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <span class="ip-skel h-16 w-12 shrink-0 rounded-xl" style="animation-delay: {{ 0.5 + ($i - 1) * 0.08 }}s"></span>
                <div class="min-w-0 flex-1 space-y-2">
                    <span class="ip-skel block h-4 w-36 rounded-full" style="animation-delay: {{ 0.56 + ($i - 1) * 0.08 }}s"></span>
                    <span class="ip-skel block h-3 w-24 rounded-full" style="animation-delay: {{ 0.62 + ($i - 1) * 0.08 }}s"></span>
                </div>
            </div>
        @endforeach
    </div>
</div>
