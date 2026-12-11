{{-- اسکلت ناحیهٔ دادهٔ «کدهای تخفیف» — placeholder فرزند #[Lazy] یعنی
     DiscountList. دقیقاً هم‌اندازهٔ رندر واقعی (سه باکس آمار + کارت‌های
     کدها) است تا صفحه هنگام جایگزینی نپرد. --}}
<div aria-hidden="true">
    <div class="grid grid-cols-3 gap-2.5">
        @foreach ([0, 1, 2] as $i)
            <span class="ip-skel h-[72px] rounded-2xl" style="animation-delay: {{ $i * 0.1 }}s"></span>
        @endforeach
    </div>

    <div class="mt-4 space-y-3">
        @foreach (range(1, 3) as $i)
            <span class="ip-skel block h-28 rounded-2xl" style="animation-delay: {{ 0.15 + $i * 0.08 }}s"></span>
        @endforeach
    </div>
</div>
