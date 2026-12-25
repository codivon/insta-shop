<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\Plan;
use App\Models\SellerSubscription;
use App\Models\Setting;
use App\Support\ActivityLogger;
use App\Support\Fmt;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Admin — «پلن‌های اشتراک» (v0.22.0): CRUD over the sellable plans.
 * Each plan carries duration_days + price (Toman) and OPTIONALLY its own
 * commission rate (null = «طبق نرخ سراسری»). Deactivation is the safe
 * retirement path — hard delete is refused once subscriptions exist so
 * the sellers' history always keeps its plan title.
 *
 * v0.57.0 — «این موارد را در پلن‌های اشتراک هم اضافه کن که مشخص کنیم
 * این اشتراکی که وارد کردیم چی هست»: every plan now declares its KIND
 * (عادی / دورهٔ معرفی / آزمایشی / رایگان — the kind steers which plan
 * carries each welcome campaign) and may carry per-plan resource caps
 * (SMS daily + storage MB) that FreeTier enforces over the global
 * free-tier defaults. The page also shows the LIVE status of the
 * «دورهٔ معرفی مالونا» campaign (quota counter «x از y» + fallback
 * trial) so the owner sees exactly what new sellers receive.
 */
#[Layout('layouts.admin-slot')]
class PlansPage extends Component
{
    use GuardsPermissions;
    use NotifiesOnValidation;

    protected static string $permission = 'admin.plans';

    /** null = create mode, otherwise the plan being edited. */
    public ?int $editingId = null;

    public bool $formOpen = false;

    public string $title = '';

    public string $tagline = '';

    public string $features = ''; // one feature per line

    public string $durationDays = '30';

    public string $price = '0';

    public string $commissionType = ''; // '' | percent | fixed

    public string $commissionValue = '0';

    public string $kind = Plan::KIND_REGULAR; // v0.57.0 — این پلن چیست؟

    public string $smsLimit = ''; // v0.57.0 — '' = طبق قواعد سراسری

    public string $storageMb = ''; // v0.57.0 — '' = طبق قواعد سراسری

    public string $boostLevel = '0'; // 0 = بدون اولویت | 1 = عادی | 2 = ویژه

    public bool $oneTime = false; // v0.24.0 — خرید یک‌بارمصرف (بدون تمدید)

    public bool $isActive = true;

    public string $sort = '0';

    public function toggleForm(?int $planId = null): void
    {
        $this->formOpen = ! $this->formOpen || ($planId !== null && $planId !== $this->editingId);

        if (! $this->formOpen) {
            $this->resetForm();

            return;
        }

        if ($planId !== null) {
            $plan = Plan::query()->findOrFail($planId);
            $this->editingId = $plan->id;
            $this->title = (string) $plan->title;
            $this->tagline = (string) $plan->tagline;
            $this->features = implode("\n", (array) $plan->features);
            $this->durationDays = (string) $plan->duration_days;
            $this->price = (string) $plan->price;
            $this->commissionType = $plan->hasCommissionOverride() ? (string) $plan->commission_type : '';
            $this->commissionValue = (string) ($plan->commission_value ?? 0);
            $this->kind = (string) ($plan->kind ?? Plan::KIND_REGULAR);
            $this->smsLimit = $plan->sms_daily_limit !== null ? (string) $plan->sms_daily_limit : '';
            $this->storageMb = $plan->storage_mb !== null ? (string) $plan->storage_mb : '';
            $this->boostLevel = (string) $plan->boost_level;
            $this->oneTime = $plan->isOneTime();
            $this->isActive = $plan->is_active;
            $this->sort = (string) $plan->sort;
        }

        $this->resetErrorBag();
    }

    public function cancelForm(): void
    {
        $this->skipRender();
        $this->formOpen = false;
        $this->resetForm();
    }

    /** Open the create modal (distinct action so the modal never fights the edit toggle). */
    public function openCreate(): void
    {
        $this->resetForm();
        $this->editingId = null;
        $this->formOpen = true;
        $this->resetErrorBag();
    }

    public function updatedCommissionType(): void
    {
        $this->commissionValue = '0';
    }

    public function toggleActive(int $planId): void
    {
        $plan = Plan::query()->findOrFail($planId);
        $plan->forceFill(['is_active' => ! $plan->is_active])->save();

        ActivityLogger::log('plan.updated', 'پلن اشتراک «'.$plan->title.'» '.($plan->is_active ? 'فعال' : 'غیرفعال').' شد', subject: $plan);

        $this->dispatch('panel-toast', message: $plan->is_active ? 'پلن فعال شد. ✅' : 'پلن غیرفعال شد — دیگر در لیست خرید فروشندگان دیده نمی‌شود. ⛔', type: 'success');
    }

    public function delete(int $planId): void
    {
        $plan = Plan::query()->findOrFail($planId);

        $used = SellerSubscription::query()->where('plan_id', $planId)->exists();

        if ($used) {
            $this->addError('form', 'برای این پلن اشتراک ثبت شده است و حذفش تاریخچهٔ فروشندگان را می‌شکند — آن را «غیرفعال» کنید تا فقط از فروش خارج شود.');

            return;
        }

        ActivityLogger::log('plan.deleted', 'پلن اشتراک «'.$plan->title.'» حذف شد', before: $plan->only(['title', 'duration_days', 'price']), subject: $plan);
        $plan->delete();

        $this->dispatch('panel-toast', message: 'پلن حذف شد. 🗑', type: 'success');
    }

    public function save(): void
    {
        $this->validateWithToast(fn () => $this->validate($this->rules(), $this->messages()));

        $features = collect(preg_split('/\r\n|\r|\n/', $this->features) ?: [])
            ->map(fn ($line) => trim($line))
            ->filter(fn ($line) => $line !== '')
            ->take(8)
            ->values()
            ->all();

        $payload = [
            'title' => trim($this->title),
            'kind' => $this->kind,
            'tagline' => trim($this->tagline) !== '' ? trim($this->tagline) : null,
            'features' => $features !== [] ? $features : null,
            'duration_days' => (int) $this->durationDays,
            'price' => (int) $this->price,
            'commission_type' => $this->commissionType !== '' ? $this->commissionType : null,
            'commission_value' => $this->commissionType !== '' ? (int) $this->commissionValue : null,
            'sms_daily_limit' => trim($this->smsLimit) !== '' ? max(0, (int) $this->smsLimit) : null,
            'storage_mb' => trim($this->storageMb) !== '' ? max(0, (int) $this->storageMb) : null,
            'boost_level' => (int) $this->boostLevel,
            'one_time' => $this->oneTime,
            'is_active' => $this->isActive,
            'sort' => (int) $this->sort,
        ];

        if ($this->editingId !== null) {
            $plan = Plan::query()->findOrFail($this->editingId);
            $before = $plan->only(['title', 'tagline', 'duration_days', 'price', 'commission_type', 'commission_value', 'boost_level', 'one_time', 'is_active', 'sort']);
            $plan->update($payload);
            ActivityLogger::log('plan.updated', 'پلن اشتراک «'.$plan->title.'» ویرایش شد', subject: $plan, before: $before, after: $payload);
            $this->dispatch('panel-toast', message: 'پلن ذخیره شد. ✅', type: 'success');
        } else {
            $plan = Plan::query()->create($payload);
            ActivityLogger::log('plan.created', 'پلن اشتراک «'.$plan->title.'» ساخته شد ('.$plan->durationLabel().' — '.Fmt::money($plan->price).')', subject: $plan, after: $payload);
            $this->dispatch('panel-toast', message: 'پلن ساخته شد و در لیست فروشندگان ظاهر شد. ✅', type: 'success');
        }

        $this->formOpen = false;
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->title = '';
        $this->tagline = '';
        $this->features = '';
        $this->durationDays = '30';
        $this->price = '0';
        $this->commissionType = '';
        $this->commissionValue = '0';
        $this->kind = Plan::KIND_REGULAR;
        $this->smsLimit = '';
        $this->storageMb = '';
        $this->boostLevel = '0';
        $this->oneTime = false;
        $this->isActive = true;
        $this->sort = '0';
        $this->resetErrorBag();
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:80'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'features' => ['nullable', 'string', 'max:1000'],
            'durationDays' => ['required', 'integer', 'min:1', 'max:3650'],
            'price' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'commissionType' => ['nullable', 'in:percent,fixed'],
            'commissionValue' => [
                'required',
                'integer',
                'min:0',
                $this->commissionType === 'percent' ? 'max:100' : 'max:999999999999',
            ],
            'kind' => ['required', 'in:'.implode(',', array_keys(Plan::kindOptions()))],
            'smsLimit' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'storageMb' => ['nullable', 'integer', 'min:0', 'max:1024000'],
            'boostLevel' => ['required', 'integer', 'in:0,1,2'],
            'oneTime' => ['boolean'],
            'isActive' => ['boolean'],
            'sort' => ['required', 'integer', 'min:0', 'max:9999'],
        ];
    }

    protected function messages(): array
    {
        return [
            'title.required' => 'عنوان پلن را وارد کنید.',
            'title.max' => 'عنوان پلن حداکثر ۸۰ نویسه است.',
            'durationDays.required' => 'مدت اعتبار (روز) را وارد کنید.',
            'durationDays.min' => 'مدت اعتبار باید حداقل ۱ روز باشد.',
            'price.required' => 'قیمت پلن را وارد کنید (۰ = رایگان).',
            'price.integer' => 'قیمت باید عدد باشد.',
            'commissionValue.required' => 'مقدار کمیسیون را وارد کنید.',
            'commissionValue.integer' => 'مقدار کمیسیون باید عدد باشد.',
            'commissionValue.min' => 'کمیسیون نمی‌تواند منفی باشد.',
            'commissionValue.max' => 'درصد کمیسیون حداکثر ۱۰۰ است.',
        ];
    }

    public function render()
    {
        $plans = Plan::query()->orderBy('sort')->orderBy('id')->get();

        // v0.57.0 — live «دورهٔ معرفی مالونا» status for the plans page:
        // the owner sees the quota counter (۱ از ۱۰۰), days and the
        // automatic 14-day fallback trial exactly as new sellers get them.
        $introGranted = SellerSubscription::query()
            ->where('campaign', SellerSubscription::CAMPAIGN_INTRO)
            ->count();

        return view('livewire.admin.plans-page', [
            'plans' => $plans,
            'subscriptionCounts' => SellerSubscription::query()
                ->selectRaw('plan_id, count(*) as total')
                ->groupBy('plan_id')
                ->pluck('total', 'plan_id'),
            'activeSubs' => SellerSubscription::query()->where('ends_at', '>', now())->count(),
            'subsRevenue' => (int) SellerSubscription::query()->where('price_paid', '>', 0)->sum('price_paid'),
            'boostOptions' => Plan::boostOptions(),
            'kindOptions' => Plan::kindOptions(),
            'introStatus' => [
                'enabled' => (bool) Setting::get('shops.intro_offer_enabled', false),
                'days' => (int) Setting::get('shops.intro_days', 90),
                'slots' => max(0, (int) Setting::get('shops.intro_slots', 100)),
                'granted' => $introGranted,
                'trialDays' => (int) Setting::get('shops.trial_days', 0),
                'carrierTitle' => (Plan::introCarrier() ?? Plan::freeCarrier())?->title,
            ],
            'formPlan' => $this->editingId !== null && $this->formOpen ? Plan::query()->find($this->editingId) : null,
        ])->title('پلن‌های اشتراک')
            ->layout('layouts.admin-slot', ['breadcrumb' => 'مدیریت کل — پلن‌های اشتراک']);
    }
}
