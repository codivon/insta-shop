{{-- صفحهٔ یک دسته‌بندی — پوستهٔ ثابت لحظه‌ای (v0.42.0).
     فقط کروم ثابت اینجا رندر می‌شود: هدر چسبان (عنوان + مسیر + جعبهٔ جستجو)،
     breadcrumb و کارت‌های فرزندان. دو جزیرهٔ Lazy با اسکلت هم‌اندازهٔ خودشان
     بعد از لود می‌آیند:
       customer.category-show-showcases → «پرفروش‌ترین‌ها» / «جدیدترین‌ها»
       customer.category-show-feed      → «همهٔ محصولات» / نتایج جستجو
     کلید جستجو با reactive prop به هر دو جزیره می‌ریزد؛ هنگام جستجو، جزیرهٔ
     نمایش‌ها ریشهٔ خالی رندر می‌کند (همان رفتار حذف-هنگام-جستجوی قبلی، بدون
     هیچ کوئری) و جزیرهٔ فید به نمای نتایج می‌رود. --}}
<div class="ip-fade-up">
    {{-- ───────── Sticky in-feed header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-slate-50/95 px-4 py-3 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-950/95">
        <div class="flex items-center gap-2.5">
            <a href="{{ route('shop.categories') }}" wire:navigate
               class="grid size-10 shrink-0 place-items-center rounded-2xl border border-slate-200 bg-white text-slate-500 transition hover:border-rose-300 hover:text-rose-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300"
               aria-label="بازگشت به دسته‌بندی‌ها">
                <x-icon name="arrow-right" class="size-4.5" />
            </a>
            <div class="min-w-0">
                <div class="truncate text-sm font-extrabold leading-5">{{ $category->name }}</div>
                <div class="text-[11px] text-slate-400">{{ $category->pathLabel() }}</div>
            </div>
        </div>
        <label class="mt-2.5 flex items-center gap-2 rounded-2xl border border-slate-200 bg-white px-3.5 py-2.5 shadow-sm focus-within:border-primary-400 dark:border-slate-800 dark:bg-slate-900">
            <x-icon name="search" class="size-4 shrink-0 text-slate-400" />
            <input type="search" wire:model.live.debounce.400ms="search" placeholder="جستجو در {{ $category->name }}…"
                   class="w-full bg-transparent text-xs outline-none placeholder:text-slate-400"
                   aria-label="جستجوی محصول در این دسته‌بندی">
            @if (filled($search))
                <button type="button" wire:click="$set('search', '')" aria-label="پاک کردن جستجو"
                        class="shrink-0 text-slate-400 transition hover:text-rose-500">
                    <x-icon name="x" class="size-4" />
                </button>
            @endif
        </label>
    </div>

    <div class="px-4 pb-6 pt-3">
        {{-- ───────── Breadcrumb ───────── --}}
        <nav class="flex flex-wrap items-center gap-x-1 gap-y-0.5 text-[10.5px] font-semibold text-slate-400" aria-label="مسیر دسته‌بندی">
            <a href="{{ route('shop.home') }}" wire:navigate class="transition hover:text-rose-500">خانه</a>
            @foreach ($trail as $node)
                <x-icon name="chevron-left" class="size-3 shrink-0" />
                @if ($loop->last)
                    <span class="font-extrabold text-slate-600 dark:text-slate-300">{{ $node->name }}</span>
                @else
                    <a href="{{ route('shop.categories.show', $node->id) }}" wire:navigate class="transition hover:text-rose-500">{{ $node->name }}</a>
                @endif
            @endforeach
        </nav>

        {{-- ───────── Child categories as image cards ───────── --}}
        @if ($children->isNotEmpty())
            <div class="scroll-slim mt-3 flex gap-2.5 overflow-x-auto overscroll-x-contain pb-1.5">
                @foreach ($children as $child)
                    <a href="{{ route('shop.categories.show', $child->id) }}" wire:navigate wire:key="cat-{{ $child->id }}"
                       class="group w-[88px] shrink-0 text-center">
                        <span class="grid aspect-square w-full place-items-center overflow-hidden rounded-2xl bg-slate-100 p-2 transition group-active:scale-95 dark:bg-slate-800">
                            <img src="{{ $child->image }}" alt="{{ $child->name }}" loading="lazy"
                                 class="max-h-full max-w-full object-contain drop-shadow-sm">
                        </span>
                        <span class="mt-1.5 line-clamp-2 text-[10px] font-bold leading-4 text-slate-600 dark:text-slate-300">{{ $child->name }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        {{-- ── نمایش‌ها (پرفروش‌ترین‌ها / جدیدترین‌ها) — جزیرهٔ Lazy؛ هنگام
             جستجو ریشهٔ خالی (رفتار skip-while-searching قبلی حفظ شده) ── --}}
        <livewire:customer.category-show-showcases :category="$category" :search="$search" wire:key="cs-showcases" />

        {{-- ── فید شاخه / نتایج جستجو — جزیرهٔ Lazy؛ شامل تیترها با شمارش،
             شبکهٔ محصول، sentinel اسکرول بی‌نهایت و حالت‌های خالی ── --}}
        <livewire:customer.category-show-feed :category="$category" :search="$search" wire:key="cs-feed" />
    </div>
</div>
