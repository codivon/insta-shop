<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/**
 * v0.52.0 — «ساخت فروشگاه» buttons must land DIRECTLY on the register tab.
 *
 * The landing CTA hrefs used to default to plain «/seller». For guests the
 * panel.auth middleware bounces that to /seller/login WITHOUT the query
 * string, so visitors always landed on the LOGIN tab. The defaults now
 * point to /seller/login?mode=register (PhoneAuth mount reads mode=register
 * since v0.49.0).
 *
 * Production may have STORED landing content (admin → صفحهٔ اصلی editor
 * saves the whole content object). This migration rewrites only the exact
 * legacy default «/seller» values on the affected keys so existing installs
 * get the new behaviour too — custom hrefs are left untouched.
 */
return new class extends Migration
{
    private const REGISTER_HREF = '/seller/login?mode=register';

    public function up(): void
    {
        // ① hero.cta1_href + cta.btn1_href — exact legacy default only.
        foreach (['landing.content.hero' => 'cta1_href', 'landing.content.cta' => 'btn1_href'] as $key => $field) {
            $setting = Setting::query()->where('key', $key)->first();

            if (! $setting) {
                continue;
            }

            $content = json_decode((string) $setting->value, true);

            if (is_array($content) && ($content[$field] ?? null) === '/seller') {
                $content[$field] = self::REGISTER_HREF;
                $setting->value = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $setting->save();
            }
        }

        // ② footer link «ساخت فروشگاه رایگان» — label+exact legacy href only
        //    («اپ فروشنده» must stay /seller: existing sellers log in there).
        $footer = Setting::query()->where('key', 'landing.content.footer')->first();

        if ($footer) {
            $content = json_decode((string) $footer->value, true);

            if (is_array($content)) {
                $changed = false;

                foreach (($content['groups'] ?? []) as $gi => $group) {
                    foreach (($group['links'] ?? []) as $li => $link) {
                        if (($link['href'] ?? null) === '/seller'
                            && str_contains((string) ($link['label'] ?? ''), 'ساخت فروشگاه')) {
                            $content['groups'][$gi]['links'][$li]['href'] = self::REGISTER_HREF;
                            $changed = true;
                        }
                    }
                }

                if ($changed) {
                    $footer->value = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    $footer->save();
                }
            }
        }

        // settings are served through Cache::rememberForever('instashop.settings')
        // (Setting::CACHE_KEY) — a plain Eloquent save bypasses Setting::set(),
        // so bust the cache here or the old hrefs keep rendering.
        Cache::forget('instashop.settings');
    }

    public function down(): void
    {
        // hrefs are content, not schema — nothing to reverse.
    }
};
