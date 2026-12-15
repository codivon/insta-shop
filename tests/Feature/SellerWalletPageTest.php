<?php

namespace Tests\Feature;

use App\Livewire\Seller\WalletPage;
use App\Models\Seller;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Support\Fmt;
use App\Support\Payments\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLazyLoading\SupportLazyLoading;
use Livewire\Livewire;
use ReflectionProperty;
use Tests\CreatesCheckoutFixtures;
use Tests\TestCase;

/**
 * صفحهٔ کیف پول فروشنده — رگرسیون‌های موج 3-d (باگ ۱ و ۳).
 *
 * BUG 1 — lazy islands (WalletActivity ×5): placeholderِ هر جزیره باید همزمان
 * تریگر بومی Livewire (‎x-intersect="$wire.__lazyLoad(…)") و گاردِ retry
 * ‎x-init‎ (پشبانِ tریگرِ اولین-paint) را روی «همان» ریشه داشته باشد.
 *
 * BUG 3 — مودال جزئیات تراکنش: «مبلغ کالاهای سفارش» = commission_base اسنپ‌شات
 * تسویه (orders.commissions، کالا بعد از تخفیف) — نه amount+commission (که
 * ارسال را هم می‌شمارد)؛ بجِ درصد = commission_value واقعی (نه درصدِ
 * back-computed از مبلغ سقف‌خورده).
 */
class SellerWalletPageTest extends TestCase
{
    use CreatesCheckoutFixtures;
    use RefreshDatabase;

    /** Original disableWhileTesting value — restored in tearDown. */
    private $lazyWasDisabled;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resetModelStaticMemos();

        // the local test gateway (and its verify auto-inject) is LOCAL-only
        config(['app.env' => 'local']);
        $this->app->detectEnvironment(fn () => 'local');

        // Setting keeps a per-process 60s memo — wipe it between tests
        $memo = new ReflectionProperty(Setting::class, 'memo');
        $memo->setValue(null, null);

        $this->lazyWasDisabled = (new ReflectionProperty(SupportLazyLoading::class, 'disableWhileTesting'))->getValue();
    }

    protected function tearDown(): void
    {
        (new ReflectionProperty(SupportLazyLoading::class, 'disableWhileTesting'))->setValue(null, $this->lazyWasDisabled);

        parent::tearDown();
    }

    /* ───────────────────────── helpers ───────────────────────── */

    private function makeSeller(string $phoneSuffix = '000001'): Seller
    {
        $seller = Seller::create([
            'phone' => '0912'.$phoneSuffix,
            'instagram_username' => 'walletpage'.$phoneSuffix,
            'full_name' => 'فروشنده کیف پول',
            'status' => 'approved',
            'commission_type' => 'percent',
            'commission_value' => 10,
        ]);

        Shop::create([
            'seller_id' => $seller->id,
            'name' => 'فروشگاه کیف پول',
            'status' => 'active',
        ]);

        return $seller;
    }

    /** Persist the admin ceiling exactly like the ShopsSettings save flow. */
    private function setCeiling(bool $enabled, int $amount = 0): void
    {
        Setting::set('shops.commission_ceiling_enabled', $enabled, 'boolean');
        Setting::set('shops.commission_ceiling', $amount, 'number');
    }

    /**
     * The shipments snapshot CheckoutPage freezes for per-shop online
     * shipping costs (carrier_id 0 = normal online carrier, cost kept).
     */
    private function shipmentsFor(array $costsByShop): array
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

    private function depositTx($order, int $walletId): WalletTransaction
    {
        $tx = WalletTransaction::query()
            ->where('order_id', $order->id)
            ->where('wallet_id', $walletId)
            ->where('type', WalletTransaction::TYPE_DEPOSIT)
            ->first();

        $this->assertNotNull($tx, 'the seller must hold exactly one deposit transaction');

        return $tx;
    }

    /* ── BUG 1 — placeholder carries both the intersect trigger and the guard ── */

    public function test_lazy_islands_render_trigger_guarded_placeholders(): void
    {
        $seller = $this->makeSeller();
        Wallet::ensureForSeller($seller->id);

        // lazy stays ENABLED (its default under phpunit) so the page renders
        // the five WalletActivity placeholders instead of their final html
        (new ReflectionProperty(SupportLazyLoading::class, 'disableWhileTesting'))->setValue(null, false);

        $html = $this->actingAs($seller, 'seller')
            ->get(route('seller.wallet'))
            ->assertOk()
            ->getContent();

        // the ledger island root carries the tag's wire:key AND Livewire's
        // x-intersect __lazyLoad trigger on the SAME root element
        $this->assertMatchesRegularExpression(
            '/wire:key="wallet-activity-ledger"[^>]*x-intersect="\$wire\.__lazyLoad/u',
            $html,
        );

        // …and the first-paint retry guard (x-init) is right there with it
        $this->assertStringContainsString('__ipLazyPending', $html);
        $this->assertStringContainsString('window.Alpine.evaluate($el, trigger)', $html);
    }

    /* ── BUG 3 a+b — modal breakdown reads the settlement snapshot ── */

    public function test_tx_modal_breakdown_reads_settlement_snapshot(): void
    {
        // سقف کمیسیون: 10% of goods 1,000,000 would be 100,000 — capped at 50,000
        $this->setCeiling(true, 50000);

        $f = $this->createShopFixture(['price' => 1000000]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $f['product'], 1);

        $order = $this->makeOrder($customer, gateway: 'local', checkout: [
            'shipments' => $this->shipmentsFor([$f['shop']->id => 50000]),
            'shipping_cost' => 50000,
        ], idempotencyToken: 'tok-wallet-modal-1');

        $this->actingAs($customer, 'customer')
            ->get(route('shop.payment.go', $order))
            ->assertOk();

        $this->get(route('shop.payment.callback', [
            'o' => $order->id,
            't' => PaymentService::callbackToken($order),
        ]))->assertRedirect(route('shop.payment.result', $order->id));

        $wallet = Wallet::query()->where('seller_id', $f['seller']->id)->firstOrFail();
        $tx = $this->depositTx($order, $wallet->id);

        // payout = goods 1,000,000 + shipping 50,000 − capped 50,000
        $this->assertSame(1000000, (int) $tx->amount);

        // the seller session: the modal belongs to THIS seller's wallet
        $component = $this->actingAs($f['seller'], 'seller')
            ->get(route('seller.wallet'))
            ->assertOk();

        // the seller session: the modal belongs to THIS seller's wallet
        $component = $this->actingAs($f['seller'], 'seller')
            ->get(route('seller.wallet'))
            ->assertOk();

        $component = Livewire::test(WalletPage::class)
            ->call('openTxDetails', $tx->id);

        // goods row = commission_base (۱٬۰۰۰٬۰۰۰) — NOT amount+commission (۱٬۱۰۰٬۰۰۰)
        $component->assertSee('مبلغ کالاهای سفارش')
            ->assertSee(Fmt::fa(1000000))
            // new shipping row
            ->assertSee('هزینه ارسال')
            ->assertSee(Fmt::fa(50000))
            // REAL configured rate (۱۰٪) — never the capped back-computed «۵٪»/«۲٪»
            ->assertSee('۱۰٪')
            ->assertSee('سقف کمیسیون')
            ->assertDontSee('۵٪')
            // net share stays the tx amount
            ->assertSee('سهم خالص فروشگاه شما')
            ->assertSee(Fmt::fa(1000000));
    }

    /* ── BUG 3 a — legacy tx without a snapshot: no guesses, no crash ── */

    public function test_legacy_deposit_without_snapshot_renders_without_guesses(): void
    {
        $seller = $this->makeSeller('000002');
        $wallet = Wallet::ensureForSeller($seller->id);

        $tx = WalletTransaction::query()->create([
            'wallet_id' => $wallet->id,
            'type' => WalletTransaction::TYPE_DEPOSIT,
            'amount' => 450000,
            'commission' => 50000,
            'status' => WalletTransaction::STATUS_DONE,
            'description' => 'تراکنش قدیمی بدون اسنپ‌شات تسویه',
        ]);

        // WalletPage::render redirects guests to /seller/login — authenticate
        // the seller guard + panel session BEFORE mounting (same state as the
        // snapshot test above, which reaches it through seller middleware).
        $this->actingAs($seller, 'seller');
        $this->withSession(['panel' => 'seller']);

        Livewire::test(WalletPage::class)
            // the commission row lives inside the tx-details modal — open it
            ->call('openTxDetails', $tx->id)
            // the real commission value still shows…
            ->assertSee('کمیسیون فروشگاه')
            ->assertSee(Fmt::fa(50000))
            ->assertSee('سهم خالص فروشگاه شما')
            ->assertSee(Fmt::fa(450000))
            // …but no goods/shipping guesses and no percent badge
            ->assertDontSee('مبلغ کالاهای سفارش')
            ->assertDontSee('هزینه ارسال')
            ->assertDontSee('٪');
    }
}
