<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Support\Payments\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesCheckoutFixtures;
use Tests\TestCase;

/**
 * Customer-app pages smoke baseline.
 *
 * Guards the REGRESSION surface while the customer Livewire components are
 * being refactored in parallel (#\[Lazy\] islands, view splits): every
 * customer-facing page must still answer 200 with a fixture shop/product
 * in the database. A 200 on the page = pass — Livewire lazy placeholders
 * render inside the initial HTML and the full component may render via a
 * sub-request, so deeper assertions are deliberately NOT made here.
 *
 * Guest browsing (home/categories/cart/login + storefront/product) is
 * PUBLIC; the login wall stands only at the account/checkout pages, which
 * authenticate through the 'customer' guard (panel-scoped sessions live in
 * the customer_sessions table created by the migrations).
 */
class CustomerPagesSmokeTest extends TestCase
{
    use CreatesCheckoutFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resetModelStaticMemos();
    }

    /* ─────────── guest browsing — public pages ─────────── */

    public function test_guest_customer_app_pages_render(): void
    {
        foreach ([
            '/shop/' => 'shop.home',
            '/shop/categories' => 'shop.categories',
            '/shop/cart' => 'shop.cart',
        ] as $uri => $route) {
            $this->get($uri)->assertOk("guest page {$uri} ({$route}) must render");
        }
    }

    public function test_guest_login_page_renders_and_authed_customer_is_redirected_away(): void
    {
        $this->get('/shop/login')->assertOk();

        $customer = $this->createCustomerFixture();

        $this->actingAs($customer, 'customer')
            ->get('/shop/login')
            ->assertRedirect(route('shop.home'), 'panel.guest must bounce an already-authenticated customer away from the login page');
    }

    public function test_storefront_and_product_page_render_for_a_publicly_visible_shop(): void
    {
        $fixture = $this->createShopFixture(['stock' => 3]);
        $this->activateShopSubscription($fixture['seller']);

        $handle = $fixture['seller']->instagram_username;

        $this->get('/shop/'.$handle)
            ->assertOk("the storefront of {$handle} must render");

        $this->get('/shop/'.$handle.'/'.$fixture['product']->slug)
            ->assertOk('the product page must render inside the storefront');
    }

    public function test_storefront_of_an_unsubscribed_shop_still_resolves_with_the_closed_page(): void
    {
        // approved + active shop but NO subscription → the friendly
        // «اشتراک فروشنده به پایان رسیده» page instead of a bare 404
        $fixture = $this->createShopFixture();

        $this->get('/shop/'.$fixture['seller']->instagram_username)->assertOk();
    }

    public function test_unknown_storefront_handle_is_a_clean_404(): void
    {
        $this->get('/shop/no-such-handle-xyz')->assertNotFound();
    }

    /* ─────────── authed customer — account + checkout pages ─────────── */

    public function test_authed_customer_pages_render(): void
    {
        $fixture = $this->createShopFixture(['stock' => 3]);
        $customer = $this->createCustomerFixture();

        foreach ([
            '/shop/profile',
            '/shop/orders',
            '/shop/favorites',
            '/shop/addresses',
            '/shop/support',
        ] as $uri) {
            $this->actingAs($customer, 'customer')
                ->get($uri)
                ->assertOk("authed page {$uri} must render");
        }
    }

    public function test_checkout_page_renders_with_a_filled_cart(): void
    {
        $fixture = $this->createShopFixture(['stock' => 3]);
        $customer = $this->createCustomerFixture();

        $this->fillCart($customer, $fixture['product'], 2);

        $this->actingAs($customer, 'customer')
            ->get('/shop/checkout')
            ->assertOk('checkout with a filled cart must render');
    }

    public function test_checkout_page_renders_with_an_empty_cart(): void
    {
        $customer = $this->createCustomerFixture();

        $this->actingAs($customer, 'customer')
            ->get('/shop/checkout')
            ->assertOk('checkout with an empty cart must render its empty state');
    }

    public function test_checkout_page_requires_login(): void
    {
        $this->get('/shop/checkout')
            ->assertRedirect(route('shop.login'), 'the login wall must stand at checkout');
    }

    /* ─────────── the checkout path tail — result page ─────────── */

    public function test_payment_result_page_renders_for_the_owning_customer(): void
    {
        $fixture = $this->createShopFixture(['stock' => 2]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 1);

        $order = $this->makeOrder($customer, gateway: 'local', idempotencyToken: 'tok-smoke-result');
        $order->reserveStockForPayment();
        $order->finalizePaid('receipt-smoke');

        $this->actingAs($customer, 'customer')
            ->get(route('shop.payment.result', $order))
            ->assertOk('the paid-order result page must render');
    }

    public function test_payment_result_page_refuses_other_customers_orders(): void
    {
        $fixture = $this->createShopFixture();
        $owner = $this->createCustomerFixture();
        $this->fillCart($owner, $fixture['product'], 1);
        $order = $this->makeOrder($owner, idempotencyToken: 'tok-smoke-owner');

        $intruder = $this->createCustomerFixture();

        $this->actingAs($intruder, 'customer')
            ->get(route('shop.payment.result', $order))
            ->assertForbidden('someone else\'s order result must never render');
    }

    public function test_payment_hand_off_redirects_guest_to_login(): void
    {
        $fixture = $this->createShopFixture();
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 1);

        $order = $this->makeOrder($customer, idempotencyToken: 'tok-smoke-guest-go');

        $this->get(route('shop.payment.go', $order))
            ->assertRedirect(route('shop.login'), 'payment.go requires an authenticated customer');
    }

    public function test_payment_go_404s_for_another_customers_order(): void
    {
        $fixture = $this->createShopFixture();
        $owner = $this->createCustomerFixture();
        $this->fillCart($owner, $fixture['product'], 1);
        $order = $this->makeOrder($owner, idempotencyToken: 'tok-smoke-404');

        $intruder = $this->createCustomerFixture();

        // 404 (not 403) on purpose — no enumeration oracle for order ids
        $this->actingAs($intruder, 'customer')
            ->get(route('shop.payment.go', $order))
            ->assertNotFound();
    }

    public function test_callback_token_url_is_reachable_for_a_pending_order(): void
    {
        // the page a customer lands on AFTER a paid callback must be stable;
        // here: a still-pending order re-entering the callback with a valid
        // token simply proceeds through verify/finalize (covered in detail
        // by PaymentCallbackTest) — this smoke only guards the ROUTE wiring.
        // The local gateway (and its verify auto-inject) is local-only, so
        // flip the environment exactly like PaymentCallbackTest does.
        config(['app.env' => 'local']);
        $this->app->detectEnvironment(fn () => 'local');

        $fixture = $this->createShopFixture(['stock' => 2]);
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 1);

        $order = $this->makeOrder($customer, gateway: 'local', idempotencyToken: 'tok-smoke-callback');
        $order->forceFill(['gateway_ref' => 'TX-SMOKE-1'])->save();

        $this->actingAs($customer, 'customer')
            ->get(route('shop.payment.callback', [
                'o' => $order->id,
                't' => PaymentService::callbackToken($order),
            ]))
            ->assertRedirect();

        $this->assertSame('paid', $order->refresh()->status);
    }
}
