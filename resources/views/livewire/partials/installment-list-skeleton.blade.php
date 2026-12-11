{{-- اسکلت ناحیهٔ دادهٔ «محصولات مستثنی اقساطی» — placeholder فرزند
     #[Lazy] یعنی InstallmentList. هم‌اندازهٔ رندر واقعی (سه باکس آمار +
     نوار جستجو/فیلتر/دسته + اکشن گروهی + ردیف‌های محصول) است تا صفحه
     هنگام جایگزینی نپرد. --}}
<div aria-hidden="true">
    <div class="px-4">
        <div class="mt-3 grid grid-cols-3 gap-2">
            @foreach ([0, 1, 2] as $i)
                <span class="ip-skel h-[72px] rounded-2xl" style="animation-delay: {{ $i * 0.1 }}s"></span>
            @endforeach
        </div>
    </div>

    {{-- نوار فیلتر (جستجو + وضعیت/مرتب‌سازی + دسته‌ها + اکشن گروهی) --}}
    <div class="mt-3 px-4">
        <span class="ip-skel block h-11 rounded-2xl" style="animation-delay: .15s"></span>
        <div class="mt-2.5 grid grid-cols-2 gap-2">
            <span class="ip-skel h-10 rounded-xl" style="animation-delay: .2s"></span>
            <span class="ip-skel h-10 rounded-xl" style="animation-delay: .25s"></span>
        </div>
        <span class="ip-skel mt-2 block h-8 rounded-full" style="animation-delay: .3s"></span>
        <div class="mt-2 flex gap-2">
            <span class="ip-skel h-9 flex-1 rounded-xl" style="animation-delay: .35s"></span>
            <span class="ip-skel h-9 flex-1 rounded-xl" style="animation-delay: .4s"></span>
        </div>
    </div>

    {{-- ردیف‌های محصول --}}
    <div class="px-4">
        @foreach (range(1, 3) as $i)
            <div class="mt-3 flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <span class="ip-skel size-16 shrink-0 rounded-xl" style="animation-delay: {{ 0.45 + $i * 0.08 }}s"></span>
                <div class="min-w-0 flex-1 space-y-2">
                    <span class="ip-skel block h-4 w-40 rounded-full" style="animation-delay: {{ 0.5 + $i * 0.08 }}s"></span>
                    <span class="ip-skel block h-3.5 w-28 rounded-full" style="animation-delay: {{ 0.56 + $i * 0.08 }}s"></span>
                </div>
                <span class="ip-skel size-10 shrink-0 rounded-xl" style="animation-delay: {{ 0.62 + $i * 0.08 }}s"></span>
            </div>
        @endforeach
    </div>

    <div class="pb-4"></div>
</div>
