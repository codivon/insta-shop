<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * v0.93.0 — سنتینلِ «CSSِ ساخته‌شده با blade هم‌قدم است».
 *
 * ریشهٔ «دکمهٔ افزودن به سبد در صفحهٔ خریدِ سریع دیده نمی‌شود» این بود
 * که public/build آخرین بار در v0.86 ساخته شده بود و کلاس‌های تازهٔ
 * v0.89 (مثل bottom-14 و pb-40) در CSSِ منتشرشده وجود نداشتند — نوارِ
 * fixed بدون لنگرِ عمودی در موقعیتِ استاتیکِ خودش می‌نشست و در صفحاتِ
 * بلند هیچ‌وقت دیده نمی‌شد؛ هر کلاسِ تازهٔ v0.87 تا v0.92 هم عملاً روی
 * سایت غایب بود.
 *
 * این آزمون تک‌تک کلاس‌های استاتیکِ bladeهای کلیدی را با مجموعهٔ
 * کلاس‌های CSSِ ساخته‌شده (و شیتِ درونیِ شِلِ ادمین) مقایسه می‌کند:
 * از این به بعد هر کلاسی به این bladeها اضافه شود و «npm run build»
 * گرفته نشود، سوییته قرمز می‌شود — پیش از آن‌که صاحبِ سایت شکایت کند.
 */
class BuildCssSentinelTest extends TestCase
{
    /** The blades whose every static class MUST be defined somewhere. */
    private const BLADES = [
        'layouts/customer.blade.php',
        'layouts/seller.blade.php',
        'layouts/admin.blade.php',
        'layouts/storefront.blade.php',
        'layouts/mobile-auth.blade.php',
        'livewire/customer/product-landing.blade.php',
        'livewire/admin/users/seller-show.blade.php',
        'partials/pwa-sheets.blade.php',
        'partials/seller-return-fab.blade.php',
        'partials/panel-toast.blade.php',
    ];

    /** Hand-written inline stylesheets (NOT part of the Tailwind bundle). */
    private const INLINE_SHEETS = [
        'partials/admin-shell-css.blade.php',
    ];

    #[Test]
    public function every_static_class_of_key_blades_exists_in_the_built_css(): void
    {
        $cssFiles = glob(public_path('build/assets').'/*.css') ?: [];

        if ($cssFiles === []) {
            $this->fail('هیچ CSSِ ساخته‌شده‌ای نیست — «npm run build» را اجرا و خروجی را کامیت کنید.');
        }

        $defined = [];

        foreach ($cssFiles as $file) {
            $defined = array_merge($defined, $this->cssClassNames((string) file_get_contents($file)));
        }

        foreach (self::INLINE_SHEETS as $sheet) {
            $path = resource_path('views/'.$sheet);

            $this->assertFileExists($path, 'شیتِ درونیِ سنتینل گم شده: '.$sheet);

            $blade = (string) preg_replace('/\{\{.*?\}\}/s', ' ', (string) file_get_contents($path));
            $defined = array_merge($defined, $this->cssClassNames($blade));
        }

        $missing = [];

        foreach (self::BLADES as $blade) {
            $path = resource_path('views/'.$blade);

            $this->assertFileExists($path, 'bladeِ کلیدیِ سنتینل گم شده: '.$blade);

            foreach ($this->classTokens((string) file_get_contents($path)) as $token) {
                if (! isset($defined[$token])) {
                    $missing[] = $blade.' → '.$token;
                }
            }
        }

        $this->assertSame([], $missing, "این کلاس‌ها نه در CSSِ ساخته‌شده‌اند نه در شیتِ درونی — «npm run build» یا تعریفِ کلاس:\n".implode("\n", $missing));
    }

    /**
     * Every class name a CSS payload defines, as the RAW class name
     * (escape sequences resolved back to their characters).
     *
     * @return array<string, true>
     */
    private function cssClassNames(string $css): array
    {
        preg_match_all('/\.((?:\\\\.|[a-zA-Z0-9_-])++)/', $css, $chunks);

        $names = [];

        foreach ($chunks[1] as $chunk) {
            $name = (string) preg_replace_callback('/\\\\(.)/', fn ($m) => $m[1], $chunk);

            if ($name !== '' && preg_match('/[a-zA-Z]/', $name) === 1) {
                $names[$name] = true;
            }
        }

        return $names;
    }

    /**
     * Every literal token of every real class="…" attribute — Alpine
     * :class bindings and dynamic pieces ({{ … }}, $var, @dir, quoted
     * strings, bare punctuation) skipped.
     *
     * @return list<string>
     */
    private function classTokens(string $blade): array
    {
        $blade = (string) preg_replace('/\{\{--.*?--\}\}/s', ' ', $blade); // بلاکِ کامنت‌های blade

        preg_match_all('/\sclass="([^"]*)"/', $blade, $chunks);

        $tokens = [];

        foreach ($chunks[1] as $chunk) {
            // عبارت‌های blade داخلِ class حذف می‌شوند — فقط بخشِ واقعیِ
            // استاتیکِ کلاس‌ها توکن می‌شود
            $chunk = (string) preg_replace('/\{\{.*?\}\}/s', ' ', $chunk);

            foreach (preg_split('/\s+/', $chunk) ?: [] as $token) {
                $token = trim($token);

                if ($token === '' || strlen($token) < 3
                    || preg_match('/[a-zA-Z]/', $token) !== 1
                    || str_contains($token, '$') || str_contains($token, "'")
                    || str_contains($token, '"') || str_contains($token, '@')) {
                    continue;
                }

                $tokens[$token] = true;
            }
        }

        return array_keys($tokens);
    }
}
