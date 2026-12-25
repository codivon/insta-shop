<div class="ip-lazy-single-root">
    {{-- v0.55.0 multi-root fix — Livewire فقط ریشهٔ اول را track می‌کند؛ در جزایر
         #[Lazy] روی resume، siblingهای سطح‌بالا دور ریخته می‌شدند (داده‌های بعد از
         کارت اول ناپدید می‌شدند). کل ویو در یک ریشهٔ واحد پیچیده شد. --}}
{{-- فهرست فیلترهای فروشگاه — رندر فرزند #[Lazy] یعنی
     App\Livewire\Seller\FilterRuleList پس از لود صفحه؛ پوستهٔ صفحه
     (هدر، کارت معرفی، مودال‌های ساخت/ویرایش) لحظه‌ای رندر می‌شود. --}}
@if ($filters->isEmpty())
    {{-- ⚠️ گاردِ ریشه (توضیح کامل در partials/home-stats-skeleton): تگ ریشهٔ فرزند
         Lazy نباید بلافاصله بعد از دایرکتیو بنشیند؛ بدون این کامنت، اتریبیوت‌های
         wire:id/wire:snapshot وسط خطِ کامنتِ ‎<!--[if BLOCK]--> می‌نشینند، فرزند
         «شبح» می‌شود (بدون snapshot) و Livewire هنگام پیمایش فرزندان با
         TypeError می‌میرد و همهٔ wire:clickهای والد از کار می‌افتد (باگ صفحهٔ فیلترینگ). --}}
    <div class="mt-4 rounded-2xl border border-dashed border-slate-300 p-10 text-center dark:border-slate-700">
        <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-slate-100 dark:bg-slate-800">
            <x-icon name="filter" class="size-7 text-slate-300 dark:text-slate-600" />
        </span>
        <p class="mt-3 text-xs font-extrabold">هنوز فیلتری نساخته‌اید</p>
        <p class="mt-1 text-[10px] text-slate-400">مثال: مشخصهٔ «سایز» با همهٔ سایزهای محصولات، یا «نسخه بلوتوث» با همهٔ نسخه‌ها.</p>
    </div>
@else
    {{-- گارد ریشه — شاخهٔ @else؛ توضیح در شاخهٔ @if همین فایل. --}}
    <div class="mt-4 space-y-3">
        @foreach ($filters as $filter)
            <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900" wire:key="filter-{{ $filter->id }}">
                <div class="flex items-start gap-3">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-100 text-primary-600 dark:bg-primary-950/60 dark:text-primary-400">
                        <x-icon name="filter" class="size-5" />
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="truncate text-xs font-extrabold">{{ $filter->title }}</span>
                            <button type="button" wire:click="togglePublished({{ $filter->id }})"
                                    class="shrink-0 rounded-full px-2 py-0.5 text-[8.5px] font-black transition {{ $filter->published
                                        ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                        : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                                {{ $filter->published ? 'نمایش در فروشگاه' : 'پنهان' }}
                            </button>
                        </div>

                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            @forelse ($filter->items as $item)
                                <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[9.5px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                    {{ $item->spec_name }}
                                </span>
                            @empty
                                <span class="text-[9.5px] font-bold text-amber-500">بدون مشخصه — ویرایش کنید</span>
                            @endforelse
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-1">
                        <button type="button" wire:click="requestEdit({{ $filter->id }})"
                                class="grid size-9 place-items-center rounded-xl text-slate-400 transition hover:bg-primary-50 hover:text-primary-600 dark:hover:bg-primary-950/40"
                                aria-label="ویرایش">
                            <x-icon name="edit" class="size-4" />
                        </button>
                        <button type="button" wire:click="requestDelete({{ $filter->id }})"
                                class="grid size-9 place-items-center rounded-xl text-slate-400 transition hover:bg-rose-50 hover:text-rose-500 dark:hover:bg-rose-950/40"
                                aria-label="حذف">
                            <x-icon name="trash" class="size-4" />
                        </button>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
</div>
