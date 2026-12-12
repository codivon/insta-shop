{{-- اسکلت رینگ‌های استوری خانهٔ مشتری — placeholder فرزند Lazy یعنی HomeRings.
     دقیقاً هم‌اندازهٔ رندر واقعی (pt-2.5 + دایرهٔ ۶۱px + برچسب + pb-2 + mb-4)
     تا صفحه هنگام جایگزینی نپرد. --}}
<div class="mb-4 flex gap-3 overflow-hidden px-1 pb-2 pt-2.5" aria-hidden="true">
    @foreach ([0, 1, 2, 3, 4, 5] as $i)
        <div class="w-[4.25rem] shrink-0 text-center">
            {{-- همان ساختار رینگ واقعی: قاب p-[2.5px] + دایرهٔ size-14 --}}
            <span class="mx-auto grid size-14 place-items-center rounded-full p-[2.5px]">
                <span class="ip-skel size-full rounded-full" style="animation-delay: {{ $i * 0.06 }}s"></span>
            </span>
            <span class="ip-skel mx-auto mt-1.5 block h-2.5 w-12 rounded-full" style="animation-delay: {{ 0.06 + $i * 0.06 }}s"></span>
        </div>
    @endforeach
</div>
