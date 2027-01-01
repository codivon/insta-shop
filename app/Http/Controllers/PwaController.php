<?php

namespace App\Http\Controllers;

use App\Support\Theme;
use Symfony\Component\HttpFoundation\Response;

/**
 * PWA manifests — one installable app per panel.
 *
 * Seller and customer get SEPARATE manifests (different id, name, icons,
 * start_url) so Chrome/Android installs them as two independent apps on
 * the phone:  «Mallona»  (customer shop app)  and  «Mallona | فروشنده».
 *
 * v0.94.0 — THE DUAL-INSTALL FIX (owner: «وقتی یکی از نرم‌افزارها نصب
 * میشه دیگه اون یکی نصب نمیشه»). Chromium's «app already installed»
 * check is SCOPE-aware (WebappRegistry.isAppInstalledForUrl — Chromium
 * issue 568841400): both manifests used to declare scope «/», so once
 * EITHER app was installed every page of the origin matched an installed
 * WebAPK scope and Chrome refused the second install with «این برنامه
 * نصب شده است». The scopes are now DISJOINT — seller «/seller», customer
 * «/shop» — each panel's pages only ever match its own app's scope, so
 * both install side by side. (Same-origin path scopes are the documented
 * multi-PWA pattern; only a M154–M156 Chrome regression wrongly compared
 * bare origins — fixed again from Chrome 157.) The fast-order landing
 * «/p/{id}» sits outside both scopes by design: it is a focused order
 * page, and SPA navigation inside an installed app never leaves scope.
 *
 * Names ride on the configurable app_name (admin → تنظیمات عمومی) and the
 * theme_color follows the live palette, so rebranding keeps both PWAs in
 * sync without touching this file.
 */
class PwaController extends Controller
{
    public function seller(): Response
    {
        return $this->manifest($this->sellerManifest());
    }

    public function customer(): Response
    {
        return $this->manifest($this->customerManifest());
    }

    private function sellerManifest(): array
    {
        $app = Theme::resolve()['app_name'];

        return [
            // stable identity — changing the name/icon later keeps the
            // installed app instead of installing a second copy
            'id' => '/seller/',
            // v0.94.0 — owner's exact titles: «Mallona | فروشنده». The
            // WebAPK launcher label comes from short_name, so it carries
            // the same value (Android ellipsizes if a launcher is tight).
            'name' => $app.' | فروشنده',
            'short_name' => $app.' | فروشنده',
            'description' => 'مدیریت فروشگاه، سفارش‌ها، محصولات و کیف پول — همیشه در جیب شما.',
            'start_url' => '/seller?source=pwa',
            // v0.94.0 — DISJOINT scope (was «/»): the scope-aware «already
            // installed» check must never match the seller's pages against
            // the customer app (or vice versa). Prefix form (no trailing
            // slash) covers /seller itself AND /seller/*.
            'scope' => '/seller',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'dir' => 'rtl',
            'lang' => 'fa',
            'background_color' => '#ffffff',
            'theme_color' => Theme::resolve()['primary'],
            'icons' => [
                ['src' => '/pwa/icons/seller-192.png',          'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/pwa/icons/seller-512.png',          'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/pwa/icons/seller-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ];
    }

    private function customerManifest(): array
    {
        $app = Theme::resolve()['app_name'];

        return [
            'id' => '/shop/',
            // v0.94.0 — owner's exact titles: the customer app is simply
            // «Mallona».
            'name' => $app,
            'short_name' => mb_substr($app, 0, 12),
            'description' => 'خرید آسان از فروشگاه‌های اینستاگرامی — سبد خرید، پیگیری سفارش و پشتیبانی در یک اپ.',
            'start_url' => '/shop?source=pwa',
            // v0.94.0 — DISJOINT scope (was «/»): see sellerManifest().
            'scope' => '/shop',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'dir' => 'rtl',
            'lang' => 'fa',
            'background_color' => '#ffffff',
            'theme_color' => Theme::resolve()['primary'],
            'icons' => [
                ['src' => '/pwa/icons/customer-192.png',          'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/pwa/icons/customer-512.png',          'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/pwa/icons/customer-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ];
    }

    private function manifest(array $payload): Response
    {
        return response()
            ->json($payload, 200, [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            ->header('Content-Type', 'application/manifest+json; charset=utf-8')
            ->header('Cache-Control', 'public, max-age=300'); // short — icon/name updates reach installed apps fast
    }
}
