<?php

use App\Support\Database\Concerns\DefensiveMigration;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Checkout concurrency hardening (v0.42.0):
 *
 *  - orders.stock_reserved_at → the stamp of the stock reservation taken
 *    at the payment hand-off (payment.go). The old flow decremented stock
 *    ONLY at finalizePaid and IGNORED the affected-row count, so two
 *    simultaneous pay clicks on the last unit both verified fine and the
 *    order still went «paid» (oversell). Now the goods leave the shelf
 *    BEFORE the customer reaches the gateway and return automatically on
 *    every non-paid exit (markFailed + the stale-pending reaper).
 *  - orders.idempotency_token (unique) → the server-side double-submit
 *    guard: a double-clicked «پرداخت» re-uses the SAME pending order
 *    instead of minting a second one (and burning a second discount use).
 *  - wallet_transactions (type, status) → the admin badges and the
 *    withdrawals/finance pages filter pending withdrawals across ALL
 *    wallets (no wallet_id in the query); both existing indexes start
 *    with wallet_id and could not serve them.
 *  - story_views (created_at) → the admin dashboard groups the 14-day
 *    chart by day; the table grows per visitor×story and had no usable
 *    index for it (a daily prune rides the schedule alongside this).
 *
 * Driver-agnostic on purpose: every step is guarded by the
 * DefensiveMigration helpers (columnIfMissing / indexIfMissing), so a
 * partial re-run never dies on a duplicate column/key.
 */
return new class extends Migration
{
    use DefensiveMigration;

    public function up(): void
    {
        if (Schema::hasTable('orders')) {
            self::columnIfMissing('orders', 'stock_reserved_at',
                fn (Blueprint $blueprint) => $blueprint->timestamp('stock_reserved_at')->nullable());

            self::columnIfMissing('orders', 'idempotency_token',
                fn (Blueprint $blueprint) => $blueprint->char('idempotency_token', 36)->nullable());

            self::indexIfMissing('orders', 'orders_idempotency_token_unique',
                fn (Blueprint $blueprint) => $blueprint->unique('idempotency_token', 'orders_idempotency_token_unique'),
                'unique');
        }

        if (Schema::hasTable('wallet_transactions')) {
            self::indexIfMissing('wallet_transactions', 'wallet_transactions_type_status_index',
                fn (Blueprint $blueprint) => $blueprint->index(['type', 'status'], 'wallet_transactions_type_status_index'));
        }

        if (Schema::hasTable('story_views')) {
            self::indexIfMissing('story_views', 'story_views_created_at_index',
                fn (Blueprint $blueprint) => $blueprint->index('created_at', 'story_views_created_at_index'));
        }
    }

    public function down(): void
    {
        foreach (['wallet_transactions' => 'wallet_transactions_type_status_index', 'story_views' => 'story_views_created_at_index'] as $table => $name) {
            if (Schema::hasTable($table) && Schema::hasIndex($table, $name)) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($name));
            }
        }

        if (Schema::hasTable('orders') && Schema::hasIndex('orders', 'orders_idempotency_token_unique', 'unique')) {
            Schema::table('orders', fn (Blueprint $blueprint) => $blueprint->dropUnique('orders_idempotency_token_unique'));
        }

        // the two nullable order columns stay on disk — harmless and
        // dropping them on a rollback would cost a table lock for nothing
    }
};
