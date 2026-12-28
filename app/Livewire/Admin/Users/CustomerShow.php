<?php

namespace App\Livewire\Admin\Users;

use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\CustomerBankCard;
use App\Models\CustomerWallet;
use App\Models\CustomerWalletTransaction;
use App\Models\Order;
use App\Models\Product;
use App\Support\ActivityLogger;
use App\Support\Fmt;
use App\Support\Wallet\CustomerWalletService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Admin — customer SHOW page (batch 77): identity card + stat cards +
 * orders chart, with separate URL-persisted tabs:
 *   overview | orders (search + status) | favorites | wallet (v0.70.0)
 */
#[Layout('layouts.admin-slot')]
class CustomerShow extends Component
{
    use GuardsPermissions;

    protected static string $permission = 'admin.users.customers';

    #[Url]
    public string $tab = 'overview';

    #[Url]
    public string $orderStatus = 'all';

    public int $perPage = 12;

    public bool $hasMore = true;

    private int $lastLoadAt = 0;

    public int $customerId = 0;

    public function mount(Customer $customer): void
    {
        $this->customerId = $customer->id;

        if (! in_array($this->tab, ['overview', 'orders', 'favorites', 'wallet'], true)) {
            $this->tab = 'overview';
        }

        if (! in_array($this->orderStatus, array_merge(['all'], Order::STATUSES), true)) {
            $this->orderStatus = 'all';
        }
    }

    public function updating(string $property): void
    {
        if ($property === 'orderStatus') {
            $this->perPage = 12;
            $this->hasMore = true;
        }
    }

    public function loadMore(): void
    {
        $now = (int) (microtime(true) * 1000);

        if ($now - $this->lastLoadAt < 400) {
            return;
        }

        $this->lastLoadAt = $now;
        $this->perPage += 12;
    }

    public function getCustomerProperty(): ?Customer
    {
        return Customer::query()->find($this->customerId);
    }

    /** 14-day chart of this customer's PAID orders. */
    public function getChartProperty(): Collection
    {
        $from = Carbon::today()->subDays(13);

        $rows = Order::query()
            ->where('customer_id', $this->customerId)
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$from->copy()->startOfDay(), now()])
            ->get(['paid_at', 'total_amount'])
            ->groupBy(fn ($order) => $order->paid_at?->format('Y-m-d'));

        return collect(range(0, 13))->map(function (int $i) use ($from, $rows) {
            $day = $from->copy()->addDays($i);
            $key = $day->format('Y-m-d');

            return [
                'label' => $day->locale('fa')->minDayName.' '.Fmt::toFa($day->day),
                'orders' => (int) ($rows[$key] ?? collect())->count(),
                'total' => (int) ($rows[$key] ?? collect())->sum('total_amount'),
            ];
        });
    }

    public function getStatsProperty(): array
    {
        $paid = Order::query()
            ->where('customer_id', $this->customerId)
            ->where('status', 'paid');

        return [
            'orders' => Order::query()->where('customer_id', $this->customerId)->count(),
            'paid_orders' => (clone $paid)->count(),
            'spent' => (int) (clone $paid)->sum('total_amount'),
            'favorites' => $this->customer?->favorites()->count() ?? 0,
            'addresses' => CustomerAddress::query()->where('customer_id', $this->customerId)->count(),
        ];
    }

    public function getOrdersProperty(): Collection
    {
        return Order::query()
            ->where('customer_id', $this->customerId)
            ->when($this->orderStatus !== 'all', fn ($q) => $q->where('status', $this->orderStatus))
            ->latest('id')
            ->limit($this->perPage)
            ->get();
    }

    public function getFavoritesProperty(): Collection
    {
        $ids = $this->customer?->favoriteProductIds() ?? [];

        if ($ids === []) {
            return collect();
        }

        return Product::query()
            ->whereIn('id', $ids)
            ->with(['mainImage', 'shop:id,name'])
            ->latest('id')
            ->limit(24)
            ->get();
    }

    /* ─────────────── wallet tab (v0.70.0 — W1/W2) ─────────────── */

    /** Manual adjustment form (wallet tab). */
    public string $adjustDirection = 'deposit';

    public string $adjustAmount = '';

    public string $adjustNote = '';

    public function getCustomerWalletProperty(): CustomerWallet
    {
        return CustomerWallet::ensureForCustomer($this->customerId);
    }

    public function getWalletCardProperty(): ?CustomerBankCard
    {
        return CustomerBankCard::query()->where('customer_id', $this->customerId)->orderBy('id')->first();
    }

    public function getWalletTransactionsProperty(): Collection
    {
        return CustomerWalletTransaction::query()
            ->where('customer_wallet_id', $this->customerWallet->id)
            ->latest('id')
            ->limit(25)
            ->get();
    }

    /** Pending withdrawals (already reserved) — approve/reject queue. */
    public function getPendingWithdrawalsProperty(): Collection
    {
        return CustomerWalletTransaction::query()
            ->where('customer_wallet_id', $this->customerWallet->id)
            ->where('type', CustomerWalletTransaction::TYPE_WITHDRAW)
            ->where('status', CustomerWalletTransaction::STATUS_PENDING)
            ->latest('id')
            ->get();
    }

    public function updatedAdjustAmount(mixed $value): void
    {
        $this->adjustAmount = Fmt::toLatin((string) $value);
    }

    /** Manual wallet adjust: 'deposit' credits, 'withdraw' debits (balance-guarded). */
    public function submitAdjust(): void
    {
        $amount = (int) Fmt::toLatin($this->adjustAmount);

        if ($amount <= 0) {
            $this->addError('adjustAmount', 'مبلغ را وارد کنید.');

            return;
        }

        $tx = CustomerWalletService::adminAdjust($this->customerWallet, $this->adjustDirection, $amount, $this->adjustNote);

        if ($tx === null) {
            $this->addError('adjustAmount', 'موجودی کیف پول برای کاهش این مبلغ کافی نیست.');

            return;
        }

        ActivityLogger::log(
            'customer_wallet.admin_adjust',
            ($this->adjustDirection === 'deposit' ? 'افزایش دستی' : 'کاهش دستی').' کیف پول مشتری به مبلغ '.Fmt::money($amount)
                .($this->adjustNote !== '' ? ' — توضیح: '.$this->adjustNote : ''),
            subject: $tx,
            after: ['amount' => $amount, 'direction' => $this->adjustDirection, 'balance' => (int) $this->customerWallet->refresh()->balance],
        );

        $this->adjustAmount = '';
        $this->adjustNote = '';

        $this->dispatch('panel-toast', type: 'success', message: 'تراکنش کیف پول مشتری ثبت شد.');
    }

    /** Approve a pending customer withdrawal (money was reserved at request time). */
    public function approveWithdraw(int $txId): void
    {
        $tx = CustomerWalletTransaction::query()
            ->where('customer_wallet_id', $this->customerWallet->id)
            ->where('type', CustomerWalletTransaction::TYPE_WITHDRAW)
            ->where('status', CustomerWalletTransaction::STATUS_PENDING)
            ->find($txId);

        if (! $tx) {
            return;
        }

        if (CustomerWalletService::approveWithdrawal($tx)) {
            ActivityLogger::log(
                'customer_wallet.withdraw.approved',
                'برداشت '.Fmt::money((int) $tx->amount).' از کیف پول مشتری تأیید شد — کارت '.mb_substr((string) $tx->card_number, -4),
                subject: $tx,
                after: ['status' => 'done'],
            );

            $this->dispatch('panel-toast', type: 'success', message: 'برداشت تأیید شد.');
        }
    }

    /** Reject a pending customer withdrawal → the reserved balance returns. */
    public function rejectWithdraw(int $txId): void
    {
        $tx = CustomerWalletTransaction::query()
            ->where('customer_wallet_id', $this->customerWallet->id)
            ->where('type', CustomerWalletTransaction::TYPE_WITHDRAW)
            ->where('status', CustomerWalletTransaction::STATUS_PENDING)
            ->find($txId);

        if (! $tx) {
            return;
        }

        if (CustomerWalletService::rejectWithdrawal($tx)) {
            ActivityLogger::log(
                'customer_wallet.withdraw.rejected',
                'برداشت '.Fmt::money((int) $tx->amount).' از کیف پول مشتری رد شد — مبلغ به کیف پول بازگشت',
                subject: $tx,
                after: ['status' => 'rejected'],
            );

            $this->dispatch('panel-toast', type: 'success', message: 'درخواست رد شد و مبلغ به کیف پول مشتری بازگشت.');
        }
    }

    public function render()
    {
        $customer = $this->customer;

        abort_if(! $customer, 404);

        return view('livewire.admin.users.customer-show', [
            'customer' => $customer,
            'stats' => $this->stats,
            'chart' => $this->chart,
            'orders' => $this->orders,
            'favorites' => $this->favorites,
            'hasMore' => $this->hasMore,
            'wallet' => $this->customerWallet,
            'walletCard' => $this->walletCard,
            'walletTransactions' => $this->walletTransactions,
            'pendingWithdrawals' => $this->pendingWithdrawals,
        ])->title('مشتری: '.($customer->full_name ?: Fmt::toFa($customer->phone)))
            ->layout('layouts.admin-slot', ['breadcrumb' => 'مدیریت کل — مشتریان']);
    }
}
