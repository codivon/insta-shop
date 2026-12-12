<?php

use App\Support\Database\Concerns\DefensiveMigration;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wave-4 hot-path indexes (perf pass — public/customer pages):
 *
 *  - products (category_id, status) → the storefront + category feeds and
 *    ProductShow's related-products slider filter exactly by this tuple on
 *    every public visit (the old indexes lead with shop_id and cannot
 *    serve a bare category_id + status probe);
 *  - carts (customer_id) → Cart::forVisitor() resolves the cart by
 *    customer on every cart/checkout render. NOTE: the column already
 *    carries a UNIQUE constraint (carts.customer_id is 1:1), so the
 *    equivalent-index guard below normally finds it covered and SKIPS —
 *    the entry documents the hot path rather than adding a duplicate;
 *  - cart_items (product_id) → product-side lookups (favorites/cart
 *    hygiene, product deletions) have no leftmost-prefix match — the
 *    existing unique is (cart_id, product_id) and the plain index is
 *    (cart_id);
 *  - orders (customer_id, id) → the customer's «سفارش‌های من» list and the
 *    order-detail pages scope by customer and then address the row by id;
 *    the existing (customer_id, created_at) cannot serve the id tail.
 *
 *  - discounts: a lower(code) FUNCTIONAL index was audited as helpful for
 *    case-insensitive code lookup, but DefensiveMigration::indexIfMissing
 *    only supports plain column indexes (Blueprint::index takes column
 *    names, not expressions) — inventing raw SQL here would break the
 *    driver-agnostic guard the rest of this codebase relies on. The
 *    discounts table is small (per-shop codes), so the sequential scan it
 *    does today stays acceptable: deliberately SKIPPED.
 *
 * Driver-agnostic on purpose: guarded by DefensiveMigration::indexIfMissing
 * (name check + in-place retry) and an equivalent-columns check, so a
 * partial re-run never dies on «duplicate key name».
 */
return new class extends Migration
{
    use DefensiveMigration;

    /** table => column tuples, each in the order the queries filter them. */
    private const INDEXES = [
        'products' => [['category_id', 'status']],
        'carts' => [['customer_id']],
        'cart_items' => [['product_id']],
        'orders' => [['customer_id', 'id']],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $columnSets) {
            if (! Schema::hasTable($table)) {
                continue; // lean install without that feature table
            }

            foreach ($columnSets as $columns) {
                $name = $table.'_'.implode('_', $columns).'_index';

                // An index with a DIFFERENT name but the SAME columns
                // already covers the hot path — adding ours would only
                // cost write throughput (this is what keeps the redundant
                // carts (customer_id) entry a no-op on the UNIQUE column).
                if (self::hasEquivalentIndex($table, $columns)) {
                    continue;
                }

                self::indexIfMissing($table, $name,
                    fn (Blueprint $blueprint) => $blueprint->index($columns, $name));
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $columnSets) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columnSets as $columns) {
                $name = $table.'_'.implode('_', $columns).'_index';

                if (Schema::hasIndex($table, $name)) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($name));
                }
            }
        }
    }

    /**
     * Does ANY existing index on the table cover exactly these columns,
     * in this order (Laravel convention names + FK auto-indexes both count)?
     *
     * @param  list<string>  $columns
     */
    private static function hasEquivalentIndex(string $table, array $columns): bool
    {
        return collect(Schema::getIndexes($table))
            ->contains(fn (array $index) => ($index['columns'] ?? []) === $columns);
    }
};
