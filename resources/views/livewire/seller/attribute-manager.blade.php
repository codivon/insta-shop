<div class="ip-fade-up">
    {{-- ───────── Sticky page header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/90">
        <div class="flex items-center justify-between px-4 py-3">
            <div class="flex items-center gap-2.5">
                <a href="{{ route('seller.shop') }}" wire:navigate
                   class="grid size-10 place-items-center rounded-2xl border border-slate-200 bg-white text-slate-500 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"
                   aria-label="بازگشت به فروشگاه من">
                    <x-icon name="arrow-right" class="size-5" />
                </a>
                <div>
                    <div class="text-sm font-extrabold leading-5">ویژگی‌های فروشگاه</div>
                    <div class="text-[11px] text-slate-400">فیلدهای تنوع محصول (رنگ، سایز، گارانتی و ...)</div>
                </div>
            </div>
            <x-seller-notif-bell class="ms-auto" />
            <x-theme-toggle class="size-10 text-slate-500" />
        </div>
    </div>

    <div class="px-4 pt-4 pb-8">
        @if (session('attr-flash'))
            <div class="mb-3 flex items-center gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-[11px] font-bold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300" x-data x-show="true">
                <x-icon name="circle-check" class="size-4 shrink-0" />
                {{ session('attr-flash') }}
            </div>
        @endif

        {{-- ───────── Attribute cards — ناحیهٔ داده، فرزند #[Lazy] جدای صفحه:
             پوستهٔ صفحه (هدر + فرم «افزودن ویژگی جدید») لحظه‌ای رندر می‌شود
             و فقط فهرست ویژگی‌ها با اسکلت هم‌اندازهٔ خودش بعد از لود می‌آید ───────── --}}
        <livewire:seller.attribute-list :shop-id="$shopId" wire:key="attribute-list" />

        {{-- ───────── Add attribute card ───────── --}}
        <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h3 class="flex items-center gap-2 text-xs font-extrabold">
                <span class="grid size-7 place-items-center rounded-xl bg-primary-100 text-primary-600 dark:bg-primary-950 dark:text-primary-400"><x-icon name="plus" class="size-3.5" /></span>
                افزودن ویژگی جدید
            </h3>
            <p class="mt-1.5 text-[10px] leading-5 text-slate-400">نام فیلد و نوع آن را انتخاب کنید؛ بعد از ساخت، مقادیرش را داخل همان کارت اضافه کنید.</p>

            <form wire:submit="addAttribute" class="mt-3 space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="attr-name" class="mb-1.5 block text-[11px] font-bold text-slate-500 dark:text-slate-300">نام ویژگی <span class="text-rose-500">*</span></label>
                        <input id="attr-name" type="text" wire:model="name" maxlength="80" placeholder="مثال: رنگ"
                               class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs font-semibold outline-none transition placeholder:text-slate-400 focus:border-primary-400 focus:bg-white focus:ring-2 focus:ring-primary-500/20 dark:border-slate-700 dark:bg-slate-800 dark:focus:bg-slate-800">
                        @error('name') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="attr-type" class="mb-1.5 block text-[11px] font-bold text-slate-500 dark:text-slate-300">نوع ویژگی <span class="text-rose-500">*</span></label>
                        <select id="attr-type" wire:model="type"
                                class="w-full appearance-none rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs font-semibold outline-none transition focus:border-primary-400 focus:bg-white focus:ring-2 focus:ring-primary-500/20 dark:border-slate-700 dark:bg-slate-800 dark:focus:bg-slate-800">
                            @foreach (\App\Models\ShopAttribute::TYPES as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('type') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-1.5" aria-hidden="true">
                    @foreach (['رنگی' => 'from-fuchsia-500 to-orange-400', 'انتخابی' => 'bg-primary-600', 'متنی' => 'bg-slate-600'] as $label => $cls)
                        <div class="rounded-xl border border-slate-200 px-2 py-1.5 text-center text-[9px] font-bold text-slate-400 dark:border-slate-700">{{ $label }}</div>
                    @endforeach
                </div>
                <button type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-fuchsia-600 via-primary-600 to-orange-500 py-3 text-xs font-extrabold text-white shadow-lg shadow-primary-600/30 transition hover:brightness-105 active:scale-[.98] disabled:opacity-60"
                        wire:loading.attr="disabled" wire:target="addAttribute">
                    <span wire:loading wire:target="addAttribute" class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                    <span wire:loading.remove wire:target="addAttribute">افزودن ویژگی</span>
                    <span wire:loading wire:target="addAttribute">در حال افزودن...</span>
                </button>
            </form>
        </div>
    </div>
</div>
