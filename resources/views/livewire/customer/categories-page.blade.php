{{-- صفحهٔ دسته‌بندی‌ها — پوستهٔ ثابت لحظه‌ای (v0.42.0).
     فقط کروم ثابت اینجا رندر می‌شود: هدر چسبان (عنوان + جعبهٔ جستجو).
     شبکهٔ بخش‌ها و نتایج جستجو در جزیرهٔ Lazy یعنی CategoriesGrid با اسکلت
     هم‌اندازهٔ خودش بعد از لود صفحه می‌آید؛ کلید جستجو با reactive prop به
     جزیره می‌ریزد و هر کلیدِ تایپ فقط همان جزیره را رندر می‌کند. --}}
<div class="ip-fade-up">
    {{-- ───────── Sticky in-feed header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-slate-50/95 px-4 py-3 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-950/95">
        <div class="flex items-center gap-2.5">
            <span class="grid size-10 place-items-center rounded-2xl bg-primary-100 text-primary-700 dark:bg-primary-950 dark:text-primary-300">
                <x-icon name="layout-grid" class="size-5" />
            </span>
            <div>
                <div class="text-sm font-extrabold leading-5">دسته‌بندی‌ها</div>
                <div class="text-[11px] text-slate-400">هرچه نیاز داری، دسته‌بندی‌شده</div>
            </div>
        </div>
        <label class="mt-2.5 flex items-center gap-2 rounded-2xl border border-slate-200 bg-white px-3.5 py-2.5 shadow-sm focus-within:border-primary-400 dark:border-slate-800 dark:bg-slate-900">
            <x-icon name="search" class="size-4 shrink-0 text-slate-400" />
            <input type="search" wire:model.live.debounce.400ms="search" placeholder="جستجوی دسته‌بندی…"
                   class="w-full bg-transparent text-xs outline-none placeholder:text-slate-400"
                   aria-label="جستجوی دسته‌بندی">
            @if (filled($search))
                <button type="button" wire:click="$set('search', '')" aria-label="پاک کردن جستجو"
                        class="shrink-0 text-slate-400 transition hover:text-rose-500">
                    <x-icon name="x" class="size-4" />
                </button>
            @endif
        </label>
    </div>

    {{-- ── شبکهٔ دسته‌بندی‌ها + نتایج جستجو — جزیرهٔ Lazy (CategoriesGrid):
         درخت ۱۱۱۶ گره‌ای به‌صورت آرایهٔ ساده ۳۰۰ ثانیه کش می‌شود (قبلاً در هر
         کلیدِ جستجو دوباره به مدل hydrate می‌شد) و نتایج جستجو زنده‌اند. ── --}}
    <div class="px-4 pb-6 pt-4">
        <livewire:customer.categories-grid :search="$search" wire:key="categories-grid" />
    </div>
</div>
