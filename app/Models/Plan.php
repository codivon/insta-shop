<?php

namespace App\Models;

use App\Support\Fmt;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Subscription plan (پلن اشتراک) — the product the SELLER buys to unlock
 * benefits for a fixed duration (ماهانه / ۶ ماهه / سالانه …).
 *
 * A plan may carry its OWN commission rate (commission_type percent|fixed
 * + value). Resolution order (Seller::resolvedCommission()):
 *   ۱. the admin's PERSONAL override for this seller (wins — deliberate),
 *   ۲. the seller's ACTIVE plan commission,
 *   ۳. the global default from «تنظیمات فروشگاه‌ها».
 * commission_type = null means «طبق نرخ سراسری» — the plan sells the
 * duration itself and leaves the rate to the global setting.
 */
#[Fillable(['title', 'kind', 'tagline', 'features', 'duration_days', 'price', 'commission_type', 'commission_value', 'sms_daily_limit', 'storage_mb', 'boost_level', 'one_time', 'is_active', 'sort'])]
class Plan extends Model
{
    /** Home-page display priority tiers («اولویت نمایش در صفحهٔ اصلی»). */
    public const BOOST_NONE = 0;

    public const BOOST_NORMAL = 1;

    public const BOOST_SPECIAL = 2;

    /**
     * v0.57.0 — plan identity («مشخص کنیم این اشتراکی که وارد کردیم
     * چی هست»). The kind ALSO steers the welcome-campaign minting:
     * an active plan with kind=intro is preferred as the carrier of the
     * «دورهٔ معرفی مالونا» grant, kind=trial for the trial grant.
     */
    public const KIND_REGULAR = 'regular';

    public const KIND_INTRO = 'intro';

    public const KIND_TRIAL = 'trial';

    public const KIND_FREE = 'free';

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'duration_days' => 'integer',
            'price' => 'integer',
            'commission_value' => 'integer',
            'sms_daily_limit' => 'integer',
            'storage_mb' => 'integer',
            'boost_level' => 'integer',
            'one_time' => 'boolean',
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    /**
     * «خرید یک‌بار مصرف (بدون تمدید)» — the seller can buy this plan
     * exactly ONCE (v0.24.0): enforcement lives in
     * SubscriptionService::purchaseFromWallet; admin grants stay free.
     */
    public function isOneTime(): bool
    {
        return (bool) $this->one_time;
    }

    /** Short badge line for plan cards. */
    public function oneTimeLabel(): string
    {
        return 'خرید یک‌بار مصرف';
    }

    /* ───────── v0.57.0 — kind (plan identity) ───────── */

    /** Admin-form + migration options. */
    public static function kindOptions(): array
    {
        return [
            self::KIND_REGULAR => 'اشتراک عادی (تمدیدی)',
            self::KIND_INTRO => 'دورهٔ معرفی مالونا (رایگان اولین فروشگاه‌ها)',
            self::KIND_TRIAL => 'دورهٔ آزمایشی (رایگان چندروزه)',
            self::KIND_FREE => 'پلن رایگان همیشگی',
        ];
    }

    /** Human label for admin cards — «دورهٔ معرفی مالونا» … */
    public function kindLabel(): string
    {
        return self::kindOptions()[$this->kind] ?? 'اشتراک عادی (تمدیدی)';
    }

    /** The welcome campaigns mint free grants — which kind feeds which campaign. */
    public function isWelcomeKind(): bool
    {
        return in_array($this->kind, [self::KIND_INTRO, self::KIND_TRIAL, self::KIND_FREE], true);
    }

    /* ───────── v0.57.0 — per-plan resource caps ───────── */

    /** Does this plan carry its own daily-SMS cap (overrides the global free-tier cap)? */
    public function hasSmsCap(): bool
    {
        return $this->sms_daily_limit !== null;
    }

    /** Does this plan carry its own storage cap in MB (overrides the global free-tier cap)? */
    public function hasStorageCap(): bool
    {
        return $this->storage_mb !== null;
    }

    /**
     * Caps chips for plan cards (admin + seller): only set values are
     * listed — «پیامک روزانه: ۲۰» / «فضا: ۲۰۰ مگابایت».
     */
    public function capsChips(): array
    {
        $chips = [];

        if ($this->hasSmsCap()) {
            $chips[] = 'پیامک روزانه: '.Fmt::toFa($this->sms_daily_limit);
        }

        if ($this->hasStorageCap()) {
            $chips[] = 'فضا: '.Fmt::toFa($this->storage_mb).' مگابایت';
        }

        return $chips;
    }

    /** Whether this plan defines a SPECIAL commission rate. */
    public function hasCommissionOverride(): bool
    {
        return in_array($this->commission_type, ['percent', 'fixed'], true)
            && $this->commission_value !== null;
    }

    /** Human commission line for the plan card: «کمیسیون صفر» / «طبق نرخ سراسری». */
    public function commissionLabel(): string
    {
        if (! $this->hasCommissionOverride()) {
            return 'کمیسیون طبق نرخ سراسری';
        }

        return $this->commission_type === 'fixed'
            ? 'کمیسیون ثابت '.Fmt::money($this->commission_value).' به‌ازای هر سفارش'
            : 'کمیسیون '.Fmt::toFa($this->commission_value).'٪';
    }

    /** Human duration line: «۳۰ روزه». */
    public function durationLabel(): string
    {
        return Fmt::toFa($this->duration_days).' روزه';
    }

    /** Human boost line for cards/forms. */
    public function boostLabel(): string
    {
        return match ($this->boost_level) {
            self::BOOST_SPECIAL => 'اولویت ویژه در صفحهٔ اصلی',
            self::BOOST_NORMAL => 'اولویت عادی در صفحهٔ اصلی',
            default => 'بدون اولویت نمایش',
        };
    }

    /** Boost options for the admin form + labels. */
    public static function boostOptions(): array
    {
        return [
            self::BOOST_NONE => 'بدون اولویت',
            self::BOOST_NORMAL => 'اولویت عادی',
            self::BOOST_SPECIAL => 'اولویت ویژه',
        ];
    }

    /** Sellable plans for the seller panel — active, cheapest-durations first by sort. */
    public static function sellable(): Collection
    {
        return static::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->orderBy('duration_days')
            ->orderBy('id')
            ->get();
    }

    /** The plan an admin designated for the «دورهٔ معرفی» campaign (falls back to price-0 elsewhere). */
    public static function introCarrier(): ?self
    {
        return static::query()
            ->where('is_active', true)
            ->where('kind', self::KIND_INTRO)
            ->orderBy('sort')
            ->orderBy('id')
            ->first();
    }

    /** The plan an admin designated for the trial campaign (falls back to price-0 elsewhere). */
    public static function trialCarrier(): ?self
    {
        return static::query()
            ->where('is_active', true)
            ->where('kind', self::KIND_TRIAL)
            ->orderBy('sort')
            ->orderBy('id')
            ->first();
    }

    /** The classic free grant carrier — first active price-0 plan. */
    public static function freeCarrier(): ?self
    {
        return static::query()
            ->where('is_active', true)
            ->where('price', 0)
            ->orderBy('sort')
            ->orderBy('duration_days')
            ->orderBy('id')
            ->first();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(SellerSubscription::class);
    }
}
