<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings\ShopsSettings;
use App\Models\Admin;
use App\Models\BankCard;
use App\Models\Setting;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Support\Payments\PaymentService;
use App\Support\Payments\SplitPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use ReflectionProperty;
use Tests\CreatesCheckoutFixtures;
use Tests\TestCase;

/**
 * سقف کمیسیون (v0.46.0) — the admin commission ceiling.
 *
 * When «سقف کمیسیون» is enabled with a Toman amount, the site commission
 * NEVER exceeds the ceiling — regardless of the commission source (global
 * percent, global fixed, the seller's personal override or the active
 * plan's override). The single enforcement choke point is
 * Seller::commissionFor() — the wallet credit (WalletService::creditOrder),
 * the gateway split (SplitPlan::forOrder), the BNPL settlement
 * (BnplSettlements::createForOrder) and the slice-cancel fallback
 * (Order::cancelShopSlice) ALL cut the commission through it, so one cap
 * covers every settlement path.
 *
 * Transparency: when the ceiling actually capped a cut (raw > ceiling),
 * the deposit description gains «سقف کمیسیون اعمال شد» and the
 * orders.commissions snapshot row gains commission_capped=true +
 * commission_ceiling=<amount> (additive keys — the admin income page reads
 * every snapshot key with `?? 0` defaults so old rows still render).
 */
class CommissionCeilingTest extends TestCase
{
    use CreatesCheckoutFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resetModelStaticMemos();

        // the local test gateway (and its verify auto-inject) is LOCAL-only —
        // the e2e tests ride the full payment.go → callback flow.
        config(['app.env' => 'local']);
        $this->app->detectEnvironment(fn () => 'local');

        // Setting keeps a per-process 60s memo — RefreshDatabase wipes the
        // table but not the memo, so a previous test's ceiling could leak in
        $memo = new ReflectionProperty(Setting::class, 'memo');
        $memo->setValue(null, null);
    }

    /* ───────────────────────── helpers ───────────────────────── */

    /**
     * The shipments snapshot CheckoutPage would freeze for per-shop online
     * shipping costs (carrier_id 0 = normal online carrier, cost kept).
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

    /** Persist the admin ceiling exactly like the ShopsSettings save flow. */
    protected function setCeiling(bool $enabled, int $amount = 0): void
    {
        Setting::set('shops.commission_ceiling_enabled', $enabled, 'boolean');
        Setting::set('shops.commission_ceiling', $amount, 'number');
    }

    /** One commission-snapshot row of one shop (orders.commissions JSON). */
    protected function snapshotRow($order, int $shopId): array
    {
        $row = collect($order->commissions ?? [])
            ->first(fn (array $row): bool => (int) ($row['shop_id'] ?? 0) === $shopId);

        $this->assertNotNull($row, 'the settlement snapshot must contain this shop');

        return $row;
    }

    protected function depositTx($order, int $walletId): WalletTransaction
    {
        $tx = WalletTransaction::query()
            ->where('order_id', $order->id)
            ->where('wallet_id', $walletId)
            ->where('type', WalletTransaction::TYPE_DEPOSIT)
            ->first();

        $this->assertNotNull($tx, 'the seller must hold exactly one deposit transaction');

        return $tx;
    }

    /* ───────────── t1 — ceiling caps the 10% wallet commission (e2e) ───────────── */

    public function test_ceiling_caps_percent_commission_with_full_transparency(): void
    {
        $this->setCeiling(true, 50000);

        // goods 1,000,000 — 10% would be 100,000, the ceiling is 50,000
        $f = $this->createShopFixture(['price' => 1000000]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $f['product'], 1);

        $order = $this->makeOrder($customer, gateway: 'local', checkout: [
            'shipments' => $this->shipmentsFor([$f['shop']->id => 50000]),
            'shipping_cost' => 50000,
        ], idempotencyToken: 'tok-ceiling-t1');

        $this->assertNotNull($order);

        // full local-gateway payment e2e: reserve + purchase → callback settles
        $this->actingAs($customer, 'customer')
            ->get(route('shop.payment.go', $order))
            ->assertOk();

        $this->get(route('shop.payment.callback', [
            'o' => $order->id,
            't' => PaymentService::callbackToken($order),
        ]))->assertRedirect(route('shop.payment.result', $order->id));

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame(1050000, (int) $order->total_amount);

        // commission exactly the ceiling, capped flag + ceiling amount snapshotted
        $row = $this->snapshotRow($order, $f['shop']->id);
        $this->assertSame(50000, (int) $row['commission_amount']);
        $this->assertSame(1000000, (int) $row['commission_base']);
        $this->assertTrue((bool) ($row['commission_capped'] ?? false));
        $this->assertSame(50000, (int) ($row['commission_ceiling'] ?? 0));
        $this->assertSame(1000000, (int) $row['payout']);

        // wallet: payout = goods 1,000,000 + shipping 50,000 − capped 50,000
        $wallet = Wallet::query()->where('seller_id', $f['seller']->id)->first();
        $this->assertNotNull($wallet);
        $this->assertSame(1000000, (int) $wallet->balance);

        $tx = $this->depositTx($order, $wallet->id);
        $this->assertSame(1000000, (int) $tx->amount);
        $this->assertSame(50000, (int) $tx->commission);
        $this->assertStringContainsString('سقف کمیسیون اعمال شد', (string) $tx->description);
    }

    /* ───────────── t2 — ceiling disabled → the full percent applies ───────────── */

    public function test_ceiling_disabled_keeps_full_percent_commission(): void
    {
        $f = $this->createShopFixture(['price' => 1000000]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $f['product'], 1);

        $order = $this->makeOrder($customer, gateway: 'local', checkout: [
            'shipments' => $this->shipmentsFor([$f['shop']->id => 20000]),
            'shipping_cost' => 20000,
        ]);

        $this->assertNotNull($order);
        $this->assertTrue($order->finalizePaid('receipt-ceiling-t2'));

        $order->refresh();

        $wallet = Wallet::query()->where('seller_id', $f['seller']->id)->firstOrFail();
        $tx = $this->depositTx($order, $wallet->id);

        $this->assertSame(100000, (int) $tx->commission, '10% of 1,000,000 with NO ceiling');
        $this->assertSame(920000, (int) $tx->amount);

        $row = $this->snapshotRow($order, $f['shop']->id);
        $this->assertSame(100000, (int) $row['commission_amount']);
        $this->assertArrayNotHasKey('commission_capped', $row, 'no transparency keys without a cap');
        $this->assertArrayNotHasKey('commission_ceiling', $row);
        $this->assertStringNotContainsString('سقف کمیسیون', (string) $tx->description);
    }

    /* ───────────── t3 — fixed commission capped too ───────────── */

    public function test_fixed_commission_is_capped_by_the_ceiling(): void
    {
        $this->setCeiling(true, 20000);

        $f = $this->createShopFixture(['commission_type' => 'fixed', 'commission_value' => 30000]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $f['product'], 1);

        $order = $this->makeOrder($customer, gateway: 'local', checkout: [
            'shipments' => $this->shipmentsFor([$f['shop']->id => 20000]),
            'shipping_cost' => 20000,
        ]);

        $this->assertNotNull($order);
        $this->assertTrue($order->finalizePaid('receipt-ceiling-t3'));

        $order->refresh();

        $wallet = Wallet::query()->where('seller_id', $f['seller']->id)->firstOrFail();
        $tx = $this->depositTx($order, $wallet->id);

        $this->assertSame(20000, (int) $tx->commission, 'fixed 30,000 → ceiling 20,000');
        $this->assertSame(50000, (int) $tx->amount);
        $this->assertStringContainsString('سقف کمیسیون اعمال شد', (string) $tx->description);

        $row = $this->snapshotRow($order, $f['shop']->id);
        $this->assertTrue((bool) ($row['commission_capped'] ?? false));
        $this->assertSame(20000, (int) ($row['commission_ceiling'] ?? 0));
    }

    /* ───────────── t4 — the seller's PERSONAL override is capped too ───────────── */

    public function test_seller_personal_override_is_also_capped(): void
    {
        $this->setCeiling(true, 50000);

        // a deliberate per-seller deal: 25% — far above the 50,000 ceiling
        $f = $this->createShopFixture(['price' => 1000000, 'commission_value' => 25]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $f['product'], 1);

        // sanity: the override really is the resolved rate
        $this->assertSame(['percent', 25], $f['seller']->resolvedCommission());
        $this->assertSame(250000, $f['seller']->rawCommissionFor(1000000));

        $order = $this->makeOrder($customer, gateway: 'local', checkout: [
            'shipments' => $this->shipmentsFor([$f['shop']->id => 20000]),
            'shipping_cost' => 20000,
        ]);

        $this->assertNotNull($order);
        $this->assertTrue($order->finalizePaid('receipt-ceiling-t4'));

        $order->refresh();

        $wallet = Wallet::query()->where('seller_id', $f['seller']->id)->firstOrFail();
        $tx = $this->depositTx($order, $wallet->id);

        $this->assertSame(50000, (int) $tx->commission, '25% override (250,000) → ceiling 50,000');
        $this->assertSame(970000, (int) $tx->amount);
    }

    /* ───────────── t5 — SplitPlan shares == the capped wallet math ───────────── */

    public function test_split_plan_shares_match_the_capped_wallet_math(): void
    {
        $this->setCeiling(true, 50000);

        $f = $this->createShopFixture(['price' => 1000000]);
        $sheba = 'IR'.str_pad((string) ($f['seller']->id * 1000001), 24, '3', STR_PAD_LEFT);
        BankCard::create(['seller_id' => $f['seller']->id, 'full_name' => 'الف', 'card_number' => '6037990000000009', 'sheba' => $sheba, 'is_default' => true]);

        Setting::set('payment.asanpardakht.split_enabled', '1');

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $f['product'], 1);

        $order = $this->makeOrder($customer, checkout: [
            'shipments' => $this->shipmentsFor([$f['shop']->id => 50000]),
            'shipping_cost' => 50000,
        ]);

        $this->assertNotNull($order);

        $plan = SplitPlan::forOrder($order, 'asanpardakht');

        $this->assertNotNull($plan, 'a capped commission must not break the split plan');
        $this->assertCount(1, $plan['shares']);

        // the share equals the wallet payout math with the SAME capped cut:
        // goods 1,000,000 + shipping 50,000 − ceiling 50,000 = 1,000,000
        $this->assertSame(1000000, (int) $plan['shares'][0]['amount']);

        // parity of the cut itself: raw 100,000 → capped 50,000
        $this->assertSame(100000, $f['seller']->rawCommissionFor(1000000));
        $this->assertSame(50000, $f['seller']->commissionFor(1000000));
    }

    /* ───────────── t6 — e2e books balance: Σpayouts + Σcommissions == total ───────────── */

    public function test_local_gateway_e2e_books_still_balance_with_ceiling(): void
    {
        $this->setCeiling(true, 50000);

        $a = $this->createShopFixture(['price' => 1000000]); // raw 100,000 → capped 50,000
        $b = $this->createShopFixture(['price' => 400000]);  // raw 40,000 → below ceiling, untouched

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);
        $this->fillCart($customer, $b['product'], 1);

        $order = $this->makeOrder($customer, gateway: 'local', checkout: [
            'shipments' => $this->shipmentsFor([$a['shop']->id => 30000, $b['shop']->id => 20000]),
            'shipping_cost' => 50000,
        ], idempotencyToken: 'tok-ceiling-t6');

        $this->assertNotNull($order);

        $this->actingAs($customer, 'customer')
            ->get(route('shop.payment.go', $order))
            ->assertOk();

        $this->get(route('shop.payment.callback', [
            'o' => $order->id,
            't' => PaymentService::callbackToken($order),
        ]))->assertRedirect(route('shop.payment.result', $order->id));

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame(1450000, (int) $order->total_amount);

        $rowA = $this->snapshotRow($order, $a['shop']->id);
        $rowB = $this->snapshotRow($order, $b['shop']->id);

        $this->assertTrue((bool) ($rowA['commission_capped'] ?? false));
        $this->assertArrayNotHasKey('commission_capped', $rowB, 'raw 40,000 < ceiling → no cap');

        // the books close — capping only shifts the excess to the seller payout
        $this->assertSame(
            (int) $order->total_amount,
            (int) $rowA['payout'] + (int) $rowB['payout'] + (int) $rowA['commission_amount'] + (int) $rowB['commission_amount'],
        );
        $this->assertSame(50000, (int) $rowA['commission_amount']);
        $this->assertSame(40000, (int) $rowB['commission_amount']);
        $this->assertSame(980000, (int) $rowA['payout']);
        $this->assertSame(380000, (int) $rowB['payout']);
    }

    /* ───────────── t7 — the settings-hub save path toggles the ceiling ───────────── */

    public function test_settings_hub_toggle_off_clears_the_ceiling_effect(): void
    {
        $admin = Admin::create([
            'name' => 'مدیر سقف',
            'email' => 'ceiling-test@fixture.local',
            'password' => 'secret-ceiling-pass',
        ]);
        $admin->forceFill(['is_super' => true])->save();

        $this->actingAs($admin, 'admin');

        // enabled + amount persisted exactly like the existing shops.* keys
        Livewire::test(ShopsSettings::class)
            ->set('commissionCeilingEnabled', true)
            ->set('commissionCeiling', '50000')
            ->call('save');

        $this->assertTrue((bool) Setting::get('shops.commission_ceiling_enabled'));
        $this->assertSame(50000, (int) Setting::get('shops.commission_ceiling'));

        $f = $this->createShopFixture(['price' => 1000000]);
        $this->assertSame(50000, $f['seller']->commissionFor(1000000), 'ceiling ON caps the 10% cut');

        // empty amount with the toggle ON must fail validation (required)
        Livewire::test(ShopsSettings::class)
            ->set('commissionCeilingEnabled', true)
            ->set('commissionCeiling', '')
            ->call('save')
            ->assertHasErrors(['commissionCeiling']);

        // toggling OFF clears the effect — the raw percent applies again
        Livewire::test(ShopsSettings::class)
            ->set('commissionCeilingEnabled', false)
            ->call('save');

        $this->assertFalse((bool) Setting::get('shops.commission_ceiling_enabled'));
        $this->assertSame(100000, $f['seller']->commissionFor(1000000), 'ceiling OFF → raw 10%');
    }

    /* ───────────── boundary — base below the ceiling: raw applies untouched ───────────── */

    public function test_base_below_ceiling_applies_raw_commission_untouched(): void
    {
        $this->setCeiling(true, 50000);

        // goods 400,000 — 10% = 40,000, below the ceiling: no cap, no flags
        $f = $this->createShopFixture(['price' => 400000]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $f['product'], 1);

        $order = $this->makeOrder($customer, gateway: 'local', checkout: [
            'shipments' => $this->shipmentsFor([$f['shop']->id => 20000]),
            'shipping_cost' => 20000,
        ]);

        $this->assertNotNull($order);
        $this->assertTrue($order->finalizePaid('receipt-ceiling-below'));

        $order->refresh();

        $wallet = Wallet::query()->where('seller_id', $f['seller']->id)->firstOrFail();
        $tx = $this->depositTx($order, $wallet->id);

        $this->assertSame(40000, (int) $tx->commission);
        $this->assertSame(380000, (int) $tx->amount);
        $this->assertStringNotContainsString('سقف کمیسیون', (string) $tx->description);

        $row = $this->snapshotRow($order, $f['shop']->id);
        $this->assertArrayNotHasKey('commission_capped', $row);
    }
}
