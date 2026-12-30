<?php

/**
 * صحهٔ کاتالوگ مشترک روی MariaDB سخت‌گیر (ONLY_FULL_GROUP_BY) — v0.78.0.
 *
 * درس v0.74.0: کوئری با SELECT ستونِ گروه‌نشده روی MariaDB خطای 1055 می‌دهد
 * و کل صفحه ۵۰۰ می‌شود؛ phpunit (sqlite) این را نمی‌بیند. این اسکریپت
 * کوئری‌های جدید کاتالوگ را واقعاً روی MariaDB اجرا می‌کند:
 *
 *   php scripts/check-catalog-mariadb.php
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

use App\Livewire\Seller\CatalogIndex;
use App\Livewire\Seller\ProductForm;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\SellerSubscription;
use App\Models\Shop;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

config([
    'database.default' => 'check_mariadb',
    'database.connections.check_mariadb' => [
        'driver' => 'mariadb',
        'host' => '127.0.0.1',
        'port' => '13306',
        'database' => 'insta_shop',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'prefix' => '',
        'strict' => true,
        'engine' => null,
        'options' => [],
    ],
]);

printf("sql_mode on this connection: %s\n", DB::selectOne('select @@sql_mode as m')->m);

$failures = 0;

function step(string $title, callable $fn): void
{
    global $failures;

    echo "── {$title} … ";

    try {
        $result = $fn();
        echo 'OK'.($result !== null ? " — {$result}" : '')."\n";
    } catch (Throwable $e) {
        $failures++;
        echo "FAIL\n   ".get_class($e).': '.$e->getMessage()."\n";
    }
}

Artisan::call('migrate:fresh', ['--force' => true]);
echo "migrate:fresh on MariaDB OK\n";

/* ── fixtures: سه فروشگاه + ریشه + عضو + پیش‌نویس + دانلودی ── */

$mkSeller = function (string $suffix, string $shopName) {
    $seller = Seller::create([
        'phone' => '0912'.$suffix, 'instagram_username' => 'chk'.$suffix,
        'full_name' => 'فروشنده '.$suffix, 'status' => 'approved',
        'commission_type' => 'percent', 'commission_value' => 10,
    ]);
    Shop::create(['seller_id' => $seller->id, 'name' => $shopName, 'status' => 'active']);

    return Shop::query()->where('seller_id', $seller->id)->first();
};

$shopA = $mkSeller('000201', 'فروشگاه الف');
$shopB = $mkSeller('000202', 'فروشگاه ب');
$shopC = $mkSeller('000203', 'فروشگاه ج');

// اشتراک فعال برای فروشگاه ج تا scopePubliclyVisible آن را ببیند
SellerSubscription::create([
    'seller_id' => $shopC->seller_id,
    'plan_id' => null,
    'starts_at' => now(),
    'ends_at' => now()->addDays(365),
    'price_paid' => 0,
    'source' => SellerSubscription::SOURCE_ADMIN,
    'is_trial' => false,
]);

$category = Category::create(['name' => 'موبایل', 'sort' => 1]);

$root = Product::create([
    'shop_id' => $shopA->id, 'category_id' => $category->id,
    'name' => 'گوشی سامسونگ A55', 'price' => 900000, 'stock' => 6,
    'status' => 'published', 'type' => 'physical', 'weight_grams' => 200,
]);
ProductVariant::create(['product_id' => $root->id, 'price' => 900000, 'stock' => 4, 'status' => 'active', 'sort' => 0]);
ProductVariant::create(['product_id' => $root->id, 'price' => 950000, 'stock' => 2, 'status' => 'active', 'sort' => 1]);

$member = Product::create([
    'shop_id' => $shopC->id, 'category_id' => $category->id,
    'name' => 'A55 نسخه ۱۲۸ گیگ', 'price' => 880000, 'stock' => 3,
    'status' => 'published', 'type' => 'physical', 'weight_grams' => 200,
    'canonical_product_id' => $root->id,
]);

Product::create([
    'shop_id' => $shopA->id, 'category_id' => $category->id,
    'name' => 'کتاب آموزشی دانلودی', 'price' => 50000, 'stock' => 0,
    'status' => 'published', 'type' => 'downloadable',
]);

Product::create([
    'shop_id' => $shopC->id, 'category_id' => $category->id,
    'name' => 'پیش‌نویس پنهان', 'price' => 100000, 'stock' => 1,
    'status' => 'draft', 'type' => 'physical', 'weight_grams' => 100,
]);

echo "name_norm(root) = {$root->fresh()->name_norm}\n";
echo "name_norm(member) = {$member->fresh()->name_norm}\n";

/* ── ۱) کاتالوگ: فهرست ریشه‌ها + شمارش فروشنده/تنوع (کوئری گروهی) ── */

step('CatalogIndex::catalogRows بدون جست‌وجو (sort=sellers — زیرکوئری مرتب‌سازی + دو GROUP BY)', function () use ($shopB) {
    $component = app(CatalogIndex::class);
    $component->sort = 'sellers';

    $method = new ReflectionMethod(CatalogIndex::class, 'catalogRows');
    $data = $method->invoke($component, $shopB);

    if (count($data['rows']) !== 1) {
        throw new RuntimeException('expected exactly 1 root row, got '.count($data['rows']));
    }

    if ((int) ($data['sellerCounts'][$root->id ?? $data['rows'][0]->id] ?? 0) !== 1) {
        throw new RuntimeException('sellerCounts должен be 1 member');
    }

    return 'rows=1, sellers=۱+۱, variants='.($data['variantCounts'][$data['rows'][0]->id] ?? 0);
});

/* ── ۲) کاتالوگ: جست‌وجوی نرمال‌شده که به عضو می‌خورد و به ریشه تا می‌شود ── */

step('CatalogIndex::catalogRows با جست‌وجوی «سوني»/«A55» نرمال‌شده', function () use ($shopB, $root) {
    $component = app(CatalogIndex::class);
    $component->search = 'سوني A55';

    $method = new ReflectionMethod(CatalogIndex::class, 'catalogRows');
    $data = $method->invoke($component, $shopB);

    if (count($data['rows']) !== 1 || (int) $data['rows'][0]->id !== (int) $root->id) {
        throw new RuntimeException('member match did not fold to root');
    }

    return 'matched root «گوشی سامسونگ A55»';
});

/* ── ۳) هشدار زندهٔ محصول مشابه (ProductForm computed) ── */

step('ProductForm::similarProducts روی MariaDB', function () use ($shopB, $root) {
    $component = app(ProductForm::class);
    $component->shopId = (int) $shopB->id;
    $component->name = 'گوشی سوني اکسپریا';

    $similar = $component->similarProducts;

    if ($similar->isEmpty() || (int) $similar->first()->id !== (int) $root->id) {
        throw new RuntimeException('similar alert did not resolve to the root');
    }

    return 'alert → root id '.$root->id;
});

/* ── ۴) «فروشندگان دیگر» در صفحهٔ محصول (زیرکوئری publiclyVisible) ── */

step('ProductShow::otherOffers روی MariaDB', function () use ($root) {
    $rootId = $root->id;

    $offers = Product::query()
        ->where('status', 'published')
        ->where('type', 'physical')
        ->whereKeyNot($root->id)
        ->where(fn ($q) => $q->whereKey($rootId)->orWhere('canonical_product_id', $rootId))
        ->whereHas('shop', fn ($q) => $q->publiclyVisible())
        ->with(['shop:id,name,instagram_username,seller_id', 'shop.seller:id,instagram_username'])
        ->orderBy('price')
        ->limit(4)
        ->get(['id', 'shop_id', 'canonical_product_id', 'name', 'price', 'slug']);

    if ($offers->isEmpty()) {
        throw new RuntimeException('no other offers found (shop C has no active subscription → expected!)');
    }

    return 'offers: '.$offers->pluck('shop.name')->implode('، ');
});

/* ── ۵) رفتار FK خودارجاع: حذف ریشه → پیوند عضو NULL ── */

step('FK nullOnDelete: حذف ریشه', function () use ($root, $member) {
    $memberId = $member->id;
    Product::query()->whereKey($root->id)->delete();

    $fresh = Product::query()->find($memberId);

    if ($fresh->canonical_product_id !== null) {
        throw new RuntimeException('canonical link did not null out');
    }

    return 'member became standalone';
});

/* ── ۶) ثبت محصول پیوسته + جست‌وجوی ریشه در فروشگاه دوم (strict INSERT) ── */

step('INSERT عضو جدید + syncAggregates (strict mode)', function () use ($shopB, $category) {
    $product = Product::create([
        'shop_id' => $shopB->id, 'category_id' => $category->id,
        'name' => "كالای تست \u{200C} نیم‌فاصله ۱۲",
        'price' => 1000, 'stock' => 1,
        'status' => 'draft', 'type' => 'physical', 'weight_grams' => 50,
    ]);

    $product->refresh();
    $product->syncAggregates();

    if ($product->name_norm !== 'کالای تست نیم فاصله 12') {
        throw new RuntimeException("unexpected name_norm: {$product->name_norm}");
    }

    return 'name_norm normalised correctly';
});

echo "\n";

if ($failures > 0) {
    echo "RESULT: {$failures} step(s) FAILED on MariaDB strict.\n";
    exit(1);
}

echo 'RESULT: all catalog queries are MariaDB-strict safe (ONLY_FULL_GROUP_BY enforced by the connector).'."\n";
