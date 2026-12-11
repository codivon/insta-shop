<?php

use App\Support\Database\Concerns\DefensiveMigration;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wave-2 hot-path indexes (perf pass — FIX A13):
 *
 *  - otp_codes (phone, panel, purpose) → the OTP lifecycle filters exactly
 *    by this tuple on every send/verify/cooldown (OtpService) and
 *    OtpCode::activeFor(); the old single (phone) index left the rest of
 *    the tuple to be filtered row-by-row;
 *  - verifications (is_active) → the public footer trust-badges read
 *    (partials/trust-badges) filters is_active on every render.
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
        'otp_codes' => [['phone', 'panel', 'purpose']],
        'verifications' => [['is_active']],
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
