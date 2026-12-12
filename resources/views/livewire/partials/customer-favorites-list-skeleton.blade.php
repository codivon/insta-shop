{{-- اسکلت فهرست علاقه‌مندی‌های مشتری — placeholder فرزند #[Lazy] یعنی
     Customer\FavoritesList. سه کارت هم‌ارتفاع کارت محصول واقعی (تصویر
     size-20 + دو خط متن + دکمه مربعی) تا صفحه هنگام جایگزینی نپرد. --}}
<div class="space-y-3" aria-hidden="true">
    @foreach ([0, 1, 2] as $i)
        <div class="flex gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <span class="ip-skel size-20 shrink-0 rounded-xl" style="animation-delay: {{ $i * 0.12 }}s"></span>

            <div class="min-w-0 flex-1 space-y-2.5 py-0.5">
                <div class="flex items-start justify-between gap-2">
                    <span class="ip-skel h-3.5 w-40 rounded-full" style="animation-delay: {{ 0.04 + $i * 0.12 }}s"></span>
                    <span class="ip-skel size-7 shrink-0 rounded-lg" style="animation-delay: {{ 0.08 + $i * 0.12 }}s"></span>
                </div>
                <span class="ip-skel block h-2.5 w-24 rounded-full" style="animation-delay: {{ 0.12 + $i * 0.12 }}s"></span>
                <div class="flex items-center justify-between">
                    <span class="ip-skel h-3 w-20 rounded-full" style="animation-delay: {{ 0.16 + $i * 0.12 }}s"></span>
                    <span class="ip-skel size-7 rounded-lg" style="animation-delay: {{ 0.2 + $i * 0.12 }}s"></span>
                </div>
            </div>
        </div>
    @endforeach
</div>
