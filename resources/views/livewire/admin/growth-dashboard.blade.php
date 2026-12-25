<div class="ip-fade-up space-y-6">

    {{-- ── header ── --}}
    <div class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <h2 class="flex items-center gap-2 text-xl font-extrabold sm:text-2xl">
                <x-icon name="trending-up" class="size-6 text-primary-600 dark:text-primary-400" />
                رشد و قیف جذب فروشنده
            </h2>
            <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-400">
                قیف «بازدید ← کلیک ← ثبت‌نام ← فروشگاه ← محصول ← سفارش» + نگهداشت و دورهٔ معرفی
            </p>
        </div>
        <div class="flex gap-1.5 rounded-xl bg-slate-100 p-1 dark:bg-slate-800" role="group" aria-label="بازهٔ قیف">
            @foreach ([['key' => '30', 'label' => '۳۰ روز'], ['key' => '90', 'label' => '۹۰ روز'], ['key' => '360', 'label' => 'یک سال'], ['key' => 'all', 'label' => 'همه']] as $w)
                <button type="button" wire:click="$set('window', '{{ $w['key'] }}')"
                        class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $window === $w['key']
                            ? 'bg-white text-primary-600 shadow-sm dark:bg-slate-900 dark:text-primary-400'
                            : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300' }}">
                    {{ $w['label'] }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- ── funnel bars ── --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-slate-700 dark:text-slate-200">قیف جذب فروشنده — {{ $windowLabel }}</h3>
            <span class="text-[10px] font-bold text-slate-400">بازدید یکتا در هر مرحله</span>
        </div>

        <div class="space-y-3">
            @foreach ($funnel as $i => $step)
                <div class="flex items-center gap-3">
                    <span class="grid size-7 shrink-0 place-items-center rounded-lg bg-slate-100 text-[11px] font-black text-slate-500 dark:bg-slate-800 dark:text-slate-400">{{ \App\Support\Fmt::fa($i + 1) }}</span>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="truncate text-xs font-bold text-slate-600 dark:text-slate-300">{{ $step['label'] }}</span>
                            <span class="flex shrink-0 items-baseline gap-2">
                                <span class="text-sm font-black text-slate-800 dark:text-slate-100">{{ \App\Support\Fmt::fa($step['count']) }}</span>
                                @if ($step['stepPct'] !== null)
                                    <span class="text-[10px] font-bold {{ $step['stepPct'] >= 50 ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">{{ \App\Support\Fmt::fa($step['stepPct']) }}٪ قبلی</span>
                                @endif
                            </span>
                        </div>

                        <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div class="h-full rounded-full transition-all duration-500"
                                 style="width: {{ $step['barPct'] }}%; background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D));"></div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <p class="mt-4 rounded-xl bg-slate-50 px-3.5 py-2.5 text-[11px] leading-6 text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
            <b class="text-slate-600 dark:text-slate-300">خواندن قیف:</b>
            افت شدید بین «بازدید» و «کلیک» یعنی مشکل از <b>تبلیغات/پیام صفحه</b> است؛
            افت بین «ثبت‌نام» و «محصول» یعنی مشکل از <b>تجربهٔ کاربری و ارزش محصول</b> است — دقیقاً همان چیزی که نشان می‌دهد کجا را باید اصلاح کرد.
        </p>
    </div>

    {{-- ── status cards ── --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[10px] font-bold text-slate-400">نگهداشت ۳۰ روزه</p>
            <p class="mt-1 text-2xl font-black text-emerald-600 dark:text-emerald-400">
                {{ $retentionPct !== null ? \App\Support\Fmt::fa($retentionPct).'٪' : '—' }}
            </p>
            <p class="mt-1 text-[10.5px] leading-5 text-slate-400">{{ \App\Support\Fmt::fa($retained)}}
                از {{ \App\Support\Fmt::fa($eligibleSellers) }} فروشندهٔ ماه‌گذشته، در ۳۰ روز اخیر وارد پنل شده‌اند</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[10px] font-bold text-slate-400">دورهٔ معرفی مالونا</p>
            <p class="mt-1 text-2xl font-black text-primary-600 dark:text-primary-400">
                {{ \App\Support\Fmt::fa($introGranted) }}<span class="text-sm font-bold text-slate-400">/{{ \App\Support\Fmt::fa($introSlots) }}</span>
            </p>
            <p class="mt-1 text-[10.5px] leading-5 text-slate-400">
                {{ $introEnabled ? 'فعال — سهمیهٔ «۹۰ روز رایگان برای اولین فروشگاه‌ها»' : 'خاموش — از تنظیمات فروشگاه‌ها روشن کنید' }}
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[10px] font-bold text-slate-400">دورهٔ آزمایشی</p>
            <p class="mt-1 text-2xl font-black text-fuchsia-600 dark:text-fuchsia-400">{{ \App\Support\Fmt::fa($trialGranted) }}</p>
            <p class="mt-1 text-[10.5px] leading-5 text-slate-400">اعطاشده در کل · {{ \App\Support\Fmt::fa($trialActive) }} دورهٔ فعال الان</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[10px] font-bold text-slate-400">فروشندگان وفادار</p>
            <p class="mt-1 text-2xl font-black text-orange-600 dark:text-orange-400">{{ \App\Support\Fmt::fa($loyalSellers) }}</p>
            <p class="mt-1 text-[10.5px] leading-5 text-slate-400">حداقل دو تمدید واقعی از کیف پول — مشمول تخفیف وفاداری</p>
        </div>
    </div>
</div>
