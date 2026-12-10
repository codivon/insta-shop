<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * v0.34.0 — Lightweight laravel-modules registry («بازار پکیج‌ها»).
 *
 * Installed packages live in Modules/<Name>/ with a module.json manifest
 * (name, title, version, providers). This registry:
 *
 *  1. scans Modules/ and reads every module.json (all());
 *  2. keeps enable/disable state in modules_statuses.json at the project
 *     root (same file format nwidart/laravel-modules uses, so packages
 *     stay compatible with that ecosystem);
 *  3. registers each ENABLED module's service providers at boot
 *     (ModulesServiceProvider) and installs a runtime PSR-4 autoloader
 *     for freshly extracted modules that composer has not indexed yet.
 *
 * The autoloader resolves Modules\Foo\Bar\Baz through the usual
 * case-preserving path plus lcfirst directory variants and a
 * filename-everywhere fallback — shared hosts and case-sensitivity are
 * handled the same way the shop-pro reference does.
 */
class PackageModules
{
    /** PSR-4 prefix every package uses. */
    public const PREFIX = 'Modules\\';

    /** Cached scan result (per process). */
    protected static ?array $modules = null;

    /* ═══════════════════════ scan ═══════════════════════ */

    /**
     * Every installed module: name => manifest (module.json contents plus
     * path + enabled). Empty array when Modules/ does not exist yet.
     */
    public static function all(): array
    {
        if (static::$modules !== null) {
            return static::$modules;
        }

        static::$modules = [];

        $path = (string) config('packages.modules.path', base_path('Modules'));

        if (! is_dir($path)) {
            return static::$modules;
        }

        foreach ((array) scandir($path) as $dir) {
            if (in_array($dir, ['.', '..', '.backups'], true) || ! is_dir($path.'/'.$dir)) {
                continue;
            }

            $manifest = static::readManifest($path.'/'.$dir);

            if ($manifest === null) {
                continue;
            }

            $name = trim((string) ($manifest['name'] ?? $dir));

            if ($name === '') {
                continue;
            }

            $manifest['path'] = $path.'/'.$name;
            $manifest['enabled'] = static::isEnabled($name);
            static::$modules[$name] = $manifest;
        }

        return static::$modules;
    }

    /** One module manifest (null when the folder has no valid module.json). */
    public static function module(string $name): ?array
    {
        return static::all()[$name] ?? null;
    }

    /** module.json of a folder — null when missing/broken. */
    public static function readManifest(string $modulePath): ?array
    {
        $file = $modulePath.'/module.json';

        if (! is_file($file)) {
            return null;
        }

        try {
            $data = json_decode((string) file_get_contents($file), true);
        } catch (\Throwable) {
            return null;
        }

        return is_array($data) ? $data : null;
    }

    /** «title» of a module (manifest wins, folder name falls back). */
    public static function title(string $name): string
    {
        $manifest = static::module($name);

        return trim((string) ($manifest['title'] ?? '')) ?: $name;
    }

    /* ═══════════════════════ statuses (modules_statuses.json) ═══════════════════════ */

    public static function statusesFile(): string
    {
        return base_path('modules_statuses.json');
    }

    /** [name => bool] map from modules_statuses.json (missing file = empty). */
    public static function statuses(): array
    {
        $file = static::statusesFile();

        if (! is_file($file)) {
            return [];
        }

        $data = json_decode((string) file_get_contents($file), true);

        return is_array($data) ? array_map(fn ($v) => (bool) $v, $data) : [];
    }

    public static function isEnabled(string $name): bool
    {
        $statuses = static::statuses();

        // missing row = enabled (freshly installed modules boot right away)
        return (bool) ($statuses[$name] ?? true);
    }

    public static function setEnabled(string $name, bool $enabled): void
    {
        $statuses = static::statuses();
        $statuses[$name] = $enabled;

        ksort($statuses);

        file_put_contents(
            static::statusesFile(),
            json_encode($statuses, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        );

        static::$modules = null; // rescan on next all()
    }

    /* ═══════════════════════ boot ═══════════════════════ */

    /**
     * Register every enabled module's service providers. Called from
     * ModulesServiceProvider::register() — never throws (a broken package
     * must not take the whole app down; it is logged and skipped).
     */
    public static function registerProviders(): void
    {
        static::registerRuntimeAutoloader();

        foreach (static::all() as $name => $manifest) {
            if (empty($manifest['enabled'])) {
                continue;
            }

            foreach ((array) ($manifest['providers'] ?? []) as $provider) {
                try {
                    if (is_string($provider) && $provider !== '' && class_exists($provider)) {
                        app()->register($provider);
                    }
                } catch (\Throwable $e) {
                    Log::warning('Package module provider failed to register', [
                        'module' => $name,
                        'provider' => $provider,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * Runtime PSR-4 autoloader for Modules\* classes. Registered ONCE;
     * resolves classes of modules extracted at runtime that composer's
     * classmap does not know about (no dump-autoload needed).
     */
    public static function registerRuntimeAutoloader(): void
    {
        static $registered = false;

        if ($registered) {
            return;
        }

        $registered = true;

        spl_autoload_register(function (string $class): bool {
            if (! str_starts_with($class, self::PREFIX)) {
                return false;
            }

            $base = (string) config('packages.modules.path', base_path('Modules'));
            $relative = str_replace('\\', '/', substr($class, strlen(self::PREFIX))).'.php';

            $parts = explode('/', $relative);
            $file = array_pop($parts);
            $lower = implode('/', array_map('lcfirst', $parts)).'/'.$file;

            $candidates = [
                $base.'/'.$relative,
                $base.'/app/'.$relative,
                $base.'/'.$lower,
                $base.'/app/'.$lower,
            ];

            foreach ($candidates as $candidate) {
                if (is_file($candidate)) {
                    require_once $candidate;

                    return true;
                }
            }

            // last resort: same filename anywhere inside the module tree
            $moduleDir = strtok($relative, '/');

            if ($moduleDir !== false && is_dir($base.'/'.$moduleDir)) {
                try {
                    $iterator = new \RecursiveIteratorIterator(
                        new \RecursiveDirectoryIterator($base.'/'.$moduleDir, \FilesystemIterator::SKIP_DOTS),
                    );

                    foreach ($iterator as $candidate) {
                        if ($candidate->isFile() && $candidate->getFilename() === $file) {
                            require_once $candidate->getPathname();

                            return true;
                        }
                    }
                } catch (\Throwable) {
                    // unreadable tree — behave like "class not found"
                }
            }

            return false;
        }, true, true);
    }

    /* ═══════════════════════ cache hygiene ═══════════════════════ */

    /**
     * Remove bootstrap cache artifacts so the next request re-scans
     * packages/providers/routes. Best-effort — never throws.
     */
    public static function clearFrameworkCaches(): void
    {
        foreach (['packages.php', 'services.php', 'config.php', 'routes.php', 'routes-v7.php', 'events.php', 'compiled.php'] as $file) {
            $path = base_path('bootstrap/cache/'.$file);

            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    /** Extract the canonical module name from a ZIP file (module.json). */
    public static function detectModuleNameFromZip(string $zipPath): ?array
    {
        if (! class_exists('ZipArchive')) {
            throw new RuntimeException('افزونه ZipArchive روی سرور فعال نیست.');
        }

        $zip = new \ZipArchive;

        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('باز کردن فایل ZIP ناموفق بود.');
        }

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = (string) $zip->getNameIndex($i);

                if (preg_match('#^([^/]+)/module\.json$#', $entry, $m)) {
                    $folder = $m[1];
                    $meta = json_decode((string) $zip->getFromIndex($i), true);

                    $name = is_array($meta) && filled($meta['name'] ?? null)
                        ? trim((string) $meta['name'])
                        : $folder;

                    return ['folder' => $folder, 'name' => $name, 'manifest' => is_array($meta) ? $meta : null];
                }
            }
        } finally {
            $zip->close();
        }

        return null;
    }

    /** Move an extracted module folder in place (with .backups rotation). */
    public static function installExtracted(string $tmpExtractDir, string $folder, string $name): string
    {
        $modulesPath = (string) config('packages.modules.path', base_path('Modules'));
        $targetPath = $modulesPath.'/'.$name;

        File::ensureDirectoryExists($modulesPath, 0755, true);

        if (File::exists($targetPath)) {
            $backup = $modulesPath.'/.backups/'.$name.'-'.now()->format('YmdHis');
            File::ensureDirectoryExists(dirname($backup), 0755, true);
            File::moveDirectory($targetPath, $backup);
        }

        if (! File::exists($tmpExtractDir.'/'.$folder)) {
            File::deleteDirectory($tmpExtractDir);
            throw new RuntimeException('پوشه ماژول داخل ZIP یافت نشد.');
        }

        File::moveDirectory($tmpExtractDir.'/'.$folder, $targetPath, true);
        File::deleteDirectory($tmpExtractDir);
        clearstatcache();

        static::$modules = null;

        return $name;
    }
}
