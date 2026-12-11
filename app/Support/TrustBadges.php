<?php

namespace App\Support;

use App\Models\Verification;
use Illuminate\Support\Facades\Cache;

/**
 * «مجوزها» (trust badges) hot path (FIX A8 — perf pass).
 *
 * The active verifications were queried on EVERY public page render —
 * twice when the landing footer renders (its own exists() check + the
 * partial). They are now held in ONE forever-cached entry and invalidated
 * from the admin «مجوزها» save/toggle/delete actions. The per-process memo
 * keeps the database cache store from paying a SELECT per partial include
 * (same pattern as Setting::$memo).
 *
 * CACHE SHAPE: plain arrays of scalars ONLY — config/cache.php ships
 * «serializable_classes => false» (gadget-chain hardening), so Eloquent
 * models/Collections read back from cache come out as __PHP_Incomplete_Class
 * (the same trap Admin\Dashboard's JSON-only payloads document). Each row is
 * pre-shaped with exactly what the partials render:
 *
 *   ['type' => 'image'|'html', 'title' => string, 'link' => ?string,
 *    'image' => string (resolved Verification::imageUrl()), 'code' => string]
 */
class TrustBadges
{
    public const CACHE_KEY = 'ip:trust-badges';

    /** Per-process memo — the DB cache store still pays one SELECT per hit. */
    protected static ?array $memo = null;

    protected static int $memoLoadedAt = 0;

    protected const MEMO_TTL_SECONDS = 60;

    /**
     * Active verifications in display order ([] when none).
     *
     * @return list<array{type: string, title: string, link: ?string, image: string, code: string}>
     */
    public static function active(): array
    {
        if (self::$memo !== null && (time() - self::$memoLoadedAt) < self::MEMO_TTL_SECONDS) {
            return self::$memo;
        }

        $entries = null;

        try {
            $hit = Cache::get(self::CACHE_KEY);

            if (is_array($hit)) {
                $entries = $hit;
            }
        } catch (\Throwable) {
            $entries = null; // cache store unavailable → direct read below
        }

        if ($entries === null) {
            $entries = self::shape();

            try {
                Cache::forever(self::CACHE_KEY, $entries);
            } catch (\Throwable) {
                // store unavailable — the direct read above already answers
            }
        }

        self::$memo = $entries;
        self::$memoLoadedAt = time();

        return $entries;
    }

    /** Called by every admin write on verifications (save / toggle / delete). */
    public static function forget(): void
    {
        self::$memo = null;

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * The uncached read, pre-shaped for the footer partials — the exact
     * query the partials ran before FIX A8, with Verification::imageUrl()
     * resolved once at cache-write time (output stays identical).
     *
     * @return list<array{type: string, title: string, link: ?string, image: string, code: string}>
     */
    protected static function shape(): array
    {
        return Verification::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->map(fn (Verification $badge) => [
                'type' => (string) $badge->type,
                'title' => (string) $badge->title,
                'link' => $badge->link !== null ? (string) $badge->link : null,
                'image' => $badge->imageUrl(),
                'code' => (string) $badge->code,
            ])
            ->values()
            ->all();
    }
}
