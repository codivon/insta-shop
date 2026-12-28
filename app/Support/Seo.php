<?php

namespace App\Support;

use App\Models\Product;
use App\Models\Setting;
use App\Models\Shop;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * v0.33.0 — SEO brain (تنظیمات سئو): resolves every public page's meta
 * data from the admin-configurable templates and exposes the head/robots/
 * sitemap/llms.txt primitives used by the layouts and the new routes.
 *
 * Template placeholders: {app} {shop} {product} {price}
 * Fallback chain: per-entity override (product.meta_title) → template →
 * sensible Persian default, so a fresh install is SEO-sane on day one.
 */
class Seo
{
    /* ═══════════════════════ page resolvers ═══════════════════════ */

    /** @return array{title: string, description: string} */
    public static function home(): array
    {
        $appName = self::siteName();

        return [
            'title' => self::trim((string) Setting::get('seo.home.title', $appName.' — فروشگاه اینترنتی')),
            'description' => self::trim((string) Setting::get('seo.home.description',
                (string) Setting::get('seo.meta_description', 'فروشگاه اینترنتی '.$appName.' — خرید آسان از فروشگاه‌های معتبر با پرداخت امن'))),
        ];
    }

    /** @return array{title: string, description: string} */
    public static function categories(): array
    {
        $appName = self::siteName();

        return [
            'title' => self::trim((string) Setting::get('seo.categories.title', 'دسته‌بندی‌ها — '.$appName)),
            'description' => self::trim((string) Setting::get('seo.categories.description',
                'مرور محصولات بر اساس دسته‌بندی در '.$appName)),
        ];
    }

    /** Template-driven storefront meta. @return array{title: string, description: string} */
    public static function forShop(Shop $shop): array
    {
        $placeholders = [
            '{shop}' => $shop->name,
            '{app}' => self::siteName(),
        ];

        $title = strtr((string) Setting::get('seo.shop.title', '{shop} | خرید آنلاین از فروشگاه'), $placeholders);
        $description = strtr((string) Setting::get('seo.shop.description',
            'خرید آنلاین از فروشگاه {shop} در {app} با پرداخت امن و ارسال سریع'), $placeholders);

        return ['title' => self::trim($title), 'description' => self::trim($description)];
    }

    /** Seller-side AUTO SEO (محصول) — computed from the product itself. @return array{title: string, description: string} */
    public static function autoForProduct(Product $product): array
    {
        $placeholders = [
            '{product}' => (string) $product->name,
            '{shop}' => (string) ($product->shop?->name ?? ''),
            '{price}' => $product->price !== null ? Fmt::money((int) $product->price).' تومان' : '',
            '{app}' => self::siteName(),
        ];

        $title = strtr((string) Setting::get('seo.product.title', '{product} | {shop}'), $placeholders);

        $base = trim((string) $product->description);

        if ($base === '') {
            $base = 'خرید {product} از فروشگاه {shop} با بهترین قیمت';
        }

        $description = strtr($base, $placeholders);

        return [
            'title' => self::trim($title, 150),
            'description' => self::trim(self::plain($description), 150),
        ];
    }

    /** Public product page meta — per-product override wins over the template. @return array{title: string, description: string} */
    public static function forProduct(Product $product): array
    {
        $auto = self::autoForProduct($product);

        return [
            'title' => self::trim((string) $product->meta_title, 150) ?: $auto['title'],
            'description' => self::trim((string) $product->meta_description, 300) ?: $auto['description'],
        ];
    }

    /* ═══════════════════════ head primitives ═══════════════════════ */

    /** Ownership-verification meta content values (empty = skip). @return array<string,string> */
    public static function webmasterMetas(): array
    {
        $out = [];

        foreach (['google' => 'google-site-verification', 'bing' => 'msvalidate.01', 'yandex' => 'yandex-verification'] as $key => $meta) {
            $value = trim((string) Setting::get('seo.webmaster.'.$key, ''));

            if ($value !== '') {
                $out[$meta] = $value;
            }
        }

        return $out;
    }

    /** GA4 / GTM measurement id (G-… / GTM-…) — '' when not set. */
    public static function analyticsId(): string
    {
        return trim((string) Setting::get('seo.analytics.id', ''));
    }

    /** AI-crawler permissions for robots.txt: bot name => allow? @return array<string,bool> */
    public static function aiBots(): array
    {
        $bots = [
            'GPTBot' => true, 'ClaudeBot' => true, 'Claude-Web' => true,
            'PerplexityBot' => true, 'Google-Extended' => true,
            'Meta-ExternalAgent' => true, 'Applebot-Extended' => true,
            'Bytespider' => true, 'CCBot' => true,
        ];

        try {
            if (SchemaReady::check('settings')) {
                $stored = Setting::get('seo.ai_bots', '[]');
                $stored = is_array($stored) ? $stored : (json_decode((string) $stored, true) ?: []);
            } else {
                $stored = [];
            }
        } catch (\Throwable) {
            $stored = [];
        }

        foreach ($bots as $bot => $default) {
            $bots[$bot] = (bool) ($stored[$bot] ?? $default);
        }

        return $bots;
    }

    public static function schemaEnabled(): bool
    {
        try {
            return (bool) Setting::get('seo.schema.enabled', true);
        } catch (\Throwable) {
            return true;
        }
    }

    public static function sitemapEnabled(): bool
    {
        try {
            return (bool) Setting::get('seo.sitemap.enabled', true);
        } catch (\Throwable) {
            return true;
        }
    }

    public static function llmsEnabled(): bool
    {
        try {
            return (bool) Setting::get('seo.llms.enabled', false);
        } catch (\Throwable) {
            return false;
        }
    }

    /** Internal app pages (cart/checkout/orders/auth…) get noindex? */
    public static function noindexInternal(): bool
    {
        try {
            return (bool) Setting::get('seo.noindex_internal', true);
        } catch (\Throwable) {
            return true;
        }
    }

    /** Social-share image URL (uploaded or absolute). */
    public static function ogImage(): string
    {
        $path = trim((string) Setting::get('seo.og_image', ''));

        if ($path === '') {
            return '';
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        try {
            return (string) Storage::disk('public')->url($path);
        } catch (\Throwable) {
            return '';
        }
    }

    public static function siteName(): string
    {
        return (string) Theme::resolve()['app_name'];
    }

    /* ═══════════════════════ generated files ═══════════════════════ */

    /** robots.txt body — AI-bot policy + private areas + sitemap link. */
    public static function robotsTxt(): string
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /seller',
            'Disallow: /shop/cart',
            'Disallow: /shop/checkout',
            'Disallow: /shop/orders',
            'Disallow: /shop/favorites',
            'Disallow: /shop/profile',
            'Disallow: /shop/addresses',
            'Disallow: /shop/payment',
            'Disallow: /shop/login',
            'Disallow: /livewire',
            'Allow: /',
            '',
            '# خزنده‌های هوش مصنوعی (تنظیم از پنل مدیریت → تنظیمات سئو)',
        ];

        foreach (self::aiBots() as $bot => $allow) {
            $lines[] = 'User-agent: '.$bot;
            $lines[] = $allow ? 'Allow: /' : 'Disallow: /';
            $lines[] = '';
        }

        if (self::sitemapEnabled()) {
            $lines[] = 'Sitemap: '.rtrim(url('/'), '/').'/sitemap.xml';
        }

        if (self::llmsEnabled()) {
            $lines[] = 'llms.txt: '.rtrim(url('/'), '/').'/llms.txt';
        }

        return implode("\n", $lines)."\n";
    }

    /** sitemap.xml — landing + storefronts + published products (cached). */
    public static function sitemapXml(): string
    {
        $urls = [];

        $urls[] = ['loc' => url('/'), 'changefreq' => 'daily', 'priority' => '1.0'];

        // v0.54.0 — «قوانین و مقررات» is a public, indexable legal page
        // (crawlers expect it; trust signal for Google traffic).
        $urls[] = ['loc' => route('terms'), 'changefreq' => 'monthly', 'priority' => '0.3'];

        // v0.56.0 — public FAQ (search-trust page) + the all-features page.
        $urls[] = ['loc' => route('faq'), 'changefreq' => 'weekly', 'priority' => '0.4'];
        $urls[] = ['loc' => route('features'), 'changefreq' => 'monthly', 'priority' => '0.4'];

        Shop::query()
            ->publiclyVisible()
            ->orderBy('id')
            ->limit(2000)
            ->chunk(200, function ($shops) use (&$urls) {
                foreach ($shops as $shop) {
                    $handle = $shop->seller?->instagram_username ?: $shop->instagram_username;

                    if ($handle) {
                        // v0.69.0 — the direct form دامنه/{handle} is canonical
                        $urls[] = ['loc' => route('storefront.root', ['instagram' => $handle]), 'changefreq' => 'daily', 'priority' => '0.9'];
                    }
                }
            });

        Product::query()
            ->where('status', 'published')
            ->whereHas('shop', fn ($q) => $q->publiclyVisible())
            ->orderByDesc('id')
            ->limit(5000)
            ->chunk(200, function ($products) use (&$urls) {
                foreach ($products as $product) {
                    $url = $product->publicUrl();

                    if ($url && ! str_contains($url, '/shop/product/')) {
                        $urls[] = ['loc' => $url, 'changefreq' => 'weekly', 'priority' => '0.8'];
                    }
                }
            });

        $items = '';

        foreach ($urls as $u) {
            $items .= '  <url><loc>'.htmlspecialchars($u['loc'], ENT_QUOTES, 'UTF-8').'</loc>'
                ."<changefreq>{$u['changefreq']}</changefreq><priority>{$u['priority']}</priority></url>\n";
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n".$items.'</urlset>';
    }

    /** llms.txt — the AI-friendly site brief (custom content wins). */
    public static function llmsTxt(): string
    {
        $custom = trim((string) Setting::get('seo.llms.custom', ''));

        if ($custom !== '') {
            return $custom."\n";
        }

        $home = self::home();
        $app = self::siteName();

        $lines = [
            '# '.$app,
            '',
            '> '.$home['description'],
            '',
            '## بخش‌های اصلی',
            '',
            '- [صفحهٔ اصلی]('.url('/').'): معرفی '.$app,
            '- [فروشگاه‌ها]('.url('/shop').'): مرور فروشگاه‌های اینستاگرامی',
            '- [دسته‌بندی‌ها]('.url('/shop/categories').'): مرور محصولات بر اساس دسته',
            '',
            '## فروشگاه‌های فعال',
            '',
        ];

        Shop::query()
            ->publiclyVisible()
            ->orderBy('id')
            ->limit(200)
            ->get()
            ->each(function (Shop $shop) use (&$lines) {
                $handle = $shop->seller?->instagram_username ?: $shop->instagram_username;

                if ($handle) {
                    $lines[] = '- ['.$shop->name.']('.route('storefront.root', ['instagram' => $handle]).')';
                }
            });

        return implode("\n", $lines)."\n";
    }

    /* ═══════════════════════ helpers ═══════════════════════ */

    protected static function plain(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');
    }

    protected static function trim(string $value, int $max = 160): string
    {
        $value = self::plain($value);

        if (mb_strlen($value) <= $max) {
            return $value;
        }

        return rtrim(mb_substr($value, 0, $max - 1)).'…';
    }
}
