{{-- ═══════════════════════════════════════════════════════════════════════════
    پیکر چندانتخابی محصول (فرم کد تخفیف) — شیت پایین:
    دکمهٔ «افزودن محصول» → مودال با جستجوی لحظه‌ای + چیپ‌های مرتب‌سازی
    (جدیدترین/قدیمی‌ترین/ارزان‌ترین/گران‌ترین) + ردیف محصول (تصویر، نام،
    قیمت، وضعیت موجودی) با تیک چندانتخابی + نوار «مورد انتخاب شده / تایید».
    کامپوننت Alpine: ipProdMulti(@js($wireProp)) — دادهٔ محصولات از
    <script id="df-products"> در فرم خوانده می‌شود (بدون رفت‌وبرگشت سرور).
    props: wireProp ('includeIds'|'excludeIds') · accent ('primary'|'amber')
════════════════════════════════════════════════════════════════════════════ --}}
@php
    $isAmber = ($accent ?? 'primary') === 'amber';
    $btnBorder = $isAmber ? 'border-amber-300 text-amber-700 hover:border-amber-400 hover:bg-amber-50 dark:border-amber-700/60 dark:text-amber-300 dark:hover:bg-amber-950/30'
                          : 'border-primary-300 text-primary-700 hover:border-primary-400 hover:bg-primary-50 dark:border-primary-700/60 dark:text-primary-300 dark:hover:bg-primary-950/30';
    $btnIcon = $isAmber ? 'bg-amber-500 text-white' : 'bg-primary-600 text-white';
@endphp
<div x-data="ipProdMulti(@js($wireProp))" class="mt-3">
    {{-- دکمهٔ افزودن محصول --}}
    <button type="button" @click="openPicker()"
            class="flex w-full items-center justify-center gap-2 rounded-2xl border-2 border-dashed px-4 py-3 text-xs font-extrabold transition {{ $btnBorder }}"
            :aria-expanded="open">
        <span class="grid size-6 place-items-center rounded-lg {{ $btnIcon }}">
            <x-icon name="plus" class="size-3.5" />
        </span>
        افزودن محصول
    </button>

    {{-- ═══ شیت پیکر چندانتخابی محصول ═══ --}}
    <x-modal-panel open="open" max-width="md" z-class="z-[80]" labelledby="prod-multi-picker-title" in-frame
                   close-js="cancel()">

        <x-slot:header>
            <h2 id="prod-multi-picker-title" class="sr-only">انتخاب محصولات</h2>

            <div class="border-b border-slate-100 p-3 dark:border-slate-800">
                <label class="flex items-center gap-2 rounded-2xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 transition focus-within:border-primary-400 focus-within:bg-white dark:border-slate-700 dark:bg-slate-800">
                    <x-icon name="search" class="size-4 shrink-0 text-slate-400" />
                    <input type="search" x-model="query" placeholder="جستجوی محصول…"
                           x-effect="if (open === false) query = ''"
                           @keydown.enter.prevent
                           class="w-full bg-transparent text-xs font-semibold outline-none placeholder:text-slate-400">
                </label>

                {{-- چیپ‌های مرتب‌سازی --}}
                <div class="scrollbar-hide mt-2.5 flex gap-1.5 overflow-x-auto pb-0.5">
                    <template x-for="opt in [
                        { k: 'new',       label: 'جدیدترین' },
                        { k: 'old',       label: 'قدیمی‌ترین' },
                        { k: 'cheap',     label: 'ارزان‌ترین' },
                        { k: 'expensive', label: 'گران‌ترین' },
                    ]" :key="opt.k">
                        <button type="button" @click="sort = opt.k"
                                class="shrink-0 rounded-full border px-3 py-1.5 text-[10px] font-extrabold transition"
                                :class="sort === opt.k
                                    ? 'border-primary-500 bg-primary-50 text-primary-700 dark:border-primary-600 dark:bg-primary-950/40 dark:text-primary-300'
                                    : 'border-slate-200 bg-white text-slate-500 hover:border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400'">
                            <span x-text="opt.label"></span>
                        </button>
                    </template>
                </div>
            </div>
        </x-slot:header>

        {{-- بدنه — فهرست محصولات --}}
        <div class="px-2 py-1.5" role="listbox" aria-label="محصولات">
            <template x-for="p in visibleRows" :key="'pp-'+p.i">
                <div role="option" :aria-selected="!! sel[p.i]" tabindex="0"
                     @click="toggle(p.i)"
                     @keydown.enter.prevent="toggle(p.i)"
                     class="flex cursor-pointer items-center gap-2.5 rounded-xl px-2 py-2 transition"
                     :class="sel[p.i] ? 'bg-slate-100 dark:bg-slate-800' : 'hover:bg-slate-50 dark:hover:bg-slate-800/60'">

                    {{-- تیک چندانتخابی --}}
                    <span class="grid size-5 shrink-0 place-items-center rounded-md border-2 transition"
                          :class="sel[p.i] ? 'border-primary-600 bg-primary-600' : 'border-slate-300 dark:border-slate-600'">
                        <x-icon name="check" class="size-3 text-white" x-show="!! sel[p.i]" x-cloak />
                    </span>

                    {{-- تصویر محصول --}}
                    <template x-if="p.u">
                        <img :src="p.u" alt="" loading="lazy"
                             class="size-11 shrink-0 rounded-xl border border-slate-200 object-cover dark:border-slate-700">
                    </template>
                    <template x-if="! p.u">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-slate-200 bg-slate-100 text-slate-400 dark:border-slate-700 dark:bg-slate-800">
                            <x-icon name="bag" class="size-4" />
                        </span>
                    </template>

                    {{-- نام + قیمت + موجودی --}}
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-xs font-extrabold text-slate-700 dark:text-slate-200" x-text="p.n"></span>
                        <span class="mt-0.5 flex items-center gap-2">
                            <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400" x-text="faMoney(p.p) + ' تومان'"></span>
                            <span class="rounded-full px-1.5 py-0.5 text-[9px] font-bold"
                                  :class="p.s > 0 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300'"
                                  x-text="p.s > 0 ? 'موجود' : 'ناموجود'"></span>
                        </span>
                    </span>
                </div>
            </template>
            <p x-show="rows.length === 0" class="px-3 py-10 text-center text-[11px] font-bold text-slate-400">
                محصولی با این عبارت پیدا نشد.
            </p>

            {{-- بارگذاری نرم — با نزدیک‌شدن اسکرول به ته فهرست، بستهٔ بعدی
                 رندر می‌شود (لیزی‌لودینگ بدون رفت‌وبرگشت) --}}
            <div x-show="visible < rows.length" class="space-y-2 px-1 pb-2 pt-1" aria-hidden="true">
                <span class="ip-skel block h-14 rounded-2xl"></span>
                <span class="ip-skel block h-14 rounded-2xl" style="animation-delay: .08s"></span>
                <span class="ip-skel block h-14 rounded-2xl" style="animation-delay: .16s"></span>
            </div>
            <p x-show="rows.length > 0 && visible >= rows.length" class="px-3 pb-3 pt-1 text-center text-[10px] font-bold text-slate-400">
                نمایش همهٔ <span x-text="faNum(rows.length)"></span> محصول
            </p>
        </div>

        <x-slot:footer>
            {{-- نوار پایین: شمارنده + تایید --}}
            <div class="flex items-center justify-between gap-3 p-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
                <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400">
                    <span x-text="faNum(selectedCount)"></span>
                    مورد انتخاب شده
                </span>
                <button type="button" @click="confirm()"
                        class="rounded-xl bg-primary-600 px-7 py-2.5 text-xs font-extrabold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 active:scale-95">
                    تایید
                </button>
            </div>
        </x-slot:footer>
    </x-modal-panel>
</div>
