<?php

use App\Support\Sms\SmsTemplateDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * v0.69.0 — owner request: «اون دو پترنی که گفتم تغییر دادی، میخوام در
 * قالب های پیامک هم تغییر بدی — یکی پترن پاسخ به تیکت و یکی هم پترن لغو
 * سفارش مشتری … ولی متن نمونه پترن هنوز درست نشده».
 *
 * The rows of order.cancelled + ticket.replied were hand-tuned during the
 * earlier rounds (the editor saves title/body/pattern only — variables
 * and sample data never follow), so the v0.65.0 upgrade skipped them:
 * their card still showed a stale variables list ({reason}/{subject}) and
 * a stale «متن نمونه». This migration FORCE-syncs both rows to the
 * current registry defaults (number-only placeholders — {1}=order/ticket
 * number, {2}=brand — exactly what the owner re-defined in the SMS
 * panel):
 *
 *   order.cancelled → «بخشی از سفارش {order_number} شما لغو شد.↵مبلغ
 *   پرداختی به‌زودی به‌حساب شما بازمی‌گردد.↵برای اطلاع از علت، به پنل
 *   مراجعه کنید.↵{app_name}» — variables [order_number, app_name]
 *
 *   ticket.replied → «پاسخ پشتیبانی به تیکت شماره {ticket_id} ثبت
 *   شد.↵برای مشاهدهٔ پاسخ به پنل خود سر بزنید.↵{app_name}» — variables
 *   [ticket_id, app_name]
 *
 * pattern_code (BodyId) and the enabled flag are NEVER touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sms_templates')) {
            return;
        }

        SmsTemplateDefaults::forceUpdateRows(['order.cancelled', 'ticket.replied']);
    }

    public function down(): void
    {
        // Data-only sync — rolling back would resurrect the stale texts.
    }
};
