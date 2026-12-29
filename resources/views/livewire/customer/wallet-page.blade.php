<div class="ip-fade-up">
    {{-- ───────── Sticky in-feed header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-slate-50/95 px-4 py-3 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-950/95">
        <div class="flex items-center gap-2.5">
            <a href="{{ route('shop.profile') }}" wire:navigate
               class="grid size-10 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800"
               aria-label="بازگشت به پروفایل">
                <x-icon name="arrow-left" class="size-5" />
            </a>
            <div>
                <div class="text-sm font-extrabold leading-5">کیف پول مالونا</div>
                <div class="text-[11px] text-slate-400">واریز، برداشت و گردش حساب</div>
            </div>
        </div>
    </div>

    <div class="px-4 pt-4">
        @if (! $wallet)
            <div class="mt-10 rounded-2xl border border-dashed border-slate-300 p-10 text-center dark:border-slate-700">
                <p class="text-sm font-extrabold">برای مشاهده کیف پول وارد شوید.</p>
            </div>
        @else
            @error('cart')
                <div class="mb-3 rounded-2xl border border-rose-200 bg-rose-50/70 p-3 text-[11px] font-bold text-rose-600">{{ $message }}</div>
            @enderror

            {{-- ── balance card ── --}}
            <div class="rounded-3xl bg-gradient-to-br from-emerald-600 via-emerald-500 to-teal-500 p-5 text-white shadow-xl shadow-emerald-600/25">
                <div class="flex items-center justify-between">
                    <span class="flex items-center gap-2 text-[11px] font-bold opacity-90">
                        <x-icon name="wallet" class="size-4" />
                        موجودی کیف پول
                    </span>
                    @if ($pendingSum > 0)
                        <span class="rounded-full bg-white/20 px-2.5 py-1 text-[9.5px] font-extrabold">
                            {{ \App\Support\Fmt::moneyShort($pendingSum) }} تومان در انتظار برداشت
                        </span>
                    @endif
                </div>
                <div class="mt-3 text-2xl font-extrabold tracking-tight">{{ \App\Support\Fmt::moneyShort($wallet->balance) }} <span class="text-sm font-bold opacity-80">تومان</span></div>

                <div class="mt-4 grid grid-cols-2 gap-2.5">
                    <button type="button" wire:click="openDeposit"
                            class="flex items-center justify-center gap-1.5 rounded-2xl bg-white/95 py-3 text-[11px] font-extrabold text-emerald-700 shadow-md transition hover:bg-white active:scale-95">
                        <x-icon name="plus" class="size-4" />
                        واریز از درگاه
                    </button>
                    <button type="button" wire:click="openWithdraw"
                            class="flex items-center justify-center gap-1.5 rounded-2xl bg-white/20 py-3 text-[11px] font-extrabold text-white ring-1 ring-inset ring-white/40 transition hover:bg-white/30 active:scale-95">
                        <x-icon name="download" class="size-4" />
                        درخواست برداشت
                    </button>
                </div>
            </div>

            {{-- ── card entry (withdraw destination) ── --}}
            <a href="{{ route('shop.cards') }}" wire:navigate
               class="mt-3 flex w-full items-center justify-between rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm transition hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:hover:bg-slate-800/50">
                <span class="flex items-center gap-2.5 text-xs font-bold">
                    <span class="grid size-9 place-items-center rounded-xl bg-sky-100 text-sky-600 dark:bg-sky-950/50 dark:text-sky-400">
                        <x-icon name="credit-card" class="size-4.5" />
                    </span>
                    کارت بانکی من
                </span>
                <span class="flex items-center gap-1 text-[10px] font-bold {{ $card ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                    @if ($card)
                        {{ $card->maskedCard() }}
                    @else
                        هنوز ثبت نشده — برای برداشت لازم است
                    @endif
                    <x-icon name="chevron-left" class="size-3.5 text-slate-400" />
                </span>
            </a>

            {{-- ── ledger ── --}}
            <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-xs font-extrabold">گردش حساب</h3>

                <div class="mt-3 flex flex-wrap gap-1.5">
                    @foreach ($this->typeFilters() as $key => $label)
                        <button type="button" wire:click="setTxType('{{ $key }}')" wire:key="txf-{{ $key }}"
                                class="rounded-full px-3 py-1.5 text-[9.5px] font-extrabold transition {{ $txType === $key
                                    ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/25'
                                    : 'bg-slate-100 text-slate-500 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                <div class="mt-3 divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($transactions as $tx)
                        <div wire:key="cwt-{{ $tx->id }}" class="flex items-center justify-between gap-2 py-3">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5">
                                    <span class="truncate text-[11px] font-extrabold">{{ $tx->typeLabel() }}</span>
                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-[8.5px] font-extrabold {{ $tx->statusClasses() }}">{{ $tx->statusLabel() }}</span>
                                </div>
                                <p class="mt-0.5 truncate text-[9.5px] text-slate-400">{{ $tx->description }}</p>
                                <p class="mt-0.5 text-[9px] text-slate-400">{{ $tx->created_at?->locale('fa')->timezone('Asia/Tehran')->format('Y/m/d — H:i') }}</p>
                            </div>
                            <div class="shrink-0 text-left">
                                <span class="text-[12px] font-extrabold {{ $tx->isSpend() ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}"
                                      dir="ltr">{{ $tx->amountLabel() }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center">
                            <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-slate-100 dark:bg-slate-800">
                                <x-icon name="wallet" class="size-6 text-slate-300 dark:text-slate-600" />
                            </span>
                            <p class="mt-3 text-[11px] font-extrabold">هنوز گردشی ثبت نشده</p>
                            <p class="mt-1 text-[9.5px] text-slate-400">با واریز از درگاه یا خرید، گردش حساب اینجا ثبت می‌شود.</p>
                        </div>
                    @endforelse
                </div>

                @if ($transactions->hasPages())
                    <div class="mt-3">
                        {{ $transactions->links() }}
                    </div>
                @endif
            </div>

            <div class="pb-2"></div>
        @endif
    </div>

    @if ($wallet)
        {{-- ═══════════════ واریز از درگاه ═══════════════ --}}
        <x-modal-panel open="$wire.depositOpen" maxWidth="sm" wire:key="cw-deposit-modal">
            <x-slot:header>
                <div class="flex items-center justify-between px-4 py-3">
                    <h2 class="flex items-center gap-2 text-xs font-extrabold">
                        <span class="grid size-8 place-items-center rounded-xl bg-emerald-100 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-300">
                            <x-icon name="wallet" class="size-4" />
                        </span>
                        واریز به کیف پول
                    </h2>
                </div>
            </x-slot:header>

            <div class="p-4">
                <label class="text-[10px] font-extrabold text-slate-500">مبلغ واریز (تومان)</label>
                <input type="text" inputmode="numeric" wire:model="depositAmount" placeholder="مثلاً ۵۰۰٬۰۰۰"
                       class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-sm font-extrabold outline-none transition focus:border-emerald-400 dark:border-slate-700 dark:bg-slate-800">
                @error('depositAmount') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                <p class="mt-1.5 text-[9.5px] text-slate-400">حداقل مبلغ واریز ۱۰٬۰۰۰ تومان است؛ مبلغ پس از تأیید درگاه بلافاصله به کیف پول اضافه می‌شود.</p>

                <label class="mt-4 block text-[10px] font-extrabold text-slate-500">درگاه پرداخت</label>
                <div class="mt-1.5 space-y-2">
                    @foreach ($depositGateways as $key => $label)
                        <label wire:key="dpg-{{ $key }}"
                               class="group flex cursor-pointer items-center gap-3 rounded-xl border-2 border-slate-200 p-2.5 transition has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50/60 dark:border-slate-700 dark:has-[:checked]:border-emerald-600 dark:has-[:checked]:bg-emerald-950/40">
                            <input type="radio" name="depositGateway" value="{{ $key }}" wire:model="depositGateway" class="sr-only">
                            <span class="min-w-0 flex-1 truncate text-[11px] font-extrabold">{{ $label }}</span>
                            <span class="grid size-4 shrink-0 place-items-center rounded-full border-2 border-slate-300 transition has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-600 dark:border-slate-600">
                                <x-icon name="check" class="size-2.5 text-white opacity-0 transition group-has-[:checked]:opacity-100" />
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('depositGateway') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror

                <button type="button" wire:click="submitDeposit" wire:loading.attr="disabled" wire:target="submitDeposit"
                        class="mt-5 flex w-full items-center justify-center gap-2 rounded-2xl bg-emerald-600 py-3.5 text-xs font-extrabold text-white shadow-lg shadow-emerald-600/30 transition hover:bg-emerald-700 active:scale-[0.98] disabled:opacity-60">
                    <x-icon name="credit-card" class="size-4" />
                    پرداخت و انتقال به درگاه
                </button>
            </div>
        </x-modal-panel>

        {{-- ═══════════════ درخواست برداشت ═══════════════ --}}
        <x-modal-panel open="$wire.withdrawOpen" maxWidth="sm" wire:key="cw-withdraw-modal">
            <x-slot:header>
                <div class="flex items-center justify-between px-4 py-3">
                    <h2 class="flex items-center gap-2 text-xs font-extrabold">
                        <span class="grid size-8 place-items-center rounded-xl bg-sky-100 text-sky-600 dark:bg-sky-950/60 dark:text-sky-300">
                            <x-icon name="download" class="size-4" />
                        </span>
                        درخواست برداشت
                    </h2>
                </div>
            </x-slot:header>

            <div class="p-4">
                @if (! $card)
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-3.5 text-[10px] font-bold leading-5 text-amber-700 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-300">
                        برای برداشت ابتدا کارت بانکی خود را ثبت کنید — مقصد واریز، همین کارت است.
                    </div>
                    <a href="{{ route('shop.cards') }}" wire:navigate
                       class="mt-3 flex w-full items-center justify-center gap-1.5 rounded-2xl bg-primary-600 py-3 text-xs font-extrabold text-white shadow-lg shadow-primary-600/25 transition hover:bg-primary-700">
                        <x-icon name="credit-card" class="size-4" />
                        ثبت کارت بانکی
                    </a>
                @else
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800">
                        <div class="text-[10px] font-bold text-slate-400">مقصد واریز (کارت بانکی من)</div>
                        <div class="mt-1 flex items-center justify-between">
                            <span class="text-[11px] font-extrabold" dir="ltr">{{ $card->maskedCard() }}</span>
                            <span class="text-[9.5px] font-bold text-slate-400">{{ $card->bankName() }}</span>
                        </div>
                    </div>
                    @error('withdrawCard') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror

                    <label class="mt-4 block text-[10px] font-extrabold text-slate-500">مبلغ برداشت (تومان)</label>
                    <input type="text" inputmode="numeric" wire:model="withdrawAmount" placeholder="مثلاً ۲۰۰٬۰۰۰"
                           class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-sm font-extrabold outline-none transition focus:border-sky-400 dark:border-slate-700 dark:bg-slate-800">
                    @error('withdrawAmount') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    <p class="mt-1.5 text-[9.5px] text-slate-400">حداقل مبلغ برداشت ۵۰٬۰۰۰ تومان است؛ مبلغ بلافاصله از موجودی رزرو و پس از تأیید مدیر به کارت شما واریز می‌شود.</p>

                    <button type="button" wire:click="submitWithdraw" wire:loading.attr="disabled" wire:target="submitWithdraw"
                            class="mt-5 flex w-full items-center justify-center gap-2 rounded-2xl bg-sky-600 py-3.5 text-xs font-extrabold text-white shadow-lg shadow-sky-600/30 transition hover:bg-sky-700 active:scale-[0.98] disabled:opacity-60">
                        <x-icon name="download" class="size-4" />
                        ثبت درخواست برداشت
                    </button>
                @endif
            </div>
        </x-modal-panel>
    @endif
</div>
