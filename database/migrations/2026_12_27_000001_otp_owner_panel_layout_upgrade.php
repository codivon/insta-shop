<?php

use App\Support\Sms\SmsTemplateDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * v0.64.0 — the owner defined the «کد ورود» AND «کد ورود دومرحله‌ای پنل
 * مدیریت» patterns in their ملی‌پیامک panel with a REPEATED variable
 * («…↵mallona.ir↵@mallona.ir #{1}» — the WebOTP machine line as the last
 * line, {1} used twice). The default sms_templates rows must mirror the
 * panel 1:1, so untouched rows (bodies still equal to a historical
 * default — pre-v0.55, v0.55–v0.57, v0.58–v0.61, v0.62) upgrade to the
 * new layout:
 *
 *   otp_login        → «کد ورود شما:↵code:{code}↵اعتبار: {minutes} دقیقه↵mallona.ir↵@mallona.ir #{code}»
 *   admin.two_factor → «کد ورود دومرحله‌ای پنل مدیریت: {code}↵اعتبار: {minutes} دقیقه↵mallona.ir↵@mallona.ir #{code}»
 *
 * ({app_name} is REPLACED by the literal mallona.ir line in these two
 * templates — the brand of an OTP message is the domain itself. The
 * segments contract moved to one value per DISTINCT variable: the panel's
 * repeated {1} gets the code value once and substitutes it everywhere.)
 *
 * Admin-edited bodies are NEVER touched — only rows that still carry a
 * historical default (SmsTemplateDefaults::legacyBodies).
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
        // Data-only upgrade — rolling back would resurrect stale texts.
    }
};
