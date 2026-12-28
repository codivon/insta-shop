<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Central key + invalidation for the seller-home «راه‌اندازی فروشگاه»
 * checklist cache (Seller\Home::onboarding()).
 *
 * The checklist result is memoized for 60s per seller so the home page's
 * wire:click re-renders skip four exists() probes. The downside of that
 * memoization was the owner report «نوتیف رو فعال کردم ولی مرحلهٔ بعدی
 * نمیره — بعد چند رفرش میره»: a step the seller JUST completed stayed
 * visible for up to a minute. Every completion point therefore calls
 * SellerOnboarding::flush() — product saved, carrier saved, bank card
 * saved, push device registered/unregistered — so the next render of the
 * home page reflects reality immediately (worst case stays 60s only for
 * out-of-band changes the panels cannot see).
 */
final class SellerOnboarding
{
    /** Cache key of the per-seller checklist memo. */
    public static function cacheKey(int $sellerId): string
    {
        return "ip:home:ob:{$sellerId}:v1";
    }

    /** Drop the memo so the seller home checklist re-computes right away. */
    public static function flush(?int $sellerId): void
    {
        if ($sellerId !== null && $sellerId > 0) {
            Cache::forget(self::cacheKey($sellerId));
        }
    }
}
