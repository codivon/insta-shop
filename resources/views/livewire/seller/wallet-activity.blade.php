{{-- بخش‌های دادهٔ کیف پول — رندر پنج نمونهٔ فرزند Lazy یعنی App\Livewire\Seller\WalletActivity.
     هر نمونه با prop «section» فقط اسلایس خودش را رندر می‌کند؛ مارک‌آپ هر اسلایس عیناً همان
     بلاک قبلی صفحهٔ کیف پول است. تازه‌سازی پس از برداشت: ایونت «wallet-updated».

     ⚠️ BUG 1 (3-d) — هر ریشه باید wire:key="wallet-activity-{{ $section }}" داشته باشد
     (همان کلیدِ تگ والد): htmlِ فراگمنتِ پس از lazy-load و هر رندر بعدیِ خود فرزند بدون
     این کلید رندر می‌شود ⇒ ریشهٔ جزیره بعد از لود بی‌کلید می‌ماند و morphِ رندرهای بعدی
     والد (مودال‌ها/فیلترها/Reactive) نمی‌تواند آن را تطبیق دهد ⇒ آشوب مورف در همین
     محدوده (همان کلاس باگ اسلایدر هیرو در v0.45.0). با کلید ثابت، morph ریشه را
     در‌جا تطبیق می‌دهد و هیچ کلاینت‌ساخته‌ای جابه‌جا نمی‌شود.

     ⚠️ گاردِ تگِ فرزند (SupportNestingComponents): والد هنگام رندرِ فرزند، نام تگِ اولِ html
     فرزند را با ‎/<([a-zA-Z0-9\-]*)/‎ برمی‌دارد و در memo ذخیره می‌کند؛ در رندرِ update،
     همان تگ برای stub استفاده و اعتبارسنجی می‌شود. اگر htmlِ فرزند با یک دایرکتیو بلیدی
     شروع شود، Livewire مارکر بلاکِ شاخه‌بندی را قبل از تگ ریشه emit می‌کند ⇒ تگِ
     ثبت‌شده '' می‌شود و اولین آپدیت والد با «Invalid Livewire child tag name» منفجر می‌شود
     (در مرورگر latent است چون جزیره‌ها Lazy اند و در SSR رندر نمی‌شوند؛ در تست‌ها Lazy
     غیرفعال است و همان‌جا می‌ترکد). پس: اولین تگِ html باید همیشه یک ریشهٔ بی‌قیدوشرط باشد —
     wrapper زیر بدون هیچ directive قبل از خودش، و شاخه‌بندی داخل آن. --}}
<div wire:key="wallet-activity-{{ $section }}">
@if ($section === 'deposits')
    {{-- pending gateway deposits (v0.24.0) — عیناً از wallet-page --}}
    <div>
        @foreach ($pendingDeposits as $pendingDeposit)
            <div class="mt-3 flex items-center justify-between gap-2 rounded-2xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 dark:border-amber-900 dark:bg-amber-950/20" wire:key="pending-deposit-{{ $pendingDeposit->id }}">
                <span class="flex items-center gap-2 text-[10.5px] font-bold text-amber-700 dark:text-amber-300">
                    <x-icon name="clock" class="size-4 shrink-0" />
                    واریز در انتظار پرداخت — {{ \App\Support\Fmt::moneyShort($pendingDeposit->amount) }} تومان از درگاه {{ ($depositGateways[$pendingDeposit->gateway] ?? $pendingDeposit->gateway) }}
                </span>
                <a href="{{ route('seller.wallet.deposit.go', $pendingDeposit) }}"
                   class="shrink-0 rounded-xl bg-amber-600 px-3 py-1.5 text-[10px] font-extrabold text-white shadow-sm transition hover:bg-amber-700">
                    ادامه پرداخت
                </a>
            </div>
        @endforeach
    </div>
@elseif ($section === 'stats')
    {{-- ───────── stats — عیناً از wallet-page ───────── --}}
    <div class="mt-3 grid grid-cols-3 gap-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-3 text-center shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <span class="mx-auto grid size-8 place-items-center rounded-xl bg-emerald-50 text-emerald-500 dark:bg-emerald-950/50 dark:text-emerald-400">
                <x-icon name="arrow-down-left" class="size-4" />
            </span>
            <div class="mt-1.5 text-[11px] font-black">{{ \App\Support\Fmt::fa($stats['income']) }}</div>
            <div class="text-[9px] font-semibold text-slate-400">مجموع درآمد (تومان)</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-3 text-center shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <span class="mx-auto grid size-8 place-items-center rounded-xl bg-primary-50 text-primary-500 dark:bg-primary-950/50 dark:text-primary-400">
                <x-icon name="arrow-up-right" class="size-4" />
            </span>
            <div class="mt-1.5 text-[11px] font-black">{{ \App\Support\Fmt::fa($stats['withdrawn']) }}</div>
            <div class="text-[9px] font-semibold text-slate-400">برداشت‌شده (تومان)</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-3 text-center shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <span class="mx-auto grid size-8 place-items-center rounded-xl bg-amber-50 text-amber-500 dark:bg-amber-950/50 dark:text-amber-400">
                <x-icon name="clock" class="size-4" />
            </span>
            <div class="mt-1.5 text-[11px] font-black">{{ \App\Support\Fmt::fa($stats['pending']) }}</div>
            <div class="text-[9px] font-semibold text-slate-400">در انتظار تأیید (تومان)</div>
        </div>
    </div>
@elseif ($section === 'chart')
    {{-- نمودار واریز و برداشت — دادهٔ کارت (خلاصه + بازه + میله‌ها)؛ عنوان و تب‌های
         granularity روی پوستهٔ ثابت والد می‌مانند و mode با #[Reactive] می‌رسد.
         wire:loading بدون target: هر ریکوئست همین فرزند (تغییر بازه، تعویض mode،
         تازه‌سازی wallet-updated) یعنی تغییر دادهٔ نمودار. --}}
    <div>
        {{-- summary --}}
        <div class="mt-3 grid grid-cols-2 gap-2">
            <div class="rounded-2xl bg-gradient-to-l from-emerald-600/10 to-emerald-500/5 p-3 dark:from-emerald-600/20 dark:to-emerald-500/10">
                <p class="text-[9.5px] font-bold text-slate-400">واریز بازه انتخابی</p>
                <p class="mt-0.5 text-sm font-black text-emerald-600 dark:text-emerald-400">{{ \App\Support\Fmt::fa($txChart['depositTotal']) }} <span class="text-[9px] font-bold text-slate-400">تومان</span></p>
            </div>
            <div class="rounded-2xl bg-gradient-to-l from-amber-500/10 to-amber-400/5 p-3 dark:from-amber-600/20 dark:to-amber-500/10">
                <p class="text-[9.5px] font-bold text-slate-400">برداشت بازه انتخابی</p>
                <p class="mt-0.5 text-sm font-black text-amber-600 dark:text-amber-400">{{ \App\Support\Fmt::fa($txChart['withdrawalTotal']) }} <span class="text-[9px] font-bold text-slate-400">تومان</span></p>
            </div>
        </div>

        {{-- jalali range pickers --}}
        <div class="mt-3 grid grid-cols-2 gap-2">
            <div>
                <span class="mb-1 block text-[9.5px] font-bold text-slate-400">از تاریخ</span>
                <x-jdate-picker model="chartFrom" placeholder="از تاریخ" />
            </div>
            <div>
                <span class="mb-1 block text-[9.5px] font-bold text-slate-400">تا تاریخ</span>
                <x-jdate-picker model="chartTo" placeholder="تا تاریخ" />
            </div>
        </div>

        {{-- paired bars — only this chart area shows activity while it reloads --}}
        <div class="relative scroll-slim mt-4 overflow-x-auto pb-1">
            <div wire:loading
                 class="absolute inset-0 z-10 grid place-items-center rounded-xl bg-white/60 backdrop-blur-[1px] dark:bg-slate-900/60">
                <span class="size-5 animate-spin rounded-full border-2 border-primary-500 border-t-transparent"></span>
            </div>
            {{-- w-max: see reports-page — without it the 12 weekly/monthly
                 buckets overflow the row with no scrollable region and the
                 newest bars stay clipped off-screen. --}}
            <div class="flex h-28 w-max min-w-full gap-1.5" dir="ltr">
                @foreach ($txChart['series'] as $bar)
                    <div class="flex min-w-7 flex-1 flex-col items-center gap-1" wire:key="txc-{{ $loop->index }}">
                        <div class="flex w-full flex-1 items-end justify-center gap-0.5">
                            <div class="w-2.5 rounded-t-lg {{ $bar['today'] ? 'bg-gradient-to-t from-emerald-600 to-emerald-400 shadow-sm shadow-emerald-600/30' : 'bg-emerald-400/80 dark:bg-emerald-900' }}"
                                 style="height: {{ $bar['deposit'] > 0 ? max(6, (int) round($bar['deposit'] / $txChart['max'] * 100)) : 0 }}%"
                                 title="واریز {{ $bar['label'] }}: {{ \App\Support\Fmt::money($bar['deposit']) }}"></div>
                            <div class="w-2.5 rounded-t-lg {{ $bar['today'] ? 'bg-gradient-to-t from-amber-500 to-amber-300 shadow-sm shadow-amber-500/30' : 'bg-amber-300/80 dark:bg-amber-900' }}"
                                 style="height: {{ $bar['withdrawal'] > 0 ? max(6, (int) round($bar['withdrawal'] / $txChart['max'] * 100)) : 0 }}%"
                                 title="برداشت {{ $bar['label'] }}: {{ \App\Support\Fmt::money($bar['withdrawal']) }}"></div>
                        </div>
                        <span class="whitespace-nowrap text-[8.5px] font-bold {{ $bar['today'] ? 'text-primary-600 dark:text-primary-400' : 'text-slate-400' }}">{{ $bar['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@elseif ($section === 'bnpl')
    {{-- ───────── تسویه‌های اقساطی در انتظار واریز (v0.30.0 — کم‌رنگ/disable) — عیناً از wallet-page ───────── --}}
    <div>
        @if (count($bnplPending) > 0)
            <div class="mt-5" wire:key="bnpl-pending-block">
                <h3 class="flex items-center justify-between text-sm font-extrabold">
                    <span class="flex items-center gap-2">
                        <x-icon name="calendar-clock" class="size-4 text-violet-500" />
                        تسویه‌های اقساطی در انتظار واریز
                    </span>
                    <span class="rounded-full bg-violet-100 px-2.5 py-1 text-[10px] font-bold text-violet-700 dark:bg-violet-950/60 dark:text-violet-300">
                        {{ \App\Support\Fmt::fa(count($bnplPending)) }} مورد
                    </span>
                </h3>
                <p class="mt-1.5 rounded-xl bg-violet-50 px-3 py-2 text-[9.5px] font-semibold leading-5 text-violet-600 dark:bg-violet-950/30 dark:text-violet-300">
                    پرداخت‌های اقساطی (دیجی‌پی / اسنپ‌پی / ترب‌پی) هنوز به کیف پول واریز نشده‌اند — مبلغ هر سفارش بعد از تسویهٔ خودِ درگاه، در روز سررسید به‌صورت خودکار واریز می‌شود.
                </p>

                <div class="mt-3 space-y-2">
                    @foreach ($bnplPending as $bnplRow)
                        <div wire:key="bnpl-pending-{{ $bnplRow->id }}"
                             class="flex items-center gap-3 rounded-2xl border border-dashed border-slate-300 bg-slate-50/80 p-3 opacity-70 dark:border-slate-700 dark:bg-slate-800/50"
                             aria-disabled="true">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl border border-slate-200 bg-white p-1 opacity-80 grayscale dark:border-slate-700 dark:bg-slate-900">
                                @include('partials.gateway-logo', ['gateway' => $bnplRow->gateway])
                            </span>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="truncate text-[11px] font-extrabold text-slate-500 dark:text-slate-400">
                                        پرداخت سفارش #{{ \App\Support\Fmt::fa($bnplRow->order?->id ?? $bnplRow->order_id) }} با {{ $bnplRow->gatewayLabel() }}
                                    </span>
                                </div>
                                <div class="mt-0.5 truncate text-[9.5px] font-semibold text-slate-400">
                                    بعد از تسویه {{ $bnplRow->gatewayLabel() }} به کیف پول شما واریز می‌شود — سررسید: {{ $bnplRow->dueDateFa() }}
                                </div>
                            </div>

                            <div class="shrink-0 text-left">
                                <div class="text-[11.5px] font-black text-slate-400 dark:text-slate-500" dir="ltr">
                                    +{{ \App\Support\Fmt::money($bnplRow->amount) }}
                                </div>
                                <div class="mt-0.5 text-[8.5px] font-bold text-slate-400">در انتظار تسویه درگاه</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@else
    {{-- گردش حساب — فهرست تراکنش‌ها + لود بیشتر؛ عنوان و شمارنده و فیلتر تاریخ
         روی پوستهٔ ثابت والد می‌مانند (txFrom/txTo با #[Reactive] می‌رسند) و
         کلیک هر ردیف با openTx() مودال جزئیاتِ والد را باز می‌کند. --}}
    <div class="mt-3 space-y-2 transition" wire:loading.class="opacity-50 pointer-events-none" wire:target="loadMore">
        @forelse ($transactions as $tx)
            <button type="button" wire:click="openTx({{ $tx->id }})" wire:key="tx-{{ $tx->id }}"
                    class="flex w-full cursor-pointer items-center gap-3 rounded-2xl border border-slate-200 bg-white p-3 text-right shadow-sm transition hover:border-primary-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-primary-800">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $tx->isDeposit()
                        ? 'bg-emerald-50 text-emerald-500 dark:bg-emerald-950/50 dark:text-emerald-400'
                        : ($tx->isSplit()
                            ? 'bg-sky-50 text-sky-500 dark:bg-sky-950/50 dark:text-sky-400'
                            : ($tx->type === 'plan'
                                ? 'bg-violet-50 text-violet-500 dark:bg-violet-950/50 dark:text-violet-400'
                                : 'bg-amber-50 text-amber-500 dark:bg-amber-950/50 dark:text-amber-400')) }}">
                    <x-icon name="{{ $tx->isDeposit() ? 'arrow-down-left' : ($tx->isSplit() ? 'card' : ($tx->type === 'plan' ? 'crown' : 'arrow-up-right')) }}" class="size-4.5" />
                </span>

                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-1.5">
                        <span class="truncate text-[11px] font-extrabold">{{ $tx->typeLabel() }}</span>
                        @unless ($tx->isDeposit())
                            @unless ($tx->type === 'plan')
                                <span class="shrink-0 rounded-full px-1.5 py-0.5 text-[8.5px] font-black {{ $tx->statusClasses() }}">{{ $tx->statusLabel() }}</span>
                            @endunless
                        @endunless
                    </div>
                    <div class="mt-0.5 truncate text-[9.5px] font-semibold text-slate-400">
                        {{ \App\Support\JDate::dateTime($tx->created_at) }}
                        @if ($tx->order_id && $tx->order)
                            · سفارش #{{ \App\Support\Fmt::fa($tx->order->id) }}
                        @endif
                    </div>
                    @if ($tx->description)
                        {{-- v0.76.0 — «توضیحات کامل» در خودِ ردیف: ترکیب پرداخت (کیف پول/آنلاین/تسهیم) + مقصد — متن کامل در مودال جزئیات --}}
                        <div class="mt-0.5 truncate text-[9px] font-semibold {{ $tx->isSplit() ? 'text-sky-400/90' : 'text-slate-400' }}">
                            {{ \Illuminate\Support\Str::limit($tx->description, 72) }}
                        </div>
                    @endif
                </div>

                <div class="shrink-0 text-left">
                    <div class="text-[11.5px] font-black {{ $tx->isDeposit() ? 'text-emerald-600 dark:text-emerald-400' : ($tx->isSplit() ? 'text-sky-600 dark:text-sky-400' : 'text-amber-600 dark:text-amber-400') }}" dir="ltr">
                        {{ $tx->amountLabel() }}
                    </div>
                    @if (($tx->isDeposit() || $tx->isSplit()) && $tx->commission > 0)
                        <div class="text-[8.5px] font-bold text-amber-500/90">کمیسیون: {{ \App\Support\Fmt::money($tx->commission) }}</div>
                    @endif
                </div>

                <x-icon name="chevron-left" class="size-3.5 shrink-0 text-slate-300 dark:text-slate-600" />
            </button>
        @empty
            <div class="mt-4 flex flex-col items-center gap-3 rounded-2xl border border-dashed border-slate-300 py-12 text-center dark:border-slate-700">
                <span class="grid size-16 place-items-center rounded-2xl bg-primary-50 text-primary-400 dark:bg-primary-950">
                    <x-icon name="wallet" class="size-8" />
                </span>
                <p class="text-sm font-extrabold">هنوز تراکنشی ندارید</p>
                <p class="max-w-[260px] text-xs leading-6 text-slate-400">
                    وقتی مشتریان سفارش را پرداخت کنند، سهم فروش شما به‌صورت خودکار در همین‌جا واریز می‌شود.
                </p>
            </div>
        @endforelse

        {{-- lazy-load sentinel --}}
        @if ($txHasMore)
            <div
                x-data="{}"
                x-init="new IntersectionObserver((entries) => { if (entries[0].isIntersecting) $wire.call('loadMore') }, { rootMargin: '260px' }).observe($el)"
                class="flex justify-center py-2"
                wire:loading.delay.class="opacity-0" wire:loading.delay.remove.class="opacity-100" wire:target="loadMore"
                aria-hidden="true">
                <span class="inline-block size-6 animate-spin rounded-full border-2 border-primary-500 border-t-transparent"></span>
            </div>
        @endif
    </div>
@endif
</div>
