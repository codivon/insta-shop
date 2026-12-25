<?php

namespace App\Support\Subscription;

use App\Models\Plan;
use App\Models\Seller;
use App\Models\SellerSubscription;
use App\Models\Setting;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Support\JDate;
use App\Support\SellerNotifier;
use Illuminate\Support\Facades\DB;

/**
 * Subscription engine (v0.22.0) — ONE place for every entitlement write:
 *
 *   grant()              → اعطای اشتراک (مدیر یا خرید) با قوانین زیر:
 *     • no active sub            → شروع از همین حالت؛
 *     • same plan already active → تمدید/انباشت: از انتهای اشتراک فعلی
 *                                  (خرید دوباره = طولانی‌تر شدن اشتراک)؛
 *     • different plan active    → جایگزینی فوری: اشتراک قبلی همین حالت
 *                                  بسته می‌شود (ends_at = now) و پلن جدید
 *                                  از همین حالت فعال می‌شود.
 *   purchaseFromWallet() → خرید از کیف پول فروشنده (اکشن اتمیک:
 *                          قفل ردیف کیف پول، کسر موجودی، ثبت تراکنش
 *                          «plan» و سپس grant — یا همه یا هیچ). پلنِ
 *                          «یک‌بارمصرف» فقط یک بار قابل خرید است.
 *   grantAdmin()         → اعطای دستی مدیر (رایگان/هدیه یا مبلغ دلخواه).
 *   revoke()             → لغو: ends_at بسته می‌شود، تاریخچه می‌ماند.
 *
 * Design notes:
 *  • «فعال» یعنی ends_at > now — انقضا با خودِ تاریخ انجام می‌شود؛ هیچ
 *    کرونی وضعیت را نمی‌چرخاند و هیچ رکوردی گم نمی‌شود.
 *  • تراکنش کیف پول از نوع TYPE_PLAN ثبت می‌شود تا در گردش حساب
 *    «خرید اشتراک» دیده شود (عیناً مثل برداشت، مبلغ کم می‌شود).
 *  • یادآوری پایان اشتراک (۳ روز مانده) جداگانه در
 *    subscriptions:remind اجرا می‌شود؛ این سرویس با reminded_at کاری ندارد.
 *  • v0.24.0 — the auto «دورهٔ آزمایشی» machinery is RETIRED (client:
 *    «دورهٔ آزمایشی اشتراک کاربردی ندارد») — old trial rows in the
 *    history keep rendering, nothing mints new ones.
 */
final class SubscriptionService
{
    /* ───────────────────────── grant core ───────────────────────── */

    /**
     * Grant ONE plan-duration to a seller following the stacking rules
     * above. Returns the created row. Not transactional by itself —
     * wrap in DB::transaction when money is involved.
     */
    public static function grant(Seller $seller, Plan $plan, int $pricePaid, string $source, ?string $note = null, ?string $campaign = null, ?int $durationDays = null): SellerSubscription
    {
        $active = SellerSubscription::activeFor($seller->id);

        $startsAt = now();
        $replaced = collect();

        if ($active !== null) {
            if ($active->plan_id !== null
                && (int) $active->plan_id === (int) $plan->id
                // renewal stacking only when the seller's ENTIRE active set
                // is this plan — replacements below close everything else
                && SellerSubscription::query()
                    ->where('seller_id', $seller->id)
                    ->where('ends_at', '>', now())
                    ->where(fn ($q) => $q->whereNull('plan_id')->orWhere('plan_id', '!=', $plan->id))
                    ->doesntExist()) {
                // SAME plan → renewal stacking: begin where the current one ends.
                $startsAt = $active->ends_at;
            } else {
                // Different plan (or trial) → immediate replacement: EVERY
                // still-active row closes (stacked renewals leave several
                // open rows — closing only the newest would leak the rest).
                $replaced = SellerSubscription::query()
                    ->where('seller_id', $seller->id)
                    ->where('ends_at', '>', now())
                    ->get();
            }
        }

        // v0.53.0 — welcome campaigns (دورهٔ معرفی / آزمایشی) may carry their
        // OWN duration that ignores the plan's duration_days.
        $endsAt = $startsAt->copy()->addDays(max(1, $durationDays ?? $plan->duration_days));

        $row = SellerSubscription::query()->create([
            'seller_id' => $seller->id,
            'plan_id' => $plan->id,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'price_paid' => max(0, $pricePaid),
            'source' => $source,
            'campaign' => $campaign,
            'is_trial' => false,
            'note' => $note,
        ]);

        // v0.23.0 — «کمیسیون پلن، در کمیسیون اختصاصی فروشنده بنشیند»:
        // whatever commission the plan carries (percent / fixed — or NO
        // override = back to the global rate) is written into the seller's
        // PERSONAL override so the admin sees the effective rate in
        // «ویرایش فروشنده» and the resolved rate can never drift from the
        // plan the seller actually paid for.
        $seller->forceFill([
            'commission_type' => $plan->hasCommissionOverride() ? $plan->commission_type : null,
            'commission_value' => $plan->hasCommissionOverride() ? (int) $plan->commission_value : null,
        ])->save();

        foreach ($replaced as $old) {
            $old->forceFill([
                'ends_at' => now(),
                'note' => trim((string) $old->note.' — جایگزین‌شده با پلن '.$plan->title),
            ])->save();
        }

        return $row;
    }

    /* ───────────────────────── wallet purchase ───────────────────────── */

    /**
     * Seller self-service purchase: debit the wallet and activate the
     * plan atomically. Returns [ok, subscription|null, error|null] —
     * ok=false carries a Persian reason (insufficient balance,
     * one-time plan already owned…).
     */
    public static function purchaseFromWallet(Seller $seller, Plan $plan): array
    {
        // «خرید یک‌بار مصرف (بدون تمدید)» — checked BEFORE money moves;
        // any row (running or expired) with this plan id counts as bought.
        if ($plan->isOneTime()
            && SellerSubscription::query()
                ->where('seller_id', $seller->id)
                ->where('plan_id', $plan->id)
                ->exists()) {
            return [false, null, 'این پلن «یک‌بارمصرف» است و شما قبلاً یک بار آن را خریداری کرده‌اید — فقط یک خرید ممکن است.'];
        }

        // v0.53.0 — «وفاداری مشتری»: sellers who already renewed (paid from
        // the wallet) at least loyalty_min_renewals times get a percent
        // discount on THIS purchase — counted from REAL wallet purchases
        // only (admin gifts never inflate loyalty).
        [$price, $loyaltyPercent, $loyaltyOrdinal] = self::priceWithLoyalty($seller, $plan);

        [$ok, $row] = DB::transaction(function () use ($seller, $plan, $price, $loyaltyPercent, $loyaltyOrdinal) {
            $wallet = Wallet::query()
                ->where('seller_id', $seller->id)
                ->lockForUpdate()
                ->first();

            $wallet ??= Wallet::query()->create(['seller_id' => $seller->id]);

            if ($wallet->balance < $price) {
                return [false, null];
            }

            if ($price > 0) {
                $wallet->decrement('balance', $price);

                WalletTransaction::query()->create([
                    'wallet_id' => $wallet->id,
                    'type' => WalletTransaction::TYPE_PLAN,
                    'amount' => $price,
                    'commission' => 0,
                    'status' => WalletTransaction::STATUS_DONE,
                    'description' => 'خرید اشتراک «'.$plan->title.'» — '.$plan->durationLabel()
                        .($loyaltyPercent !== null ? ' (تخفیف وفاداری ٪'.$loyaltyPercent.' — تمدید شمارهٔ '.$loyaltyOrdinal.')' : ''),
                ]);
            }

            return [true, self::grant($seller, $plan, $price, SellerSubscription::SOURCE_WALLET)];
        });

        if (! $ok) {
            return [false, null, 'موجودی کیف پول شما برای این پلن کافی نیست.'];
        }

        self::notifyActivated($seller, $row, 'پلن «'.$plan->title.'» با پرداخت از کیف پول فعال شد 🎉'
            .($loyaltyPercent !== null ? ' — تخفیف وفاداری ٪'.$loyaltyPercent.' اعمال شد 💜' : ''));

        return [true, $row, null];
    }

    /* ───────────────────────── admin grant ───────────────────────── */

    /**
     * Manual admin grant — free/gift when $pricePaid is 0, or the amount
     * the admin actually received (card-to-card) for the books.
     */
    public static function grantAdmin(Seller $seller, Plan $plan, int $pricePaid = 0, ?string $note = null): SellerSubscription
    {
        $row = self::grant($seller, $plan, $pricePaid, SellerSubscription::SOURCE_ADMIN, $note);

        self::notifyActivated($seller, $row, $pricePaid > 0
            ? 'پلن «'.$plan->title.'» برای شما فعال شد ✅'
            : 'پلن «'.$plan->title.'» به‌صورت هدیه برای شما فعال شد 🎁');

        return $row;
    }

    /* ───────────────────────── revoke ───────────────────────── */

    /** Admin revoke — close a STILL-ACTIVE row now, keep the history. */
    public static function revoke(SellerSubscription $row): bool
    {
        if (! $row->isActive()) {
            return false;
        }

        $row->forceFill([
            'ends_at' => now(),
            'note' => trim((string) $row->note.' — توسط مدیر لغو شد'),
        ])->save();

        SellerNotifier::notify(
            $row->seller,
            'subscription.status',
            'اشتراک «'.$row->title().'» لغو شد ⛔',
            'اشتراک فعال فروشگاه شما توسط پشتیبانی لغو شد. برای ادامه از صفحهٔ «اشتراک و ارتقا» پلن تهیه کنید.',
            route('seller.subscription'),
            'crown',
            $row,
        );

        return true;
    }

    /* ───────────────── auto free grant (v0.25.0) ───────────────── */

    /**
     * «اشتراک رایگان خودکار» — client request: «برای فروشنده‌ای که تازه
     * ثبت‌نام می‌کنه، اشتراک رایگان خودکار براش فعال بشه». Fired from the
     * seller registration when the admin turns the toggle on in
     * «تنظیمات فروشگاه‌ها» (shops.auto_free_subscription).
     *
     * The FREE plan = the first ACTIVE plan with price 0 (the seeded
     * «اشتراک رایگان» — the admin can reprice/rename it freely). No free
     * plan exists → silent skip (there is nothing to give). The seller
     * already holding a running subscription → skip (never replace).
     */
    public static function grantAutoFree(Seller $seller): ?SellerSubscription
    {
        if (SellerSubscription::activeFor($seller->id) !== null) {
            return null;
        }

        $plan = Plan::freeCarrier();

        if ($plan === null) {
            return null;
        }

        $row = self::grant($seller, $plan, 0, SellerSubscription::SOURCE_AUTO, 'اشتراک رایگان خودکار ثبت‌نام');

        SellerNotifier::notify(
            $seller,
            'subscription.status',
            'اشتراک رایگان شما فعال شد 🎁',
            'پلن «'.$plan->title.'» به‌صورت خودکار برای شما فعال شد — اعتبار تا '.JDate::date($row->ends_at).'.',
            route('seller.subscription'),
            'crown',
            $row,
        );

        return $row;
    }

    /* ───────────── welcome campaigns (v0.53.0) ───────────── */

    /**
     * «دورهٔ معرفی مالونا» + آزمایشی — client asks (v0.53.0):
     *   ① ۹۰ روز رایگان برای اولین ۵۰-۱۰۰ فروشگاه در دورهٔ معرفی؛
     *   ② بعد از آن ۱۴-۳۰ روز آزمایشی برای کاربران جدید.
     * Precedence on EVERY seller registration:
     *   intro (enabled + slots left) → trial (days > 0) → legacy
     *   «اشتراک رایگان خودکار» toggle → nothing.
     *
     * The carrier plan = the admin-designated kind plan (v0.57.0) falling
     * back to the first active price-0 plan; no carrier exists → silent
     * skip. Never replaces a running sub.
     */
    public static function grantWelcome(Seller $seller): ?SellerSubscription
    {
        if (SellerSubscription::activeFor($seller->id) !== null) {
            return null;
        }

        $freePlan = Plan::freeCarrier();

        if ($freePlan === null) {
            return null;
        }

        $introEnabled = (bool) Setting::get('shops.intro_offer_enabled', false);
        $introSlots = max(0, (int) Setting::get('shops.intro_slots', 100));
        $introDays = max(1, (int) Setting::get('shops.intro_days', 90));
        $trialDays = max(0, (int) Setting::get('shops.trial_days', 0));

        // v0.57.0 — the admin can designate WHICH plan carries each welcome
        // campaign (kind=intro / kind=trial in admin/plans); the classic
        // first-active-price-0 plan stays the fallback so behaviour never
        // breaks when the designation is left empty.
        $introPlan = Plan::introCarrier() ?? $freePlan;
        $trialPlan = Plan::trialCarrier() ?? $freePlan;

        if ($introEnabled) {
            $granted = SellerSubscription::query()->where('campaign', SellerSubscription::CAMPAIGN_INTRO)->count();

            if ($granted < $introSlots) {
                $row = self::grant(
                    $seller,
                    $introPlan,
                    0,
                    SellerSubscription::SOURCE_AUTO,
                    'دورهٔ معرفی مالونا ('.($granted + 1).' از '.$introSlots.')',
                    SellerSubscription::CAMPAIGN_INTRO,
                    $introDays,
                );

                SellerNotifier::notify(
                    $seller,
                    'subscription.status',
                    'دورهٔ معرفی مالونا فعال شد 🎁 '.$introDays.' روز رایگان',
                    'پلن «'.$introPlan->title.'» تا '.JDate::date($row->ends_at).' برای شما فعال است — همهٔ امکانات اصلی در دسترس.',
                    route('seller.subscription'),
                    'crown',
                    $row,
                );

                return $row;
            }
        }

        if ($trialDays > 0) {
            $row = self::grant(
                $seller,
                $trialPlan,
                0,
                SellerSubscription::SOURCE_AUTO,
                'دورهٔ آزمایشی '.$trialDays.' روزه',
                SellerSubscription::CAMPAIGN_TRIAL,
                $trialDays,
            );

            SellerNotifier::notify(
                $seller,
                'subscription.status',
                'دورهٔ آزمایشی '.$trialDays.' روزه فعال شد 🎁',
                'پلن «'.$trialPlan->title.'» تا '.JDate::date($row->ends_at).' رایگان است — برای ادامه از صفحهٔ «اشتراک و ارتقا» تمدید کنید.',
                route('seller.subscription'),
                'crown',
                $row,
            );

            return $row;
        }

        // legacy behaviour (v0.25.0) — keep working untouched
        if ((bool) Setting::get('shops.auto_free_subscription', false)) {
            return self::grantAutoFree($seller);
        }

        return null;
    }

    /**
     * Loyalty pricing (v0.53.0): returns [effective price, discount percent|null,
     * renewal ordinal]. The ordinal = how many wallet purchases the seller has
     * ALREADY made + 1 (this purchase). Discount applies when the seller has
     * already paid for ≥ loyalty_min_renewals plans.
     */
    public static function priceWithLoyalty(Seller $seller, Plan $plan): array
    {
        $price = max(0, (int) $plan->price);

        if ($price === 0 || ! (bool) Setting::get('shops.loyalty_enabled', false)) {
            return [$price, null, 1];
        }

        $pastPurchases = SellerSubscription::query()
            ->where('seller_id', $seller->id)
            ->where('source', SellerSubscription::SOURCE_WALLET)
            ->count();

        $ordinal = $pastPurchases + 1;
        $minRenewals = max(1, (int) Setting::get('shops.loyalty_min_renewals', 2));

        if ($pastPurchases < $minRenewals) {
            return [$price, null, $ordinal];
        }

        $percent = min(90, max(1, (int) Setting::get('shops.loyalty_percent', 10)));
        $discounted = (int) max(0, round($price * (100 - $percent) / 100));

        return [$discounted, $percent, $ordinal];
    }

    /* ───────────────────────── notify helper ───────────────────────── */

    private static function notifyActivated(Seller $seller, SellerSubscription $row, string $title): void
    {
        SellerNotifier::notify(
            $seller,
            'subscription.status',
            $title,
            'اعتبار تا '.JDate::date($row->ends_at).' معتبر است — کمیسیون و مزایا بلافاصله اعمال می‌شوند.',
            route('seller.subscription'),
            'crown',
            $row,
        );
    }
}
