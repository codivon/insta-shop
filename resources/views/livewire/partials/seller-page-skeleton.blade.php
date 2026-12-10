{{-- ═══════════════════════════════════════════════════════════════════════════
  اسکلت لحظه‌ای صفحات اپ فروشنده (Livewire #[Lazy] placeholder).
  پوستهٔ ثابت صفحه (هدر چسبان + بلوک‌ها) بلافاصله بعد از باز کردن صفحه نشان
  داده می‌شود؛ دادهٔ واقعی در پس‌زمینه از سرور گرفته و جای این اسکلت می‌نشیند.
  — «موارد ثابت لحظه‌ای لود شوند، اطلاعات بعد از بارگذاری صفحه» —
════════════════════════════════════════════════════════════════════════════ --}}
<div class="ip-fade-up" aria-hidden="true">
    {{-- ── هدر چسبان صفحه (شکل هدر همهٔ صفحات اپ) ── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 px-4 py-3 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/90">
        <div class="flex items-center gap-2.5">
            <span class="ip-skel size-10 shrink-0 rounded-2xl"></span>
            <span class="min-w-0 flex-1 space-y-2">
                <span class="ip-skel block h-3.5 w-28 rounded-full"></span>
                <span class="ip-skel block h-2.5 w-40 rounded-full"></span>
            </span>
            <span class="ip-skel size-10 shrink-0 rounded-full"></span>
            <span class="ip-skel size-10 shrink-0 rounded-full"></span>
        </div>
    </div>

    <div class="px-4 pt-4">
        {{-- ردیف آمار/چیپ‌ها --}}
        <div class="grid grid-cols-3 gap-2">
            @foreach ([0, 1, 2] as $i)
                <span class="ip-skel h-16 rounded-2xl" style="animation-delay: {{ $i * 0.1 }}s"></span>
            @endforeach
        </div>

        {{-- نوار جستجو/فیلتر --}}
        <span class="ip-skel mt-3 block h-11 rounded-2xl" style="animation-delay: .15s"></span>

        {{-- کارت‌های فهرست --}}
        <div class="mt-3 space-y-3">
            @foreach (range(1, 4) as $i)
                <span class="ip-skel block h-20 rounded-2xl" style="animation-delay: {{ 0.2 + $i * 0.08 }}s"></span>
            @endforeach
        </div>
    </div>
</div>
