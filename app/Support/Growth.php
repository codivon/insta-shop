<?php

namespace App\Support;

use App\Models\GrowthEvent;
use App\Models\Seller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

/**
 * Growth tracker (v0.53.0) — the SELLER-ACQUISITION FUNNEL.
 *
 * The client's six funnel questions map to six events:
 *   landing_view      «چند نفر وارد صفحهٔ اصلی می‌شوند؟»
 *   cta_click         «چند نفر روی شروع ثبت‌نام کلیک می‌کنند؟»
 *   seller_registered «چند نفر واقعاً ثبت‌نام می‌کنند؟»
 *   shop_created      «چند نفر واقعاً فروشگاه می‌سازند؟»
 *   first_product     «چند نفر اولین محصول را ثبت می‌کنند؟»
 *   first_order       «چند نفر اولین سفارش موفق را دریافت می‌کنند؟»
 * (the 7th question — «بعد از یک ماه فعال» — is answered from
 *  sellers.last_login_at, stamped at every seller panel login.)
 *
 * Anonymous events (landing_view / cta_click) carry a session-stable
 * visitor_token and are DEDUPED per session per day — one unique visitor
 * = one event per funnel step per day, so browsing the landing five times
 * never inflates the funnel. Seller events are written once per seller
 * (first_product / first_order are milestone semantics) or once per
 * registration.
 */
class Growth
{
    public const LANDING_VIEW = 'landing_view';

    public const CTA_CLICK = 'cta_click';

    public const SELLER_REGISTERED = 'seller_registered';

    public const SHOP_CREATED = 'shop_created';

    public const FIRST_PRODUCT = 'first_product';

    public const FIRST_ORDER = 'first_order';

    /** The funnel steps in display order (label → admin dashboard). */
    public const FUNNEL = [
        self::LANDING_VIEW => 'بازدید صفحهٔ اصلی',
        self::CTA_CLICK => 'کلیک روی «ساخت فروشگاه»',
        self::SELLER_REGISTERED => 'ثبت‌نام فروشنده',
        self::SHOP_CREATED => 'ساخت فروشگاه',
        self::FIRST_PRODUCT => 'ثبت اولین محصول',
        self::FIRST_ORDER => 'اولین سفارش موفق',
    ];

    /** Anonymous-session fingerprint — stable for the whole session. */
    public static function token(): string
    {
        $key = 'ip:growth:token';

        if (! Session::has($key)) {
            Session::put($key, bin2hex(random_bytes(16)));
        }

        return (string) Session::get($key);
    }

    /**
     * Record an anonymous funnel event (deduped per session per day).
     * Never throws — analytics must not break the page it rides on.
     */
    public static function trackAnonymous(string $event, array $meta = []): void
    {
        try {
            $token = self::token();
            $day = now()->format('Ymd');

            // Cache::add = atomic first-write-wins — false when this session
            // already fired the SAME event today (true dedupe, no races).
            $fresh = Cache::add(
                "ip:growth:dedupe:{$event}:{$token}:{$day}",
                true,
                max(60, (int) now()->endOfDay()->diffInSeconds(now())),
            );

            if (! $fresh) {
                return;
            }

            GrowthEvent::query()->create([
                'event' => $event,
                'seller_id' => null,
                'visitor_token' => $token,
                'meta' => $meta !== [] ? $meta : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // analytics is best-effort by design
        }
    }

    /**
     * Record a seller milestone. $once = true → one row per seller per
     * event forever (milestones: first_product / first_order); false →
     * one row per seller per event per day (seller_registered etc.).
     */
    public static function trackSeller(string $event, Seller $seller, bool $once = true, array $meta = []): void
    {
        try {
            $exists = GrowthEvent::query()
                ->where('event', $event)
                ->where('seller_id', $seller->id)
                ->when(! $once, fn ($q) => $q->where('created_at', '>=', now()->startOfDay()))
                ->exists();

            if ($exists) {
                return;
            }

            GrowthEvent::query()->create([
                'event' => $event,
                'seller_id' => $seller->id,
                'visitor_token' => self::token(),
                'meta' => $meta !== [] ? $meta : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // analytics is best-effort by design
        }
    }
}
