<div class="ip-fade-up space-y-4">

    {{-- ── header ── --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.users.customers') }}" wire:navigate
               class="grid size-10 place-items-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:border-primary-400 hover:text-primary-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"
               aria-label="بازگشت به مشتریان">
                <x-icon name="chevron-right" class="size-4.5" />
            </a>
            <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-sky-500 to-cyan-600 text-lg font-black text-white shadow-lg shadow-sky-600/25">
                {{ mb_substr($customer->full_name ?: '۹', 0, 1) }}
            </span>
            <div class="min-w-0">
                <h1 class="truncate text-base font-black leading-6">{{ $customer->full_name ?: 'بدون نام' }}</h1>
                <div class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[11px] text-slate-400">
                    <span dir="ltr">{{ \App\Support\Fmt::toFa($customer->phone) }}</span>
                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $customer->statusClasses() }}">{{ $customer->statusLabel() }}</span>
                </div>
            </div>
        </div>

        <span class="inline-flex items-center gap-1.5 self-start rounded-full border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-bold text-slate-500 sm:self-auto dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
            <x-icon name="calendar" class="size-3.5" />
            عضو از {{ \App\Support\JDate::date($customer->created_at) }}
        </span>
    </div>

    {{-- ── tabs ── --}}
    <div class="scrollbar-hide -mx-1 flex gap-1.5 overflow-x-auto px-1" role="tablist" aria-label="بخش‌های صفحه مشتری">
        @foreach ([
            'overview'  => ['نمای کلی', 'chart'],
            'orders'    => ['سفارش‌ها', 'bag'],
            'favorites' => ['علاقه‌مندی‌ها', 'heart'],
        ] as $key => [$label, $icon])
            <button type="button" wire:click="$set('tab', '{{ $key }}')" role="tab"
                    :aria-selected="$wire.tab === '{{ $key }}'" wire:key="tab-{{ $key }}"
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-xl px-3.5 py-2 text-[11.5px] font-extrabold transition {{ $tab === $key
                        ? 'bg-primary-600 text-white shadow-md shadow-primary-600/25'
                        : 'bg-slate-100 text-slate-500 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}">
                <x-icon name="{{ $icon }}" class="size-3.5" />
                {{ $label }}
            </button>
        @endforeach
    </div>

    {{-- ══════════════ overview ══════════════ --}}
    @if ($tab === 'overview')
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['label' => 'کل سفارش‌ها', 'value' => \App\Support\Fmt::fa($stats['orders']), 'icon' => 'bag', 'tone' => 'from-sky-500 to-cyan-600'],
                ['label' => 'پرداخت‌شده', 'value' => \App\Support\Fmt::fa($stats['paid_orders']), 'icon' => 'circle-check', 'tone' => 'from-emerald-500 to-teal-600'],
                ['label' => 'مجموع خرید', 'value' => \App\Support\Fmt::money($stats['spent']), 'icon' => 'wallet', 'tone' => 'from-amber-500 to-orange-600'],
                ['label' => 'علاقه‌مندی / آدرس', 'value' => \App\Support\Fmt::fa($stats['favorites']).' / '.\App\Support\Fmt::fa($stats['addresses']), 'icon' => 'heart', 'tone' => 'from-rose-500 to-pink-600'],
            ] as $card)
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between">
                        <span class="text-[10.5px] font-bold text-slate-400">{{ $card['label'] }}</span>
                        <span class="grid size-8 place-items-center rounded-lg bg-gradient-to-bl {{ $card['tone'] }} text-white shadow-sm">
                            <x-icon name="{{ $card['icon'] }}" class="size-4" />
                        </span>
                    </div>
                    <div class="mt-2 text-lg font-black">{{ $card['value'] }}</div>
                </div>
            @endforeach
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <h3 class="flex items-center gap-2 text-xs font-extrabold">
                    <x-icon name="trending-up" class="size-4 text-primary-500" />
                    خرید ۱۴ روز اخیر
                </h3>
                <span class="text-[10px] font-bold text-slate-400">مجموع: {{ \App\Support\Fmt::money($chart->sum('total')) }}</span>
            </div>

            @php $maxTotal = max($chart->max('total'), 1); @endphp
            <div class="mt-4 flex h-40 items-end gap-1.5" dir="ltr">
                @foreach ($chart as $bar)
                    <div class="group flex flex-1 flex-col items-center gap-1">
                        <div class="w-full rounded-t-md bg-gradient-to-t from-primary-600 to-primary-400 transition-all group-hover:from-primary-700"
                             style="height: {{ max(4, round($bar['total'] / $maxTotal * 130)) }}px"
                             title="{{ $bar['label'] }} — {{ \App\Support\Fmt::money($bar['total']) }}"></div>
                        <span class="text-[8.5px] font-bold text-slate-400">{{ $bar['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ══════════════ orders ══════════════ --}}
    @if ($tab === 'orders')
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-wrap gap-1.5">
                @foreach (array_merge(['all' => 'همه'], collect(\App\Models\Order::STATUSES)->mapWithKeys(fn ($s) => [$s => ['pending' => 'در انتظار', 'paid' => 'پرداخت‌شده', 'failed' => 'ناموفق', 'canceled' => 'لغوشده'][$s]])->all()) as $key => $label)
                    <button type="button" wire:click="$set('orderStatus', '{{ $key }}')"
                            class="rounded-xl px-3 py-2 text-[11px] font-bold transition {{ $orderStatus === $key
                                ? 'bg-primary-600 text-white shadow-md shadow-primary-600/25'
                                : 'bg-slate-100 text-slate-500 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[520px] text-right text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-[10.5px] text-slate-400 dark:border-slate-800">
                            <th class="px-3 py-2.5 font-semibold">سفارش</th>
                            <th class="px-3 py-2.5 font-semibold">اقلام</th>
                            <th class="px-3 py-2.5 font-semibold">مبلغ</th>
                            <th class="px-3 py-2.5 font-semibold">تاریخ</th>
                            <th class="px-3 py-2.5 font-semibold">وضعیت</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-800/60">
                        @forelse ($orders as $order)
                            <tr wire:key="o-{{ $order->id }}" class="transition hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                <td class="px-3 py-3 text-xs font-extrabold">#{{ \App\Support\Fmt::toFa(str_pad((string) $order->id, 5, '0', STR_PAD_LEFT)) }}</td>
                                <td class="px-3 py-3 text-[11px]">{{ \App\Support\Fmt::fa($order->items_count) }} کالا</td>
                                <td class="px-3 py-3 text-xs font-bold">{{ \App\Support\Fmt::money($order->total_amount) }}</td>
                                <td class="px-3 py-3 text-[10px] text-slate-400">{{ \App\Support\JDate::date($order->created_at) }}</td>
                                <td class="px-3 py-3">
                                    @php
                                        $tone = match ($order->status) {
                                            'paid' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300',
                                            'pending' => 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
                                            'failed', 'canceled' => 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
                                        };
                                        $lbl = ['pending' => 'در انتظار', 'paid' => 'پرداخت‌شده', 'failed' => 'ناموفق', 'canceled' => 'لغوشده'][$order->status];
                                    @endphp
                                    <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold {{ $tone }}">{{ $lbl }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-8 text-center text-xs text-slate-400">سفارشی یافت نشد.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- ══════════════ favorites ══════════════ --}}
    @if ($tab === 'favorites')
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            @forelse ($favorites as $product)
                <div class="rounded-2xl border border-slate-200 bg-white p-3 shadow-sm dark:border-slate-800 dark:bg-slate-900" wire:key="fav-{{ $product->id }}">
                    <span class="grid aspect-square w-full place-items-center overflow-hidden rounded-xl bg-slate-100 dark:bg-slate-800">
                        @if ($product->mainImage)
                            <img src="{{ $product->mainImage->url() }}" alt="{{ $product->name }}" class="size-full object-cover" loading="lazy">
                        @else
                            <x-icon name="package" class="size-7 text-slate-300" />
                        @endif
                    </span>
                    <p class="mt-2 truncate text-[11px] font-bold">{{ $product->name }}</p>
                    <p class="text-[9.5px] text-slate-400">{{ $product->shop?->name ?? '—' }}</p>
                    <p class="mt-1 text-[11px] font-extrabold text-primary-600 dark:text-primary-400">{{ \App\Support\Fmt::money($product->price) }}</p>
                </div>
            @empty
                <div class="col-span-2 rounded-2xl border border-dashed border-slate-300 p-8 text-center text-xs text-slate-400 sm:col-span-3 lg:col-span-4 dark:border-slate-700">
                    این مشتری هنوز محصولی را لایک نکرده است.
                </div>
            @endforelse
        </div>
    @endif

    {{-- ══════════════ wallet (v0.70.0 — کیف پول مشتری) ══════════════ --}}
    @if ($tab === 'wallet')
        {{-- balance + card + manual adjust --}}
        <div class="grid gap-3 lg:grid-cols-3">
            <div class="rounded-2xl bg-gradient-to-br from-emerald-600 via-emerald-500 to-teal-500 p-5 text-white shadow-lg shadow-emerald-600/20">
                <div class="flex items-center justify-between">
                    <span class="flex items-center gap-2 text-[11px] font-bold opacity-90">
                        <x-icon name="wallet" class="size-4" />
                        موجودی کیف پول مشتری
                    </span>
                </div>
                <div class="mt-3 text-2xl font-black">{{ \App\Support\Fmt::money($wallet->balance) }} <span class="text-sm font-bold opacity-80">تومان</span></div>
                <p class="mt-3 text-[10px] font-semibold leading-5 opacity-90">
                    واریز از درگاه، بازگشت وجه لغو سفارش و پرداخت سفارش‌ها همه در همین دفتر ثبت می‌شوند.
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="flex items-center gap-2 text-xs font-extrabold">
                    <x-icon name="credit-card" class="size-4 text-sky-500" />
                    کارت بانکی مشتری (مقصد برداشت)
                </h3>
                @if ($walletCard)
                    <div class="mt-3 space-y-1.5 text-[11px] font-bold">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400">صاحب کارت</span>
                            <span>{{ $walletCard->holder_name }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400">شماره کارت</span>
                            <span dir="ltr">{{ $walletCard->maskedCard() }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400">بانک / شبا</span>
                            <span class="truncate ps-2" dir="ltr">{{ $walletCard->bankName() }} — {{ $walletCard->formattedSheba() }}</span>
                        </div>
                    </div>
                @else
                    <p class="mt-3 text-[10.5px] font-bold text-amber-600 dark:text-amber-400">کارت بانکی ثبت نشده — مشتری برای برداشت باید کارت ثبت کند.</p>
                @endif
            </div>

            {{-- manual adjustment (افزایش/کاهش دستی) --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="flex items-center gap-2 text-xs font-extrabold">
                    <x-icon name="sliders" class="size-4 text-violet-500" />
                    ثبت تراکنش دستی (افزایش / کاهش)
                </h3>
                <div class="mt-3 grid grid-cols-2 gap-1.5">
                    <button type="button" wire:click="$set('adjustDirection', 'deposit')" wire:key="adj-dep"
                            class="rounded-xl px-2 py-2 text-[10.5px] font-extrabold transition {{ $adjustDirection === 'deposit' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/25' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-300' }}">
                        افزایش (+)
                    </button>
                    <button type="button" wire:click="$set('adjustDirection', 'withdraw')" wire:key="adj-wd"
                            class="rounded-xl px-2 py-2 text-[10.5px] font-extrabold transition {{ $adjustDirection === 'withdraw' ? 'bg-rose-600 text-white shadow-md shadow-rose-600/25' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-300' }}">
                        کاهش (−)
                    </button>
                </div>
                <input type="text" inputmode="numeric" wire:model="adjustAmount" placeholder="مبلغ (تومان)"
                       class="mt-2.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-extrabold outline-none transition focus:border-violet-400 dark:border-slate-700 dark:bg-slate-800">
                @error('adjustAmount') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                <input type="text" wire:model="adjustNote" placeholder="توضیح (اختیاری — برای مشتری نمایش داده می‌شود)" maxlength="200"
                       class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs outline-none transition focus:border-violet-400 dark:border-slate-700 dark:bg-slate-800">
                <button type="button" wire:click="submitAdjust" wire:loading.attr="disabled" wire:target="submitAdjust"
                        class="mt-2.5 w-full rounded-xl bg-violet-600 py-2.5 text-[11px] font-extrabold text-white shadow-md shadow-violet-600/25 transition hover:bg-violet-700 disabled:opacity-60">
                    ثبت تراکنش
                </button>
            </div>
        </div>

        {{-- pending withdrawals queue --}}
        @if ($pendingWithdrawals->isNotEmpty())
            <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-4 shadow-sm dark:border-amber-900 dark:bg-amber-950/30">
                <h3 class="flex items-center gap-2 text-xs font-extrabold text-amber-700 dark:text-amber-300">
                    <x-icon name="clock" class="size-4" />
                    درخواست‌های برداشت در انتظار تأیید ({{ \App\Support\Fmt::fa($pendingWithdrawals->count()) }})
                </h3>
                <div class="mt-3 space-y-2">
                    @foreach ($pendingWithdrawals as $ptx)
                        <div wire:key="cwd-{{ $ptx->id }}" class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white p-3 shadow-sm dark:bg-slate-900">
                            <div class="min-w-0">
                                <div class="text-[11.5px] font-extrabold">{{ \App\Support\Fmt::money($ptx->amount) }} تومان</div>
                                <div class="mt-0.5 text-[9.5px] font-bold text-slate-400" dir="ltr">
                                    {{ \App\Support\Banking::maskCard((string) $ptx->card_number) }} — {{ \App\Support\Banking::bankName((string) $ptx->card_number) }}
                                </div>
                                <div class="mt-0.5 text-[9px] text-slate-400">{{ $ptx->created_at?->locale('fa')->timezone('Asia/Tehran')->format('Y/m/d — H:i') }}</div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="approveWithdraw({{ $ptx->id }})" wire:loading.attr="disabled" wire:target="approveWithdraw({{ $ptx->id }})"
                                        class="rounded-xl bg-emerald-600 px-4 py-2 text-[10.5px] font-extrabold text-white shadow-md shadow-emerald-600/25 transition hover:bg-emerald-700 disabled:opacity-60">
                                    تأیید و پرداخت
                                </button>
                                <button type="button" wire:click="rejectWithdraw({{ $ptx->id }})" wire:loading.attr="disabled" wire:target="rejectWithdraw({{ $ptx->id }})"
                                        class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-[10.5px] font-extrabold text-rose-600 transition hover:bg-rose-100 disabled:opacity-60 dark:border-rose-900 dark:bg-rose-950/30 dark:text-rose-400">
                                    رد (بازگشت مبلغ)
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- ledger --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="flex items-center gap-2 text-xs font-extrabold">
                <x-icon name="list" class="size-4 text-slate-400" />
                گردش حساب کیف پول مشتری
            </h3>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full min-w-[560px] text-right">
                    <thead>
                        <tr class="border-b border-slate-100 text-[10px] font-extrabold text-slate-400 dark:border-slate-800">
                            <th class="pb-2">نوع</th>
                            <th class="pb-2">مبلغ</th>
                            <th class="pb-2">وضعیت</th>
                            <th class="pb-2">شرح</th>
                            <th class="pb-2">تاریخ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-800/60">
                        @forelse ($walletTransactions as $wtx)
                            <tr wire:key="wtx-{{ $wtx->id }}">
                                <td class="py-2.5"><span class="rounded-full px-2 py-0.5 text-[9px] font-extrabold {{ $wtx->typeClasses() }}">{{ $wtx->typeLabel() }}</span></td>
                                <td class="py-2.5 text-[11px] font-extrabold {{ $wtx->isSpend() ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}" dir="ltr">{{ $wtx->amountLabel() }}</td>
                                <td class="py-2.5"><span class="rounded-full px-2 py-0.5 text-[9px] font-extrabold {{ $wtx->statusClasses() }}">{{ $wtx->statusLabel() }}</span></td>
                                <td class="max-w-[280px] truncate py-2.5 text-[10px] text-slate-500 dark:text-slate-400">{{ $wtx->description }}</td>
                                <td class="py-2.5 text-[9.5px] text-slate-400">{{ $wtx->created_at?->locale('fa')->timezone('Asia/Tehran')->format('Y/m/d — H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-[11px] text-slate-400">هنوز گردشی ثبت نشده است.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
