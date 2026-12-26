<?php

namespace App\Livewire\Admin\Developer;

use App\Livewire\Admin\Concerns\GuardsSuperAdmin;
use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\Setting;
use App\Services\PackageApiException;
use App\Services\PackageApiService;
use App\Support\ActivityLogger;
use App\Support\BotTrap;
use App\Support\EnvEditor;
use App\Support\Fmt;
use App\Support\JDate;
use App\Support\MigrationInspector;
use App\Support\Phone;
use App\Support\SchemaReady;
use App\Support\Version;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin — Developer settings («تنظیمات برنامه‌نویس»), tabbed:
 *
 *  1. Cron job      — is the scheduler alive? (heartbeat setting), the
 *                     exact cPanel commands with detected paths, and the
 *                     shared-hosting "two cron jobs" queue mode toggle.
 *  2. Maintenance   — close the site for visitors with a secret bypass URL.
 *  3. Updates       — compare the installed version against the latest
 *                     GitHub release of the project.
 *  4. Other         — «تنظیمات دیگر»: development mode (show detailed
 *                     errors), cache clearing tools, and the pending
 *                     migrations section (tables + fields, statically
 *                     parsed) with a one-click "run" button that also
 *                     applies the seeders. The migrations part disappears
 *                     when everything is migrated.
 *  5. Security      — «امنیت»: force HTTPS, admin panel IP allow-list,
 *                     admin login lockout, session lifetime and security
 *                     response headers.
 */
#[Layout('layouts.admin-slot')]
#[Title('تنظیمات برنامه‌نویس')]
class DeveloperSettings extends Component
{
    use GuardsSuperAdmin;
    use NotifiesOnValidation;

    /* ── Cron ── */
    public bool $sharedHostingCronEnabled = false;

    /* ── Maintenance ── */
    public bool $maintenanceEnabled = false;

    public string $maintenanceSecret = '';

    public string $maintenanceTitle = '';

    public string $maintenanceDescription = '';

    /* ── Updater ── */
    public bool $checking = false;

    public ?array $updateInfo = null;

    /* ── Other: dev mode / cache ── */
    public bool $devMode = false;

    public bool $clearingCache = false;

    /* ── APP_ENV — محیط برنامه (written into .env) ── */
    public string $appEnv = 'production';

    public bool $savingAppEnv = false;

    /* ── بازار پکیج‌ها — کلیدهای سرور مرکزی (v0.34.1) ── */
    public string $packagesApiToken = '';

    public string $packagesProjectKey = '';

    public bool $savingPackageKeys = false;

    /** v0.34.2 — نتیجهٔ «تست اتصال به بازار» (ok/message/detail/subscription). */
    public ?array $packagesTestResult = null;

    public bool $testingPackages = false;

    /* ── Migrations ── */
    public bool $runningMigrations = false;

    /* ── Security ── */
    public bool $forceHttps = false;

    public bool $securityHeaders = false;

    public bool $securityHstsEnabled = true;

    public bool $botBlocking = false;

    public string $botDenyList = '';

    public string $adminIpWhitelist = '';

    public int $loginMaxAttempts = 5;

    public int $loginLockoutMinutes = 10;

    public int $sessionLifetime = 120;

    /* ── Security v0.33.0 — ربات‌گیر (کپچا) ── */
    public bool $captchaEnabled = false;

    /** context => enabled toggle (six enforcement points) */
    public array $captchaContexts = [
        'admin_login' => false,
        'register' => false,
        'seller_login' => false,
        'customer_login' => false,
        'comments' => false,
        'forgot_password' => false,
    ];

    /** context => driver (image | math | hcaptcha | turnstile | recaptcha) */
    public array $captchaDrivers = [
        'admin_login' => 'image',
        'register' => 'image',
        'seller_login' => 'image',
        'customer_login' => 'image',
        'comments' => 'image',
        'forgot_password' => 'image',
    ];

    public string $captchaHcaptchaSiteKey = '';

    public string $captchaHcaptchaSecret = '';

    public string $captchaTurnstileSiteKey = '';

    public string $captchaTurnstileSecret = '';

    public string $captchaRecaptchaSiteKey = '';

    public string $captchaRecaptchaSecret = '';

    public int $captchaMathOperands = 2;

    public int $securityTimeTrapSeconds = 0;

    /* ── هانی‌پات + تلهٔ ربات ── */
    public bool $securityHoneypotEnabled = true;

    public bool $securityBotTrapEnabled = false;

    /* ── قفل تلاش‌ها (brute-force) ── */
    public bool $securityLockoutEnabled = true;

    public int $securityLockoutAdminMax = 5;

    public int $securityLockoutAdminMinutes = 15;

    public int $securityLockoutCustomerMax = 5;

    public int $securityLockoutCustomerMinutes = 10;

    public int $securityLockoutCommentsMax = 5;

    public int $securityLockoutCommentsMinutes = 10;

    /* ── ورود دومرحله‌ای مدیر (2FA) ── */
    public bool $adminTwoFactorEnabled = false;

    public string $adminTwoFactorChannel = 'email';

    public string $adminTwoFactorPhone = '';

    public function mount(): void
    {
        $this->sharedHostingCronEnabled = (bool) Setting::get('developer.queue_shared_hosting');
        $this->maintenanceEnabled = (bool) Setting::get('developer.maintenance.enabled');
        $this->maintenanceSecret = (string) Setting::get('developer.maintenance.secret', '');
        $this->maintenanceTitle = (string) Setting::get('developer.maintenance.title', 'در حال بروزرسانی هستیم!');
        $this->maintenanceDescription = (string) Setting::get('developer.maintenance.description', 'در حال بروزرسانی وبسایت هستیم لطفاً دقایقی بعد مراجعه کنید. از صبر و شکیبایی شما متشکریم.');

        if ($this->maintenanceSecret === '') {
            $this->maintenanceSecret = strtoupper(bin2hex(random_bytes(6)));
        }

        $this->updateInfo = $this->cachedUpdateInfo();

        /* ── Other ── */
        $this->devMode = (bool) Setting::get('developer.dev_mode');

        /* ── بازار پکیج‌ها — DB setting wins over the .env fallback so the
             admin can enter the credentials from the panel (cPanel hosts
             make .env edits painful). Empty DB value = show the env value. ── */
        $this->packagesApiToken = (string) Setting::get('packages.api_token', (string) config('packages.api.token', ''));
        $this->packagesProjectKey = (string) Setting::get('packages.project_key', (string) config('packages.api.project_key', ''));

        /* ── APP_ENV — the .env file is the source of truth (fallback: runtime config) ── */
        $this->appEnv = EnvEditor::get('APP_ENV') ?: (string) config('app.env', 'production');

        if (! in_array($this->appEnv, ['production', 'staging', 'local'], true)) {
            $this->appEnv = 'production';
        }

        /* ── Security ── */
        $this->forceHttps = (bool) Setting::get('security.force_https');
        $this->securityHeaders = (bool) Setting::get('security.headers_enabled', true);
        $this->securityHstsEnabled = (bool) Setting::get('security.hsts_enabled', true);
        $this->botBlocking = (bool) Setting::get('security.bot_blocking');
        $this->botDenyList = (string) Setting::get('security.bot_deny_list', '');
        $this->adminIpWhitelist = (string) Setting::get('security.admin_ip_whitelist', '');
        $this->loginMaxAttempts = max(3, (int) Setting::get('security.login_max_attempts', 5));
        $this->loginLockoutMinutes = max(1, (int) Setting::get('security.login_lockout_minutes', 10));
        $this->sessionLifetime = (int) Setting::get('security.session_lifetime', (int) config('session.lifetime', 120));

        /* ── Security v0.33.0 ── */
        $this->captchaEnabled = (bool) Setting::get('security.captcha.enabled', false);

        foreach ($this->captchaContexts as $context => $default) {
            $this->captchaContexts[$context] = (bool) Setting::get('security.captcha.'.$context, false);
            $driver = (string) Setting::get('security.captcha.driver.'.$context, 'image');
            $this->captchaDrivers[$context] = in_array($driver, ['image', 'math', 'hcaptcha', 'turnstile', 'recaptcha'], true)
                ? $driver
                : 'image';
        }

        $this->captchaHcaptchaSiteKey = (string) Setting::get('security.captcha.hcaptcha_site_key', '');
        $this->captchaHcaptchaSecret = (string) Setting::get('security.captcha.hcaptcha_secret', '');
        $this->captchaTurnstileSiteKey = (string) Setting::get('security.captcha.turnstile_site_key', '');
        $this->captchaTurnstileSecret = (string) Setting::get('security.captcha.turnstile_secret', '');
        $this->captchaRecaptchaSiteKey = (string) Setting::get('security.captcha.recaptcha_site_key', '');
        $this->captchaRecaptchaSecret = (string) Setting::get('security.captcha.recaptcha_secret', '');
        $this->captchaMathOperands = max(2, min(4, (int) Setting::get('security.captcha.math_operands', 2)));
        $this->securityTimeTrapSeconds = max(0, min(30, (int) Setting::get('security.time_trap_seconds', 0)));
        $this->securityHoneypotEnabled = (bool) Setting::get('security.honeypot_enabled', true);
        $this->securityBotTrapEnabled = (bool) Setting::get('security.bot_trap.enabled', false);
        $this->securityLockoutEnabled = (bool) Setting::get('security.lockout.enabled', true);
        $this->securityLockoutAdminMax = (int) Setting::get('security.lockout.admin.max', $this->loginMaxAttempts);
        $this->securityLockoutAdminMinutes = (int) Setting::get('security.lockout.admin.minutes', $this->loginLockoutMinutes);
        $this->securityLockoutCustomerMax = (int) Setting::get('security.lockout.customer.max', 5);
        $this->securityLockoutCustomerMinutes = (int) Setting::get('security.lockout.customer.minutes', 10);
        $this->securityLockoutCommentsMax = (int) Setting::get('security.lockout.comments.max', 5);
        $this->securityLockoutCommentsMinutes = (int) Setting::get('security.lockout.comments.minutes', 10);
        $this->adminTwoFactorEnabled = (bool) Setting::get('security.two_factor.enabled', false);
        $channel = (string) Setting::get('security.two_factor.channel', 'email');
        $this->adminTwoFactorChannel = in_array($channel, ['email', 'sms', 'both'], true) ? $channel : 'email';
        $this->adminTwoFactorPhone = (string) Setting::get('security.two_factor.admin_phone', '');
    }

    /* ══════════════════════════ CRON ══════════════════════════ */

    /** Raw last heartbeat stamp or null. */
    public function cronLastRun(): ?string
    {
        if (! SchemaReady::check('settings')) {
            return null;
        }

        return Setting::get('developer.cron_last_run');
    }

    /** Cron is active while the heartbeat is younger than the grace period. */
    public function cronActive(): bool
    {
        $last = $this->cronLastRun();

        if (! $last) {
            return false;
        }

        $ts = strtotime($last);

        return $ts !== false && (time() - $ts) <= (int) config('instashop.cron_heartbeat_seconds', 130);
    }

    /** Real paths detected on THIS server (host must adapt them if needed). */
    public function cronCommands(): array
    {
        $php = trim((string) \PHP_BINARY) ?: 'php';
        $base = base_path();

        $schedule = "* * * * * cd {$base} && {$php} artisan schedule:run >> /dev/null 2>&1";
        $queue = "* * * * * cd {$base} && {$php} artisan queue:work database --tries=3 --sleep=3 --stop-when-empty";

        return [$schedule, $queue];
    }

    public function saveCron(): void
    {
        $before = ['developer.queue_shared_hosting' => (bool) Setting::get('developer.queue_shared_hosting', false)];

        Setting::set('developer.queue_shared_hosting', $this->sharedHostingCronEnabled ? '1' : '0', 'boolean');

        ActivityLogger::log(
            'settings.updated',
            'تنظیمات کرون جاب ذخیره شد',
            before: $before,
            after: ['developer.queue_shared_hosting' => $this->sharedHostingCronEnabled],
        );

        $this->dispatch('panel-toast', type: 'success', message: 'تنظیمات کرون جاب ذخیره شد.');
    }

    /* ═══════════════════════ MAINTENANCE ═══════════════════════ */

    public function regenerateSecret(): void
    {
        $this->maintenanceSecret = strtoupper(bin2hex(random_bytes(6)));
    }

    public function enableMaintenance(): void
    {
        $this->validateWithToast(fn () => $this->validate([
            'maintenanceSecret' => ['required', 'alpha_num', 'min:6', 'max:32'],
            'maintenanceTitle' => ['required', 'min:3', 'max:120'],
            'maintenanceDescription' => ['nullable', 'max:1000'],
        ], [
            'maintenanceSecret.required' => 'کد مخفی را وارد کنید.',
            'maintenanceTitle.required' => 'عنوان صفحه بروزرسانی را وارد کنید.',
        ]));

        Setting::setMany([
            'developer.maintenance.secret' => $this->maintenanceSecret,
            'developer.maintenance.title' => $this->maintenanceTitle,
            'developer.maintenance.description' => $this->maintenanceDescription,
            'developer.maintenance.enabled' => ['value' => '1', 'type' => 'boolean'],
        ]);

        $this->maintenanceEnabled = true;

        Cache::forget('instashop.settings');

        ActivityLogger::log('system.maintenance', 'حالت بروزرسانی سایت فعال شد — سایت برای بازدیدکنندگان بسته است', after: ['developer.maintenance.enabled' => true]);

        $this->dispatch('panel-toast', type: 'success', message: 'حالت بروزرسانی فعال شد — سایت برای بازدیدکنندگان بسته است.');
    }

    public function disableMaintenance(): void
    {
        Setting::set('developer.maintenance.enabled', '0', 'boolean');
        Cache::forget('instashop.settings');

        $this->maintenanceEnabled = false;

        ActivityLogger::log('system.maintenance', 'حالت بروزرسانی سایت غیرفعال شد — سایت دوباره در دسترس است', after: ['developer.maintenance.enabled' => false]);

        $this->dispatch('panel-toast', type: 'success', message: 'حالت بروزرسانی غیرفعال شد — سایت دوباره در دسترس است.');
    }

    /* ═════════════════════════ UPDATER ═════════════════════════ */

    public function checkUpdate(): void
    {
        $this->checking = true;

        try {
            $this->updateInfo = $this->fetchLatestRelease(force: true);
        } catch (\Throwable $e) {
            $this->updateInfo = ['error' => 'اتصال به GitHub برقرار نشد. '.$e->getMessage()];
        }

        $this->checking = false;
    }

    public function currentVersion(): string
    {
        // v0.34.2 — read straight from the config/app.php FILE so a cached
        // config can never freeze the «نسخهٔ نصبشده» stamp (was stuck 0.21.4).
        return Version::code();
    }

    protected function cachedUpdateInfo(): ?array
    {
        try {
            return $this->fetchLatestRelease(force: false);
        } catch (\Throwable) {
            return ['error' => 'بررسی نسخه جدید ممکن نشد (اتصال به GitHub).'];
        }
    }

    /**
     * @return array{tag: string, name: string, url: string, notes: string, newer: bool}|array{error: string}
     */
    protected function fetchLatestRelease(bool $force): array
    {
        $repo = (string) config('instashop.update_repo', 'codivon/insta-shop');
        $cacheKey = 'instashop.latest-release';

        $data = $force
            ? null
            : Cache::get($cacheKey);

        if (! is_array($data)) {
            $response = Http::timeout(10)
                ->withUserAgent('InstaShop-Updater')
                ->accept('application/vnd.github+json')
                ->get("https://api.github.com/repos/{$repo}/releases/latest");

            if (! $response->successful()) {
                if ($force) {
                    return ['error' => 'دریافت اطلاعات نسخه از GitHub ناموفق بود. (کد '.$response->status().')'];
                }

                return ['error' => 'بررسی نسخه جدید ممکن نشد (اتصال به GitHub).'];
            }

            $data = [
                'tag' => (string) $response->json('tag_name', ''),
                'name' => (string) $response->json('name', ''),
                'url' => (string) $response->json('html_url', ''),
                'notes' => mb_substr((string) $response->json('body', ''), 0, 1200),
            ];

            Cache::put($cacheKey, $data, now()->addMinutes((int) config('instashop.update_cache_minutes', 60)));
        }

        $latest = ltrim($data['tag'], 'vV');

        $data['newer'] = $latest !== '' && version_compare($latest, Version::code(), '>');

        return $data;
    }

    /* ══════════════════════ OTHER — DEV MODE ══════════════════════ */

    public function toggleDevMode(): void
    {
        // $this->devMode already holds the NEW value (wire:model synced it
        // before this change-handler ran) — persist it as-is.
        Setting::set('developer.dev_mode', $this->devMode ? '1' : '0', 'boolean');

        // APP_DEBUG must mirror dev mode IN THE .env FILE so the choice
        // survives redeploys and config caches (bug: it only lived in the
        // settings table before).
        [$ok, $error] = EnvEditor::set('APP_DEBUG', $this->devMode ? 'true' : 'false');

        // NOTE: deliberately NOT flipping config('app.debug') for the current
        // request. Flipping debug ON mid-request makes Livewire's profiling
        // code reference an unassigned $start variable and the whole update
        // crashes with "Undefined variable $start" (settings save, but the
        // success flash never reaches the browser). EnvEditor already cleared
        // the config caches, so the very next request sees the new value.

        if (! $ok) {
            $this->dispatch('panel-toast', type: 'error', message: 'حالت توسعه‌ای در تنظیمات ذخیره شد اما نوشتن APP_DEBUG در فایل .env ناموفق بود: '.$error);

            return;
        }

        ActivityLogger::log(
            'settings.updated',
            $this->devMode ? 'حالت توسعه‌ای (نمایش جزئیات خطاها) فعال شد' : 'حالت توسعه‌ای (نمایش جزئیات خطاها) غیرفعال شد',
            before: ['developer.dev_mode' => ! $this->devMode, 'APP_DEBUG' => $this->devMode ? 'false' : 'true'],
            after: ['developer.dev_mode' => $this->devMode, 'APP_DEBUG' => $this->devMode ? 'true' : 'false'],
        );

        $this->dispatch('panel-toast', type: 'success', message: $this->devMode
            ? 'حالت توسعه‌ای فعال شد — از این پس جزئیات کامل خطاها نمایش داده می‌شود. پس از رفع مشکل آن را خاموش کنید.'
            : 'حالت توسعه‌ای غیرفعال شد — خطاها به‌صورت کلی نمایش داده می‌شوند.');
    }

    /* ════════════════════ OTHER — APP ENV ════════════════════ */

    /**
     * Save «محیط برنامه» — writes APP_ENV into the .env FILE and mirrors
     * APP_DEBUG with it (production/staging hide errors, local shows them).
     */
    public function saveAppEnv(): void
    {
        $this->savingAppEnv = true;

        $env = in_array($this->appEnv, ['production', 'staging', 'local'], true)
            ? $this->appEnv
            : 'production';

        [$ok, $error] = EnvEditor::setMany([
            'APP_ENV' => $env,
            'APP_DEBUG' => $env === 'local' ? 'true' : 'false',
        ]);

        $this->savingAppEnv = false;

        if (! $ok) {
            $this->dispatch('panel-toast', type: 'error', message: 'نوشتن محیط برنامه در فایل .env ناموفق بود: '.$error);

            return;
        }

        // NOTE: like toggleDevMode, no mid-request config() flip here — the
        // written .env + config:clear apply from the next request onward.

        // Dev-mode toggle in the UI mirrors the new APP_DEBUG.
        Setting::set('developer.dev_mode', $env === 'local' ? '1' : '0', 'boolean');
        $this->devMode = $env === 'local';

        Cache::forget('instashop.settings');

        ActivityLogger::log(
            'settings.updated',
            'محیط برنامه (APP_ENV) روی '.$env.' تنظیم شد',
            before: ['APP_ENV' => config('app.env')],
            after: ['APP_ENV' => $env, 'APP_DEBUG' => $env === 'local' ? 'true' : 'false'],
        );

        $this->dispatch('panel-toast', type: 'success', message: $env === 'production'
            ? 'محیط برنامه روی production تنظیم شد — کش‌ها فعال و خطاها مخفی می‌شوند.'
            : 'محیط برنامه روی '.$env.' تنظیم شد'.($env === 'local' ? ' — جزئیات خطاها نمایش داده می‌شود.' : '.'));
    }

    /* ══════════════════════ OTHER — PACKAGES KEYS ══════════════════════ */

    /**
     * Save the two marketplace credentials («شماره سفارش / توکن آپدیت‌کننده»
     * and «کلید پروژه») into the settings table — PackageApiService prefers
     * them over the .env fallbacks (PACKAGES_API_TOKEN / PACKAGES_API_PROJECT_KEY).
     */
    public function savePackageKeys(): void
    {
        $this->validateWithToast(fn () => $this->validate([
            'packagesApiToken' => ['nullable', 'string', 'max:191'],
            'packagesProjectKey' => ['nullable', 'string', 'max:191'],
        ], [
            'packagesApiToken.max' => 'توکن آپدیت‌کننده حداکثر ۱۹۱ کاراکتر است.',
            'packagesProjectKey.max' => 'کلید پروژه حداکثر ۱۹۱ کاراکتر است.',
        ]), 'ذخیرهٔ کلیدهای بازار پکیج‌ها ممکن نشد');

        $token = trim($this->packagesApiToken);
        $projectKey = trim($this->packagesProjectKey);

        Setting::setMany([
            'packages.api_token' => ['value' => $token, 'type' => 'text'],
            'packages.project_key' => ['value' => $projectKey, 'type' => 'text'],
        ]);

        // refresh the in-component values from what actually persisted
        $this->packagesApiToken = $token;
        $this->packagesProjectKey = $projectKey;

        ActivityLogger::log(
            'settings.updated',
            'کلیدهای بازار پکیج‌ها ذخیره شد',
            after: [
                'token_set' => $token !== '',
                'project_key_set' => $projectKey !== '',
            ],
        );

        $this->dispatch('panel-toast', type: 'success', message: $token !== ''
            ? 'کلیدهای بازار پکیج‌ها ذخیره شد — بازار از این پس با این اعتبارنامه‌ها کار می‌کند.'
            : 'کلیدهای بازار پکیج‌ها پاک شد (در صورت تنظیم، مقدار .env به‌عنوان جایگزین استفاده می‌شود).');
    }

    /**
     * v0.34.2 — «تست اتصال به بازار پکیج‌ها»: یک درخواست واقعیِ سبک به
     * سرور مرکزی می‌زند و دقیقاً می‌گوید چه شد — تعداد پکیج‌ها و وضعیت
     * اشتراک در موفقیت، یا کلاس + متن استثنا در شکست. همان خطایی که کاربر
     * در صفحهٔ بازار می‌بیند را بدون نیاز به دسترسی سرور نشان می‌دهد.
     */
    public function testPackagesConnection(): void
    {
        $this->testingPackages = true;
        $this->packagesTestResult = null;

        try {
            $api = app(PackageApiService::class);

            if (! $api->configured()) {
                $this->packagesTestResult = [
                    'ok' => false,
                    'message' => 'اعتبارنامه‌ها کامل نیستند — «شماره سفارش (توکن آپدیت‌کننده)» را وارد و ذخیره کنید.',
                ];
            } else {
                $response = $api->listPackages(['per_page' => 1]);

                $meta = is_array($response['meta'] ?? null) ? $response['meta'] : [];
                $total = (int) ($meta['total'] ?? count($response['data'] ?? []));
                $subscription = is_array($response['subscription_summary'] ?? null) ? $response['subscription_summary'] : null;

                $this->packagesTestResult = [
                    'ok' => true,
                    'message' => 'اتصال به سرور بازار برقرار شد — '.Fmt::fa($total).' پکیج در بازار ثبت شده است.',
                    'subscription' => $subscription
                        ? (($subscription['plan_name'] ?? '') !== '' ? $subscription['plan_name'] : 'اشتراک فعال')
                        : null,
                    'subscription_expires' => filled($subscription['expires_at'] ?? null)
                        ? $this->jexpirySafe($subscription['expires_at'])
                        : null,
                ];
            }
        } catch (PackageApiException $e) {
            $this->packagesTestResult = [
                'ok' => false,
                'message' => $e->getMessage(),
                'detail' => $e->unreachable ? 'نوع: عدم دسترسی به سرور (شبکه/SSL/DNS)' : 'نوع: پاسخ رد شدهٔ سرور',
            ];
        } catch (\Throwable $e) {
            Log::error('Packages market connection test failed', ['class' => get_class($e), 'error' => $e->getMessage()]);

            $this->packagesTestResult = [
                'ok' => false,
                'message' => $e->getMessage(),
                'detail' => 'کلاس خطا: '.class_basename($e),
            ];
        }

        $this->testingPackages = false;
    }

    /** Jalali date for the test result (never throws). */
    protected function jexpirySafe($date): string
    {
        try {
            return JDate::date(Carbon::parse($date));
        } catch (\Throwable) {
            return (string) $date;
        }
    }

    /* ══════════════════════ OTHER — CACHE ══════════════════════ */

    /**
     * Clear server-side caches. $which: app|config|view|route|all.
     */
    public function clearCache(string $which = 'all'): void
    {
        $this->clearingCache = true;

        $which = in_array($which, ['app', 'config', 'view', 'route', 'all'], true) ? $which : 'all';

        $commands = match ($which) {
            'app' => ['cache:clear'],
            'config' => ['config:clear'],
            'view' => ['view:clear'],
            'route' => ['route:clear'],
            default => ['cache:clear', 'config:clear', 'view:clear', 'route:clear'],
        };

        $labels = [
            'cache:clear' => 'کش برنامه',
            'config:clear' => 'کش پیکربندی',
            'view:clear' => 'کش نماها',
            'route:clear' => 'کش مسیرها',
        ];

        $done = [];

        try {
            @set_time_limit(120);

            foreach ($commands as $command) {
                Artisan::call($command);
                $done[] = $labels[$command];
            }
        } catch (\Throwable $e) {
            $this->clearingCache = false;

            $this->dispatch('panel-toast', type: 'error', message: 'پاک‌سازی کش ناموفق بود: '.$e->getMessage());

            return;
        }

        // Settings cache is always refreshed too.
        Cache::forget('instashop.settings');

        $this->clearingCache = false;

        ActivityLogger::log('cache.cleared', 'کش‌های سرور پاک‌سازی شد: '.implode('، ', $done));

        $this->dispatch('panel-toast', type: 'success', message: 'پاک‌سازی انجام شد: '.implode('، ', $done).'.');
    }

    /**
     * «بهینه‌سازی سرعت» — bake the config/view/event caches. On shared
     * hosting this is THE biggest speed win: every request stops
     * re-parsing hundreds of config files and re-compiling Blade views.
     * Must be re-run after every deploy (config:clear etc. undo it).
     */
    public function optimize(): void
    {
        $this->clearingCache = true;

        $done = [];

        try {
            @set_time_limit(180);

            Artisan::call('view:cache');
            $done[] = 'کش نماها';

            Artisan::call('event:cache');
            $done[] = 'کش رویدادها';

            // config:cache MUST NOT run through Artisan inside a request: it
            // boots a SECOND app instance (getFreshConfiguration) which swaps
            // the static Facade roots and breaks the current request (the
            // "$errors undefined" crash). The same file is written directly
            // from the in-memory config instead — identical result on the
            // next boot, zero side effects on this request.
            if ($this->writeConfigCache()) {
                $done[] = 'کش پیکربندی';
            }
        } catch (\Throwable $e) {
            $this->clearingCache = false;

            $this->dispatch('panel-toast', type: 'error', message: 'بهینه‌سازی ناموفق بود: '.$e->getMessage());

            return;
        }

        $this->clearingCache = false;

        ActivityLogger::log('cache.optimized', 'بهینه‌سازی سرعت اجرا شد — '.implode('، ', $done).' ساخته شد');

        $this->dispatch('panel-toast', type: 'success', message: 'بهینه‌سازی انجام شد ✅ ('.implode('، ', $done).' ساخته شد) — سایت حالا سریع‌تر بارگذاری می‌شود. پس از هر استقرار جدید یک‌بار اجرا کنید.');
    }

    /**
     * Write bootstrap/cache/config.php from the CURRENT in-memory config —
     * the same artifact `artisan config:cache` produces, but without booting
     * a second app (see optimize()). The written file is require()'d as a
     * guard; anything non-serializable deletes the file and fails soft.
     */
    protected function writeConfigCache(): bool
    {
        try {
            $path = base_path('bootstrap/cache/config.php');

            if (! is_dir(dirname($path)) || ! is_writable(dirname($path))) {
                return false;
            }

            $content = '<?php return '.var_export(config()->all(), true).';'.PHP_EOL;

            file_put_contents($path, $content, LOCK_EX);

            // guard: an unserializable value (a Closure in some config key…)
            // would fatal the NEXT request — validate and roll back at once.
            // NOTE: `include` (not require) returns false on failure instead
            // of fatalling, and parentheses are MANDATORY here:
            // `include $path === false` would parse as `include ($path === false)`.
            $loaded = include $path;

            if (! is_array($loaded)) {
                @unlink($path);

                return false;
            }

            return true;
        } catch (\Throwable) {
            @unlink(base_path('bootstrap/cache/config.php'));

            return false;
        }
    }

    /* ════════════════════════ MIGRATIONS ════════════════════════ */

    public function pendingReport(): array
    {
        return MigrationInspector::pendingReport();
    }

    public function hasPendingMigrations(): bool
    {
        return MigrationInspector::hasPending();
    }

    public function runMigrations(): void
    {
        $this->runningMigrations = true;

        [$ok, $output] = MigrationInspector::runMigrations();

        $this->runningMigrations = false;

        if ($ok) {
            ActivityLogger::log('system.migration', 'مایگریشن‌ها و سیدرهای جدید با موفقیت اجرا شدند', after: ['output' => mb_substr($output, 0, 400)]);

            // New tables/columns exist now — cached views/config built for the
            // old schema are refreshed so the speed caches never serve stale logic.
            try {
                Artisan::call('view:cache');
            } catch (\Throwable) {
                // best effort
            }

            $this->dispatch('panel-toast', type: 'success', message: 'مایگریشن‌ها و سیدرهای جدید با موفقیت اجرا شدند.');
        } else {
            $this->dispatch('panel-toast', type: 'error', message: 'اجرای مایگریشن‌ها ناموفق بود: '.$output);
        }
    }

    /* ═════════════════════════ SECURITY ═════════════════════════ */

    /** Current visitor IP — offered as a one-click addition to the allow-list. */
    public function currentIp(): string
    {
        return (string) request()->ip();
    }

    /** One-click: put my current IP into the allow-list textarea. */
    public function addMyIp(): void
    {
        $ip = $this->currentIp();

        if ($ip === '') {
            return;
        }

        $lines = array_values(array_filter(array_map('trim', preg_split('/[\r\n]+/', $this->adminIpWhitelist) ?: []), fn ($l) => $l !== ''));

        if (! in_array($ip, $lines, true)) {
            $lines[] = $ip;
        }

        $this->adminIpWhitelist = implode("\n", $lines);
    }

    public function saveSecurity(): void
    {
        $this->validateWithToast(fn () => $this->validate([
            'adminIpWhitelist' => ['nullable', 'string', 'max:2000', 'regex:/^[\d\.\*\r\n\s,;]+$/'],
            'loginMaxAttempts' => ['required', 'integer', 'min:3', 'max:10'],
            'loginLockoutMinutes' => ['required', 'integer', 'min:1', 'max:120'],
            'sessionLifetime' => ['required', 'integer', 'in:30,60,120,240,480,720,1440'],
            'captchaHcaptchaSiteKey' => ['nullable', 'string', 'max:120'],
            'captchaHcaptchaSecret' => ['nullable', 'string', 'max:120'],
            'captchaTurnstileSiteKey' => ['nullable', 'string', 'max:120'],
            'captchaTurnstileSecret' => ['nullable', 'string', 'max:120'],
            'captchaRecaptchaSiteKey' => ['nullable', 'string', 'max:120'],
            'captchaRecaptchaSecret' => ['nullable', 'string', 'max:120'],
            'captchaMathOperands' => ['required', 'integer', 'in:2,3,4'],
            'securityTimeTrapSeconds' => ['required', 'integer', 'min:0', 'max:30'],
            'securityLockoutAdminMax' => ['required', 'integer', 'min:3', 'max:20'],
            'securityLockoutAdminMinutes' => ['required', 'integer', 'min:1', 'max:120'],
            'securityLockoutCustomerMax' => ['required', 'integer', 'min:3', 'max:20'],
            'securityLockoutCustomerMinutes' => ['required', 'integer', 'min:1', 'max:120'],
            'securityLockoutCommentsMax' => ['required', 'integer', 'min:3', 'max:20'],
            'securityLockoutCommentsMinutes' => ['required', 'integer', 'min:1', 'max:120'],
            'adminTwoFactorChannel' => ['required', 'in:email,sms,both'],
            'adminTwoFactorPhone' => ['nullable', 'string', 'max:16'],
        ], [
            'adminIpWhitelist.regex' => 'هر خط فقط می‌تواند یک آی‌پی معتبر یا الگوی با ستاره باشد (مثال: 5.190.*.*).',
            'loginMaxAttempts.required' => 'حداکثر تلاش ورود را وارد کنید.',
            'sessionLifetime.in' => 'مدت اعتبار ورود نامعتبر است.',
            'adminTwoFactorPhone.max' => 'شماره تلفن مدیر نامعتبر است.',
        ]));

        $list = trim((string) $this->adminIpWhitelist);

        // Fail-safe: never let the admin lock HIMSELF out of the panel.
        if ($list !== '') {
            $allowed = collect(preg_split('/[\r\n,;]+/', $list) ?: [])
                ->map(fn ($l) => trim($l))
                ->filter(fn ($l) => $l !== '');

            $myIp = $this->currentIp();

            if ($myIp !== '' && ! $allowed->contains(fn ($pattern) => $pattern === $myIp || Str::is($pattern, $myIp))) {
                $this->dispatch('panel-toast', type: 'error', message: 'ذخیره نشد! آی‌پی فعلی شما ('.$myIp.') در لیست مجاز نیست — ابتدا آن را با دکمه «افزودن IP من» اضافه کنید وگرنه خودتان از پنل قفل می‌شوید.');

                return;
            }
        }

        $phone = Phone::normalize($this->adminTwoFactorPhone);

        $payload = [
            'security.force_https' => ['value' => $this->forceHttps ? '1' : '0', 'type' => 'boolean'],
            'security.headers_enabled' => ['value' => $this->securityHeaders ? '1' : '0', 'type' => 'boolean'],
            'security.hsts_enabled' => ['value' => $this->securityHstsEnabled ? '1' : '0', 'type' => 'boolean'],
            'security.bot_blocking' => ['value' => $this->botBlocking ? '1' : '0', 'type' => 'boolean'],
            'security.bot_deny_list' => ['value' => trim($this->botDenyList), 'type' => 'text'],
            'security.admin_ip_whitelist' => ['value' => $list, 'type' => 'text'],
            'security.login_max_attempts' => ['value' => (string) $this->loginMaxAttempts, 'type' => 'integer'],
            'security.login_lockout_minutes' => ['value' => (string) $this->loginLockoutMinutes, 'type' => 'integer'],
            'security.session_lifetime' => ['value' => (string) $this->sessionLifetime, 'type' => 'integer'],

            /* ── ربات‌گیر (کپچا) ── */
            'security.captcha.enabled' => ['value' => $this->captchaEnabled ? '1' : '0', 'type' => 'boolean'],
            'security.captcha.hcaptcha_site_key' => trim($this->captchaHcaptchaSiteKey),
            'security.captcha.hcaptcha_secret' => trim($this->captchaHcaptchaSecret),
            'security.captcha.turnstile_site_key' => trim($this->captchaTurnstileSiteKey),
            'security.captcha.turnstile_secret' => trim($this->captchaTurnstileSecret),
            'security.captcha.recaptcha_site_key' => trim($this->captchaRecaptchaSiteKey),
            'security.captcha.recaptcha_secret' => trim($this->captchaRecaptchaSecret),
            'security.captcha.math_operands' => ['value' => (string) $this->captchaMathOperands, 'type' => 'integer'],
            'security.time_trap_seconds' => ['value' => (string) $this->securityTimeTrapSeconds, 'type' => 'integer'],

            /* ── هانی‌پات + تلهٔ ربات ── */
            'security.honeypot_enabled' => ['value' => $this->securityHoneypotEnabled ? '1' : '0', 'type' => 'boolean'],
            'security.bot_trap.enabled' => ['value' => $this->securityBotTrapEnabled ? '1' : '0', 'type' => 'boolean'],

            /* ── قفل تلاش‌ها ── */
            'security.lockout.enabled' => ['value' => $this->securityLockoutEnabled ? '1' : '0', 'type' => 'boolean'],
            'security.lockout.admin.max' => ['value' => (string) $this->securityLockoutAdminMax, 'type' => 'integer'],
            'security.lockout.admin.minutes' => ['value' => (string) $this->securityLockoutAdminMinutes, 'type' => 'integer'],
            'security.lockout.customer.max' => ['value' => (string) $this->securityLockoutCustomerMax, 'type' => 'integer'],
            'security.lockout.customer.minutes' => ['value' => (string) $this->securityLockoutCustomerMinutes, 'type' => 'integer'],
            'security.lockout.comments.max' => ['value' => (string) $this->securityLockoutCommentsMax, 'type' => 'integer'],
            'security.lockout.comments.minutes' => ['value' => (string) $this->securityLockoutCommentsMinutes, 'type' => 'integer'],

            /* ── ورود دومرحله‌ای مدیر ── */
            'security.two_factor.enabled' => ['value' => $this->adminTwoFactorEnabled ? '1' : '0', 'type' => 'boolean'],
            'security.two_factor.channel' => $this->adminTwoFactorChannel,
            'security.two_factor.admin_phone' => $phone,
        ];

        foreach ($this->captchaContexts as $context => $enabled) {
            $payload['security.captcha.'.$context] = ['value' => $enabled ? '1' : '0', 'type' => 'boolean'];
            $payload['security.captcha.driver.'.$context] = in_array($this->captchaDrivers[$context] ?? 'image', ['image', 'math', 'hcaptcha', 'turnstile', 'recaptcha'], true)
                ? $this->captchaDrivers[$context]
                : 'image';
        }

        Setting::setMany($payload);

        // The bot-trap hot path reads ONE combined cache entry (enabled flag
        // + block list) — re-read it at once so toggling the trap ON takes
        // effect on the very next request too (OFF additionally voids the
        // blocks below, as promised in the hint).
        BotTrap::forgetState();

        // Apply immediately to the running request as well.
        config(['session.lifetime' => $this->sessionLifetime]);

        // Turning the trap off instantly voids every block (as promised in the hint).
        if (! $this->securityBotTrapEnabled) {
            BotTrap::persist([]);
        }

        ActivityLogger::log(
            'settings.updated',
            'تنظیمات امنیت ذخیره و اعمال شد',
            before: ActivityLogger::settingsSnapshot([
                'security.force_https', 'security.headers_enabled', 'security.hsts_enabled',
                'security.captcha.enabled', 'security.honeypot_enabled', 'security.bot_trap.enabled',
                'security.lockout.enabled', 'security.two_factor.enabled', 'security.two_factor.channel',
            ]),
            after: [
                'security.force_https' => $this->forceHttps,
                'security.headers_enabled' => $this->securityHeaders,
                'security.hsts_enabled' => $this->securityHstsEnabled,
                'security.captcha.enabled' => $this->captchaEnabled,
                'security.honeypot_enabled' => $this->securityHoneypotEnabled,
                'security.bot_trap.enabled' => $this->securityBotTrapEnabled,
                'security.lockout.enabled' => $this->securityLockoutEnabled,
                'security.two_factor.enabled' => $this->adminTwoFactorEnabled,
                'security.two_factor.channel' => $this->adminTwoFactorChannel,
            ],
        );

        $this->dispatch('panel-toast', type: 'success', message: 'تنظیمات امنیت ذخیره و اعمال شد.');
    }

    /** Blocked IPs of the bot trap (fresh view — cache-free). */
    public function blockedIps(): array
    {
        return BotTrap::list();
    }

    /** Unblock a bot-trap IP from the panel — effective immediately. */
    public function unblockIp(string $ip): void
    {
        BotTrap::unblock($ip);

        $this->dispatch('panel-toast', type: 'success', message: 'مسدودی آی‌پی '.$ip.' برداشته شد.');
    }

    public function render()
    {
        return view('livewire.admin.developer.developer-settings', [
            'cronActive' => $this->cronActive(),
            'cronLastRun' => $this->cronLastRun(),
            'cronCommands' => $this->cronCommands(),
            'pendingMig' => $this->pendingReport(),
            'hasPendingMig' => $this->hasPendingMigrations(),
        ])->title('تنظیمات برنامه‌نویس')
            ->layout('layouts.admin-slot', ['breadcrumb' => 'مدیریت کل — برنامه‌نویس — تنظیمات برنامه‌نویس']);
    }
}
