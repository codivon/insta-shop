{{-- Admin — «مدیریت قوانین» (v0.56.0): full CRUD over the /terms document
     sections (DB rows). Edit modal + reorder + active toggle + owner
     fields form. --}}
<div class="ip-fade-up space-y-4">

    {{-- ── page head ── --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <span class="grid size-10 place-items-center rounded-2xl bg-primary-100 text-primary-600 dark:bg-primary-950/60 dark:text-primary-400">
                <x-icon name="file-text" class="size-5" />
            </span>
            <div>
                <h1 class="text-base font-extrabold leading-6">مدیریت قوانین و مقررات</h1>
                <p class="text-[11px] text-slate-400">صفحهٔ <a href="{{ route('terms') }}" target="_blank" class="text-primary-600 underline" dir="ltr">/terms</a> از همین‌جا کنترل می‌شود — هر بخش را ویرایش، جابه‌جا، پنهان یا حذف کنید</p>
            </div>
        </div>
        <button type="button" wire:click="openCreate"
                class="inline-flex items-center gap-1.5 rounded-2xl bg-primary-600 px-3.5 py-2.5 text-[11px] font-extrabold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 active:scale-95">
            <x-icon name="plus" class="size-3.5" />
            بخش جدید
        </button>
    </div>

    {{-- ── owner fields (§17) ── --}}
    <div class="rounded-2xl border border-amber-300/70 bg-amber-50/70 p-4 dark:border-amber-800/60 dark:bg-amber-950/20">
        <div class="flex items-center gap-2 text-xs font-black text-amber-700 dark:text-amber-300">
            <x-icon name="alert" class="size-4" />
            اطلاعات مالک (نمایش در بخش ۱۷ قوانین)
            <span class="font-medium text-amber-600/80 dark:text-amber-400/80">— تا وقتی خالی بماند، «در انتظار تکمیل» نمایش داده می‌شود</span>
        </div>
        <div class="mt-3 grid gap-2 sm:grid-cols-3">
            <input type="text" wire:model.blur="ownerName" placeholder="نام مالک یا شرکت"
                   class="rounded-xl border border-amber-300/80 bg-white px-3 py-2.5 text-xs font-semibold outline-none transition focus:border-amber-500 dark:border-amber-800 dark:bg-slate-900">
            <input type="text" wire:model.blur="ownerNationalId" placeholder="شناسهٔ ملی / شمارهٔ ثبت"
                   class="rounded-xl border border-amber-300/80 bg-white px-3 py-2.5 text-xs font-semibold outline-none transition focus:border-amber-500 dark:border-amber-800 dark:bg-slate-900">
            <input type="text" wire:model.blur="ownerAddress" placeholder="نشانی کامل"
                   class="rounded-xl border border-amber-300/80 bg-white px-3 py-2.5 text-xs font-semibold outline-none transition focus:border-amber-500 dark:border-amber-800 dark:bg-slate-900">
        </div>
        <button type="button" wire:click="saveOwner" wire:loading.attr="disabled" wire:target="saveOwner"
                class="mt-3 inline-flex items-center gap-1.5 rounded-xl bg-amber-500 px-4 py-2 text-[11px] font-extrabold text-white shadow-sm transition hover:bg-amber-600 active:scale-95 disabled:opacity-60">
            <x-icon name="check" class="size-3.5" />
            ذخیرهٔ اطلاعات مالک
        </button>
        <p class="mt-2 text-[10px] font-bold text-amber-600/90 dark:text-amber-400/90">کارت‌های تماس بخش ۱۷ (ایمیل، تلفن، اینستاگرام) از تنظیمات صفحهٔ اصلی ← فوتر خوانده می‌شوند.</p>
    </div>

    {{-- ── sections list ── --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="scroll-slim max-h-[62vh] overflow-y-auto">
            <table class="w-full text-right text-xs">
                <thead class="sticky top-0 bg-slate-50 text-[10px] font-extrabold text-slate-500 dark:bg-slate-800/80 dark:text-slate-300">
                    <tr>
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">بخش</th>
                        <th class="px-4 py-3">انکر</th>
                        <th class="px-4 py-3">وضعیت</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($sections as $section)
                        <tr wire:key="term-{{ $section->id }}" class="transition hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-2.5 font-black text-slate-300 dark:text-slate-600">{{ \App\Support\Fmt::toFa($loop->iteration) }}</td>
                            <td class="max-w-md px-4 py-2.5">
                                <div class="flex items-center gap-2 font-bold">
                                    <x-icon name="{{ $section->icon }}" class="size-3.5 shrink-0 text-primary-500" />
                                    {{ $section->title }}
                                </div>
                                <p class="mt-0.5 truncate text-[10px] text-slate-400">{{ \Illuminate\Support\Str::limit($section->body, 90) }}</p>
                            </td>
                            <td class="px-4 py-2.5"><code class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold dark:bg-slate-800" dir="ltr">#{{ $section->slug }}</code></td>
                            <td class="px-4 py-2.5">
                                <button type="button" wire:click="toggleActive({{ $section->id }})"
                                        class="rounded-full px-2 py-0.5 text-[9px] font-black {{ $section->is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}"
                                        aria-label="تغییر وضعیت نمایش">
                                    {{ $section->is_active ? 'نمایش' : 'پنهان' }}
                                </button>
                            </td>
                            <td class="px-4 py-2.5">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" wire:click="moveUp({{ $section->id }})" @class(['opacity-30' => $loop->first])
                                            class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800" aria-label="حرکت به بالا">
                                        <x-icon name="arrow-up" class="size-3.5" />
                                    </button>
                                    <button type="button" wire:click="moveDown({{ $section->id }})" @class(['opacity-30' => $loop->last])
                                            class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800" aria-label="حرکت به پایین">
                                        <x-icon name="arrow-down" class="size-3.5" />
                                    </button>
                                    <button type="button" wire:click="openEdit({{ $section->id }})"
                                            class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-primary-50 hover:text-primary-600 dark:hover:bg-primary-950/40" aria-label="ویرایش">
                                        <x-icon name="edit" class="size-3.5" />
                                    </button>
                                    <button type="button" wire:click="deleteSection({{ $section->id }})"
                                            wire:confirm="حذف بخش «{{ $section->title }}»؟ این بخش از صفحهٔ قوانین پاک می‌شود."
                                            class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-500 dark:hover:bg-rose-950/40" aria-label="حذف">
                                        <x-icon name="trash" class="size-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-[11px] font-bold text-slate-400">بخشی یافت نشد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ── edit / create modal ── --}}
    @if ($modalOpen)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-sm"
             x-data x-on:keydown.escape.window="$wire.closeModal()">
            <div class="my-8 w-full max-w-3xl rounded-3xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                    <h2 class="flex items-center gap-2 text-sm font-extrabold">
                        <x-icon name="{{ $editingId ? 'edit' : 'plus' }}" class="size-4 text-primary-600" />
                        {{ $editingId ? 'ویرایش بخش قوانین' : 'بخش جدید قوانین' }}
                    </h2>
                    <button type="button" wire:click="closeModal" class="grid size-9 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بستن">
                        <x-icon name="x" class="size-4" />
                    </button>
                </div>

                <div class="space-y-4 px-5 py-5">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-[11px] font-bold text-slate-500">عنوان بخش *</label>
                            <input type="text" wire:model.blur="title" placeholder="مثلاً: ۱۸. شرایط ویژهٔ کمپین‌ها"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                            @error('title') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-bold text-slate-500">آیکون (نام آیکون‌های lucide: store، wallet، percent، …)</label>
                            <input type="text" wire:model.blur="icon" dir="ltr"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                        </div>
                    </div>

                    @unless ($editingId)
                        <div>
                            <label class="mb-1 block text-[11px] font-bold text-slate-500">شناسهٔ انکر (لینک مستقیم: /terms#… — فقط حروف انگلیسی، عدد و خط تیره) *</label>
                            <input type="text" wire:model.blur="slug" dir="ltr" placeholder="campaigns"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                            @error('slug') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    @else
                        <p class="rounded-xl bg-slate-50 px-3 py-2.5 text-[11px] font-bold text-slate-500 dark:bg-slate-800/60">انکر این بخش: <code dir="ltr">#{{ $slug }}</code> — برای حفظ لینک‌های مستقیم قابل تغییر نیست.</p>
                    @endunless

                    <div>
                        <label class="mb-1 block text-[11px] font-bold text-slate-500">مقدمهٔ بخش (اختیاری — یک خط بالای فهرست)</label>
                        <input type="text" wire:model.blur="lead"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                    </div>

                    <div>
                        <label class="mb-1 block text-[11px] font-bold text-slate-500">متن بخش *</label>
                        <p class="mb-1.5 rounded-lg bg-slate-50 px-3 py-2 text-[10px] leading-5 text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                            هر خط = یک بند شماره‌دار. خطی که با <code dir="ltr">- </code> شروع شود، زیرمورد خط‌چینِ بند قبلی می‌شود. تگ <code dir="ltr">&lt;b&gt;</code> برای پررنگ‌کردن مجاز است.
                        </p>
                        <textarea rows="14" wire:model.blur="body"
                                  class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold leading-6 outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800"></textarea>
                        @error('body') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <label class="flex w-fit items-center gap-2 text-xs font-bold text-slate-600 dark:text-slate-300">
                        <input type="checkbox" wire:model="isActive" class="size-4 rounded accent-primary-600">
                        نمایش این بخش در صفحهٔ قوانین
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                    <button type="button" wire:click="closeModal"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-extrabold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                        انصراف
                    </button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-primary-600 px-5 py-2.5 text-[11px] font-extrabold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 active:scale-95 disabled:opacity-60">
                        <span wire:loading wire:target="save" class="size-3.5 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                        ذخیرهٔ بخش
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
