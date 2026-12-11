{{-- اسکلت فهرست روش‌های ارسال — placeholder فرزند #[Lazy] یعنی ShippingList.
     سه ردیف هم‌ارتفاع ردیف واقعی (thumb + عنوان + چیپ‌ها) تا صفحه هنگام
     جایگزینی نپرد. --}}
<div aria-hidden="true">
    <div class="mt-4 space-y-3">
        @foreach ([0, 1, 2] as $i)
            <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start gap-3">
                    <span class="ip-skel size-12 shrink-0 rounded-xl" style="animation-delay: {{ $i * 0.12 }}s"></span>
                    <div class="min-w-0 flex-1 space-y-2">
                        <div class="flex items-center gap-2">
                            <span class="ip-skel h-3.5 w-32 rounded-full" style="animation-delay: {{ 0.04 + $i * 0.12 }}s"></span>
                            <span class="ip-skel h-4 w-12 rounded-full" style="animation-delay: {{ 0.08 + $i * 0.12 }}s"></span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="ip-skel h-4 w-20 rounded-full" style="animation-delay: {{ 0.12 + $i * 0.12 }}s"></span>
                            <span class="ip-skel h-4 w-24 rounded-full" style="animation-delay: {{ 0.16 + $i * 0.12 }}s"></span>
                            <span class="ip-skel h-4 w-16 rounded-full" style="animation-delay: {{ 0.2 + $i * 0.12 }}s"></span>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                        <span class="ip-skel size-9 rounded-xl" style="animation-delay: {{ 0.24 + $i * 0.12 }}s"></span>
                        <span class="ip-skel size-9 rounded-xl" style="animation-delay: {{ 0.28 + $i * 0.12 }}s"></span>
                        <span class="ip-skel size-9 rounded-xl" style="animation-delay: {{ 0.32 + $i * 0.12 }}s"></span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
