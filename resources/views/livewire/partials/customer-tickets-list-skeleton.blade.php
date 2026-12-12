{{-- اسکلت فهرست تیکت‌های پشتیبانی مشتری — placeholder فرزند #[Lazy] یعنی
     Customer\Support\TicketsList. سه ردیف هم‌ارتفاع ردیف تیکت واقعی تا
     صفحه هنگام جایگزینی نپرد (عین الگوی اسکلت پنل فروشنده). --}}
<div class="mt-4 space-y-2" aria-hidden="true">
    @foreach ([0, 1, 2] as $i)
        <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-start justify-between gap-2.5">
                <div class="min-w-0 space-y-2">
                    <div class="flex items-center gap-1.5">
                        <span class="ip-skel h-3.5 w-40 rounded-full" style="animation-delay: {{ $i * 0.12 }}s"></span>
                        <span class="ip-skel h-4 w-14 rounded-full" style="animation-delay: {{ 0.04 + $i * 0.12 }}s"></span>
                    </div>
                    <span class="ip-skel block h-2.5 w-56 rounded-full" style="animation-delay: {{ 0.08 + $i * 0.12 }}s"></span>
                </div>
                <span class="ip-skel size-3.5 shrink-0 rounded-full" style="animation-delay: {{ 0.12 + $i * 0.12 }}s"></span>
            </div>
        </div>
    @endforeach
</div>
