<?php

use App\Support\Database\Concerns\DefensiveMigration;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * v0.94.0 — «ربات بله» (درخواست صاحب سایت: «ارسال پیام از ربات بله که یک
 * کلید api میخواد و تنظیم پیام، مثل صفحه پیامک و قالب‌های پیامک») — the
 * Bale messenger bot as a SECOND notification channel that rides the SAME
 * sms_templates registry:
 *
 *   • bale_enabled — per-template switch (like the SMS enable toggle);
 *     default ON so a new install notifies out of the box (the owner
 *     asked «پیام‌ها دقیقاً همون چیزی که در قالب‌های پیامک داریم…
 *     پیش‌فرض همون چیزی هست»).
 *   • bale_body — the Bale text override. NULL = the SMS body verbatim
 *     (the default state the owner asked for); a non-null body is an
 *     independent, admin-edited Bale text with the same {variables}.
 *
 * The connection credentials (token + chat id + master switch) live in
 * the settings table (bale.* keys) — no schema needed for them.
 */
return new class extends Migration
{
    use DefensiveMigration;

    public function up(): void
    {
        Schema::table('sms_templates', function (Blueprint $table): void {
            if (! Schema::hasColumn('sms_templates', 'bale_enabled')) {
                $table->boolean('bale_enabled')->default(true)->after('enabled');
            }

            if (! Schema::hasColumn('sms_templates', 'bale_body')) {
                $table->text('bale_body')->nullable()->after('bale_enabled');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sms_templates', function (Blueprint $table): void {
            if (Schema::hasColumn('sms_templates', 'bale_body')) {
                $table->dropColumn('bale_body');
            }

            if (Schema::hasColumn('sms_templates', 'bale_enabled')) {
                $table->dropColumn('bale_enabled');
            }
        });
    }
};
