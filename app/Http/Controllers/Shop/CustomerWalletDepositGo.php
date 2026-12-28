<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\CustomerWalletDeposit;
use App\Support\ActivityLogger;
use App\Support\Payments\CustomerWalletDepositService;
use Illuminate\Http\Request;
use Throwable;

/**
 * Hands the CUSTOMER over to the payment gateway for a wallet deposit
 * (v0.70.0 — W2) — mirrors Seller\WalletDepositGo: lives outside Livewire
 * because the gateway hand-off must render the raw redirection form HTML.
 */
class CustomerWalletDepositGo extends Controller
{
    public function __invoke(Request $request, CustomerWalletDeposit $deposit)
    {
        $customer = $request->user('customer');

        /*
         * SECURITY: non-owned deposits answer 404 (not 403) — no oracle
         * for enumerating other customers' pending deposit ids.
         */
        abort_unless($customer && $deposit->customer_id === $customer->id, 404);

        // Already processed → back to the wallet with its state.
        if ($deposit->status !== CustomerWalletDeposit::STATUS_PENDING) {
            return redirect()->route('shop.wallet')
                ->with('wallet-flash', 'این درخواست واریز قبلاً پردازش شده است ('.$deposit->statusLabel().').');
        }

        try {
            $form = CustomerWalletDepositService::purchase($deposit);
        } catch (Throwable $e) {
            report($e);
            CustomerWalletDepositService::markFailed($deposit, $e->getMessage());

            return redirect()
                ->route('shop.wallet')
                ->with('wallet-deposit-error', 'اتصال به درگاه پرداخت برقرار نشد. لطفاً دوباره تلاش کنید.');
        }

        ActivityLogger::log(
            'customer_wallet.deposit.started',
            'مشتری برای واریز '.number_format($deposit->amount).' تومان به کیف پول، به درگاه «'.$deposit->gateway.'» هدایت شد',
            subject: $deposit,
            after: ['amount' => (int) $deposit->amount, 'gateway' => $deposit->gateway],
        );

        return response($form->render());
    }
}
