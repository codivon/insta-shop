<?php

namespace Tests\Feature;

use App\Livewire\Customer\CheckoutPage;
use App\Models\BankCard;
use App\Models\BnplSettlement;
use App\Models\Carrier;
use App\Models\Discount;
use App\Models\Order;
use App\Models\OrderShipment;
use App\Models\PaymentLog;
use App\Models\Setting;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Support\Checkout\DiscountEvaluator;
use App\Support\Payments\PaymentService;
use App\Support\Payments\SplitPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use ReflectionMethod;
use Shetabit\Multipay\Invoice;
use Tests\CreatesCheckoutFixtures;
use Tests\TestCase;

/**
 * Multi-vendor checkout + settlement (the «موج تسویه» business rules):
 *
 *   R1 — a seller discount code belongs to ONE shop: 100% of the discount
 *        lands on THAT shop's order_shipments slice (never a proportional
 *        spread over every shop), shipping is never discounted, and the
 *        caller-passed discount_amount is recomputed server-side under the
 *        discount row lock (tamper-proof).
 *   R2 — per-shop carriers/shipping: never discounted, POD excluded from
 *        the online total (regression tests).
 *   R3 — settlement: each seller is credited
 *        goodsNet + shipping − commissionFor(goodsNet)
 *        where goodsNet = slice.items_total − slice.discount_amount; the
 *        same math drives SplitPlan (gateway split shares) and the slice
 *        cancellation pay-back.
 */
class MultiVendorCheckoutTest extends TestCase
{
    use CreatesCheckoutFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resetModelStaticMemos();

        // the local test gateway (and its verify auto-inject) is LOCAL-only —
        // the settlement tests ride the full payment.go → callback flow.
        config(['app.env' => 'local']);
        $this->app->detectEnvironment(fn () => 'local');
    }

    /* ───────────────────────── helpers ───────────────────────── */

    /**
     * The shipments snapshot CheckoutPage would freeze for per-shop online
     * shipping costs. carrier_id 0 = unknown carrier → ensureShopShipments
     * treats it as a normal (non-POD) online carrier and keeps the cost.
     *
     * @param  array<int, int>  $costsByShop
     * @return list<array{shop_id: int, carrier_id: int, carrier_title: string, cost: int}>
     */
    protected function shipmentsFor(array $costsByShop): array
    {
        $shipments = [];

        foreach ($costsByShop as $shopId => $cost) {
            $shipments[] = [
                'shop_id' => (int) $shopId,
                'carrier_id' => 0,
                'carrier_title' => 'حامل تستی',
                'cost' => (int) $cost,
            ];
        }

        return $shipments;
    }

    /** Slice snapshot of one shop. */
    protected function slice(Order $order, int $shopId): OrderShipment
    {
        $slice = OrderShipment::query()
            ->where('order_id', $order->id)
            ->where('shop_id', $shopId)
            ->first();

        $this->assertNotNull($slice, 'every cart shop must own an order_shipments slice');

        return $slice;
    }

    /** One commission-snapshot row of one shop (orders.commissions JSON). */
    protected function snapshotRow(Order $order, int $shopId): array
    {
        $row = collect($order->commissions ?? [])
            ->first(fn (array $row): bool => (int) ($row['shop_id'] ?? 0) === $shopId);

        $this->assertNotNull($row, 'the settlement snapshot must contain this shop');

        return $row;
    }

    /**
     * The per-shop BNPL gateway payload (PaymentService::bnplCartLines is
     * private static — the private math IS the business rule under test).
     *
     * @return list<array{shop_id: int, shop_name: string, items_total: int, fee: int, shipping: int, discount: int, total: int, items: list<array{id: int, name: string, count: int, amount: int, category: string}>}>
     */
    protected function bnplCartLines(Order $order): array
    {
        $method = new ReflectionMethod(PaymentService::class, 'bnplCartLines');

        return $method->invoke(null, $order);
    }

    /* ───────────── R1-a — codes from OTHER shops are rejected ───────────── */

    public function test_discount_code_from_shop_not_in_cart_is_rejected(): void
    {
        $a = $this->createShopFixture();
        $b = $this->createShopFixture();
        $c = $this->createShopFixture();

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);
        $this->fillCart($customer, $b['product'], 1);

        $discountC = $this->createDiscountFixture($c['shop'], ['code' => 'SHOPC10']);

        // 1) the evaluator itself: shop C has NO cart lines → exact Persian error
        [, , $message] = DiscountEvaluator::evaluate($discountC, $customer, collect());

        $this->assertSame('محصولی برای اعمال این کد در سبد شما نیست.', $message);

        // 2) through the checkout page: «اعمال کد» fails with the same message
        $component = $this->actingAs($customer, 'customer')
            ->get('/shop/checkout')
            ->assertOk();

        $component = Livewire::test(CheckoutPage::class)
            ->set('discountCode', 'shopc10')
            ->call('applyDiscount');

        $component->assertSet('discountApplied', false);
        $component->assertSet('discountAmount', 0);
        $this->assertSame('محصولی برای اعمال این کد در سبد شما نیست.', $component->get('discountMessage'));
        $this->assertTrue($component->errors()->has('discountCode'));

        // and no order row carries the code
        $this->assertSame(0, Order::query()->where('discount_code', 'SHOPC10')->count());
    }

    /* ───────────── R1-b — one code, three shops: only its own shop ───────────── */

    public function test_seller_code_discounts_only_that_shop_across_three_shops(): void
    {
        $a = $this->createShopFixture();                       // goods 50000
        $b = $this->createShopFixture(['price' => 40000]);     // goods 40000
        $c = $this->createShopFixture(['price' => 30000]);     // goods 30000

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);
        $this->fillCart($customer, $b['product'], 1);
        $this->fillCart($customer, $c['product'], 1);

        $discount = $this->createDiscountFixture($a['shop'], ['code' => 'ONLYA', 'price' => 10000]);

        $order = $this->makeOrder($customer, checkout: [
            'shipments' => $this->shipmentsFor([$a['shop']->id => 30000, $b['shop']->id => 20000, $c['shop']->id => 10000]),
            'shipping_cost' => 60000,
            'discount' => $discount,
            'discount_amount' => 10000,
        ]);

        $this->assertNotNull($order);

        // the discount was NOT scaled by the whole cart: fixed 10000 against
        // shop A's subtotal only (≤ A's subtotal)
        $this->assertSame(10000, (int) $order->discount_amount);
        $this->assertLessThanOrEqual(50000, (int) $order->discount_amount);

        // payable = (A − d) + B + C + Σshipping
        $this->assertSame(170000, (int) $order->total_amount);

        // the order remembers WHO owns the code
        $this->assertSame($discount->code, $order->discount_code);
        $this->assertSame($a['shop']->id, (int) $order->discount_shop_id);
        $this->assertSame(1, (int) $discount->refresh()->used_count);

        // 100% of the discount sits on A's slice — B/C pay full price + full shipping
        $sliceA = $this->slice($order, $a['shop']->id);
        $sliceB = $this->slice($order, $b['shop']->id);
        $sliceC = $this->slice($order, $c['shop']->id);

        $this->assertSame(10000, (int) $sliceA->discount_amount);
        $this->assertSame(50000, (int) $sliceA->items_total);
        $this->assertSame(30000, (int) $sliceA->shipping_cost);
        $this->assertSame(70000, (int) $sliceA->total); // A − d + A_shipping

        $this->assertSame(0, (int) $sliceB->discount_amount);
        $this->assertSame(20000, (int) $sliceB->shipping_cost);
        $this->assertSame(60000, (int) $sliceB->total);

        $this->assertSame(0, (int) $sliceC->discount_amount);
        $this->assertSame(10000, (int) $sliceC->shipping_cost);
        $this->assertSame(40000, (int) $sliceC->total);

        // the slices tile the payable amount exactly
        $this->assertSame(
            (int) $order->total_amount,
            (int) $sliceA->total + (int) $sliceB->total + (int) $sliceC->total,
        );
    }

    /* ───────────── R2 — shipping is never discounted ───────────── */

    public function test_discount_never_touches_shipping(): void
    {
        $a = $this->createShopFixture();                       // goods 50000
        $b = $this->createShopFixture(['price' => 40000]);     // goods 40000

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);
        $this->fillCart($customer, $b['product'], 1);

        // 50% percent code with a 5000 ceiling on shop A → 5000 (never 25000)
        $discount = $this->createDiscountFixture($a['shop'], [
            'type' => Discount::TYPE_PERCENT,
            'percent' => 50,
            'price' => 0,
        ]);

        // (the fixture helper does not merge arbitrary overrides — set the ceiling explicitly)
        $discount->forceFill(['discount_ceiling' => 5000])->save();

        $order = $this->makeOrder($customer, checkout: [
            'shipments' => $this->shipmentsFor([$a['shop']->id => 30000, $b['shop']->id => 20000]),
            'shipping_cost' => 50000,
            'discount' => $discount,
            'discount_amount' => 5000,
        ]);

        $this->assertNotNull($order);

        // goods discount respects the ceiling…
        $this->assertSame(5000, (int) $order->discount_amount);

        // …but the shipping costs ride untouched on the order AND the slices
        $this->assertSame(50000, (int) $order->shipping_cost);

        $sliceA = $this->slice($order, $a['shop']->id);
        $sliceB = $this->slice($order, $b['shop']->id);

        $this->assertSame(30000, (int) $sliceA->shipping_cost);
        $this->assertSame(20000, (int) $sliceB->shipping_cost);
        $this->assertSame(5000, (int) $sliceA->discount_amount);
        $this->assertSame(0, (int) $sliceB->discount_amount);

        // payable math: (50000 − 5000) + 40000 + 50000 shipping
        $this->assertSame(135000, (int) $order->total_amount);
        $this->assertSame(135000, (int) $sliceA->total + (int) $sliceB->total);
    }

    /* ───────────── R3 — the settlement formula, end to end ───────────── */

    public function test_settlement_credits_each_seller_goods_minus_discount_plus_shipping_minus_commission(): void
    {
        $a = $this->createShopFixture();                       // goods 50000, commission 10%
        $b = $this->createShopFixture(['price' => 40000]);     // goods 40000, commission 10%

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);
        $this->fillCart($customer, $b['product'], 1);

        $discount = $this->createDiscountFixture($a['shop'], ['code' => 'SETTLE', 'price' => 10000]);

        $order = $this->makeOrder($customer, gateway: 'local', checkout: [
            'shipments' => $this->shipmentsFor([$a['shop']->id => 30000, $b['shop']->id => 20000]),
            'shipping_cost' => 50000,
            'discount' => $discount,
            'discount_amount' => 10000,
        ], idempotencyToken: 'tok-mv-settlement');

        $this->assertNotNull($order);

        // 1) the payment hand-off: reserve + purchase
        $this->actingAs($customer, 'customer')
            ->get(route('shop.payment.go', $order))
            ->assertOk();

        // 2) the gateway callback settles the order
        $this->get(route('shop.payment.callback', [
            'o' => $order->id,
            't' => PaymentService::callbackToken($order),
        ]))->assertRedirect(route('shop.payment.result', $order->id));

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame(130000, (int) $order->total_amount);

        // seller A: goodsNet 40000 + shipping 30000 − 10% × 40000 = 66000
        $walletA = Wallet::query()->where('seller_id', $a['seller']->id)->first();
        $this->assertNotNull($walletA);
        $this->assertSame(66000, (int) $walletA->balance);

        // seller B: goodsNet 40000 + shipping 20000 − 10% × 40000 = 56000
        $walletB = Wallet::query()->where('seller_id', $b['seller']->id)->first();
        $this->assertNotNull($walletB);
        $this->assertSame(56000, (int) $walletB->balance);

        // exactly one deposit row per seller, commission column = commission on goodsNet
        $this->assertSame(2, WalletTransaction::query()->where('order_id', $order->id)->count());

        $txA = WalletTransaction::query()->where('order_id', $order->id)
            ->where('wallet_id', $walletA->id)->first();
        $this->assertNotNull($txA);
        $this->assertSame(WalletTransaction::TYPE_DEPOSIT, $txA->type);
        $this->assertSame(66000, (int) $txA->amount);
        $this->assertSame(4000, (int) $txA->commission);
        $this->assertStringContainsString('ارسال', (string) $txA->description, 'the deposit report states the shipping component');
        $this->assertStringContainsString('تخفیف', (string) $txA->description);

        $txB = WalletTransaction::query()->where('order_id', $order->id)
            ->where('wallet_id', $walletB->id)->first();
        $this->assertNotNull($txB);
        $this->assertSame(56000, (int) $txB->amount);
        $this->assertSame(4000, (int) $txB->commission);

        // the commissions snapshot carries the component keys per shop
        $rowA = $this->snapshotRow($order, $a['shop']->id);
        $this->assertSame(50000, (int) $rowA['items_total']);
        $this->assertSame(10000, (int) $rowA['discount_amount']);
        $this->assertSame(30000, (int) $rowA['shipping_cost']);
        $this->assertSame(40000, (int) $rowA['commission_base']);
        $this->assertSame(4000, (int) $rowA['commission_amount']);
        $this->assertSame(66000, (int) $rowA['payout']);

        $rowB = $this->snapshotRow($order, $b['shop']->id);
        $this->assertSame(40000, (int) $rowB['items_total']);
        $this->assertSame(0, (int) $rowB['discount_amount']);
        $this->assertSame(20000, (int) $rowB['shipping_cost']);
        $this->assertSame(40000, (int) $rowB['commission_base']);
        $this->assertSame(4000, (int) $rowB['commission_amount']);
        $this->assertSame(56000, (int) $rowB['payout']);

        // the books close: payouts + platform commissions = what the customer paid
        $this->assertSame(
            (int) $order->total_amount,
            66000 + 56000 + (int) $rowA['commission_amount'] + (int) $rowB['commission_amount'],
        );

        $this->assertTrue(
            PaymentLog::query()->where('order_id', $order->id)->where('event', 'verify_ok')->exists(),
        );
    }

    /* ───────────── R3 — the gateway split shares match the wallet math ───────────── */

    public function test_split_plan_matches_wallet_math(): void
    {
        $a = $this->createShopFixture();                       // goods 50000, commission 10%
        $b = $this->createShopFixture(['price' => 40000]);     // goods 40000, commission 10%

        // both sellers completed the bank-cards section (the split gate)
        $shebaA = 'IR'.str_pad((string) ($a['seller']->id * 1000001), 24, '1', STR_PAD_LEFT);
        $shebaB = 'IR'.str_pad((string) ($b['seller']->id * 1000001), 24, '2', STR_PAD_LEFT);

        BankCard::create(['seller_id' => $a['seller']->id, 'full_name' => 'الف', 'card_number' => '6037990000000001', 'sheba' => $shebaA, 'is_default' => true]);
        BankCard::create(['seller_id' => $b['seller']->id, 'full_name' => 'ب', 'card_number' => '6037990000000002', 'sheba' => $shebaB, 'is_default' => true]);

        Setting::set('payment.asanpardakht.split_enabled', '1');

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);
        $this->fillCart($customer, $b['product'], 1);

        $discount = $this->createDiscountFixture($a['shop'], ['code' => 'SPLIT', 'price' => 10000]);

        $order = $this->makeOrder($customer, checkout: [
            'shipments' => $this->shipmentsFor([$a['shop']->id => 30000, $b['shop']->id => 20000]),
            'shipping_cost' => 50000,
            'discount' => $discount,
            'discount_amount' => 10000,
        ]);

        $this->assertNotNull($order);

        $plan = SplitPlan::forOrder($order, 'asanpardakht');

        $this->assertNotNull($plan, 'a two-shop order with bank cards must split');
        $this->assertSame('asanpardakht', $plan['gateway']);
        $this->assertCount(2, $plan['shares']);

        $shareA = collect($plan['shares'])->firstWhere('shop_id', $a['shop']->id);
        $shareB = collect($plan['shares'])->firstWhere('shop_id', $b['shop']->id);

        $this->assertNotNull($shareA);
        $this->assertNotNull($shareB);

        // identical math to WalletService::creditOrder:
        // A: (50000 − 10000) + 30000 − 10% × 40000 = 66000
        $this->assertSame(66000, (int) $shareA['amount']);
        $this->assertSame(10000, (int) $shareA['discount_amount']);
        $this->assertSame(30000, (int) $shareA['shipping_cost']);
        $this->assertSame($shebaA, (string) $shareA['destination']);

        // B: 40000 + 20000 − 10% × 40000 = 56000
        $this->assertSame(56000, (int) $shareB['amount']);
        $this->assertSame(0, (int) $shareB['discount_amount']);
        $this->assertSame(20000, (int) $shareB['shipping_cost']);
        $this->assertSame($shebaB, (string) $shareB['destination']);

        // the split shares sum to the sellers' slice totals (customer paid 130000,
        // platform keeps 8000 commission)
        $this->assertSame(122000, (int) $shareA['amount'] + (int) $shareB['amount']);
    }

    /* ───────────── R3 — cancelling a slice pays back EXACTLY the payout ───────────── */

    public function test_cancel_shop_slice_debits_original_payout(): void
    {
        $a = $this->createShopFixture();                       // goods 50000
        $b = $this->createShopFixture(['price' => 40000]);     // goods 40000

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);
        $this->fillCart($customer, $b['product'], 1);

        $order = $this->makeOrder($customer, checkout: [
            'shipments' => $this->shipmentsFor([$a['shop']->id => 30000, $b['shop']->id => 20000]),
            'shipping_cost' => 50000,
        ]);

        $this->assertNotNull($order);
        $this->assertTrue($order->finalizePaid('receipt-cancel-slice'));

        // credited payouts: A 50000 + 30000 − 5000 = 75000; B 40000 + 20000 − 4000 = 56000
        $walletA = Wallet::query()->where('seller_id', $a['seller']->id)->first();
        $walletB = Wallet::query()->where('seller_id', $b['seller']->id)->first();
        $this->assertSame(75000, (int) $walletA->refresh()->balance);
        $this->assertSame(56000, (int) $walletB->refresh()->balance);

        // cancel shop B's slice → its wallet is debited EXACTLY its payout
        $this->assertTrue($order->cancelShopSlice($b['shop']->id, 'کالا موجود نیست', 'seller'));

        $this->assertSame(0, (int) $walletB->refresh()->balance, 'the pay-back equals the credited payout (goods + shipping − commission)');
        $this->assertSame(75000, (int) $walletA->refresh()->balance, 'shop A is untouched');

        $payBack = WalletTransaction::query()
            ->where('order_id', $order->id)
            ->where('wallet_id', $walletB->id)
            ->where('type', WalletTransaction::TYPE_WITHDRAWAL)
            ->first();

        $this->assertNotNull($payBack);
        $this->assertSame(56000, (int) $payBack->amount);

        // the customer's refund snapshot = what they paid for the slice
        $this->assertSame(60000, (int) $this->slice($order, $b['shop']->id)->refund_amount);
    }

    /* ───────────── R1-b legacy — no discount_shop_id → proportional spread ───────────── */

    public function test_legacy_proportional_spread_fallback(): void
    {
        $a = $this->createShopFixture();                       // goods 50000
        $b = $this->createShopFixture(['price' => 40000]);     // goods 40000

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);
        $this->fillCart($customer, $b['product'], 1);

        $discount = $this->createDiscountFixture($a['shop'], ['code' => 'LEGACY', 'price' => 10000]);

        $order = $this->makeOrder($customer, checkout: [
            'discount' => $discount,
            'discount_amount' => 10000,
        ]);

        $this->assertNotNull($order);

        // fresh rows ARE targeted (100% on A's slice)
        $this->assertSame(10000, (int) $this->slice($order, $a['shop']->id)->discount_amount);
        $this->assertSame(0, (int) $this->slice($order, $b['shop']->id)->discount_amount);

        // legacy shape: the code rides the order but the owning shop is unknown
        $order->forceFill(['discount_shop_id' => null])->save();
        OrderShipment::query()->where('order_id', $order->id)->delete();

        $order->ensureShopShipments(); // re-backfill without the shop pointer

        $grand = 90000;
        $expectedA = (int) floor(10000 * 50000 / $grand); // 5555
        $expectedB = (int) floor(10000 * 40000 / $grand); // 4444

        $sliceA = $this->slice($order, $a['shop']->id);
        $sliceB = $this->slice($order, $b['shop']->id);

        $this->assertSame($expectedA, (int) $sliceA->discount_amount, 'legacy rows keep the proportional spread');
        $this->assertSame($expectedB, (int) $sliceB->discount_amount, 'legacy rows keep the proportional spread');
        $this->assertSame(50000 - $expectedA, (int) $sliceA->total);
        $this->assertSame(40000 - $expectedB, (int) $sliceB->total);
    }

    /* ───────────── R2 — POD shipping is collected on delivery, never credited ───────────── */

    public function test_pod_shipping_not_credited_online(): void
    {
        $a = $this->createShopFixture(); // goods 50000, commission 10%

        // پس‌کرایه carrier of shop A — online cost is 0 by construction
        $pod = Carrier::create([
            'shop_id' => $a['shop']->id,
            'title' => 'پس‌کرایه تستی',
            'is_active' => true,
            'carriage_forward' => true,
        ]);

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);

        // even a stale/tampered cost in the snapshot must NOT become online shipping
        $order = $this->makeOrder($customer, gateway: 'local', checkout: [
            'shipments' => [[
                'shop_id' => $a['shop']->id,
                'carrier_id' => $pod->id,
                'carrier_title' => $pod->title,
                'cost' => 30000,
            ]],
            'shipping_cost' => 0,
        ], idempotencyToken: 'tok-mv-pod');

        $this->assertNotNull($order);

        $this->assertSame(0, (int) $order->shipping_cost);
        $this->assertSame(50000, (int) $order->total_amount, 'the customer pays goods only online');

        $slice = $this->slice($order, $a['shop']->id);
        $this->assertSame(0, (int) $slice->shipping_cost, 'POD slices are 0 by construction — the seller collects cash on delivery');
        $this->assertSame(50000, (int) $slice->total);

        // settle: payout = goodsNet − commission (NO shipping component)
        $this->assertTrue($order->finalizePaid('receipt-pod'));
        $order->refresh();

        $wallet = Wallet::query()->where('seller_id', $a['seller']->id)->first();
        $this->assertNotNull($wallet);
        $this->assertSame(45000, (int) $wallet->balance, '50000 − 10% commission — shipping is never credited online');

        $row = $this->snapshotRow($order, $a['shop']->id);
        $this->assertSame(0, (int) $row['shipping_cost']);
        $this->assertSame(50000, (int) $row['commission_base']);
        $this->assertSame(45000, (int) $row['payout']);
    }

    /* ───────────── R1-c — the caller-passed amount is never trusted ───────────── */

    public function test_recomputed_discount_amount_inside_create_from_cart_is_authoritative(): void
    {
        $a = $this->createShopFixture(); // goods 50000

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);

        $discount = $this->createDiscountFixture($a['shop'], ['code' => 'AUTHOR', 'price' => 10000]);

        // a tampered/stale caller value: 999999 Toman claimed as the discount
        $order = $this->makeOrder($customer, checkout: [
            'discount' => $discount,
            'discount_amount' => 999999,
        ]);

        $this->assertNotNull($order);

        // the evaluator recomputed under the row lock: min(10000, 50000) = 10000
        $this->assertSame(10000, (int) $order->discount_amount, 'the inflated caller amount must never reach the order');
        $this->assertSame(40000, (int) $order->total_amount);
        $this->assertSame($a['shop']->id, (int) $order->discount_shop_id);
        $this->assertSame(1, (int) $discount->refresh()->used_count);

        $this->assertSame(10000, (int) $this->slice($order, $a['shop']->id)->discount_amount);
    }

    /* ───────────── R3 — BNPL settlements ride the same per-shop base ───────────── */

    public function test_bnpl_settlement_uses_the_same_per_shop_base(): void
    {
        $a = $this->createShopFixture();                       // goods 50000, commission 10%
        $b = $this->createShopFixture(['price' => 40000]);     // goods 40000, commission 10%

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);
        $this->fillCart($customer, $b['product'], 1);

        $discount = $this->createDiscountFixture($a['shop'], ['code' => 'BNPLMV', 'price' => 10000]);

        // a BNPL gateway order: the sellers' installment surcharge rides the goods
        $order = $this->makeOrder($customer, gateway: 'snapppay', checkout: [
            'shipments' => $this->shipmentsFor([$a['shop']->id => 30000, $b['shop']->id => 20000]),
            'shipping_cost' => 50000,
            'discount' => $discount,
            'discount_amount' => 10000,
            'bnpl_gateway' => 'snapppay',
            'bnpl_fees' => [$a['shop']->id => 2000, $b['shop']->id => 3000],
            'bnpl_fee' => 5000,
        ]);

        $this->assertNotNull($order);
        $this->assertSame(135000, (int) $order->total_amount); // 130000 + 5000 fees

        $this->assertTrue($order->finalizePaid('receipt-bnpl-mv'));
        $order->refresh();

        // BNPL: no instant wallet credit — one pending settlement per shop
        $this->assertSame(0, WalletTransaction::query()->where('order_id', $order->id)->count());

        $settlementA = BnplSettlement::query()->where('order_id', $order->id)
            ->where('seller_id', $a['seller']->id)->first();
        $settlementB = BnplSettlement::query()->where('order_id', $order->id)
            ->where('seller_id', $b['seller']->id)->first();

        $this->assertNotNull($settlementA);
        $this->assertNotNull($settlementB);

        // A: goodsNet 40000 + shipping 30000 + fee 2000 − 10% × 40000 = 68000
        $this->assertSame(68000, (int) $settlementA->amount);
        $this->assertSame(4000, (int) $settlementA->commission);
        $this->assertSame(2000, (int) $settlementA->fee);

        // B: goodsNet 40000 + shipping 20000 + fee 3000 − 10% × 40000 = 59000
        $this->assertSame(59000, (int) $settlementB->amount);
        $this->assertSame(4000, (int) $settlementB->commission);
        $this->assertSame(3000, (int) $settlementB->fee);

        // the snapshot carries the same component keys as the direct gateways
        $rowA = $this->snapshotRow($order, $a['shop']->id);
        $this->assertSame(10000, (int) $rowA['discount_amount']);
        $this->assertSame(30000, (int) $rowA['shipping_cost']);
        $this->assertSame(40000, (int) $rowA['commission_base']);
        $this->assertSame('bnpl', (string) $rowA['settlement']);
    }

    /* ───────────── R3-b — the BNPL GATEWAY payload mirrors the slice math ───────────── */

    /**
     * bnplCartLines (what snapppay/digipay/torobpay charge the customer per
     * shop) must attribute the discount the SAME way order_shipments does:
     * 100% on the discount_shop_id's line, 0 elsewhere. Invariant: Σ cart
     * totals == orders.total_amount (the gateway collects exactly the order
     * total — books stay balanced).
     */
    public function test_bnpl_gateway_payload_attributes_discount_to_discount_shop(): void
    {
        $a = $this->createShopFixture();                       // goods 50000
        $b = $this->createShopFixture(['price' => 40000]);     // goods 40000

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);
        $this->fillCart($customer, $b['product'], 1);

        $discount = $this->createDiscountFixture($a['shop'], ['code' => 'BNPLGW', 'price' => 10000]);

        $order = $this->makeOrder($customer, gateway: 'snapppay', checkout: [
            'shipments' => $this->shipmentsFor([$a['shop']->id => 30000, $b['shop']->id => 20000]),
            'shipping_cost' => 50000,
            'discount' => $discount,
            'discount_amount' => 10000,
            'bnpl_gateway' => 'snapppay',
            'bnpl_fees' => [$a['shop']->id => 2000, $b['shop']->id => 3000],
            'bnpl_fee' => 5000,
        ]);

        $this->assertNotNull($order);
        $this->assertSame(135000, (int) $order->total_amount); // 90000 goods + 50000 ship + 5000 fees − 10000

        $lines = collect($this->bnplCartLines($order))->keyBy('shop_id');

        // A carries 100% of the code: 50000 + 2000 + 30000 − 10000 = 72000
        $this->assertSame(50000, (int) $lines[$a['shop']->id]['items_total']);
        $this->assertSame(10000, (int) $lines[$a['shop']->id]['discount']);
        $this->assertSame(72000, (int) $lines[$a['shop']->id]['total']);

        // B pays full price on the gateway: 40000 + 3000 + 20000 − 0 = 63000
        $this->assertSame(40000, (int) $lines[$b['shop']->id]['items_total']);
        $this->assertSame(0, (int) $lines[$b['shop']->id]['discount']);
        $this->assertSame(63000, (int) $lines[$b['shop']->id]['total']);

        // the invariant — Σ payload totals == orders.total_amount exactly
        $this->assertSame(
            (int) $order->total_amount,
            (int) $lines->sum(fn (array $line): int => (int) $line['total']),
            'the BNPL gateway payload must collect exactly the order total',
        );

        // the snapppay cartList detail rides the same numbers
        $invoice = new Invoice;
        $invoice->amount((int) $order->total_amount);

        $method = new ReflectionMethod(PaymentService::class, 'attachBnplDetails');
        $method->invoke(null, $invoice, 'snapppay', $order);

        $cartList = collect($invoice->getDetail('cartList') ?? [])->keyBy('cartId');
        $this->assertSame(72000, (int) $cartList[$a['shop']->id]['totalAmount']);
        $this->assertSame(63000, (int) $cartList[$b['shop']->id]['totalAmount']);
        $this->assertSame(135000, (int) collect($cartList)->sum('totalAmount'));
    }

    /** Legacy rows (NULL discount_shop_id) keep the proportional spread. */
    public function test_bnpl_gateway_payload_legacy_proportional_fallback(): void
    {
        $a = $this->createShopFixture();                       // goods 50000
        $b = $this->createShopFixture(['price' => 40000]);     // goods 40000

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);
        $this->fillCart($customer, $b['product'], 1);

        $order = $this->makeOrder($customer, gateway: 'snapppay', checkout: [
            'shipments' => $this->shipmentsFor([$a['shop']->id => 30000, $b['shop']->id => 20000]),
            'shipping_cost' => 50000,
            'bnpl_gateway' => 'snapppay',
            'bnpl_fees' => [$a['shop']->id => 2000, $b['shop']->id => 3000],
            'bnpl_fee' => 5000,
        ]);

        $this->assertNotNull($order);

        // simulate a legacy row: a discount that predates discount_shop_id
        // (total_amount was stored WITH the discount already subtracted)
        $order->forceFill(['discount_amount' => 10000, 'discount_shop_id' => null, 'total_amount' => 135000])->save();
        $order->refresh();

        $lines = collect($this->bnplCartLines($order))->keyBy('shop_id');

        // floor(10000 × 50000 / 90000) = 5555 on A, floor(10000 × 40000 / 90000) = 4444 on B
        $this->assertSame(5555, (int) $lines[$a['shop']->id]['discount']);
        $this->assertSame(4444, (int) $lines[$b['shop']->id]['discount']);
        $this->assertSame(76445, (int) $lines[$a['shop']->id]['total']); // 50000 + 2000 + 30000 − 5555
        $this->assertSame(58556, (int) $lines[$b['shop']->id]['total']); // 40000 + 3000 + 20000 − 4444

        // the floor remainder (≤ lineCount−1 toman) is the ONLY allowed drift:
        // Σ totals ∈ [total, total + 1] — the legacy spread may charge the
        // customer up to n−1 toman MORE (the slice math keeps the same drift)
        $sum = (int) collect($this->bnplCartLines($order))->sum(fn (array $line): int => (int) $line['total']);
        $this->assertGreaterThanOrEqual((int) $order->total_amount, $sum);
        $this->assertLessThanOrEqual((int) $order->total_amount + 1, $sum);
    }

    /* ───────────── R3 fallback — slice cancel without a snapshot row ───────────── */

    public function test_cancel_shop_slice_recomputes_when_snapshot_is_missing(): void
    {
        $a = $this->createShopFixture();                       // goods 50000
        $b = $this->createShopFixture(['price' => 40000]);     // goods 40000

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);
        $this->fillCart($customer, $b['product'], 1);

        $order = $this->makeOrder($customer, checkout: [
            'shipments' => $this->shipmentsFor([$a['shop']->id => 30000, $b['shop']->id => 20000]),
            'shipping_cost' => 50000,
        ]);

        $this->assertNotNull($order);
        $this->assertTrue($order->finalizePaid('receipt-cancel-fallback'));

        $walletB = Wallet::query()->where('seller_id', $b['seller']->id)->first();
        $this->assertSame(56000, (int) $walletB->refresh()->balance);

        // a legacy order settled before the snapshot era → no snapshot row:
        // the pay-back falls back to the recomputed payout formula
        $order->forceFill(['commissions' => null])->save();

        $this->assertTrue($order->cancelShopSlice($b['shop']->id, 'انصراف مشتری', 'admin'));

        $this->assertSame(0, (int) $walletB->refresh()->balance, 'the fallback recompute (goods + shipping − commission) equals the credited payout');
        $this->assertSame(60000, (int) $this->slice($order, $b['shop']->id)->refund_amount);
    }
}
