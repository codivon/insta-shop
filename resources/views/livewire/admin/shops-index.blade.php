<div class="ip-fade-up space-y-4">


    {{-- ── درخواست‌های برداشت کیف پول (pending withdrawals) ── --}}
    @if ($withdrawals->isNotEmpty())
        <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-4 shadow-sm sm:p-5 dark:border-amber-900 dark:bg-amber-950/20">
            <div class="flex items-center justify-between gap-2">
                <h3 class="flex items-center gap-2 text-sm font-extrabold text-amber-700 dark:text-amber-300">
                    <span class="grid size-8 place-items-center rounded-xl bg-amber-100 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400">
                        <x-icon name="wallet" class="size-4" />
                    </span>
                    درخواست‌های برداشت کیف پول
                </h3>
                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-black text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">
                    {{ \App\Support\Fmt::fa($withdrawals->count()) }} درخواست در انتظار
                </span>
            </div>

            <div class="mt-3 space-y-2">
                @foreach ($withdrawals as $tx)
                    <div class="flex flex-col gap-2 rounded-2xl border border-amber-200/80 bg-white p-3 sm:flex-row sm:items-center dark:border-amber-900/60 dark:bg-slate-900" wire:key="wd-{{ $tx->id }}">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5 text-xs font-extrabold">
                                {{ $tx->wallet->seller?->full_name ?? 'فروشنده #'.$tx->wallet->seller_id }}
                                <span class="rounded-lg bg-slate-100 px-2 py-0.5 text-[10px] font-black text-amber-600 dark:bg-slate-800 dark:text-amber-300" dir="ltr">
                                    {{ \App\Support\Fmt::money($tx->amount) }}
                                </span>
                            </div>
                            <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[10px] font-semibold text-slate-400" dir="auto">
                                <span>شبا: <span dir="ltr" class="font-bold text-slate-500 dark:text-slate-300">{{ $tx->sheba }}</span></span>
                                <span>· {{ \App\Support\JDate::dateTime($tx->created_at) }}</span>
                            </div>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <button type="button" wire:click="approveWithdrawal({{ $tx->id }})" wire:loading.attr="disabled"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-[11px] font-bold text-white shadow-md shadow-emerald-600/25 transition hover:bg-emerald-700 disabled:opacity-50">
                                <span wire:loading wire:target="approveWithdrawal({{ $tx->id }})" class="inline-block size-3 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                                تأیید و واریز
                            </button>
                            <button type="button" wire:click="rejectWithdrawal({{ $tx->id }})" wire:loading.attr="disabled"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-white px-3.5 py-2 text-[11px] font-bold text-rose-600 transition hover:bg-rose-50 disabled:opacity-50 dark:border-rose-900 dark:bg-slate-900 dark:text-rose-400">
                                رد
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ── toolbar ── --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5 dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="relative w-full lg:max-w-xs">
                <x-icon name="search" class="absolute right-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                <input type="search" wire:model.live.debounce.350ms="search" placeholder="نام فروشگاه، اسلاگ یا موبایل فروشنده…"
                       class="w-full rounded-2xl border border-slate-200 bg-slate-50 py-2.5 pl-4 pr-10 text-sm shadow-sm transition focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:focus:bg-slate-800"
                       aria-label="جستجوی فروشگاه">
                <span wire:loading wire:target="search" class="absolute left-3 top-1/2 -translate-y-1/2">
                    <x-icon name="rotate" class="size-4 animate-spin text-primary-500" />
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="فیلتر وضعیت">
                @foreach ([
                    ['key' => 'all',    'label' => 'همه ('.\App\Support\Fmt::fa($stats['all']).')'],
                    ['key' => 'active', 'label' => 'فعال ('.\App\Support\Fmt::fa($stats['active']).')'],
                    ['key' => 'paused', 'label' => 'متوقف ('.\App\Support\Fmt::fa($stats['paused']).')'],
                ] as $tab)
                    <button type="button" wire:click="$set('status', '{{ $tab['key'] }}')"
                            class="rounded-xl px-3.5 py-2 text-xs font-bold transition {{ $status === $tab['key']
                                ? 'bg-primary-600 text-white shadow-md shadow-primary-600/25'
                                : 'bg-slate-100 text-slate-500 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}">
                        {{ $tab['label'] }}
                    </button>
                @endforeach
                <button type="button" wire:click="openShopCreate"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-primary-600 px-3.5 py-2 text-xs font-bold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700">
                    <x-icon name="plus" class="size-4" />
                    افزودن فروشگاه
                </button>
            </div>
        </div>
    </div>

    {{-- ── table ── --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        @if ($shops->isEmpty())
            <div class="flex flex-col items-center gap-3 py-16 text-center">
                <span class="grid size-14 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                    <x-icon name="store" class="size-7" />
                </span>
                <p class="text-sm font-bold text-slate-500">فروشگاهی یافت نشد</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-right text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/60 text-[11px] text-slate-400 dark:border-slate-800 dark:bg-slate-800/40">
                            <th class="px-5 py-3 font-semibold">فروشگاه</th>
                            <th class="px-3 py-3 font-semibold">فروشنده</th>
                            <th class="px-3 py-3 font-semibold">محصولات</th>
                            <th class="px-3 py-3 font-semibold">وضعیت فروشگاه</th>
                            <th class="px-3 py-3 font-semibold">وضعیت فروشنده</th>
                            <th class="px-3 py-3 font-semibold">عضویت</th>
                            <th class="px-5 py-3 font-semibold">اقدام</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-800/60">
                        @foreach ($shops as $shop)
                            <tr class="transition hover:bg-slate-50 dark:hover:bg-slate-800/40" wire:key="sh-{{ $shop->id }}">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="grid size-9 shrink-0 place-items-center overflow-hidden rounded-xl bg-primary-100 text-primary-600 dark:bg-primary-950 dark:text-primary-400">
                                            @if ($shop->logo_path)
                                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($shop->logo_path) }}" alt="لوگو {{ $shop->name }}" class="size-full object-cover">
                                            @else
                                                <x-icon name="store" class="size-4" />
                                            @endif
                                        </span>
                                        <div>
                                            {{-- v0.69.0 — کلیک روی فروشگاه = صفحهٔ کامل آن (آمار/نمودار/کیف پول) --}}
                                            <a href="{{ route('admin.shops.show', $shop->id) }}" wire:navigate
                                               class="block text-xs font-bold transition hover:text-primary-600 dark:hover:text-primary-400">{{ $shop->name }}</a>
                                            <span class="block text-[10px] text-slate-400" dir="ltr">{{ $shop->storefrontHandle() ? '/'.$shop->storefrontHandle() : '/shop/s/'.$shop->slug }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="block text-xs font-semibold">{{ $shop->seller?->full_name ?: 'بدون نام' }}</span>
                                    @if ($shop->seller?->instagram_username)
                                        <span class="flex items-center gap-1 text-[10px] text-slate-400" dir="ltr">
                                            <x-icon name="instagram" class="size-3" />
                                            {{ $shop->seller->instagram_username }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="text-xs font-bold">{{ \App\Support\Fmt::fa($shop->published_products_count) }}</span>
                                    <span class="text-[10px] text-slate-400">/ {{ \App\Support\Fmt::fa($shop->products_count) }}</span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $shop->status === 'active'
                                        ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400'
                                        : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                                        {{ $shop->status === 'active' ? 'فعال' : 'متوقف' }}
                                    </span>
                                </td>
                                <td class="px-3 py-3.5">
                                    @if ($shop->seller)
                                        <span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $shop->seller->statusClasses() }}">{{ $shop->seller->statusLabel() }}</span>
                                    @else
                                        <span class="text-[11px] text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 text-[11px] text-slate-400">{{ \App\Support\JDate::date($shop->created_at) }}</td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-end gap-1">
                                        {{-- v0.69.0 — صفحهٔ کامل فروشگاه (نمای کلی/سفارش‌ها/کیف پول/...) --}}
                                        <a href="{{ route('admin.shops.show', $shop->id) }}" wire:navigate
                                                class="grid size-8 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-700 dark:text-slate-400" aria-label="مشاهدهٔ فروشگاه" title="مشاهدهٔ کامل فروشگاه">
                                            <x-icon name="external-link" class="size-3.5" />
                                        </a>
                                        <button type="button" wire:click="openShopEdit({{ $shop->id }})"
                                                class="grid size-8 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-700 dark:text-slate-400" aria-label="ویرایش فروشگاه" title="ویرایش">
                                            <x-icon name="edit" class="size-3.5" />
                                        </button>
                                        <button type="button" wire:click="toggleStatus({{ $shop->id }})"
                                                wire:confirm="{{ $shop->status === 'active' ? 'فروشگاه «'.$shop->name.'» متوقف شود؟ از دید مشتریان خارج می‌شود.' : 'فروشگاه «'.$shop->name.'» فعال شود؟' }}"
                                                class="rounded-lg px-3 py-1.5 text-[11px] font-bold transition {{ $shop->status === 'active'
                                                    ? 'bg-rose-50 text-rose-600 hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-400'
                                                    : 'bg-emerald-50 text-emerald-600 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:text-emerald-400' }}">
                                            {{ $shop->status === 'active' ? 'توقف' : 'فعال‌سازی' }}
                                        </button>
                                        <button type="button" wire:click="askShopDelete({{ $shop->id }})"
                                                class="grid size-8 place-items-center rounded-lg border border-rose-200 text-rose-500 transition hover:bg-rose-50 dark:border-rose-900 dark:hover:bg-rose-950/40" aria-label="حذف فروشگاه" title="حذف">
                                            <x-icon name="trash" class="size-3.5" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($hasMore)
                <div class="border-t border-slate-100 p-4 text-center dark:border-slate-800">
                    <button type="button" wire:click="loadMore" wire:loading.attr="disabled"
                            class="rounded-xl border border-slate-200 px-5 py-2 text-xs font-bold text-slate-600 transition hover:border-primary-400 hover:text-primary-600 disabled:opacity-50 dark:border-slate-700 dark:text-slate-300">
                        نمایش بیشتر
                    </button>
                </div>
            @endif
        @endif
    </div>

    <p class="text-center text-[11px] text-slate-400">
        نمایش {{ \App\Support\Fmt::fa(min($shops->count(), $perPage)) }} از {{ \App\Support\Fmt::fa($stats['all']) }} فروشگاه
    </p>

    {{-- ═══════════ edit shop modal ═══════════ --}}
    <x-modal-panel open="$wire.editOpen" max-width="md" close-js="__ipOpen = false; $wire.closeShopEdit()">
        <x-slot:header>
            <div class="flex items-center justify-between px-5 py-4">
                <h3 class="flex items-center gap-2 text-sm font-extrabold">
                    <span class="grid size-8 place-items-center rounded-xl bg-primary-600/10 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                        <x-icon name="edit" class="size-4" />
                    </span>
                    ویرایش فروشگاه
                </h3>
                <button type="button" x-on:click="__ipOpen = false; $wire.closeShopEdit()"
                        class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بستن">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
        </x-slot:header>

        <form wire:submit="saveShop" class="space-y-4 px-5 py-5">
            <label class="block">
                <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">نام فروشگاه <span class="text-rose-500">*</span></span>
                <input type="text" wire:model="shopName" maxlength="120"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                @error('shopName') <span class="mt-1 block text-[10px] text-rose-500">{{ $message }}</span> @enderror
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">آیدی اینستاگرام</span>
                    <input type="text" wire:model="shopInstagram" dir="ltr" maxlength="60" placeholder="username"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                    @error('shopInstagram') <span class="mt-1 block text-[10px] text-rose-500">{{ $message }}</span> @enderror
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">تلفن</span>
                    <input type="text" wire:model="shopPhone" dir="ltr" placeholder="09xxxxxxxxx"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                    @error('shopPhone') <span class="mt-1 block text-[10px] text-rose-500">{{ $message }}</span> @enderror
                </label>
            </div>
            <label class="block">
                <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">آدرس</span>
                <input type="text" wire:model="shopAddress" maxlength="300"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                @error('shopAddress') <span class="mt-1 block text-[10px] text-rose-500">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">درباره فروشگاه</span>
                <textarea wire:model="shopAbout" rows="3" maxlength="2000"
                          class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                @error('shopAbout') <span class="mt-1 block text-[10px] text-rose-500">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">وضعیت</span>
                <select wire:model="shopStatus"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-bold shadow-sm focus:border-primary-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                    <option value="active">فعال (قابل مشاهده)</option>
                    <option value="paused">متوقف (خارج از دید)</option>
                </select>
            </label>
            <div class="flex gap-2 pt-1">
                <button type="submit" wire:loading.attr="disabled" wire:target="saveShop"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-primary-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 disabled:opacity-50">
                    <span wire:loading wire:target="saveShop" class="inline-block size-3.5 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                    ذخیره تغییرات
                </button>
                <button type="button" x-on:click="__ipOpen = false; $wire.closeShopEdit()"
                        class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-500 transition hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800">
                    انصراف
                </button>
            </div>
        </form>
    </x-modal-panel>

    {{-- ═══════════ create shop modal ═══════════ --}}
    <x-modal-panel open="$wire.createOpen" max-width="sm" close-js="__ipOpen = false; $wire.closeShopCreate()">
        <x-slot:header>
            <div class="flex items-center justify-between px-5 py-4">
                <h3 class="flex items-center gap-2 text-sm font-extrabold">
                    <span class="grid size-8 place-items-center rounded-xl bg-primary-600/10 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                        <x-icon name="plus" class="size-4" />
                    </span>
                    افزودن فروشگاه جدید
                </h3>
                <button type="button" x-on:click="__ipOpen = false; $wire.closeShopCreate()"
                        class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بستن">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
        </x-slot:header>

        <form wire:submit="createShop" class="space-y-4 px-5 py-5">
            <label class="block">
                <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">فروشنده <span class="text-rose-500">*</span></span>
                <select wire:model="createSellerId"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-bold shadow-sm focus:border-primary-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                    <option value="">انتخاب کنید…</option>
                    @forelse ($this->sellersWithoutShop as $seller)
                        <option value="{{ $seller->id }}">{{ $seller->full_name }} {{ $seller->instagram_username ? '(@'.$seller->instagram_username.')' : '' }}</option>
                    @empty
                        <option value="" disabled>همهٔ فروشنده‌ها فروشگاه دارند</option>
                    @endforelse
                </select>
                @error('createSellerId') <span class="mt-1 block text-[10px] text-rose-500">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">نام فروشگاه <span class="text-rose-500">*</span></span>
                <input type="text" wire:model="createName" maxlength="120" placeholder="مثلاً: فروشگاه @instagram"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                @error('createName') <span class="mt-1 block text-[10px] text-rose-500">{{ $message }}</span> @enderror
            </label>
            <div class="flex gap-2 pt-1">
                <button type="submit" wire:loading.attr="disabled" wire:target="createShop"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-primary-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 disabled:opacity-50">
                    <span wire:loading wire:target="createShop" class="inline-block size-3.5 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                    ایجاد فروشگاه
                </button>
                <button type="button" x-on:click="__ipOpen = false; $wire.closeShopCreate()"
                        class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-500 transition hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800">
                    انصراف
                </button>
            </div>
        </form>
    </x-modal-panel>

    {{-- ═══════════ delete confirm modal ═══════════ --}}
    <x-modal-panel open="$wire.deleteId !== null" max-width="sm" close-js="__ipOpen = false; $wire.cancelShopDelete()" z-class="z-[75]">
        <div class="p-6 text-center">
            <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-rose-50 text-rose-500 dark:bg-rose-950/40">
                <x-icon name="trash" class="size-6" />
            </span>
            <h3 class="mt-4 text-sm font-extrabold">حذف فروشگاه</h3>
            <p class="mt-2 text-[11px] leading-6 text-slate-400">
                با حذف فروشگاه، همهٔ محصولات، دسته‌بندی‌ها، ویژگی‌ها و روش‌های ارسال آن هم حذف می‌شوند. سوابق سفارش‌ها حفظ می‌شوند. این اقدام قابل بازگشت نیست.
            </p>
            <div class="mt-5 flex gap-2">
                <button type="button" wire:click="deleteShop" x-on:click="__ipOpen = false" wire:loading.attr="disabled" wire:target="deleteShop"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-rose-600/25 transition hover:bg-rose-700 disabled:opacity-50">
                    <span wire:loading wire:target="deleteShop" class="inline-block size-3.5 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                    حذف قطعی
                </button>
                <button type="button" x-on:click="__ipOpen = false; $wire.cancelShopDelete()"
                        class="flex-1 rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-500 transition hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800">
                    انصراف
                </button>
            </div>
        </div>
    </x-modal-panel>
</div>

