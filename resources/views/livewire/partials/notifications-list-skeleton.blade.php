{{-- اسکلت فهرست نوتیفیکیشن‌ها — placeholder فرزند #[Lazy] یعنی
     NotificationsList. هم‌شکل رندر واقعی: دو چیپ فیلتر + ۳ کارت اعلان،
     تا صفحه هنگام جایگزینی نپرد. --}}
<div aria-hidden="true">
    <div class="mt-4 flex gap-2">
        <span class="ip-skel h-9 w-16 rounded-full"></span>
        <span class="ip-skel h-9 w-24 rounded-full" style="animation-delay: .08s"></span>
    </div>

    <div class="mt-3 space-y-2 pb-6">
        @foreach ([0, 1, 2] as $i)
            <div class="flex gap-3 rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-slate-100 dark:bg-slate-800">
                    <span class="ip-skel size-4 rounded-md" style="animation-delay: {{ $i * 0.12 }}s"></span>
                </span>
                <div class="min-w-0 flex-1 space-y-2">
                    <span class="ip-skel block h-3 w-44 rounded-full" style="animation-delay: {{ 0.04 + $i * 0.12 }}s"></span>
                    <span class="ip-skel block h-2.5 w-full rounded-full" style="animation-delay: {{ 0.08 + $i * 0.12 }}s"></span>
                    <div class="mt-1.5 flex items-center gap-3">
                        <span class="ip-skel h-2.5 w-16 rounded-full" style="animation-delay: {{ 0.12 + $i * 0.12 }}s"></span>
                        <span class="ip-skel h-2.5 w-12 rounded-full" style="animation-delay: {{ 0.16 + $i * 0.12 }}s"></span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
