<?php

use App\Http\Controllers\Admin\BackupDownload;
use App\Http\Controllers\Admin\BackupUpload;
use App\Http\Controllers\Admin\PushSubscriptionController;
use App\Http\Controllers\Admin\VerificationFileView as AdminVerificationFileView;
use App\Http\Controllers\Auth\PanelLogout;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\FeaturesController;
use App\Http\Controllers\GrowthCtaController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\Seller\ProductFileDownload;
use App\Http\Controllers\Seller\VerificationFileView as SellerVerificationFileView;
use App\Http\Controllers\Seller\WalletDepositCallback;
use App\Http\Controllers\Seller\WalletDepositGo;
use App\Http\Controllers\Shop\CustomerWalletDepositCallback;
use App\Http\Controllers\Shop\CustomerWalletDepositGo;
use App\Http\Controllers\Shop\PaymentCallback;
use App\Http\Controllers\Shop\PaymentRedirect;
use App\Http\Controllers\TermsController;
use App\Livewire\Admin\Access\AdminsIndex;
use App\Livewire\Admin\Access\RolesIndex;
use App\Livewire\Admin\ActivityPage;
use App\Livewire\Admin\Auth\Login;
use App\Livewire\Admin\BackupsPage;
use App\Livewire\Admin\BannersPage;
use App\Livewire\Admin\Bnpl\BnplSettingsPage;
use App\Livewire\Admin\BnplSettlementsPage;
use App\Livewire\Admin\BumpPlansPage;
use App\Livewire\Admin\CategoriesPage as AdminCategoriesPage;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Developer\DeveloperSettings;
use App\Livewire\Admin\Developer\SystemLogs;
use App\Livewire\Admin\DiscountsIndex;
use App\Livewire\Admin\FaqManager;
use App\Livewire\Admin\FeaturesManager;
use App\Livewire\Admin\FinancePage;
use App\Livewire\Admin\GrowthDashboard;
use App\Livewire\Admin\IncomePage;
use App\Livewire\Admin\LocationsPage;
use App\Livewire\Admin\Notifications\NotificationsPage;
use App\Livewire\Admin\OrderShow;
use App\Livewire\Admin\OrdersIndex;
use App\Livewire\Admin\Packages\InstalledPackages;
use App\Livewire\Admin\Packages\MarketIndex;
use App\Livewire\Admin\PaymentLogsPage;
use App\Livewire\Admin\PlansPage;
use App\Livewire\Admin\ProductForm as AdminProductForm;
use App\Livewire\Admin\ProductsIndex;
use App\Livewire\Admin\ProfilePage as AdminProfilePage;
use App\Livewire\Admin\Settings\SettingsHub;
use App\Livewire\Admin\Settings\SmsTemplatesCenter;
use App\Livewire\Admin\SettlementsPage;
use App\Livewire\Admin\SharedCatalogPage;
use App\Livewire\Admin\ShopsIndex;
use App\Livewire\Admin\ShopsShow;
use App\Livewire\Admin\SliderPage;
use App\Livewire\Admin\StoriesPage;
use App\Livewire\Admin\SubscriptionsPage;
use App\Livewire\Admin\Support\TicketShow;
use App\Livewire\Admin\Support\TicketsIndex;
use App\Livewire\Admin\TermsManager;
use App\Livewire\Admin\Users\CustomerShow;
use App\Livewire\Admin\Users\CustomersIndex;
use App\Livewire\Admin\Users\SellerShow;
use App\Livewire\Admin\Users\SellersIndex;
use App\Livewire\Admin\WithdrawalsPage;
use App\Livewire\Customer\AddressesPage;
use App\Livewire\Customer\Auth\PhoneLogin;
use App\Livewire\Customer\BankCardsPage as CustomerBankCardsPage;
use App\Livewire\Customer\CartPage;
use App\Livewire\Customer\CategoriesPage;
use App\Livewire\Customer\CategoryShowPage;
use App\Livewire\Customer\CheckoutPage;
use App\Livewire\Customer\FavoritesPage;
use App\Livewire\Customer\Home as CustomerHome;
use App\Livewire\Customer\OrderDetailPage;
use App\Livewire\Customer\OrderResultPage;
use App\Livewire\Customer\OrdersPage;
use App\Livewire\Customer\ProductLanding;
use App\Livewire\Customer\ProductShow;
use App\Livewire\Customer\ProfilePage;
use App\Livewire\Customer\Support\TicketShowPage as CustomerTicketShowPage;
use App\Livewire\Customer\Support\TicketsPage as CustomerTicketsPage;
use App\Livewire\Customer\WalletPage as CustomerWalletPage;
use App\Livewire\Seller\AnalyticsPage;
use App\Livewire\Seller\AttributeManager;
use App\Livewire\Seller\Auth\PhoneAuth;
use App\Livewire\Seller\BankCardsPage;
use App\Livewire\Seller\BumpPage;
use App\Livewire\Seller\CatalogIndex;
use App\Livewire\Seller\DiscountForm;
use App\Livewire\Seller\DiscountIndex;
use App\Livewire\Seller\FilteringManager;
use App\Livewire\Seller\GuidePage;
use App\Livewire\Seller\Home;
use App\Livewire\Seller\IdentityPage as SellerIdentityPage;
use App\Livewire\Seller\InstallmentProducts;
use App\Livewire\Seller\Notifications\NotificationsPage as SellerNotificationsPage;
use App\Livewire\Seller\OrdersPage as SellerOrdersPage;
use App\Livewire\Seller\ProductForm;
use App\Livewire\Seller\ProductViewsPage;
use App\Livewire\Seller\ProfilePage as SellerProfilePage;
use App\Livewire\Seller\ReportsPage;
use App\Livewire\Seller\ShippingPage;
use App\Livewire\Seller\ShopEdit;
use App\Livewire\Seller\ShopIndex;
use App\Livewire\Seller\StoriesPage as SellerStoriesPage;
use App\Livewire\Seller\StoryViewsPage;
use App\Livewire\Seller\SubscriptionPage;
use App\Livewire\Seller\Support\TicketShowPage;
use App\Livewire\Seller\Support\TicketsPage;
use App\Livewire\Seller\WalletPage;
use App\Livewire\Storefront\StorefrontShow;
use App\Models\Product;
use App\Models\Shop;
use App\Support\BotTrap;
use App\Support\Seo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Landing (project introduction)
|--------------------------------------------------------------------------
*/
Route::get('/', LandingController::class)->name('landing'); // v0.53.0 — controller so the funnel records «landing_view»

// v0.54.0 — «قوانین و مقررات مالونا»: one long-form legal page with anchor
// deep-links used by the landing footer group «قوانین و مقررات».
// v0.56.0 — the 17 sections are DB-driven and admin-editable (admin.terms).
Route::get('/terms', TermsController::class)->name('terms');

/*
| v0.89.0 — «صفحهٔ خریدِ سریع» (فست‌آوردر) — the SELLER SHARE LINK the
| owner asked for. Short, Instagram-bio-friendly address:
|       دامنه/p/{آیدی محصول}
| The id is the SHARING seller's own product row — the page shows ONLY
| this row's variants (no other seller's offers) and a one-tap
| add-to-cart; variant-less products add directly.
*/
Route::get('/p/{productId}', ProductLanding::class)
    ->whereNumber('productId')
    ->name('product.landing');

// v0.56.0 — «سوالات متداول» full page: every active DB row + live search.
// Homepage teaser section deep-links here.
Route::get('/faq', FaqController::class)->name('faq');

// v0.56.0 — «همهٔ امکانات مالونا»: the ONE linkable page enumerating every
// platform capability (referenced from Instagram bios and support answers).
Route::get('/features', FeaturesController::class)->name('features');

// v0.51.0 — public newsletter signup (landing footer), rate-limited + JSON.
Route::post('/newsletter', [NewsletterController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('newsletter.store');

// v0.53.0 — acquisition funnel: CTA click beacon from the landing buttons
// (navigator.sendBeacon — fire-and-forget, no waiting before navigation).
Route::post('/growth/cta', GrowthCtaController::class)
    ->middleware('throttle:30,1')
    ->name('growth.cta');

/*
|--------------------------------------------------------------------------
| SEO files (v0.33.0 — تنظیمات سئو) — robots.txt / sitemap.xml / llms.txt
|--------------------------------------------------------------------------
| Generated from the settings (no static file in /public, so cPanel's
| .htaccess forwards these to Laravel too). FIX A15: robots/llms bodies are
| cached for 5 minutes like the sitemap (30 min) — they were regenerated
| (settings reads + shop queries) on every crawler hit. The try/catch keeps
| the files answering even when the cache table does not exist yet
| (mid-install), by generating directly.
*/
Route::get('/robots.txt', function () {
    try {
        $txt = Cache::remember('instashop.seo.robots', now()->addMinutes(5), fn () => Seo::robotsTxt());
    } catch (Throwable) {
        $txt = Seo::robotsTxt(); // cache store unavailable (pre-install) → generate as before
    }

    return response($txt, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
})->name('seo.robots');

Route::get('/sitemap.xml', function () {
    if (! Seo::sitemapEnabled()) {
        abort(404);
    }

    return response()
        ->view('seo.sitemap', ['xml' => Cache::remember('instashop.seo.sitemap', now()->addMinutes(30), fn () => Seo::sitemapXml())])
        ->header('Content-Type', 'application/xml; charset=utf-8');
})->name('seo.sitemap');

Route::get('/llms.txt', function () {
    if (! Seo::llmsEnabled()) {
        abort(404);
    }

    try {
        $txt = Cache::remember('instashop.seo.llms', now()->addMinutes(5), fn () => Seo::llmsTxt());
    } catch (Throwable) {
        $txt = Seo::llmsTxt(); // cache store unavailable (pre-install) → generate as before
    }

    return response($txt, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
})->name('seo.llms');

/*
|--------------------------------------------------------------------------
| Bot trap (v0.33.0 — تلهٔ ربات) — decoy scanner URLs
|--------------------------------------------------------------------------
| No human ever types /wp-login.php on an InstaShop site. One touch while
| the trap is armed proves bot intent → the IP is blocked for 24h. When
| the trap is off these paths answer a plain 404 like any unknown route.
*/
foreach (BotTrap::TRAP_PATHS as $trapPath) {
    Route::match(['get', 'post', 'head'], $trapPath.'/{any}', function () use ($trapPath) {
        BotTrap::hit('تلهٔ ربات — /'.ltrim($trapPath, '/'));

        return response()->view('errors.bot-blocked', ['agent' => (string) request()->userAgent()], 403);
    })->where('any', '.*');

    Route::match(['get', 'post', 'head'], $trapPath, function () use ($trapPath) {
        BotTrap::hit('تلهٔ ربات — /'.ltrim($trapPath, '/'));

        return response()->view('errors.bot-blocked', ['agent' => (string) request()->userAgent()], 403);
    });
}

/*
|--------------------------------------------------------------------------
| PWA manifests + latency probe
|--------------------------------------------------------------------------
| Two SEPARATE installable apps (seller / customer) — each with its own
| name, icon and start_url. /ping is a tiny no-store endpoint used by the
| panel to measure connection latency (VPN detection heuristic).
*/
Route::get('/pwa/manifest/seller', [PwaController::class, 'seller'])->name('pwa.manifest.seller');
Route::get('/pwa/manifest/customer', [PwaController::class, 'customer'])->name('pwa.manifest.customer');
Route::get('/ping', fn () => response('pong')->header('Cache-Control', 'no-store'))->name('ping');

/*
|--------------------------------------------------------------------------
| Admin panel  (desktop-first, responsive)  — guard: admin
|--------------------------------------------------------------------------
*/
// admin.no-store: the panel is NEVER stored by LiteSpeed/browser caches —
// a cached admin page would be served without PHP, defeating the
// self-healing deploy middleware (see AdminNoStore docblock).

Route::prefix('admin')->name('admin.')->middleware('admin.no-store')->group(function () {
    Route::middleware('panel.guest')->group(function () {
        Route::get('/login', Login::class)->name('login');
    });

    Route::middleware(['panel.auth', 'admin.permission'])->group(function () {
        Route::get('/', Dashboard::class)->name('dashboard');

        // ── Growth funnel (v0.53.0 — قیف جذب فروشنده + نگهداشت) ──
        Route::get('/growth', GrowthDashboard::class)->name('growth');

        // ── Public content managers (v0.56.0): /terms sections + FAQ rows ──
        Route::get('/terms', TermsManager::class)->name('terms');
        Route::get('/faqs', FaqManager::class)->name('faqs');

        // ── Features catalog (v0.57.0 — groups + items of the /features page) ──
        Route::get('/features', FeaturesManager::class)->name('features');

        // ── Activity trail (فعالیت‌های اخیر — audit log) ──
        Route::get('/activity', ActivityPage::class)->name('activity');

        // ── Notifications (همهٔ اتفاق‌های سایت + پوش موبایل/سیستم) ──
        Route::get('/notifications', NotificationsPage::class)->name('notifications');
        Route::post('/notifications/subscribe', [PushSubscriptionController::class, 'store'])->name('notifications.subscribe');
        Route::delete('/notifications/subscribe', [PushSubscriptionController::class, 'destroy'])->name('notifications.unsubscribe');

        // ── Users management ──
        Route::get('/users/sellers', SellersIndex::class)->name('users.sellers');
        Route::get('/users/sellers/{seller}', SellerShow::class)->name('users.sellers.show');

        // ── v0.84.0 — اسکن مدارک احراز هویت روی دیسک خصوصی local است؛ فقط
        //    ادمین (گارد این مسیر) می‌تواند آن را inline ببیند ──
        Route::get('/users/sellers/verification-files/{file}', AdminVerificationFileView::class)
            ->whereNumber('file')
            ->name('users.sellers.verification-file');

        Route::get('/users/customers', CustomersIndex::class)->name('users.customers');
        Route::get('/users/customers/{customer}', CustomerShow::class)->name('users.customers.show');

        // ── Catalog management (shops & products) ──
        Route::get('/shops', ShopsIndex::class)->name('shops');
        Route::get('/shops/{shop}', ShopsShow::class)->name('shops.show');
        Route::get('/categories', AdminCategoriesPage::class)->name('categories');
        Route::get('/products', ProductsIndex::class)->name('products');
        Route::get('/products/create', AdminProductForm::class)->name('products.create');
        Route::get('/products/{product}/edit', AdminProductForm::class)->name('products.edit');
        Route::get('/discounts', DiscountsIndex::class)->name('discounts');

        // ── کاتالوگ مشترک (v0.79.0): کنترل گروه‌های محصول تکراری + تنوع‌های
        //    فروشندگان پیوسته — ادغام/جداسازی گروه، فعال/غیرفعال/حذف تنوع ──
        Route::get('/catalog', SharedCatalogPage::class)->name('catalog');

        // ── Stories (استوری‌های فروشگاه‌ها — Instagram-style) ──
        Route::get('/stories', StoriesPage::class)->name('stories');

        // ── Home hero slider (اسلایدر صفحهٔ اصلی مشتری) ──
        Route::get('/slider', SliderPage::class)->name('slider');

        // ── Home banner cards (بنرهای ردیف زیر اسلایدر) ──
        Route::get('/banners', BannersPage::class)->name('banners');

        // ── Platform income (کمیسیون‌های دریافتی — batch 81) ──
        Route::get('/income', IncomePage::class)->name('income');

        // ── Seller subscriptions (پلن‌های اشتراک + مدیریت اشتراک‌ها — v0.22.0) ──
        Route::get('/plans', PlansPage::class)->name('plans');
        Route::get('/subscriptions', SubscriptionsPage::class)->name('subscriptions');

        // ── Bump plans (طرح‌های نردبان — v0.24.0, dedicated page) ──
        Route::get('/bump-plans', BumpPlansPage::class)->name('bump.plans');

        // ── Finance center: financial reports + settlements + withdrawals ──
        Route::get('/finance', FinancePage::class)->name('finance');
        Route::get('/settlements', SettlementsPage::class)->name('settlements');
        Route::get('/withdrawals', WithdrawalsPage::class)->name('withdrawals');

        // ── Locations (استان‌ها و شهرها — add/remove ONLY here) ──
        Route::get('/locations', LocationsPage::class)->name('locations');

        // ── Admin profile (ویرایش پروفایل مدیر + تغییر رمز) ──
        Route::get('/profile', AdminProfilePage::class)->name('profile');

        // ── Orders management ──
        Route::get('/orders', OrdersIndex::class)->name('orders');
        Route::get('/orders/{order}', OrderShow::class)->name('orders.show');

        // ── Support tickets (تیکت پشتیبانی مشتریان و فروشندگان) ──
        Route::get('/tickets', TicketsIndex::class)->name('tickets');
        Route::get('/tickets/{ticket}', TicketShow::class)->name('tickets.show');

        // ── Backups (پشتیبان‌گیری از کل دیتابیس + بارگذاری/بازگردانی) ──
        Route::get('/backups', BackupsPage::class)->name('backups');
        Route::get('/backups/{backup}/download', BackupDownload::class)->name('backups.download');
        Route::post('/backups/upload', [BackupUpload::class, 'store'])->name('backups.upload');

        // ── Settings hub: ONE sidebar menu, sections rendered inside the
        //    page itself (عمومی / ظاهر / پیامک / درگاه پرداخت). Old
        //    sub-routes redirect here and keep their names so existing
        //    role permissions stay valid.
        Route::get('/settings', SettingsHub::class)->name('settings');

        Route::get('/settings/general', fn () => redirect()->route('admin.settings', ['tab' => 'general']))
            ->name('settings.general');
        Route::get('/settings/appearance', fn () => redirect()->route('admin.settings', ['tab' => 'appearance']))
            ->name('settings.appearance');
        Route::get('/settings/sms', fn () => redirect()->route('admin.settings', ['tab' => 'sms']))
            ->name('settings.sms');

        // ── v0.94.0 — «ربات بله»: shareable address for the hub's Bale
        //    section (connection + message templates on ONE page).
        Route::get('/settings/bale', fn () => redirect()->route('admin.settings', ['tab' => 'bale']))
            ->name('settings.bale');

        // ── SMS template center: STANDALONE page (outside the settings
        //    hub sidebar) — reached only from «پیامک و پرووایدر» section.
        Route::get('/settings/sms/templates', SmsTemplatesCenter::class)->name('settings.sms.templates');
        Route::get('/settings/payment', fn () => redirect()->route('admin.settings', ['tab' => 'payment']))
            ->name('settings.payment');

        // ── تراکنش‌های بانکی: STANDALONE section (v0.28.0) — the payment
        //    events feed moved OUT of the gateway settings page.
        Route::get('/payment-logs', PaymentLogsPage::class)->name('payment.logs');

        // ── تسویه اقساطی: STANDALONE section (v0.30.0) — the monthly
        //    settlement ledger of the BNPL gateways (دیجی‌پی/اسنپ‌پی/ترب‌پی)
        //    + واریز دستی + وضعیت کران.
        Route::get('/bnpl-settlements', BnplSettlementsPage::class)->name('bnpl.settlements');

        // ── تنظیمات پرداخت اقساطی: STANDALONE section (v0.31.0) — the
        //    per-gateway policy cards (دورهٔ تسویهٔ هر ۱/۲/۳ ماه + روزِ ماه +
        //    خودکار/دستی + پنجرهٔ مبلغ + مدارک + آیکون).
        Route::get('/bnpl-settings', BnplSettingsPage::class)->name('bnpl.settings');
        Route::get('/settings/stories', fn () => redirect()->route('admin.settings', ['tab' => 'stories']))
            ->name('settings.stories');
        // ── بازار پکیج‌ها: STANDALONE section (v0.34.0) — the packages
        //    marketplace (browse/purchase/install) + installed management.
        Route::get('/packages', MarketIndex::class)->name('packages');
        Route::get('/packages/installed', InstalledPackages::class)->name('packages.installed');
        Route::get('/packages/payment/callback', App\Livewire\Admin\Packages\PaymentCallback::class)->name('packages.payment.callback');

        // ── Managers: admins list (and roles live under access.roles) ──
        Route::get('/admins', AdminsIndex::class)->name('admins');

        // ── Access control: roles & permissions ──
        Route::get('/access/roles', RolesIndex::class)->name('access.roles');

        // ── Developer: settings (cron, maintenance, updates, migrations) ──
        //    Developer pages are super-admin ONLY (سازنده) — they are
        //    intentionally NOT registered in config/admin-permissions.php
        //    so no role can ever grant them.
        Route::get('/developer/settings', DeveloperSettings::class)->name('developer.settings');
        Route::get('/developer/logs', SystemLogs::class)->name('developer.logs');

        Route::post('/logout', PanelLogout::class)->name('logout');
    });
});

/*
|--------------------------------------------------------------------------
| Seller panel  (mobile app shell)  — guard: seller
|--------------------------------------------------------------------------
*/
Route::prefix('seller')->name('seller.')->group(function () {
    Route::middleware('panel.guest')->group(function () {
        Route::get('/login', PhoneAuth::class)->name('login');
    });

    Route::middleware('panel.auth')->group(function () {
        Route::get('/', Home::class)->name('home');

        // ── Phase 3: My Shop (catalog management) ──
        Route::get('/shop', ShopIndex::class)->name('shop');
        Route::get('/shop/edit', ShopEdit::class)->name('shop.edit');

        // ── محصولات مستثنی اقساطی (v0.32.0) — products pulled OUT of
        // installment selling; only meaningful once a BNPL gateway is on ──
        Route::get('/installment-products', InstallmentProducts::class)->name('installment.products');

        Route::get('/shop/attributes', AttributeManager::class)->name('shop.attributes');
        Route::get('/products/create', ProductForm::class)->name('products.create');

        // ── کاتالوگ مشترک (v0.78.0): جلوگیری از محصول تکراری — فروشنده کالای
        //    موجود را می‌بیند و با «شما هم بفروشید» فقط تنوع‌های خودش را اضافه می‌کند ──
        Route::get('/catalog', CatalogIndex::class)->name('catalog');
        Route::get('/products/join/{join}', ProductForm::class)->name('products.join')->whereNumber('join');

        Route::get('/products/{product}/edit', ProductForm::class)->name('products.edit');

        // ── Downloadable product files (private disk, seller-only) ──
        Route::get('/products/files/{file}/download', ProductFileDownload::class)
            ->name('products.files.download');

        // ── Phase 5: shop orders (read-only) ──
        Route::get('/orders', SellerOrdersPage::class)->name('orders');

        // ── Wallet (balance + deposits from paid orders + withdrawals) ──
        Route::get('/wallet', WalletPage::class)->name('wallet');

        // ── Subscription plans (اشتراک و ارتقا — v0.22.0) ──
        Route::get('/subscription', SubscriptionPage::class)->name('subscription');

        // ── Product bumps (نردبان — v0.23.0, Divar-style top placement) ──
        Route::get('/bump', BumpPage::class)->name('bump');

        // ── Wallet deposit via payment gateway (v0.24.0) ──
        Route::get('/wallet/deposit/{deposit}/go', WalletDepositGo::class)
            ->whereNumber('deposit')
            ->name('wallet.deposit.go');

        // ── Bank cards (profile + wallet destination accounts) ──
        Route::get('/cards', BankCardsPage::class)->name('cards');

        // ── Shipping methods (روش‌های ارسال فروشگاه) ──
        Route::get('/shipping', ShippingPage::class)->name('shipping');

        // ── Storefront filters (فیلترینگ صفحهٔ فروشگاه) ──
        Route::get('/filters', FilteringManager::class)->name('filters');

        // ── Discount codes (کدهای تخفیف فروشگاه) ──
        Route::get('/discounts', DiscountIndex::class)->name('discounts');
        Route::get('/discounts/create', DiscountForm::class)->name('discounts.create');
        Route::get('/discounts/{discount}/edit', DiscountForm::class)->name('discounts.edit');

        // ── Stories (استوری‌های فروشگاه — Instagram-style) ──
        Route::get('/stories', SellerStoriesPage::class)->name('stories');

        // ── Reports (orders & product-visit analytics) ──
        Route::get('/reports', ReportsPage::class)->name('reports');
        Route::get('/reports/product-views', ProductViewsPage::class)->name('reports.views');
        Route::get('/reports/story-views', StoryViewsPage::class)->name('reports.story-views');

        // ── Shop analytics (تحلیل و رشد فروشگاه — v0.56.0, seller-side funnel) ──
        Route::get('/analytics', AnalyticsPage::class)->name('analytics');

        // ── Seller notifications (فقط اعلان‌های خود فروشنده + پوش موبایل/سیستم) ──
        Route::get('/notifications', SellerNotificationsPage::class)->name('notifications');
        Route::post('/notifications/subscribe', [PushSubscriptionController::class, 'store'])->name('notifications.subscribe');
        Route::delete('/notifications/subscribe', [PushSubscriptionController::class, 'destroy'])->name('notifications.unsubscribe');

        // ── Support tickets (گفتگو با پشتیبانی مدیر) ──
        Route::get('/support', TicketsPage::class)->name('support');
        Route::get('/support/{ticket}', TicketShowPage::class)->name('support.show');

        // ── Seller profile (identity, shortcuts, theme, logout) ──
        Route::get('/profile', SellerProfilePage::class)->name('profile');

        // ── v0.84.0 — «اطلاعات شخصی» (احراز هویت فروشنده) — فقط وقتی که
        //    مدیر «دریافت مدارک و مجوزها» را روشن کرده باشد واقعاً رندر می‌شود ──
        Route::get('/profile/identity', SellerIdentityPage::class)->name('profile.identity');
        Route::get('/profile/identity/files/{file}', SellerVerificationFileView::class)
            ->whereNumber('file')
            ->name('profile.identity.file');

        Route::get('/guide', GuidePage::class)->name('guide');

        Route::post('/logout', PanelLogout::class)->name('logout');
    });

    /*
     | Gateway callback for WALLET DEPOSITS — public (banks redirect
     | browsers here; the deposit is identified by id + its stored gateway
     | reference and an HMAC token, not by the session).
     */
    Route::match(['get', 'post'], '/wallet/deposit/callback', WalletDepositCallback::class)
        ->middleware('throttle:60,1')
        ->name('wallet.deposit.callback');
});

/*
|--------------------------------------------------------------------------
| Customer shop  (mobile app shell)
|--------------------------------------------------------------------------
| Browsing (خانه، دسته‌بندی، محصول، سبد خرید) is PUBLIC — the login wall
| stands only at checkout, orders, favorites and profile.
*/
Route::prefix('shop')->name('shop.')->group(function () {
    Route::middleware('panel.guest')->group(function () {
        Route::get('/login', PhoneLogin::class)->name('login');
    });

    /*
     | ─────────────────────────────────────────────────────────────
     |  PUBLIC customer-app pages — NO login required.
     |
     |  Guests browse the home feed and categories, open product
     |  pages and fill their cart freely (the guest cart rides a
     |  shared domain cookie); the login wall stands only at
     |  «ادامه و پرداخت» (checkout) and the account pages below.
     | ─────────────────────────────────────────────────────────────
     */
    Route::get('/', CustomerHome::class)->name('home');
    Route::get('/categories', CategoriesPage::class)->name('categories');
    Route::get('/categories/{category}', CategoryShowPage::class)->whereNumber('category')->name('categories.show');
    Route::get('/cart', CartPage::class)->name('cart');

    /*
     | Legacy numeric product links (/shop/product/{id}) — 301-redirect
     | to the new slug address دامنه/shop/{آیدی اینستا}/{اسلاگ} so
     | already-shared links keep working.
     */
    Route::get('/product/{productId}', function (int $productId) {
        $product = Product::query()
            ->where('status', 'published')
            ->whereHas('shop', fn ($q) => $q->publiclyVisible())
            ->with(['shop.seller'])
            ->find($productId);

        abort_if(! $product, 404);

        // A shop without any instagram handle has no storefront URL —
        // publicUrl() falls back to THIS route → a redirect to itself
        // would loop forever; 404 instead.
        $target = $product->publicUrl();
        abort_if($target === route('shop.product.show', ['productId' => $productId]), 404);

        return redirect()->to($target, 301);
    })->name('product.show');

    Route::middleware('panel.auth')->group(function () {
        Route::get('/favorites', FavoritesPage::class)->name('favorites');
        Route::get('/profile', ProfilePage::class)->name('profile');
        Route::get('/addresses', AddressesPage::class)->name('addresses');

        // ── v0.70.0 — کیف پول مشتری + کارت بانکی من (W1/W2) ──
        // واریز از درگاه / برداشت به کارت / گردش حساب؛ فقط یک کارت.
        Route::get('/wallet', CustomerWalletPage::class)->name('wallet');
        Route::get('/cards', CustomerBankCardsPage::class)->name('cards');

        // ── Phase 5: checkout & orders ──
        // Login is required HERE (at checkout) — browsing and filling the
        // cart is open to guests.
        Route::get('/checkout', CheckoutPage::class)->name('checkout');
        Route::get('/orders', OrdersPage::class)->name('orders');
        Route::get('/orders/{order}', OrderDetailPage::class)->name('orders.show');

        // ── Support tickets (گفتگو با پشتیبانی مدیر) ──
        Route::get('/support', CustomerTicketsPage::class)->name('support');
        Route::get('/support/{ticket}', CustomerTicketShowPage::class)->name('support.show');

        Route::get('/payment/{order}/go', PaymentRedirect::class)->name('payment.go');
        Route::get('/payment/{order}/result', OrderResultPage::class)->name('payment.result');

        // ── v0.70.0 — wallet deposit hand-off (auth'd customer only) ──
        Route::get('/wallet/deposit/{deposit}/go', CustomerWalletDepositGo::class)
            ->whereNumber('deposit')
            ->name('wallet.deposit.go');

        Route::post('/logout', PanelLogout::class)->name('logout');
    });

    /*
     | Gateway callback for CUSTOMER wallet deposits — public (banks
     | redirect browsers here; the deposit is identified by id + its stored
     | gateway reference and an HMAC token, not by the session).
     */
    Route::match(['get', 'post'], '/wallet/deposit/callback', CustomerWalletDepositCallback::class)
        ->middleware('throttle:60,1')
        ->name('wallet.deposit.callback');

    /*
     | Gateway callback — public (banks POST/redirect from outside our
     | panel.auth flow; the order is identified by its gateway reference,
     | not by the session). Same browser keeps the customer cookie anyway.
     */
    Route::match(['get', 'post'], '/payment/callback', PaymentCallback::class)
        ->middleware('throttle:60,1')
        ->name('payment.callback');

    /*
     | Legacy customer-app shop links (/shop/s/{slug}) — 301-redirect
     | to the new public storefront so already-shared links keep working.
     |
     | MUST be registered BEFORE the catch-all /{instagram}/{slug}
     | product route — otherwise «s» would be treated as an instagram
     | handle and every legacy shop link would 404.
     */
    Route::get('/s/{slug}', function (string $slug) {
        $shop = Shop::query()->publiclyVisible()->where('slug', $slug)->first();

        abort_if(! $shop, 404);

        $handle = $shop->seller?->instagram_username ?: $shop->instagram_username;

        abort_if(! $handle, 404);

        // v0.69.0 — legacy links consolidate onto the direct address form
        return redirect()->to(route('storefront.root', ['instagram' => $handle]), 301);
    })->name('store.show');

    /*
     | ─────────────────────────────────────────────────────────────
     |  PUBLIC product page inside a storefront — no login required.
     |
     |  Address shape requested by the seller community:
     |      دامنه/shop/{آیدی اینستا}/{اسلاگ محصول}
     |  Registered AFTER every specific /shop/* route above so real
     |  app pages (cart, checkout, orders, …) always win.
     | ─────────────────────────────────────────────────────────────
     */
    Route::get('/{instagram}/{slug}', ProductShow::class)->name('storefront.product');

    /*
     | ─────────────────────────────────────────────────────────────
     |  PUBLIC seller storefront — no login required.
     |
     |  The seller's shop front page lives at the seller's instagram
     | handle:  دامنه/shop/{آیدی اینستا}
     | (the bare  دامنه/{آیدی اینستا}  form is served by the fallback
     | route at the bottom of this file).
     |
     | Registered AFTER every specific /shop/* route above, so real
     | app pages (cart, profile, …) always win; any other single
     | segment is treated as an instagram handle.
     | ─────────────────────────────────────────────────────────────
     */
    Route::get('/{instagram}', StorefrontShow::class)->name('storefront');
});

/*
|--------------------------------------------------------------------------
| Session-isolation probes (LOCAL ONLY) — health check for panel sessions
|--------------------------------------------------------------------------
*/
if (app()->isLocal()) {
    $probe = fn (string $panel) => function () use ($panel) {
        $prev = session('probe');
        $now = 'hit-'.substr((string) microtime(true), -6);

        session(['probe' => $now]);

        return response()->json([
            'panel' => $panel,
            'cookie' => config('session.cookie'),
            'table' => config('session.table'),
            'previous_hit' => $prev,
            'this_hit' => $now,
        ]);
    };

    Route::get('/admin/__probe', $probe('admin'));
    Route::get('/seller/__probe', $probe('seller'));
    Route::get('/shop/__probe', $probe('customer'));

    // Simulates a Livewire AJAX call: panel is resolved from the
    // X-Instashop-Panel header or the Referer path (not from the URI).
    Route::get('/livewire/__probe', fn () => response()->json([
        'cookie' => config('session.cookie'),
        'table' => config('session.table'),
    ]));
}

/*
|--------------------------------------------------------------------------
| Direct storefront address —  دامنه/{آیدی اینستا}
|--------------------------------------------------------------------------
| The user-preferred, shortest shareable form (v0.69.0 — the owner asked
| for the direct form EVERYWHERE: «فرانت و فروشگاه‌ها … حتماً باید روت shop
| قبل آیدی اینستا باشه» → the shortest form must be the generated one).
|
| Conflict check (why this is safe):
|   • every static root path (/, terms, faq, features, robots.txt,
|     sitemap.xml, llms.txt, ping, pwa/*) is registered BEFORE this line
|     and Laravel matches in registration order → they always win;
|   • the /admin, /seller and /shop prefix groups are registered earlier
|     too, so /admin…, /seller…, /shop… never fall into the handle;
|   • Livewire registers /livewire/* routes during provider boot — i.e.
|     BEFORE web.php routes load — and every one of them is 2+ segments
|     anyway (update POST, livewire.js GET);
|   • static files (sw.js, offline.html, favicon.ico, manifest, build/*,
|     storage/*) are served by the web server before the router, and
|     anything 2+ segments simply does not match a single-segment route;
|   • anything left over still lands on the Route::fallback below, so an
|     unknown single segment behaves exactly like before (shop → storefront,
|     else a regular 404).
|
| A shop whose handle equals a reserved word (terms, faq, …) keeps its
| working /shop/{handle} address — the handles are instagram usernames, so
| collisions with app words are practically impossible.
*/
Route::get('/{instagram}', StorefrontShow::class)
    ->where('instagram', '[A-Za-z0-9._]+')
    ->name('storefront.root');

Route::fallback(StorefrontShow::class);
