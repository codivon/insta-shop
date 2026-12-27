<?php

use App\Support\Sms\SmsTemplateDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * v0.65.0 — the owner's SMS panel rejected three template contracts:
 *
 *   1. «کد ورود شما: 5 / اعتبار: Mallona دقیقه / … / @mallona.ir #5» —
 *      the production rows of otp_login + admin.two_factor still carried
 *      the v0.62 body with {app_name}; that THIRD segment does not exist
 *      in the owner's panel patterns ({1},{2},{1}) so ملی‌پیامک shifted
 *      the values (minutes ← Mallona). The default body now mirrors the
 *      owner's REAL panel pattern («کد ورود شما: {1}↵اعتبار: {2} دقیقه↵
 *      mallona.ir↵@mallona.ir #{1}») and the upgrade FORCES any stale
 *      row of the two OTP keys that still carries {app_name} (or lost
 *      the machine line) back to it — the owner asked for this repair on
 *      BOTH keys (ورود دومرحله‌ای + ورود معمولی مشتری/فروشنده).
 *
 *   2. order.cancelled — pattern placeholders can not carry FREE TEXT
 *      (the cancellation reason is a sentence): {reason} is gone; the
 *      customer is pointed at their panel, where the order page shows
 *      the actual reason. Panel pattern becomes {1}=order number,
 *      {2}=brand.
 *
 *   3. ticket.replied — the free-text subject is replaced by the TICKET
 *      NUMBER ({ticket_id}). Panel pattern: {1}=ticket number, {2}=brand.
 *
 * Untouched rows that still equal a historical default (including the
 * short-lived v0.64 otp_login layout) upgrade automatically; truly
 * custom bodies of other templates are never touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sms_templates')) {
            return;
        }

        SmsTemplateDefaults::upgradeStaleRows();
    }

    public function down(): void
    {
        // Data-only upgrade — rolling back would resurrect the broken texts.
    }
};
