<div class="ip-fade-up">
    {{-- ───────── Sticky page header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/90">
        <div class="flex items-center justify-between px-4 py-3">
            <div class="flex items-center gap-2.5">
                <span class="grid size-10 place-items-center rounded-2xl bg-gradient-to-br from-amber-400 to-amber-600 text-white shadow-lg shadow-amber-500/30">
                    <x-icon name="crown" class="size-5" />
                </span>
                <div>
                    <div class="text-sm font-extrabold leading-5">اشتراک و ارتقا</div>
                    <div class="text-[11px] text-slate-400">پلن‌ها، مزایا و کمیسیون ویژه</div>
                </div>
            </div>
            <x-seller-notif-bell class="ms-auto" />
            <x-theme-toggle class="size-10 text-slate-500" />
        </div>
    </div>

    <div class="px-4 pt-4 pb-8">
        {{-- flash toast --}}
        @if (session('subscription-flash'))
            <div class="mb-3 flex items-center gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-bold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300" x-data x-init="setTimeout(() => $el.remove(), 4000)">
                <x-icon name="circle-check" class="size-4" />
                {{ session('subscription-flash') }}
            </div>
        @endif

        {{-- ───────── status hero / wallet / plans / history — data lives in
             the #[Lazy] child SubscriptionPanel (الگوی صفحهٔ پروفایل:
             پوستهٔ صفحه و مودال تأیید خرید لحظه‌ای، داده‌ها لزی) ───────── --}}
        <livewire:seller.subscription-panel :seller-id="$sellerId" wire:key="subscription-panel" />
    </div>

    {{-- ───────── purchase confirm modal (standard modal-panel — v0.23.0
         fix: the hand-rolled fixed-inset markup stretched edge-to-edge and
         its close buttons were unreachable) ───────── --}}
    <x-modal-panel open="$wire.buyOpen" max-width="sm" labelledby="buy-plan-title" in-frame
                   close-js="__ipOpen = false; $wire.closeBuy()">
        <x-slot:header>
            <div class="flex items-center justify-between px-5 py-4">
                <h3 id="buy-plan-title" class="flex items-center gap-2 text-sm font-extrabold">
                    <span class="grid size-8 place-items-center rounded-xl bg-amber-600/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">
                        <x-icon name="crown" class="size-4" />
                    </span>
                    تأیید خرید اشتراک
                </h3>
                <button type="button" x-on:click="__ipOpen = false; $wire.closeBuy()"
                        class="grid size-8 place-items-center rounded-xl text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بستن">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
        </x-slot:header>

        <div class="p-5">
            @if ($buyPlan)
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-xs dark:border-slate-800 dark:bg-slate-800/50">
                    <div class="flex justify-between py-1">
                        <span class="text-slate-400">پلن</span>
                        <span class="font-extrabold">{{ $buyPlan->title }} — {{ $buyPlan->durationLabel() }}</span>
                    </div>
                    <div class="flex justify-between py-1">
                        <span class="text-slate-400">مبلغ</span>
                        <span class="font-extrabold text-amber-600 dark:text-amber-400">{{ \App\Support\Fmt::money($buyPlan->price) }}</span>
                    </div>
                    <div class="flex justify-between py-1">
                        <span class="text-slate-400">موجودی فعلی</span>
                        <span class="font-bold">{{ \App\Support\Fmt::money($walletBalance) }}</span>
                    </div>
                    <div class="mt-1 flex justify-between border-t border-dashed border-slate-200 pt-2 dark:border-slate-700">
                        <span class="text-slate-400">پس از خرید</span>
                        <span class="font-bold">{{ \App\Support\Fmt::money(max(0, $walletBalance - (int) $buyPlan->price)) }}</span>
                    </div>
                    <div class="mt-2 flex justify-between py-1">
                        <span class="text-slate-400">کمیسیون این پلن</span>
                        <span class="font-bold">{{ $buyPlan->commissionLabel() }}</span>
                    </div>
                </div>

                @php $isRenewal = $active && $active->isActive() && $active->plan_id === $buyPlan->id; @endphp

                <p class="mt-3 rounded-xl bg-amber-50 px-3 py-2 text-[10px] leading-5 text-amber-700 dark:bg-amber-950/30 dark:text-amber-300">
                    @if ($isRenewal)
                        تمدید: {{ \App\Support\Fmt::toFa($buyPlan->duration_days) }} روز به انتهای اشتراک فعلی شما اضافه می‌شود.
                    @elseif ($active && $active->isActive())
                        جایگزینی: اشتراک فعلی «{{ $active->title() }}» بلافاصله بسته و پلن جدید فعال می‌شود.
                    @else
                        پلن بلافاصله فعال می‌شود و مزایا از همین حالت اعمال می‌شوند.
                    @endif
                    @if ($buyPlan->hasCommissionOverride())
                        کمیسیونِ این پلن ({{ $buyPlan->commissionLabel() }}) به‌عنوان «کمیسیون اختصاصی» شما ثبت می‌شود.
                    @endif
                </p>

                @if ($errors->has('buy'))
                    <p class="mt-2 rounded-xl bg-rose-50 px-3 py-2 text-[10px] font-bold text-rose-600 dark:bg-rose-950/30 dark:text-rose-300">{{ $errors->first('buy') }}</p>
                @endif

                <div class="mt-4 grid grid-cols-2 gap-2">
                    <button type="button" x-on:click="__ipOpen = false; $wire.closeBuy()"
                            class="rounded-2xl border border-slate-200 py-3 text-xs font-extrabold text-slate-500 transition hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">
                        انصراف
                    </button>
                    <button type="button" wire:click="confirmBuy" wire:loading.attr="disabled" wire:target="confirmBuy" {{ $walletBalance < (int) $buyPlan->price ? 'disabled' : '' }}
                            class="rounded-2xl py-3 text-xs font-extrabold transition active:scale-[.98] disabled:opacity-50 {{ $walletBalance >= (int) $buyPlan->price ? 'bg-gradient-to-l from-amber-500 to-amber-600 text-white shadow-lg shadow-amber-500/25' : 'bg-slate-200 text-slate-400 dark:bg-slate-800' }}">
                        پرداخت و فعال‌سازی
                    </button>
                </div>
            @else
                <p class="py-6 text-center text-xs text-slate-400">در حال آماده‌سازی…</p>
            @endif
        </div>
    </x-modal-panel>
</div>
