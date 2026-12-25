<?php

namespace Database\Seeders;

use App\Models\SmsTemplate;
use App\Support\Sms\SmsTemplateDefaults;
use App\Support\Sms\SmsTemplates;
use Illuminate\Database\Seeder;

/**
 * Default SMS templates for Mallona — every SMS send point of the project
 * gets a row here, each with its own provider pattern code («قالب‌های
 * پیامک» — ارسال بدون پترن در هیچ پرووایدری امکان‌پذیر نیست):
 *
 *   - otp_login         → کد ورود یک‌بارمصرف (OtpService — همه پنل‌ها)
 *   - admin.two_factor  → کد ورود دومرحله‌ای پنل مدیریت (v0.58.0)
 *   - order.paid        → پرداخت موفق سفارش — مشتری (Order::finalizePaid)
 *   - order.cancelled   → لغو سفارش — مشتری (Order::cancelShopSlice)
 *   - subscription.reminder → یادآوری روزانهٔ پایان اشتراک (subscriptions:remind)
 *   - seller.inactive   → یادآوری هوشمند فعالیت (sellers:nudge-inactive)
 *
 * v0.58.0 — the registry lives in SmsTemplateDefaults (shared with the
 * upgrade migration) and every body ends with {app_name} (the site name
 * — Mallona) instead of carrying the brand at the beginning.
 *
 * Idempotent + self-pruning: existing rows are never overwritten (admin
 * edits survive re-seeding), missing keys are inserted and keys that no
 * longer belong to this project are DELETED.
 */
class SmsTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (SmsTemplateDefaults::all() as $t) {
            SmsTemplate::query()->firstOrCreate(
                ['key' => $t['key']],
                SmsTemplateDefaults::rowFor($t),
            );
        }

        // Prune templates that don't belong to this project (leftovers from
        // the old reference set — booking/wallet/tickets/birthday/…).
        $keep = array_column(SmsTemplateDefaults::all(), 'key');

        SmsTemplate::query()
            ->whereNotIn('key', $keep)
            ->get()
            ->each(function (SmsTemplate $tpl): void {
                SmsTemplates::flush($tpl->key);
                $tpl->delete();
            });
    }
}
