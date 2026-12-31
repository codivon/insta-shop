<?php

namespace App\Models;

use App\Support\SellerIdentity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['phone', 'instagram_username', 'full_name', 'status', 'phone_verified_at', 'commission_type', 'commission_value', 'catalog_hint_dismissed_at'])]
#[Hidden(['remember_token'])]
class Seller extends Authenticatable
{
    protected function casts(): array
    {
        return [
            'phone_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'commission_value' => 'integer',
            'catalog_hint_dismissed_at' => 'datetime',
        ];
    }

    /* ───────────────── subscription (v0.22.0) ───────────────── */

    /** The seller's ACTIVE subscription (ends_at > now), if any. */
    public function activeSubscription(): ?SellerSubscription
    {
        return SellerSubscription::activeFor($this->id);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(SellerSubscription::class);
    }

    /** In-app notification rows (used by the inactive-seller nudge dedupe). */
    public function notifications(): HasMany
    {
        return $this->hasMany(SellerNotification::class);
    }

    /** Does this seller currently hold ANY active entitlement (plan, trial or gift)? */
    public function hasActiveSubscription(): bool
    {
        return $this->subscriptions()
            ->where('ends_at', '>', now())
            ->exists();
    }

    /* ───────────────── bump — نردبان (v0.23.0) ───────────────── */

    public function bumps(): HasMany
    {
        return $this->hasMany(ProductBump::class);
    }

    /* ───────────────── commission (79 + 22.0) ───────────────── */

    /** Whether the seller has a PERSONAL commission override. */
    public function hasCommissionOverride(): bool
    {
        return in_array($this->commission_type, ['percent', 'fixed'], true)
            && $this->commission_value !== null;
    }

    /**
     * Resolved [type, value] — priority:
     *   ۱. the admin's PERSONAL override (a deliberate per-seller deal);
     *   ۲. the commission of the seller's ACTIVE plan (v0.22.0) — a plan
     *      with commission_type = null contributes nothing;
     *   ۳. the global default from settings («تنظیمات فروشگاه‌ها»).
     * The seller's subscription page always shows the RESOLVED rate so
     * nobody buys a plan expecting a rate the override still suppresses.
     */
    public function resolvedCommission(): array
    {
        if ($this->hasCommissionOverride()) {
            return [$this->commission_type, (int) $this->commission_value];
        }

        $subscription = $this->activeSubscription();

        if ($subscription !== null) {
            $override = $subscription->commissionOverride();

            if ($override !== null) {
                return $override;
            }
        }

        $type = (string) Setting::get('shops.commission_type', 'percent');
        $type = in_array($type, ['percent', 'fixed'], true) ? $type : 'percent';

        return [$type, (int) Setting::get('shops.commission_value', 0)];
    }

    /**
     * Commission (تومان) due on a shop goods total — percent on the total,
     * fixed as a flat cut, then capped by «سقف کمیسیون» (v0.46.0).
     *
     * THE choke point: every settlement path routes through here (wallet
     * credit WalletService::creditOrder, gateway split SplitPlan::forOrder,
     * BNPL settlement BnplSettlements::createForOrder and the slice-cancel
     * fallback Order::cancelShopSlice), so one cap covers them all.
     */
    public function commissionFor(int $itemsTotal): int
    {
        $commission = $this->rawCommissionFor($itemsTotal);

        /*
         * سقف کمیسیون — when the admin enables the ceiling, the site
         * commission NEVER exceeds it, no matter the source (global
         * percent/fixed, the seller's personal override or the active
         * plan's override). raw ≤ ceiling → raw applies untouched;
         * raw > ceiling → the excess stays with the seller (payout grows).
         */
        $ceiling = self::commissionCeiling();

        return $ceiling === null ? $commission : min($commission, $ceiling);
    }

    /** The UNCAPPED commission cut — percent floor / fixed flat. */
    public function rawCommissionFor(int $itemsTotal): int
    {
        [$type, $value] = $this->resolvedCommission();

        if ($itemsTotal <= 0) {
            return 0;
        }

        return match ($type) {
            'fixed' => min(max(0, $value), $itemsTotal),
            default => min((int) floor($itemsTotal * max(0, min(100, $value)) / 100), $itemsTotal),
        };
    }

    /**
     * The admin commission ceiling in Toman (سقف کمیسیون) — null when the
     * toggle is OFF or the setting is absent (legacy installs). Memoized
     * like every other Setting read (60 s) — fine for a settlement-time cut.
     */
    public static function commissionCeiling(): ?int
    {
        if (! (bool) Setting::get('shops.commission_ceiling_enabled', false)) {
            return null;
        }

        return max(0, (int) Setting::get('shops.commission_ceiling', 0));
    }

    public function shop(): HasOne
    {
        return $this->hasOne(Shop::class);
    }

    /** v0.84.0 — «احراز هویت فروشنده» (اطلاعات شخصی + مدارک، یک ردیف برای هر فروشنده). */
    public function verification(): HasOne
    {
        return $this->hasOne(SellerVerification::class);
    }

    /** Identity-verification APPROVED? (used by the storefront trust badge) */
    public function hasApprovedVerification(): bool
    {
        if (! SellerIdentity::enabled()) {
            return false;
        }

        if ($this->relationLoaded('verification')) {
            return $this->verification?->status === SellerVerification::STATUS_APPROVED;
        }

        return $this->verification()
            ->where('status', SellerVerification::STATUS_APPROVED)
            ->exists();
    }

    public function products(): HasManyThrough
    {
        return $this->hasManyThrough(Product::class, Shop::class);
    }

    /** Human-friendly status label for the admin panel. */
    public function statusLabel(): string
    {
        return match ($this->status) {
            'approved' => 'تأیید شده',
            'suspended' => 'غیرفعال',
            default => 'در انتظار تأیید',
        };
    }

    public function statusClasses(): string
    {
        return match ($this->status) {
            'approved' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400',
            'suspended' => 'bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:text-rose-400',
            default => 'bg-amber-50 text-amber-600 dark:bg-amber-950/40 dark:text-amber-400',
        };
    }

    public function routeNotificationForSms(): string
    {
        return $this->phone;
    }
}
