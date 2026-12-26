<?php

use App\Support\Sms\SmsTemplateDefaults;
use App\Support\Sms\SmsTemplates;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * v0.62.0 — WebOTP (خواندن خودکار کد ورود روی گوشی).
 *
 * The otp_login SMS now ends with the machine line «@mallona.ir #{code}»:
 * Android Chrome (WebOTP API) and iOS Safari 16+ (domain-bound one-time
 * codes) bind the arriving SMS to the site's origin and hand the code to
 * the OTP screens, which auto-fill and auto-submit it — the client never
 * types the code anymore (owner request: «وقتی پیام میاد کد را خودکار
 * بخونه و وارد کنه و خودکار سابمیت بشه»).
 *
 * Existing installs: an otp_login row whose body still equals the
 * v0.58–v0.61 default (or any older historical default) upgrades to the
 * new 4-line body. Admin-edited bodies are NEVER touched — the editor
 * guide in «قالب‌های پیامک» carries the same recipe (add the machine
 * line + one more variable in the ملی‌پیامک panel pattern; the segment
 * values follow the body's variable order, so the repeated {code} is
 * sent twice automatically).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sms_templates')) {
            return;
        }

        // Fresh installs get the new default from the seeder; existing
        // installs upgrade every stale otp_login row here.
        SmsTemplateDefaults::upgradeStaleRows();

        // The center caches raw rows for 5 minutes — flush the OTP key.
        SmsTemplates::flush('otp_login');
    }

    public function down(): void
    {
        // Data migration — nothing to reverse (admin edits must survive).
    }
};
