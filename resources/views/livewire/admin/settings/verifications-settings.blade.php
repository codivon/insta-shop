<div class="ip-fade-up space-y-4">

    {{-- ── flash ── --}}
    @if (session('admin-verifications-flash'))
        <div class="flex items-center gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-300" x-data x-init="setTimeout(() => $el.remove(), 4000)">
            <x-icon name="circle-check" class="size-4.5 shrink-0" />
            {{ session('admin-verifications-flash') }}
        </div>
    @endif

    {{-- ── header ── --}}
    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-900">
        <div>
            <h2 class="flex items-center gap-2 text-base font-black">
                <x-icon name="shield" class="size-5 text-primary-600 dark:text-primary-400" />
                مجوزها
            </h2>
            <p class="mt-1 text-xs leading-6 text-slate-500 dark:text-slate-400">
                مجوزهای تصویری (نماد اعتماد، گواهی‌ها) در فوتر سایت نمایش داده می‌شوند و کدهای HTML (تأییدیه‌ها و اسکریپت‌ها) در صفحهٔ سایت قرار می‌گیرند.
            </p>
        </div>
        <button type="button" wire:click="create"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary-600 px-4 py-2.5 text-sm font-bold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700">
            <x-icon name="plus" class="size-4" />
            افزودن مجوز جدید
        </button>
    </div>

    {{-- ── entries list ── --}}
    <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        @if ($entries->isEmpty())
            <div class="flex flex-col items-center justify-center gap-3 px-4 py-14 text-center">
                <span class="grid size-14 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                    <x-icon name="shield" class="size-7" />
                </span>
                <p class="text-sm font-bold">هنوز هیچ مجوزی ثبت نشده است</p>
                <p class="max-w-sm text-xs leading-6 text-slate-400">با «افزودن مجوز جدید» نماد اعتماد، گواهی‌ها یا کدهای تأیید مالکیت (مثل Google Search Console) را اضافه کنید.</p>
            </div>
        @else
            <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach ($entries as $entry)
                    <li wire:key="verification-{{ $entry->id }}" class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                            @if ($entry->type === 'image')
                                @if ($entry->imageUrl())
                                    <img src="{{ $entry->imageUrl() }}" alt="{{ $entry->title }}" class="size-8 rounded-lg object-contain">
                                @else
                                    <x-icon name="image" class="size-5 text-slate-400" />
                                @endif
                            @else
                                <x-icon name="code" class="size-5 text-slate-400" />
                            @endif
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-bold">{{ $entry->title }}</p>
                                <span class="rounded-md px-1.5 py-0.5 text-[9px] font-black {{ $entry->type === 'image'
                                    ? 'bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300'
                                    : 'bg-violet-100 text-violet-700 dark:bg-violet-950 dark:text-violet-300' }}">
                                    {{ $entry->type === 'image' ? 'تصویر' : 'کد HTML' }}
                                </span>
                                @if ($entry->type === 'image' && $entry->link)
                                    <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[9px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-400" dir="ltr">{{ \Illuminate\Support\Str::limit(parse_url($entry->link, PHP_URL_HOST) ?: $entry->link, 28) }}</span>
                                @endif
                                @if ($entry->type === 'html')
                                    <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[9px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-400">{{ $entry->position === 'head' ? 'داخل head' : 'انتهای body' }}</span>
                                @endif
                                <span class="rounded-md px-1.5 py-0.5 text-[9px] font-black {{ $entry->is_active
                                    ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'
                                    : 'bg-slate-100 text-slate-400 dark:bg-slate-800' }}">
                                    {{ $entry->is_active ? 'فعال' : 'غیرفعال' }}
                                </span>
                            </div>
                            @if ($entry->type === 'html')
                                <p class="mt-1 max-h-10 overflow-hidden break-all font-mono text-[10px] leading-5 text-slate-400" dir="ltr">{{ \Illuminate\Support\Str::limit(trim(strip_tags($entry->code) ?: $entry->code), 90) }}</p>
                            @endif
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            {{-- active toggle --}}
                            <button type="button" wire:click="toggle({{ $entry->id }})"
                                    class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors duration-300 {{ $entry->is_active ? 'bg-emerald-600' : 'bg-slate-300 dark:bg-slate-700' }}"
                                    aria-label="{{ $entry->is_active ? 'غیرفعال کردن' : 'فعال کردن' }} {{ $entry->title }}"
                                    title="{{ $entry->is_active ? 'غیرفعال کردن' : 'فعال کردن' }}">
                                <span class="absolute start-0.5 top-1/2 size-5 -translate-y-1/2 rounded-full bg-white shadow-md transition-all duration-300 {{ $entry->is_active ? 'start-[calc(100%-1.375rem)]' : '' }}"></span>
                            </button>
                            <button type="button" wire:click="edit({{ $entry->id }})"
                                    class="grid size-9 place-items-center rounded-xl border border-slate-200 text-slate-500 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-700 dark:text-slate-400"
                                    aria-label="ویرایش {{ $entry->title }}">
                                <x-icon name="edit" class="size-4" />
                            </button>
                            <button type="button" wire:click="delete({{ $entry->id }})"
                                    wire:confirm="مجوز «{{ $entry->title }}» حذف شود؟"
                                    class="grid size-9 place-items-center rounded-xl border border-slate-200 text-slate-500 transition hover:border-rose-300 hover:text-rose-600 dark:border-slate-700 dark:text-slate-400"
                                    aria-label="حذف {{ $entry->title }}">
                                <x-icon name="trash" class="size-4" />
                            </button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- ── add/edit modal ── --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 backdrop-blur-sm sm:items-center" wire:key="verification-modal">
            <div class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-t-3xl bg-white p-5 shadow-2xl sm:rounded-3xl dark:bg-slate-900">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-base font-black">{{ $editingId ? 'ویرایش مجوز' : 'افزودن مجوز جدید' }}</h3>
                    <button type="button" wire:click="$set('showModal', false)" class="grid size-9 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بستن">
                        <x-icon name="x" class="size-5" />
                    </button>
                </div>

                <form wire:submit="save" class="space-y-4">
                    <div>
                        <label class="mb-1.5 block text-xs font-bold">نام مجوز</label>
                        <input type="text" wire:model="title" placeholder="مثال: نماد اعتماد الکترونیکی"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-500/15 dark:border-slate-700 dark:bg-slate-950">
                        @error('title') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    {{-- type selector --}}
                    <div>
                        <label class="mb-1.5 block text-xs font-bold">نوع مجوز</label>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border p-3 transition {{ $type === 'image'
                                ? 'border-primary-500 bg-primary-50 ring-1 ring-primary-500/30 dark:bg-primary-950/40'
                                : 'border-slate-200 hover:border-slate-300 dark:border-slate-700' }}">
                                <input type="radio" class="sr-only" wire:model.live="type" value="image">
                                <span class="grid size-8 shrink-0 place-items-center rounded-lg {{ $type === 'image' ? 'bg-primary-600 text-white' : 'bg-slate-100 text-slate-500 dark:bg-slate-800' }}">
                                    <x-icon name="image" class="size-4" />
                                </span>
                                <span class="text-xs font-bold">تصویر</span>
                            </label>
                            <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border p-3 transition {{ $type === 'html'
                                ? 'border-primary-500 bg-primary-50 ring-1 ring-primary-500/30 dark:bg-primary-950/40'
                                : 'border-slate-200 hover:border-slate-300 dark:border-slate-700' }}">
                                <input type="radio" class="sr-only" wire:model.live="type" value="html">
                                <span class="grid size-8 shrink-0 place-items-center rounded-lg {{ $type === 'html' ? 'bg-primary-600 text-white' : 'bg-slate-100 text-slate-500 dark:bg-slate-800' }}">
                                    <x-icon name="code" class="size-4" />
                                </span>
                                <span class="text-xs font-bold">کد HTML</span>
                            </label>
                        </div>
                    </div>

                    {{-- ── IMAGE fields ── --}}
                    @if ($type === 'image')
                        <div>
                            <label class="mb-1.5 block text-xs font-bold">منبع تصویر</label>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border p-2.5 text-xs font-bold transition {{ $source === 'upload'
                                    ? 'border-primary-500 bg-primary-50 dark:bg-primary-950/40' : 'border-slate-200 dark:border-slate-700' }}">
                                    <input type="radio" class="sr-only" wire:model.live="source" value="upload">
                                    <x-icon name="upload" class="size-4" />
                                    آپلود مستقیم
                                </label>
                                <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border p-2.5 text-xs font-bold transition {{ $source === 'url'
                                    ? 'border-primary-500 bg-primary-50 dark:bg-primary-950/40' : 'border-slate-200 dark:border-slate-700' }}">
                                    <input type="radio" class="sr-only" wire:model.live="source" value="url">
                                    <x-icon name="external-link" class="size-4" />
                                    آدرس تصویر
                                </label>
                            </div>
                        </div>

                        @if ($source === 'upload')
                            <div>
                                <label class="mb-1.5 block text-xs font-bold">فایل تصویر</label>
                                <input type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                       wire:model="image"
                                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-xs shadow-sm file:me-3 file:rounded-lg file:border-0 file:bg-primary-600 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-white dark:border-slate-700 dark:bg-slate-950">
                                @error('image') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                                @if ($image)
                                    <img src="{{ $image->temporaryUrl() }}" alt="پیش‌نمایش" class="mt-2 max-h-24 rounded-xl border border-slate-200 object-contain p-2 dark:border-slate-700">
                                @elseif ($editingId)
                                    @php($current = \App\Models\Verification::find($editingId))
                                    @if ($current?->imageUrl())
                                        <img src="{{ $current->imageUrl() }}" alt="تصویر فعلی" class="mt-2 max-h-24 rounded-xl border border-slate-200 object-contain p-2 dark:border-slate-700">
                                    @endif
                                @endif
                            </div>
                        @else
                            <div>
                                <label class="mb-1.5 block text-xs font-bold">آدرس تصویر (URL)</label>
                                <input type="url" dir="ltr" wire:model="imageUrl" placeholder="https://example.com/badge.png"
                                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-left font-mono text-xs shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-500/15 dark:border-slate-700 dark:bg-slate-950">
                                @error('imageUrl') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                            </div>
                        @endif

                        <div>
                            <label class="mb-1.5 block text-xs font-bold">لینک مجوز (اختیاری — با کلیک روی تصویر باز می‌شود)</label>
                            <input type="url" dir="ltr" wire:model="link" placeholder="https://trustseal.enamad.ir/?id=..."
                                   class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-left font-mono text-xs shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-500/15 dark:border-slate-700 dark:bg-slate-950">
                            @error('link') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    @else
                        {{-- ── HTML fields ── --}}
                        <div>
                            <label class="mb-1.5 block text-xs font-bold">کد HTML / اسکریپت</label>
                            <textarea rows="5" dir="ltr" wire:model="code" placeholder="<meta name='google-site-verification' content='...' />"
                                      class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 font-mono text-xs shadow-sm focus:border-primary-500 focus:ring-4 focus:ring-primary-500/15 dark:border-slate-700 dark:bg-slate-950"></textarea>
                            @error('code') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold">محل قرارگیری کد</label>
                            <select wire:model="position"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-primary-500 dark:border-slate-700 dark:bg-slate-950">
                                <option value="head">داخل head (تگ‌های تأیید و متا)</option>
                                <option value="body_end">انتهای body (ویجت‌ها و اسکریپت‌ها)</option>
                            </select>
                        </div>
                    @endif

                    <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-3 dark:border-slate-700">
                        <span class="text-xs font-bold">نمایش فعال</span>
                        <label class="inline-flex shrink-0 cursor-pointer items-center">
                            <input type="checkbox" class="peer sr-only" wire:model="isActive">
                            <span class="relative inline-flex h-6 w-11 items-center rounded-full bg-slate-300 transition-colors duration-300 after:absolute after:start-0.5 after:top-1/2 after:size-5 after:-translate-y-1/2 after:rounded-full after:bg-white after:shadow-md after:transition-all after:duration-300 peer-checked:bg-emerald-600 peer-checked:after:start-[calc(100%-1.375rem)] dark:bg-slate-700"></span>
                        </label>
                    </div>

                    <div class="flex gap-2 pt-1">
                        <button type="submit" wire:loading.attr="disabled"
                                class="flex-1 rounded-xl bg-primary-600 px-4 py-3 text-sm font-bold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 disabled:opacity-50">
                            {{ $editingId ? 'ذخیره تغییرات' : 'افزودن مجوز' }}
                            <span wire:loading wire:target="save" class="inline-block size-3.5 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                        </button>
                        <button type="button" wire:click="$set('showModal', false)"
                                class="rounded-xl border border-slate-300 px-4 py-3 text-sm font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                            انصراف
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
