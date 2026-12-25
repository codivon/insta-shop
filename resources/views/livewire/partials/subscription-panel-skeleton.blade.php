<div aria-hidden="true">
    {{-- اسکلت پنل اشتراک — placeholder فرزند #[Lazy] یعنی SubscriptionPanel.
         هم‌شکل رندر واقعی: کارت هیرو + نوار کیف پول + کارت یک پلن، تا صفحه
         هنگام جایگزینی نپرد.
         تگ ریشه باید اولین خروجی ویو باشد (تلهٔ «اسکلت شبح» v0.39.0)؛ کامنت
         به همین دلیل داخل تگ ریشه منتقل شد. --}}
    <div class="rounded-2xl bg-gradient-to-bl from-amber-600 via-amber-500 to-amber-400 p-5 shadow-xl shadow-amber-500/25">
        <span class="ip-skel block h-3.5 w-40 rounded-full bg-white/40"></span>
        <span class="ip-skel mt-2 block h-7 w-28 rounded-full bg-white/40"></span>
        <span class="ip-skel mt-2 block h-2.5 w-36 rounded-full bg-white/40"></span>
        <span class="ip-skel mt-4 block h-11 w-full rounded-2xl bg-white/40"></span>
    </div>

    <div class="mt-3 flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center gap-2.5">
            <span class="ip-skel size-9 rounded-xl"></span>
            <span class="space-y-1.5">
                <span class="ip-skel block h-3 w-24 rounded-full"></span>
                <span class="ip-skel block h-2.5 w-36 rounded-full"></span>
            </span>
        </div>
        <span class="ip-skel h-8 w-24 rounded-xl"></span>
    </div>

    <div class="mt-2 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between">
            <span class="ip-skel h-4 w-32 rounded-full"></span>
            <span class="ip-skel h-6 w-20 rounded-xl"></span>
        </div>
        <span class="ip-skel mt-3 block h-6 w-28 rounded-full"></span>
        <span class="ip-skel mt-3 block h-3 w-full rounded-full"></span>
        <span class="ip-skel mt-1.5 block h-3 w-5/6 rounded-full"></span>
        <span class="ip-skel mt-4 block h-12 w-full rounded-2xl"></span>
    </div>
</div>
