<?php

namespace App\Support\Sms;

use App\Models\SmsTemplate;

/**
 * v0.58.0 — single source of truth for the «قالب‌های پیامک» registry.
 *
 * The seeder (fresh installs) and the upgrade migration (existing
 * installs) both read from here, so a new send point can never ship
 * without a matching template row:
 *
 *   - SmsTemplateSeeder           → firstOrCreate every default
 *   - SmsTemplateDefaults::upgradeStaleRows() (called from the migration)
 *                                 → upgrades rows that still carry a
 *   HISTORICAL default body (the «InstaShop»-era texts and the
 *   brand-at-the-beginning texts) to the current default — while a
 *   body the admin edited by hand is NEVER touched.
 *
 * Layout rule (owner request): the site name comes at the END of every
 * text through the {app_name} variable (defaults to Mallona from
 * theme.app_name) — the brand never sits at the beginning and the
 * legacy «InstaShop» word is gone everywhere.
 */
class SmsTemplateDefaults
{
    /** Brand used in sample data (matches theme.app_name default). */
    protected const APP = 'Mallona';

    /**
     * The full registry: key => [title, group, body, variables, sample].
     * EVERY SMS send point of the project must have a row here —
     * SmsTemplates::make() refuses nothing, the pattern providers do
     * (sending without a registered pattern is impossible).
     */
    public static function all(): array
    {
        $app = self::APP;

        return [

            /* ─────────────── ورود و احراز (auth) ─────────────── */

            [
                'key' => 'otp_login', 'title' => 'کد ورود (OTP)', 'group' => 'auth',
                'body' => "کد ورود شما: {code}\nاعتبار: {minutes} دقیقه\n{app_name}",
                'variables' => ['code', 'minutes', 'app_name'],
                'sample' => ['code' => '384612', 'minutes' => '5'],
            ],

            /* v0.58.0 — ورود دومرحله‌ای پنل مدیریت (قبلاً sendText بی‌قالب بود) */

            [
                'key' => 'admin.two_factor', 'title' => 'کد ورود دومرحله‌ای مدیر', 'group' => 'auth',
                'body' => "کد ورود دومرحله‌ای پنل مدیریت: {code}\nاعتبار: {minutes} دقیقه\n{app_name}",
                'variables' => ['code', 'minutes', 'app_name'],
                'sample' => ['code' => '771204', 'minutes' => '5'],
            ],

            /* ─────────────── سفارش‌ها (orders) ─────────────── */

            [
                'key' => 'order.paid', 'title' => 'پرداخت موفق سفارش (مشتری)', 'group' => 'orders',
                'body' => "سفارش {order_number} با موفقیت پرداخت شد و در حال پردازش است.\nکد پیگیری: {trace}\n{app_name}",
                'variables' => ['order_number', 'trace', 'app_name'],
                'sample' => ['order_number' => '۱۰۴۲', 'trace' => 'TR-889921'],
            ],
            [
                'key' => 'order.cancelled', 'title' => 'لغو سفارش (مشتری)', 'group' => 'orders',
                'body' => "بخشی از سفارش {order_number} شما لغو شد؛ علت: {reason}.\nمبلغ پرداختی به‌زودی به‌حساب شما بازمی‌گردد.\n{app_name}",
                'variables' => ['order_number', 'reason', 'app_name'],
                'sample' => ['order_number' => '۱۰۴۲', 'reason' => 'انصراف فروشنده'],
            ],

            /* ─────────────── اشتراک و یادآوری (subscription) ─────────────── */

            [
                'key' => 'subscription.reminder', 'title' => 'یادآوری پایان اشتراک (روزانه)', 'group' => 'subscription',
                'body' => "اشتراک «{plan}» شما به‌زودی تمام می‌شود — {days} روز باقی مانده (تا {date}).\nبرای تمدید و ادامهٔ فروش به پنل فروشنده سر بزنید.\n{app_name}",
                'variables' => ['plan', 'days', 'date', 'app_name'],
                'sample' => ['plan' => 'پلن ماهانه', 'days' => '۷', 'date' => '۱۴۰۵/۰۹/۰۱'],
            ],
            [
                'key' => 'seller.inactive', 'title' => 'یادآوری فعالیت‌نکردن فروشنده', 'group' => 'subscription',
                'body' => "{instagram} عزیز، {days} روز است وارد پنل نشده‌اید!\nفروشگاه داغ = فروش بیشتر: وضعیت سفارش‌ها را بررسی کنید و یک محصول جدید منتشر کنید.\n{app_name}",
                'variables' => ['instagram', 'days', 'app_name'],
                'sample' => ['instagram' => '@demo_shop', 'days' => '۷'],
            ],
        ];
    }

    /**
     * HISTORICAL default bodies (git-accurate) that may still sit in an
     * existing install's sms_templates rows: the «InstaShop»-era texts
     * (pre-v0.55.0) and the Mallona-at-the-beginning texts (v0.55–v0.57).
     * A row whose body matches one of these (whitespace-normalized) is
     * admin-UNTOUCHED and safe to auto-upgrade to the current default.
     */
    protected static function legacyBodies(string $key): array
    {
        foreach (['InstaShop', 'Mallona'] as $app) {
            $bodies[$key][] = match ($key) {
                'otp_login' => "کد ورود شما به {$app}: {code}\nاعتبار: {minutes} دقیقه",
                'order.paid' => "{$app}\nسفارش {order_number} با موفقیت پرداخت شد و در حال پردازش است.\nکد پیگیری: {trace}",
                'order.cancelled' => "سفارش {order_number} شما در {$app} لغو شد؛ علت: {reason}.\nجهت پیگیری با پشتیبانی در تماس باشید.",
                'subscription.reminder' => "{$app}\nاشتراک «{plan}» شما به‌زودی تمام می‌شود — {days} روز باقی مانده (تا {date}).\nبرای تمدید و ادامهٔ فروش به پنل فروشنده سر بزنید.",
                'seller.inactive' => "{$app}\n{instagram} عزیز، {days} روز است وارد پنل نشده‌اید!\nفروشگاه داغ = فروش بیشتر: وضعیت سفارش‌ها را بررسی کنید و یک محصول جدید منتشر کنید.\n\n{app_url}",
                default => null,
            };
        }

        return array_values(array_filter($bodies[$key] ?? [], fn ($b) => $b !== null));
    }

    /** Normalize whitespace so CRLF/indent differences never block a match. */
    protected static function normalize(string $body): string
    {
        return trim(str_replace(["\r\n", "\r"], "\n", $body));
    }

    /** Full default row payload (firstOrCreate/create + upgrade share this). */
    public static function rowFor(array $t): array
    {
        return [
            'title' => $t['title'],
            'group' => $t['group'],
            'body' => $t['body'],
            'variables' => $t['variables'],
            'sample_data' => $t['sample'] + ['app_name' => self::APP],
            'enabled' => true,
        ];
    }

    /**
     * Upgrade an existing install's stale rows (called from the migration):
     * a body that still equals a historical default gets the current
     * default; any leftover «InstaShop» word inside an admin-edited body
     * is swapped to the current brand. Never touches truly custom texts.
     *
     * @return int number of rows updated
     */
    public static function upgradeStaleRows(): int
    {
        $updated = 0;

        foreach (self::all() as $t) {
            $tpl = SmsTemplate::query()->where('key', $t['key'])->first();

            if ($tpl === null) {
                continue;
            }

            $body = self::normalize((string) $tpl->body);
            $isLegacyDefault = in_array($body, array_map([self::class, 'normalize'], self::legacyBodies($t['key'])), true);
            $hasOldBrand = mb_stripos($tpl->body, 'InstaShop') !== false;

            if (! $isLegacyDefault && ! $hasOldBrand) {
                continue; // admin-edited (or already current) — hands off
            }

            $tpl->body = $hasOldBrand && ! $isLegacyDefault
                ? str_ireplace('InstaShop', self::APP, (string) $tpl->body)
                : $t['body'];

            if ($isLegacyDefault) {
                $tpl->variables = $t['variables'];
                $tpl->sample_data = $t['sample'] + ['app_name' => self::APP];
                $tpl->title = $t['title'];
            }

            $tpl->save();
            SmsTemplates::flush($t['key']);

            $updated++;
        }

        return $updated;
    }
}
