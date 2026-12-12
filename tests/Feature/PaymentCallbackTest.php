<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaymentLog;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Support\Payments\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesCheckoutFixtures;
use Tests\TestCase;

/**
 * Payment callback security + idempotency (GET|POST /shop/payment/callback).
 *
 * The endpoint is PUBLIC by design (banks redirect browsers at it) — its
 * only proof is the per-order HMAC token `t` (PaymentService::callbackToken
 * = hash_hmac('sha256', "payment-callback:{id}", app.key)). The suite
 * covers:
 *   • a forged/missing token is rejected BEFORE any verify()/finalizePaid()
 *     call, with a payment_logs audit row and ZERO state change;
 *   • the real local-gateway flow (PaymentRedirect → reserve → purchase →
 *     callback → verify → finalizePaid) settles stock, cart and wallet;
 *   • a re-delivered callback is a no-op (no double wallet credit);
 *   • a cancelled verification fails the order and RELEASES the reservation.
 *
 * The local test gateway is only allowed where app()->isLocal() — every
 * test here flips config('app.env') to 'local' first (phpunit.xml sets
 * APP_ENV=testing, where the local gateway is disabled by design).
 */
class PaymentCallbackTest extends TestCase
{
    use CreatesCheckoutFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resetModelStaticMemos();

        // the local test gateway (and its verify auto-inject) is LOCAL-only.
        // app()->isLocal() reads the container 'env' binding (NOT config('app.env')),
        // so both channels must be flipped for the whole request lifecycle.
        config(['app.env' => 'local']);
        $this->app->detectEnvironment(fn () => 'local');
    }

    /* ─────────── the HMAC token is the ONLY acceptable proof ─────────── */

    public function test_forged_token_is_rejected_without_any_state_change(): void
    {
        [$seller, $shop, $product] = array_values($this->createShopFixture(['stock' => 3]));
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $product, 1);

        $order = $this->makeOrder($customer, idempotencyToken: 'tok-forged');
        $order->forceFill(['gateway_ref' => 'TX-FORGED-TEST'])->save();
        $order->reserveStockForPayment();

        $this->get(route('shop.payment.callback', ['o' => $order->id, 't' => 'forged-attacker-token']))
            ->assertRedirect(route('landing'));

        $order->refresh();
        $product->refresh();

        $this->assertSame('pending', $order->status, 'a forged callback must never touch the order');
        $this->assertNull($order->paid_at);
        $this->assertNull($order->receipt_ref);
        $this->assertSame('TX-FORGED-TEST', $order->gateway_ref);
        $this->assertSame(2, (int) $product->stock, 'stock stays reserved, not released, not double-taken');

        $this->assertTrue(
            PaymentLog::query()
                ->where('order_id', $order->id)
                ->where('event', 'callback_rejected')
                ->where('ok', false)
                ->exists(),
            'the forgery attempt is audited into payment_logs',
        );
    }

    public function test_missing_token_is_rejected_too(): void
    {
        $fixture = $this->createShopFixture(['stock' => 3]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 1);

        $order = $this->makeOrder($customer, idempotencyToken: 'tok-missing');

        $this->get(route('shop.payment.callback', ['o' => $order->id]))
            ->assertRedirect(route('landing'));

        $this->assertSame('pending', $order->refresh()->status);
        $this->assertTrue(PaymentLog::query()->where('order_id', $order->id)->where('event', 'callback_rejected')->exists());
    }

    public function test_valid_token_minted_by_the_service_is_the_exact_hmac(): void
    {
        $fixture = $this->createShopFixture();
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 1);
        $order = $this->makeOrder($customer, idempotencyToken: 'tok-hmac');

        $expected = hash_hmac('sha256', 'payment-callback:'.$order->id, (string) config('app.key'));

        $this->assertSame($expected, PaymentService::callbackToken($order));
        $this->assertTrue(PaymentService::callbackTokenValid($order, $expected));
        $this->assertFalse(PaymentService::callbackTokenValid($order, ''));
        $this->assertFalse(PaymentService::callbackTokenValid($order, $expected.'x'));
    }

    public function test_unknown_order_id_redirects_home_quietly(): void
    {
        $this->get(route('shop.payment.callback', ['o' => 987654, 't' => 'anything']))
            ->assertRedirect(route('landing'));
    }

    /* ─────────── the real local-gateway happy path, end to end ─────────── */

    public function test_valid_callback_finalizes_the_order_and_credits_the_seller_wallet(): void
    {
        [$seller, $shop, $product] = array_values($this->createShopFixture(['stock' => 2]));
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $product, 1);

        $order = $this->makeOrder($customer, gateway: 'local', idempotencyToken: 'tok-happy');

        // 1) the payment hand-off (payment.go): reserve + purchase → the
        //    local gateway mints the transactionId into orders.gateway_ref
        $this->actingAs($customer, 'customer')
            ->get(route('shop.payment.go', $order))
            ->assertOk();

        $order->refresh();
        $product->refresh();

        $this->assertNotNull($order->gateway_ref, 'purchase stamped the gateway reference');
        $this->assertSame('local', $order->gateway);
        $this->assertNotNull($order->stock_reserved_at, 'the hand-off reserved the goods');
        $this->assertSame(1, (int) $product->stock);

        // 2) the gateway redirect comes back with the per-order HMAC token
        $response = $this->get(route('shop.payment.callback', [
            'o' => $order->id,
            't' => PaymentService::callbackToken($order),
        ]));

        $response->assertRedirect(route('shop.payment.result', $order->id));

        // 3) the whole settlement happened
        $order->refresh();
        $product->refresh();

        $this->assertSame('paid', $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertNotNull($order->receipt_ref);
        $this->assertSame(1, (int) $product->stock, 'reserve took the unit — finalize must not decrement again');

        $this->assertCartEmptied($customer);

        // 4) the seller wallet: 50000 with a 10% commission → 45000 payout
        $wallet = Wallet::query()->where('seller_id', $seller->id)->first();
        $this->assertNotNull($wallet);
        $this->assertSame(45000, (int) $wallet->balance);

        $tx = WalletTransaction::query()->where('order_id', $order->id)->first();
        $this->assertNotNull($tx);
        $this->assertSame(WalletTransaction::TYPE_DEPOSIT, $tx->type);
        $this->assertSame(WalletTransaction::STATUS_DONE, $tx->status);
        $this->assertSame(45000, (int) $tx->amount);
        $this->assertSame(5000, (int) $tx->commission, 'the platform commission is recorded');

        // 5) the verify is audited
        $this->assertTrue(
            PaymentLog::query()->where('order_id', $order->id)->where('event', 'verify_ok')->exists(),
        );
    }

    public function test_duplicate_valid_callback_is_idempotent(): void
    {
        [$seller, $shop, $product] = array_values($this->createShopFixture(['stock' => 2]));
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $product, 1);

        $order = $this->makeOrder($customer, gateway: 'local', idempotencyToken: 'tok-dup-callback');

        $this->actingAs($customer, 'customer')->get(route('shop.payment.go', $order))->assertOk();
        $order->refresh();

        $callbackUrl = route('shop.payment.callback', [
            'o' => $order->id,
            't' => PaymentService::callbackToken($order),
        ]);

        $this->get($callbackUrl)->assertRedirect(route('shop.payment.result', $order->id));
        $this->assertSame('paid', $order->refresh()->status);

        $balance = (int) Wallet::query()->where('seller_id', $seller->id)->first()->balance;
        $paidAt = $order->paid_at;
        $receipt = $order->receipt_ref;

        // the gateway re-delivers the same callback (double POST / retry)
        $this->get($callbackUrl)->assertRedirect(route('shop.payment.result', $order->id));

        $order->refresh();
        $product->refresh();

        $this->assertSame('paid', $order->status);
        $this->assertTrue($paidAt->equalTo($order->paid_at), 'paid_at untouched');
        $this->assertSame($receipt, $order->receipt_ref, 'receipt untouched');
        $this->assertSame($balance, (int) Wallet::query()->where('seller_id', $seller->id)->first()->balance, 'no double wallet credit');
        $this->assertSame(1, WalletTransaction::query()->where('order_id', $order->id)->count());
        $this->assertSame(1, (int) $product->stock);
        $this->assertSame(1, PaymentLog::query()->where('order_id', $order->id)->where('event', 'verify_ok')->count(), 'the second delivery exits BEFORE verify — no second verify_ok');
    }

    public function test_cancelled_callback_fails_the_order_and_releases_the_reservation(): void
    {
        [$seller, $shop, $product] = array_values($this->createShopFixture(['stock' => 2]));
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $product, 1);

        $order = $this->makeOrder($customer, gateway: 'local', idempotencyToken: 'tok-cancel');

        $this->actingAs($customer, 'customer')->get(route('shop.payment.go', $order))->assertOk();
        $this->assertSame(1, (int) $product->refresh()->stock, 'reserved at the hand-off');

        // the customer pressed «انصراف / پرداخت ناموفق» on the local gateway —
        // the callback carries cancel=1 and NO transactionId → verify throws
        $this->get(route('shop.payment.callback', [
            'o' => $order->id,
            't' => PaymentService::callbackToken($order),
            'cancel' => '1',
        ]))->assertRedirect(route('shop.payment.result', $order->id));

        $order->refresh();
        $product->refresh();

        $this->assertSame('failed', $order->status, 'verify-failure marks the order failed');
        $this->assertNull($order->paid_at);
        $this->assertSame(2, (int) $product->stock, 'the reservation was RELEASED back to the shelf');
        $this->assertNull($order->stock_reserved_at);
        $this->assertNull(Wallet::query()->where('seller_id', $seller->id)->first(), 'no wallet was ever created');

        $this->assertTrue(
            PaymentLog::query()->where('order_id', $order->id)->where('event', 'callback_failed')->where('ok', false)->exists(),
        );
    }

    public function test_callback_on_an_order_without_reservation_uses_the_legacy_decrement(): void
    {
        // a pending order that never went through payment.go (legacy row /
        // direct verify) still fails closed: the callback verifies and
        // finalizePaid takes the goods itself
        [$seller, $shop, $product] = array_values($this->createShopFixture(['stock' => 3]));
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $product, 2);

        $order = $this->makeOrder($customer, gateway: 'local', idempotencyToken: 'tok-no-reserve');
        $order->forceFill(['gateway_ref' => 'TX-SEED-777'])->save();

        // no payment.go → no reservation → the LOCAL verify auto-inject
        // restores transactionId from gateway_ref (app.env=local)
        $this->get(route('shop.payment.callback', [
            'o' => $order->id,
            't' => PaymentService::callbackToken($order),
        ]))->assertRedirect(route('shop.payment.result', $order->id));

        $order->refresh();
        $product->refresh();

        $this->assertSame('paid', $order->status);
        $this->assertSame(1, (int) $product->stock, 'the finalize path took 2 of 3 units');
        $this->assertNull($order->stock_reserved_at, 'never reserved — stamp stays null');
        $this->assertSame(1, WalletTransaction::query()->where('order_id', $order->id)->count());
        $this->assertCartEmptied($customer);
    }

    public function test_local_gateway_refuses_to_purchase_outside_local(): void
    {
        config(['app.env' => 'production']);
        $this->app->detectEnvironment(fn () => 'production');

        $fixture = $this->createShopFixture(['stock' => 2]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 1);

        $order = $this->makeOrder($customer, gateway: 'local', idempotencyToken: 'tok-prod');

        try {
            PaymentService::purchase($order);
            $this->fail('the local gateway must fail CLOSED outside local environments');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('درگاه آزمایشی', $e->getMessage());
        }

        $this->assertSame('pending', $order->refresh()->status);
        $this->assertNull($order->gateway_ref, 'no gateway transaction was minted');
    }
}
