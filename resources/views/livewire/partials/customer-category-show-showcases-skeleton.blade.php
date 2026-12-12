{{-- اسکلت نمایش‌های صفحهٔ دسته‌بندی — placeholder فرزند Lazy یعنی
     CategoryShowShowcases: دو بخش «پرفروش‌ترین‌ها» + «جدیدترین‌ها»، هر کدام
     شبکهٔ ۲ ستونه از کارت‌های product-mini-card (عکس h-32 + نام + فروشگاه +
     ردیف قیمت/قلب) — دقیقاً هم‌اندازهٔ رندر واقعی. --}}
<div aria-hidden="true">
    @foreach ([0, 1] as $section)
        <div class="{{ $section === 0 ? 'mt-5' : 'mt-6' }} flex items-center justify-between">
            <span class="ip-skel h-4 w-28 rounded-full" style="animation-delay: {{ $section * 0.24 }}s"></span>
        </div>
        <div class="mt-3 grid grid-cols-2 gap-3">
            @foreach ([0, 1, 2, 3] as $i)
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                    <span class="ip-skel block h-32 w-full" style="animation-delay: {{ 0.04 + $section * 0.24 + $i * 0.08 }}s"></span>
                    <div class="space-y-1.5 p-2.5">
                        <span class="ip-skel block h-3.5 w-11/12 rounded-full" style="animation-delay: {{ 0.08 + $section * 0.24 + $i * 0.08 }}s"></span>
                        <span class="ip-skel block h-2.5 w-20 rounded-full" style="animation-delay: {{ 0.12 + $section * 0.24 + $i * 0.08 }}s"></span>
                        <div class="flex items-end justify-between pt-1">
                            <span class="ip-skel block h-4 w-16 rounded-full" style="animation-delay: {{ 0.16 + $section * 0.24 + $i * 0.08 }}s"></span>
                            <span class="ip-skel size-7 rounded-lg" style="animation-delay: {{ 0.2 + $section * 0.24 + $i * 0.08 }}s"></span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</div>
