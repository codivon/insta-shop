{{-- اسکلت گرید «استوری‌های من» — placeholder فرزند #[Lazy] یعنی
     StoriesList. هم‌اندازهٔ کارت‌های واقعی (پیش‌نمایش ۴:۵ + بدنه) است تا
     صفحه هنگام جایگزینی نپرد. --}}
<div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4" aria-hidden="true">
    @foreach (range(1, 4) as $i)
        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <span class="ip-skel block aspect-[4/5] w-full" style="animation-delay: {{ ($i - 1) * 0.08 }}s"></span>
            <div class="space-y-2 p-2.5">
                <span class="ip-skel block h-4 w-3/4 rounded-full" style="animation-delay: {{ 0.08 + ($i - 1) * 0.08 }}s"></span>
                <div class="flex items-center gap-1.5">
                    <span class="ip-skel h-6 flex-1 rounded-xl" style="animation-delay: {{ 0.16 + ($i - 1) * 0.08 }}s"></span>
                    <span class="ip-skel size-7 rounded-xl" style="animation-delay: {{ 0.24 + ($i - 1) * 0.08 }}s"></span>
                </div>
            </div>
        </div>
    @endforeach
</div>
