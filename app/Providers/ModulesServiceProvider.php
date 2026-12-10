<?php

namespace App\Providers;

use App\Support\PackageModules;
use Illuminate\Support\ServiceProvider;

/**
 * v0.34.0 — Boots the «بازار پکیج‌ها» module system.
 *
 * Registers the runtime autoloader for Modules\* classes and each enabled
 * module's service providers (from its module.json). Runs BEFORE the app
 * boots fully, so a package's routes/views/migrations/commands are part of
 * the framework exactly like a composer-installed provider would be.
 *
 * A broken package is logged and skipped — it can never take the whole
 * storefront down (the admin can disable it from پکیج‌های نصب‌شده).
 */
class ModulesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        try {
            PackageModules::registerProviders();
        } catch (\Throwable $e) {
            // pre-install state (no storage yet) or a broken registry — never fatal
            report($e);
        }
    }
}
