<?php

namespace App\Livewire\Admin\Settings;

use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\Setting;
use App\Support\ActivityLogger;
use Livewire\Component;

/**
 * Admin — «تنظیمات فروشگاه‌ها» (batch 79 + v0.22.0 + v0.24.0 + v0.25.0):
 *   • تایید خودکار فروشنده — new sellers skip the pending queue;
 *   • اشتراک رایگان خودکار (v0.25.0 — client: «برای فروشنده ای که تازه
 *     ثبت نام میکنه، میخوام اشتراک رایگان خودکار براش فعال بشه و این
 *     مورد را در تنضیمات فروشندگان اضافه کن») — when ON, every new
 *     registration is granted the active free plan (price = 0) instantly;
 *   • کمیسیون سراسری — percent (٪ of each shop's goods total) or fixed
 *     (تومان flat per shop per order); sellers may override it personally
 *     from their own edit modal (SellersIndex);
 *   • نردبان — ONE master toggle (روشن/خاموش) ONLY (client: «در بخش
 *     نردبان فقط خاموش روشن باشد») — all bump PRICING lives in the
 *     dedicated «طرح‌های نردبان» page (BumpPlan rows), not here.
 *
 * RETIRED in v0.24.0: دورهٔ آزمایشی اشتراک (shops.subscription_trial_days)
 * — the client found it useless; no new trial is ever minted and the
 * setting is no longer written. Old trial rows in history keep rendering.
 *
 * Stored as settings group "shops": auto_approve_seller /
 * auto_free_subscription / commission_type / commission_value /
 * commission_ceiling_enabled / commission_ceiling / bump_enabled.
 * Default commission = صفر.
 *
 * v0.46.0 — سقف کمیسیون: a master toggle + a Toman amount; when enabled,
 * the site commission NEVER exceeds the ceiling — no matter the source
 * (global percent/fixed, the seller's personal override or the active
 * plan's override). Enforced at the single choke point
 * Seller::commissionFor() so every settlement path (wallet credit, split
 * plan, BNPL settlement, slice-cancel fallback) is capped identically.
 */
class ShopsSettings extends Component
{
    use GuardsPermissions;
    use NotifiesOnValidation;

    protected static string $permission = 'admin.settings.shops';

    public bool $autoApprove = false;

    public bool $autoFreeSubscription = false;

    public string $commissionType = 'percent'; // percent | fixed

    public string $commissionValue = '0';

    /** سقف کمیسیون — ON/OFF (v0.46.0). */
    public bool $commissionCeilingEnabled = false;

    /** سقف کمیسیون — the Toman amount (string input, stored as int). */
    public string $commissionCeiling = '0';

    public bool $bumpEnabled = false;

    /* ── v0.53.0 — دورهٔ معرفی / آزمایشی / سقف منابع / وفاداری / یادآوری ── */
    public bool $introOfferEnabled = false;

    public string $introDays = '90';

    public string $introSlots = '100';

    public string $trialDays = '0';

    public string $freeSmsDaily = '20';

    public string $freeStorageMb = '200';

    public bool $loyaltyEnabled = false;

    public string $loyaltyPercent = '10';

    public string $loyaltyMinRenewals = '2';

    public string $nudgeInactiveDays = '7';

    public function mount(): void
    {
        $this->autoApprove = (bool) Setting::get('shops.auto_approve_seller', false);
        $this->autoFreeSubscription = (bool) Setting::get('shops.auto_free_subscription', false);
        $this->commissionType = (string) Setting::get('shops.commission_type', 'percent');
        $this->commissionType = in_array($this->commissionType, ['percent', 'fixed'], true) ? $this->commissionType : 'percent';
        $this->commissionValue = (string) (int) Setting::get('shops.commission_value', 0);
        $this->commissionCeilingEnabled = (bool) Setting::get('shops.commission_ceiling_enabled', false);
        $this->commissionCeiling = (string) (int) Setting::get('shops.commission_ceiling', 0);
        // v0.57.0 fix — this line previously read Setting::get('shops.bump_enabled',
        // 'shops.intro_offer_enabled', …) — a 4-arg call whose 2nd arg (the
        // DEFAULT) was the literal string 'shops.intro_offer_enabled', so a
        // missing key made bumpEnabled truthy regardless of the real toggle.
        $this->bumpEnabled = (bool) Setting::get('shops.bump_enabled', false);
        $this->introOfferEnabled = (bool) Setting::get('shops.intro_offer_enabled', false);
        $this->introDays = (string) (int) Setting::get('shops.intro_days', 90);
        $this->introSlots = (string) (int) Setting::get('shops.intro_slots', 100);
        $this->trialDays = (string) (int) Setting::get('shops.trial_days', 0);
        $this->freeSmsDaily = (string) (int) Setting::get('shops.free_sms_daily', 20);
        $this->freeStorageMb = (string) (int) Setting::get('shops.free_storage_mb', 200);
        $this->loyaltyEnabled = (bool) Setting::get('shops.loyalty_enabled', false);
        $this->loyaltyPercent = (string) (int) Setting::get('shops.loyalty_percent', 10);
        $this->loyaltyMinRenewals = (string) (int) Setting::get('shops.loyalty_min_renewals', 2);
        $this->nudgeInactiveDays = (string) (int) Setting::get('shops.nudge_inactive_days', 7);
    }

    public function updatedCommissionType(): void
    {
        $this->commissionValue = '0';
    }

    protected function rules(): array
    {
        return [
            'autoApprove' => ['boolean'],
            'autoFreeSubscription' => ['boolean'],
            'commissionType' => ['required', 'in:percent,fixed'],
            'commissionValue' => [
                'required',
                'integer',
                'min:0',
                $this->commissionType === 'percent' ? 'max:100' : 'max:999999999999',
            ],
            'commissionCeilingEnabled' => ['boolean'],
            'commissionCeiling' => [
                $this->commissionCeilingEnabled ? 'required' : 'nullable',
                'integer',
                'min:0',
                'max:999999999999',
            ],
            'bumpEnabled' => ['boolean'],
            'introOfferEnabled' => ['boolean'],
            'introDays' => ['required', 'integer', 'min:1', 'max:3650'],
            'introSlots' => ['required', 'integer', 'min:1', 'max:100000'],
            'trialDays' => ['required', 'integer', 'min:0', 'max:365'],
            'freeSmsDaily' => ['required', 'integer', 'min:0', 'max:1000'],
            'freeStorageMb' => ['required', 'integer', 'min:10', 'max:102400'],
            'loyaltyEnabled' => ['boolean'],
            'loyaltyPercent' => ['required', 'integer', 'min:1', 'max:90'],
            'loyaltyMinRenewals' => ['required', 'integer', 'min:1', 'max:50'],
            'nudgeInactiveDays' => ['required', 'integer', 'min:3', 'max:180'],
        ];
    }

    protected function messages(): array
    {
        return [
            'commissionValue.required' => 'مقدار کمیسیون را وارد کنید.',
            'commissionValue.integer' => 'مقدار کمیسیون باید عدد باشد.',
            'commissionValue.min' => 'کمیسیون نمی‌تواند منفی باشد.',
            'commissionValue.max' => 'درصد کمیسیون حداکثر ۱۰۰ است.',
            'commissionCeiling.required' => 'مبلغ سقف کمیسیون را وارد کنید.',
            'commissionCeiling.integer' => 'مبلغ سقف کمیسیون باید عدد باشد.',
            'commissionCeiling.min' => 'سقف کمیسیون نمی‌تواند منفی باشد.',
            'commissionCeiling.max' => 'مبلغ سقف کمیسیون بیش از حد بزرگ است.',
        ];
    }

    public function save(): void
    {
        $this->validateWithToast(fn () => $this->validate($this->rules(), $this->messages()));

        $pairs = [
            'shops.auto_approve_seller' => $this->autoApprove ? '1' : '0',
            'shops.auto_free_subscription' => $this->autoFreeSubscription ? '1' : '0',
            'shops.commission_type' => $this->commissionType,
            'shops.commission_value' => (int) $this->commissionValue,
            'shops.commission_ceiling_enabled' => $this->commissionCeilingEnabled ? '1' : '0',
            'shops.commission_ceiling' => (int) $this->commissionCeiling,
            'shops.bump_enabled' => $this->bumpEnabled ? '1' : '0',
        ];

        $snapshot = ActivityLogger::settingsSnapshot(array_keys($pairs));

        Setting::set('shops.auto_approve_seller', $this->autoApprove, 'boolean');
        Setting::set('shops.auto_free_subscription', $this->autoFreeSubscription, 'boolean');
        Setting::set('shops.commission_type', $this->commissionType, 'text');
        Setting::set('shops.commission_value', (int) $this->commissionValue, 'number');
        Setting::set('shops.commission_ceiling_enabled', $this->commissionCeilingEnabled, 'boolean');
        Setting::set('shops.commission_ceiling', (int) $this->commissionCeiling, 'number');
        Setting::set('shops.bump_enabled', $this->bumpEnabled, 'boolean');
        Setting::set('shops.intro_offer_enabled', $this->introOfferEnabled, 'boolean');
        Setting::set('shops.intro_days', (int) $this->introDays, 'number');
        Setting::set('shops.intro_slots', (int) $this->introSlots, 'number');
        Setting::set('shops.trial_days', (int) $this->trialDays, 'number');
        Setting::set('shops.free_sms_daily', (int) $this->freeSmsDaily, 'number');
        Setting::set('shops.free_storage_mb', (int) $this->freeStorageMb, 'number');
        Setting::set('shops.loyalty_enabled', $this->loyaltyEnabled, 'boolean');
        Setting::set('shops.loyalty_percent', (int) $this->loyaltyPercent, 'number');
        Setting::set('shops.loyalty_min_renewals', (int) $this->loyaltyMinRenewals, 'number');
        Setting::set('shops.nudge_inactive_days', (int) $this->nudgeInactiveDays, 'number');

        ActivityLogger::logSettingsChanged('تنظیمات فروشگاه‌ها (تایید خودکار، اشتراک رایگان خودکار، کمیسیون سراسری، سقف کمیسیون و کلید نردبان) ویرایش شد', $snapshot, $pairs);

        $this->dispatch('panel-toast', message: 'تنظیمات فروشگاه‌ها ذخیره شد. ✅', type: 'success');
    }

    public function render()
    {
        return view('livewire.admin.settings.shops-settings');
    }
}
