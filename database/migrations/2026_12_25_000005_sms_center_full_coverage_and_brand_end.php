<?php

use App\Models\SmsTemplate;
use App\Support\Sms\SmsTemplateDefaults;
use App\Support\Sms\SmsTemplates;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * v0.58.0 — «در قالب‌های پیامک مواردی که برای پیامک در نظر گرفتیم را
 * اضافه کن؛ هر قسمتی که پیامک دارد باید در این بخش وجود داشته باشد تا
 * پترن مخصوص خود را داشته باشد — ارسال پیامک بدون پترن امکان‌پذیر نیست»
 *
 * Three owner requests in one migration:
 *
 * ① FULL SMS COVERAGE — the «admin.two_factor» template joins the center:
 *    the admin 2FA code was the last send point bypassing the registry
 *    (raw sendText) — now every SMS the project sends has an editable
 *    template with its own pattern code.
 *
 * ② STALE BODY UPGRADE — rows still carrying a HISTORICAL default body
 *    (the «InstaShop»-era texts from pre-v0.55 installs — the owner saw
 *    the old brand on the live site — or the brand-at-the-beginning
 *    texts of v0.55–v0.57) are upgraded to the current defaults where
 *    the site name sits at the END of the text via {app_name}.
 *    A body the admin edited by hand is never overwritten; a leftover
 *    «InstaShop» word inside such a body is still word-swapped away.
 *
 * ③ (behavioral, code side) — disabled templates now really stop the
 *    send (status=skipped audit row) and every provider sends
 *    pattern-only (MelliPayamak free-text fallback removed).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sms_templates')) {
            return;
        }

        // ① any missing default template (admin.two_factor on existing
        //    installs) — firstOrCreate so a re-run never rewrites edits.
        foreach (SmsTemplateDefaults::all() as $t) {
            SmsTemplate::query()->firstOrCreate(
                ['key' => $t['key']],
                SmsTemplateDefaults::rowFor($t),
            );
        }

        // ② stale texts → current defaults (InstaShop gone, brand at end).
        SmsTemplateDefaults::upgradeStaleRows();

        // The center caches raw rows for 5 minutes — flush every key.
        foreach (array_column(SmsTemplateDefaults::all(), 'key') as $key) {
            SmsTemplates::flush($key);
        }
    }

    public function down(): void
    {
        // Data migration — nothing to reverse (admin edits must survive).
    }
};
