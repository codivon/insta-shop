<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * v0.89.0 — «تطبیق کد ملی و شماره شبا» (the third matching type the owner
 * asked for): when the SHEBA matching service is enabled in the admin
 * استعلام‌ها card, adding a bank card fires the paid
 * nirweb/sheba-national inquiry; a match stamps the card here so the
 * panels can show the honest «شبا تأییدشده» chip beside «کارت تأییدشده».
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bank_cards', function (Blueprint $table): void {
            if (! Schema::hasColumn('bank_cards', 'sheba_verified_at')) {
                $table->timestamp('sheba_verified_at')->nullable()->after('card_verified_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bank_cards', function (Blueprint $table): void {
            if (Schema::hasColumn('bank_cards', 'sheba_verified_at')) {
                $table->dropColumn('sheba_verified_at');
            }
        });
    }
};
