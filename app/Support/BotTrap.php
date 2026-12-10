<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * v0.33.0 — Bot trap & IP blocking (تلهٔ ربات و مسدودسازی).
 *
 * Attack-surface hatching: decoy URLs every scanner crawls first
 * (/wp-admin, /.env, /phpmyadmin …) are wired as routes — a real user can
 * NEVER hit them, so one touch proves bot intent and the IP lands in the
 * block list for 24 hours. The honeypot fills report here too.
 *
 * Storage: the canonical list lives in the settings table (JSON), a 10-
 * minute cache copy keeps the per-request check cheap — exactly what the
 * developer-settings note promises («اگر رکورد را مستقیماً از دیتابیس حذف
 * کنید تا ۱۰ دقیقه مسدودی ممکن است باقی بماند» — unblocking from the panel
 * clears BOTH, so it is effective immediately).
 */
class BotTrap
{
    protected const SETTING_KEY = 'security.bot_trap.blocked';

    protected const CACHE_KEY = 'instashop.bot-trap.blocked';

    /** Entries older than this auto-expire. */
    protected const TTL_HOURS = 24;

    /** Decoy paths — one touch = proof of bot intent. */
    public const TRAP_PATHS = [
        'wp-admin', 'wp-login.php', 'wp-content', 'wp-includes', 'wp-cron.php',
        'xmlrpc.php', 'phpmyadmin', 'pma', 'adminer.php', 'administrator',
        '.env', '.git/config', 'config.php', 'shell.php', 'asp.php', 'acti.php',
        '.aws/credentials', 'backup.sql', 'dump.sql', 'db.sql',
        'vendor/phpunit/phpunit/src/util/php/eval-stdin.php',
    ];

    /* ───────────────────────────── state ───────────────────────────── */

    /** Master switch (Developer Settings → امنیت → تلهٔ ربات). */
    public static function enabled(): bool
    {
        try {
            if (! SchemaReady::check('settings')) {
                return false;
            }

            return (bool) Setting::get('security.bot_trap.enabled', false);
        } catch (\Throwable) {
            return false;
        }
    }

    /** Is this IP currently blocked? (auto-expires after 24h) */
    public static function isBlocked(?string $ip = null): bool
    {
        if (! self::enabled()) {
            return false; // switch off → every block is void, as promised
        }

        $ip = $ip ?? (string) request()->ip();

        if ($ip === '') {
            return false;
        }

        return isset(self::list()[$ip]);
    }

    /** Block reason of an IP ('' when not blocked). */
    public static function reason(?string $ip = null): string
    {
        $ip = $ip ?? (string) request()->ip();

        return (string) (self::list()[$ip]['reason'] ?? '');
    }

    /**
     * @return array<string, array{reason: string, at: string}> ip => entry
     */
    public static function list(): array
    {
        try {
            $list = Cache::remember(self::CACHE_KEY, now()->addMinutes(10), function () {
                $raw = Setting::get(self::SETTING_KEY, '[]');

                return is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);
            });
        } catch (\Throwable) {
            return [];
        }

        // auto-expire + shape guard
        $cutoff = now()->subHours(self::TTL_HOURS)->timestamp;
        $fresh = [];

        foreach ((array) $list as $ip => $entry) {
            if (! is_array($entry) || ! isset($entry['at'])) {
                continue;
            }

            if (strtotime((string) $entry['at']) >= $cutoff) {
                $fresh[(string) $ip] = [
                    'reason' => (string) ($entry['reason'] ?? 'نامشخص'),
                    'at' => (string) $entry['at'],
                ];
            }
        }

        return $fresh;
    }

    /* ───────────────────────────── actions ───────────────────────────── */

    /**
     * Block the current IP (used by the trap routes + the honeypot).
     * No-op while the master switch is off — turning the trap off releases
     * existing blocks instantly, as the settings hint promises.
     */
    public static function hit(string $reason): void
    {
        if (! self::enabled()) {
            return;
        }

        $ip = (string) request()->ip();

        if ($ip === '') {
            return;
        }

        $list = self::list();

        if (isset($list[$ip])) {
            return; // already blocked
        }

        $list[$ip] = ['reason' => $reason, 'at' => now()->toDateTimeString()];

        self::persist($list);

        ActivityLogger::log(
            'security.bot_trap',
            'آی‌پی '.$ip.' به‌عنوان ربات مسدود شد — '.$reason,
        );
    }

    /** Unblock one IP (panel action) — cache AND setting, effective at once. */
    public static function unblock(string $ip): void
    {
        $list = self::list();

        if (! isset($list[$ip])) {
            return;
        }

        unset($list[$ip]);

        self::persist($list);

        ActivityLogger::log('security.bot_trap', 'مسدودی آی‌پی '.$ip.' برداشته شد');
    }

    /* ───────────────────────────── storage ───────────────────────────── */

    /** Persist the block list (public: turning the trap OFF voids all blocks instantly). */
    public static function persist(array $list): void
    {
        Setting::set(self::SETTING_KEY, json_encode($list, JSON_UNESCAPED_UNICODE), 'json');

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * The decoy path list as URIs for the route registrations.
     *
     * @return string[]
     */
    public static function trapUris(): array
    {
        $uris = [];

        foreach (self::TRAP_PATHS as $path) {
            $uris[] = str_starts_with($path, '.') ? $path : '/'.$path;
            $uris[] = '/'.$path; // covered anyway
        }

        return array_values(array_unique(array_map(
            fn (string $uri) => ltrim($uri, '/'),
            array_merge(array_map(fn ($p) => ltrim($p, '/'), self::TRAP_PATHS)),
        )));
    }
}
