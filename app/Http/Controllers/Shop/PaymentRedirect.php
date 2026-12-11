<?php

namespace App\Http\Controllers\Shop;

use App\Models\Order;
use App\Models\PaymentLog;
use App\Support\Checkout\StockShortageException;
use App\Support\Payments\PaymentService;
use Illuminate\Http\Request;
use Throwable;

/**
 * Hands the customer over to the payment gateway.
 *
 * Lives outside Livewire because the gateway hand-off must render the
 * raw redirection form HTML (a full document) returned by shetabit.
 */
class PaymentRedirect
{
    public function __invoke(Request $request, Order $order)
    {
        $customer = $request->user('customer');

        /*
         * SECURITY (v0.21.0): non-owned orders answer 404 (not 403) — a 403
         * for existing ids vs 404 for missing ones was a clean oracle for
         * enumerating other customers' pending order ids (sequential ids).
         */
        abort_unless($customer && $order->customer_id === $customer->id, 404);

        // Already processed → show its result page instead.
        if ($order->status !== 'pending') {
            return redirect()->route('shop.payment.result', $order->id);
        }

        /*
         * v0.42.0 — RESERVE the ordered stock at the payment hand-off
         * (was: an unlocked stock peek here, then NOTHING until
         * finalizePaid — so two simultaneous pay clicks on the last unit
         * both passed, both verified at the gateway and the order went
         * «paid» twice over an empty shelf).
         *
         * The reservation is atomic and idempotent: the racing customers
         * serialize on the product/variant row through the conditional
         * decrement — exactly ONE takes the unit, the loser's transaction
         * rolls back with a clear Persian error (StockShortageException)
         * and this redirect sends them back to the cart instead of the
         * gateway. Every non-paid exit releases the goods back through
         * markFailed (verify failure / gateway error / stale-pending reaper).
         */
        try {
            $order->reserveStockForPayment();
        } catch (StockShortageException $e) {
            PaymentLog::record(
                $order,
                $order->gateway,
                'stock_reserve_failed',
                null,
                null,
                false,
                'stock shortage at payment hand-off — '.$e->getMessage(),
            );
            $order->markFailed();

            return redirect()
                ->route('shop.cart')
                ->with('checkout-error', $e->getMessage());
        }

        try {
            $form = PaymentService::purchase($order);
        } catch (Throwable $e) {
            report($e);
            $order->markFailed();

            return redirect()
                ->route('shop.cart')
                ->with('checkout-error', 'اتصال به درگاه پرداخت برقرار نشد. لطفاً دوباره تلاش کنید.');
        }

        return response($form->render());
    }
}
