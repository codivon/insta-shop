<?php

use App\Support\Database\Concerns\DefensiveMigration;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Multi-vendor settlement wave — orders.discount_shop_id.
 *
 * A seller discount code belongs to ONE shop (discounts.shop_id). The order
 * must remember WHICH shop's code was applied so the per-shop settlement
 * slices (order_shipments) put 100% of the discount on that shop's slice —
 * never a proportional spread over every shop in the cart.
 *
 * Backfill: legacy orders carry only discount_code — resolve the owning
 * shop from the discounts table (case-insensitive code match, first hit).
 */
return new class extends Migration
{
    use DefensiveMigration;

    public function up(): void
    {
        self::columnIfMissing('orders', 'discount_shop_id',
            fn (Blueprint $table) => $table->unsignedBigInteger('discount_shop_id')->nullable()->after('discount_code')
                ->comment('فروشگاه صاحب کد تخفیف — ۱۰۰٪ تخفیف روی اسلایس همین فروشگاه'));

        // legacy rows carry only discount_code — resolve the owning shop
        // (case-insensitive first hit) so their slices settle the same way
        if (Schema::hasTable('discounts') && Schema::hasColumn('orders', 'discount_shop_id')) {
            DB::statement(
                'UPDATE orders SET discount_shop_id = ('
                .'SELECT d.shop_id FROM discounts d WHERE LOWER(d.code) = LOWER(orders.discount_code) LIMIT 1'
                .') WHERE discount_code IS NOT NULL AND discount_code != \'\' AND discount_shop_id IS NULL',
            );
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'discount_shop_id')) {
            Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('discount_shop_id'));
        }
    }
};
