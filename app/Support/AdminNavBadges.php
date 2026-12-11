<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Seller;
use App\Models\Story;
use App\Models\SupportTicket;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\Cache;

/**
 * Admin sidebar pending-count badges (FIX A3 — perf pass).
 *
 * The layout used to run FIVE COUNT queries on EVERY admin page render
 * (pending sellers / orders / withdrawals / open tickets / pending stories)
 * just to paint the little sidebar badges. They are now wrapped in ONE
 * cache entry with a 60-second TTL: a badge going stale for up to a minute
 * is acceptable for nav UI («they heal on the next hard reload» was already
 * the accepted trade-off of the @persist'd sidebar — this only narrows the
 * window). Self-healing: no invalidation wiring needed, the entry expires.
 */
class AdminNavBadges
{
    public const CACHE_KEY = 'ip:admin:nav-badges';

    /** Seconds a badge snapshot may be reused. */
    protected const TTL_SECONDS = 60;

    /**
     * @return array{sellers: int, orders: int, withdrawals: int, tickets: int, stories: int}
     */
    public static function cached(): array
    {
        try {
            // shape guard: this app's cache refuses objects (serializable_classes
            // => false) — any non-array payload is ignored and recomputed.
            $snap = Cache::remember(self::CACHE_KEY, now()->addSeconds(self::TTL_SECONDS), fn () => self::fresh());

            return is_array($snap) ? $snap : self::fresh();
        } catch (\Throwable) {
            return self::fresh(); // cache store unavailable → today's direct-read behaviour
        }
    }

    /** Invalidate the snapshot (wired nowhere initially — self-heals in 60s). */
    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * The uncached counts, in the exact shape the admin layout expects.
     *
     * @return array{sellers: int, orders: int, withdrawals: int, tickets: int, stories: int}
     */
    protected static function fresh(): array
    {
        return [
            'sellers' => Seller::query()->where('status', 'pending')->count(),
            'orders' => Order::query()->where('status', 'pending')->count(),
            'withdrawals' => WalletTransaction::query()->where('type', 'withdrawal')->where('status', 'pending')->count(),
            'tickets' => SupportTicket::query()->where('status', 'open')->count(),
            'stories' => Story::query()->where('status', 'pending')->count(),
        ];
    }
}
