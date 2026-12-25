<?php

use App\Models\Setting;
use App\Models\SmsTemplate;
use App\Support\Sms\SmsTemplateDefaults;
use App\Support\Sms\SmsTemplates;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * v0.59.0 — «تعداد پیامک‌ها کم است» + «هنوز کلمه InstaShop در پنل هست».
 *
 * ① ELEVEN NEW SMS EVENTS — the owner's list plus everything else in the
 *    project that talks through SMS now has its own editable template
 *    with its own pattern code (sending without a pattern is impossible):
 *
 *      sellers  → seller.approved (تایید فروشنده)، seller.rejected،
 *                 shop.status (فعال/توقف فروشگاه)
 *      wallet   → wallet.deposit (افزایش کیف پول)،
 *                 wallet.withdraw_requested، wallet.withdraw_approved،
 *                 wallet.withdraw_rejected (برداشت کیف پول)
 *      support  → ticket.replied (پاسخ به تیکت)
 *      orders   → order.placed (ثبت سفارش موفق برای فروشنده)،
 *                 order.shipped / order.delivered (مشتری)
 *      subscription → subscription.purchased (فعال‌سازی اشتراک)
 *
 *    The matching send points are wired in code (best-effort — a gateway
 *    SMS never breaks the main flow).
 *
 * ② FINAL BRAND SWEEP — the owner's screenshot still showed the legacy
 *    «InstaShop» word on the live install: ANY sms_templates row
 *    (registry key or orphan) whose body still carries the word is
 *    cleaned by SmsTemplateDefaults::sweepLegacyBrand() — historical
 *    defaults upgrade to the current text, admin-edited bodies get the
 *    word swapped and a lone first-line brand moved to the END.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sms_templates')) {
            return;
        }

        // ① any missing default template (the 11 new events on existing
        //    installs) — firstOrCreate so a re-run never rewrites edits.
        foreach (SmsTemplateDefaults::all() as $t) {
            SmsTemplate::query()->firstOrCreate(
                ['key' => $t['key']],
                SmsTemplateDefaults::rowFor($t),
            );
        }

        // ② final sweep: no «InstaShop» word anywhere, brand always last.
        SmsTemplateDefaults::sweepLegacyBrand();

        // ③ a legacy theme.app_name of «InstaShop» would leak the old brand
        //    through {app_name} in every rendered message — retire it.
        $appSetting = DB::table('settings')->where('group', 'theme')->where('key', 'app_name')->first();

        if ($appSetting !== null && strcasecmp(trim((string) $appSetting->value), 'InstaShop') === 0) {
            Setting::set('theme.app_name', 'Mallona');
        }

        // The center caches raw rows for 5 minutes — flush every key.
        foreach (SmsTemplate::query()->pluck('key') as $key) {
            SmsTemplates::flush((string) $key);
        }
    }

    public function down(): void
    {
        // Data migration — nothing to reverse (admin edits must survive).
    }
};
