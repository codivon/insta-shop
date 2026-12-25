{{-- ═══════════════════ CALCULATOR (v0.53.0 — SEO magnet tool) ═══════════════════
     «محاسبه‌گر هزینه‌های مدیریت آنلاین شاپ»: the visitor enters monthly
     orders / minutes-per-order / hourly value and the tool shows how much
     time & money manual shop management really costs versus the cheapest
     active Mallona plan. Pure client-side vanilla JS (the landing bundle
     carries no Alpine), Persian digits, brand gradient numbers. Google-
     friendly: real semantic heading + FAQ-like note + anchored (#calculator). --}}
@php($faDigits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'])
@php($cheapestPlan = \App\Models\Plan::query()->where('is_active', true)->where('price', '>', 0)->orderBy('price')->first())
@php($planPrice = $cheapestPlan ? (int) $cheapestPlan->price : 0)
@php($planTitle = $cheapestPlan ? $cheapestPlan->title : 'پلن پایه')
@php($planMonthly = $cheapestPlan ? (int) round($planPrice / max(1, $cheapestPlan->duration_days) * 30) : 0)
<section id="calculator" class="relative scroll-mt-20 overflow-hidden bg-white dark:bg-slate-950">
    <div class="pointer-events-none absolute inset-0" aria-hidden="true">
        <div class="absolute -top-24 right-[6%] size-72 rounded-full bg-[#6D28D9]/10 blur-3xl dark:bg-[#6D28D9]/20"></div>
        <div class="absolute -bottom-24 left-[4%] size-72 rounded-full bg-[#E83EAA]/10 blur-3xl dark:bg-[#E83EAA]/15"></div>
    </div>

    <div class="relative mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:py-20">
        <div class="ip-reveal mx-auto max-w-2xl text-center">
            <span class="inline-flex items-center gap-2 rounded-full border border-primary-200 bg-primary-50 px-4 py-1.5 text-xs font-black tracking-widest text-primary-700 dark:border-primary-800 dark:bg-primary-950/50 dark:text-primary-300">
                <x-icon name="timer" class="size-3.5" />
                {{ $c['badge'] }}
            </span>
            <h2 class="mt-4 text-2xl font-black text-slate-900 dark:text-white sm:text-4xl">{{ $c['title'] }}</h2>
            <p class="mt-3 text-sm leading-7 text-slate-500 dark:text-slate-400">{{ $c['lead'] }}</p>
        </div>

        <div class="ip-reveal mt-10 grid gap-6 lg:grid-cols-5" x-data="null">
            {{-- inputs --}}
            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 lg:col-span-2">
                <div class="space-y-4">
                    <div>
                        <label for="calc-orders" class="mb-1.5 block text-xs font-extrabold text-slate-700 dark:text-slate-200">{{ $c['orders_label'] }}</label>
                        <input id="calc-orders" type="number" min="0" max="100000" value="{{ $c['orders_default'] }}"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-black outline-none transition focus:border-primary-400 focus:ring-2 focus:ring-primary-500/20 dark:border-slate-700 dark:bg-slate-800">
                    </div>
                    <div>
                        <label for="calc-minutes" class="mb-1.5 block text-xs font-extrabold text-slate-700 dark:text-slate-200">{{ $c['minutes_label'] }}</label>
                        <input id="calc-minutes" type="number" min="1" max="600" value="{{ $c['minutes_default'] }}"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-black outline-none transition focus:border-primary-400 focus:ring-2 focus:ring-primary-500/20 dark:border-slate-700 dark:bg-slate-800">
                    </div>
                    <div>
                        <label for="calc-hourly" class="mb-1.5 block text-xs font-extrabold text-slate-700 dark:text-slate-200">{{ $c['hourly_label'] }}</label>
                        <input id="calc-hourly" type="number" min="0" max="10000000" step="1000" value="{{ $c['hourly_default'] }}"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-black outline-none transition focus:border-primary-400 focus:ring-2 focus:ring-primary-500/20 dark:border-slate-700 dark:bg-slate-800">
                    </div>
                </div>
                <p class="mt-4 text-[10px] leading-5 text-slate-400">{{ $c['note'] }}</p>
            </div>

            {{-- results --}}
            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 lg:col-span-3">
                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="rounded-2xl bg-slate-50 p-4 text-center dark:bg-slate-800/60">
                        <p class="text-[10px] font-bold text-slate-400">{{ $c['hours_label'] }}</p>
                        <p id="calc-hours" class="mt-1 text-xl font-black text-slate-800 dark:text-white">{{ $c['hours_label'] === '' ? '' : '' }}۳۳</p>
                        <p class="mt-0.5 text-[10px] font-bold text-slate-400">ساعت</p>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-4 text-center dark:bg-slate-800/60">
                        <p class="text-[10px] font-bold text-slate-400">{{ $c['cost_label'] }}</p>
                        <p id="calc-cost" class="mt-1 text-xl font-black text-slate-800 dark:text-white">۴٬۰۰۰٬۰۰۰</p>
                        <p class="mt-0.5 text-[10px] font-bold text-slate-400">تومان در ماه</p>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-4 text-center dark:bg-slate-800/60">
                        <p class="text-[10px] font-bold text-slate-400">{{ $c['plan_label'] }}</p>
                        <p id="calc-plan" class="mt-1 text-xl font-black text-slate-800 dark:text-white">{{ \App\Support\Fmt::toFa(number_format($planMonthly)) }}</p>
                        <p class="mt-0.5 text-[10px] font-bold text-slate-400">تومان در ماه — «{{ $planTitle }}»</p>
                    </div>
                </div>

                <div class="mt-4 overflow-hidden rounded-2xl bg-gradient-to-l from-[#6D28D9] via-[#E83EAA] to-[#FF873D] p-[1.5px]">
                    <div class="rounded-[calc(1rem-1px)] bg-white px-5 py-4 text-center dark:bg-slate-900">
                        <p class="text-[10px] font-bold text-slate-400">{{ $c['save_label'] }}</p>
                        <p class="mt-1 flex flex-wrap items-baseline justify-center gap-x-4 gap-y-1">
                            <span class="text-base font-black text-slate-700 dark:text-slate-200"><span id="calc-save-hours">۳۰</span> ساعت در ماه</span>
                            <span class="text-2xl font-black text-transparent bg-clip-text" style="background-image: linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D);"><span id="calc-save-money">۳٬۶۰۰٬۰۰۰</span> تومان</span>
                        </p>
                        <p id="calc-save-note" class="mt-1 text-[10px] font-bold text-slate-400">معادل وقت یک انسان تمام‌وقت برای مدیریت فروش شما آزاد می‌شود</p>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap justify-center gap-3">
                    <a href="{{ $c['cta1_href'] }}"
                       class="inline-flex items-center gap-2 rounded-xl px-5 py-2.5 text-sm font-black text-white shadow-lg shadow-primary-600/25 transition hover:-translate-y-0.5"
                       style="background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D));">
                        <x-icon name="zap" class="size-4" />
                        {{ $c['cta1_label'] }}
                    </a>
                    <a href="{{ $c['cta2_href'] }}"
                       class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-700 dark:text-slate-300">
                        {{ $c['cta2_label'] }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function () {
        var fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        function toFa(str) {
            return String(str).replace(/\d/g, function (d) { return fa[+d]; });
        }
        function group(n) {
            n = Math.max(0, Math.round(n));
            return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '٬');
        }
        var orders = document.getElementById('calc-orders');
        var minutes = document.getElementById('calc-minutes');
        var hourly = document.getElementById('calc-hourly');
        var planMonthly = {{ (int) $planMonthly }};

        function recalc() {
            var o = Math.max(0, parseInt(orders.value, 10) || 0);
            var m = Math.max(0, parseInt(minutes.value, 10) || 0);
            var h = Math.max(0, parseInt(hourly.value, 10) || 0);

            var hours = (o * m) / 60;
            var cost = hours * h;
            var saveHours = hours;                    // Mallona handles order management
            var saveMoney = Math.max(0, cost - planMonthly);

            document.getElementById('calc-hours').textContent = toFa(group(hours));
            document.getElementById('calc-cost').textContent = toFa(group(cost));
            document.getElementById('calc-save-hours').textContent = toFa(group(saveHours));
            document.getElementById('calc-save-money').textContent = toFa(group(saveMoney));
            document.getElementById('calc-save-note').textContent =
                (saveMoney > 0)
                    ? 'معادل وقت یک انسان تمام‌وقت برای مدیریت فروش شما آزاد می‌شود'
                    : 'با این حجم سفارش، اشتراک مالونا تقریباً از هزینهٔ زمانی شما جلوتر است — ارزش وقت خودتان را هم وارد کنید';
        }

        ['input', 'change'].forEach(function (evt) {
            orders.addEventListener(evt, recalc);
            minutes.addEventListener(evt, recalc);
            hourly.addEventListener(evt, recalc);
        });

        recalc();
    })();
    </script>
</section>
