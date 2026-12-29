<?php

namespace App\Support\Payments;

use App\Models\CustomerWallet;
use App\Models\CustomerWalletDeposit;
use App\Models\CustomerWalletTransaction;
use Illuminate\Support\Facades\DB;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Payment\Facade\Payment;
use Throwable;

/**
 * v0.70.0 — Customer wallet-deposit payment engine (W2) — the twin of
 * WalletDepositService, operating on CustomerWalletDeposit instead of
 * WalletDeposit:
 *
 *   The CUSTOMER types an amount on «کیف پول» + picks a gateway
 *   (PaymentService::availableGateways), a pending CustomerWalletDeposit
 *   row is created and the browser is handed to the gateway via
 *   CustomerWalletDepositGo → purchase(). The PUBLIC callback
 *   (shop.wallet.deposit.callback → CustomerWalletDepositCallback)
 *   verifies with the SAME cryptographic verification as orders and ONLY
 *   THEN credits the customer wallet (TYPE_DEPOSIT transaction) — a
 *   forged/guessed callback never touches money.
 *
 * SECURITY (mirrors WalletDepositService):
 *  • per-deposit HMAC token in the callback URL (hash prefix
 *    «customer-deposit-callback:» — never the order/seller token);
 *  • the local TEST gateway is fail-closed outside local environments;
 *  • Zibal verify amount-mismatch check identical to the order path;
 *  • credit path is idempotent: only a PENDING row can be finalized.
 */
class CustomerWalletDepositService
{
    public static function callbackToken(CustomerWalletDeposit $deposit): string
    {
        return hash_hmac('sha256', 'customer-deposit-callback:'.$deposit->id, (string) config('app.key'));
    }

    public static function callbackTokenValid(CustomerWalletDeposit $deposit, string $token): bool
    {
        return $token !== ''
            && hash_equals(self::callbackToken($deposit), $token);
    }

    public static function callbackUrl(CustomerWalletDeposit $deposit): string
    {
        return route('shop.wallet.deposit.callback', ['d' => $deposit->id, 't' => self::callbackToken($deposit)]);
    }

    /**
     * Purchase the deposit through the chosen gateway; returns the
     * redirection form. $deposit->gateway must be an AVAILABLE gateway
     * (validated at submit time; re-checked here).
     *
     * @throws Throwable when the gateway refuses the purchase
     */
    public static function purchase(CustomerWalletDeposit $deposit): RedirectionForm
    {
        $gateway = array_key_exists($deposit->gateway, PaymentService::GATEWAYS)
            ? $deposit->gateway
            : PaymentService::activeGateway();

        // Fail CLOSED: outside local, the test gateway never touches money.
        if ($gateway === 'local' && ! PaymentService::localGatewayAllowed()) {
            $deposit->forceFill([
                'status' => CustomerWalletDeposit::STATUS_FAILED,
                'message' => 'درگاه آزمایشی روی سرور عملیاتی غیرفعال است',
            ])->save();

            throw new \RuntimeException('درگاه آزمایشی روی سرور عملیاتی غیرفعال است — از پنل مدیریت یک درگاه واقعی تنظیم کنید.');
        }

        $invoice = new Invoice;
        $invoice->amount(max(1, (int) $deposit->amount));
        $invoice->detail('orderId', 'CDEP-'.$deposit->id);

        // Credentials ride config('payment') — see PaymentService::
        // applyRuntimeConfig's docblock. Deposits are platform-bound
        // money — never split.
        PaymentService::applyRuntimeConfig($gateway);

        $manager = Payment::via($gateway)
            ->callbackUrl(self::callbackUrl($deposit));

        try {
            $manager->purchase($invoice, function ($driver, string $transactionId) use ($deposit, $gateway): void {
                $deposit->forceFill(['gateway' => $gateway, 'gateway_ref' => $transactionId])->save();
            });
        } catch (Throwable $e) {
            $deposit->forceFill(['message' => mb_substr($e->getMessage(), 0, 190)])->save();

            throw $e;
        }

        $deposit->refresh();

        $form = $manager->pay();

        // The local TEST gateway gets the project's own modern sandbox
        // page; real banks keep the vendor's default view.
        if ($gateway === 'local') {
            RedirectionForm::setViewPath(resource_path('views/vendor/multipay/local-form.php'));
        } else {
            RedirectionForm::setViewPath(RedirectionForm::getDefaultViewPath());
        }

        return $form;
    }

    /**
     * Verify the gateway callback against the deposit (amount-mismatch
     * + cryptography identical to PaymentService::verify).
     *
     * @throws Throwable on failure (canceled / invalid / previously verified…)
     */
    public static function verify(CustomerWalletDeposit $deposit): Receipt
    {
        $gateway = $deposit->gateway ?: PaymentService::activeGateway();

        /*
         * Success-path hardening for the LOCAL TEST gateway — identical to
         * WalletDepositService::verify (local environments only).
         */
        if ($gateway === 'local'
            && PaymentService::localGatewayAllowed()
            && (string) $deposit->gateway_ref !== ''
            && ! request()->filled('transactionId')
            && ! request()->boolean('cancel')) {
            request()->merge(['transactionId' => (string) $deposit->gateway_ref]);
        }

        PaymentService::applyRuntimeConfig($gateway);

        $receipt = Payment::via($gateway)
            ->amount($deposit->amount)
            ->transactionId((string) $deposit->gateway_ref)
            ->verify();

        /*
         * SECURITY: the paid amount is compared locally for the drivers
         * that do NOT re-send the amount at verify time (identical to the
         * order path — Zibal echoes the bound amount/paidAmount in RIAL).
         */
        if ($gateway === 'zibal') {
            $details = (array) $receipt->getDetails();
            $paidRial = (int) ($details['paidAmount'] ?? $details['amount'] ?? 0);

            if ($paidRial > 0 && (int) round($paidRial / 10) < (int) $deposit->amount) {
                throw new \RuntimeException('مبلغ پرداخت‌شده با مبلغ واریز مطابقت ندارد — تراکنش تأیید نشد.');
            }
        }

        return $receipt;
    }

    /**
     * THE MONEY MOMENT — credit the CUSTOMER wallet. Idempotent by
     * status: only a PENDING deposit reaches here; the row is locked so
     * a racing retried callback can never double-credit.
     */
    public static function finalizePaid(CustomerWalletDeposit $deposit, string $reference): CustomerWalletDeposit
    {
        return DB::transaction(function () use ($deposit, $reference) {
            $fresh = CustomerWalletDeposit::query()->whereKey($deposit->id)->lockForUpdate()->first();

            if ($fresh === null || $fresh->status !== CustomerWalletDeposit::STATUS_PENDING) {
                return $fresh; // already settled by a racing callback
            }

            $wallet = CustomerWallet::ensureForCustomer((int) $fresh->customer_id);
            $wallet->lockForUpdate();
            $wallet->increment('balance', (int) $fresh->amount);

            CustomerWalletTransaction::query()->create([
                'customer_wallet_id' => $wallet->id,
                'customer_id' => $fresh->customer_id,
                'type' => CustomerWalletTransaction::TYPE_DEPOSIT,
                'amount' => (int) $fresh->amount,
                'status' => CustomerWalletTransaction::STATUS_DONE,
                // v0.76.0 — Persian gateway label, never the raw slug
                'description' => 'واریز به کیف پول از طریق '.(PaymentService::GATEWAYS[$fresh->gateway] ?? $fresh->gateway)
                    .' — کد رهگیری '.mb_substr($reference, 0, 60),
            ]);

            $fresh->forceFill([
                'status' => CustomerWalletDeposit::STATUS_DONE,
                'message' => null,
                'meta' => ['reference' => mb_substr($reference, 0, 120)],
            ])->save();

            return $fresh;
        });
    }

    /** Mark a failed/canceled deposit (never credits anything). */
    public static function markFailed(CustomerWalletDeposit $deposit, ?string $message = null, bool $canceled = false): void
    {
        if ($deposit->status !== CustomerWalletDeposit::STATUS_PENDING) {
            return;
        }

        $deposit->forceFill([
            'status' => $canceled ? CustomerWalletDeposit::STATUS_CANCELED : CustomerWalletDeposit::STATUS_FAILED,
            'message' => $message !== null ? mb_substr($message, 0, 190) : null,
        ])->save();
    }
}
