{{-- اسکلت بخش داده‌ای خانهٔ فروشنده — placeholder فرزند Lazy یعنی HomeStats.
     دو جزیره روی صفحه: part="boxes" (سه باکس آمار داخل کارت سلام) و
     part="chart" (کارت نمودار فروش). هر دو دقیقاً هم‌اندازهٔ رندر واقعی‌اند
     تا صفحه هنگام جایگزینی نپرد.

     ⚠️ گاردِ «خط خالی بعد از دایرکتیو»: هر تگِ ریشه باید تا حد امکان یک خط
     کامنت (یا خط خالی) بین خودش و ‎@if/@elseif/@else داشته باشد. Livewire هنگام
     رندر هر قالب لایووایر خروجی را با کامنت <!--[if BLOCK]><![endif]--> آغاز می‌کند و
     PHP هم newlineِ بلافاصله بعد از ‎<?php if ?> را می‌بلعد؛ اگر تگ ریشه بلافاصله
     بعد از دایرکتیو بنشیند، وسطِ خطِ همان کامنت رندر می‌شود و
     Utils::insertAttributesIntoHtmlRoot (که فقط تگِ بعد از newline را می‌یابد)
     wire:id/x-intersect را به‌جای ریشه، روی اولین فرزند می‌گذارد ⇒ خروجی مورف
     داخل اسکلت قدیمی رها می‌شود و «اسکلت شبح» می‌ماند (باگ E2E نسخهٔ 3c).
     الگوی سالم = همیشه یک کامنت بین دایرکتیو و تگ ریشه، مثل ProfileStats. --}}
@if ($part === 'chart')
    {{-- گارد ریشه: کامنتِ بین دایرکتیو و تگ ریشه — توضیح در هدر فایل. --}}
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900" aria-hidden="true">
        {{-- هدر کارت + دکمه‌های روزانه/ماهانه/سالانه --}}
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="ip-skel size-7 rounded-xl" style="animation-delay: 0s"></span>
                <span class="ip-skel h-3 w-20 rounded-full" style="animation-delay: .08s"></span>
            </div>
            <span class="ip-skel h-8 w-28 rounded-xl" style="animation-delay: .16s"></span>
        </div>

        {{-- summary: فروش بازه انتخابی + سفارش‌های پرداخت‌شده --}}
        <div class="mt-3 grid grid-cols-2 gap-2">
            @foreach ([0, 1] as $i)
                <div class="rounded-2xl bg-slate-100/70 p-3 dark:bg-slate-800/60">
                    <span class="ip-skel block h-2.5 w-20 rounded-full" style="animation-delay: {{ 0.24 + $i * 0.08 }}s"></span>
                    <span class="ip-skel mt-1.5 block h-5 w-24 rounded-full" style="animation-delay: {{ 0.32 + $i * 0.08 }}s"></span>
                </div>
            @endforeach
        </div>

        {{-- بازهٔ شمسی از/تا تاریخ --}}
        <div class="mt-3 grid grid-cols-2 gap-2">
            @foreach ([0, 1] as $i)
                <div>
                    <span class="ip-skel mb-1 block h-2.5 w-12 rounded-full" style="animation-delay: {{ 0.4 + $i * 0.08 }}s"></span>
                    <span class="ip-skel block h-[42px] rounded-xl" style="animation-delay: {{ 0.48 + $i * 0.08 }}s"></span>
                </div>
            @endforeach
        </div>

        {{-- bars — هم‌ارتفاع h-28 رندر واقعی --}}
        <div class="mt-4 flex h-28 items-end gap-1.5">
            @foreach ([45, 70, 30, 85, 55, 92, 40, 65, 35, 78, 50, 88] as $i => $height)
                <span class="ip-skel w-full flex-1 rounded-t-lg" style="height: {{ $height }}%; animation-delay: {{ 0.56 + $i * 0.04 }}s"></span>
            @endforeach
        </div>
    </div>
@else
    {{-- ۳ باکس شیشه‌ای داخل کارت سلام — هم‌اندازهٔ رندر واقعی --}}
    <div class="relative mt-4 grid grid-cols-3 gap-2" aria-hidden="true">
        @foreach ([0, 1, 2] as $i)
            <div class="rounded-2xl bg-white/15 p-2.5 backdrop-blur">
                <span class="ip-skel block size-4 rounded" style="animation-delay: {{ $i * 0.08 }}s"></span>
                <span class="ip-skel mt-1 block h-6 w-10 rounded-full" style="animation-delay: {{ 0.08 + $i * 0.08 }}s"></span>
                <span class="ip-skel mt-0.5 block h-2.5 w-12 rounded-full" style="animation-delay: {{ 0.16 + $i * 0.08 }}s"></span>
            </div>
        @endforeach
    </div>
@endif
