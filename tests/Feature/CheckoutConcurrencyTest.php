<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\PaymentLog;
use App\Models\Product;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Support\Checkout\StockShortageException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesCheckoutFixtures;
use Tests\TestCase;

/**
 * Ports scripts/verify-checkout-race.php (the v0.42.0 anti-oversell
 * behavioral spec — «وقتی از محصول ۱ عدد باقی مانده و دو نفر همزمان روی
 * پرداخت کلیک می‌کنند») into real PHPUnit coverage, then extends it with
 * the release/finalize/legacy paths the script touches only indirectly.
 *
 * The script proves the RACES with real parallel processes; the suite
 * proves the same SERIALIZED invariants (one winner, zero rows touched by
 * the loser, no double decrements, idempotent re-entry) that the
 * row-locked conditional decrements guarantee.
 */
class CheckoutConcurrencyTest extends TestCase
{
    use CreatesCheckoutFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resetModelStaticMemos();
    }

    /* ─────────── double-click «پرداخت» — the idempotency token ─────────── */

    public function test_double_submit_with_same_token_reuses_one_order(): void
    {
        $fixture = $this->createShopFixture(['stock' => 5]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 1);

        $token = 'tok-'.md5('double-click');
        $created1 = false;
        $created2 = false;

        $orderA = $this->makeOrder($customer, gateway: 'local', idempotencyToken: $token, newlyCreated: $created1);
        $orderB = $this->makeOrder($customer, gateway: 'local', idempotencyToken: $token, newlyCreated: $created2);

        $this->assertNotNull($orderA);
        $this->assertSame($orderA->id, $orderB->id, 'the re-fired submit must re-use the SAME pending order');
        $this->assertTrue($created1, 'the first submit reports a real creation');
        $this->assertFalse($created2, 'the re-fired submit reports re-use (no notifications)');
        $this->assertSame(1, Order::query()->where('idempotency_token', $token)->count());
        $this->assertSame(1, Order::query()->count(), 'exactly ONE order row exists');
        $this->assertSame('pending', $orderB->refresh()->status);
    }

    public function test_same_token_from_two_customers_yields_one_order(): void
    {
        // RACE 1 of the script: two buyers carrying the same minted token
        // (one browser double-firing checkout) must collapse onto one order.
        $fixture = $this->createShopFixture(['stock' => 2]);
        $customerA = $this->createCustomerFixture();
        $customerB = $this->createCustomerFixture();

        $this->fillCart($customerA, $fixture['product'], 1);
        $this->fillCart($customerB, $fixture['product'], 1);

        $token = 'tok-'.md5('two-customers-one-click');
        $createdA = false;
        $createdB = false;

        $orderA = $this->makeOrder($customerA, idempotencyToken: $token, newlyCreated: $createdA);
        $orderB = $this->makeOrder($customerB, idempotencyToken: $token, newlyCreated: $createdB);

        $this->assertNotNull($orderA);
        $this->assertSame($orderA->id, $orderB->id);
        $this->assertTrue($createdA);
        $this->assertFalse($createdB);
        $this->assertSame(1, Order::query()->count());
    }

    /* ─────────── RACE 2 — two buyers, the LAST unit on the shelf ─────────── */

    public function test_last_unit_race_crowns_one_winner_and_never_oversells(): void
    {
        $fixture = $this->createShopFixture(['stock' => 1]);
        $customerA = $this->createCustomerFixture();
        $customerB = $this->createCustomerFixture();

        $this->fillCart($customerA, $fixture['product'], 1);
        $this->fillCart($customerB, $fixture['product'], 1);

        $orderA = $this->makeOrder($customerA, idempotencyToken: 'tok-A');
        $orderB = $this->makeOrder($customerB, idempotencyToken: 'tok-B');

        $this->assertNotNull($orderA);
        $this->assertNotNull($orderB);
        $this->assertNotSame($orderA->id, $orderB->id, 'two pending orders on the same single-unit product');

        // buyer A reaches payment.go first and takes the unit
        $orderA->reserveStockForPayment();

        // buyer B clicks pay a heartbeat later — the conditional decrement
        // hits ZERO rows → StockShortageException, whole tx rolled back
        try {
            $orderB->reserveStockForPayment();
            $this->fail('the loser of the last-unit race must throw StockShortageException');
        } catch (StockShortageException $e) {
            $this->assertStringContainsString('موجودی', $e->getMessage(), 'the customer-facing error names the shortage in Persian');
        }

        $fixture['product']->refresh();
        $orderA->refresh();
        $orderB->refresh();

        $this->assertSame(0, (int) $fixture['product']->stock, 'stock is 0 — never negative');
        $this->assertNotNull($orderA->stock_reserved_at, 'the winner carries the reservation stamp');
        $this->assertNull($orderB->stock_reserved_at, 'the loser rolled back — no stamp');
        $this->assertSame('pending', $orderB->status, 'the loser is still pending (caller decides the exit)');
        $this->assertSame('pending', $orderA->status);
    }

    public function test_reservation_is_idempotent_on_re_entry(): void
    {
        $fixture = $this->createShopFixture(['stock' => 3]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 2);

        $order = $this->makeOrder($customer, idempotencyToken: 'tok-reentry');
        $order->reserveStockForPayment();
        $stamp = $order->refresh()->stock_reserved_at;

        // a double-tabbed payment.go (or re-fired Livewire request) re-enters
        $order->reserveStockForPayment(); // must not throw, must not decrement again

        $fixture['product']->refresh();
        $order->refresh();

        $this->assertSame(1, (int) $fixture['product']->stock, '3 − 2 = 1: exactly one reservation happened');
        $this->assertNotNull($order->stock_reserved_at);
        $this->assertTrue($stamp->equalTo($order->stock_reserved_at), 'the stamp was set once');
    }

    /* ─────────── finalize (verify succeeded at the gateway) ─────────── */

    public function test_finalize_paid_after_reservation_settles_without_double_decrement(): void
    {
        $fixture = $this->createShopFixture(['stock' => 1]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 1);

        $order = $this->makeOrder($customer, idempotencyToken: 'tok-winner');
        $order->reserveStockForPayment();
        $this->assertSame(0, (int) $fixture['product']->refresh()->stock);

        $this->assertTrue($order->finalizePaid('receipt-1'));

        $fixture['product']->refresh();
        $order->refresh();

        $this->assertSame('paid', $order->status);
        $this->assertSame(0, (int) $fixture['product']->stock, 'the reservation already took the unit — finalize must NOT decrement again');
        $this->assertNotNull($order->paid_at);
        $this->assertSame('receipt-1', $order->receipt_ref);
        $this->assertCartEmptied($customer);
        $this->assertSame(0, Cart::query()->where('customer_id', $customer->id)->first()->items()->count());
    }

    public function test_finalize_paid_without_reservation_uses_fail_closed_legacy_decrement(): void
    {
        $fixture = $this->createShopFixture(['stock' => 5]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 2);

        // legacy row / direct verify: NO reservation stamp, stock still on the shelf
        $order = $this->makeOrder($customer, idempotencyToken: 'tok-legacy');
        $this->assertNull($order->stock_reserved_at);

        $this->assertTrue($order->finalizePaid('receipt-legacy'));

        $fixture['product']->refresh();
        $order->refresh();

        $this->assertSame('paid', $order->status);
        $this->assertSame(3, (int) $fixture['product']->stock, 'the legacy path takes the goods at finalize time');
        $this->assertCartEmptied($customer);
    }

    public function test_finalize_paid_without_reservation_fails_closed_on_empty_shelf(): void
    {
        $fixture = $this->createShopFixture(['stock' => 1]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 1);

        $order = $this->makeOrder($customer, idempotencyToken: 'tok-drained');

        // someone else bought the last unit while we were at the gateway
        $fixture['product']->forceFill(['stock' => 0])->save();

        try {
            $order->finalizePaid('receipt-oversell');
            $this->fail('finalizing over an empty shelf must throw (fail-closed)');
        } catch (StockShortageException $e) {
            $this->assertStringContainsString('موجودی', $e->getMessage());
        }

        $order->refresh();
        $fixture['product']->refresh();

        $this->assertSame('pending', $order->status, 'the whole tx rolled back — order NOT marked paid');
        $this->assertNull($order->paid_at);
        $this->assertSame(0, (int) $fixture['product']->stock);

        // the CALLER must now mark the order failed (فروش سرِ موجودی خالی ممنوع)
        $this->assertTrue($order->markFailed());
        $this->assertSame('failed', $order->refresh()->status);
    }

    public function test_duplicate_finalize_paid_is_an_idempotent_no_op(): void
    {
        $fixture = $this->createShopFixture(['stock' => 2]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 1);

        $order = $this->makeOrder($customer, idempotencyToken: 'tok-dup');
        $order->reserveStockForPayment();
        $this->assertTrue($order->finalizePaid('receipt-first'));

        $order->refresh();
        $paidAt = $order->paid_at;
        $stock = (int) $fixture['product']->refresh()->stock;
        $sellerPayout = max(0, 50000 - $fixture['seller']->commissionFor(50000));
        $wallet = Wallet::ensureForSeller($fixture['seller']->id);
        $txCount = WalletTransaction::query()->where('order_id', $order->id)->count();
        $this->assertSame(1, $txCount, 'exactly one seller deposit exists');
        $this->assertSame($sellerPayout, (int) $wallet->refresh()->balance);

        // the gateway re-delivers the callback (duplicate)
        $this->assertFalse($order->finalizePaid('receipt-second'));

        $order->refresh();
        $fixture['product']->refresh();

        $this->assertSame('paid', $order->status);
        $this->assertTrue($paidAt->equalTo($order->paid_at), 'paid_at is unchanged');
        $this->assertSame($stock, (int) $fixture['product']->stock, 'no double decrement');
        $this->assertSame(1, WalletTransaction::query()->where('order_id', $order->id)->count(), 'no double wallet credit');
        $this->assertSame('receipt-first', $order->receipt_ref, 'the first receipt wins');
    }

    /* ─────────── release paths (verify failed / abandoned checkout) ─────────── */

    public function test_mark_failed_releases_the_stock_reservation(): void
    {
        $fixture = $this->createShopFixture(['stock' => 1]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 1);

        $order = $this->makeOrder($customer, idempotencyToken: 'tok-release');
        $order->reserveStockForPayment();
        $this->assertSame(0, (int) $fixture['product']->refresh()->stock);

        $this->assertTrue($order->markFailed());

        $order->refresh();
        $fixture['product']->refresh();

        $this->assertSame('failed', $order->status);
        $this->assertSame(1, (int) $fixture['product']->stock, 'an abandoned checkout must not hold stock hostage');
        $this->assertNull($order->stock_reserved_at);
    }

    public function test_mark_failed_releases_the_discount_quota(): void
    {
        $fixture = $this->createShopFixture(['stock' => 5]);
        $discount = $this->createDiscountFixture($fixture['shop'], ['price' => 10000]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 1);

        $order = $this->makeOrder(
            $customer,
            checkout: ['discount' => $discount, 'discount_amount' => 10000],
            idempotencyToken: 'tok-discount',
        );

        $order->refresh();
        $discount->refresh();

        $this->assertSame(1, (int) $discount->used_count, 'creation claimed the quota');
        $this->assertSame($discount->code, $order->discount_code);
        $this->assertSame(40000, (int) $order->total_amount, '50000 − 10000');

        $this->assertTrue($order->markFailed());
        $discount->refresh();

        $this->assertSame(0, (int) $discount->used_count, 'a failed order must not burn the seller\'s cap');
        $this->assertSame('failed', $order->refresh()->status);
    }

    public function test_mark_failed_refuses_a_paid_order(): void
    {
        $fixture = $this->createShopFixture(['stock' => 2]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 1);

        $order = $this->makeOrder($customer, idempotencyToken: 'tok-refuse');
        $order->reserveStockForPayment();
        $this->assertTrue($order->finalizePaid('receipt-guard'));
        $this->assertSame(1, (int) $fixture['product']->refresh()->stock);

        // a duplicate callback racing finalizePaid must NOT flip paid → failed
        $this->assertFalse($order->markFailed());
        $this->assertSame('paid', $order->refresh()->status);
        $this->assertSame(1, (int) $fixture['product']->refresh()->stock, 'paid order keeps its settled stock');
        $this->assertNotNull($order->paid_at);
    }

    public function test_mark_failed_releases_variant_reservation(): void
    {
        $fixture = $this->createVariantProductFixture(['stock' => 2]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 2, (int) $fixture['variant']->id);

        $order = $this->makeOrder($customer, idempotencyToken: 'tok-variant-release');
        $order->reserveStockForPayment();
        $this->assertSame(0, (int) $fixture['variant']->refresh()->stock);

        $this->assertTrue($order->markFailed());

        $fixture['variant']->refresh();
        $fixture['product']->refresh();

        $this->assertSame('failed', $order->refresh()->status);
        $this->assertSame(2, (int) $fixture['variant']->stock, 'variant stock returned to the shelf');
        $this->assertSame(2, (int) $fixture['product']->stock, 'the denormalized aggregate was re-synced');
        $this->assertNull($order->stock_reserved_at);
    }

    /* ─────────── order creation guards ─────────── */

    public function test_over_stock_cart_line_is_a_hard_rejection(): void
    {
        $fixture = $this->createShopFixture(['stock' => 1]);
        $customer = $this->createCustomerFixture();

        // qty 3 against a shelf of 1 — the cart UI caps it, but a stale
        // page / crafted request must NOT silently cap the order
        $this->fillCart($customer, $fixture['product'], 3);

        try {
            $this->makeOrder($customer, idempotencyToken: 'tok-oversell');
            $this->fail('an over-stock line must be rejected at creation');
        } catch (StockShortageException $e) {
            $this->assertStringContainsString('موجودی', $e->getMessage());
        }

        $this->assertSame(0, Order::query()->count(), 'no order row may exist after the rejection');
        $this->assertSame(1, (int) $fixture['product']->refresh()->stock, 'creation never touches stock');
    }

    public function test_missing_or_empty_cart_creates_nothing(): void
    {
        $fixture = $this->createShopFixture();

        // no cart row at all
        $loner = $this->createCustomerFixture();
        $this->assertNull($this->makeOrder($loner, idempotencyToken: 'tok-empty'));

        // a cart that exists but has no purchasable line
        $withCart = $this->createCustomerFixture();
        Cart::ensureForCustomer($withCart);
        $this->assertNull($this->makeOrder($withCart, idempotencyToken: 'tok-empty-2'));

        // an unpublished product is filtered out → still nothing
        $fixture['product']->forceFill(['status' => 'draft'])->save();
        $shopper = $this->createCustomerFixture();
        $this->fillCart($shopper, $fixture['product'], 1);
        $this->assertNull($this->makeOrder($shopper, idempotencyToken: 'tok-empty-3'));

        $this->assertSame(0, Order::query()->count());
    }

    /* ─────────── downloadable goods — never stock-limited ─────────── */

    public function test_downloadable_products_bypass_the_stock_choke_points(): void
    {
        // stock 0 on purpose: downloadables must not care
        $fixture = $this->createShopFixture(['type' => Product::TYPE_DOWNLOADABLE, 'stock' => 0]);
        $customer = $this->createCustomerFixture();

        $this->fillCart($customer, $fixture['product'], 3);

        $item = Cart::query()->where('customer_id', $customer->id)->first()->items()->first();
        $this->assertSame(99, Order::lineStock($item), 'lineStock reports the "unlimited" sentinel for downloadables');

        $order = $this->makeOrder($customer, idempotencyToken: 'tok-download');
        $this->assertNotNull($order, 'qty 3 over stock 0 is fine for a downloadable');

        $order->reserveStockForPayment(); // must be a no-op for downloadables
        $this->assertNotNull($order->refresh()->stock_reserved_at);
        $this->assertSame(0, (int) $fixture['product']->refresh()->stock, 'downloadable stock untouched');

        $this->assertTrue($order->finalizePaid('receipt-download'));
        $order->refresh();
        $fixture['product']->refresh();

        $this->assertSame('paid', $order->status);
        $this->assertSame(0, (int) $fixture['product']->stock, 'no phantom decrement for downloadables');
        $this->assertCartEmptied($customer);
    }

    /* ─────────── variant-level reserve + aggregate sync ─────────── */

    public function test_variant_reservation_decrements_the_variant_and_re_syncs_aggregates(): void
    {
        $fixture = $this->createVariantProductFixture(['stock' => 3]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 2, (int) $fixture['variant']->id);

        $order = $this->makeOrder($customer, idempotencyToken: 'tok-variant');
        $order->reserveStockForPayment();

        $fixture['variant']->refresh();
        $fixture['product']->refresh();

        $this->assertSame(1, (int) $fixture['variant']->stock, 'the VARIANT shelf was drained, not the product');
        $this->assertSame(1, (int) $fixture['product']->stock, 'the denormalized product aggregate was re-synced');
        $this->assertNotNull($order->refresh()->stock_reserved_at);

        // finalize after reservation: variant stock must NOT be touched again
        $this->assertTrue($order->finalizePaid('receipt-variant'));

        $fixture['variant']->refresh();

        $this->assertSame('paid', $order->refresh()->status);
        $this->assertSame(1, (int) $fixture['variant']->stock, 'no double decrement on finalize');
    }

    public function test_variant_shortage_throws_per_line(): void
    {
        $fixture = $this->createVariantProductFixture(['stock' => 1]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 2, (int) $fixture['variant']->id);

        try {
            $this->makeOrder($customer, idempotencyToken: 'tok-variant-shortage');
            $this->fail('an over-stock VARIANT line must be rejected at creation');
        } catch (StockShortageException $e) {
            $this->assertStringContainsString('موجودی', $e->getMessage());
        }

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(1, (int) $fixture['variant']->refresh()->stock);
    }

    /* ─────────── the stale-pending reaper semantics ─────────── */

    public function test_stale_pending_order_can_be_reaped_and_releases_its_reservation(): void
    {
        $fixture = $this->createShopFixture(['stock' => 1]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 1);

        $order = $this->makeOrder($customer, idempotencyToken: 'tok-reaper');
        $order->reserveStockForPayment();

        // force the row stale: the customer never came back from the gateway
        $order->forceFill(['created_at' => now()->subDays(2)])->save();

        // the scheduled reaper marks abandoned pending orders failed —
        // exactly markFailed(): release the reservation, clear the stamp
        $this->assertTrue($order->markFailed());

        $order->refresh();
        $fixture['product']->refresh();

        $this->assertTrue($order->created_at->isBefore(now()->subDay()), 'the row really was stale (created_at > 1 day old)');
        $this->assertSame('failed', $order->status);
        $this->assertSame(1, (int) $fixture['product']->stock, 'reaped reservation returns the goods');
        $this->assertNull($order->stock_reserved_at);
    }

    public function test_payment_redirect_shortage_marks_order_failed_and_logs(): void
    {
        // the PaymentRedirect hand-off: reserve throws → stock_reserve_failed
        // log + markFailed + back to the cart with the Persian error
        $fixture = $this->createShopFixture(['stock' => 1]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 1);

        $order = $this->makeOrder($customer, idempotencyToken: 'tok-handoff');

        // the shelf drains between checkout and the payment hand-off
        $fixture['product']->forceFill(['stock' => 0])->save();

        $response = $this->actingAs($customer, 'customer')
            ->get(route('shop.payment.go', $order));

        $response->assertRedirect(route('shop.cart'));

        $order->refresh();
        $fixture['product']->refresh();

        $this->assertSame('failed', $order->status);
        $this->assertNull($order->stock_reserved_at);
        $this->assertTrue(
            PaymentLog::query()->where('order_id', $order->id)->where('event', 'stock_reserve_failed')->exists(),
            'the shortage at the hand-off is audited into payment_logs',
        );
        $this->assertSame(0, (int) $fixture['product']->stock);
    }

    /* ─────────── pool hygiene: reservation stamps are order-scoped ─────────── */

    public function test_reserve_refuses_to_run_on_a_failed_order(): void
    {
        $fixture = $this->createShopFixture(['stock' => 2]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 1);

        $order = $this->makeOrder($customer, idempotencyToken: 'tok-guard-reserve');
        $order->forceFill(['status' => 'failed'])->save();

        $order->reserveStockForPayment(); // no-op: only pending orders reserve

        $order->refresh();
        $fixture['product']->refresh();

        $this->assertNull($order->stock_reserved_at, 'a failed order never reserves');
        $this->assertSame(2, (int) $fixture['product']->stock);
    }

    public function test_unpublished_product_is_rejected_at_reservation_time(): void
    {
        $fixture = $this->createShopFixture(['stock' => 2]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 1);

        $order = $this->makeOrder($customer, idempotencyToken: 'tok-unpublished');

        // the seller pulls the product while the customer is at checkout
        $fixture['product']->forceFill(['status' => 'draft'])->save();

        try {
            $order->reserveStockForPayment();
            $this->fail('a reservation on an unpublished product must throw');
        } catch (StockShortageException $e) {
            $this->assertStringContainsString('موجودی', $e->getMessage());
        }

        $this->assertSame('pending', $order->refresh()->status);
        $this->assertNull($order->stock_reserved_at);
        $this->assertSame(2, (int) $fixture['product']->refresh()->stock, 'the rolled-back tx left the shelf intact');
    }
}
