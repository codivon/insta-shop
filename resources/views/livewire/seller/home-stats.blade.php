{{-- بخش داده‌ای خانهٔ فروشنده — رندر فرزند Lazy یعنی App\Livewire\Seller\HomeStats
     پس از لود صفحه؛ خودِ خانه (هدر، سلام، راه‌اندازی فروشگاه، دسترسی سریع)
     لحظه‌ای رندر می‌شود. دو جزیره از همین کامپوننت روی صفحه نشسته‌اند:
     part="boxes" → سه باکس آمار داخل کارت سلام، part="chart" → نمودار فروش. --}}
@if ($part === 'chart')
    {{-- ── نمودار فروش با فیلتر روزانه/ماهانه/سالانه + بازه تاریخی شمسی ── --}}
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between gap-2">
            <h3 class="flex items-center gap-2 text-xs font-extrabold">
                <span class="grid size-7 place-items-center rounded-xl bg-primary-100 text-primary-600 dark:bg-primary-950 dark:text-primary-400"><x-icon name="chart" class="size-3.5" /></span>
                نمودار فروش
            </h3>
            <div class="flex rounded-xl bg-slate-100 p-1 dark:bg-slate-800" role="group" aria-label="بازه نمودار فروش">
                @foreach ([['key' => 'daily', 'label' => 'روزانه'], ['key' => 'monthly', 'label' => 'ماهانه'], ['key' => 'yearly', 'label' => 'سالانه']] as $mode)
                    <button type="button" wire:click="setChartMode('{{ $mode['key'] }}')" wire:loading.attr="disabled" wire:target="setChartMode"
                            class="rounded-lg px-2.5 py-1 text-[10px] font-bold transition {{ $chartMode === $mode['key']
                                ? 'bg-white text-primary-600 shadow-sm dark:bg-slate-900 dark:text-primary-400'
                                : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300' }}">
                        {{ $mode['label'] }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- summary --}}
        <div class="mt-3 grid grid-cols-2 gap-2">
            <div class="rounded-2xl bg-gradient-to-l from-primary-600/10 to-primary-500/5 p-3 dark:from-primary-600/20 dark:to-primary-500/10">
                <p class="text-[9.5px] font-bold text-slate-400">فروش بازه انتخابی</p>
                <p class="mt-0.5 text-sm font-black text-primary-600 dark:text-primary-400">{{ \App\Support\Fmt::money($chartTotal) }}</p>
            </div>
            <div class="rounded-2xl bg-emerald-50 p-3 dark:bg-emerald-950/30">
                <p class="text-[9.5px] font-bold text-slate-400">سفارش‌های پرداخت‌شده</p>
                <p class="mt-0.5 text-sm font-black text-emerald-600 dark:text-emerald-400">{{ \App\Support\Fmt::fa($chartOrders) }} <span class="text-[9px] font-bold text-slate-400">سفارش</span></p>
            </div>
        </div>

        {{-- jalali range pickers --}}
        <div class="mt-3 grid grid-cols-2 gap-2">
            <div>
                <span class="mb-1 block text-[9.5px] font-bold text-slate-400">از تاریخ</span>
                <x-jdate-picker model="chartFrom" placeholder="از تاریخ" />
            </div>
            <div>
                <span class="mb-1 block text-[9.5px] font-bold text-slate-400">تا تاریخ</span>
                <x-jdate-picker model="chartTo" placeholder="تا تاریخ" />
            </div>
        </div>

        {{-- bars --}}
        <div class="scroll-slim mt-4 overflow-x-auto pb-1">
            {{-- w-max: see reports-page — without it the 12 monthly buckets
                 overflow the row with no scrollable region and the newest
                 bars stay clipped off-screen. --}}
            <div class="flex h-28 w-max min-w-full gap-1.5" dir="ltr">
                @forelse ($chart as $bar)
                    <div class="flex min-w-7 flex-1 flex-col items-center gap-1">
                        <div class="flex w-full flex-1 items-end">
                            <div class="w-full rounded-t-lg transition-all duration-300 {{ $bar['today'] ? 'bg-gradient-to-t from-primary-600 to-primary-400 shadow-md shadow-primary-600/30' : 'bg-primary-200/80 dark:bg-primary-900' }}"
                                 style="height: {{ max(6, (int) round($bar['value'] / max($chartMax, 1) * 100)) }}%"
                                 title="{{ $bar['label'] }}: {{ \App\Support\Fmt::money($bar['value']) }}"></div>
                        </div>
                        <span class="whitespace-nowrap text-[8.5px] font-bold {{ $bar['today'] ? 'text-primary-600 dark:text-primary-400' : 'text-slate-400' }}">{{ $bar['label'] }}</span>
                    </div>
                @empty
                    <div class="grid h-full w-full place-items-center">
                        <p class="text-[10px] font-bold text-slate-400">در این بازه فروشی ثبت نشده است.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@else
    {{-- mini stats (real data) — ۳ باکس محصول / منتشرشده / ناموجود داخل کارت سلام --}}
    <div class="relative mt-4 grid grid-cols-3 gap-2">
        @foreach ([
            ['icon' => 'package', 'value' => \App\Support\Fmt::fa($stats['total']),     'label' => 'محصول',   'href' => route('seller.shop')],
            ['icon' => 'eye',     'value' => \App\Support\Fmt::fa($stats['published']), 'label' => 'منتشرشده', 'href' => route('seller.shop')],
            ['icon' => 'alert', 'value' => \App\Support\Fmt::fa($stats['outOfStock']), 'label' => 'ناموجود', 'href' => route('seller.shop')],
        ] as $st)
            <a href="{{ $st['href'] }}" wire:navigate class="rounded-2xl bg-white/15 p-2.5 backdrop-blur transition hover:bg-white/25 active:scale-95">
                <x-icon name="{{ $st['icon'] }}" class="size-4 opacity-80" />
                <div class="mt-1 text-base font-extrabold">{{ $st['value'] }}</div>
                <div class="text-[10px] text-primary-100">{{ $st['label'] }}</div>
            </a>
        @endforeach
    </div>
@endif
