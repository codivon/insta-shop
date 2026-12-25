<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * v0.54.0 — «قوانین و مقررات مالونا» (/terms) wiring:
 *
 *   ① landing.content.footer — append the «قوانین و مقررات» group with the
 *     5 anchor links into /terms (only when the group does not exist yet;
 *     admin-customised groups are never removed).
 *   ② landing.content.faq — rewrite the legacy «هزینهٔ شروع و استفاده»
 *     answer that claimed «فقط کارمزد روی فروش‌ها» — it contradicts the
 *     paid subscription plans. Only the EXACT legacy default is rewritten;
 *     an admin-edited answer stays untouched.
 *
 * Fresh installs get both from LandingContent defaults; this migration is
 * for production installs that already hold stored landing content.
 */
return new class extends Migration
{
    private const LEGAL_GROUP = [
        'title' => 'قوانین و مقررات',
        'links' => [
            ['label' => 'قوانین و شرایط استفاده', 'href' => '/terms#general'],
            ['label' => 'قوانین فروشندگان', 'href' => '/terms#sellers'],
            ['label' => 'قوانین خرید و مرجوعی', 'href' => '/terms#buyers'],
            ['label' => 'کالاهای ممنوع', 'href' => '/terms#prohibited'],
            ['label' => 'حریم خصوصی', 'href' => '/terms#privacy'],
        ],
    ];

    private const FAQ_QUESTION = 'هزینهٔ شروع و استفاده چقدر است؟';

    private const FAQ_LEGACY_ANSWER = 'شروع رایگان است — بدون هزینهٔ راه‌اندازی. فروشگاه را می‌سازی، محصولات را منتشر می‌کنی و فقط روی فروش‌های موفق کارمزد کوچکی کم می‌شود که در پنل کاملاً شفاف گزارش می‌شود.';

    private const FAQ_NEW_ANSWER = 'ساخت فروشگاه و شروع کار رایگان است؛ در صورت فعال بودن طرح‌های خوش‌آمدگویی مالونا (دورهٔ معرفی یا آزمایشی)، پلن رایگان به‌صورت خودکار برای فروشگاه شما فعال می‌شود. برای ادامهٔ کار، پلن‌های اشتراک ماهانه تا سالانه در صفحهٔ «اشتراک و ارتقا» با قیمت و شرایط شفاف ارائه می‌شوند و کمیسیون فروش موفق هم مطابق نرخ اعلام‌شده در پنل محاسبه می‌شود.';

    public function up(): void
    {
        $rows = [
            'landing.content.footer' => null,
            'landing.content.faq' => null,
        ];

        $settings = DB::table('settings')
            ->whereIn('key', array_keys($rows))
            ->pluck('value', 'key');

        // ① footer — append the legal group when missing
        if ($settings->has('landing.content.footer')) {
            $content = json_decode((string) $settings['landing.content.footer'], true);

            if (is_array($content) && array_key_exists('groups', $content) && is_array($content['groups'])) {
                $exists = collect($content['groups'])->contains(
                    fn ($group) => is_array($group) && trim((string) ($group['title'] ?? '')) === self::LEGAL_GROUP['title'],
                );

                if (! $exists) {
                    $content['groups'][] = self::LEGAL_GROUP;

                    DB::table('settings')
                        ->where('key', 'landing.content.footer')
                        ->update(['value' => json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
                }
            }
        }

        // ② FAQ — exact-legacy rewrite only (admin edits are respected)
        if ($settings->has('landing.content.faq')) {
            $content = json_decode((string) $settings['landing.content.faq'], true);

            if (is_array($content) && isset($content['items']) && is_array($content['items'])) {
                $changed = false;

                foreach ($content['items'] as $i => $item) {
                    if (($item['q'] ?? null) === self::FAQ_QUESTION
                        && ($item['a'] ?? null) === self::FAQ_LEGACY_ANSWER) {
                        $content['items'][$i]['a'] = self::FAQ_NEW_ANSWER;
                        $changed = true;
                    }
                }

                if ($changed) {
                    DB::table('settings')
                        ->where('key', 'landing.content.faq')
                        ->update(['value' => json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
                }
            }
        }

        // settings render through Cache::rememberForever('instashop.settings')
        // (Setting::CACHE_KEY) — raw table writes bypass Setting::set(), so
        // bust the cache or the old footer/FAQ keep rendering.
        Cache::forget('instashop.settings');
    }

    public function down(): void
    {
        // Footer/FAQ content is not schema — nothing to reverse.
    }
};
