<?php

namespace App\Support;

use Illuminate\Container\Container;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Facade;
use Throwable;

/**
 * Writes bootstrap/cache/config.php with a FRESH, request-safe config bake.
 *
 * v0.92.0 — the artifact `artisan config:cache` produces, without the
 * request-breaking side effect. Running `config:cache` through Artisan
 * inside a web request is FORBIDDEN in this codebase: its
 * getFreshConfiguration() boots a SECOND framework instance whose
 * constructor hijacks the global container (Container::setInstance) and
 * whose HandleExceptions bootstrap pushes new PHP error/exception handlers
 * — the running request then resolves facades against the wrong app (the
 * historical «$errors undefined» crash). This writer performs the SAME
 * fresh boot (files + .env of the CURRENT release — never a stale cache or
 * another panel's runtime overrides) and then RESTORES the container and
 * the handlers, so the running request keeps its facades, its panel-scoped
 * session config and its handlers intact.
 *
 * WHY A FRESH BOOT AND NOT config()->all()? Two in-memory traps, both hit
 * in production paths:
 *   • ResolvePanel() swaps session.* config at runtime PER PANEL — baking
 *     the in-memory config would freeze one panel's session table/cookie
 *     onto every other panel (a fresh boot sees the file defaults instead);
 *   • the deploy request itself may have booted from the PREVIOUS release's
 *     config cache — baking that would persist the OLD values (and a
 *     version's missing keys would never heal, because the next deploy
 *     would boot from this stale bake again).
 *
 * Consumers:
 *   • RefreshDeploymentCache — rebuilds the caches optimize:clear removes,
 *     so every self-healing deploy stops leaving the site uncached (the
 *     reported «site got slow» regression);
 *   • DeveloperSettings::optimize() — the panel's «بهینه‌سازی سرعت» button;
 *   • EnvEditor — after writing .env, the fresh boot re-reads the NEW file
 *     so the edit applies immediately AND stays cached.
 *
 * Fails soft everywhere: a cache that cannot be written only costs speed,
 * never availability — the worst case equals `config:clear`.
 */
final class ConfigCacheWriter
{
    /**
     * Bake the config cache. $path may be overridden (tests); null writes
     * the canonical bootstrap/cache/config.php.
     */
    public static function write(?string $path = null): bool
    {
        $path ??= base_path('bootstrap/cache/config.php');

        try {
            if (! is_dir($dir = dirname($path)) || ! is_writable($dir)) {
                return false;
            }

            $content = '<?php return '.var_export(self::fresh(), true).';'.PHP_EOL;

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
        } catch (Throwable) {
            @unlink($path);

            return false;
        }
    }

    /**
     * Boot a fresh copy of the application configuration — the exact
     * artifact `artisan config:cache` produces (its getFreshConfiguration())
     * — with the safety belt that makes it usable inside a web request:
     * both things the fresh boot hijacks (the global container instance and
     * the PHP error/exception handlers) are captured / restored around it.
     */
    protected static function fresh(): array
    {
        $current = Container::getInstance();

        // Application's constructor installs the fresh instance globally —
        // that is the side effect `artisan config:cache` never undoes.
        $fresh = require base_path('bootstrap/app.php');

        try {
            $fresh->useStoragePath($current->storagePath());
            $fresh->make(ConsoleKernel::class)->bootstrap();

            return $fresh['config']->all();
        } finally {
            if ($current !== null && Container::getInstance() !== $current) {
                Container::setInstance($current);
            }

            // RegisterFacades (inside the fresh boot) ALSO swung every facade
            // onto the fresh app AND cleared the resolved instances — swing
            // them back, or the rest of the running request would resolve
            // facades against the throwaway app.
            Facade::setFacadeApplication($current);

            // each bootstrapper run pushes ONE handler — popping the fresh
            // boot's pair returns the running request's own handlers.
            restore_error_handler();
            restore_exception_handler();
        }
    }
}
