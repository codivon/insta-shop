{{-- اسکلت فهرست آدرس‌های مشتری — placeholder فرزند #[Lazy] یعنی
     Customer\AddressesList. دو کارت هم‌ارتفاع کارت آدرس واقعی (آیکن مربعی +
     عنوان و نشانی + ردیف دکمه‌ها) تا صفحه هنگام جایگزینی نپرد. --}}
<div class="mt-4 space-y-3" aria-hidden="true">
    @foreach ([0, 1] as $i)
        <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-start gap-2.5">
                <span class="ip-skel size-10 shrink-0 rounded-xl" style="animation-delay: {{ $i * 0.14 }}s"></span>
                <div class="min-w-0 flex-1 space-y-2 py-0.5">
                    <div class="flex items-center gap-1.5">
                        <span class="ip-skel h-3.5 w-20 rounded-full" style="animation-delay: {{ 0.04 + $i * 0.14 }}s"></span>
                        <span class="ip-skel h-4 w-14 rounded-full" style="animation-delay: {{ 0.08 + $i * 0.14 }}s"></span>
                    </div>
                    <span class="ip-skel block h-2.5 w-64 rounded-full" style="animation-delay: {{ 0.12 + $i * 0.14 }}s"></span>
                    <span class="ip-skel block h-2.5 w-40 rounded-full" style="animation-delay: {{ 0.16 + $i * 0.14 }}s"></span>
                </div>
            </div>

            {{-- ردیف دکمه‌ها: پیش‌فرض کن / ویرایش / حذف — هم‌ارتفاع واقعی --}}
            <div class="mt-3 flex items-center gap-2 border-t border-slate-100 pt-2.5 dark:border-slate-800">
                <span class="ip-skel h-8 w-20 rounded-xl" style="animation-delay: {{ 0.2 + $i * 0.14 }}s"></span>
                <span class="ip-skel h-8 w-20 rounded-xl" style="animation-delay: {{ 0.24 + $i * 0.14 }}s"></span>
                <span class="ip-skel mr-auto h-8 w-16 rounded-xl" style="animation-delay: {{ 0.28 + $i * 0.14 }}s"></span>
            </div>
        </div>
    @endforeach
</div>
