{{-- اسکلت سه باکس آماری پروفایل مشتری — placeholder فرزند #[Lazy] یعنی
     Customer\ProfileStats. دقیقاً هم‌اندازهٔ رندر واقعی است تا صفحه هنگام
     جایگزینی نپرد (عین الگوی اسکلت پروفایل فروشنده). --}}
<div class="mt-4 grid grid-cols-3 gap-3" aria-hidden="true">
    @foreach ([0, 1, 2] as $i)
        <div class="flex flex-col items-center gap-1.5 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <span class="ip-skel size-10 rounded-xl" style="animation-delay: {{ $i * 0.08 }}s"></span>
            <span class="ip-skel h-4 w-10 rounded-full" style="animation-delay: {{ 0.08 + $i * 0.08 }}s"></span>
            <span class="ip-skel h-2.5 w-12 rounded-full" style="animation-delay: {{ 0.16 + $i * 0.08 }}s"></span>
        </div>
    @endforeach
</div>
