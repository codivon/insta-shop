<?php

namespace App\Support\Wallet;

use App\Models\Customer;
use App\Models\CustomerBankCard;
use App\Models\CustomerWallet;
use App\Models\CustomerWalletTransaction;
use App\Models\Order;
use App\Models\Shop;
use App\Support\Banking;
use App\Support\Fmt;
use App\Support\Payments\PaymentService;
use Illuminate\Support\Facades\DB;

/**
 * v0.70.0 — کیف پول مشتری (W1/W2/W4/W5/W6) — دفترکلِ سمت مشتری:
 *
 *   deposit   ← واریز از درگاه (CustomerWalletDepositService::finalizePaid)
 *   withdraw  → درخواست برداشت به کارت (رزرو فوری؛ تأیید/رد توسط مدیر)
 *   purchase  → پرداخت سفارش از کیف پول (کامل یا بخشِ پرداخت ترکیبی)
 *   refund    → بازگشت وجه: شکست پرداخت آنلاین (markFailed) یا لغو
 *               سهم/کل سفارشِ پرداخت‌شده (cancelShopSlice) — طبق درخواست
 *               مالک «در صورت کنسل شدن سفارش، هزینه به کیف پول واریز شود».
 *
 * SECURITY (آینهٔ WalletService فروشنده):
 *   • balance هرگز از بیرون تغییر نمی‌کند — همه‌جا lockForUpdate؛
 *   • برداشت رزرو فوری می‌شود (pending) و ردّ آن موجودی را برمی‌گرداند؛
 *   • گذار وضعیت تراکنش‌ها اتمی است (update شرطی + شمارش ردیف‌های اثرشده)؛
 *   • بازگشت وجه ایدمپوتنت است (یک ردیف refund برای هر سفارش/هر سهم).
 */
final class CustomerWalletService
{
    /* ─────────────────────────── order payment ─────────────────────── */

    /**
     * Debit the wallet for an order INSIDE the caller's DB transaction
     * (Order::createFromCart) — the order row and the wallet debit commit
     * or roll back together.
     *
     * The amount is re-clamped to the FRESH balance under the row lock:
     * the checkout computed min(balance, payable) a moment ago, but a
     * concurrent purchase could have drained the wallet in between — the
     * order always records the amount ACTUALLY debited (never more, never
     * a refused checkout because of a few toman race).
     *
     * @return int the amount actually debited (0 when the wallet is empty)
     */
    public static function debitForOrder(Customer $customer, int $amount, Order $order): int
    {
        $amount = max(0, $amount);

        if ($amount <= 0) {
            return 0;
        }

        $wallet = CustomerWallet::ensureForCustomer($customer->id);
        $fresh = CustomerWallet::query()->whereKey($wallet->id)->lockForUpdate()->first();

        $debit = min($amount, max(0, (int) ($fresh?->balance ?? 0)));

        if ($debit <= 0) {
            return 0;
        }

        $fresh->decrement('balance', $debit);

        /*
         * v0.76.0 — the FULL payment composition in the description: how
         * much left the wallet, whether that matched the request, and how
         * the REST of the order is being paid (online through which
         * gateway) — mirrors the seller-side composition clauses so both
         * ledgers tell the same story (owner request).
         */
        $gateway = (string) ($order->gateway ?? '');
        $gatewayLabel = PaymentService::GATEWAYS[$gateway] ?? $gateway;
        $onlineRemainder = max(0, (int) $order->total_amount - $debit);

        CustomerWalletTransaction::query()->create([
            'customer_wallet_id' => $fresh->id,
            'customer_id' => $customer->id,
            'type' => CustomerWalletTransaction::TYPE_PURCHASE,
            'amount' => $debit,
            'status' => CustomerWalletTransaction::STATUS_DONE,
            'order_id' => $order->id,
            'description' => mb_substr('پرداخت سفارش #'.WalletService::orderCode($order)
                .' — '.Fmt::money($debit).' از کیف پول پرداخت شد'
                .($debit < $amount ? ' (تقاضای اولیه: '.Fmt::money($amount).')' : '')
                .($onlineRemainder > 0
                    ? '؛ مابقی '.Fmt::money($onlineRemainder).' آنلاین از طریق '.$gatewayLabel
                    : '؛ کل مبلغ سفارش از کیف پول پرداخت شد'), 0, 255),
        ]);

        return $debit;
    }

    /**
     * Refund the FULL wallet-paid amount of an order back to the customer
     * wallet (payment failed online — Order::markFailed). Idempotent: only
     * one whole-order refund row per order (a failed order can never be
     * slice-canceled, so the whole-row and slice-row namespaces never mix).
     */
    public static function refundOrder(Order $order, string $description): void
    {
        $walletPaid = (int) $order->wallet_paid_amount;

        if ($walletPaid <= 0 || ! $order->customer_id) {
            return;
        }

        $wallet = CustomerWallet::ensureForCustomer((int) $order->customer_id);

        $exists = CustomerWalletTransaction::query()
            ->where('customer_wallet_id', $wallet->id)
            ->where('type', CustomerWalletTransaction::TYPE_REFUND)
            ->where('order_id', $order->id)
            ->whereNull('meta')
            ->exists();

        if ($exists) {
            return; // idempotent — a retried failure path never double-credits
        }

        $wallet->increment('balance', $walletPaid);

        CustomerWalletTransaction::query()->create([
            'customer_wallet_id' => $wallet->id,
            'customer_id' => $order->customer_id,
            'type' => CustomerWalletTransaction::TYPE_REFUND,
            'amount' => $walletPaid,
            'status' => CustomerWalletTransaction::STATUS_DONE,
            'order_id' => $order->id,
            'description' => $description !== '' ? $description : 'بازگشت وجه سفارش #'.WalletService::orderCode($order),
        ]);
    }

    /**
     * Refund ONE shop-slice's total back to the customer wallet when that
     * slice of a PAID order is canceled (Order::cancelShopSlice) — the
     * owner's rule: «در صورت کنسل شدن سفارش، هزینه به کیف پول واریز شود».
     * Idempotent per (order, shop) via the meta.shop_id key.
     */
    public static function refundSlice(Order $order, int $shopId, int $amount): void
    {
        $amount = max(0, $amount);

        if ($amount <= 0 || ! $order->customer_id) {
            return;
        }

        $wallet = CustomerWallet::ensureForCustomer((int) $order->customer_id);

        $exists = CustomerWalletTransaction::query()
            ->where('customer_wallet_id', $wallet->id)
            ->where('type', CustomerWalletTransaction::TYPE_REFUND)
            ->where('order_id', $order->id)
            ->where('meta->shop_id', $shopId)
            ->exists();

        if ($exists) {
            return; // idempotent per slice
        }

        $wallet->increment('balance', $amount);

        $shopName = (string) (Shop::query()->find($shopId)?->name ?? 'فروشگاه');

        CustomerWalletTransaction::query()->create([
            'customer_wallet_id' => $wallet->id,
            'customer_id' => $order->customer_id,
            'type' => CustomerWalletTransaction::TYPE_REFUND,
            'amount' => $amount,
            'status' => CustomerWalletTransaction::STATUS_DONE,
            'order_id' => $order->id,
            'meta' => ['shop_id' => $shopId],
            'description' => 'بازگشت وجه لغو سهم «'.$shopName.'» از سفارش #'.WalletService::orderCode($order)
                .' — کل مبلغ این سهم به کیف پول شما بازگشت',
        ]);
    }

    /* ─────────────────────────── withdrawals ───────────────────────── */

    /**
     * Reserve balance and log a PENDING withdrawal request to the
     * customer's ONE bank card (null = insufficient balance).
     */
    public static function requestWithdrawal(CustomerWallet $wallet, int $amount, CustomerBankCard $card): ?CustomerWalletTransaction
    {
        return DB::transaction(function () use ($wallet, $amount, $card): ?CustomerWalletTransaction {
            $fresh = CustomerWallet::query()->whereKey($wallet->id)->lockForUpdate()->first();

            if (! $fresh || $amount <= 0 || $fresh->balance < $amount) {
                return null;
            }

            $fresh->decrement('balance', $amount);

            return CustomerWalletTransaction::query()->create([
                'customer_wallet_id' => $fresh->id,
                'customer_id' => $fresh->customer_id,
                'type' => CustomerWalletTransaction::TYPE_WITHDRAW,
                'amount' => $amount,
                'status' => CustomerWalletTransaction::STATUS_PENDING,
                'description' => 'درخواست برداشت به کارت '.Banking::maskCard((string) $card->card_number),
                'card_number' => (string) $card->card_number,
                'sheba' => (string) ($card->sheba ?? ''),
            ]);
        });
    }

    /**
     * Admin approves a pending withdrawal (money was reserved at request
     * time). Atomic pending→done — approve+reject in two tabs can never
     * BOTH pay out and refund.
     */
    public static function approveWithdrawal(CustomerWalletTransaction $tx, ?string $adminNote = null): bool
    {
        if (! $tx->isWithdraw()) {
            return false;
        }

        $claimed = CustomerWalletTransaction::query()
            ->whereKey($tx->id)
            ->where('status', CustomerWalletTransaction::STATUS_PENDING)
            ->update([
                'status' => CustomerWalletTransaction::STATUS_DONE,
                'admin_note' => $adminNote !== '' && $adminNote !== null ? trim($adminNote) : null,
                'description' => 'برداشت تأییدشده — '.Fmt::money($tx->amount).' به کارت '.Banking::maskCard((string) $tx->card_number).' واریز شد',
            ]);

        return $claimed > 0;
    }

    /**
     * Admin rejects a pending withdrawal → refund the reserved balance.
     * Atomic pending→rejected — the refund increment runs ONLY when this
     * call wins the pending row.
     */
    public static function rejectWithdrawal(CustomerWalletTransaction $tx, ?string $adminNote = null): bool
    {
        if (! $tx->isWithdraw()) {
            return false;
        }

        return (bool) DB::transaction(function () use ($tx, $adminNote): bool {
            $claimed = CustomerWalletTransaction::query()
                ->whereKey($tx->id)
                ->where('status', CustomerWalletTransaction::STATUS_PENDING)
                ->update([
                    'status' => CustomerWalletTransaction::STATUS_REJECTED,
                    'admin_note' => $adminNote !== '' && $adminNote !== null ? trim($adminNote) : null,
                    'description' => 'درخواست رد شد — مبلغ به کیف پول بازگشت',
                ]);

            if ($claimed === 0) {
                return false;
            }

            $tx->wallet()->lockForUpdate()->first()?->increment('balance', (int) $tx->amount);

            return true;
        });
    }

    /* ──────────────────────── admin adjustment ─────────────────────── */

    /**
     * ADMIN MANUAL WALLET ADJUSTMENT (the admin customer-show page):
     * 'deposit' credits (+amount), 'withdraw' debits (−amount, refused
     * when the balance would go negative). The row lands in the
     * customer's ledger with the admin note verbatim.
     *
     * @param  string  $direction  'deposit'|'withdraw'
     * @return CustomerWalletTransaction|null null when the balance cannot cover a withdraw
     */
    public static function adminAdjust(CustomerWallet $wallet, string $direction, int $amount, ?string $note = null): ?CustomerWalletTransaction
    {
        $amount = max(0, $amount);

        if ($amount <= 0 || ! in_array($direction, ['deposit', 'withdraw'], true)) {
            return null;
        }

        $isDeposit = $direction === 'deposit';

        $tx = DB::transaction(function () use ($wallet, $isDeposit, $amount, $note): ?CustomerWalletTransaction {
            $fresh = CustomerWallet::query()->whereKey($wallet->id)->lockForUpdate()->first();

            if (! $fresh) {
                return null;
            }

            if (! $isDeposit && $fresh->balance < $amount) {
                return null; // never let the ledger go negative
            }

            $fresh->{$isDeposit ? 'increment' : 'decrement'}('balance', $amount);

            return CustomerWalletTransaction::query()->create([
                'customer_wallet_id' => $fresh->id,
                'customer_id' => $fresh->customer_id,
                'type' => $isDeposit ? CustomerWalletTransaction::TYPE_DEPOSIT : CustomerWalletTransaction::TYPE_WITHDRAW,
                'amount' => $amount,
                'status' => CustomerWalletTransaction::STATUS_DONE,
                'description' => ($isDeposit ? 'افزایش دستی توسط مدیریت' : 'کاهش دستی توسط مدیریت')
                    .($note !== null && trim($note) !== '' ? ' — '.trim($note) : ''),
            ]);
        });

        return $tx;
    }

    /** Human summary line for admin activity log entries. */
    public static function describe(CustomerWallet $wallet, int $amount): string
    {
        return Fmt::money($amount).' تومان — کیف پول مشتری #'.Fmt::toFa($wallet->customer_id);
    }
}
