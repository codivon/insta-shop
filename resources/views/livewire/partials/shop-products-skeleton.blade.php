{{-- اسکلت ناحیهٔ محصولات «فروشگاه من» — placeholder فرزند #[Lazy] یعنی
     ShopProducts. هم‌اندازهٔ رندر واقعی است (نوار فیلترها + دو کارت محصول
     با همان ساختار کارت واقعی) تا صفحه هنگام جایگزینی نپرد. --}}
<div aria-hidden="true">
    {{-- filter bar (chips + segmented controls) — بالای کارت‌ها، زیر نوار جستجوی ثابت والد --}}
    <div class="-mx-4 bg-slate-50/95 px-4 pb-3 dark:bg-slate-950/95">
        <div class="flex gap-2 overflow-hidden">
            <span class="ip-skel h-8 w-24 shrink-0 rounded-full" style="animation-delay: 0s"></span>
            <span class="ip-skel h-8 w-28 shrink-0 rounded-full" style="animation-delay: 0.04s"></span>
            <span class="ip-skel h-8 w-20 shrink-0 rounded-full" style="animation-delay: 0.08s"></span>
        </div>
        <div class="mt-1.5 grid grid-cols-2 gap-2">
            <span class="ip-skel block h-11 rounded-xl" style="animation-delay: 0.12s"></span>
            <span class="ip-skel block h-11 rounded-xl" style="animation-delay: 0.16s"></span>
        </div>
    </div>

    {{-- product cards --}}
    <div class="mt-1 space-y-3">
        @foreach ([0, 1] as $i)
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex gap-3 p-3">
                    <span class="ip-skel size-20 shrink-0 rounded-xl" style="animation-delay: {{ 0.2 + $i * 0.08 }}s"></span>
                    <div class="flex-1 space-y-2 pt-1">
                        <span class="ip-skel block h-3 w-40 rounded-full" style="animation-delay: {{ 0.28 + $i * 0.08 }}s"></span>
                        <span class="ip-skel block h-2.5 w-28 rounded-full" style="animation-delay: {{ 0.36 + $i * 0.08 }}s"></span>
                        <span class="ip-skel block h-3.5 w-24 rounded-full" style="animation-delay: {{ 0.44 + $i * 0.08 }}s"></span>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-1 border-t border-slate-100 px-3 py-1.5 dark:border-slate-800">
                    <span class="ip-skel h-7 w-16 rounded-lg" style="animation-delay: {{ 0.52 + $i * 0.08 }}s"></span>
                    <span class="ip-skel h-7 w-16 rounded-lg" style="animation-delay: {{ 0.6 + $i * 0.08 }}s"></span>
                    <span class="ip-skel h-7 w-16 rounded-lg" style="animation-delay: {{ 0.68 + $i * 0.08 }}s"></span>
                </div>
            </div>
        @endforeach
    </div>
</div>
