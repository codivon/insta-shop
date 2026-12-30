<?php

use App\Models\Product;
use App\Support\Database\Concerns\DefensiveMigration;
use App\Support\FaNorm;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * کاتالوگ مشترک محصولات (v0.78.0) — جلوگیری از محصول تکراری.
 *
 * مدل: «کالای ریشه + فروشندگان پیوسته» (هر فروشنده ردیف محصول خودش را
 * دارد؛ عضو با canonical_product_id به ریشهٔ کاتالوگ گره می‌خورد):
 *
 *  - products.canonical_product_id  → خودارجاع به کالای ریشه (NULL = ریشه).
 *    حذف ریشه → لینک اعضا NULL می‌شود و هر عضو محصولِ مستقل خودش می‌ماند.
 *  - products.name_norm             → عنوان نرمال‌شده (ی/ک عربی→فارسی،
 *    نیم‌فاصله→فاصله، ارقام فارسی/عربی→لاتین، حروف کوچک، بدون نشانه‌ها)
 *    برای جست‌وجوی نرمال و «بررسی زندهٔ محصول مشابه».
 *  - sellers.catalog_hint_dismissed_at → تیک «دیگر نمایش نده» مودالِ
 *    راهنمای کاتالوگ در صفحهٔ افزودن محصول.
 */
return new class extends Migration
{
    use DefensiveMigration;

    public function up(): void
    {
        self::columnIfMissing('products', 'canonical_product_id',
            fn (Blueprint $table) => $table->foreignId('canonical_product_id')->nullable()->after('shop_id'));

        self::columnIfMissing('products', 'name_norm',
            fn (Blueprint $table) => $table->string('name_norm', 300)->nullable()->after('name'));

        self::indexIfMissing('products', 'products_canonical_product_id_index',
            fn (Blueprint $table) => $table->index(['canonical_product_id']));

        self::indexIfMissing('products', 'products_name_norm_index',
            fn (Blueprint $table) => $table->index(['name_norm']));

        self::foreignKeyIfMissing('products', 'canonical_product_id', 'products', 'id',
            'products_canonical_product_id_foreign', 'null');

        self::columnIfMissing('sellers', 'catalog_hint_dismissed_at',
            fn (Blueprint $table) => $table->timestamp('catalog_hint_dismissed_at')->nullable()->after('status'));

        /* backfill نرمال‌سازی عنوان‌های موجود — یک‌جا و بی‌صدا */
        Product::query()->select(['id', 'name'])
            ->whereNull('name_norm')
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    Product::query()->whereKey($row->id)
                        ->update(['name_norm' => FaNorm::normalize($row->name)]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $sm = Schema::getConnection();
            try {
                $table->dropForeign('products_canonical_product_id_foreign');
            } catch (Throwable) {
                // sqlite در رفرش‌های تست FK جداگانه ندارد — نادیده
            }
        });

        Schema::table('products', function (Blueprint $table): void {
            foreach (['name_norm', 'canonical_product_id'] as $column) {
                if (Schema::hasColumn('products', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('sellers', function (Blueprint $table): void {
            if (Schema::hasColumn('sellers', 'catalog_hint_dismissed_at')) {
                $table->dropColumn('catalog_hint_dismissed_at');
            }
        });
    }
};
