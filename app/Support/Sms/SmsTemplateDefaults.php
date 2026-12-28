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

            /* v0.64.0 — the owner's panel pattern with a REPEATED variable.
               v0.65.0 FIX (owner report: the panel rendered «اعتبار:
               Mallona دقیقه»): the production row still carried the v0.62
               body with {app_name} — a THIRD segment the panel pattern
               does not have — so ملی‌پیامک shifted the values. The default
               body now mirrors the owner's REAL panel pattern verbatim
               («کد ورود شما: {1}↵اعتبار: {2} دقیقه↵mallona.ir↵@mallona.ir
               #{1}» — exactly TWO distinct variables; the extra
               «code:{code}» line of v0.64 is gone and {code} rides the
               first line instead). {app_name} must NEVER come back into
               this body — the panel pattern has no placeholder for it. */
            [
                'key' => 'otp_login', 'title' => 'کد ورود (OTP)', 'group' => 'auth',
                'body' => "کد ورود شما: {code}\nاعتبار: {minutes} دقیقه\nmallona.ir\n@mallona.ir #{code}",
                'variables' => ['code', 'minutes'],
                'sample' => ['code' => '384612', 'minutes' => '5'],
            ],

            /* v0.58.0 — ورود دومرحله‌ای پنل مدیریت (قبلاً sendText بی‌قالب بود)
               v0.64.0 — the owner's panel pattern verbatim:
                 «کد ورود دومرحله‌ای پنل مدیریت: {1}↵اعتبار: {2} دقیقه↵mallona.ir↵@mallona.ir #{1}»
               (repeated {1} = the WebOTP machine line; same two-value
               segment contract as otp_login; brand = mallona.ir line).
               v0.65.0 — this body is already the exact mirror; the new
               migration FORCES any stale row of the two OTP keys that
               still carries {app_name} (or lost the machine line) back to
               this default — the «اعتبار: Mallona دقیقه» bug. */

            [
                'key' => 'admin.two_factor', 'title' => 'کد ورود دومرحله‌ای مدیر', 'group' => 'auth',
                'body' => "کد ورود دومرحله‌ای پنل مدیریت: {code}\nاعتبار: {minutes} دقیقه\nmallona.ir\n@mallona.ir #{code}",
                'variables' => ['code', 'minutes'],
                'sample' => ['code' => '771204', 'minutes' => '5'],
            ],

            /* ─────────────── سفارش‌ها (orders) ─────────────── */

            [
                'key' => 'order.paid', 'title' => 'پرداخت موفق سفارش (مشتری)', 'group' => 'orders',
                'body' => "سفارش {order_number} با موفقیت پرداخت شد و در حال پردازش است.\nکد پیگیری: {trace}\n{app_name}",
                'variables' => ['order_number', 'trace', 'app_name'],
                'sample' => ['order_number' => '۱۰۴۲', 'trace' => 'TR-889921'],
            ],
            /* v0.65.0 — the SMS panel REJECTED {reason}: pattern
               placeholders can not carry free text (the reason is a
               sentence). The reason is gone from the SMS; the customer is
               pointed at their panel instead — the order page there shows
               the actual «دلیل: …» line (order-detail-page), so the
               pointer is truthful. Panel pattern becomes TWO variables:
               {1}=order number, {2}=brand. */
            [
                'key' => 'order.cancelled', 'title' => 'لغو سفارش (مشتری)', 'group' => 'orders',
                'body' => "بخشی از سفارش {order_number} شما لغو شد.\nمبلغ پرداختی به‌زودی به‌حساب شما بازمی‌گردد.\nبرای اطلاع از علت، به پنل مراجعه کنید.\n{app_name}",
                'variables' => ['order_number', 'app_name'],
                'sample' => ['order_number' => '۱۰۴۲'],
            ],

            /* v0.59.0 — ثبت سفارش موفق برای فروشنده (به شمارهٔ خودِ فروشنده) */

            [
                'key' => 'order.placed', 'title' => 'ثبت سفارش موفق (فروشنده)', 'group' => 'orders',
                'body' => "فروشگاه {shop} — سفارش {order_number} با موفقیت ثبت و پرداخت شد.\nبرای پردازش و ارسال به پنل فروشنده سر بزنید.\n{app_name}",
                'variables' => ['shop', 'order_number', 'app_name'],
                'sample' => ['shop' => 'فروشگاه نمونه', 'order_number' => '۱۰۴۲'],
            ],
            [
                'key' => 'order.shipped', 'title' => 'ارسال سفارش (مشتری)', 'group' => 'orders',
                'body' => "سفارش {order_number} شما ارسال شد.\nکد رهگیری مرسوله: {tracking}\n{app_name}",
                'variables' => ['order_number', 'tracking', 'app_name'],
                'sample' => ['order_number' => '۱۰۴۲', 'tracking' => '۱۲۳۴۵۶۷۸۹۰۱۲۳۴۵۶۷۸۹۰'],
            ],
            [
                'key' => 'order.delivered', 'title' => 'تحویل سفارش (مشتری)', 'group' => 'orders',
                'body' => "سفارش {order_number} شما تحویل داده شد.\nاز خرید شما سپاسگزاریم — نظر شما برای ما ارزشمند است.\n{app_name}",
                'variables' => ['order_number', 'app_name'],
                'sample' => ['order_number' => '۱۰۴۲'],
            ],

            /* ─────────────── فروشندگان و فروشگاه‌ها (sellers) ─────────────── */

            [
                'key' => 'seller.approved', 'title' => 'تایید فروشنده', 'group' => 'sellers',
                'body' => "{name} عزیز، درخواست فروشندگی شما تأیید شد!\nفروشگاه شما اکنون برای مشتریان فعال است — برای شروع فروش به پنل سر بزنید.\n{app_name}",
                'variables' => ['name', 'app_name'],
                'sample' => ['name' => '@demo_shop'],
            ],
            [
                'key' => 'seller.rejected', 'title' => 'رد درخواست فروشندگی', 'group' => 'sellers',
                'body' => "{name} عزیز، درخواست فروشندگی شما تأیید نشد.\nبرای اطلاع از جزئیات با پشتیبانی در تماس باشید.\n{app_name}",
                'variables' => ['name', 'app_name'],
                'sample' => ['name' => '@demo_shop'],
            ],
            [
                'key' => 'shop.status', 'title' => 'فعال/توقف فروشگاه', 'group' => 'sellers',
                'body' => "فروشگاه «{shop}» {status}.\nبرای پیگیری به پنل فروشنده سر بزنید.\n{app_name}",
                'variables' => ['shop', 'status', 'app_name'],
                'sample' => ['shop' => 'فروشگاه نمونه', 'status' => 'فعال شد'],
            ],

            /* ─────────────── کیف پول و مالی (wallet) ─────────────── */

            [
                'key' => 'wallet.deposit', 'title' => 'افزایش کیف پول (واریز درگاه)', 'group' => 'wallet',
                'body' => "مبلغ {amount} تومان به کیف پول شما اضافه شد.\nموجودی فعلی: {balance} تومان\n{app_name}",
                'variables' => ['amount', 'balance', 'app_name'],
                'sample' => ['amount' => '۵۰۰٬۰۰۰', 'balance' => '۱٬۲۰۰٬۰۰۰'],
            ],
            [
                'key' => 'wallet.withdraw_requested', 'title' => 'ثبت درخواست برداشت', 'group' => 'wallet',
                'body' => "درخواست برداشت {amount} تومان از کیف پول شما ثبت شد.\nپس از تأیید پشتیبانی، مبلغ به کارت اعلام‌شده واریز می‌شود.\n{app_name}",
                'variables' => ['amount', 'app_name'],
                'sample' => ['amount' => '۳۰۰٬۰۰۰'],
            ],
            [
                'key' => 'wallet.withdraw_approved', 'title' => 'تأیید برداشت و واریز', 'group' => 'wallet',
                'body' => "درخواست برداشت {amount} تومانی شما تأیید شد.\nمبلغ به حساب/کارت اعلام‌شدهٔ شما واریز می‌شود.\n{app_name}",
                'variables' => ['amount', 'app_name'],
                'sample' => ['amount' => '۳۰۰٬۰۰۰'],
            ],
            [
                'key' => 'wallet.withdraw_rejected', 'title' => 'رد درخواست برداشت', 'group' => 'wallet',
                'body' => "درخواست برداشت {amount} تومانی شما تأیید نشد و مبلغ به کیف پول شما بازگشت.\nبرای اطلاعات بیشتر با پشتیبانی در تماس باشید.\n{app_name}",
                'variables' => ['amount', 'app_name'],
                'sample' => ['amount' => '۳۰۰٬۰۰۰'],
            ],

            /* ─────────────── پشتیبانی (support) ─────────────── */

            /* v0.65.0 — the SMS panel REJECTED {subject} (free text — the
               ticket title can not fill a pattern placeholder); the
               TICKET NUMBER ({ticket_id}) goes out instead, exactly like
               every other reference number in this registry. Panel
               pattern: {1}=ticket number, {2}=brand. */
            [
                'key' => 'ticket.replied', 'title' => 'پاسخ به تیکت', 'group' => 'support',
                'body' => "پاسخ پشتیبانی به تیکت شماره {ticket_id} ثبت شد.\nبرای مشاهدهٔ پاسخ به پنل خود سر بزنید.\n{app_name}",
                'variables' => ['ticket_id', 'app_name'],
                'sample' => ['ticket_id' => '۱۰۴۲'],
            ],

            /* ─────────────── اشتراک و یادآوری (subscription) ─────────────── */

            [
                'key' => 'subscription.purchased', 'title' => 'فعال‌سازی اشتراک', 'group' => 'subscription',
                'body' => "اشتراک «{plan}» شما فعال شد.\nاعتبار تا {date}.\n{app_name}",
                'variables' => ['plan', 'date', 'app_name'],
                'sample' => ['plan' => 'پلن ماهانه', 'date' => '۱۴۰۵/۰۹/۰۱'],
            ],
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
        $bodies = [];

        // InstaShop-era (pre-v0.55) and brand-at-the-beginning (v0.55–v0.57)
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

        // v0.58–v0.61 default (brand-at-the-end, no WebOTP line yet) —
        // untouched rows upgrade to the current body with «@mallona.ir #{code}»
        $bodies[$key][] = match ($key) {
            'otp_login' => "کد ورود شما: {code}\nاعتبار: {minutes} دقیقه\n{app_name}",
            default => null,
        };

        // v0.62.0 default (WebOTP line BEFORE the {app_name} brand line) —
        // untouched rows upgrade to the owner's panel layout (v0.64.0):
        // the machine line is the LAST line and {app_name} is replaced by
        // the literal mallona.ir line (the owner's exact pattern).
        // v0.65.0 — the v0.64 default («code:{code}» second line) is ALSO
        // historical now: the owner's real panel pattern puts {1} on the
        // FIRST line, so untouched v0.64 rows upgrade to that shape.
        $bodies[$key][] = match ($key) {
            'otp_login' => "کد ورود شما: {code}\nاعتبار: {minutes} دقیقه\n@mallona.ir #{code}\n{app_name}",
            default => null,
        };

        $bodies[$key][] = match ($key) {
            'otp_login' => "کد ورود شما:\ncode:{code}\nاعتبار: {minutes} دقیقه\nmallona.ir\n@mallona.ir #{code}",
            default => null,
        };

        // v0.58–v0.63 default of the admin two-factor template — upgraded to
        // the owner's panel pattern (WebOTP machine line, mallona.ir line).
        $bodies[$key][] = match ($key) {
            'admin.two_factor' => "کد ورود دومرحله‌ای پنل مدیریت: {code}\nاعتبار: {minutes} دقیقه\n{app_name}",
            default => null,
        };

        // v0.58–v0.64 defaults the SMS panel rejected in v0.65.0: the
        // cancellation reason and the ticket subject are FREE TEXT and
        // pattern placeholders can not carry them (owner report + panel
        // rule) — untouched rows upgrade to the number-only bodies.
        $bodies[$key][] = match ($key) {
            'order.cancelled' => "بخشی از سفارش {order_number} شما لغو شد؛ علت: {reason}.\nمبلغ پرداختی به‌زودی به‌حساب شما بازمی‌گردد.\n{app_name}",
            'ticket.replied' => "پاسخ پشتیبانی به تیکت «{subject}» ثبت شد.\nبرای مشاهدهٔ پاسخ به پنل خود سر بزنید.\n{app_name}",
            default => null,
        };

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
     * is swapped to the current brand. Never touches truly custom texts —
     * with ONE v0.65.0 exception for the two OTP keys (see below).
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

            /* v0.65.0 — SAFETY NET for exactly the owner's bug («کد ورود
               شما: 5 / اعتبار: Mallona دقیقه / … / @mallona.ir #5»): the
               production rows of the two OTP templates still carried the
               v0.62 body — {app_name} made a THIRD segment the owner's
               panel pattern ({1},{2},{1}) does not have, and ملی‌پیامک
               shifted the values. For otp_login + admin.two_factor a body
               that still carries {app_name} OR lost the WebOTP machine
               line is broken BY CONTRACT (the panel patterns have no
               brand placeholder and the machine line is what auto-read
               lives on), so it is FORCED back to the current default —
               the owner explicitly asked for this repair on both keys
               (ورود دومرحله‌ای + ورود معمولی مشتری/فروشنده). Any other
               hand-tuned wording that kept the machine line and dropped
               {app_name} stays untouched. */
            $webotpMismatch = in_array($t['key'], ['otp_login', 'admin.two_factor'], true)
                && (str_contains($tpl->body, '{app_name}') || ! str_contains($tpl->body, '@mallona.ir #{code}'));

            if (! $isLegacyDefault && ! $hasOldBrand && ! $webotpMismatch) {
                continue; // admin-edited (or already current) — hands off
            }

            $tpl->body = $hasOldBrand && ! $isLegacyDefault && ! $webotpMismatch
                ? str_ireplace('InstaShop', self::APP, (string) $tpl->body)
                : $t['body'];

            if ($isLegacyDefault || $webotpMismatch) {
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

    /**
     * v0.69.0 — ONE-TIME force sync for specific keys (owner request):
     * the rows of order.cancelled + ticket.replied were hand-tuned during
     * the v0.64/v0.65 rounds, so the upgrade above SKIPPED them — their
     * row kept a stale variables list ({reason}/{subject}) and a stale
     * sample text («متن نمونهٔ پترن هنوز درست نشده»), while the panel
     * patterns moved on to number-only placeholders. This method OVERWRITES
     * body/variables/sample/title of the given keys with the CURRENT
     * registry defaults — pattern_code and enabled are never touched.
     * Called from the v0.69.0 migration only (runs once; future admin
     * edits stay untouched).
     *
     * @param  list<string>  $keys
     * @return int number of rows updated
     */
    public static function forceUpdateRows(array $keys): int
    {
        $updated = 0;

        foreach (self::all() as $t) {
            if (! in_array($t['key'], $keys, true)) {
                continue;
            }

            $tpl = SmsTemplate::query()->where('key', $t['key'])->first();

            if ($tpl === null) {
                continue;
            }

            $tpl->body = $t['body'];
            $tpl->variables = $t['variables'];
            $tpl->sample_data = $t['sample'] + ['app_name' => self::APP];
            $tpl->title = $t['title'];
            $tpl->save();

            SmsTemplates::flush($t['key']);

            $updated++;
        }

        return $updated;
    }

    /**
     * v0.59.0 — FINAL brand sweep (belt-and-braces for the owner report
     * «هنوز کلمه InstaShop در پنل وجود دارد»): EVERY sms_templates row —
     * known key or orphan — that still carries the legacy «InstaShop» word
     * gets cleaned:
     *
     *   1. a body that exactly equals a historical default → upgraded to
     *      the current default (brand from {app_name} at the END);
     *   2. any other body → the word is swapped to the current brand and,
     *      if the brand ended up as a lone FIRST line (the old
     *      brand-at-the-beginning layout the owner rejected), it is MOVED
     *      to the last line;
     *   3. sample_data['app_name'] = InstaShop → the current brand.
     *
     * Pattern codes, enable flags and titles the admin configured are
     * NEVER touched — only the offending text.
     *
     * @return int number of rows updated
     */
    public static function sweepLegacyBrand(): int
    {
        $updated = 0;

        $defaults = [];

        foreach (self::all() as $t) {
            $defaults[$t['key']] = $t;
        }

        foreach (SmsTemplate::query()->get() as $tpl) {
            $body = (string) $tpl->body;

            if (mb_stripos($body, 'InstaShop') === false) {
                // still fix an InstaShop brand hidden inside the sample data
                $sample = is_array($tpl->sample_data) ? $tpl->sample_data : [];

                if (($sample['app_name'] ?? '') === 'InstaShop') {
                    $sample['app_name'] = self::APP;
                    $tpl->sample_data = $sample;
                    $tpl->save();
                    SmsTemplates::flush((string) $tpl->key);

                    $updated++;
                }

                continue;
            }

            $t = $defaults[(string) $tpl->key] ?? null;

            if ($t !== null && in_array(self::normalize($body), array_map([self::class, 'normalize'], self::legacyBodies((string) $tpl->key)), true)) {
                // untouched historical default → the full current default
                $tpl->body = $t['body'];
                $tpl->variables = $t['variables'];
                $tpl->sample_data = $t['sample'] + ['app_name' => self::APP];
                $tpl->title = $t['title'];
            } else {
                // admin-edited body → surgical swap + brand-at-end layout
                $cleaned = str_ireplace('InstaShop', self::APP, $body);
                $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $cleaned));

                if (count($lines) > 1 && trim($lines[0]) === self::APP) {
                    array_shift($lines);
                    $lines[] = self::APP;
                }

                $tpl->body = implode("\n", $lines);

                $sample = is_array($tpl->sample_data) ? $tpl->sample_data : [];

                if (($sample['app_name'] ?? '') === 'InstaShop') {
                    $sample['app_name'] = self::APP;
                    $tpl->sample_data = $sample;
                }
            }

            $tpl->save();
            SmsTemplates::flush((string) $tpl->key);

            $updated++;
        }

        return $updated;
    }
}
