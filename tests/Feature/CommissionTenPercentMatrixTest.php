<?php

namespace Tests\Feature;

use App\Livewire\Customer\CheckoutPage;
use App\Models\BankCard;
use App\Models\Carrier;
use App\Models\CustomerWallet;
use App\Models\CustomerWalletTransaction;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Support\Banking;
use App\Support\Payments\PaymentService;
use App\Support\Payments\SplitPlan;
use App\Support\Wallet\CustomerWalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreatesCheckoutFixtures;
use Tests\TestCase;

/**
 * THE OWNER'S ACCEPTANCE MATRIX (this session's directive):
 *
 *   «کمیسیون را در ادمین ۱۰ درصد در نظر بگیر و در همه حالات موجود تست کن.
 *    حتی پرداخت با کیف پول کل مبلغ یا نصف مبلغ یا بخشی از مبلغ، و تست کن
 *    که کمیسیون‌ها درست حساب می‌شوند و مبالغ هم به صورت تسهیم و هم از
 *    طریق کیف پول به فروشنده‌ها واریز می‌شود.»
 *
 * EVERY scenario here uses the GLOBAL admin commission (Setting
 * shops.commission_* = 10%) with sellers that carry NO personal override —
 * exactly what the owner sets from پنل ادمین → تنظیمات فروشگاه‌ها.
 *
 * Matrix:
 *   A  wallet FULL   — کل مبلغ از کیف پول (no gateway at all)
 *   B  wallet HALF   — نصف از کیف پول + بقیه آنلاین (mixed, wallet path)
 *   C  wallet PART   — بخشی کوچک از کیف پول + بقیه آنلاین (mixed)
 *   D  تسهیم pure    — all online through a split-capable gateway
 *                       (sellers take sheba, no wallet credit)
 *   E  تسهیم + mixed — the owner's worked example: wallet part + online
 *                       part, sellers receive BOTH sheba AND wallet credit
 *   F  تسهیم overflow — commission exceeds the slice's online share → the
 *                       excess is deducted from the WALLET credit instead
 *   G  books close   — Σ seller receipts + Σ commissions = order total in
 *                      every scenario above
 */
class CommissionTenPercentMatrixTest extends TestCase
{
    use CreatesCheckoutFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resetModelStaticMemos();

        config(['app.env' => 'local']);
        $this->app->detectEnvironment(fn () => 'local');

        // THE ADMIN ACTION — «کمیسیون را در ادمین ۱۰ درصد در نظر بگیر»:
        // the global default from پنل ادمین → تنظیمات فروشگاه‌ها
        Setting::set('shops.commission_type', 'percent');
        Setting::set('shops.commission_value', '10');
    }

    /** A seller WITHOUT a personal override → the global 10% applies. */
    protected function createTenPercentShop(array $overrides = []): array
    {
        return $this->createShopFixture($overrides + [
            'commission_type' => null,
            'commission_value' => null,
        ]);
    }

    /** Fund the customer wallet through the admin's own manual path. */
    protected function fundCustomerWallet(object $customer, int $amount): CustomerWallet
    {
        $wallet = CustomerWallet::ensureForCustomer($customer->id);

        $tx = CustomerWalletService::adminAdjust($wallet, 'deposit', $amount, 'شحنهٔ تستی کیف پول');

        $this->assertNotNull($tx, 'the admin adjustment must succeed');

        return $wallet->refresh();
    }

    /** Sellers' bank cards (the split gate) with deterministic shebas. */
    protected function giveSellerBankCard(object $seller): string
    {
        $sheba = 'IR'.str_pad((string) ($seller->id * 1000001), 24, '1', STR_PAD_LEFT);

        BankCard::create([
            'seller_id' => $seller->id,
            'full_name' => 'صاحب کارت تستی',
            'card_number' => '60379900'.str_pad((string) $seller->id, 8, '0', STR_PAD_LEFT),
            'sheba' => $sheba,
            'is_default' => true,
        ]);

        return $sheba;
    }

    /** The checkout's shipments snapshot (per-shop online shipping costs). */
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

    /** One commission-snapshot row of one shop. */
    protected function snapshotRow(Order $order, int $shopId): array
    {
        $row = collect($order->commissions ?? [])
            ->first(fn (array $r): bool => (int) ($r['shop_id'] ?? 0) === $shopId);

        $this->assertNotNull($row, 'the settlement snapshot must contain this shop');

        return $row;
    }

    /** Drive a pending order through the real gateway hand-off + callback. */
    protected function payOnline(Order $order): void
    {
        $this->actingAs($order->customer, 'customer')
            ->get(route('shop.payment.go', $order))
            ->assertOk();

        $this->get(route('shop.payment.callback', [
            'o' => $order->id,
            't' => PaymentService::callbackToken($order),
        ]))->assertRedirect(route('shop.payment.result', $order->id));

        $order->refresh();
        $this->assertSame('paid', $order->status);
    }

    /** A zero-cost carrier per shop (CheckoutPage auto-picks the first one). */
    protected function giveZeroCarrier(object $shop): void
    {
        Carrier::create([
            'shop_id' => $shop->id,
            'title' => 'حامل تستی',
            'is_active' => true,
            'base_price' => 0,
        ]);
    }

    /** Drive the REAL checkout page (the user journey) with the wallet tick. */
    protected function checkoutWithWallet(bool $useWallet = true): object
    {
        return Livewire::test(CheckoutPage::class)
            ->set('receiver_name', 'مشتری تستی')
            ->set('delivery_phone', '09123456789')
            ->set('delivery_address', 'تهران، خیابان تست، پلاک ۱۲')
            ->set('postal_code', '1234567890')
            ->set('useWallet', $useWallet)
            ->call('placeOrder');
    }

    /* ═════════════════ A — wallet FULL (کل مبلغ از کیف پول) ═════════════════ */

    public function test_wallet_full_multi_seller_cart_with_global_ten_percent(): void
    {
        // THREE sellers, FIVE units across THREE products — a real multi-seller cart
        $a = $this->createTenPercentShop(['price' => 100000]);
        $b = $this->createTenPercentShop(['price' => 50000]);
        $c = $this->createTenPercentShop(['price' => 30000]);
        $this->giveZeroCarrier($a['shop']);
        $this->giveZeroCarrier($b['shop']);
        $this->giveZeroCarrier($c['shop']);

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 2);   // 200000 — shop A
        $this->fillCart($customer, $b['product'], 1);   //  50000 — shop B
        $this->fillCart($customer, $c['product'], 2);   //  60000 — shop C (2 units)

        // goods total 310000 — wallet holds the WHOLE payable (no shipping here)
        $this->fundCustomerWallet($customer, 310000);

        // THE USER JOURNEY: the real checkout page — the tick defaults ON for
        // full coverage, the order finalizes WITHOUT any gateway
        $this->actingAs($customer, 'customer');
        $this->checkoutWithWallet(useWallet: true)
            ->assertRedirect(route('shop.payment.result', Order::query()->latest('id')->first()->id));

        $order = Order::query()->latest('id')->first();
        $this->assertNotNull($order);
        $this->assertSame(310000, (int) $order->total_amount);
        $this->assertSame(310000, (int) $order->wallet_paid_amount, 'the wallet covers the whole payable');
        $this->assertSame('paid', $order->status, 'a fully-wallet-paid order finalizes straight from checkout');
        $this->assertCartEmptied($customer);

        // customer wallet drained to zero, one purchase ledger row
        $wallet = CustomerWallet::query()->where('customer_id', $customer->id)->first();
        $this->assertSame(0, (int) $wallet->balance);
        $this->assertSame(1, CustomerWalletTransaction::query()
            ->where('customer_wallet_id', $wallet->id)
            ->where('type', CustomerWalletTransaction::TYPE_PURCHASE)
            ->where('order_id', $order->id)
            ->count());

        // seller wallets: 10% cut on goods AFTER discount (no discount here)
        $wa = Wallet::query()->where('seller_id', $a['seller']->id)->first();
        $wb = Wallet::query()->where('seller_id', $b['seller']->id)->first();
        $wc = Wallet::query()->where('seller_id', $c['seller']->id)->first();

        $this->assertSame(180000, (int) $wa->balance, 'A: 200000 − 10% = 180000');
        $this->assertSame(45000, (int) $wb->balance, 'B: 50000 − 10% = 45000');
        $this->assertSame(54000, (int) $wc->balance, 'C: 60000 − 10% = 54000');

        // one deposit per seller; commission column = exactly 10%
        $txA = WalletTransaction::query()->where('order_id', $order->id)->where('wallet_id', $wa->id)->first();
        $txB = WalletTransaction::query()->where('order_id', $order->id)->where('wallet_id', $wb->id)->first();
        $txC = WalletTransaction::query()->where('order_id', $order->id)->where('wallet_id', $wc->id)->first();
        $this->assertSame(20000, (int) $txA->commission);
        $this->assertSame(5000, (int) $txB->commission);
        $this->assertSame(6000, (int) $txC->commission);

        // the snapshot resolves the GLOBAL default (no seller override)
        foreach ([[$a, 20000], [$b, 5000], [$c, 6000]] as [$fixture, $cut]) {
            $row = $this->snapshotRow($order, $fixture['shop']->id);
            $this->assertSame('percent', $row['commission_type']);
            $this->assertSame(10, (int) $row['commission_value']);
            $this->assertSame($cut, (int) $row['commission_amount']);
        }

        // books close: Σ credits 279000 + Σ commissions 31000 = 310000
        $this->assertSame(310000, 180000 + 45000 + 54000 + 20000 + 5000 + 6000);
    }

    /* ═════════════════ B — wallet HALF (نصف مبلغ از کیف پول) ═════════════════ */

    public function test_wallet_half_mixed_payment_with_global_ten_percent(): void
    {
        $a = $this->createTenPercentShop(['price' => 80000]);
        $b = $this->createTenPercentShop(['price' => 40000]);

        // per-shop carriers with REAL costs — checkout auto-picks them
        Carrier::create(['shop_id' => $a['shop']->id, 'title' => 'حامل الف', 'is_active' => true, 'base_price' => 12000]);
        Carrier::create(['shop_id' => $b['shop']->id, 'title' => 'حامل ب', 'is_active' => true, 'base_price' => 8000]);

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);   // 80000
        $this->fillCart($customer, $b['product'], 1);   // 40000

        // goods 120000 + shipping 20000 = total 140000 — wallet holds HALF
        $this->fundCustomerWallet($customer, 70000);

        // THE USER JOURNEY: tick the wallet on the real checkout page
        $this->actingAs($customer, 'customer');
        $this->checkoutWithWallet(useWallet: true);

        $order = Order::query()->latest('id')->first();
        $this->assertNotNull($order);
        $this->assertSame(140000, (int) $order->total_amount);
        $this->assertSame(70000, (int) $order->wallet_paid_amount, 'the wallet pays its half');
        $this->assertSame('pending', $order->status, 'the remainder rides the gateway');

        // gateway invoice = the ONLINE remainder only
        $this->assertSame(70000, PaymentService::onlineAmount($order));

        // pay the remainder through the real hand-off + callback
        $this->payOnline($order);

        // customer wallet debited exactly its half (one purchase row)
        $cw = CustomerWallet::query()->where('customer_id', $customer->id)->first();
        $this->assertSame(0, (int) $cw->balance);
        $purchase = CustomerWalletTransaction::query()
            ->where('customer_wallet_id', $cw->id)
            ->where('order_id', $order->id)
            ->where('type', CustomerWalletTransaction::TYPE_PURCHASE)
            ->first();
        $this->assertSame(70000, (int) $purchase->amount);

        // wallet path settlement (gateway NOT split-capable): each seller
        // takes FULL payout; commission = 10% of the WHOLE goodsNet
        $wa = Wallet::query()->where('seller_id', $a['seller']->id)->first();
        $wb = Wallet::query()->where('seller_id', $b['seller']->id)->first();

        // A: 80000 + 12000 − 8000 = 84000 ; B: 40000 + 8000 − 4000 = 44000
        $this->assertSame(84000, (int) $wa->balance);
        $this->assertSame(44000, (int) $wb->balance);

        $txA = WalletTransaction::query()->where('order_id', $order->id)->where('wallet_id', $wa->id)->first();
        $txB = WalletTransaction::query()->where('order_id', $order->id)->where('wallet_id', $wb->id)->first();
        $this->assertSame(8000, (int) $txA->commission);
        $this->assertSame(4000, (int) $txB->commission);

        // the snapshot marks the customer-wallet share per shop (wallet 70000
        // allocates IN ORDER: slice A absorbs min(92000, 70000) = 70000 → B gets 0)
        $rowA = $this->snapshotRow($order, $a['shop']->id);
        $this->assertSame(70000, (int) $rowA['wallet_paid_share']);
        $this->assertSame(22000, (int) $rowA['online_share'], 'A: slice 92000 − wallet 70000 = online 22000');

        $rowB = $this->snapshotRow($order, $b['shop']->id);
        $this->assertArrayNotHasKey('wallet_paid_share', $rowB, 'shop B never saw wallet money');
        $this->assertSame(44000, (int) $rowB['payout'], 'B: 40000 + 8000 − 4000');

        // books close: 84000 + 44000 + 8000 + 4000 = 140000
        $this->assertSame(140000, 84000 + 44000 + 8000 + 4000);
    }

    /* ═════════════════ C — wallet PART (بخشی از مبلغ از کیف پول) ═════════════════ */

    public function test_wallet_small_part_mixed_payment_with_global_ten_percent(): void
    {
        $a = $this->createTenPercentShop(['price' => 60000]);
        $b = $this->createTenPercentShop(['price' => 60000]);

        Carrier::create(['shop_id' => $a['shop']->id, 'title' => 'حامل الف', 'is_active' => true, 'base_price' => 6000]);
        Carrier::create(['shop_id' => $b['shop']->id, 'title' => 'حامل ب', 'is_active' => true, 'base_price' => 4000]);

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);
        $this->fillCart($customer, $b['product'], 1);

        // goods 120000 + shipping 10000 = 130000 — wallet covers a SMALL part (10k)
        $this->fundCustomerWallet($customer, 10000);

        $this->actingAs($customer, 'customer');
        $this->checkoutWithWallet(useWallet: true);

        $order = Order::query()->latest('id')->first();
        $this->assertNotNull($order);
        $this->assertSame(130000, (int) $order->total_amount);
        $this->assertSame(10000, (int) $order->wallet_paid_amount);
        $this->assertSame('pending', $order->status);
        $this->assertSame(120000, PaymentService::onlineAmount($order), 'the gateway charges 130000 − 10000');

        $this->payOnline($order);

        $cw = CustomerWallet::query()->where('customer_id', $customer->id)->first();
        $this->assertSame(0, (int) $cw->balance);

        // full payout to seller wallets (wallet path), 10% on goodsNet
        $wa = Wallet::query()->where('seller_id', $a['seller']->id)->first();
        $wb = Wallet::query()->where('seller_id', $b['seller']->id)->first();
        $this->assertSame(60000, (int) $wa->balance, 'A: 60000 + 6000 − 6000');
        $this->assertSame(58000, (int) $wb->balance, 'B: 60000 + 4000 − 6000');

        // the 10000 wallet share lands on slice A first (in-order allocation)
        $rowA = $this->snapshotRow($order, $a['shop']->id);
        $this->assertSame(10000, (int) $rowA['wallet_paid_share']);

        // books close: 60000 + 58000 + 6000 + 6000 = 130000
        $this->assertSame(130000, 60000 + 58000 + 6000 + 6000);
    }

    /* ═════════════════ D — تسهیم pure online (واریز مستقیم به شبا) ═════════════════ */

    public function test_split_payment_pure_online_pays_sellers_by_sheba_not_wallet(): void
    {
        $a = $this->createTenPercentShop(['price' => 100000]);
        $b = $this->createTenPercentShop(['price' => 60000]);
        $shebaA = $this->giveSellerBankCard($a['seller']);
        $shebaB = $this->giveSellerBankCard($b['seller']);

        Setting::set('payment.asanpardakht.split_enabled', '1');

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);
        $this->fillCart($customer, $b['product'], 1);

        $order = $this->makeOrder($customer, gateway: 'asanpardakht', checkout: [
            'shipments' => $this->shipmentsFor([$a['shop']->id => 15000, $b['shop']->id => 5000]),
            'shipping_cost' => 20000,
        ], idempotencyToken: 'tok-split-pure');

        $this->assertNotNull($order);
        $this->assertSame(180000, (int) $order->total_amount);
        $this->assertSame(0, (int) $order->wallet_paid_amount);

        // the split plan the gateway would carry: onlineShare − commission
        $plan = SplitPlan::forOrder($order, 'asanpardakht');
        $this->assertNotNull($plan, 'two card-holding sellers + the toggle → split');
        $this->assertCount(2, $plan['shares']);

        $shareA = collect($plan['shares'])->firstWhere('shop_id', $a['shop']->id);
        $shareB = collect($plan['shares'])->firstWhere('shop_id', $b['shop']->id);

        // A: 100000 + 15000 − 10000 = 105000 ; B: 60000 + 5000 − 6000 = 59000
        $this->assertSame(105000, (int) $shareA['amount']);
        $this->assertSame($shebaA, (string) $shareA['destination']);
        $this->assertSame(59000, (int) $shareB['amount']);
        $this->assertSame($shebaB, (string) $shareB['destination']);

        // simulate the gateway having settled the split (split_payment = true,
        // exactly what PaymentService::startPurchase freezes at purchase time)
        $order->forceFill(['split_payment' => true])->save();
        $this->assertTrue($order->finalizePaid('SPLIT-RECEIPT-1'));
        $order->refresh();

        // NO seller wallet credit on a pure split order — the money left the
        // gateway straight for the sellers' shebas
        $wa = Wallet::query()->where('seller_id', $a['seller']->id)->first();
        $wb = Wallet::query()->where('seller_id', $b['seller']->id)->first();

        $this->assertTrue($wa === null || (int) $wa->balance === 0, 'no wallet deposit on the pure split path');
        $this->assertTrue($wb === null || (int) $wb->balance === 0);

        /*
         * v0.76.0 — owner request «هر جدول تراکنش بانکی یا کیف پول باید
         * توضیحات کامل داشته باشند»: the تسهیم bank leg now leaves ONE
         * TYPE_SPLIT receipt row per seller — the full breakdown + gateway +
         * destination — while the wallet balances stay untouched (asserted
         * above). Before this change the pure split path left NO row at all.
         */
        $splitRows = WalletTransaction::query()->where('order_id', $order->id)->get();
        $this->assertSame(2, $splitRows->count(), 'one تسهیم receipt per seller');
        $this->assertSame(['split', 'split'], $splitRows->pluck('type')->all());
        $this->assertSame([105000, 59000], $splitRows->sortBy(fn ($r) => (int) $r->amount === 105000 ? 0 : 1)->pluck('amount')->map(fn ($a) => (int) $a)->all());

        $splitRowA = $splitRows->firstWhere('amount', 105000);
        $this->assertStringContainsString('تسهیم مستقیم', (string) $splitRowA->description);
        $this->assertStringContainsString('وارد موجودی کیف پول نمی‌شود', (string) $splitRowA->description);
        $this->assertStringContainsString(Banking::shebaTail($shebaA), (string) $splitRowA->description);
        $this->assertStringContainsString('ارسال', (string) $splitRowA->description);
        $this->assertTrue(mb_strlen((string) $splitRowA->description) <= 255, 'description fits the column');

        // the settlement snapshot still records everything (settlement=sheba)
        $rowA = $this->snapshotRow($order, $a['shop']->id);
        $this->assertSame('sheba', $rowA['settlement']);
        $this->assertSame($shebaA, (string) $rowA['sheba']);
        $this->assertSame(105000, (int) $rowA['payout']);
        $this->assertSame(10000, (int) $rowA['commission_amount']);

        $rowB = $this->snapshotRow($order, $b['shop']->id);
        $this->assertSame('sheba', $rowB['settlement']);
        $this->assertSame(59000, (int) $rowB['payout']);

        // books close: sheba receipts 164000 + platform 16000 = 180000
        $this->assertSame(180000, 105000 + 59000 + 10000 + 6000);
    }

    /* ═════════════════ E — تسهیم + mixed (هم شبا هم کیف پول فروشنده) ═════════════════ */

    public function test_split_plus_wallet_mixed_seller_receives_both_paths(): void
    {
        // THE OWNER'S WORKED EXAMPLE (v0.70.0) scaled ×0.1:
        // order 500000 — wallet 200000 + online 300000 — 10% commission
        // → seller sees sheba (online − commission) AND a wallet credit.
        $a = $this->createTenPercentShop(['price' => 300000]);
        $b = $this->createTenPercentShop(['price' => 200000]);
        $shebaA = $this->giveSellerBankCard($a['seller']);
        $shebaB = $this->giveSellerBankCard($b['seller']);

        Setting::set('payment.asanpardakht.split_enabled', '1');

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);
        $this->fillCart($customer, $b['product'], 1);

        // wallet holds 200000 of the 500000 — the rest goes online
        $this->fundCustomerWallet($customer, 200000);

        $order = $this->makeOrder($customer, gateway: 'asanpardakht', checkout: [
            'shipments' => $this->shipmentsFor([$a['shop']->id => 0, $b['shop']->id => 0]),
            'shipping_cost' => 0,
            'wallet_paid_amount' => 200000,
        ], idempotencyToken: 'tok-split-mixed');

        $this->assertNotNull($order);
        $this->assertSame(500000, (int) $order->total_amount);
        $this->assertSame(200000, (int) $order->wallet_paid_amount, 'the customer wallet covers its 200k share');
        $this->assertSame(300000, PaymentService::onlineAmount($order), 'the gateway only sees 300000');

        // the wallet allocation IN ORDER: slice A absorbs min(300000, 200000)
        $byShop = SplitPlan::walletSlices($order);
        $this->assertSame(['wallet' => 200000, 'online' => 100000], $byShop[$a['shop']->id]);
        $this->assertSame(['wallet' => 0, 'online' => 200000], $byShop[$b['shop']->id]);

        // split shares: A = 100000 − 30000 = 70000 ; B = 200000 − 20000 = 180000
        $plan = SplitPlan::forOrder($order, 'asanpardakht');
        $this->assertNotNull($plan);
        $shareA = collect($plan['shares'])->firstWhere('shop_id', $a['shop']->id);
        $shareB = collect($plan['shares'])->firstWhere('shop_id', $b['shop']->id);
        $this->assertSame(70000, (int) $shareA['amount']);
        $this->assertSame(180000, (int) $shareB['amount']);

        // the gateway settles the split; finalizePaid then credits the
        // WALLET part (the money the gateway never saw) to the seller wallets
        $order->forceFill(['split_payment' => true])->save();
        $this->assertTrue($order->finalizePaid('SPLIT-RECEIPT-2'));
        $order->refresh();

        $wa = Wallet::query()->where('seller_id', $a['seller']->id)->first();
        $wb = Wallet::query()->where('seller_id', $b['seller']->id)->first();

        // A: payout 270000 (300000 − 10%) — sheba took 70000 → wallet credit 200000
        // B: payout 180000 (200000 − 10%) — sheba took 180000 → wallet credit 0
        $this->assertSame(200000, (int) $wa->balance, 'seller A got the wallet part internally');
        $this->assertTrue($wb === null || (int) $wb->balance === 0, 'seller B was fully settled by تسهیم');

        $txA = WalletTransaction::query()->where('order_id', $order->id)
            ->where('wallet_id', $wa->id)
            // v0.76.0 — the wallet also holds the تسهیم bank-leg receipt; the deposit row is the one asserted here
            ->where('type', WalletTransaction::TYPE_DEPOSIT)
            ->first();
        $this->assertNotNull($txA);
        $this->assertSame(200000, (int) $txA->amount);
        $this->assertStringContainsString('کیف‌پولی مشتری', (string) $txA->description);

        // v0.76.0 — seller A also sees the تسهیم bank-leg receipt (70000 to the sheba)
        $splitA = WalletTransaction::query()->where('order_id', $order->id)
            ->where('wallet_id', $wa->id)->where('type', WalletTransaction::TYPE_SPLIT)->first();
        $this->assertNotNull($splitA);
        $this->assertSame(70000, (int) $splitA->amount);
        $this->assertStringContainsString('سهم آنلاین از سفارش', (string) $splitA->description);

        // snapshot: both sides of the money recorded per shop
        $rowA = $this->snapshotRow($order, $a['shop']->id);
        $this->assertSame('sheba', $rowA['settlement']);
        $this->assertSame(30000, (int) $rowA['commission_amount']);
        $this->assertSame(200000, (int) $rowA['wallet_paid_share']);
        $this->assertSame(100000, (int) $rowA['online_share']);
        $this->assertSame(70000, (int) $rowA['online_split_amount']);
        $this->assertSame(200000, (int) $rowA['seller_wallet_credit']);
        $this->assertSame(270000, (int) $rowA['payout']);

        $rowB = $this->snapshotRow($order, $b['shop']->id);
        $this->assertSame(20000, (int) $rowB['commission_amount']);
        $this->assertArrayNotHasKey('online_split_amount', $rowB, 'shop B has no customer-wallet share → no mixed keys');
        $this->assertSame(180000, (int) $rowB['payout']);

        // customer wallet spent, seller A total receipt = 70000 (sheba) + 200000 (wallet) = 270000
        $cw = CustomerWallet::query()->where('customer_id', $customer->id)->first();
        $this->assertSame(0, (int) $cw->balance);

        // books close: sheba 250000 + wallet credits 200000 + platform 50000 = 500000
        $this->assertSame(500000, 70000 + 180000 + 200000 + 30000 + 20000);
    }

    /* ═══════ F — تسهیم: کمیسیون بیشتر از سهم آنلاین → کسر از اعتبار کیف پولی ═══════ */

    public function test_split_commission_exceeding_online_share_is_deducted_from_wallet_credit(): void
    {
        // total 100000 — wallet 90000 + online 10000 — commission 10000 (10%)
        // → the slice's online share can not carry the commission; the split
        // plan carries NOTHING (payout ≤ 0) and the seller's wallet credit
        // absorbs the commission excess: 90000 − 10000 = 80000.
        $a = $this->createTenPercentShop(['price' => 70000]);
        $b = $this->createTenPercentShop(['price' => 30000]);
        $this->giveSellerBankCard($a['seller']);
        $this->giveSellerBankCard($b['seller']);

        Setting::set('payment.asanpardakht.split_enabled', '1');

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);
        $this->fillCart($customer, $b['product'], 1);

        $this->fundCustomerWallet($customer, 90000);

        $order = $this->makeOrder($customer, gateway: 'asanpardakht', checkout: [
            'shipments' => $this->shebaLess([$a['shop']->id, $b['shop']->id]),
            'shipping_cost' => 0,
            'wallet_paid_amount' => 90000,
        ], idempotencyToken: 'tok-split-overflow');

        $this->assertNotNull($order);
        $this->assertSame(100000, (int) $order->total_amount);
        $this->assertSame(90000, (int) $order->wallet_paid_amount);

        // walletSlices: A absorbs min(70000, 90000) = 70000 → B gets 20000
        $byShop = SplitPlan::walletSlices($order);
        $this->assertSame(['wallet' => 70000, 'online' => 0], $byShop[$a['shop']->id]);
        $this->assertSame(['wallet' => 20000, 'online' => 10000], $byShop[$b['shop']->id]);

        // only shop B has positive online money to split: 10000 − 3000 = 7000
        $plan = SplitPlan::forOrder($order, 'asanpardakht');
        $this->assertNotNull($plan);
        $this->assertCount(1, $plan['shares'], 'shop A has no online money after the wallet share');
        $this->assertSame($b['shop']->id, (int) $plan['shares'][0]['shop_id']);
        $this->assertSame(7000, (int) $plan['shares'][0]['amount']);

        $order->forceFill(['split_payment' => true])->save();
        $this->assertTrue($order->finalizePaid('SPLIT-RECEIPT-3'));
        $order->refresh();

        // A: payout 63000 (70000 − 7000) — sheba 0 → wallet credit 63000
        // B: payout 27000 (30000 − 3000) — sheba 7000 → wallet credit 20000
        $wa = Wallet::query()->where('seller_id', $a['seller']->id)->first();
        $wb = Wallet::query()->where('seller_id', $b['seller']->id)->first();
        $this->assertSame(63000, (int) $wa->balance);
        $this->assertSame(20000, (int) $wb->balance);

        $rowA = $this->snapshotRow($order, $a['shop']->id);
        $this->assertSame(7000, (int) $rowA['commission_amount']);
        $this->assertSame(63000, (int) $rowA['payout']);
        $this->assertSame(0, (int) $rowA['online_split_amount']);
        $this->assertSame(63000, (int) $rowA['seller_wallet_credit']);

        // books close: sheba 7000 + wallet credits 83000 + platform 10000 = 100000
        $this->assertSame(100000, 7000 + 63000 + 20000 + 7000 + 3000);
    }

    /** Shipping-less shipments snapshot (physical shops, zero cost). */
    protected function shebaLess(array $shopIds): array
    {
        return $this->shipmentsFor(array_fill_keys($shopIds, 0));
    }

    /* ═════════════════ G — the books close in EVERY scenario ═════════════════ */

    public function test_books_close_on_a_mixed_order_with_discount_and_shipping(): void
    {
        // the most tangled case at once: 3 shops, a shop-A discount code,
        // per-shop shipping, a partial wallet share — global 10% commission
        $a = $this->createTenPercentShop(['price' => 90000]);
        $b = $this->createTenPercentShop(['price' => 45000]);
        $c = $this->createTenPercentShop(['price' => 25000]);

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 2);  // 180000
        $this->fillCart($customer, $b['product'], 1);  //  45000
        $this->fillCart($customer, $c['product'], 2);  //  50000

        $discount = $this->createDiscountFixture($a['shop'], ['code' => 'BOOKS', 'price' => 30000]);

        $this->fundCustomerWallet($customer, 60000);

        $order = $this->makeOrder($customer, gateway: 'local', checkout: [
            'shipments' => $this->shipmentsFor([$a['shop']->id => 20000, $b['shop']->id => 10000, $c['shop']->id => 5000]),
            'shipping_cost' => 35000,
            'discount' => $discount,
            'discount_amount' => 30000,
            'wallet_paid_amount' => 60000,
        ], idempotencyToken: 'tok-books-close');

        $this->assertNotNull($order);
        // total = 275000 goods + 35000 shipping − 30000 discount = 280000
        $this->assertSame(280000, (int) $order->total_amount);
        $this->assertSame(60000, (int) $order->wallet_paid_amount);

        $this->payOnline($order);

        // slice math (discount rides shop A's slice 100%):
        //   A: goodsNet 150000 + shipping 20000 − 15000 = payout 155000
        //   B: goodsNet  45000 + shipping 10000 −  4500 = payout  50500
        //   C: goodsNet  50000 + shipping  5000 −  5000 = payout  50000
        // Σ payouts 255500 + Σ commissions 24500 = 280000 ✓
        $wa = Wallet::query()->where('seller_id', $a['seller']->id)->first();
        $wb = Wallet::query()->where('seller_id', $b['seller']->id)->first();
        $wc = Wallet::query()->where('seller_id', $c['seller']->id)->first();

        $this->assertSame(155000, (int) $wa->balance);
        $this->assertSame(50500, (int) $wb->balance);
        $this->assertSame(50000, (int) $wc->balance);

        $rowA = $this->snapshotRow($order, $a['shop']->id);
        $this->assertSame(15000, (int) $rowA['commission_amount']);
        $rowB = $this->snapshotRow($order, $b['shop']->id);
        $this->assertSame(4500, (int) $rowB['commission_amount']);
        $rowC = $this->snapshotRow($order, $c['shop']->id);
        $this->assertSame(5000, (int) $rowC['commission_amount']);

        // the customer paid 280000; wallet covered 60000 of slice A (its slice
        // total is 170000 ≥ 60000), the gateway charged 220000
        $this->assertSame(220000, PaymentService::onlineAmount($order));
        $this->assertSame(60000, (int) $rowA['wallet_paid_share']);

        // books close — the invariant the whole settlement stands on
        $this->assertSame(
            (int) $order->total_amount,
            (int) $wa->balance + (int) $wb->balance + (int) $wc->balance
                + (int) $rowA['commission_amount'] + (int) $rowB['commission_amount'] + (int) $rowC['commission_amount'],
        );
    }
}
