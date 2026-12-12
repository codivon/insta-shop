{{-- اسکلت فهرست سفارش‌های مشتری — placeholder فرزند #[Lazy] یعنی
     Customer\OrdersList. سه کارت هم‌ارتفاع کارت سفارش واقعی (ردیف شماره +
     چیپ وضعیت + ردیف پیش‌نمایش آیتم‌ها) تا صفحه هنگام جایگزینی نپرد. --}}
<div class="space-y-3" aria-hidden="true">
    @foreach ([0, 1, 2] as $i)
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            {{-- ردیف شماره سفارش + چیپ وضعیت + تاریخ --}}
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="ip-skel h-3.5 w-14 rounded-full" style="animation-delay: {{ $i * 0.12 }}s"></span>
                    <span class="ip-skel h-5 w-16 rounded-full" style="animation-delay: {{ 0.04 + $i * 0.12 }}s"></span>
                </div>
                <span class="ip-skel h-2.5 w-16 rounded-full" style="animation-delay: {{ 0.08 + $i * 0.12 }}s"></span>
            </div>

            {{-- ردیف پیش‌نمایش آیتم‌ها: سه تصویر هم‌ارتفاع size-10 واقعی --}}
            <div class="mt-3 flex items-center gap-3">
                <div class="flex -space-x-2 space-x-reverse">
                    @foreach ([0, 1, 2] as $j)
                        <span class="ip-skel size-10 rounded-xl" style="animation-delay: {{ 0.12 + ($i * 0.12) + ($j * 0.04) }}s"></span>
                    @endforeach
                </div>
                <div class="min-w-0 flex-1 space-y-1.5">
                    <span class="ip-skel block h-3 w-32 rounded-full" style="animation-delay: {{ 0.16 + $i * 0.12 }}s"></span>
                    <span class="ip-skel block h-2.5 w-20 rounded-full" style="animation-delay: {{ 0.2 + $i * 0.12 }}s"></span>
                </div>
                <span class="ip-skel h-3 w-16 rounded-full" style="animation-delay: {{ 0.24 + $i * 0.12 }}s"></span>
            </div>
        </div>
    @endforeach
</div>
