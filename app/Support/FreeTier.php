<?php

namespace App\Support;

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
 * welcome campaign (دورهٔ معرفی / آزمایشی) or a price-0 plan. Paid sellers
 * never hit these caps. Two caps (both admin-configurable in تنظیمات
 * فروشگاه‌ها):
 *
 *   free_sms_daily    — SMS sent TO a free-tier seller's phone (reminders,
 *                       nudges, order notifications) beyond the daily cap
 *                       are diverted to the LOG driver: audit stays, cost
 *                       disappears. OTP verification SMS is NEVER capped
 *                       (that would break registration itself).
 *   free_storage_mb   — the seller's owned media (product photos + stories
 *                       + shop logo/banner) counted from the public disk;
 *                       uploads beyond the cap are refused with a Persian
 *                       error BEFORE the file lands on disk.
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

        return $plan !== null && (int) $plan->price === 0;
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

        if (! $seller || ! self::sellerIsFree($seller)) {
            return false;
        }

        $cap = max(0, (int) Setting::get('shops.free_sms_daily', 20));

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
     * Would adding $incomingBytes exceed the free-tier cap? Always false
     * for paid sellers and when the cap is unset/zero.
     */
    public static function storageExceedsCap(Shop $shop, int $incomingBytes): bool
    {
        $capMb = (int) Setting::get('shops.free_storage_mb', 200);

        if ($capMb <= 0 || ! self::sellerIsFree($shop->seller)) {
            return false;
        }

        return (self::storageBytes($shop) + max(0, $incomingBytes)) > $capMb * 1024 * 1024;
    }

    public static function storageLimitMessage(): string
    {
        $capMb = (int) Setting::get('shops.free_storage_mb', 200);

        return 'سقف فضای ذخیره‌سازی دورهٔ رایگان ('.Fmt::fa($capMb).' مگابایت) پر شده است — چند عکس یا استوری قدیمی را حذف کنید یا اشتراک فعال کنید.';
    }
}
