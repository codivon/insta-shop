<?php

/*
 * phpunit bootstrap — refuse to run while a cached config exists.
 *
 * WHY: bootstrap/cache/config.php freezes the values it was built with
 * (APP_ENV, DB_CONNECTION, DB_DATABASE, CACHE_STORE…) and in Laravel 11+
 * a cached config beats every env var — including the ones phpunit.xml
 * injects (APP_ENV=testing, DB_DATABASE=:memory:, CACHE_STORE=array).
 * With the cache present a test run silently:
 *   ① loses the framework's CSRF unit-test bypass → POSTs 419
 *   ② points the database at the REAL sqlite/mysql database
 *   ③ RefreshDatabase then migrate:fresh-wipes that real database
 * Everything still "passes" in :memory: afterwards, but the demo/dev
 * data is already gone. Fail loudly here instead of paying for it.
 */

if (is_file(__DIR__.'/../bootstrap/cache/config.php')) {
    fwrite(STDERR, <<<'MSG'

⛔  bootstrap/cache/config.php — پیکربندی کش‌شده است؛ اول `php artisan config:clear` را اجرا کنید.
    Cached config overrides phpunit.xml env vars (APP_ENV=testing / DB_DATABASE=:memory:)
    → CSRF test-bypass dies (419) and RefreshDatabase wipes the real database.

MSG);
    exit(1);
}

require __DIR__.'/../vendor/autoload.php';
