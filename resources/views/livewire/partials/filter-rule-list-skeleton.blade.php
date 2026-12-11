{{-- اسکلت فهرست فیلترهای فروشگاه — placeholder فرزند #[Lazy] یعنی
     FilterRuleList. دقیقاً هم‌اندازهٔ کارت‌های واقعی فیلتر است تا صفحه
     هنگام جایگزینی نپرد. --}}
<div class="mt-4 space-y-3" aria-hidden="true">
    @foreach (range(1, 3) as $i)
        <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-start gap-3">
                <span class="ip-skel size-11 shrink-0 rounded-xl" style="animation-delay: {{ ($i - 1) * 0.08 }}s"></span>
                <div class="min-w-0 flex-1 space-y-2">
                    <span class="ip-skel block h-4 w-36 rounded-full" style="animation-delay: {{ 0.08 + ($i - 1) * 0.08 }}s"></span>
                    <span class="ip-skel block h-3.5 w-44 rounded-full" style="animation-delay: {{ 0.16 + ($i - 1) * 0.08 }}s"></span>
                </div>
                <span class="ip-skel size-9 shrink-0 rounded-xl" style="animation-delay: {{ 0.24 + ($i - 1) * 0.08 }}s"></span>
            </div>
        </div>
    @endforeach
</div>
