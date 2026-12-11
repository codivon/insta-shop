<?php

use App\Support\Database\Concerns\DefensiveMigration;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hot-path covering indexes for the storefront/panel queries that grew with
 * real data (v0.33.1 perf pass). Every pair below backs a frequent filter:
 *
 *  - orders (status, paid_at)        → paid-orders lists/dashboards (status
 *                                      filter + paid_at ordering);
 *  - order_items (product_id)        → «which orders bought this product»
 *                                      reports + order rebuilds (on MySQL
 *                                      the FK already auto-creates an index
 *                                      — the equivalence guard below skips
 *                                      the duplicate, SQLite gets one);
 *  - stories (shop_id)               → home story rings group per shop;
 *  - wallet_transactions (wallet_id, type, status) → seller wallet ledger
 *                                      filtered per type/status;
 *  - push_subscriptions (audience, seller_id) → WebPusher fan-out for one
 *                                      seller's devices;
 *  - seller_notifications (seller_id, is_read) → unread-badge counts;
 *  - products (shop_id, views)       → seller «top products» per shop;
 *  - products (status, price)        → customer catalog price sorts on the
 *                                      published feed.
 *
 * Driver-agnostic on purpose: guarded by DefensiveMigration::indexIfMissing
 * (name check + in-place retry) and an equivalent-columns check, so a MySQL
 * FK auto-index with a different name is not duplicated and a partial
 * re-run never dies on «duplicate key name».
 */
return new class extends Migration
{
    use DefensiveMigration;

    /** table => column tuples, each in the order the queries filter them. */
    private const INDEXES = [
        'orders' => [['status', 'paid_at']],
        'order_items' => [['product_id']],
        'stories' => [['shop_id']],
        'wallet_transactions' => [['wallet_id', 'type', 'status']],
        'push_subscriptions' => [['audience', 'seller_id']],
        'seller_notifications' => [['seller_id', 'is_read']],
        'products' => [['shop_id', 'views'], ['status', 'price']],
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
                // (e.g. MySQL's FK auto-index on order_items.product_id)
                // already covers the hot path — adding ours would only
                // cost write throughput.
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
