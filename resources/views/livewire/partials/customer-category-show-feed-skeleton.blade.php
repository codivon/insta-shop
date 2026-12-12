{{-- اسکلت فید صفحهٔ دسته‌بندی — placeholder فرزند Lazy یعنی
     CategoryShowFeed: تیتر «همهٔ محصولات»/«نتایج جستجو» + شمارش +
     شبکهٔ ۲ ستونه از کارت‌های product-mini-card (عکس h-32 + نام + فروشگاه +
     ردیف قیمت/قلب) — دقیقاً هم‌اندازهٔ رندر واقعی. --}}
<div aria-hidden="true">
    <div class="mt-5 flex items-center justify-between">
        <span class="ip-skel h-4 w-36 rounded-full"></span>
        <span class="ip-skel h-3 w-16 rounded-full"></span>
    </div>
    <div class="mt-3 grid grid-cols-2 gap-3">
        @foreach (range(0, 5) as $i)
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                <span class="ip-skel block h-32 w-full" style="animation-delay: {{ 0.04 + $i * 0.08 }}s"></span>
                <div class="space-y-1.5 p-2.5">
                    <span class="ip-skel block h-3.5 w-11/12 rounded-full" style="animation-delay: {{ 0.08 + $i * 0.08 }}s"></span>
                    <span class="ip-skel block h-2.5 w-20 rounded-full" style="animation-delay: {{ 0.12 + $i * 0.08 }}s"></span>
                    <div class="flex items-end justify-between pt-1">
                        <span class="ip-skel block h-4 w-16 rounded-full" style="animation-delay: {{ 0.16 + $i * 0.08 }}s"></span>
                        <span class="ip-skel size-7 rounded-lg" style="animation-delay: {{ 0.2 + $i * 0.08 }}s"></span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-4 flex justify-center pb-2">
        <span class="ip-skel h-6 w-24 rounded-full"></span>
    </div>
</div>
