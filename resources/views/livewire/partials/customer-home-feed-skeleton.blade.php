{{-- اسکلت فید محصول خانهٔ مشتری — placeholder فرزند Lazy یعنی HomeFeed.
     تیتر فید + شبکهٔ ۲ ستونه از کارت‌های محصول؛ کارت دقیقاً هم‌اندازهٔ کارت
     واقعی است (عکس h-32 + نام دوخطی + فروشگاه + ردیف قیمت/دکمه‌ها). --}}
<div aria-hidden="true">
    {{-- تیتر «محصولات» + شمارش + سلکت مرتب‌سازی — هم‌ارتفاع ردیف واقعی --}}
    <div class="mt-6 flex items-center justify-between gap-2">
        <span class="ip-skel h-4 w-20 rounded-full" style="animation-delay: 0s"></span>
        <div class="flex items-center gap-2">
            <span class="ip-skel h-3 w-16 rounded-full" style="animation-delay: 0.04s"></span>
            <span class="ip-skel h-8 w-20 rounded-xl" style="animation-delay: 0.08s"></span>
        </div>
    </div>

    {{-- شبکهٔ کارت‌ها — ۴ کارت (دو ردیف ۲ ستونه) --}}
    <div class="mt-3 grid grid-cols-2 gap-3">
        @foreach ([0, 1, 2, 3] as $i)
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                <span class="ip-skel block h-32 w-full" style="animation-delay: {{ 0.12 + $i * 0.08 }}s"></span>
                <div class="space-y-1.5 p-2.5">
                    <span class="ip-skel block h-3.5 w-11/12 rounded-full" style="animation-delay: {{ 0.16 + $i * 0.08 }}s"></span>
                    <span class="ip-skel block h-2.5 w-20 rounded-full" style="animation-delay: {{ 0.2 + $i * 0.08 }}s"></span>
                    <div class="flex items-end justify-between pt-1">
                        <span class="ip-skel block h-4 w-16 rounded-full" style="animation-delay: {{ 0.24 + $i * 0.08 }}s"></span>
                        <div class="flex items-center gap-1.5">
                            <span class="ip-skel size-7 rounded-lg" style="animation-delay: {{ 0.28 + $i * 0.08 }}s"></span>
                            <span class="ip-skel size-7 rounded-lg" style="animation-delay: {{ 0.32 + $i * 0.08 }}s"></span>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
