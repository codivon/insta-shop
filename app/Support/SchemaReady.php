<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Tiny helper for code that must not explode when an optional table has
 * not been migrated yet (fresh installs mid-wizard, admin visiting the
 * panel right after a partial deploy, ...).
 */
class SchemaReady
{
    /** How long a POSITIVE result (table exists) may be cached across requests. */
    private const TTL_EXISTS = 60;

    /** Negative results are cached only briefly so tables created at runtime are picked up fast. */
    private const TTL_MISSING = 2;

    /** Does the given table exist (result cached for the request + across requests)? */
    public static function check(string $table): bool
    {
        static $cache = [];

        if (! array_key_exists($table, $cache)) {
            $cache[$table] = self::uncachedCheck($table);
        }

        return $cache[$table];
    }

    private static function uncachedCheck(string $table): bool
    {
        try {
            // Unit tests rebuild :memory: schemas per test — a persistent
            // cache would serve stale "missing" answers, so stay uncached there.
            if (app()->runningUnitTests()) {
                return Schema::hasTable($table);
            }

            $key = 'ip:schema-ready:v1:'.$table;
            $hit = Cache::store('file')->get($key);

            if ($hit !== null) {
                return (bool) $hit;
            }

            $exists = (bool) Schema::hasTable($table);

            Cache::store('file')->put($key, $exists, $exists ? self::TTL_EXISTS : self::TTL_MISSING);

            return $exists;
        } catch (\Throwable) {
            return false;
        }
    }
}
