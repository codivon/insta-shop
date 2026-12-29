<?php

namespace Tests\Feature;

use App\Livewire\Customer\CheckoutPage;
use App\Models\Carrier;
use App\Models\CustomerWallet;
use App\Models\Order;
use App\Support\Wallet\CustomerWalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreatesCheckoutFixtures;
use Tests\TestCase;

/**
 * v0.72.0 — «در checkout مشتری بتواند کیف پول را انتخاب یا از انتخاب در
 * بیارد — تیک بزند که کیف پول کم بشه یا تیک را بردارد تا کم نشه».
 *
 * The v0.70.0 checkbox existed but the displayed amounts read the RAW DOM
 * (non-reactive getters) — ticking/unticking changed NOTHING on screen until
 * a refresh. The fix makes the tick reactive Alpine state (seeded from the
 * server default; recalc() re-reads the checkbox on every form change, the
 * same zero-roundtrip pattern the carrier/gateway selects use) and gives it
 * a smart SERVER default: ON when the balance covers the WHOLE payable (the
 * W4 «درگاه لازم نیست» path), OFF for partial coverage. The deferred
 * wire:model keeps carrying the ticked state to placeOrder, where the share
 * is re-computed server-side — the two order-level tests pin both endings.
 */
class CheckoutWalletToggleTest extends TestCase
{
    use CreatesCheckoutFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resetModelStaticMemos();
    }

    public function test_full_wallet_coverage_defaults_the_tick_on(): void
    {
        [$customer] = $this->toppedUpCustomer(500000);

        Livewire::test(CheckoutPage::class)
            ->assertSet('useWallet', true)
            ->assertSee('کیف پول مالونا');
    }

    public function test_partial_balance_defaults_the_tick_off_but_the_box_stays_visible(): void
    {
        [$customer] = $this->toppedUpCustomer(10000);

        Livewire::test(CheckoutPage::class)
            ->assertSet('useWallet', false)
            ->assertSee('کیف پول مالونا');
    }

    public function test_without_balance_the_wallet_box_is_hidden_entirely(): void
    {
        [$customer] = $this->toppedUpCustomer(0);

        Livewire::test(CheckoutPage::class)
            ->assertSet('useWallet', false)
            ->assertDontSee('کیف پول مالونا');
    }

    public function test_ticked_full_coverage_places_a_paid_order_and_drains_the_wallet_share(): void
    {
        [$customer] = $this->toppedUpCustomer(500000);

        $this->placeOrder(useWallet: true);

        $order = Order::query()->latest('id')->first();

        $this->assertNotNull($order, 'the order must have been placed');
        $this->assertSame('paid', $order->status, 'full wallet coverage must finalize the order without a gateway');
        $this->assertSame(50000, (int) $order->wallet_paid_amount);
        $this->assertSame(450000, (int) CustomerWallet::ensureForCustomer($customer->id)->refresh()->balance);
    }

    public function test_unticked_wallet_leaves_the_balance_untouched_and_rides_the_gateway(): void
    {
        [$customer] = $this->toppedUpCustomer(500000);

        $this->placeOrder(useWallet: false);

        $order = Order::query()->latest('id')->first();

        $this->assertNotNull($order, 'the order must have been placed');
        $this->assertSame(0, (int) $order->wallet_paid_amount, 'an unticked wallet must never debit');
        $this->assertSame(500000, (int) CustomerWallet::ensureForCustomer($customer->id)->refresh()->balance);
        $this->assertSame('pending', $order->status, 'the order must ride the normal gateway hand-off');
    }

    /* ── v0.77.0 — the hide-state of every wallet UI element must be
       SERVER-rendered too. v0.72.0 made the tick reactive, but the rows kept a
       hardcoded style="display:none" and relied on x-show to un-hide them: any
       commit-driven morph that is NOT preceded by a form `change` event
       (applyDiscount, pickAddress, saveAddressForm, removeIneligibleItems)
       re-applied the hidden state while the tick was still on — the wallet rows
       and the pay-button label froze until the next recalc. The blade now
       renders style="display:none" only when the SERVER state says hidden, so
       the morphed HTML and Alpine agree at morph time (the BNPL fee-row
       pattern). These tests pin the four quadrants server-side. ── */

    public function test_ticked_full_coverage_renders_the_wallet_rows_visible_server_side(): void
    {
        $this->toppedUpCustomer(500000);

        $html = $this->normalizedHtml(fn ($t) => $t->set('useWallet', true));

        // wallet-applied row visible, online-only row hidden (onlinePayable = 0)
        $this->assertStringNotContainsString('x-show="walletApplied > 0" style="display:none"', $html);
        $this->assertStringContainsString('x-show="walletApplied > 0 && onlinePayable > 0" style="display:none"', $html);

        // pay button: the wallet label visible, the gateway label hidden
        $this->assertStringNotContainsString('x-show="walletApplied > 0 && onlinePayable <= 0" style="display:none"', $html);
        $this->assertStringContainsString('x-show="! (walletApplied > 0 && onlinePayable <= 0)" style="display:none"', $html);

        // hint spans: full-coverage hint visible, partial hint hidden
        $this->assertStringNotContainsString('x-show="walletBalance >= payable" style="display:none"', $html);
        $this->assertStringContainsString('x-show="walletBalance < payable" style="display:none"', $html);
    }

    public function test_ticked_partial_coverage_renders_both_split_rows_visible_server_side(): void
    {
        $this->toppedUpCustomer(10000);

        $html = $this->normalizedHtml(fn ($t) => $t->set('useWallet', true));

        // both split rows visible; pay button shows the ONLINE amount only
        $this->assertStringNotContainsString('x-show="walletApplied > 0" style="display:none"', $html);
        $this->assertStringNotContainsString('x-show="walletApplied > 0 && onlinePayable > 0" style="display:none"', $html);
        $this->assertStringContainsString('x-show="walletApplied > 0 && onlinePayable <= 0" style="display:none"', $html);
        $this->assertStringNotContainsString('x-show="! (walletApplied > 0 && onlinePayable <= 0)" style="display:none"', $html);

        // hint spans: partial hint visible, full-coverage hint hidden
        $this->assertStringContainsString('x-show="walletBalance >= payable" style="display:none"', $html);
        $this->assertStringNotContainsString('x-show="walletBalance < payable" style="display:none"', $html);
    }

    public function test_unticked_wallet_renders_its_rows_hidden_server_side(): void
    {
        $this->toppedUpCustomer(10000); // partial coverage → the tick ships OFF

        $html = $this->normalizedHtml();

        // the whole wallet block is visible, but every derived row is hidden
        $this->assertStringContainsString('x-show="walletApplied > 0" style="display:none"', $html);
        $this->assertStringContainsString('x-show="walletApplied > 0 && onlinePayable > 0" style="display:none"', $html);
        $this->assertStringContainsString('x-show="walletApplied > 0 && onlinePayable <= 0" style="display:none"', $html);
        $this->assertStringContainsString('x-show="walletBalance >= payable" style="display:none"', $html);
        $this->assertStringNotContainsString('x-show="walletBalance < payable" style="display:none"', $html);
    }

    /** Render the checkout page (optionally after a mutation) and collapse whitespace for stable assertions. */
    private function normalizedHtml(?\Closure $mutate = null): string
    {
        $testable = Livewire::test(CheckoutPage::class);

        if ($mutate !== null) {
            $mutate($testable);
        }

        return (string) preg_replace('/\s+/', ' ', $testable->html());
    }

    /** One shop fixture (goods 50,000) + a zero-cost carrier + topped-up wallet. */
    private function toppedUpCustomer(int $amount): array
    {
        $fixture = $this->createShopFixture(['price' => 50000]);

        // placeOrder requires a carrier pick for every physical-shop group —
        // CheckoutPage auto-picks the first active one (zero cost → payable
        // stays exactly the goods total for clean assertions).
        Carrier::create([
            'shop_id' => $fixture['shop']->id,
            'title' => 'حامل تستی',
            'is_active' => true,
            'base_price' => 0,
        ]);

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 1);
        $this->actingAs($customer, 'customer');

        if ($amount > 0) {
            CustomerWalletService::adminAdjust(
                CustomerWallet::ensureForCustomer($customer->id),
                'deposit',
                $amount,
                'شارژ تستی',
            );
        }

        return [$customer, $fixture];
    }

    private function placeOrder(bool $useWallet)
    {
        return Livewire::test(CheckoutPage::class)
            ->set('receiver_name', 'مشتری تستی')
            ->set('delivery_phone', '09123456789')
            ->set('delivery_address', 'تهران، خیابان تست، پلاک ۱۲')
            ->set('postal_code', '1234567890')
            ->set('useWallet', $useWallet)
            ->call('placeOrder');
    }
}
