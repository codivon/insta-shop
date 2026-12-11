{{-- اسکلت پنل نردبان — placeholder فرزند #[Lazy] یعنی BumpPanel.
     هم‌شکل رندر واقعی: کارت هیرو + کارت نردبان فروشگاه + نوار جستجو +
     ۳ ردیف نردبان‌شده، تا صفحه هنگام جایگزینی نپرد. --}}
<div aria-hidden="true">
    <div class="rounded-2xl bg-gradient-to-bl from-orange-600 via-orange-500 to-amber-400 p-5 shadow-xl shadow-orange-500/25">
        <span class="ip-skel block h-3.5 w-52 rounded-full bg-white/40"></span>
        <span class="ip-skel mt-2 block h-7 w-32 rounded-full bg-white/40"></span>
        <span class="ip-skel mt-2 block h-2.5 w-64 rounded-full bg-white/40"></span>
        <span class="ip-skel mt-4 block h-11 w-full rounded-2xl bg-white/40"></span>
    </div>

    <h2 class="mt-5 mb-2 flex items-center gap-2">
        <span class="ip-skel size-4 rounded-md"></span>
        <span class="ip-skel h-3.5 w-24 rounded-full"></span>
    </h2>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center gap-3 p-3.5">
            <span class="ip-skel size-12 shrink-0 rounded-2xl"></span>
            <div class="min-w-0 flex-1 space-y-2">
                <span class="ip-skel block h-3.5 w-36 rounded-full"></span>
                <span class="ip-skel block h-2.5 w-52 rounded-full"></span>
            </div>
        </div>
        <div class="border-t border-slate-100 px-3.5 py-2.5 dark:border-slate-800">
            <span class="ip-skel block h-10 w-full rounded-2xl"></span>
        </div>
    </div>

    <h2 class="mt-6 mb-2 flex items-center gap-2">
        <span class="ip-skel size-4 rounded-md"></span>
        <span class="ip-skel h-3.5 w-24 rounded-full"></span>
    </h2>

    <span class="ip-skel block h-11 w-full rounded-2xl"></span>

    <div class="mt-2">
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            @foreach ([0, 1, 2] as $i)
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-3.5 py-3 last:border-0 dark:border-slate-800">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span class="ip-skel size-9 shrink-0 rounded-xl" style="animation-delay: {{ $i * 0.1 }}s"></span>
                        <div class="min-w-0 space-y-1.5">
                            <span class="ip-skel block h-3 w-40 rounded-full" style="animation-delay: {{ 0.04 + $i * 0.1 }}s"></span>
                            <span class="ip-skel block h-2.5 w-56 rounded-full" style="animation-delay: {{ 0.08 + $i * 0.1 }}s"></span>
                        </div>
                    </div>
                    <span class="ip-skel h-5 w-20 shrink-0 rounded-full" style="animation-delay: {{ 0.12 + $i * 0.1 }}s"></span>
                </div>
            @endforeach
        </div>
    </div>
</div>
