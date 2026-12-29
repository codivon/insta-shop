<?php

namespace App\Livewire\Seller;

use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\BankCard;
use App\Models\Shop;
use App\Models\Wallet;
use App\Models\WalletDeposit;
use App\Models\WalletTransaction;
use App\Support\ActivityLogger;
use App\Support\AdminNotifier;
use App\Support\Banking;
use App\Support\Fmt;
use App\Support\Payments\PaymentService;
use App\Support\Sms\SmsTemplates;
use App\Support\Wallet\WalletService;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Seller — کیف پول (wallet tab) — پوستهٔ ثابت و لحظه‌ای صفحه.
 *
 * NOT #[Lazy] anymore (الگوی تأییدشدهٔ صفحهٔ پروفایل): the shell renders
 * inline with the page HTML — sticky header, balance-card chrome (title +
 * «در انتظار تأیید» chip + واریز/درخواست برداشت buttons), bank-cards
 * entry, «گردش حساب» heading, the ledger date-filter pickers, the chart
 * card chrome (title + legend + granularity tabs) and all 3 modals with
 * their forms (withdraw / deposit / transaction details) — client:
 * «عنوان‌ها و دکمه‌های واریز و درخواست برداشت جزو ثابت‌ها هستند و فقط
 * موجودی باید لودینگ داشته باشد؛ بقیهٔ قسمت‌ها به جز عنوان‌ها و دکمه‌ها
 * لودینگ باشند».
 *
 * The DATA streams in as separate #[Lazy] children:
 *   • WalletBalance      → فقط عدد موجودی (در همان کارت موجودی)
 *   • WalletActivity ×۵  → واریزهای در انتظار پرداخت / آمار / نمودار /
 *                          تسویه‌های اقساطی / گردش حساب
 *
 * ── refresh coupling ──
 * پس از برداشت موفق، این صفحه ایونت «wallet-updated» می‌فرستد و فرزندها
 * تازه‌سازی می‌شوند. واریز از درگاه، در بازگشت کل صفحه را از نو لود
 * می‌کند. فیلتر تاریخ گردش حساب (txFrom/txTo) و حالت نمودار (chartMode)
 * روی همین پوسته هستند و با #[Reactive] به فرزندها می‌رسند.
 */
#[Layout('layouts.seller-slot')]
class WalletPage extends Component
{
    use NotifiesOnValidation;

    public const MODES = ['daily', 'weekly', 'monthly', 'yearly'];

    /* ── ledger date filter (گردش حساب) — pickers are static chrome; the
        ledger child receives them via #[Reactive] props ── */
    public string $txFrom = '';

    public string $txTo = '';

    /* ── chart granularity tabs (نمودار واریز و برداشت) — tabs are static
        chrome; the chart child receives the mode via #[Reactive] prop ── */
    public string $chartMode = 'daily';

    /* ── withdraw modal ── */
    public bool $withdrawOpen = false;

    public string $withdrawAmount = '';

    /* ── deposit modal (v0.24.0 — واریز از درگاه پرداخت) ── */
    public bool $depositOpen = false;

    public string $depositAmount = '';

    public string $depositGateway = '';

    /* ── transaction details modal ── */
    public ?int $detailId = null;

    public function mount(): void
    {
        // «واریز از درگاه» lives OUTSIDE Livewire (full-page redirect to the
        // gateway + back): the Http controllers (WalletDepositGo / Callback)
        // flash these keys on the way back to this page. The old blade
        // banners are gone → surface them as panel toasts on first render.
        if ($error = session('wallet-deposit-error')) {
            $this->dispatch('panel-toast', type: 'error', message: (string) $error);
        } elseif ($notice = session('wallet-flash')) {
            $this->dispatch('panel-toast', type: 'success', message: (string) $notice);
        }
    }

    public function setChartMode(string $mode): void
    {
        $this->chartMode = $this->normalizeMode($mode);
    }

    /** Clear the «گردش حساب» date filter. */
    public function clearTxFilter(): void
    {
        $this->txFrom = '';
        $this->txTo = '';
    }

    private function normalizeMode(string $mode): string
    {
        return in_array($mode, self::MODES, true) ? $mode : 'daily';
    }

    /* ───────────────────────── withdraw modal ───────────────────────── */

    /** The seller's shop (defensively bootstrapped, same as render). */
    protected function shop(): ?Shop
    {
        $seller = auth('seller')->user();

        return $seller ? Shop::ensureForSeller($seller) : null;
    }

    /** The withdrawal destination — the seller's DEFAULT bank card (null when none). */
    protected function defaultCard(): ?BankCard
    {
        return BankCard::query()
            ->where('seller_id', auth('seller')->id())
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();
    }

    public function openWithdraw(): void
    {
        $this->resetErrorBag();
        $this->withdrawAmount = '';
        $this->withdrawOpen = true;
    }

    public function closeWithdraw(): void
    {
        // بستن مودال در کلاینت انجام شده (__ipOpen) — رندر مجدد سرور لازم نیست (v0.48.0)
        $this->skipRender();

        $this->withdrawOpen = false;
        $this->withdrawAmount = '';
        $this->resetErrorBag();
    }

    public function updatedWithdrawAmount(mixed $value): void
    {
        $this->withdrawAmount = Fmt::toLatin((string) $value);
    }

    /* ───────────────────────── deposit modal (واریز از درگاه) ───────────────────────── */

    public function openDeposit(): void
    {
        $this->resetErrorBag();
        $this->depositAmount = '';
        $this->depositGateway = array_key_first(PaymentService::availableGateways()) ?? '';
        $this->depositOpen = true;
    }

    public function closeDeposit(): void
    {
        // بستن مودال در کلاینت انجام شده (__ipOpen) — رندر مجدد سرور لازم نیست (v0.48.0)
        $this->skipRender();

        $this->depositOpen = false;
        $this->depositAmount = '';
        $this->resetErrorBag();
    }

    public function updatedDepositAmount(mixed $value): void
    {
        $this->depositAmount = Fmt::toLatin((string) $value);
    }

    /**
     * Create the PENDING deposit row and hand the browser to the gateway
     * (WalletDepositGo renders the redirection form). The wallet is
     * credited ONLY after the gateway callback verifies.
     */
    public function submitDeposit()
    {
        $gateways = PaymentService::availableGateways();

        $this->validateWithToast(fn () => $this->validate([
            'depositAmount' => ['required', 'integer', 'min:10000', 'max:999999999'],
            'depositGateway' => ['required', 'in:'.implode(',', array_keys($gateways))],
        ], [
            'depositAmount.required' => 'مبلغ واریز را وارد کنید.',
            'depositAmount.integer' => 'مبلغ واریز باید عدد باشد.',
            'depositAmount.min' => 'حداقل مبلغ واریز ۱۰٬۰۰۰ تومان است.',
            'depositAmount.max' => 'مبلغ واریز بیش از حد مجاز است.',
            'depositGateway.required' => 'درگاه پرداخت را انتخاب کنید.',
            'depositGateway.in' => 'درگاه انتخابی در دسترس نیست.',
        ]));

        $seller = auth('seller')->user();
        $wallet = $seller ? Wallet::ensureForSeller($seller->id) : null;

        if (! $wallet) {
            $this->addError('depositAmount', 'ابتدا وارد حساب فروشنده شوید.');

            return;
        }

        $deposit = WalletDeposit::query()->create([
            'seller_id' => $seller->id,
            'wallet_id' => $wallet->id,
            'amount' => (int) $this->depositAmount,
            'gateway' => $this->depositGateway,
            'status' => WalletDeposit::STATUS_PENDING,
        ]);

        ActivityLogger::log(
            'wallet.deposit.requested',
            'فروشنده @'.($seller->instagram_username ?: $seller->phone).' برای شارژ '.Fmt::money($deposit->amount).' تومان کیف پول، درگاه '.$gateways[$deposit->gateway].' را انتخاب کرد',
            subject: $deposit,
            after: ['amount' => (int) $deposit->amount, 'gateway' => $deposit->gateway],
        );

        // full-page hand-off to the gateway (renders the redirection form)
        return $this->redirect(route('seller.wallet.deposit.go', $deposit), navigate: false);
    }

    public function submitWithdraw(): void
    {
        $wallet = $this->wallet();

        // the destination is ALWAYS the seller's default bank card — a
        // seller without any card cannot request a withdrawal (the submit
        // button is disabled client-side; this is the server-side net)
        $card = $this->defaultCard();

        if (! $card || (string) $card->card_number === '') {
            $this->addError('withdrawCard', 'هنوز کارت بانکی ثبت نکرده‌اید؛ اول از صفحهٔ «کارت‌های بانکی» کارت خود را وارد کنید، بعد درخواست بدهید.');

            return;
        }

        $this->validateWithToast(fn () => $this->validate([
            'withdrawAmount' => ['required', 'numeric', 'min:50000', 'max:'.$wallet->balance],
        ], [
            'withdrawAmount.required' => 'مبلغ برداشت را وارد کنید.',
            'withdrawAmount.min' => 'حداقل مبلغ برداشت ۵۰٬۰۰۰ تومان است.',
            'withdrawAmount.max' => 'مبلغ درخواستی بیشتر از موجودی قابل برداشت است.',
        ]));

        $amount = (int) $this->withdrawAmount;

        $tx = WalletService::requestWithdrawal($wallet, $amount, (string) $card->sheba, (string) $card->card_number);

        if ($tx === null) {
            $this->addError('withdrawAmount', 'موجودی کافی نیست.');

            return;
        }

        ActivityLogger::log(
            'wallet.withdraw',
            'درخواست برداشت '.Fmt::money($amount).' از کیف پول فروشگاه '.($this->shop()?->name ?: '—').' ثبت شد — مقصد: '.Banking::maskCard($card->card_number),
            subject: $tx,
            after: ['amount' => $amount, 'card' => '••••'.mb_substr((string) $card->card_number, -4)],
        );

        AdminNotifier::notify(
            'wallet.withdraw',
            'درخواست برداشت 💰 '.Fmt::money($amount),
            'فروشگاه '.($this->shop()?->name ?: '—').' درخواست برداشت به کارت '.Banking::maskCard($card->card_number).' ثبت کرد — نیاز به تایید شما.',
            route('admin.withdrawals'),
            'wallet',
            $tx,
        );

        $this->withdrawOpen = false;
        $this->withdrawAmount = '';

        // فرزندهای Lazy (عدد موجودی + آمار/نمودار/گردش حساب/واریزهای در
        // انتظار) با این ایونت تازه‌سازی می‌شوند — قبلاً رندر خودِ صفحه همه
        // را با هم به‌روز می‌کرد؛ الان داده در فرزندهاست.
        $this->dispatch('wallet-updated');

        $this->dispatch('panel-toast', type: 'success', message: 'درخواست برداشت ثبت شد؛ پس از تأیید مدیر، مبلغ به کارت بانکی شما واریز می‌شود.');

        // v0.59.0 — «ثبت درخواست برداشت» SMS to the seller's own phone
        // (best-effort — an SMS failure never breaks the request).
        $withdrawSeller = auth('seller')->user();

        if ($withdrawSeller !== null && (string) $withdrawSeller->phone !== '') {
            try {
                SmsTemplates::send('wallet.withdraw_requested', (string) $withdrawSeller->phone, [
                    'amount' => Fmt::fa($amount),
                ], 'seller');
            } catch (\Throwable $e) {
                logger()->warning('wallet.withdraw_requested SMS failed: '.$e->getMessage());
            }
        }
    }

    /* ───────────────── transaction details modal ───────────────── */

    /** Opened from the WalletActivity ledger rows via «wallet-tx-open». */
    #[On('wallet-tx-open')]
    public function openTxDetails(int $id): void
    {
        $tx = WalletTransaction::query()->find($id);

        // ownership: the transaction must belong to THIS seller's wallet
        if ($tx && (int) $tx->wallet_id === (int) $this->wallet()->id) {
            $this->detailId = $id;
        }
    }

    public function closeTxDetails(): void
    {
        // بستن مودال در کلاینت انجام شده (__ipOpen) — رندر مجدد سرور لازم نیست (v0.48.0)
        $this->skipRender();

        $this->detailId = null;
    }

    public function getTxDetailProperty(): ?WalletTransaction
    {
        if ($this->detailId === null) {
            return null;
        }

        return WalletTransaction::query()
            ->where('wallet_id', $this->wallet()->id)
            // commissions = the per-shop settlement snapshot (goods / discount /
            // shipping / commission_base+type+value / payout) written by
            // WalletService::creditOrder — the accurate source for the modal
            ->with('order:id,commissions')
            ->find($this->detailId);
    }

    /* ── BUG 3 (3-d) — accurate modal breakdown ──────────────────────────
     * The old helpers derived «مبلغ کالاهای سفارش» as amount + commission
     * (which is goods + SHIPPING) and a rounded percent off that wrong base
     * (10٪ commission showed as «۲٪»). The authoritative numbers live in the
     * ORDER's commissions snapshot (orders.commissions, written at credit
     * time): commission_base = goods after discount, commission_type/value =
     * the REAL configured rate, shipping_cost = the shipping share, and
     * payout = tx.amount. Rows now reconcile exactly:
     * goods − commission + shipping = tx.amount.
     *
     * (private = never serialized into the Livewire snapshot — the memo is
     * per-request only, and keyed per tx so batched actions stay correct.) */

    /** @var array<int, array|null> per-request slice memo, keyed by tx id */
    private array $txSliceMemos = [];

    /**
     * This seller's shop slice of the transaction's settlement snapshot
     * (null when the tx is not a goods deposit, the snapshot is missing on
     * legacy rows, or the shop has no slice in it).
     */
    public function txCommissionSlice(WalletTransaction $tx): ?array
    {
        if (array_key_exists($tx->id, $this->txSliceMemos)) {
            return $this->txSliceMemos[$tx->id];
        }

        $slice = null;

        if ($tx->isDeposit() && $tx->order && is_array($tx->order->commissions)) {
            $shop = $this->shop();

            foreach ((array) $tx->order->commissions as $candidate) {
                if ($shop && (int) ($candidate['shop_id'] ?? 0) === (int) $shop->id) {
                    $slice = $candidate;

                    break;
                }
            }
        }

        return $this->txSliceMemos[$tx->id] = $slice;
    }

    /** Goods total (after discount) of the shop's slice — null without a snapshot. */
    public function txGoodsTotal(WalletTransaction $tx): ?int
    {
        $slice = $this->txCommissionSlice($tx);

        if ($slice === null) {
            return null;
        }

        // commission_base (v0.44.0+) with a pre-wave fallback: items − discount
        if (array_key_exists('commission_base', $slice)) {
            return (int) $slice['commission_base'];
        }

        return max(0, (int) ($slice['items_total'] ?? 0) - (int) ($slice['discount_amount'] ?? 0));
    }

    /** Shipping share of the shop's slice — null without a snapshot. */
    public function txShippingTotal(WalletTransaction $tx): ?int
    {
        $slice = $this->txCommissionSlice($tx);

        return $slice === null ? null : max(0, (int) ($slice['shipping_cost'] ?? 0));
    }

    /**
     * The REAL configured commission rate — percent VALUE from the snapshot,
     * never a number back-computed from a capped cut. Null when the slice is
     * missing or the rate is fixed-amount (no honest «٪» to show).
     */
    public function txCommissionPercent(WalletTransaction $tx): ?int
    {
        $slice = $this->txCommissionSlice($tx);

        if ($slice === null || ($slice['commission_type'] ?? '') !== 'percent') {
            return null;
        }

        return (int) ($slice['commission_value'] ?? 0);
    }

    /** Whether the shop's rate is a fixed Toman amount (badge shows «ثابت»). */
    public function txCommissionIsFixed(WalletTransaction $tx): bool
    {
        $slice = $this->txCommissionSlice($tx);

        return $slice !== null && ($slice['commission_type'] ?? '') === 'fixed';
    }

    /** Whether the configured rate was capped by the platform ceiling. */
    public function txCommissionCapped(WalletTransaction $tx): bool
    {
        return (bool) ($this->txCommissionSlice($tx)['commission_capped'] ?? false);
    }

    /* ── v0.76.0 — «توضیحات کامل» modal helpers (owner request) ───────────
     * Mixed (کیف پول + آنلاین) and تسهیم settlements surface their payment
     * composition in the details modal — straight from the order's
     * settlement snapshot, never back-computed. */

    /** The slice's customer-wallet share (null = legacy row or no wallet share). */
    public function txWalletShare(WalletTransaction $tx): ?int
    {
        $slice = $this->txCommissionSlice($tx);

        return $slice === null || ! array_key_exists('wallet_paid_share', $slice)
            ? null
            : max(0, (int) $slice['wallet_paid_share']);
    }

    /** The slice's تسهیم bank-leg amount (null = not a split settlement). */
    public function txOnlineSplit(WalletTransaction $tx): ?int
    {
        $slice = $this->txCommissionSlice($tx);

        if ($slice === null || ($slice['settlement'] ?? '') !== 'sheba') {
            return null;
        }

        return max(0, (int) ($slice['online_split_amount'] ?? $slice['payout'] ?? 0));
    }

    /** The slice's TOTAL net payout (goods + shipping − commission) — null without a snapshot. */
    public function txNetPayout(WalletTransaction $tx): ?int
    {
        $slice = $this->txCommissionSlice($tx);

        return $slice === null ? null : max(0, (int) ($slice['payout'] ?? 0));
    }

    /** Masked تسهیم destination of the shop's slice («شبا IR…1234» / PayPing identity) — null when absent. */
    public function txSettlementDestination(WalletTransaction $tx): ?string
    {
        $slice = $this->txCommissionSlice($tx);

        if ($slice === null || ($slice['settlement'] ?? '') !== 'sheba') {
            return null;
        }

        $destination = trim((string) ($slice['sheba'] ?? ''));

        if ($destination === '') {
            return null;
        }

        $gateway = (string) ($tx->order?->gateway ?? '');

        return $gateway === 'payping'
            ? 'هویت پی‌پینگ '.substr($destination, 0, 4).'***'.substr($destination, -3)
            : 'شبا IR…'.Banking::shebaTail($destination);
    }

    /* ───────────────────────── data ───────────────────────── */

    protected function wallet(): Wallet
    {
        return once(function (): Wallet {
            $seller = auth('seller')->user();

            if (! $seller) {
                // نشست فروشنده منقضی شده (کامیت Lazy از مسیر update که
                // میدل‌ور panel.auth را رد نمی‌کند عبور می‌کند) — به شیت
                // ورود هدایت می‌شویم؛ «new Wallet» فقط پوستهٔ گذراست تا
                // کامیت بدون TypeError تمام شود و ریدایرکت اعمال شود.
                $this->redirect(route('seller.login'), navigate: true);

                return new Wallet;
            }

            return Wallet::ensureForSeller($seller->id);
        });
    }

    /** Pending withdrawal total (already deducted from balance) — hero-card chip. */
    protected function pendingWithdrawals(): int
    {
        return (int) WalletTransaction::query()
            ->where('wallet_id', $this->wallet()->id)
            ->where('type', WalletTransaction::TYPE_WITHDRAWAL)
            ->where('status', WalletTransaction::STATUS_PENDING)
            ->sum('amount');
    }

    /** Parse + sanitize the ledger date filter into [startOfDay, endOfDay]. */
    private function resolveTxWindow(): array
    {
        try {
            $f = $this->txFrom !== '' ? CarbonImmutable::parse($this->txFrom)->startOfDay() : null;
        } catch (\Throwable) {
            $f = null;
        }

        try {
            $t = $this->txTo !== '' ? CarbonImmutable::parse($this->txTo)->endOfDay() : null;
        } catch (\Throwable) {
            $t = null;
        }

        if ($f && $t && $f->gt($t)) {
            [$f, $t] = [$t->startOfDay(), $f->endOfDay()];
        }

        return [$f, $t];
    }

    /* ───────────────────────── render (static shell) ───────────────────────── */

    public function render()
    {
        $seller = auth('seller')->user();

        // defensive shop bootstrap — null-safe (نشست منقضی روی مسیر update)
        if ($seller) {
            Shop::ensureForSeller($seller);
        }

        $wallet = $this->wallet();

        // bank-cards entry + withdraw modal destination (static chrome)
        $cards = BankCard::query()
            ->where('seller_id', auth('seller')->id())
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        // the «گردش حساب» heading count stays filter-aware (the filter
        // pickers live on this static shell and reach the ledger child
        // via #[Reactive] props)
        $txQuery = WalletTransaction::query()->where('wallet_id', $wallet->id);

        if ($this->txFrom !== '' || $this->txTo !== '') {
            [$f, $t] = $this->resolveTxWindow();
            $txQuery->when($f !== null, fn ($q) => $q->where('created_at', '>=', $f))
                ->when($t !== null, fn ($q) => $q->where('created_at', '<=', $t));
        }

        return view('livewire.seller.wallet-page', [
            'wallet' => $wallet,
            'cards' => $cards,
            // hero-card chip — در انتظار تأیید
            'pendingSum' => $this->pendingWithdrawals(),
            'txTotal' => $txQuery->count(),
            'depositGateways' => PaymentService::availableGateways(),
            'txDetail' => $this->txDetail,
        ])->title('کیف پول');
    }
}
