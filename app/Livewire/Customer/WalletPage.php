<?php

namespace App\Livewire\Customer;

use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\CustomerBankCard;
use App\Models\CustomerWallet;
use App\Models\CustomerWalletDeposit;
use App\Models\CustomerWalletTransaction;
use App\Support\ActivityLogger;
use App\Support\AdminNotifier;
use App\Support\Banking;
use App\Support\Fmt;
use App\Support\Payments\PaymentService;
use App\Support\Wallet\CustomerWalletService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Customer — کیف پول مالونا (v0.70.0 — W1/W2):
 *
 *   • موجودی + دکمه‌های «واریز از درگاه» و «درخواست برداشت»
 *   • واریز: مبلغ + درگاه → ردیف pending → هند‌اُفِر کل‌صفحه به درگاه
 *     (CustomerWalletDepositGo) → callback عمومی با توکن HMAC شارژ می‌کند
 *   • برداشت: مقصد همیشه «کارت بانکی من» است (فقط یک کارت) — بدون کارت،
 *     برداشت رد می‌شود و کاربر به صفحهٔ کارت هدایت می‌شود؛ مبلغ بلافاصله
 *     رزرو می‌شود (pending) و پس از تأیید مدیر پرداخت می‌گردد
 *   • گردش حساب: deposit / withdraw / purchase / refund با فیلتر نوع
 *
 *آینهٔ سبک صفحهٔ کیف پول فروشنده — ولی تک‌کامپوننت (پنل مشتری سبک است).
 */
#[Layout('layouts.customer-slot')]
class WalletPage extends Component
{
    use NotifiesOnValidation;
    use WithPagination;

    public string $txType = 'all';

    /* ── withdraw modal ── */
    public bool $withdrawOpen = false;

    public string $withdrawAmount = '';

    /* ── deposit modal ── */
    public bool $depositOpen = false;

    public string $depositAmount = '';

    public string $depositGateway = '';

    public function mount(): void
    {
        // واریز از درگاه بیرونِ Livewire انجام می‌شود (کل‌صفحه) — کنترلرها
        // این کلیدهای session را روی راه بازگشت flash می‌کنند.
        if ($error = session('wallet-deposit-error')) {
            $this->dispatch('panel-toast', type: 'error', message: (string) $error);
        } elseif ($notice = session('wallet-flash')) {
            $this->dispatch('panel-toast', type: 'success', message: (string) $notice);
        }
    }

    /* ───────────────────────── data ───────────────────────── */

    protected function wallet(): ?CustomerWallet
    {
        $customerId = (int) auth('customer')->id();

        return $customerId > 0 ? CustomerWallet::ensureForCustomer($customerId) : null;
    }

    /** The customer's ONE bank card (null when none — withdrawals blocked). */
    public function getCardProperty(): ?CustomerBankCard
    {
        $customerId = (int) auth('customer')->id();

        return $customerId > 0
            ? CustomerBankCard::query()->where('customer_id', $customerId)->orderBy('id')->first()
            : null;
    }

    /** Pending withdrawal total (already deducted from balance) — chip. */
    public function getPendingSumProperty(): int
    {
        $wallet = $this->wallet();

        return $wallet === null ? 0 : (int) CustomerWalletTransaction::query()
            ->where('customer_wallet_id', $wallet->id)
            ->where('type', CustomerWalletTransaction::TYPE_WITHDRAW)
            ->where('status', CustomerWalletTransaction::STATUS_PENDING)
            ->sum('amount');
    }

    public function getTransactionsProperty()
    {
        $wallet = $this->wallet();

        if ($wallet === null) {
            return CustomerWalletTransaction::query()->whereRaw('1 = 0')->paginate(10);
        }

        return CustomerWalletTransaction::query()
            ->where('customer_wallet_id', $wallet->id)
            ->when($this->txType !== 'all' && array_key_exists($this->txType, $this->typeFilters()), fn ($q) => $q->where('type', $this->txType))
            ->latest('id')
            ->paginate(10);
    }

    /** Filter chips of the ledger (all + the four ledger types). */
    public function typeFilters(): array
    {
        return [
            'all' => 'همه',
            CustomerWalletTransaction::TYPE_DEPOSIT => 'واریز از درگاه',
            CustomerWalletTransaction::TYPE_WITHDRAW => 'برداشت',
            CustomerWalletTransaction::TYPE_PURCHASE => 'پرداخت سفارش',
            CustomerWalletTransaction::TYPE_REFUND => 'بازگشت وجه',
        ];
    }

    public function setTxType(string $type): void
    {
        $this->txType = array_key_exists($type, $this->typeFilters()) ? $type : 'all';
        $this->resetPage();
    }

    /* ───────────────────────── deposit modal ───────────────────────── */

    public function openDeposit(): void
    {
        $this->resetErrorBag();
        $this->depositAmount = '';
        $this->depositGateway = array_key_first(PaymentService::availableGateways()) ?? '';
        $this->depositOpen = true;
    }

    public function closeDeposit(): void
    {
        $this->skipRender();

        $this->depositOpen = false;
        $this->depositAmount = '';
        $this->resetErrorBag();
    }

    public function updatedDepositAmount(mixed $value): void
    {
        $this->depositAmount = Fmt::toLatin((string) $value);
    }

    /** Create the PENDING deposit row and hand the browser to the gateway. */
    public function submitDeposit()
    {
        $customer = auth('customer')->user();

        if (! $customer) {
            return $this->redirect(route('shop.login'), navigate: true);
        }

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

        $deposit = CustomerWalletDeposit::query()->create([
            'customer_id' => $customer->id,
            'amount' => (int) $this->depositAmount,
            'gateway' => $this->depositGateway,
            'status' => CustomerWalletDeposit::STATUS_PENDING,
        ]);

        ActivityLogger::log(
            'customer_wallet.deposit.requested',
            'مشتری برای شارژ '.Fmt::money($deposit->amount).' تومان کیف پول، درگاه '.$gateways[$deposit->gateway].' را انتخاب کرد',
            subject: $deposit,
            after: ['amount' => (int) $deposit->amount, 'gateway' => $deposit->gateway],
        );

        // full-page hand-off to the gateway (renders the redirection form)
        return $this->redirect(route('shop.wallet.deposit.go', $deposit), navigate: false);
    }

    /* ───────────────────────── withdraw modal ───────────────────────── */

    public function openWithdraw(): void
    {
        $this->resetErrorBag();
        $this->withdrawAmount = '';
        $this->withdrawOpen = true;
    }

    public function closeWithdraw(): void
    {
        $this->skipRender();

        $this->withdrawOpen = false;
        $this->withdrawAmount = '';
        $this->resetErrorBag();
    }

    public function updatedWithdrawAmount(mixed $value): void
    {
        $this->withdrawAmount = Fmt::toLatin((string) $value);
    }

    public function submitWithdraw(): void
    {
        $wallet = $this->wallet();

        if (! $wallet || ! auth('customer')->check()) {
            $this->redirect(route('shop.login'), navigate: true);

            return;
        }

        // the destination is ALWAYS the customer's ONE bank card — a
        // customer without a card cannot request a withdrawal
        $card = $this->card;

        if (! $card || (string) $card->card_number === '') {
            $this->addError('withdrawCard', 'هنوز کارت بانکی ثبت نکرده‌اید؛ اول از صفحهٔ «کارت بانکی من» کارت خود را وارد کنید، بعد درخواست بدهید.');

            return;
        }

        $this->validateWithToast(fn () => $this->validate([
            'withdrawAmount' => ['required', 'integer', 'min:50000', 'max:'.$wallet->balance],
        ], [
            'withdrawAmount.required' => 'مبلغ برداشت را وارد کنید.',
            'withdrawAmount.integer' => 'مبلغ برداشت باید عدد باشد.',
            'withdrawAmount.min' => 'حداقل مبلغ برداشت ۵۰٬۰۰۰ تومان است.',
            'withdrawAmount.max' => 'مبلغ درخواستی بیشتر از موجودی قابل برداشت است.',
        ]));

        $amount = (int) $this->withdrawAmount;

        $tx = CustomerWalletService::requestWithdrawal($wallet, $amount, $card);

        if ($tx === null) {
            $this->addError('withdrawAmount', 'موجودی کافی نیست.');

            return;
        }

        ActivityLogger::log(
            'customer_wallet.withdraw',
            'درخواست برداشت '.Fmt::money($amount).' از کیف پول مشتری ثبت شد — مقصد: '.Banking::maskCard((string) $card->card_number),
            subject: $tx,
            after: ['amount' => $amount, 'card' => '••••'.mb_substr((string) $card->card_number, -4)],
        );

        AdminNotifier::notify(
            'customer_wallet.withdraw',
            'درخواست برداشت مشتری 💰 '.Fmt::money($amount),
            'مشتری '.($customer = auth('customer')->user())?->full_name.' ('.Fmt::toFa((string) $customer?->phone).') درخواست برداشت به کارت '.Banking::maskCard((string) $card->card_number).' ثبت کرد — نیاز به تایید شما.',
            route('admin.users.customers.show', ['customer' => $wallet->customer_id, 'tab' => 'wallet']),
            'wallet',
            $tx,
        );

        $this->withdrawOpen = false;
        $this->withdrawAmount = '';

        $this->dispatch('panel-toast', type: 'success', message: 'درخواست برداشت ثبت شد؛ پس از تأیید مدیر، مبلغ به کارت بانکی شما واریز می‌شود.');
    }

    public function render()
    {
        $wallet = $this->wallet();

        if (! $wallet || ! auth('customer')->check()) {
            $this->redirect(route('shop.login'), navigate: true);

            return view('livewire.customer.wallet-page', [
                'wallet' => null,
                'depositGateways' => [],
                'card' => null,
                'pendingSum' => 0,
                'transactions' => CustomerWalletTransaction::query()->whereRaw('1 = 0')->paginate(10),
            ])->title('کیف پول');
        }

        return view('livewire.customer.wallet-page', [
            'wallet' => $wallet,
            'depositGateways' => PaymentService::availableGateways(),
            'card' => $this->card,
            'pendingSum' => $this->pendingSum,
            'transactions' => $this->transactions,
        ])->title('کیف پول');
    }
}
