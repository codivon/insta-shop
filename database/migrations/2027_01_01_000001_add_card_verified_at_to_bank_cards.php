<?php

use App\Support\Database\Concerns\DefensiveMigration;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * v0.87.0 — «استعلام کارت و کد ملی» (درخواست صاحب سایت: «در قسمت کارت ها
 * زمانی که کارت جدید اضافه میشه باید هر سرویس بررسی کارت و کدملی بررسی
 * بشه که متعلق به فروشنده باشه») — the timestamp of the paid card↔
 * national-code matching inquiry. NULL = never verified (feature off,
 * provider unreachable, or the seller had no valid کد ملی yet). Only the
 * matching answer of the configured provider stamps it.
 */
return new class extends Migration
{
    use DefensiveMigration;

    public function up(): void
    {
        Schema::table('bank_cards', function (Blueprint $table): void {
            if (! Schema::hasColumn('bank_cards', 'card_verified_at')) {
                $table->timestamp('card_verified_at')->nullable()->after('is_default');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bank_cards', function (Blueprint $table): void {
            if (Schema::hasColumn('bank_cards', 'card_verified_at')) {
                $table->dropColumn('card_verified_at');
            }
        });
    }
};
