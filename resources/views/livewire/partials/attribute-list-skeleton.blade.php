{{-- اسکلت فهرست ویژگی‌های فروشگاه — placeholder فرزند #[Lazy] یعنی
     AttributeList. دقیقاً هم‌اندازهٔ کارت‌های واقعی (کارت + فرم افزودن
     مقدار) است تا صفحه هنگام جایگزینی نپرد. --}}
<div class="space-y-3" aria-hidden="true">
    @foreach (range(1, 3) as $i)
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between gap-2">
                <span class="ip-skel h-8 w-32 rounded-xl" style="animation-delay: {{ ($i - 1) * 0.08 }}s"></span>
                <span class="ip-skel size-9 rounded-xl" style="animation-delay: {{ ($i - 1) * 0.08 }}s"></span>
            </div>
            <span class="ip-skel mt-3 block h-6 w-40 rounded-full" style="animation-delay: {{ 0.08 + ($i - 1) * 0.08 }}s"></span>
            <span class="ip-skel mt-3 block h-10 rounded-xl" style="animation-delay: {{ 0.16 + ($i - 1) * 0.08 }}s"></span>
        </div>
    @endforeach
</div>
