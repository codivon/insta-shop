{{-- اسکلت فهرست کارت‌های بانکی — placeholder فرزند #[Lazy] یعنی BankCardsList.
     دو کارتِ هم‌شکل واقعی (کارت گرافیکی + ردیف شبا + ردیف اکشن) تا صفحه
     هنگام جایگزینی نپرد — همان جعبهٔ «mt-4 space-y-3» فهرست واقعی. --}}
<div class="mt-4 space-y-3" aria-hidden="true">
    @foreach ([0, 1] as $i)
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="relative overflow-hidden bg-gradient-to-bl p-4">
                <div class="flex items-center justify-between">
                    <span class="ip-skel size-8 rounded-xl" style="animation-delay: {{ $i * 0.12 }}s"></span>
                    <span class="ip-skel h-4 w-20 rounded-full" style="animation-delay: {{ 0.04 + $i * 0.12 }}s"></span>
                </div>
                <span class="ip-skel mt-3 block h-4 w-36 rounded-full" style="animation-delay: {{ 0.08 + $i * 0.12 }}s"></span>
                <span class="ip-skel mt-2.5 block h-3 w-28 rounded-full" style="animation-delay: {{ 0.12 + $i * 0.12 }}s"></span>
            </div>
            <div class="flex items-center justify-between gap-2 px-4 py-2.5">
                <span class="ip-skel h-3 w-40 rounded-full" style="animation-delay: {{ 0.16 + $i * 0.12 }}s"></span>
                <span class="ip-skel h-5 w-12 rounded-lg" style="animation-delay: {{ 0.2 + $i * 0.12 }}s"></span>
            </div>
            <div class="flex items-center justify-end gap-1 border-t border-slate-100 px-3 py-1.5 dark:border-slate-800">
                <span class="ip-skel h-5 w-24 rounded-lg" style="animation-delay: {{ 0.24 + $i * 0.12 }}s"></span>
                <span class="ip-skel h-5 w-12 rounded-lg" style="animation-delay: {{ 0.28 + $i * 0.12 }}s"></span>
            </div>
        </div>
    @endforeach
</div>
