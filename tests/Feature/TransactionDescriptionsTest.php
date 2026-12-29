<?php

namespace Tests\Feature;

use App\Livewire\Admin\FinancePage;
use App\Livewire\Admin\SettlementsPage;
use App\Models\Admin;
use App\Models\BankCard;
use App\Models\CustomerWallet;
use App\Models\CustomerWalletDeposit;
use App\Models\CustomerWalletTransaction;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Wallet;
use App\Models\WalletDeposit;
use App\Models\WalletTransaction;
use App\Support\Banking;
use App\Support\Fmt;
use App\Support\Payments\CustomerWalletDepositService;
use App\Support\Payments\PaymentService;
use App\Support\Payments\WalletDepositService;
use App\Support\Wallet\CustomerWalletService;
use App\Support\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreatesCheckoutFixtures;
use Tests\TestCase;

/**
 * v0.76.0 — THE OWNER'S DIRECTIVE:
 *
 *   «وقتی بخشی از مبلغ سفارش از کیف پول پرداخت میشه و بخشی هم آنلاین
 *    پرداخت میشه و هر قسمتی که تسهیم هست و برای فروشنده واریز میشه به
 *    کارتش و بخشی واریز میشه به کیف پول فروشنده، همه این کار ها میخوام
 *    در هر بخش توضیحاتش ثبت بشه … هر جدول تراکنش بانکی یا کیف پول باید
 *    توضیحات کامل داشته باشند.»
 *
 * EVERY financial row (seller wallet, customer wallet, تسهیم bank leg)
 * must carry a self-contained Persian description: WHAT the money is,
 * HOW the order was paid (wallet vs online + which gateway), WHERE the
 * تسهیم share landed and WHY the commission looks the way it does.
 */
class TransactionDescriptionsTest extends TestCase
{
    use CreatesCheckoutFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resetModelStaticMemos();

        config(['app.env' => 'local']);
        $this->app->detectEnvironment(fn () => 'local');

        // the global 10% commission (پنل ادمین → تنظیمات فروشگاه‌ها)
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

        $this->assertNotNull(CustomerWalletService::adminAdjust($wallet, 'deposit', $amount, 'شارژ تستی'));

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

    /* ═════ 1 — full-online deposit: composition + gateway in the text ═════ */

    public function test_full_online_deposit_description_states_gateway(): void
    {
        $a = $this->createTenPercentShop(['price' => 100000]);

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);

        $order = $this->makeOrder($customer, gateway: 'local', checkout: [
            'shipments' => [['shop_id' => $a['shop']->id, 'carrier_id' => 0, 'carrier_title' => 'حامل تستی', 'cost' => 0]],
            'shipping_cost' => 0,
        ], idempotencyToken: 'tok-desc-online');

        $this->assertNotNull($order);
        $this->payOnline($order);

        $tx = WalletTransaction::query()->where('order_id', $order->id)->first();

        $this->assertNotNull($tx);
        $this->assertTrue($tx->isDeposit());
        $this->assertSame(90000, (int) $tx->amount, '100000 goods − 10% commission');

        // the FULL breakdown + the payment composition (v0.76.0)
        $this->assertStringContainsString('سهم فروش از سفارش #', (string) $tx->description);
        $this->assertStringContainsString('کالا: '.Fmt::money(100000), (string) $tx->description);
        $this->assertStringContainsString('ارسال: '.Fmt::money(0), (string) $tx->description);
        $this->assertStringContainsString('کمیسیون (۱۰٪): '.Fmt::money(10000), (string) $tx->description);
        $this->assertStringContainsString('پرداخت آنلاین کامل از طریق درگاه آزمایشی (محلی)', (string) $tx->description);
        $this->assertLessThanOrEqual(255, mb_strlen((string) $tx->description), 'description fits the varchar(255) column');
    }

    /* ═════ 2 — mixed wallet-path order: BOTH parts named in both ledgers ═════ */

    public function test_mixed_wallet_path_order_describes_both_parts(): void
    {
        $a = $this->createTenPercentShop(['price' => 100000]);

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);
        $this->fundCustomerWallet($customer, 40000);

        // wallet covers 40000 of the 100000 — the rest rides the gateway
        $order = $this->makeOrder($customer, gateway: 'local', checkout: [
            'shipments' => [['shop_id' => $a['shop']->id, 'carrier_id' => 0, 'carrier_title' => 'حامل تستی', 'cost' => 0]],
            'shipping_cost' => 0,
            'wallet_paid_amount' => 40000,
        ], idempotencyToken: 'tok-desc-mixed');

        $this->assertNotNull($order);
        $this->assertSame(40000, (int) $order->wallet_paid_amount);
        $this->payOnline($order);

        // ── the SELLER deposit description names both parts + the gateway
        $tx = WalletTransaction::query()->where('order_id', $order->id)
            ->where('type', WalletTransaction::TYPE_DEPOSIT)->first();

        $this->assertNotNull($tx);
        $this->assertSame(90000, (int) $tx->amount, 'payout = 100000 − 10000 (the whole payout takes the wallet path)');
        $this->assertStringContainsString('پرداخت ترکیبی: '.Fmt::money(40000).' از کیف پول مشتری + '
            .Fmt::money(60000).' آنلاین از طریق درگاه آزمایشی (محلی)', (string) $tx->description);
        $this->assertLessThanOrEqual(255, mb_strlen((string) $tx->description));

        // ── the CUSTOMER purchase description mirrors the same story
        $purchase = CustomerWalletTransaction::query()
            ->where('order_id', $order->id)
            ->where('type', 'purchase')->first();

        $this->assertNotNull($purchase);
        $this->assertSame(40000, (int) $purchase->amount);
        $this->assertStringContainsString('پرداخت سفارش #', (string) $purchase->description);
        $this->assertStringContainsString(Fmt::money(40000).' از کیف پول پرداخت شد', (string) $purchase->description);
        $this->assertStringContainsString('مابقی '.Fmt::money(60000).' آنلاین از طریق درگاه آزمایشی (محلی)', (string) $purchase->description);
        $this->assertLessThanOrEqual(255, mb_strlen((string) $purchase->description));
    }

    /* ═════ 3 — تسهیم + mixed: two rows, both legs fully described ═════ */

    public function test_split_plus_mixed_order_describes_both_legs(): void
    {
        // goods 300000 — wallet 200000 + online 100000 — 10% commission:
        // sheba leg = 100000 − 30000 = 70000 ; wallet credit = 200000
        $a = $this->createTenPercentShop(['price' => 300000]);
        $sheba = $this->giveSellerBankCard($a['seller']);

        Setting::set('payment.asanpardakht.split_enabled', '1');

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);
        $this->fundCustomerWallet($customer, 200000);

        $order = $this->makeOrder($customer, gateway: 'asanpardakht', checkout: [
            'shipments' => [['shop_id' => $a['shop']->id, 'carrier_id' => 0, 'carrier_title' => 'حامل تستی', 'cost' => 0]],
            'shipping_cost' => 0,
            'wallet_paid_amount' => 200000,
        ], idempotencyToken: 'tok-desc-split');

        $this->assertNotNull($order);

        // the gateway settled the split (what startPurchase freezes on success)
        $order->forceFill(['split_payment' => true])->save();
        $this->assertTrue($order->finalizePaid('DESC-RECEIPT-1'));
        $order->refresh();

        $wallet = Wallet::query()->where('seller_id', $a['seller']->id)->first();
        $this->assertSame(200000, (int) $wallet->balance, 'only the wallet leg joins the balance');

        // ── row 1: the WALLET leg — composition of the whole order
        $deposit = WalletTransaction::query()->where('order_id', $order->id)
            ->where('type', WalletTransaction::TYPE_DEPOSIT)->first();

        $this->assertNotNull($deposit);
        $this->assertSame(200000, (int) $deposit->amount);
        $this->assertStringContainsString('پرداخت ترکیبی: سهم کیف‌پولی مشتری '.Fmt::money(200000).' به کیف پول شما واریز شد', (string) $deposit->description);
        $this->assertStringContainsString('سهم آنلاین پس از کسر کمیسیون، '.Fmt::money(70000).' به شبا IR…'.Banking::shebaTail($sheba).' از طریق آسان‌پرداخت واریز شد', (string) $deposit->description);
        $this->assertLessThanOrEqual(255, mb_strlen((string) $deposit->description));

        // ── row 2: the BANK leg — the تسهیم receipt (never joins the balance)
        $split = WalletTransaction::query()->where('order_id', $order->id)
            ->where('type', WalletTransaction::TYPE_SPLIT)->first();

        $this->assertNotNull($split);
        $this->assertSame(70000, (int) $split->amount);
        $this->assertSame(30000, (int) $split->commission, 'the online leg carried the full commission');
        $this->assertStringContainsString('سهم آنلاین از سفارش #', (string) $split->description);
        $this->assertStringContainsString('تسهیم پس از کسر کمیسیون '.Fmt::money(30000).' از طریق آسان‌پرداخت به شبا IR…'.Banking::shebaTail($sheba).' واریز شد', (string) $split->description);
        $this->assertStringContainsString('این مبلغ وارد موجودی کیف پول نمی‌شود', (string) $split->description);
        $this->assertLessThanOrEqual(255, mb_strlen((string) $split->description));

        // idempotency: the retried finalize is a no-op (already paid → false)
        // and must never duplicate either leg
        $this->assertFalse($order->finalizePaid('DESC-RECEIPT-1'));
        $this->assertSame(2, WalletTransaction::query()->where('order_id', $order->id)->count());
        $this->assertSame(200000, (int) $wallet->refresh()->balance);
    }

    /* ═════ 4 — wallet top-up: Persian gateway label + tracking code ═════ */

    public function test_seller_wallet_topup_description_uses_gateway_label(): void
    {
        $a = $this->createShopFixture();
        $wallet = Wallet::ensureForSeller($a['seller']->id);

        $deposit = WalletDeposit::query()->create([
            'seller_id' => $a['seller']->id,
            'wallet_id' => $wallet->id,
            'amount' => 500000,
            'gateway' => 'local',
            'status' => WalletDeposit::STATUS_PENDING,
        ]);

        WalletDepositService::finalizePaid($deposit, 'TRACK-9001');

        $tx = WalletTransaction::query()->where('wallet_id', $wallet->id)->first();

        $this->assertNotNull($tx);
        $this->assertSame(500000, (int) $tx->amount);
        $this->assertStringContainsString('واریز به کیف پول از طریق درگاه آزمایشی (محلی)', (string) $tx->description);
        $this->assertStringContainsString('کد رهگیری TRACK-9001', (string) $tx->description);
    }

    /* ═════ 5 — customer wallet top-up: the same rule ═════ */

    public function test_customer_wallet_topup_description_uses_gateway_label(): void
    {
        $customer = $this->createCustomerFixture();

        $deposit = CustomerWalletDeposit::query()->create([
            'customer_id' => $customer->id,
            'amount' => 250000,
            'gateway' => 'zibal',
            'status' => CustomerWalletDeposit::STATUS_PENDING,
        ]);

        CustomerWalletDepositService::finalizePaid($deposit, 'TRACK-9002');

        $tx = CustomerWalletTransaction::query()
            ->where('customer_id', $customer->id)->first();

        $this->assertNotNull($tx);
        $this->assertStringContainsString('واریز به کیف پول از طریق زیبال', (string) $tx->description);
        $this->assertStringContainsString('کد رهگیری TRACK-9002', (string) $tx->description);
    }

    /* ═════ 6 — approved withdrawal: amount + destination in the text ═════ */

    public function test_approved_withdrawal_description_states_amount_and_card(): void
    {
        $a = $this->createShopFixture();
        $wallet = Wallet::ensureForSeller($a['seller']->id);

        // fund through the admin's manual adjustment, then request a withdrawal
        $this->assertNotNull(WalletService::adminAdjust($wallet, 'deposit', 300000, 'تسویه تستی'));

        $card = '6037990012345678';
        $tx = WalletService::requestWithdrawal($wallet->refresh(), 150000, 'IR062980000000123456789001', $card);

        $this->assertNotNull($tx);
        $this->assertTrue(WalletService::approveWithdrawal($tx, 'پایان هفته واریز شد'));

        $tx->refresh();
        $this->assertStringContainsString('برداشت تأییدشده — '.Fmt::money(150000).' به کارت '.Banking::maskCard($card).' واریز شد', (string) $tx->description);
        $this->assertSame('پایان هفته واریز شد', (string) $tx->admin_note);
    }

    /* ═════ 7 — admin pages: the settlement legs are visible end-to-end ═════ */

    /** A paid split+mixed order (bank leg 70000 + wallet leg 200000) with a super admin. */
    private function paidSplitOrderWithSuperAdmin(): object
    {
        $admin = Admin::create(['name' => 'مدیر آزمون', 'email' => 'desc-admin@local.test', 'password' => 'Adm!n-Test-1405']);
        $admin->forceFill(['is_super' => true])->save();

        $a = $this->createTenPercentShop(['price' => 300000]);
        $this->giveSellerBankCard($a['seller']);
        Setting::set('payment.asanpardakht.split_enabled', '1');

        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $a['product'], 1);
        $this->fundCustomerWallet($customer, 200000);

        $order = $this->makeOrder($customer, gateway: 'asanpardakht', checkout: [
            'shipments' => [['shop_id' => $a['shop']->id, 'carrier_id' => 0, 'carrier_title' => 'حامل تستی', 'cost' => 0]],
            'shipping_cost' => 0,
            'wallet_paid_amount' => 200000,
        ], idempotencyToken: 'tok-desc-admin');

        $order->forceFill(['split_payment' => true])->save();
        $this->assertTrue($order->finalizePaid('DESC-RECEIPT-ADMIN'));

        return (object) ['admin' => $admin, 'order' => $order, 'shop' => $a['shop']];
    }

    public function test_admin_settlements_page_renders_both_settlement_legs(): void
    {
        $fixture = $this->paidSplitOrderWithSuperAdmin();

        $html = Livewire::actingAs($fixture->admin, 'admin')
            ->test(SettlementsPage::class)
            ->html();

        // the two new legs of the settlement table + the totals
        $this->assertStringContainsString('به کارت (تسهیم)', $html);
        $this->assertStringContainsString('به کیف پول', $html);
        $this->assertStringContainsString(Fmt::money(70000), $html, 'the bank leg of the mixed split order');
        $this->assertStringContainsString(Fmt::money(200000), $html, 'the wallet leg of the mixed split order');
    }

    public function test_admin_finance_ledger_shows_split_rows_with_full_description(): void
    {
        $fixture = $this->paidSplitOrderWithSuperAdmin();

        $html = Livewire::actingAs($fixture->admin, 'admin')
            ->withQueryParams(['typeFilter' => 'split'])
            ->test(FinancePage::class)
            ->html();

        // the تسهیم receipt row surfaces with its type label and destination
        $this->assertStringContainsString('تسهیم به کارت', $html);
        $this->assertStringContainsString('شبا IR…', $html);
        $this->assertStringContainsString('وارد موجودی کیف پول نمی‌شود', $html);
    }
}
