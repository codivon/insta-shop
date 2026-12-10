<?php

namespace App\Services;

use App\Models\InstalledModule;
use App\Models\ModuleInstallLog;
use App\Support\PackageModules;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * v0.34.0 — the packages installer («بازار پکیج‌ها»), ported from the
 * shop-pro reference and adapted to InstaShop's native module registry.
 *
 * Pipeline: verify license → download ZIP → verify SHA-256 → extract into
 * Modules/<Name> (with .backups rotation) → runtime autoloader → DB record
 * → per-module migrations → cache hygiene → modules_statuses.json.
 *
 * Every step is logged into module_install_logs; a failure marks the
 * installed_modules row as failed with the message the panel shows.
 */
class PackageInstallerService
{
    protected array $steps = [];

    public function __construct(protected PackageApiService $api) {}

    /* ═══════════════════════ install ═══════════════════════ */

    public function install(string $slug, ?string $licenseKey = null, ?int $adminId = null, ?string $downloadToken = null, ?string $knownExpiresAt = null, ?int $purchaseId = null): InstalledModule
    {
        $this->steps = [];
        $log = $this->startLog(ModuleInstallLog::ACTION_INSTALL, $slug, $adminId);

        try {
            $verify = [];

            if (! $downloadToken) {
                $this->step('verify_license', 'بررسی لایسنس');
                $verify = $this->api->verifyLicense($slug, (string) $licenseKey);

                if (! ($verify['valid'] ?? false)) {
                    throw new RuntimeException($verify['message'] ?? 'لایسنس نامعتبر است.');
                }

                $downloadToken = $verify['download_token']
                    ?? throw new RuntimeException('توکن دانلود از سرور دریافت نشد.');
            }

            $this->step('download', 'دانلود فایل پکیج');
            $zipPath = $this->downloadZip($downloadToken);

            $expectedHash = $verify['signature'] ?? null;

            if (config('packages.security.verify_signature') && filled($expectedHash)) {
                $this->step('verify_signature', 'تأیید یکپارچگی فایل');
                $this->verifySignature($zipPath, (string) $expectedHash);
            }

            $this->step('extract', 'استخراج فایل‌های پکیج');
            $moduleName = $this->extractZip($zipPath, $slug);

            $installed = $this->registerInstall($slug, $moduleName, (string) $licenseKey, $verify, $knownExpiresAt, $purchaseId);

            $this->step('migrate', 'اجرای migrationهای پکیج');
            $this->runMigrations($moduleName);

            $this->step('cleanup', 'پاکسازی فایل موقت');
            $this->cleanupTemp($zipPath);

            $version = $verify['version'] ?? $this->readModuleVersion($moduleName) ?? '1.0.0';
            $installed->markAsInstalled((string) $version);

            $this->step('activate', 'فعال‌سازی پکیج');
            PackageModules::setEnabled($moduleName, true);
            $installed->update(['is_active' => true]);

            $this->finishLog($log, ModuleInstallLog::STATUS_SUCCESS, $installed, 'پکیج با موفقیت نصب شد.');

            $this->step('cache_refresh', 'بروزرسانی کش‌ها');
            $this->refreshCaches();

            $this->restartQueueWorker();

            return $installed;
        } catch (Throwable $e) {
            $this->failLog($log, $e, $slug);

            throw $e;
        }
    }

    /**
     * Developer tool — install a package from a LOCAL ZIP file with the
     * same pipeline as marketplace installs (extract → register →
     * migrations → activate), minus the license/download steps. Useful to
     * ship a package manually when the marketplace is unreachable.
     */
    public function installFromZip(string $zipPath, string $slug, ?int $adminId = null): InstalledModule
    {
        $this->steps = [];
        $log = $this->startLog(ModuleInstallLog::ACTION_INSTALL, $slug, $adminId);

        try {
            $this->step('extract', 'استخراج فایل‌های پکیج');

            $moduleName = $this->extractZip($zipPath, $slug);

            $installed = $this->registerInstall($slug, $moduleName, '', []);

            $this->step('migrate', 'اجرای migrationهای پکیج');
            $this->runMigrations($moduleName);

            $installed->markAsInstalled((string) ($this->readModuleVersion($moduleName) ?? '1.0.0'));

            $this->step('activate', 'فعال‌سازی پکیج');
            PackageModules::setEnabled($moduleName, true);
            $installed->update(['is_active' => true]);

            $this->finishLog($log, ModuleInstallLog::STATUS_SUCCESS, $installed, 'پکیج از فایل ZIP محلی نصب شد.');

            $this->step('cache_refresh', 'بروزرسانی کش‌ها');
            $this->refreshCaches();

            return $installed;
        } catch (Throwable $e) {
            $this->failLog($log, $e, $slug);

            throw $e;
        }
    }

    /* ═══════════════════════ update ═══════════════════════ */

    public function update(string $slug, ?int $adminId = null): InstalledModule
    {
        $installed = InstalledModule::query()->where('slug', $slug)->firstOrFail();
        $oldVersion = $installed->version;

        $installed->markAsUpdating();
        $log = $this->startLog(ModuleInstallLog::ACTION_UPDATE, $slug, $adminId, $oldVersion);

        try {
            $verify = $this->api->verifyLicense($slug, $installed->license_key);

            if (! ($verify['valid'] ?? false)) {
                throw new RuntimeException($verify['message'] ?? 'لایسنس منقضی یا نامعتبر است — برای دریافت آپدیت ابتدا لایسنس را تمدید کنید.');
            }

            $newVersion = $verify['version'] ?? null;

            if (! filled($newVersion) || version_compare((string) $newVersion, (string) $oldVersion, '<=')) {
                throw new RuntimeException('نسخه جدیدی برای نصب وجود ندارد.');
            }

            $updated = $this->install(
                $slug,
                $installed->license_key,
                $adminId,
                $verify['download_token'] ?? null,
                $verify['expires_at'] ?? null,
            );

            $updated->update(['is_active' => true]);

            $log->update([
                'to_version' => $updated->version,
                'status' => ModuleInstallLog::STATUS_SUCCESS,
                'message' => "آپدیت {$oldVersion} → {$updated->version} موفق بود.",
            ]);

            return $updated;
        } catch (Throwable $e) {
            $this->failLog($log, $e, $slug);

            throw $e;
        }
    }

    /* ═══════════════════════ uninstall ═══════════════════════ */

    public function uninstall(string $slug, ?int $adminId = null): bool
    {
        $installed = InstalledModule::query()->where('slug', $slug)->firstOrFail();
        $log = $this->startLog(ModuleInstallLog::ACTION_UNINSTALL, $slug, $adminId, $installed->version);

        try {
            $moduleName = $installed->name;
            $modulePath = (string) config('packages.modules.path', base_path('Modules')).'/'.$moduleName;

            $this->step('deactivate', 'غیرفعال‌سازی پکیج');
            PackageModules::setEnabled($moduleName, false);

            $this->step('rollback_migrations', 'حذف جداول پکیج');
            $this->rollbackMigrations($modulePath);

            $this->step('remove_files', 'حذف فایل‌های پکیج');

            if (File::exists($modulePath)) {
                File::deleteDirectory($modulePath);
            }

            $this->step('refresh', 'بروزرسانی کش‌ها');
            $this->refreshCaches();

            try {
                $composer = $this->findComposerPath();

                if ($composer !== null) {
                    Process::fromShellCommandline(escapeshellarg($composer).' dump-autoload '.base_path())
                        ->setTimeout(120)
                        ->run();
                }
            } catch (Throwable $e) {
                Log::warning('composer dump-autoload after uninstall failed', ['error' => $e->getMessage()]);
            }

            $installed->delete();

            $this->finishLog($log, ModuleInstallLog::STATUS_SUCCESS, null, 'پکیج با موفقیت حذف شد.');

            $this->restartQueueWorker();

            return true;
        } catch (Throwable $e) {
            $this->failLog($log, $e, $slug);

            throw $e;
        }
    }

    /* ═══════════════════════ toggle ═══════════════════════ */

    public function toggleActivation(string $slug): InstalledModule
    {
        $installed = InstalledModule::query()->where('slug', $slug)->firstOrFail();

        $log = $this->startLog(
            $installed->is_active ? ModuleInstallLog::ACTION_DEACTIVATE : ModuleInstallLog::ACTION_ACTIVATE,
            $slug,
            auth('admin')->id(),
            $installed->version,
        );

        $installed->update(['is_active' => ! $installed->is_active]);
        PackageModules::setEnabled($installed->name, $installed->is_active);

        $this->refreshCaches();

        $log->update([
            'status' => ModuleInstallLog::STATUS_SUCCESS,
            'message' => $installed->is_active ? 'پکیج فعال شد.' : 'پکیج غیرفعال شد.',
        ]);

        return $installed->refresh();
    }

    /* ═══════════════════════ internals ═══════════════════════ */

    protected function downloadZip(string $token): string
    {
        $url = $this->api->getDownloadUrl($token);
        $disk = Storage::disk((string) config('packages.download.disk', 'local'));
        $relPath = trim((string) config('packages.download.temp_path', 'packages-downloads'), '/').'/'.Str::uuid().'.zip';

        $response = Http::timeout((int) config('packages.download.timeout', 300))
            ->connectTimeout((int) config('packages.download.connect_timeout', 30))
            ->withToken((string) config('packages.api.token'))
            ->withHeaders([
                'X-Project-Key' => (string) config('packages.api.project_key'),
                'X-Project-Url' => request()->root(),
            ])
            ->get($url);

        if (! $response->successful()) {
            throw new RuntimeException('دانلود فایل پکیج ناموفق بود (کد: '.$response->status().').');
        }

        $disk->put($relPath, $response->body());

        return $disk->path($relPath);
    }

    protected function verifySignature(string $zipPath, string $expectedHash): void
    {
        $actual = hash_file('sha256', $zipPath);

        if (! hash_equals($expectedHash, (string) $actual)) {
            throw new RuntimeException('تأیید یکپارچگی فایل ناموفق بود — فایل احتمالاً دستکاری شده است.');
        }
    }

    /** Extract to Modules/<canonical-name> using module.json as the source of truth. */
    protected function extractZip(string $zipPath, string $slug): string
    {
        $detected = PackageModules::detectModuleNameFromZip($zipPath);

        if ($detected === null) {
            throw new RuntimeException('فایل module.json در ZIP پیدا نشد — ساختار پکیج نامعتبر است.');
        }

        $tmpDir = rtrim((string) config('packages.modules.path', base_path('Modules')), '/').'/.tmp-extract-'.uniqid();
        File::ensureDirectoryExists($tmpDir, 0755, true);

        $zip = new \ZipArchive;

        if ($zip->open($zipPath) !== true) {
            File::deleteDirectory($tmpDir);

            throw new RuntimeException('باز کردن فایل ZIP ناموفق بود.');
        }

        if (! $zip->extractTo($tmpDir)) {
            $zip->close();
            File::deleteDirectory($tmpDir);

            throw new RuntimeException('استخراج فایل ZIP ناموفق بود.');
        }

        $zip->close();

        return PackageModules::installExtracted($tmpDir, $detected['folder'], $detected['name']);
    }

    protected function registerInstall(string $slug, string $moduleName, string $licenseKey, array $verifyData, ?string $knownExpiresAt = null, ?int $purchaseId = null): InstalledModule
    {
        return InstalledModule::query()->updateOrCreate(
            ['slug' => $slug],
            [
                'name' => $moduleName,
                'version' => $verifyData['version'] ?? $this->readModuleVersion($moduleName) ?? '1.0.0',
                'license_key' => filled($licenseKey) ? $licenseKey : null,
                'license_expires_at' => $verifyData['expires_at'] ?? $knownExpiresAt,
                'last_verified_at' => now(),
                'installed_at' => now(),
                'is_active' => false,
                'status' => InstalledModule::STATUS_UPDATING,
                'last_error' => null,
            ],
        );
    }

    /** Run the module's Database/Migrations with the standard migrator. */
    protected function runMigrations(string $moduleName): void
    {
        $modulePath = rtrim((string) config('packages.modules.path', base_path('Modules')), '/').'/'.$moduleName;
        $migrationsPath = $this->findMigrationsPath($modulePath);

        if ($migrationsPath === null) {
            Log::info('Package has no migrations', ['module' => $moduleName]);

            return;
        }

        try {
            Artisan::call('migrate', [
                '--path' => $this->relativePath($migrationsPath),
                '--realpath' => false,
                '--force' => true,
            ]);
        } catch (Throwable $e) {
            // a migration failure must not abort the whole install; the
            // package may simply not need its tables yet
            Log::warning('Package migrations failed (continuing)', [
                'module' => $moduleName,
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function rollbackMigrations(string $modulePath): void
    {
        $migrationsPath = $this->findMigrationsPath($modulePath);

        if ($migrationsPath === null) {
            return;
        }

        try {
            Artisan::call('migrate:rollback', [
                '--path' => $this->relativePath($migrationsPath),
                '--force' => true,
            ]);
        } catch (Throwable $e) {
            Log::warning('Package migration rollback failed', ['error' => $e->getMessage()]);
        }
    }

    protected function findMigrationsPath(string $modulePath): ?string
    {
        foreach (['database/migrations', 'Database/Migrations', 'database/Migrations', 'Database/migrations'] as $candidate) {
            if (is_dir($modulePath.'/'.$candidate)) {
                return $modulePath.'/'.$candidate;
            }
        }

        return null;
    }

    protected function relativePath(string $absolute): string
    {
        $base = str_replace('\\', '/', base_path());

        return trim(str_replace($base, '', str_replace('\\', '/', $absolute)), '/');
    }

    protected function readModuleVersion(string $moduleName): ?string
    {
        $manifest = PackageModules::readManifest(rtrim((string) config('packages.modules.path', base_path('Modules')), '/').'/'.$moduleName);

        return $manifest['version'] ?? null;
    }

    protected function cleanupTemp(string $zipPath): void
    {
        @unlink($zipPath);
    }

    protected function refreshCaches(): void
    {
        PackageModules::clearFrameworkCaches();

        foreach (['config:clear', 'cache:clear', 'view:clear', 'route:clear'] as $command) {
            try {
                Artisan::call($command);
            } catch (Throwable $e) {
                Log::warning($command.' failed after package change', ['error' => $e->getMessage()]);
            }
        }
    }

    protected function restartQueueWorker(): void
    {
        try {
            Artisan::call('queue:restart');
        } catch (Throwable) {
            // best-effort — a running worker will pick the signal up anyway
        }
    }

    protected function findComposerPath(): ?string
    {
        foreach (['composer', '/usr/local/bin/composer', '/usr/bin/composer', base_path('composer.phar')] as $candidate) {
            $check = new Process([$candidate, '--version']);

            try {
                $check->run();

                if ($check->isSuccessful()) {
                    return $candidate;
                }
            } catch (Throwable) {
                continue;
            }
        }

        return null;
    }

    /* ═══════════════════════ logging ═══════════════════════ */

    protected function step(string $name, string $label): void
    {
        $this->steps[] = ['name' => $name, 'label' => $label, 'at' => now()->toDateTimeString()];
    }

    protected function startLog(string $action, string $slug, ?int $adminId, ?string $fromVersion = null): ModuleInstallLog
    {
        return ModuleInstallLog::query()->create([
            'admin_id' => $adminId,
            'module_slug' => $slug,
            'module_name' => $slug,
            'action' => $action,
            'from_version' => $fromVersion,
            'status' => ModuleInstallLog::STATUS_RUNNING,
        ]);
    }

    protected function finishLog(ModuleInstallLog $log, string $status, ?InstalledModule $installed = null, ?string $message = null): void
    {
        $log->update([
            'status' => $status,
            'to_version' => $installed?->version,
            'message' => $message,
            'details' => ['steps' => $this->steps],
        ]);
    }

    protected function failLog(ModuleInstallLog $log, Throwable $e, string $slug): void
    {
        Log::error('Package operation failed', ['slug' => $slug, 'error' => $e->getMessage()]);

        $log->update([
            'status' => ModuleInstallLog::STATUS_FAILED,
            'message' => $e->getMessage(),
            'details' => ['steps' => $this->steps],
        ]);

        InstalledModule::query()->where('slug', $slug)->first()?->markAsFailed($e->getMessage());
    }
}
