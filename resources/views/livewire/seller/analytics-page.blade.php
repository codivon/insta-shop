{{-- Seller — «تحلیل و رشد فروشگاه» (v0.56.0): the seller's OWN funnel
     self-analysis (port of the admin growth philosophy): بازدید فروشگاه ←
     بازدید محصولات ← سفارش ← پرداخت‌شده + مقایسهٔ دورهٔ قبل + نکات رشد.
     Window tabs re-run the cached queries via wire:click. --}}
<div class="ip-fade-up">
    {{-- ───────── Sticky page header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/90">
        <div class="flex items-center justify-between px-4 py-3">
            <div class="flex items-center gap-2.5">
                <a href="{{ route('seller.profile') }}" wire:navigate
                   class="grid size-10 shrink-0 place-items-center rounded-xl text-slate-500 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بازگشت">
                    <x-icon name="arrow-right" class="size-5" />
                </a>
                <span class="grid size-10 place-items-center rounded-2xl bg-gradient-to-br from-primary-500 to-primary-700 text-white shadow-lg shadow-primary-600/30">
                    <x-icon name="trending-up" class="size-5" />
                </span>
                <div>
                    <div class="text-sm font-extrabold leading-5">تحلیل و رشد فروشگاه</div>
                    <div class="text-[11px] text-slate-400">بازدید ← محصول ← سفارش، مثل قیف جذب</div>
                </div>
            </div>
            <div class="flex items-center gap-1">
                <x-seller-notif-bell />
            </div>
        </div>
    </div>

    <div class="px-4 pt-4 pb-8">

        {{-- ── window tabs ── --}}
        <div class="flex gap-1 rounded-2xl border border-slate-200 bg-slate-100 p-1 dark:border-slate-800 dark:bg-slate-900" role="tablist" aria-label="بازهٔ تحلیل">
            @foreach ([7 => '۷ روز', 30 => '۳۰ روز', 90 => '۹۰ روز'] as $d => $label)
                <button type="button" wire:click="$set('window', '{{ $d }}')" role="tab" aria-selected="{{ $days === $d }}"
                        class="flex-1 rounded-xl py-2 text-[11px] font-extrabold transition {{ $days === $d ? 'bg-white text-primary-600 shadow-sm dark:bg-slate-800 dark:text-primary-400' : 'text-slate-500 dark:text-slate-400' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- ── conversion hero card ── --}}
        <div class="mt-3 overflow-hidden rounded-2xl p-[1.5px]" style="background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D));">
            <div class="rounded-[calc(1rem-1px)] bg-white p-4 dark:bg-slate-900">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[10px] font-black text-slate-400">نرخ تبدیل بازدید به خرید</p>
                        <p class="mt-1 text-2xl font-black leading-8">
                            {{ $conversion !== null ? \App\Support\Fmt::fa($conversion).'٪' : '—' }}
                        </p>
                        <p class="mt-0.5 text-[10px] font-bold text-slate-400">{{ $windowLabel }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-center">
                        <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/60">
                            <p class="text-[9px] font-bold text-slate-400">فروش موفق</p>
                            <p class="mt-0.5 text-xs font-black">{{ \App\Support\Fmt::money($revenue) }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/60">
                            <p class="text-[9px] font-bold text-slate-400">میانگین سبد</p>
                            <p class="mt-0.5 text-xs font-black">{{ $abv !== null ? \App\Support\Fmt::money($abv) : '—' }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/60">
                            <p class="text-[9px] font-bold text-slate-400">خریدار</p>
                            <p class="mt-0.5 text-xs font-black">{{ \App\Support\Fmt::fa($buyers) }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/60">
                            <p class="text-[9px] font-bold text-slate-400">سفارش موفق</p>
                            <p class="mt-0.5 text-xs font-black">{{ \App\Support\Fmt::fa($funnel[3]['count'] ?? 0) }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── funnel bars ── --}}
        <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <h3 class="text-xs font-extrabold">قیف فروش شما — کجا مشتری از دست می‌رود؟</h3>
                <span class="text-[10px] font-bold text-slate-400">{{ $windowLabel }}</span>
            </div>

            <div class="mt-4 space-y-3">
                @foreach ($funnel as $i => $step)
                    <div>
                        <div class="flex items-center justify-between text-[11px] font-bold">
                            <span class="flex items-center gap-1.5">
                                <span class="grid size-6 place-items-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-950/60 dark:text-primary-300">
                                    <x-icon name="{{ $step['icon'] }}" class="size-3" />
                                </span>
                                {{ $step['label'] }}
                            </span>
                            <span class="flex items-center gap-2">
                                <span class="font-black">{{ \App\Support\Fmt::fa($step['count']) }}</span>
                                @if ($loop->index > 0)
                                    <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[9px] font-black text-slate-500 dark:bg-slate-800 dark:text-slate-400" title="نسبت به مرحلهٔ قبل">
                                        {{ $step['stepPct'] !== null ? \App\Support\Fmt::fa($step['stepPct']).'٪' : '—' }}
                                    </span>
                                @endif
                            </span>
                        </div>
                        <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div class="h-full rounded-full transition-all duration-500"
                                 style="width: {{ $step['barPct'] }}%; background-image: var(--ip-gradient, linear-gradient(90deg,#6D28D9,#E83EAA,#FF873D));"></div>
                        </div>
                        <p class="mt-1 text-[9.5px] leading-4 text-slate-400">{{ $step['hint'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- ── period comparison ── --}}
        <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h3 class="text-xs font-extrabold">مقایسه با {{ \App\Support\Fmt::fa($days) }} روز قبل</h3>
            <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-5">
                @foreach ($comparison as $row)
                    @php $up = $row['delta'] < 0; // RTL: previous − current, negative = growth @endphp
                    <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-2.5 text-center dark:border-slate-800 dark:bg-slate-800/40">
                        <p class="text-[9px] font-bold text-slate-400">{{ $row['label'] }}</p>
                        <p class="mt-1 text-xs font-black">{{ $row['key'] === 'revenue' ? \App\Support\Fmt::money($row['current']) : \App\Support\Fmt::fa($row['current']) }}</p>
                        @if ($row['previous'] > 0 || $row['current'] > 0)
                            <p class="mt-1 flex items-center justify-center gap-0.5 text-[9px] font-black {{ $up ? 'text-emerald-600 dark:text-emerald-400' : ($row['delta'] > 0 ? 'text-rose-500' : 'text-slate-400') }}">
                                <x-icon name="{{ $up ? 'arrow-up' : ($row['delta'] > 0 ? 'arrow-down' : 'minus') }}" class="size-3" />
                                {{ $row['previous'] > 0 ? \App\Support\Fmt::fa(abs((int) round(($row['delta']) * 100 / max(1, $row['previous'])))).'٪' : 'جدید' }}
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{-- ── top viewed products ── --}}
        <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <h3 class="text-xs font-extrabold">پربازدیدترین محصولات {{ $windowLabel }}</h3>
                <a href="{{ route('seller.reports.views') }}" wire:navigate
                   class="flex items-center gap-1 text-[10px] font-black text-primary-600 dark:text-primary-400">
                    گزارش کامل
                    <x-icon name="chevron-left" class="size-3" />
                </a>
            </div>
            @if ($topProducts->isEmpty())
                <p class="mt-4 rounded-xl border border-dashed border-slate-200 p-4 text-center text-[11px] font-bold text-slate-400 dark:border-slate-700">
                    در این بازه هنوز بازدید محصولی ثبت نشده است.
                </p>
            @else
                <ol class="mt-3 space-y-2">
                    @foreach ($topProducts as $i => $p)
                        <li class="flex items-center gap-2.5">
                            <span class="grid size-6 shrink-0 place-items-center rounded-lg text-[10px] font-black {{ $i === 0 ? 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                                {{ \App\Support\Fmt::fa($i + 1) }}
                            </span>
                            <span class="min-w-0 flex-1 truncate text-[11.5px] font-bold">{{ $p['name'] }}</span>
                            <span class="shrink-0 text-[10px] font-black text-slate-400">{{ \App\Support\Fmt::fa($p['views']) }} بازدید</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>

        {{-- ── growth hints ── --}}
        @if ($hints !== [])
            <div class="mt-4 space-y-2">
                <h3 class="text-xs font-extrabold">نکات رشد — چه کار کنم؟</h3>
                @foreach ($hints as $hint)
                    <div @class([
                        'flex items-start gap-2.5 rounded-2xl border p-3.5 text-[11px] font-bold leading-6',
                        'border-amber-300/70 bg-amber-50/70 text-amber-800 dark:border-amber-800/60 dark:bg-amber-950/30 dark:text-amber-300' => $hint['tone'] === 'amber',
                        'border-rose-300/70 bg-rose-50/70 text-rose-800 dark:border-rose-800/60 dark:bg-rose-950/30 dark:text-rose-300' => $hint['tone'] === 'rose',
                        'border-emerald-300/70 bg-emerald-50/70 text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-950/30 dark:text-emerald-300' => $hint['tone'] === 'emerald',
                        'border-sky-300/70 bg-sky-50/70 text-sky-800 dark:border-sky-800/60 dark:bg-sky-950/30 dark:text-sky-300' => $hint['tone'] === 'sky',
                    ])>
                        <x-icon name="{{ $hint['icon'] }}" class="mt-0.5 size-4 shrink-0" />
                        <span>{{ $hint['text'] }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- ── related links ── --}}
        <div class="mt-5 grid grid-cols-2 gap-2">
            <a href="{{ route('seller.reports') }}" wire:navigate
               class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-3.5 text-[11px] font-extrabold transition hover:border-primary-300 dark:border-slate-800 dark:bg-slate-900">
                گزارش‌ها و نمودارها
                <x-icon name="chevron-left" class="size-3.5 text-slate-400" />
            </a>
            <a href="{{ route('seller.reports.story-views') }}" wire:navigate
               class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-3.5 text-[11px] font-extrabold transition hover:border-primary-300 dark:border-slate-800 dark:bg-slate-900">
                بازدید استوری‌ها
                <x-icon name="chevron-left" class="size-3.5 text-slate-400" />
            </a>
        </div>
    </div>
</div>
