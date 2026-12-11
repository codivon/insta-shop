<?php

/*
 * InstaShop v0.42.0 — checkout concurrency verification.
 *
 * Simulates the EXACT scenario the client asked about: «وقتی از محصول ۱ عدد
 * باقی مانده و دو نفر همزمان روی پرداخت کلیک می‌کنند» — two REAL parallel
 * PHP processes with a microsecond barrier, plus sequential assertions for
 * the double-submit idempotency and the reservation release paths.
 *
 * Run:  php scripts/verify-checkout-race.php   (safe on a dev database only;
 * creates throwaway fixtures with 099900000xx phones and never touches real
 * orders — delete the fixtures at the end by removing the customers).
 */

use App\Models\Cart;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$pass = 0;
$fail = 0;

/* clear result files of any earlier run — the globs below must only read THIS run */
array_map('unlink', glob(sys_get_temp_dir().'/race1-*.txt') ?: []);
array_map('unlink', glob(sys_get_temp_dir().'/race2-*.txt') ?: []);
array_map('unlink', glob(sys_get_temp_dir().'/race-go.txt') ?: []);

function check(string $label, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? '  PASS ' : '  FAIL ').$label.($detail !== '' && ! $ok ? " — {$detail}" : '').PHP_EOL;
}

/* ── fresh fixtures (isolated phones so re-runs stay clean) ── */
$stamp = (string) time();

$shopId = (int) DB::table('shops')->value('id');
$customerA = Customer::updateOrCreate(['phone' => '09990000001'], ['full_name' => 'Race A', 'status' => 'active']);
$customerB = Customer::updateOrCreate(['phone' => '09990000002'], ['full_name' => 'Race B', 'status' => 'active']);

// clean leftovers of any earlier crashed run (orders/carts of the fixtures)
foreach ([$customerA, $customerB] as $c) {
    Order::query()
        ->where('customer_id', $c->id)
        ->where(fn ($q) => $q
            ->where('receipt_ref', 'like', 'race-%')
            ->orWhereHas('items', fn ($q) => $q->where('product_name', 'like', 'تست همزمانی %')))
        ->delete();
    Cart::where('customer_id', $c->id)->get()->each->delete();
}

$product = Product::create([
    'shop_id' => $shopId,
    'name' => 'تست همزمانی '.$stamp,
    'status' => 'published',
    'type' => 'physical',
    'price' => 100000,
    'stock' => 1,
    'weight' => 0,
]);

foreach ([$customerA, $customerB] as $c) {
    $cart = Cart::ensureForVisitor($c);
    $cart->items()->create(['product_id' => $product->id, 'variant_id' => 0, 'quantity' => 1]);
}

echo "fixture: product#{$product->id} stock=1, customers A=#{$customerA->id} B=#{$customerB->id}\n\n";

/* ── RACE 1: double-click «پرداخت» — same idempotency token, two processes ── */
$token = 'race-token-'.$stamp;
$go = microtime(true) + 1.5;
file_put_contents(sys_get_temp_dir().'/race-go.txt', (string) $go);

$script = <<<'PHP'
<?php
require '/home/z/insta-shop/vendor/autoload.php';
$app = require '/home/z/insta-shop/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

[$customerId, $token, $productId] = [$argv[1], $argv[2], $argv[3]];
$go = (float) file_get_contents(sys_get_temp_dir().'/race-go.txt');
while (microtime(true) < $go) { usleep(200); }

$customer = App\Models\Customer::find($customerId);
$created = false;
$order = null;
$err = null;
try {
    $order = App\Models\Order::createFromCart($customer, [
        'receiver_name' => 'Race', 'delivery_phone' => '09990000001',
        'delivery_address' => 'teh', 'postal_code' => null,
    ], 'local', [], $token, $created);
} catch (Throwable $e) {
    $err = get_class($e).': '.$e->getMessage();
}

file_put_contents(sys_get_temp_dir().'/race1-'.getmypid().'.txt', json_encode([
    'order_id' => $order?->id, 'created' => $created, 'err' => $err,
    'token_orders' => App\Models\Order::where('idempotency_token', $token)->count(),
]));
PHP;

file_put_contents(sys_get_temp_dir().'/race-worker.php', $script);

$p1 = popen('/home/z/.local/bin/php '.sys_get_temp_dir().'/race-worker.php '.escapeshellarg((string) $customerA->id).' '.escapeshellarg($token).' '.escapeshellarg((string) $product->id).' 2>/dev/null', 'r');
$p2 = popen('/home/z/.local/bin/php '.sys_get_temp_dir().'/race-worker.php '.escapeshellarg((string) $customerB->id).' '.escapeshellarg($token).' '.escapeshellarg((string) $product->id).' 2>/dev/null', 'r');
pclose($p1);
pclose($p2);

usleep(300000);

$results = array_map(fn ($f) => json_decode((string) file_get_contents($f), true), glob(sys_get_temp_dir().'/race1-*.txt'));
$orderIds = array_unique(array_filter(array_column($results, 'order_id')));
$createdCount = count(array_filter(array_column($results, 'created')));

echo "RACE 1 — double-click pay (same token, two parallel processes):\n";
check('exactly ONE order created', count($orderIds) === 1, 'got orders: '.implode(',', $orderIds));
check('exactly ONE process reports «created»', $createdCount === 1, 'created flags: '.json_encode(array_column($results, 'created')));

$doubleClickOrder = Order::find((int) reset($orderIds));
check('order exists + pending', $doubleClickOrder && $doubleClickOrder->status === 'pending');

/* ── RACE 2: the real stock war — two buyers, stock=1, simultaneous reserve ── */
foreach (glob(sys_get_temp_dir().'/race1-*.txt') as $f) {
    unlink($f);
}

$createdB = false;
$orderB = Order::createFromCart($customerB, [
    'receiver_name' => 'Race B', 'delivery_phone' => '09990000002',
    'delivery_address' => 'teh', 'postal_code' => null,
], 'local', [], 'race-token-b-'.$stamp, $createdB);

check('two pending orders on the same single-unit product', $doubleClickOrder && $orderB && $doubleClickOrder->id !== $orderB->id, 'orders: '.($doubleClickOrder?->id ?? 'null').'/'.($orderB?->id ?? 'null'));

$go2 = microtime(true) + 1.5;
file_put_contents(sys_get_temp_dir().'/race-go.txt', (string) $go2);

$worker2 = <<<'PHP'
<?php
require '/home/z/insta-shop/vendor/autoload.php';
$app = require '/home/z/insta-shop/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$orderId = (int) $argv[1];
$go = (float) file_get_contents(sys_get_temp_dir().'/race-go.txt');
while (microtime(true) < $go) { usleep(200); }

$order = App\Models\Order::find($orderId);
$out = ['order' => $orderId, 'reserved' => false, 'error' => null];
try {
    $order->reserveStockForPayment();
    $out['reserved'] = true;
} catch (App\Support\Checkout\StockShortageException $e) {
    $out['error'] = $e->getMessage();
} catch (Throwable $e) {
    $out['error'] = get_class($e).': '.$e->getMessage();
}

file_put_contents(sys_get_temp_dir().'/race2-'.getmypid().'.txt', json_encode($out));
PHP;

file_put_contents(sys_get_temp_dir().'/race-worker2.php', $worker2);

$p1 = popen('/home/z/.local/bin/php '.sys_get_temp_dir().'/race-worker2.php '.escapeshellarg((string) $doubleClickOrder->id).' 2>/dev/null', 'r');
$p2 = popen('/home/z/.local/bin/php '.sys_get_temp_dir().'/race-worker2.php '.escapeshellarg((string) $orderB->id).' 2>/dev/null', 'r');
pclose($p1);
pclose($p2);

usleep(300000);

$r2 = array_map(fn ($f) => json_decode((string) file_get_contents($f), true), glob(sys_get_temp_dir().'/race2-*.txt'));
$winners = array_values(array_filter($r2, fn ($r) => $r['reserved']));
$losers = array_values(array_filter($r2, fn ($r) => ! $r['reserved']));

echo "\nRACE 2 — two buyers click pay on the LAST unit (parallel):\n";
check('exactly ONE buyer took the unit', count($winners) === 1, 'results: '.json_encode($r2));
check('the loser got a clear Persian error', count($losers) === 1 && str_contains((string) $losers[0]['error'], 'موجودی'), 'error: '.json_encode(array_column($losers, 'error')));

$product->refresh();
check('stock is 0 — never negative', (int) $product->stock === 0, 'stock='.(int) $product->stock);

/* ── sequential: finalize the winner, release the loser ── */
echo "\nSEQUENTIAL — finalize / release paths:\n";

$loserOrder = Order::find((int) $losers[0]['order']);
$loserOrder->markFailed();
$loserOrder->refresh();
check('loser order → failed', $loserOrder->status === 'failed');
check('loser had no reservation left', $loserOrder->stock_reserved_at === null);

$winnerOrder = Order::find((int) $winners[0]['order']);
$winnerOrder->refresh();
check('winner carries the reservation stamp', $winnerOrder->stock_reserved_at !== null);

$paid = $winnerOrder->finalizePaid('race-receipt');
$winnerOrder->refresh();
check('winner → paid', $paid && $winnerOrder->status === 'paid');
$product->refresh();
check('stock still 0 after finalize (no double decrement)', (int) $product->stock === 0, 'stock='.(int) $product->stock);

/* re-enter finalize (duplicate gateway callback) → idempotent no-op */
$paidAgain = $winnerOrder->finalizePaid('race-receipt-2');
$winnerOrder->refresh();
$product->refresh();
check('duplicate callback is a no-op', ! $paidAgain && $winnerOrder->status === 'paid' && (int) $product->stock === 0);

/* release path: reserve then fail → stock back */
$product->update(['stock' => 1]);
$cartA = Cart::ensureForVisitor($customerA);
$cartA->items()->updateOrCreate(['product_id' => $product->id, 'variant_id' => 0], ['quantity' => 1]);
$created = false;
$orderC = Order::createFromCart($customerA, [
    'receiver_name' => 'Release', 'delivery_phone' => '09990000001',
    'delivery_address' => 'teh', 'postal_code' => null,
], 'local', [], 'race-token-c-'.$stamp, $created);
$orderC->reserveStockForPayment();
$product->refresh();
check('reservation took the unit (stock 0)', (int) $product->stock === 0, 'stock='.(int) $product->stock);
$orderC->markFailed();
$orderC->refresh();
$product->refresh();
check('markFailed released the reservation (stock back to 1)', (int) $product->stock === 1 && $orderC->status === 'failed', 'stock='.(int) $product->stock);

/* ── cleanup fixtures (keep the paid-order evidence out of the demo data) ── */
Cart::where('customer_id', $customerA->id)->orWhere('customer_id', $customerB->id)->get()->each->delete();
$customerA->delete();
$customerB->delete();
$product->delete();

echo "\n═══ RESULT: {$pass} pass / {$fail} fail ═══\n";
exit($fail === 0 ? 0 : 1);
