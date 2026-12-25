<?php

namespace App\Support;

use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Seller;
use App\Models\SellerSubscription;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\SmsLog;
use App\Models\Story;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Free-tier guard (v0.53.0) — «در دورهٔ رایگان امکانات اصلی فعال باشد اما
 * مصرف منابع پرهزینه مثل پیامک و فضای ذخیره‌سازی سقف مشخص داشته باشد».
 *
 * A seller is ON THE FREE TIER while their only running subscription is a
 * welcome campaign (دورهٔ معرفی / آزمایشی), a price-0 plan or a plan whose
 * kind is intro/trial/free (v0.57.0). Two caps (admin-configurable in
 * تنظیمات فروشگاه‌ها, and OVERRIDABLE per-plan from admin/plans):
 *
 *   sms_daily_limit / shops.free_sms_daily — SMS sent beyond the daily
 *                       cap are diverted to the LOG driver: audit stays,
 *                       cost disappears. OTP verification SMS is NEVER
 *                       capped (that would break registration itself).
 *   storage_mb / shops.free_storage_mb — the seller's owned media
 *                       (product photos + stories + shop logo/banner)
 *                       counted from the public disk; uploads beyond the
 *                       cap are refused with a Persian error BEFORE the
 *                       file lands on disk.
 *
 * v0.57.0 — per-plan caps win over the global free-tier values: a plan
 * carrying sms_daily_limit / storage_mb imposes them on EVERY seller
 * riding that plan (paid included — the admin priced that policy in),
 * while plans without them keep the classic rules.
 */
class FreeTier
{
    /** Does this seller currently sit on a free/campaign subscription? */
    public static function sellerIsFree(?object $seller): bool
    {
        if (! $seller) {
            return false;
        }

        $active = SellerSubscription::activeFor($seller->id);

        if ($active === null) {
            return false; // expired sellers get no free resources either
        }

        if (in_array($active->campaign, [SellerSubscription::CAMPAIGN_INTRO, SellerSubscription::CAMPAIGN_TRIAL], true)) {
            return true;
        }

        $plan = $active->plan;

        return $plan !== null
            && ((int) $plan->price === 0 || in_array($plan->kind, [Plan::KIND_INTRO, Plan::KIND_TRIAL, Plan::KIND_FREE], true));
    }

    /* ─────────────── cap resolution (v0.57.0) ─────────────── */

    /**
     * Effective daily-SMS cap for a seller: the ACTIVE plan's own
     * sms_daily_limit wins; otherwise the free-tier global cap applies
     * (free-tier sellers only); 0 = no cap at all.
     */
    public static function smsCapFor(?Seller $seller): int
    {
        if (! $seller) {
            return 0;
        }

        $plan = SellerSubscription::activeFor($seller->id)?->plan;

        if ($plan !== null && $plan->hasSmsCap()) {
            return max(0, (int) $plan->sms_daily_limit);
        }

        if (self::sellerIsFree($seller)) {
            return max(0, (int) Setting::get('shops.free_sms_daily', 20));
        }

        return 0;
    }

    /**
     * Effective storage cap (MB) for a shop: the ACTIVE plan's own
     * storage_mb wins; otherwise the free-tier global cap (free-tier
     * sellers only); 0 = unlimited.
     */
    public static function storageMbFor(Shop $shop): int
    {
        $plan = SellerSubscription::activeFor($shop->seller_id)?->plan;

        if ($plan !== null && $plan->hasStorageCap()) {
            return max(0, (int) $plan->storage_mb);
        }

        if (self::sellerIsFree($shop->seller)) {
            return max(0, (int) Setting::get('shops.free_storage_mb', 200));
        }

        return 0;
    }

    /* ───────────────────────── SMS cap ───────────────────────── */

    /**
     * Should this SMS be diverted to the log driver? Only for SMS addressed
     * to a FREE-TIER seller's own phone, non-OTP, beyond the daily cap.
     */
    public static function smsShouldDivert(string $phone, string $templateKey): bool
    {
        $templateKey = (string) ($templateKey ?: '');

        if ($templateKey === '' || str_starts_with($templateKey, 'otp')) {
            return false; // verification must always work
        }

        $seller = Seller::query()->where('phone', $phone)->first(['id', 'phone']);

        if (! $seller) {
            return false;
        }

        $cap = self::smsCapFor($seller);

        if ($cap === 0) {
            return false; // 0 = cap disabled
        }

        // today's non-OTP SMS attempts to THIS seller's phone — including
        // the diverted log rows ON PURPOSE: once the cap trips, every later
        // send keeps diverting until midnight (the cap exists to stop cost,
        // and re-tripping it after each diverted send is the honest reading
        // of «سقف روزانه»). One indexed query, NO day-cache — a cached count
        // would freeze the number until midnight.
        $sentToday = (int) SmsLog::query()
            ->where('phone', $phone)
            ->where('created_at', '>=', now()->startOfDay())
            ->where('template', 'not like', 'otp%')
            ->count();

        return $sentToday >= $cap;
    }

    /* ───────────────────── storage cap ───────────────────── */

    /**
     * Bytes owned by this shop on the public disk (products + stories +
     * logo/banner). Cached 5 minutes; invalidated by forgetStorage().
     */
    public static function storageBytes(Shop $shop): int
    {
        return (int) Cache::remember(
            'ip:free:storage:'.$shop->id,
            now()->addMinutes(5),
            function () use ($shop) {
                $disk = Storage::disk('public');
                $paths = [];

                $productIds = Product::query()->where('shop_id', $shop->id)->pluck('id');

                if ($productIds->isNotEmpty()) {
                    $paths = ProductImage::query()
                        ->whereIn('product_id', $productIds)
                        ->pluck('path')
                        ->all();
                }

                $paths = array_merge($paths,
                    Story::query()->where('shop_id', $shop->id)->pluck('media_path')->all(),
                    Story::query()->where('shop_id', $shop->id)->whereNotNull('icon_path')->pluck('icon_path')->all(),
                );

                foreach (['logo_path', 'banner_path'] as $column) {
                    $path = (string) $shop->{$column};

                    if ($path !== '') {
                        $paths[] = $path;
                    }
                }

                $total = 0;

                foreach (array_unique(array_filter($paths)) as $path) {
                    try {
                        $total += (int) $disk->size($path);
                    } catch (\Throwable) {
                        // file already gone from disk — skip
                    }
                }

                return $total;
            },
        );
    }

    public static function forgetStorage(Shop $shop): void
    {
        Cache::forget('ip:free:storage:'.$shop->id);
    }

    /**
     * Would adding $incomingBytes exceed the seller's storage cap?
     * Always false when the resolved cap is zero (no cap at all).
     */
    public static function storageExceedsCap(Shop $shop, int $incomingBytes): bool
    {
        $capMb = self::storageMbFor($shop);

        if ($capMb <= 0) {
            return false;
        }

        return (self::storageBytes($shop) + max(0, $incomingBytes)) > $capMb * 1024 * 1024;
    }

    /** Persian refusal message with the cap that actually applies to THIS shop. */
    public static function storageLimitMessage(Shop $shop): string
    {
        $capMb = self::storageMbFor($shop);

        return 'سقف فضای ذخیره‌سازی '.Fmt::fa($capMb).' مگابایت این پلن پر شده است — چند عکس یا استوری قدیمی را حذف کنید یا اشتراک فعال کنید.';
    }

    /**
     * Seller-panel visibility (v0.57.0 — «اگر هم نیاز هست فروشنده داشته
     * باشه در پنل فروشنده هم اضافه کن»): the free-tier usage numbers the
     * seller sees on the subscription page — SMS sent today vs cap and
     * storage used vs cap, or null when the seller is not capped.
     */
    public static function usageStatus(?Seller $seller, ?Shop $shop): ?array
    {
        if (! $seller || ! $shop) {
            return null;
        }

        $smsCap = self::smsCapFor($seller);
        $storageCapMb = self::storageMbFor($shop);

        if ($smsCap === 0 && $storageCapMb === 0) {
            return null; // no caps apply — nothing to show
        }

        $smsUsed = $smsCap > 0
            ? (int) SmsLog::query()
                ->where('phone', $seller->phone)
                ->where('created_at', '>=', now()->startOfDay())
                ->where('template', 'not like', 'otp%')
                ->count()
            : 0;

        return [
            'sms_cap' => $smsCap,
            'sms_used' => $smsUsed,
            'storage_cap_mb' => $storageCapMb,
            'storage_used_mb' => round(self::storageBytes($shop) / 1048576, 1),
        ];
    }
}
