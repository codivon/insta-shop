{{-- Admin — «مدیریت سوالات متداول» (v0.56.0): full CRUD over FAQ rows.
     Homepage teaser = featured rows (up to 8); /faq page = all active. --}}
<div class="ip-fade-up space-y-4">

    {{-- ── page head ── --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <span class="grid size-10 place-items-center rounded-2xl bg-primary-100 text-primary-600 dark:bg-primary-950/60 dark:text-primary-400">
                <x-icon name="info" class="size-5" />
            </span>
            <div>
                <h1 class="text-base font-extrabold leading-6">مدیریت سوالات متداول</h1>
                <p class="text-[11px] text-slate-400">بخش صفحهٔ اصلی + صفحهٔ کامل <a href="{{ route('faq') }}" target="_blank" class="text-primary-600 underline" dir="ltr">/faq</a> — اضافه، ویرایش، حذف و جابه‌جایی</p>
            </div>
        </div>
        <button type="button" wire:click="openCreate"
                class="inline-flex items-center gap-1.5 rounded-2xl bg-primary-600 px-3.5 py-2.5 text-[11px] font-extrabold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 active:scale-95">
            <x-icon name="plus" class="size-3.5" />
            سوال جدید
        </button>
    </div>

    {{-- ── legend + search ── --}}
    <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <input type="text" wire:model.live.debounce.400ms="search" placeholder="جست‌وجو در سوال و پاسخ…"
               class="min-w-48 flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs font-semibold outline-none transition focus:border-primary-400 focus:bg-white dark:border-slate-700 dark:bg-slate-800">
        <span class="flex items-center gap-1.5 text-[10px] font-bold text-slate-400">
            <span class="inline-block size-2.5 rounded-full bg-amber-400"></span>
            ستاره = نمایش در بخش سوالات صفحهٔ اصلی (تا ۸ مورد)
        </span>
    </div>

    {{-- ── list ── --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="scroll-slim max-h-[62vh] overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
            @forelse ($faqs as $faq)
                <div wire:key="faq-{{ $faq->id }}" class="flex items-start gap-3 px-4 py-3 transition hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            @if ($faq->is_featured)
                                <span class="grid size-5 shrink-0 place-items-center rounded-md bg-amber-100 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400" title="نمایش در صفحهٔ اصلی">
                                    <x-icon name="star" class="size-3" />
                                </span>
                            @endif
                            <p class="text-xs font-extrabold leading-6">{{ $faq->question }}</p>
                        </div>
                        <p class="mt-1 line-clamp-2 text-[11px] leading-6 text-slate-500 dark:text-slate-400">{{ $faq->answer }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                        <button type="button" wire:click="toggleFeatured({{ $faq->id }})"
                                class="rounded-lg px-2 py-1.5 text-[9px] font-black transition {{ $faq->is_featured ? 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}"
                                aria-label="تغییر نمایش در صفحهٔ اصلی">
                            صفحهٔ اصلی
                        </button>
                        <button type="button" wire:click="toggleActive({{ $faq->id }})"
                                class="rounded-lg px-2 py-1.5 text-[9px] font-black transition {{ $faq->is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}"
                                aria-label="تغییر وضعیت">
                            {{ $faq->is_active ? 'فعال' : 'غیرفعال' }}
                        </button>
                        <button type="button" wire:click="moveUp({{ $faq->id }})" @class(['opacity-30' => $loop->first])
                                class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800" aria-label="حرکت به بالا">
                            <x-icon name="arrow-up" class="size-3.5" />
                        </button>
                        <button type="button" wire:click="moveDown({{ $faq->id }})" @class(['opacity-30' => $loop->last])
                                class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800" aria-label="حرکت به پایین">
                            <x-icon name="arrow-down" class="size-3.5" />
                        </button>
                        <button type="button" wire:click="openEdit({{ $faq->id }})"
                                class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-primary-50 hover:text-primary-600 dark:hover:bg-primary-950/40" aria-label="ویرایش">
                            <x-icon name="edit" class="size-3.5" />
                        </button>
                        <button type="button" wire:click="deleteFaq({{ $faq->id }})"
                                wire:confirm="حذف این سوال؟"
                                class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-500 dark:hover:bg-rose-950/40" aria-label="حذف">
                            <x-icon name="trash" class="size-3.5" />
                        </button>
                    </div>
                </div>
            @empty
                <div class="px-4 py-10 text-center text-[11px] font-bold text-slate-400">
                    {{ $search !== '' ? 'سوالی برای این جست‌وجو پیدا نشد.' : 'هنوز سوالی ثبت نشده است.' }}
                </div>
            @endforelse
        </div>
    </div>

    {{-- ── edit / create modal ── --}}
    @if ($modalOpen)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-sm"
             x-data x-on:keydown.escape.window="$wire.closeModal()">
            <div class="my-8 w-full max-w-2xl rounded-3xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                    <h2 class="flex items-center gap-2 text-sm font-extrabold">
                        <x-icon name="{{ $editingId ? 'edit' : 'plus' }}" class="size-4 text-primary-600" />
                        {{ $editingId ? 'ویرایش سوال' : 'سوال جدید' }}
                    </h2>
                    <button type="button" wire:click="closeModal" class="grid size-9 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بستن">
                        <x-icon name="x" class="size-4" />
                    </button>
                </div>

                <div class="space-y-4 px-5 py-5">
                    <div>
                        <label class="mb-1 block text-[11px] font-bold text-slate-500">سوال *</label>
                        <input type="text" wire:model.blur="question"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                        @error('question') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-[11px] font-bold text-slate-500">پاسخ *</label>
                        <textarea rows="6" wire:model.blur="answer"
                                  class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold leading-6 outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800"></textarea>
                        @error('answer') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex flex-wrap gap-5">
                        <label class="flex items-center gap-2 text-xs font-bold text-slate-600 dark:text-slate-300">
                            <input type="checkbox" wire:model="isActive" class="size-4 rounded accent-primary-600">
                            فعال (نمایش در صفحهٔ /faq)
                        </label>
                        <label class="flex items-center gap-2 text-xs font-bold text-slate-600 dark:text-slate-300">
                            <input type="checkbox" wire:model="isFeatured" class="size-4 rounded accent-amber-500">
                            نمایش در بخش سوالات صفحهٔ اصلی
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                    <button type="button" wire:click="closeModal"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-extrabold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                        انصراف
                    </button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-primary-600 px-5 py-2.5 text-[11px] font-extrabold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 active:scale-95 disabled:opacity-60">
                        <span wire:loading wire:target="save" class="size-3.5 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                        ذخیرهٔ سوال
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
