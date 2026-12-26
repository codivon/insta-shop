<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

/**
 * v0.60.0 — MeliPayamak ApiKey migration.
 *
 * The owner bought a MeliPayamak panel, filled the site credentials and got
 * RetStatus=35 with the panel stating «الزام استفاده از ApiKey به جای رمز
 * عبور در استفاده از API». MeliPayamak now mandates API-key auth: the REST
 * «password» parameter must carry the web-service API key (from panel →
 * تنظیمات وب‌سرویس), no longer the panel login password.
 *
 * The settings field moved to sms.mellipayamak.api_key (labelled «کلید API
 * (ApiKey)»). Whatever the admin stored under the old «رمز عبور پنل» field
 * is carried over so the credential survives the rename — if it was the
 * login password, the driver now returns an explicit Persian error guiding
 * to the real ApiKey (instead of an opaque RetStatus=35); if it was already
 * an ApiKey, the site starts working with the new JSON body untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        try {
            $legacy = trim((string) Setting::get('sms.mellipayamak.password', ''));

            if ($legacy !== '' && trim((string) Setting::get('sms.mellipayamak.api_key', '')) === '') {
                Setting::set('sms.mellipayamak.api_key', $legacy);
            }
        } catch (Throwable $e) {
            // Fresh installs without the sms settings rows must never block migrations.
        }
    }

    public function down(): void
    {
        // Intentional no-op: keeping the carried-over api_key is always safe.
    }
};
