{{-- اسکلت جزیره‌های نمایشی خانهٔ مشتری — placeholder فرزند Lazy یعنی HomeShowcase.
     دو جزیره روی صفحه: part="top" (بنر + نوار نردبان‌ها) و part="bottom"
     (پیشنهاد شگفت‌انگیز + بنرهای ۲×۲ + فروشگاه‌های فعال). هر شاخه دقیقاً
     هم‌اندازهٔ رندر واقعی‌اش ساخته شده تا صفحه هنگام جایگزینی نپرد.

     ⚠️ گاردِ «خط خالی بعد از دایرکتیو»: بین هر ‎@if/@elseif/@else و تگِ ریشه
     یک خط کامنت می‌نشیند (توضیح کامل در home-stats-skeleton) — وگرنه
     wire:id جزیره روی اولین فرزند می‌نشیند و «اسکلت شبح» می‌ماند. --}}
@if ($part === 'bottom')
    {{-- گاردِ ریشه: کامنتِ بین دایرکتیو و تگ ریشه --}}
    <div aria-hidden="true">
        {{-- نوار «پیشنهاد شگفت‌انگیز» — هم‌ارتفاع هدر گرادیانی واقعی --}}
        <div class="ip-skel mt-5 h-[42px] rounded-2xl" style="animation-delay: 0s"></div>

        {{-- اسکرولر کارت‌های تخفیف‌دار — کارت w-28 (عکس مربع + نام + قیمت) --}}
        <div class="scroll-slim mt-3 flex gap-2.5 overflow-hidden pb-1">
            @foreach ([0, 1, 2, 3, 4, 5] as $i)
                <div class="w-28 shrink-0 rounded-2xl border border-slate-200 bg-white p-2 dark:border-slate-800 dark:bg-slate-900">
                    <span class="ip-skel block aspect-square w-full rounded-xl" style="animation-delay: {{ 0.08 + $i * 0.06 }}s"></span>
                    <span class="ip-skel mt-1.5 block h-2.5 w-full rounded-full" style="animation-delay: {{ 0.14 + $i * 0.06 }}s"></span>
                    <span class="ip-skel mt-1 block h-2.5 w-12 rounded-full" style="animation-delay: {{ 0.2 + $i * 0.06 }}s"></span>
                </div>
            @endforeach
        </div>

        {{-- بنرهای مدیریتی ۲×۲ — هم‌نسبت با رندر واقعی --}}
        <div class="mt-5 grid grid-cols-2 gap-2.5">
            @foreach ([0, 1, 2, 3] as $i)
                <span class="ip-skel block aspect-[4/3] w-full rounded-2xl" style="animation-delay: {{ 0.36 + $i * 0.08 }}s"></span>
            @endforeach
        </div>

        {{-- تیتر «فروشگاه‌های فعال» + شمارش --}}
        <div class="mt-6 flex items-center justify-between">
            <span class="ip-skel h-4 w-28 rounded-full" style="animation-delay: 0.52s"></span>
            <span class="ip-skel h-3 w-16 rounded-full" style="animation-delay: 0.56s"></span>
        </div>

        {{-- کارت‌های اسپات‌لایت — کارت واقعی w-60 با ردیف لوگو + ۳ بند‌انگشتی --}}
        <div class="mt-3 flex gap-3 overflow-hidden pb-1">
            @foreach ([0, 1, 2] as $i)
                <div class="w-60 shrink-0 rounded-2xl border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center gap-2.5">
                        <span class="ip-skel size-10 shrink-0 rounded-full" style="animation-delay: {{ 0.6 + $i * 0.08 }}s"></span>
                        <div class="flex-1">
                            <span class="ip-skel block h-2.5 w-24 rounded-full" style="animation-delay: {{ 0.64 + $i * 0.08 }}s"></span>
                            <span class="ip-skel mt-1 block h-2 w-16 rounded-full" style="animation-delay: {{ 0.68 + $i * 0.08 }}s"></span>
                        </div>
                    </div>
                    <div class="mt-2.5 flex gap-1.5">
                        @foreach ([0, 1, 2] as $j)
                            <span class="ip-skel block aspect-square flex-1 rounded-lg" style="animation-delay: {{ 0.72 + $i * 0.08 + $j * 0.03 }}s"></span>
                        @endforeach
                    </div>
                    <div class="mt-2.5 flex items-center justify-between">
                        <span class="ip-skel h-2 w-12 rounded-full" style="animation-delay: {{ 0.76 + $i * 0.08 }}s"></span>
                        <span class="ip-skel h-2 w-14 rounded-full" style="animation-delay: {{ 0.8 + $i * 0.08 }}s"></span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@else
    {{-- گاردِ ریشه: کامنتِ بین دایرکتیو و تگ ریشه --}}
    <div aria-hidden="true">
        {{-- اسلایدر بنر / بنر پیش‌فرض — هم‌نسبت aspect-[12/5] با رندر واقعی --}}
        <div class="ip-skel aspect-[12/5] w-full rounded-2xl" style="animation-delay: 0s"></div>

        {{-- نوار «نردبان‌ها» — هدر + اسکرولر کارت‌های w-28 --}}
        <div class="mt-5 overflow-hidden rounded-2xl border border-orange-200 bg-gradient-to-l from-orange-50 to-amber-50/50 dark:border-orange-900/60 dark:from-orange-950/20 dark:to-amber-950/10">
            <div class="flex items-center justify-between px-3.5 pt-2.5">
                <span class="ip-skel h-4 w-20 rounded-full" style="animation-delay: 0.08s"></span>
                <span class="ip-skel h-2.5 w-24 rounded-full" style="animation-delay: 0.12s"></span>
            </div>
            <div class="flex gap-2.5 overflow-hidden p-2.5">
                @foreach ([0, 1, 2, 3, 4, 5] as $i)
                    <div class="w-28 shrink-0 rounded-xl border border-orange-200/70 bg-white p-1.5 dark:border-orange-900/50 dark:bg-slate-900">
                        <span class="ip-skel block aspect-square w-full rounded-lg" style="animation-delay: {{ 0.16 + $i * 0.06 }}s"></span>
                        <span class="ip-skel mt-1.5 block h-2.5 w-full rounded-full" style="animation-delay: {{ 0.22 + $i * 0.06 }}s"></span>
                        <span class="ip-skel mt-1 block h-2.5 w-10 rounded-full" style="animation-delay: {{ 0.28 + $i * 0.06 }}s"></span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif
