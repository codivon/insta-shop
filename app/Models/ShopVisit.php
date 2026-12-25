<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * ShopVisit (v0.53.0) — DAILY visit counter per storefront. One row per
 * shop per day; each unique session counts once per day (visitor-quality
 * counter, not a page-view counter). Feeds the seller-facing value report
 * («چند نفر وارد فروشگاه شما شدند»).
 */
class ShopVisit extends Model
{
    protected $fillable = ['shop_id', 'day', 'count'];

    protected function casts(): array
    {
        return [
            'day' => 'date',
            'count' => 'integer',
        ];
    }

    /** +1 visit for today (once per session per day). Idempotent. */
    public static function hit(Shop $shop): void
    {
        try {
            $key = 'ip:shopvisit:'.session()->getId().':'.$shop->id.':'.now()->format('Ymd');

            // Cache::add = once per session per day (atomic, race-free)
            if (! Cache::add($key, true, max(60, (int) now()->endOfDay()->diffInSeconds(now())))) {
                return;
            }

            self::query()->updateOrCreate(
                ['shop_id' => $shop->id, 'day' => now()->toDateString()],
                [],
            )->increment('count');
        } catch (\Throwable) {
            // analytics is best-effort by design
        }
    }
}
