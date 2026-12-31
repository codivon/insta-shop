<?php

namespace App\Support;

use App\Models\Seller;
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

    /**
     * v0.84.0 — out-of-band change that affects EVERY seller at once: the
     * admin just toggled «دریافت مدارک و مجوزها» or edited the required
     * document list, so every seller's memoized checklist (which may now
     * carry or lose the «تکمیل پروفایل» first step) must re-read reality.
     */
    public static function flushAll(): void
    {
        // فروشندگان شمارش‌شان معمولاً صدهاست — یک اسکن ایندکس‌دار سبک؛
        // در عوض هیچ کشِ کهنه‌ای با قدم جدید ناسازگار نمی‌ماند.
        Seller::query()->select('id')->orderBy('id')->chunkById(500, function ($sellers): void {
            foreach ($sellers as $seller) {
                Cache::forget(self::cacheKey($seller->id));
            }
        });
    }
}
