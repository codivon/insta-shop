{{-- اسکلت ۴ باکس آمار «فروشگاه من» — placeholder فرزند #[Lazy] یعنی
     ShopStats. دقیقاً هم‌اندازهٔ رندر واقعی است (grid-cols-4 gap-2 و
     باکس‌های rounded-2xl bg-slate-50 p-2 با دو خط متن) تا صفحه هنگام
     جایگزینی نپرد. --}}
<div class="mt-3 grid grid-cols-4 gap-2" aria-hidden="true">
    @foreach ([0, 1, 2, 3] as $i)
        <div class="rounded-2xl bg-slate-50 p-2 text-center dark:bg-slate-800/60">
            <span class="ip-skel mx-auto block h-5 w-9 rounded-full" style="animation-delay: {{ $i * 0.06 }}s"></span>
            <span class="ip-skel mx-auto mt-0.5 block h-2.5 w-12 rounded-full" style="animation-delay: {{ 0.06 + $i * 0.06 }}s"></span>
        </div>
    @endforeach
</div>
