{{-- اسکلت شبکهٔ دسته‌بندی‌ها — placeholder فرزند Lazy یعنی CategoriesGrid.
     چند «بخش» (تیتر ریشه + ردیف کارت‌های تصویری) دقیقاً هم‌اندازهٔ رندر واقعی:
     تیتر h-10 + کارت مربع w-[88px] + برچسب دومخطی. --}}
<div aria-hidden="true">
    <div class="space-y-7">
        @foreach ([0, 1, 2, 3] as $section)
            <section>
                {{-- تیتر بخش: لوگوی ریشه + نام + لینک «همه» --}}
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="ip-skel size-10 shrink-0 rounded-2xl" style="animation-delay: {{ $section * 0.12 }}s"></span>
                        <span class="ip-skel h-3.5 w-24 rounded-full" style="animation-delay: {{ 0.04 + $section * 0.12 }}s"></span>
                    </div>
                    <span class="ip-skel h-3 w-10 rounded-full" style="animation-delay: {{ 0.08 + $section * 0.12 }}s"></span>
                </div>

                {{-- ردیف کارت‌های تصویری فرزندان — مربع + برچسب دومخطی --}}
                <div class="mt-3 flex gap-2.5 overflow-hidden pb-1.5">
                    @foreach ([0, 1, 2, 3, 4, 5] as $i)
                        <div class="w-[88px] shrink-0 text-center">
                            <span class="ip-skel block aspect-square w-full rounded-2xl" style="animation-delay: {{ 0.12 + $section * 0.12 + $i * 0.04 }}s"></span>
                            <span class="ip-skel mx-auto mt-1.5 block h-2 w-14 rounded-full" style="animation-delay: {{ 0.16 + $section * 0.12 + $i * 0.04 }}s"></span>
                            <span class="ip-skel mx-auto mt-1 block h-2 w-10 rounded-full" style="animation-delay: {{ 0.2 + $section * 0.12 + $i * 0.04 }}s"></span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</div>
