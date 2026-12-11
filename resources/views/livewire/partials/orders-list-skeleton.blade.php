{{-- اسکلت فهرست سفارش‌های فروشنده — placeholder فرزند Lazy یعنی OrdersList.
     دقیقاً هم‌اندازهٔ رندر واقعی است تا صفحه هنگام جایگزینی نپرد: سه کارت
     سفارش با همان ساختار کارت واقعی (ردیف شناسه/وضعیت، باکس خریدار، دو ردیف
     قلم کالا و فوتر مبلغ/اکشن). --}}
<div class="mt-3 space-y-3" aria-hidden="true">
    @foreach ([0, 1, 2] as $i)
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            {{-- top row: order id + status pill + date --}}
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-1.5">
                    <span class="ip-skel h-4 w-12 rounded-full" style="animation-delay: {{ $i * 0.08 }}s"></span>
                    <span class="ip-skel h-5 w-20 rounded-full" style="animation-delay: {{ 0.08 + $i * 0.08 }}s"></span>
                </div>
                <span class="ip-skel h-2.5 w-12 rounded-full" style="animation-delay: {{ 0.16 + $i * 0.08 }}s"></span>
            </div>

            {{-- buyer box --}}
            <div class="mt-2.5 flex items-center gap-2 rounded-2xl bg-slate-50 px-3 py-2 dark:bg-slate-800/60">
                <span class="ip-skel size-8 rounded-xl" style="animation-delay: {{ 0.24 + $i * 0.08 }}s"></span>
                <div class="flex-1 space-y-1.5">
                    <span class="ip-skel block h-2.5 w-24 rounded-full" style="animation-delay: {{ 0.32 + $i * 0.08 }}s"></span>
                    <span class="ip-skel block h-2 w-16 rounded-full" style="animation-delay: {{ 0.4 + $i * 0.08 }}s"></span>
                </div>
            </div>

            {{-- this shop's items (two rows) --}}
            <div class="mt-3 space-y-1.5">
                @foreach ([0, 1] as $j)
                    <div class="flex items-center gap-2.5">
                        <span class="ip-skel size-9 rounded-lg" style="animation-delay: {{ 0.48 + $i * 0.08 + $j * 0.08 }}s"></span>
                        <span class="ip-skel h-2.5 flex-1 rounded-full" style="animation-delay: {{ 0.56 + $i * 0.08 + $j * 0.08 }}s"></span>
                    </div>
                @endforeach
            </div>

            {{-- footer: amount + actions --}}
            <div class="mt-3 flex items-center justify-between border-t border-dashed border-slate-200 pt-2.5 dark:border-slate-700">
                <span class="ip-skel h-3.5 w-20 rounded-full" style="animation-delay: {{ 0.72 + $i * 0.08 }}s"></span>
                <span class="ip-skel h-8 w-24 rounded-lg" style="animation-delay: {{ 0.8 + $i * 0.08 }}s"></span>
            </div>
        </div>
    @endforeach
</div>
