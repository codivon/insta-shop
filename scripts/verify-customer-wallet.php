<?php

/*
 * Mallona v0.70.0 — customer wallet / bank card / mixed-payment settlement
 * verification (W1–W6).
 *
 * Owner's worked example (خیلی مهم — the mixed payment + تسهیم riddle):
 *   order 5,000,000 — 2,000,000 from the customer wallet, 3,000,000
 *   online, 10% commission → seller must receive 4,500,000 total and the
 *   platform keeps 500,000. The 2M wallet part CANNOT ride تسهیم (it never
 *   entered the gateway) — the engine settles it as:
 *     • gateway split (تسهیم)  → seller share of the ONLINE part =
 *       3,000,000 − 500,000 = 2,500,000 (commission stays in the platform
 *       merchant account);
 *     • SELLER WALLET (internal) → the wallet part = 2,000,000;
 *     • total to the seller = 4,500,000 ✓ — commission 500,000 ✓;
 *     • everything lands in orders.commissions (the reports snapshot).
 *
 * Proven on a THROWAWAY sqlite database (created + migrated + deleted):
 *  ① one-card rule (W1)              → the second insert violates the unique index
 *  ② full-wallet order (W4)          → wallet debited, order finalized in-place,
 *                                      seller credited 4.5M (10% commission), cart emptied
 *  ③ purchase guard                  → a 100%-wallet order never reaches a gateway
 *  ④ mixed order (W4)                → wallet_paid_amount frozen = 2M, balance 3M
 *  ⑤ markFailed refund (W2)          → failed online payment returns the 2M to the wallet
 *  ⑥ تسهیم plan on a mixed order(W5) → shares = 2.5M, walletSlices = {2M wallet, 3M online}
 *  ⑦ mixed settlement (W5)           → split order credits the seller wallet 2M +
 *                                      snapshot wallet_paid_share/online_split_amount 2.5M
 *                                      (seller total = 2M + 2.5M = 4.5M, commission 500K)
 *  ⑧ slice cancel refund (W2/W6)     → cancelShopSlice pays the slice total back
 *                                      INTO the customer wallet (idempotent)
 *  ⑨ withdrawals (W2)                → reserve/approve/reject + adminAdjust guards
 *  ⑩ reports snapshot                → commissions json carries the mixed breakdown
 *
 * Run:  php scripts/verify-customer-wallet.php   (creates its own DB, cleans up)
 */

use App\Models\BankCard;
use App\Models\Cart;
use App\Models\Customer;
use App\Models\CustomerBankCard;
use App\Models\CustomerWallet;
use App\Models\CustomerWalletTransaction;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Support\Fmt;
use App\Support\Payments\PaymentService;
use App\Support\Payments\SplitPlan;
use App\Support\Wallet\CustomerWalletService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$pass = 0;
$fail = 0;

function check(string $label, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? '  PASS ' : '  FAIL ').$label.($detail !== '' && ! $ok ? " — {$detail}" : '').PHP_EOL;
}

/*
 * A THROWAWAY sqlite database — the real dev DB is never touched. All
 * fixtures live inside this file and the file is deleted at the end.
 */
$dbFile = database_path('verify-customer-wallet-'.getmypid().'.sqlite');

@unlink($dbFile);
touch($dbFile);

config()->set('database.connections.sqlite.database', $dbFile);
DB::purge('sqlite');
DB::reconnect('sqlite');

$artisan = fn (string ...$args) => Artisan::call('migrate', ['--force' => true, '--path' => 'database/migrations']);
$artisan();

/*
 * Fixture: seller with 10% percent commission + shop + one 5,000,000-toman
 * product (the owner's example amount) + a customer wallet with enough
 * balance for every scenario.
 */
$seq = 0;
// 11-digit local mobiles (09 + 9 digits) — the payping split destination
// regex (Phone::toLocal → ^09\d{9}$) refuses anything else.
$phone = fn (string $prefix) => $prefix.str_pad((string) ($seq++ % 10000000), 7, '0', STR_PAD_LEFT);

$seller = Seller::create([
    'phone' => $phone('0912'),
    'instagram_username' => 'walletfix'.$seq,
    'full_name' => 'فروشنده تستی',
    'status' => 'approved',
    'commission_type' => 'percent',
    'commission_value' => 10,
]);

$shop = Shop::create(['seller_id' => $seller->id, 'name' => 'فروشگاه تستی', 'status' => 'active']);

$product = Product::create([
    'shop_id' => $shop->id,
    'name' => 'کالای ۵ میلیونی',
    'status' => 'published',
    'type' => Product::TYPE_PHYSICAL,
    'price' => 5_000_000,
    'stock' => 10,
    'weight_grams' => 0,
]);

$customer = Customer::create([
    'phone' => $phone('0935'),
    'full_name' => 'مشتری تستی',
    'status' => 'active',
]);

$wallet = CustomerWallet::ensureForCustomer($customer->id);
$wallet->forceFill(['balance' => 20_000_000])->save();

$sellerWallet = Wallet::ensureForSeller($seller->id);

$delivery = [
    'receiver_name' => 'مشتری تستی',
    'delivery_phone' => $customer->phone,
    'delivery_address' => 'تهران، خیابان تست',
    'postal_code' => '1234567890',
];

$makeOrder = function (int $walletPaid, ?string $token = 'tok-verify') use ($customer, $delivery): Order {
    $cart = Cart::ensureForCustomer($customer);
    $cart->items()->updateOrCreate(
        ['product_id' => Product::query()->where('price', 5_000_000)->first()->id, 'variant_id' => 0],
        ['quantity' => 1],
    );

    $order = Order::createFromCart($customer, $delivery, 'payping', [
        'shipments' => [],
        'shipping_cost' => 0,
        'wallet_paid_amount' => $walletPaid,
    ], $token, $created);

    return $order;
};

echo '──────────────────────────────────────────────────'.PHP_EOL;
echo ' v0.70.0 — customer wallet + mixed payment verification'.PHP_EOL;
echo '──────────────────────────────────────────────────'.PHP_EOL;

/* ── ① ONE-CARD RULE (W1) ─────────────────────────────────────── */
echo '① کارت بانکی — فقط یک کارت (W1)'.PHP_EOL;

$cardOk = CustomerBankCard::query()->create([
    'customer_id' => $customer->id,
    'holder_name' => 'مشتری تستی',
    'card_number' => '6037691212345678',
    'sheba' => 'IR120570028180030494887101',
]);

$secondCardBlocked = false;

try {
    CustomerBankCard::query()->create([
        'customer_id' => $customer->id,
        'holder_name' => 'مشتری تستی',
        'card_number' => '6037691287654321',
        'sheba' => 'IR520570028180030494887102',
    ]);
} catch (UniqueConstraintViolationException) {
    $secondCardBlocked = true;
}

check('one card per customer — the second insert is refused', $secondCardBlocked);
check('the single card persisted', CustomerBankCard::query()->where('customer_id', $customer->id)->count() === 1);

/* ── ② FULL-WALLET ORDER (W4) ─────────────────────────────────── */
echo '② سفارش پرداخت کامل از کیف پول (W4)'.PHP_EOL;

$orderA = $makeOrder(5_000_000, 'tok-verify-a');

check('order total = 5,000,000', (int) $orderA->total_amount === 5_000_000, Fmt::money((int) $orderA->total_amount));
check('wallet_paid_amount frozen = 5,000,000', (int) $orderA->wallet_paid_amount === 5_000_000, Fmt::money((int) $orderA->wallet_paid_amount));
check('customer wallet debited to 15,000,000', (int) $wallet->refresh()->balance === 15_000_000, Fmt::money((int) $wallet->balance));

$purchaseTx = CustomerWalletTransaction::query()
    ->where('customer_wallet_id', $wallet->id)
    ->where('order_id', $orderA->id)
    ->where('type', CustomerWalletTransaction::TYPE_PURCHASE)
    ->first();

check('a purchase ledger row exists (−5,000,000)', $purchaseTx !== null && (int) $purchaseTx->amount === 5_000_000);

$paidA = $orderA->finalizePaid('WALLET-TEST-A');

check('full-wallet order finalized in-place (no gateway)', $paidA && $orderA->refresh()->status === 'paid');
check('cart emptied after finalize', $customer->cart()->first()->items()->count() === 0);

/*
 * Standard (non-split) settlement: the seller receives the FULL payout —
 * goodsNet 5M − commission 500K = 4,500,000 — regardless of HOW the
 * customer paid (wallet money is internal ledger money).
 */
check('seller wallet credited 4,500,000 (payout = 5M − 10%)', (int) $sellerWallet->refresh()->balance === 4_500_000, Fmt::money((int) $sellerWallet->balance));

$snapshotA = collect((array) $orderA->commissions)->first();
check('settlement snapshot payout = 4,500,000', (int) ($snapshotA['payout'] ?? 0) === 4_500_000);
check('snapshot commission = 500,000', (int) ($snapshotA['commission_amount'] ?? 0) === 500_000);

/* ── ③ PURCHASE GUARD ─────────────────────────────────────────── */
echo '③ گارد درگاه برای سفارش ۱۰۰٪ کیف‌پولی'.PHP_EOL;

$guardBlocked = false;
$guardMessage = '';

try {
    PaymentService::purchase($orderA);
} catch (RuntimeException $e) {
    $guardBlocked = str_contains($e->getMessage(), 'کیف پول');
    $guardMessage = $e->getMessage();
}

check('a 100%-wallet order never reaches a gateway', $guardBlocked, $guardMessage);

/* ── ④ MIXED ORDER (W4) — the owner's example ─────────────────── */
echo '④ سفارش ترکیبی ۲M کیف پول + ۳M آنلاین (W4)'.PHP_EOL;

$orderB = $makeOrder(2_000_000, 'tok-verify-b');

check('wallet_paid_amount = 2,000,000', (int) $orderB->wallet_paid_amount === 2_000_000, Fmt::money((int) $orderB->wallet_paid_amount));
check('customer wallet debited 2M → 13,000,000', (int) $wallet->refresh()->balance === 13_000_000, Fmt::money((int) $wallet->balance));
check('PaymentService::onlineAmount = 3,000,000', PaymentService::onlineAmount($orderB) === 3_000_000, Fmt::money(PaymentService::onlineAmount($orderB)));

/* ── ⑤ markFailed refund (W2) ─────────────────────────────────── */
echo '⑤ بازگشت وجه با شکست پرداخت آنلاین (W2)'.PHP_EOL;

$failedOk = $orderB->markFailed();

check('failed order refunds the wallet part → 15,000,000', $failedOk && (int) $wallet->refresh()->balance === 15_000_000, Fmt::money((int) $wallet->balance));

$refundTx = CustomerWalletTransaction::query()
    ->where('customer_wallet_id', $wallet->id)
    ->where('order_id', $orderB->id)
    ->where('type', CustomerWalletTransaction::TYPE_REFUND)
    ->first();

check('refund ledger row exists (+2,000,000)', $refundTx !== null && (int) $refundTx->amount === 2_000_000);

$failedOk2 = $orderB->markFailed();
check('refund is IDEMPOTENT (a second markFailed does not double-credit)', $failedOk2 === false && (int) $wallet->refresh()->balance === 15_000_000, Fmt::money((int) $wallet->balance));

/* ── ⑥ تسهیم plan on a mixed order (W5) ───────────────────────── */
echo '⑥ پلن تسهیم روی سفارش ترکیبی (W5)'.PHP_EOL;

// split must be ON for payping + the seller needs a registered card (the
// payping destination = the seller's login mobile in local 09xx form)
Setting::set('payment.payping.split_enabled', '1');

BankCard::query()->create([
    'seller_id' => $seller->id,
    'full_name' => 'فروشنده تستی',
    'card_number' => '6037691212349999',
    'sheba' => 'IR300570028180030494887103',
    'is_default' => true,
]);

$splitPlan = SplitPlan::forOrder($orderB->setRelation('status', 'pending')->forceFill(['status' => 'pending']), 'payping');

check('split plan built for payping', $splitPlan !== null);

$share = $splitPlan['shares'][0] ?? null;
check('gateway split share (تسهیم) = 2,500,000 = 3M آنلاین − 500K کمیسیون', (int) ($share['amount'] ?? 0) === 2_500_000, Fmt::money((int) ($share['amount'] ?? 0)));
check('the share carries wallet_share = 2,000,000', (int) ($share['wallet_share'] ?? 0) === 2_000_000, Fmt::money((int) ($share['wallet_share'] ?? 0)));
check('the share carries online_share = 3,000,000', (int) ($share['online_share'] ?? 0) === 3_000_000, Fmt::money((int) ($share['online_share'] ?? 0)));

$allocation = SplitPlan::walletSlices($orderB);
check('walletSlices: wallet 2M / online 3M for the shop', ($allocation[$shop->id]['wallet'] ?? 0) === 2_000_000 && ($allocation[$shop->id]['online'] ?? 0) === 3_000_000);

/* ── ⑦ mixed settlement on a SPLIT order (W5) ─────────────────── */
echo '⑦ تسویهٔ سفارش ترکیبیِ تسهیم‌شده (W5 — مثال مالک)'.PHP_EOL;

$sellerBalanceBefore = (int) $sellerWallet->refresh()->balance;

$orderC = $makeOrder(2_000_000, 'tok-verify-c');

check('order C wallet part frozen = 2M', (int) $orderC->wallet_paid_amount === 2_000_000, Fmt::money((int) $orderC->wallet_paid_amount));

// simulate the gateway having carried the split purchase (the flag is set
// inside PaymentService::startPurchase at real purchase time)
$orderC->forceFill(['split_payment' => true])->save();
$orderC->finalizePaid('SPLIT-MIXED-TEST-C');

$walletCredit = (int) $sellerWallet->refresh()->balance - $sellerBalanceBefore;

check('seller wallet credited the WALLET part = 2,000,000', $walletCredit === 2_000_000, Fmt::money($walletCredit));

$sellerDepositTx = WalletTransaction::query()
    ->where('wallet_id', $sellerWallet->id)
    ->where('order_id', $orderC->id)
    ->where('type', WalletTransaction::TYPE_DEPOSIT)
    ->first();

check('seller ledger row describes the mixed settlement', $sellerDepositTx !== null && str_contains((string) $sellerDepositTx->description, 'کیف‌پولی مشتری'));

$snapshotC = collect((array) $orderC->refresh()->commissions)->first();
check('snapshot wallet_paid_share = 2,000,000', (int) ($snapshotC['wallet_paid_share'] ?? 0) === 2_000_000);
check('snapshot online_split_amount = 2,500,000', (int) ($snapshotC['online_split_amount'] ?? 0) === 2_500_000);
check('snapshot seller_wallet_credit = 2,000,000', (int) ($snapshotC['seller_wallet_credit'] ?? 0) === 2_000_000);
check('snapshot payout = 4,500,000 (سهم کل فروشنده)', (int) ($snapshotC['payout'] ?? 0) === 4_500_000);
check('snapshot commission = 500,000 (کمیسیون کامل)', (int) ($snapshotC['commission_amount'] ?? 0) === 500_000);

/*
 * THE OWNER'S EQUATION:
 *   seller total = wallet credit (2M) + gateway تسهیم share (2.5M) = 4.5M
 *   platform commission = 500K
 */
$sellerTotal = $walletCredit + (int) ($snapshotC['online_split_amount'] ?? 0);
check('SELLER TOTAL = 4,500,000 (2M wallet + 2.5M تسهیم) — مثال مالک', $sellerTotal === 4_500_000, Fmt::money($sellerTotal));

/* ── ⑧ slice cancel → customer wallet refund (W2/W6) ──────────── */
echo '⑧ لغو سهم فروشگاه → بازگشت وجه به کیف پول مشتری (W2)'.PHP_EOL;

$balanceBeforeCancel = (int) $wallet->refresh()->balance;

$cancelOk = $orderC->cancelShopSlice($shop->id, 'تست لغو', 'admin');

check('slice canceled', $cancelOk);
check('customer wallet credited the slice total (+5,000,000)', (int) $wallet->refresh()->balance === $balanceBeforeCancel + 5_000_000, Fmt::money((int) $wallet->balance));

$cancelRefundTx = CustomerWalletTransaction::query()
    ->where('customer_wallet_id', $wallet->id)
    ->where('order_id', $orderC->id)
    ->where('type', CustomerWalletTransaction::TYPE_REFUND)
    ->where('meta->shop_id', $shop->id)
    ->first();

check('slice refund ledger row exists with meta.shop_id', $cancelRefundTx !== null);

$cancelAgain = $orderC->cancelShopSlice($shop->id, 'تست لغو تکراری', 'admin');
check('slice refund is IDEMPOTENT (re-cancel never double-credits)', $cancelAgain === false && (int) $wallet->refresh()->balance === $balanceBeforeCancel + 5_000_000, Fmt::money((int) $wallet->balance));

/* ── ⑨ withdrawals + admin adjust (W2) ────────────────────────── */
echo '⑨ برداشت و تنظیم دستی (W2)'.PHP_EOL;

$balanceBeforeW = (int) $wallet->refresh()->balance;

$wd1 = CustomerWalletService::requestWithdrawal($wallet, 50_000, $cardOk);
check('withdrawal request reserves the balance (pending)', $wd1 !== null && $wd1->status === CustomerWalletTransaction::STATUS_PENDING && (int) $wallet->refresh()->balance === $balanceBeforeW - 50_000);

$overDraft = CustomerWalletService::requestWithdrawal($wallet, 999_999_999, $cardOk);
check('an over-balance withdrawal is refused (null)', $overDraft === null);

$approved = CustomerWalletService::approveWithdrawal($wd1, 'پرداخت شد');
check('admin approval finalizes the withdrawal', $approved && $wd1->refresh()->status === CustomerWalletTransaction::STATUS_DONE);

$wd2 = CustomerWalletService::requestWithdrawal($wallet, 80_000, $cardOk);
$rejected = CustomerWalletService::rejectWithdrawal($wd2, 'کارت اشتباه');
check('a rejected withdrawal returns the reserved balance', $rejected && (int) $wallet->refresh()->balance === $balanceBeforeW - 50_000, Fmt::money((int) $wallet->balance));

$adjustOk = CustomerWalletService::adminAdjust($wallet, 'deposit', 100_000, 'هدیهٔ مدیر');
check('admin manual deposit credits the wallet', $adjustOk !== null && (int) $wallet->refresh()->balance === $balanceBeforeW - 50_000 + 100_000);

$adjustRefused = CustomerWalletService::adminAdjust($wallet, 'withdraw', 999_999_999, 'سرکیسه');
check('a manual withdraw beyond the balance is refused (ledger never negative)', $adjustRefused === null);

/* ── ⑩ the reports snapshot ───────────────────────────────────── */
echo '⑩ ثبت در گزارش‌ها (orders.commissions)'.PHP_EOL;

$allSnapshots = Order::query()->whereIn('id', [$orderA->id, $orderC->id])->get()
    ->map(fn (Order $o) => collect((array) $o->commissions)->first());

$walletReported = $allSnapshots->contains(fn ($row) => (int) ($row['wallet_paid_share'] ?? 0) > 0);
$commissionReported = $allSnapshots->every(fn ($row) => (int) ($row['commission_amount'] ?? 0) === 500_000);

check('every settlement snapshot carries the commission (500K)', $commissionReported);
check('the mixed order snapshot carries the wallet breakdown (گزارش‌ها)', $walletReported);

/* ── cleanup: drop the throwaway database ─────────────────────── */
DB::disconnect('sqlite');
@unlink($dbFile);

echo '──────────────────────────────────────────────────'.PHP_EOL;
echo ($fail === 0
    ? " ✓ ALL CHECKS PASSED — {$pass}/".($pass + $fail)
    : " ✗ {$fail} CHECK(S) FAILED — {$pass} passed").PHP_EOL;
echo '──────────────────────────────────────────────────'.PHP_EOL;

exit($fail === 0 ? 0 : 1);
