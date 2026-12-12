{{-- جزیرهٔ رینگ‌های استوری — رندر فرزند Lazy یعنی App\Livewire\Customer\HomeRings.
     کلاس‌ها عیناً از مونولیت home.blade.php منتقل شده‌اند (بدون هیچ تغییر
     ظاهری). ریشهٔ همیشه‌موجود: وقتی فروشگاهی استوری فعال ندارد، جزیره یک ریشهٔ
     خالی رندر می‌کند تا قرارداد تک‌ریشهٔ مورف لایووایر حفظ شود. --}}
<div>
    @if ($storyShops->isNotEmpty())
        {{-- pt-2.5 = client v0.17.15: «نمایش استوری‌ها را از بالا ۱۰ پیکسل
             فاصله بده» — also un-clips the «جدید» badge (-top-1) that the
             overflow-x container used to cut off at its top edge. --}}
        {{-- relative z-10 (E2E bug 2): the rings row must paint ABOVE any
             later in-flow content so a ring's center is never covered. --}}
        <div class="scroll-slim relative z-10 -mx-1 mb-4 flex gap-3 overflow-x-auto px-1 pb-2 pt-2.5" aria-label="استوری فروشگاه‌ها">
            @foreach ($storyShops as $ring)
                <button type="button" wire:click="openStories({{ $ring['shop']->id }})"
                        wire:key="sring-{{ $ring['shop']->id }}"
                        class="group relative w-[4.25rem] shrink-0 text-center transition active:scale-95"
                        aria-label="نمایش استوری‌های {{ $ring['shop']->name }}">
                    @if ($ring['hasUnseen'])
                        <span class="absolute -top-1 start-0 z-10 rounded-full bg-gradient-to-l from-orange-500 to-amber-500 px-1.5 py-px text-[8px] font-black text-white shadow">جدید</span>
                    @endif
                    <span class="relative inline-grid place-items-center rounded-full p-[2.5px] {{ $ring['hasUnseen'] ? 'bg-gradient-to-tr from-amber-400 via-rose-500 to-primary-600' : 'bg-slate-300 dark:bg-slate-700' }}">
                        <span class="grid size-14 place-items-center overflow-hidden rounded-full bg-white p-[2.5px] dark:bg-slate-950">
                            @if ($ring['shop']->logo_path)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($ring['shop']->logo_path) }}"
                                     alt="{{ $ring['shop']->name }}" loading="lazy" class="size-full rounded-full object-cover">
                            @else
                                <span class="grid size-full place-items-center rounded-full bg-gradient-to-br from-primary-500 to-primary-700 text-sm font-black text-white">{{ mb_substr($ring['shop']->name, 0, 1) }}</span>
                            @endif
                        </span>
                        @if ($ring['count'] > 1)
                            <span class="absolute -bottom-1 left-1/2 -translate-x-1/2 rounded-full bg-slate-900/85 px-1.5 text-[8.5px] font-black text-white">{{ \App\Support\Fmt::fa($ring['count']) }}</span>
                        @endif
                    </span>
                    <span class="mt-1.5 block truncate text-[10px] font-bold text-slate-600 dark:text-slate-300">{{ $ring['shop']->name }}</span>
                </button>
            @endforeach
        </div>
    @endif
</div>
