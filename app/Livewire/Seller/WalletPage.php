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

        session()->flash('wallet-flash', 'درخواست برداشت ثبت شد؛ پس از تأیید مدیر، مبلغ به کارت بانکی شما واریز می‌شود.');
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
        $this->detailId = null;
    }

    public function getTxDetailProperty(): ?WalletTransaction
    {
        if ($this->detailId === null) {
            return null;
        }

        return WalletTransaction::query()
            ->where('wallet_id', $this->wallet()->id)
            ->with('order:id,status')
            ->find($this->detailId);
    }

    /** Gross goods total of a deposit (net payout + kept commission). */
    public function txItemsTotal(WalletTransaction $tx): int
    {
        return (int) $tx->amount + (int) $tx->commission;
    }

    /** Commission percent of a deposit, rounded to a whole «٪». */
    public function txCommissionPercent(WalletTransaction $tx): int
    {
        $itemsTotal = $this->txItemsTotal($tx);

        return $itemsTotal > 0 ? (int) round($tx->commission * 100 / $itemsTotal) : 0;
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
