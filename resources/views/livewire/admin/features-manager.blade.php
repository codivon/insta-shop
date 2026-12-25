{{-- Admin — «مدیریت امکانات» (v0.57.0): full CRUD over the /features
     catalog — groups (icon+title+desc) and their items (title+hint),
     toggles for وضعیت نمایش, up/down reordering, guarded deletes.
     Public page = active groups with active items only. --}}
<div class="ip-fade-up space-y-4">

    {{-- ── page head ── --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <span class="grid size-10 place-items-center rounded-2xl bg-primary-100 text-primary-600 dark:bg-primary-950/60 dark:text-primary-400">
                <x-icon name="layout-grid" class="size-5" />
            </span>
            <div>
                <h1 class="text-base font-extrabold leading-6">مدیریت امکانات</h1>
                <p class="text-[11px] text-slate-400">فهرست کامل امکانات <a href="{{ route('features') }}" target="_blank" class="text-primary-600 underline" dir="ltr">/features</a> — گروه‌ها و امکان‌های جدید، ویرایش، حذف و وضعیت نمایش</p>
            </div>
        </div>
        <button type="button" wire:click="openGroupCreate"
                class="inline-flex items-center gap-1.5 rounded-2xl bg-primary-600 px-3.5 py-2.5 text-[11px] font-extrabold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 active:scale-95">
            <x-icon name="plus" class="size-3.5" />
            گروه جدید
        </button>
    </div>

    {{-- ── legend ── --}}
    <p class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-[10.5px] leading-6 text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
        <span class="font-extrabold">خوب است بدانید:</span>
        خاموش‌کردن یک گروه یا امکان فقط آن را از صفحهٔ عمومی پنهان می‌کند (حذف نمی‌شود)؛
        گروهِ خاموش با همهٔ امکان‌هایش از صفحهٔ /features حذف می‌شود.
    </p>

    {{-- ── groups list ── --}}
    <div class="space-y-4">
        @forelse ($groups as $group)
            <div wire:key="fgroup-{{ $group->id }}"
                 class="overflow-hidden rounded-2xl border bg-white shadow-sm transition {{ $group->is_active ? 'border-slate-200 dark:border-slate-800 dark:bg-slate-900' : 'border-dashed border-slate-300 opacity-90 dark:border-slate-700 dark:bg-slate-900' }}">
                {{-- group header --}}
                <div class="flex flex-wrap items-center gap-2.5 border-b border-slate-100 bg-slate-50/70 px-4 py-3 dark:border-slate-800 dark:bg-slate-900/60">
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl text-white shadow-md shadow-primary-600/20" style="background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D));">
                        <x-icon name="{{ $group->icon }}" class="size-4.5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="truncate text-xs font-black">{{ $group->title }}</span>
                            <span class="rounded-full bg-primary-50 px-2 py-0.5 text-[9px] font-black text-primary-600 dark:bg-primary-950/60 dark:text-primary-300">{{ \App\Support\Fmt::toFa($group->items->count()) }} امکان</span>
                            @unless ($group->is_active)
                                <span class="rounded-full bg-slate-200 px-2 py-0.5 text-[9px] font-black text-slate-500 dark:bg-slate-800 dark:text-slate-400">پنهان</span>
                            @endunless
                        </div>
                        @if ($group->desc)
                            <p class="mt-0.5 truncate text-[10px] text-slate-400">{{ $group->desc }}</p>
                        @endif
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                        <button type="button" wire:click="toggleGroup({{ $group->id }})"
                                class="rounded-lg px-2 py-1.5 text-[9px] font-black transition {{ $group->is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}"
                                aria-label="تغییر وضعیت نمایش">
                            {{ $group->is_active ? 'نمایش' : 'پنهان' }}
                        </button>
                        <button type="button" wire:click="moveGroupUp({{ $group->id }})" @class(['opacity-30' => $loop->first])
                                class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800" aria-label="حرکت به بالا">
                            <x-icon name="arrow-up" class="size-3.5" />
                        </button>
                        <button type="button" wire:click="moveGroupDown({{ $group->id }})" @class(['opacity-30' => $loop->last])
                                class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800" aria-label="حرکت به پایین">
                            <x-icon name="arrow-down" class="size-3.5" />
                        </button>
                        <button type="button" wire:click="openItemCreate({{ $group->id }})"
                                class="grid size-8 place-items-center rounded-lg bg-primary-50 text-primary-600 transition hover:bg-primary-100 dark:bg-primary-950/40 dark:text-primary-300 dark:hover:bg-primary-900/50" aria-label="افزودن امکان">
                            <x-icon name="plus" class="size-3.5" />
                        </button>
                        <button type="button" wire:click="openGroupEdit({{ $group->id }})"
                                class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-primary-50 hover:text-primary-600 dark:hover:bg-primary-950/40" aria-label="ویرایش گروه">
                            <x-icon name="edit" class="size-3.5" />
                        </button>
                        <button type="button" wire:click="deleteGroup({{ $group->id }})"
                                wire:confirm="گروه «{{ $group->title }}» با همهٔ امکان‌های داخلش حذف شود؟"
                                class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-500 dark:hover:bg-rose-950/40" aria-label="حذف گروه">
                            <x-icon name="trash" class="size-3.5" />
                        </button>
                    </div>
                </div>

                {{-- items --}}
                <div class="scroll-slim max-h-96 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($group->items as $item)
                        <div wire:key="fitem-{{ $item->id }}" class="flex items-start gap-3 px-4 py-2.5 transition hover:bg-slate-50/70 dark:hover:bg-slate-800/40 {{ $item->is_active ? '' : 'opacity-60' }}">
                            <span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400">
                                <x-icon name="check" class="size-3.5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-[12px] font-extrabold leading-6">{{ $item->title }}</p>
                                @if ($item->hint)
                                    <p class="mt-0.5 text-[10.5px] leading-5 text-slate-500 dark:text-slate-400">{{ $item->hint }}</p>
                                @endif
                            </div>
                            <div class="flex shrink-0 items-center gap-1">
                                <button type="button" wire:click="toggleItem({{ $item->id }})"
                                        class="rounded-lg px-2 py-1 text-[9px] font-black transition {{ $item->is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}"
                                        aria-label="تغییر وضعیت">
                                    {{ $item->is_active ? 'فعال' : 'غیرفعال' }}
                                </button>
                                <button type="button" wire:click="moveItemUp({{ $item->id }})" @class(['opacity-30' => $loop->first])
                                        class="grid size-7 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800" aria-label="بالا">
                                    <x-icon name="arrow-up" class="size-3" />
                                </button>
                                <button type="button" wire:click="moveItemDown({{ $item->id }})" @class(['opacity-30' => $loop->last])
                                        class="grid size-7 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800" aria-label="پایین">
                                    <x-icon name="arrow-down" class="size-3" />
                                </button>
                                <button type="button" wire:click="openItemEdit({{ $item->id }})"
                                        class="grid size-7 place-items-center rounded-lg text-slate-400 transition hover:bg-primary-50 hover:text-primary-600 dark:hover:bg-primary-950/40" aria-label="ویرایش">
                                    <x-icon name="edit" class="size-3" />
                                </button>
                                <button type="button" wire:click="deleteItem({{ $item->id }})"
                                        wire:confirm="امکان «{{ $item->title }}» حذف شود؟"
                                        class="grid size-7 place-items-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-500 dark:hover:bg-rose-950/40" aria-label="حذف">
                                    <x-icon name="trash" class="size-3" />
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="px-4 py-6 text-center text-[11px] font-bold text-slate-400">هنوز امکانی در این گروه ثبت نشده — با «+» اضافه کنید.</div>
                    @endforelse
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center dark:border-slate-700 dark:bg-slate-900">
                <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                    <x-icon name="layout-grid" class="size-7" />
                </span>
                <p class="mt-3 text-sm font-bold text-slate-500">هنوز گروهی ساخته نشده</p>
                <p class="mt-1 text-xs text-slate-400">با «گروه جدید» اولین گروه امکانات را بسازید تا صفحهٔ /features پر شود.</p>
            </div>
        @endforelse
    </div>

    {{-- ═══════════════ GROUP modal ═══════════════ --}}
    @if ($groupModalOpen)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-sm"
             x-data x-on:keydown.escape.window="$wire.closeGroupModal()">
            <div class="my-8 w-full max-w-2xl rounded-3xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                    <h2 class="flex items-center gap-2 text-sm font-extrabold">
                        <x-icon name="{{ $editingGroupId ? 'edit' : 'plus' }}" class="size-4 text-primary-600" />
                        {{ $editingGroupId ? 'ویرایش گروه' : 'گروه جدید' }}
                    </h2>
                    <button type="button" wire:click="closeGroupModal" class="grid size-9 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بستن">
                        <x-icon name="x" class="size-4" />
                    </button>
                </div>

                <div class="space-y-4 px-5 py-5">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-[11px] font-bold text-slate-500">عنوان گروه *</label>
                            <input type="text" wire:model.blur="groupTitle" maxlength="120" placeholder="مثلاً: فروش و پرداخت"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                            @error('groupTitle') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-bold text-slate-500">آیکون (نام لاتین)</label>
                            <input type="text" wire:model.blur="groupIcon" maxlength="40" list="ip-icon-suggestions" dir="ltr" placeholder="store"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                            <datalist id="ip-icon-suggestions">
                                @foreach ($suggestedIcons as $name)
                                    <option value="{{ $name }}"></option>
                                @endforeach
                            </datalist>
                            @error('groupIcon') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-[11px] font-bold text-slate-500">توضیح کوتاه (زیر عنوان گروه)</label>
                        <input type="text" wire:model.blur="groupDesc" maxlength="300" placeholder="مثلاً: هر چیزی که برای راه‌اندازی فروشگاه لازم است"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                        @error('groupDesc') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <label class="flex items-center gap-2 text-xs font-bold text-slate-600 dark:text-slate-300">
                        <input type="checkbox" wire:model="groupActive" class="size-4 rounded accent-primary-600">
                        نمایش در صفحهٔ عمومی /features
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                    <button type="button" wire:click="closeGroupModal"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-extrabold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                        انصراف
                    </button>
                    <button type="button" wire:click="saveGroup" wire:loading.attr="disabled" wire:target="saveGroup"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-primary-600 px-5 py-2.5 text-[11px] font-extrabold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 active:scale-95 disabled:opacity-60">
                        <span wire:loading wire:target="saveGroup" class="size-3.5 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                        ذخیرهٔ گروه
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ═══════════════ ITEM modal ═══════════════ --}}
    @if ($itemModalOpen)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-sm"
             x-data x-on:keydown.escape.window="$wire.closeItemModal()">
            <div class="my-8 w-full max-w-2xl rounded-3xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                    <h2 class="flex items-center gap-2 text-sm font-extrabold">
                        <x-icon name="{{ $editingItemId ? 'edit' : 'plus' }}" class="size-4 text-emerald-600" />
                        {{ $editingItemId ? 'ویرایش امکان' : 'امکان جدید' }}
                    </h2>
                    <button type="button" wire:click="closeItemModal" class="grid size-9 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بستن">
                        <x-icon name="x" class="size-4" />
                    </button>
                </div>

                <div class="space-y-4 px-5 py-5">
                    <div>
                        <label class="mb-1 block text-[11px] font-bold text-slate-500">گروه *</label>
                        <select wire:model="itemGroupId"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                            @foreach ($groups as $g)
                                <option value="{{ $g->id }}">{{ $g->title }}</option>
                            @endforeach
                        </select>
                        @error('itemGroupId') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-[11px] font-bold text-slate-500">عنوان امکان *</label>
                        <input type="text" wire:model.blur="itemTitle" maxlength="160" placeholder="مثلاً: تسهیم مستقیم (واریز فوری به حساب شما)"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                        @error('itemTitle') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-[11px] font-bold text-slate-500">توضیح تکمیلی (زیر عنوان)</label>
                        <textarea rows="3" wire:model.blur="itemHint" maxlength="300" placeholder="مثلاً: سهم فروشنده هنگام پرداخت، مستقیم به حساب ثبت‌شده‌اش واریز می‌شود"
                                  class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold leading-6 outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800"></textarea>
                        @error('itemHint') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <label class="flex items-center gap-2 text-xs font-bold text-slate-600 dark:text-slate-300">
                        <input type="checkbox" wire:model="itemActive" class="size-4 rounded accent-emerald-600">
                        فعال (نمایش در صفحهٔ /features)
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                    <button type="button" wire:click="closeItemModal"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-extrabold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                        انصراف
                    </button>
                    <button type="button" wire:click="saveItem" wire:loading.attr="disabled" wire:target="saveItem"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-5 py-2.5 text-[11px] font-extrabold text-white shadow-md shadow-emerald-600/25 transition hover:bg-emerald-700 active:scale-95 disabled:opacity-60">
                        <span wire:loading wire:target="saveItem" class="size-3.5 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                        ذخیرهٔ امکان
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
