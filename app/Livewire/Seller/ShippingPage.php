<?php

namespace App\Livewire\Seller;

use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\Carrier;
use App\Models\CarrierTariff;
use App\Models\City;
use App\Models\Province;
use App\Models\Shop;
use App\Support\Fmt;
use App\Support\ImagePayload;
use App\Support\IranHolidays;
use App\Support\JDate;
use App\Support\SellerOnboarding;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * «حمل و نقل» — seller shipping methods (روش‌های ارسال) — static shell (R2-6b).
 *
 * NOT #[Lazy] anymore: the SHELL (header, intro + «جدید» button, hint box,
 * toast) AND the whole create/edit modal with all its FIELDS render inline
 * with the page HTML — client rule: «هدر، عنوان ها، متن ها، دکمه ها، فلد ها
 * جزو موارد ثابت هستند». Only the carriers LIST is a separate #[Lazy]
 * child: ShippingList (rows + toggle/delete row actions + «ویرایش» which
 * bridges back here via the ip-shipping-edit event to fill this form).
 *
 * The create/edit modal follows the requested sample layout: three tabs
 * (اطلاعات کلی / مناطق و هزینه‌ها / بازه زمانی ارسال) with the exact same
 * fields. Provinces & cities come from the seeded location tables and are
 * managed ONLY from the admin panel.
 *
 * Bridge (no orphaned pairs):
 *  • parent → child : dispatch('ip-shipping-changed') after createCarrier()
 *    so the list child re-queries.
 *  • child → parent : #[On('ip-shipping-edit')] → openEditModal(id) —
 *    the edit button lives on the child's rows but the FORM lives here.
 *  • child → shell  : dispatch('shipping-toast', ...) from the child's
 *    deleteCarrier is heard by the @shipping-toast.window Alpine listener
 *    on this page root (unchanged).
 */
#[Layout('layouts.seller-slot', ['hideTabbar' => true])]
class ShippingPage extends Component
{
    use NotifiesOnValidation;
    use WithFileUploads;

    /* ══════════ modal state ══════════ */

    /** Sample parity: the modal opens/closes with showCreateModal; when
     *  editId is set the same form saves the existing carrier instead. */
    public bool $showCreateModal = false;

    public ?int $editId = null;

    /* ══════════ form fields (same names as the sample) ══════════ */

    public string $createTitle = '';

    /** Newly picked image (TemporaryUploadedFile). */
    public $createImage = null;

    /** Keep/replace/remove the saved image while editing. */
    public bool $removeImage = false;

    public bool $createIsActive = true;

    public string $createWaitingTime = '';

    public string $createMaxPackageWeight = '';

    public string $createMinPackageWeight = '';

    public string $createDescription = '';

    public int $createProvinceId = 0;

    public int $createCityId = 0;

    public bool $createCarrigeForward = false;

    public string $createBasePrice = '';

    public string $createFreeShippingWeight = '';

    public string $createFreeShippingPrice = '';

    public string $createExtraCost = '';

    public string $createCoveredCities = Carrier::COVERED_ALL;

    /** Selected city ids when covered_cities = select_city. */
    public array $createCoveredCityIds = [];

    /** Province filter of the covered-city picker. */
    public int $createZoneProvinceId = 0;

    public string $createDeliveryTimeType = Carrier::TIME_DEFAULT;

    public int $createStartDaysAfterOrder = 1;

    public string $createDefaultDeliveryRange = '';

    /** «انتخاب توسط کاربر» — how many days the customer picks from (۷/۱۰/۱۵/۲۰ روزه). */
    public int $createUserSelectRanges = 7;

    /** «انتخاب توسط کاربر» — remove جمعه‌ها from the selectable days. */
    public bool $createDisableFridays = false;

    /** «انتخاب توسط کاربر» — remove تعطیلات رسمی from the selectable days. */
    public bool $createDisableHolidays = false;

    /* ══════════ holidays file availability ══════════ */

    /**
     * First Jalali year of the pickable window whose holiday file is NOT
     * bundled — null when every needed year exists. The «غیرفعال کردن
     * تعطیلات رسمی» toggle is disabled while this is set (فایل نیست).
     */
    public function getHolidaysFileMissingYearProperty(): ?int
    {
        // The window the seller can currently produce: from «start days
        // after order» up to the longest range + a generous guard.
        $from = Carbon::today()->addDays(max(1, (int) $this->createStartDaysAfterOrder));
        $to = $from->copy()->addDays(31 + 14);

        $fromJy = JDate::toJalali((int) $from->format('Y'), (int) $from->format('n'), (int) $from->format('j'))[0];
        $toJy = JDate::toJalali((int) $to->format('Y'), (int) $to->format('n'), (int) $to->format('j'))[0];

        for ($jy = $fromJy; $jy <= $toJy; $jy++) {
            if (! IranHolidays::exists($jy)) {
                return $jy;
            }
        }

        return null;
    }

    /** Whether the holiday toggle must be forced off (file missing). */
    public function getHolidaysUnavailableProperty(): bool
    {
        return $this->holidaysFileMissingYear !== null;
    }

    /** Weight tiers (تعرفه‌های وزنی) — batch 74: [{zone_type, max_weight, cost}]. */
    public array $createTariffs = [];

    public function mount(): void
    {
        $this->shop(); // ensure the shop exists
    }

    protected function shop()
    {
        return once(function (): Shop {
            $seller = auth('seller')->user();

            if (! $seller) {
                // نشست فروشنده منقضی شده (کامیت Lazy از مسیر update که
                // میدل‌ور panel.auth را رد نمی‌کند عبور می‌کند) — به شیت
                // ورود هدایت می‌شویم؛ «new Shop» فقط پوستهٔ گذراست تا کامیت
                // بدون TypeError تمام شود و ریدایرکت اعمال شود.
                $this->redirect(route('seller.login'), navigate: true);

                return new Shop;
            }

            return Shop::ensureForSeller($seller);
        });
    }

    /* ══════════ modal lifecycle ══════════ */

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->resetErrorBag();
        $this->showCreateModal = true;

        // reset the Alpine tab back to «اطلاعات کلی»
        $this->dispatch('shipping-modal-open');
    }

    /** List row → «ویرایش»: the rows live in the #[Lazy] ShippingList child
     *  but the form state lives HERE — one event hop, same request cycle. */
    #[On('ip-shipping-edit')]
    public function openEditModal(int $id): void
    {
        $carrier = $this->findCarrier($id);

        if (! $carrier) {
            return;
        }

        $this->resetForm();
        $this->resetErrorBag();

        $this->editId = $carrier->id;
        $this->createTitle = (string) $carrier->title;
        $this->createIsActive = (bool) $carrier->is_active;
        $this->createWaitingTime = (string) ($carrier->waiting_time ?? '');
        $this->createMaxPackageWeight = $carrier->max_package_weight ? (string) $carrier->max_package_weight : '';
        $this->createMinPackageWeight = $carrier->min_package_weight ? (string) $carrier->min_package_weight : '';
        $this->createDescription = (string) ($carrier->description ?? '');
        $this->createProvinceId = (int) ($carrier->origin_province_id ?? 0);
        $this->createCityId = (int) ($carrier->origin_city_id ?? 0);
        $this->createCarrigeForward = (bool) $carrier->carriage_forward;
        $this->createBasePrice = $carrier->base_price ? (string) $carrier->base_price : '';
        $this->createFreeShippingWeight = $carrier->free_shipping_weight ? (string) $carrier->free_shipping_weight : '';
        $this->createFreeShippingPrice = $carrier->free_shipping_price ? (string) $carrier->free_shipping_price : '';
        $this->createExtraCost = (string) ($carrier->extra_cost ?: 0);
        $this->createCoveredCities = $carrier->covered_cities;
        $this->createCoveredCityIds = $carrier->cities()->pluck('city_id')->map(fn ($v) => (int) $v)->all();
        $this->createDeliveryTimeType = $carrier->delivery_time_type;

        // B3 fix: demo/legacy carriers store start_days_after_order = 0
        // (seeder's «same-day bike» rows) while this modal's select only
        // offers ۱..۱۱ — a raw 0 leaves the prop under the rules()
        // min:1 rule with no visible field to fix it, so EVERY save of
        // such a carrier failed silently («must be at least 1» toast,
        // modal stuck open, DB untouched). Clamp on load exactly like
        // Carrier::deliveryRangeLabel() already does on the storefront.
        $this->createStartDaysAfterOrder = min(11, max(1, (int) $carrier->start_days_after_order));
        $this->createDefaultDeliveryRange = (string) ($carrier->default_delivery_range ?? '');
        $this->createUserSelectRanges = (int) ($carrier->user_select_ranges ?? 7);
        $this->createDisableFridays = (bool) $carrier->disable_fridays;

        // Holiday file gone for the needed years → the toggle is disabled
        // and shows a «فایل نیست» note; don't present a checked-but-dead box.
        $this->createDisableHolidays = (bool) $carrier->disable_holidays && ! $this->holidaysUnavailable;

        /* ── تعرفه‌های وزنی ── */
        $this->createTariffs = $carrier->tariffs
            ->map(fn (CarrierTariff $tariff) => [
                'zone_type' => $tariff->zone_type,
                'max_weight' => (string) $tariff->max_weight,
                'cost' => (string) $tariff->cost,
            ])
            ->values()
            ->all();

        $this->showCreateModal = true;

        $this->dispatch('shipping-modal-open');
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
        $this->editId = null;
    }

    private function resetForm(): void
    {
        $this->editId = null;
        $this->createTitle = '';
        $this->createImage = null;
        $this->removeImage = false;
        $this->createIsActive = true;
        $this->createWaitingTime = '';
        $this->createMaxPackageWeight = '';
        $this->createMinPackageWeight = '';
        $this->createDescription = '';
        $this->createProvinceId = 0;
        $this->createCityId = 0;
        $this->createCarrigeForward = false;
        $this->createBasePrice = '';
        $this->createFreeShippingWeight = '';
        $this->createFreeShippingPrice = '';
        $this->createExtraCost = '';
        $this->createCoveredCities = Carrier::COVERED_ALL;
        $this->createCoveredCityIds = [];
        $this->createZoneProvinceId = 0;
        $this->createDeliveryTimeType = Carrier::TIME_DEFAULT;
        $this->createStartDaysAfterOrder = 1;
        $this->createDefaultDeliveryRange = '';
        $this->createUserSelectRanges = 7;
        $this->createDisableFridays = false;
        $this->createDisableHolidays = false;
        $this->createTariffs = [];
    }

    /* ══════════ tariff rows (74) ══════════ */

    public function addTariffRow(): void
    {
        if (count($this->createTariffs) >= 12) {
            return;
        }

        $this->createTariffs[] = [
            'zone_type' => CarrierTariff::ZONE_IN,
            'max_weight' => '',
            'cost' => '',
        ];
    }

    public function removeTariffRow(int $index): void
    {
        if (! isset($this->createTariffs[$index])) {
            return;
        }

        unset($this->createTariffs[$index]);
        $this->createTariffs = array_values($this->createTariffs);
    }

    public function updatedCreateTariffs($value, string $key): void
    {
        // Persian digits → latin for the numeric inputs (key = "0.max_weight")
        if (str_ends_with($key, '.max_weight') || str_ends_with($key, '.cost')) {
            [$index, $field] = explode('.', $key);

            if (isset($this->createTariffs[(int) $index])) {
                $this->createTariffs[(int) $index][$field] = Fmt::toLatin((string) $value);
            }
        }
    }

    /* ══════════ cascades ══════════ */

    public function updatedCreateProvinceId(): void
    {
        $this->createCityId = 0;
    }

    public function updatedCreateCoveredCities(): void
    {
        if ($this->createCoveredCities === Carrier::COVERED_ALL) {
            $this->createCoveredCityIds = [];
        }
    }

    /* ══════════ input normalizers (Persian digits → latin) ══════════ */

    public function updatedCreateMaxPackageWeight($value): void
    {
        $this->createMaxPackageWeight = Fmt::toLatin((string) $value);
    }

    public function updatedCreateMinPackageWeight($value): void
    {
        $this->createMinPackageWeight = Fmt::toLatin((string) $value);
    }

    public function updatedCreateFreeShippingWeight($value): void
    {
        $this->createFreeShippingWeight = Fmt::toLatin((string) $value);
    }

    public function updatedCreateFreeShippingPrice($value): void
    {
        $this->createFreeShippingPrice = Fmt::toLatin((string) $value);
    }

    public function updatedCreateExtraCost($value): void
    {
        $this->createExtraCost = Fmt::toLatin((string) $value);
    }

    public function updatedCreateBasePrice($value): void
    {
        $this->createBasePrice = Fmt::toLatin((string) $value);
    }

    /* ══════════ persistence ══════════ */

    /** wire:submit of the modal — creates when editId is null, updates otherwise. */
    public function createCarrier(): void
    {
        $wasEditing = $this->editId !== null;

        try {
            $this->validate($this->rules(), $this->messages());
        } catch (ValidationException $exception) {
            $keys = array_keys($exception->errors());
            $firstMsg = collect($exception->errors())->flatten()->filter()->first();

            // first error message as a loud toast + jump to the failing tab
            $this->dispatch('panel-toast', message: $firstMsg ?: 'لطفاً خطاهای فرم را برطرف کنید.');
            $this->dispatch('shipping-modal-errors', tab: $this->errorTabOf($keys[0] ?? ''));

            throw $exception;
        }

        $carrier = $this->editId
            ? $this->findCarrier($this->editId)
            : new Carrier(['shop_id' => $this->shop()->id]);

        if (! $carrier) {
            $this->closeCreateModal();

            return;
        }

        $carrier->fill([
            'title' => trim($this->createTitle),
            'is_active' => $this->createIsActive,
            'waiting_time' => trim($this->createWaitingTime) !== '' ? trim($this->createWaitingTime) : null,
            'max_package_weight' => $this->createMaxPackageWeight !== '' ? (int) $this->createMaxPackageWeight : null,
            'min_package_weight' => $this->createMinPackageWeight !== '' ? (int) $this->createMinPackageWeight : null,
            'description' => trim($this->createDescription) !== '' ? trim($this->createDescription) : null,
            'origin_province_id' => $this->createProvinceId > 0 ? $this->createProvinceId : null,
            'origin_city_id' => $this->createCityId > 0 ? $this->createCityId : null,
            'carriage_forward' => $this->createCarrigeForward,
            'base_price' => $this->createBasePrice !== '' ? (int) $this->createBasePrice : 0,
            'free_shipping_weight' => $this->createFreeShippingWeight !== '' ? (int) $this->createFreeShippingWeight : null,
            'free_shipping_price' => $this->createFreeShippingPrice !== '' ? (int) $this->createFreeShippingPrice : null,
            'extra_cost' => $this->createExtraCost !== '' ? (int) $this->createExtraCost : 0,
            'covered_cities' => $this->createCoveredCities,
            'delivery_time_type' => $this->createDeliveryTimeType,
            'start_days_after_order' => (int) $this->createStartDaysAfterOrder,
            'default_delivery_range' => trim($this->createDefaultDeliveryRange) !== '' ? trim($this->createDefaultDeliveryRange) : null,
            'user_select_ranges' => $this->createDeliveryTimeType === Carrier::TIME_USER_SELECT ? (int) $this->createUserSelectRanges : null,
            'disable_fridays' => $this->createDeliveryTimeType === Carrier::TIME_USER_SELECT ? $this->createDisableFridays : false,
            // never persist the holiday filter without its data file
            'disable_holidays' => $this->createDeliveryTimeType === Carrier::TIME_USER_SELECT
                ? ($this->createDisableHolidays && ! $this->holidaysUnavailable)
                : false,
        ]);

        if (! $carrier->exists) {
            $carrier->sort = (int) Carrier::query()->where('shop_id', $this->shop()->id)->max('sort') + 1;
        }

        $carrier->save();

        /* ── image ── */
        if ($this->createImage) {
            if ($carrier->image_path) {
                \Storage::disk('public')->delete($carrier->image_path);
            }

            $carrier->update(['image_path' => $this->createImage->store('carriers', 'public')]);
        } elseif ($this->removeImage && $carrier->image_path) {
            \Storage::disk('public')->delete($carrier->image_path);
            $carrier->update(['image_path' => null]);
        }

        /* ── covered cities pivot ── */
        $carrier->cities()->sync(
            $this->createCoveredCities === Carrier::COVERED_SELECT_CITY ? array_map('intval', $this->createCoveredCityIds) : []
        );

        /* ── تعرفه‌های وزنی (batch 74) ── */
        $this->syncTariffs($carrier);

        $this->closeCreateModal();

        // v0.69.0 — the shipping method completes a checklist step of the
        // seller home — flush the memo so the step vanishes at once.
        SellerOnboarding::flush($this->shop()->seller_id);

        // the list lives in the #[Lazy] ShippingList child now — tell it
        // to re-query (the old single-component render covered it)
        $this->dispatch('ip-shipping-changed');

        $this->dispatch('shipping-toast', message: $wasEditing
            ? 'روش ارسال به‌روزرسانی شد. ✅'
            : 'روش ارسال جدید ایجاد شد. ✅');
    }

    /* toggleCarrier() / deleteCarrier() moved to ShippingList (row actions
     * of the lazy list child — they only mutate carrier rows). */

    private function findCarrier(int $id): ?Carrier
    {
        return Carrier::query()->where('shop_id', $this->shop()->id)->find($id);
    }

    /** Replace the carrier's weight tiers with the modal rows. */
    private function syncTariffs(Carrier $carrier): void
    {
        $rows = collect($this->createTariffs)
            ->map(fn (array $row) => [
                'zone_type' => $row['zone_type'] === CarrierTariff::ZONE_OUT ? CarrierTariff::ZONE_OUT : CarrierTariff::ZONE_IN,
                'max_weight' => (int) $row['max_weight'],
                'cost' => (int) $row['cost'],
            ])
            ->filter(fn (array $row) => $row['max_weight'] > 0 && $row['cost'] >= 0)
            ->sortBy('max_weight')
            ->values();

        $carrier->tariffs()->delete();

        foreach ($rows as $i => $row) {
            $carrier->tariffs()->create($row + ['sort' => $i]);
        }
    }

    /** Which modal tab owns a failing field key (for the auto-jump on errors). */
    private function errorTabOf(string $key): string
    {
        if (str_starts_with($key, 'createDeliveryTimeType')
            || str_starts_with($key, 'createStartDaysAfterOrder')
            || str_starts_with($key, 'createDefaultDeliveryRange')
            || str_starts_with($key, 'createUserSelectRanges')
            || str_starts_with($key, 'createDisableFridays')
            || str_starts_with($key, 'createDisableHolidays')) {
            return 'ranges';
        }

        if (str_starts_with($key, 'createProvinceId')
            || str_starts_with($key, 'createCityId')
            || str_starts_with($key, 'createCarrigeForward')
            || str_starts_with($key, 'createBasePrice')
            || str_starts_with($key, 'createFreeShipping')
            || str_starts_with($key, 'createExtraCost')
            || str_starts_with($key, 'createCovered')
            || str_starts_with($key, 'createTariffs')) {
            return 'zones';
        }

        return 'base';
    }

    /* ══════════ rules ══════════ */

    protected function rules(): array
    {
        return [
            'createTitle' => ['required', 'string', 'min:2', 'max:120'],
            'createImage' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024', ImagePayload::rule()],
            'createIsActive' => ['boolean'],
            'createWaitingTime' => ['nullable', 'string', 'max:120'],
            'createMaxPackageWeight' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'createMinPackageWeight' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'createDescription' => ['nullable', 'string', 'max:2000'],
            'createProvinceId' => ['required', 'integer', 'exists:provinces,id'],
            // unselected select → int 0 — must NOT hit «exists»
            'createCityId' => [Rule::excludeIf(fn () => $this->createCityId === 0), 'integer', 'exists:cities,id'],
            'createCarrigeForward' => ['boolean'],
            'createBasePrice' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'createFreeShippingWeight' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'createFreeShippingPrice' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'createExtraCost' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'createCoveredCities' => ['required', 'in:'.Carrier::COVERED_ALL.','.Carrier::COVERED_SELECT_CITY],
            'createCoveredCityIds' => ['exclude_unless:createCoveredCities,'.Carrier::COVERED_SELECT_CITY, 'required', 'array', 'min:1'],
            'createCoveredCityIds.*' => ['integer', 'exists:cities,id'],
            'createDeliveryTimeType' => ['required', 'in:'.Carrier::TIME_DEFAULT.','.Carrier::TIME_USER_SELECT],
            'createStartDaysAfterOrder' => ['required', 'integer', 'min:1', 'max:11'],
            'createDefaultDeliveryRange' => ['exclude_unless:createDeliveryTimeType,'.Carrier::TIME_DEFAULT, 'required', 'string', 'min:3', 'max:150'],
            'createUserSelectRanges' => ['exclude_unless:createDeliveryTimeType,'.Carrier::TIME_USER_SELECT, 'required', 'integer', 'in:7,10,15,20'],
            'createDisableFridays' => ['boolean'],
            'createDisableHolidays' => ['boolean'],

            /* ── تعرفه‌های وزنی (74) ── */
            'createTariffs' => ['nullable', 'array', 'max:12'],
            'createTariffs.*.zone_type' => ['required', 'in:'.CarrierTariff::ZONE_IN.','.CarrierTariff::ZONE_OUT],
            'createTariffs.*.max_weight' => ['required', 'integer', 'min:1', 'max:10000000'],
            'createTariffs.*.cost' => ['required', 'integer', 'min:0', 'max:999999999999'],
        ];
    }

    protected function messages(): array
    {
        return [
            'createTitle.required' => 'عنوان روش ارسال را وارد کنید.',
            'createTitle.min' => 'عنوان حداقل ۲ کاراکتر است.',
            'createImage.image' => 'فایل انتخاب‌شده تصویر نیست.',
            'createImage.max' => 'حجم تصویر حداکثر ۱ مگابایت است.',
            'createProvinceId.required' => 'استان فروشگاه (مبدأ ارسال) را انتخاب کنید.',
            'createCoveredCityIds.required' => 'حداقل یک شهر تحت پوشش انتخاب کنید.',
            'createDefaultDeliveryRange.required' => 'متن بازه زمانی ارسال پیش‌فرض را وارد کنید.',

            /* B3: the modal select only offers ۱..۱۱ روز بعد — a value outside
             * that window can never be fixed in the UI, so give it a Persian
             * message (previously it fell back to the English «must be at
             * least 1» toast and looked like a dead save button). */
            'createStartDaysAfterOrder.min' => 'شروع بازهٔ زمانی ارسال باید حداقل ۱ روز بعد از ثبت سفارش باشد.',
            'createStartDaysAfterOrder.max' => 'شروع بازهٔ زمانی ارسال حداکثر ۱۱ روز بعد از ثبت سفارش است.',

            'createUserSelectRanges.required' => 'طول بازه انتخابی مشتری (۷/۱۰/۱۵/۲۰ روزه) را انتخاب کنید.',
            'createUserSelectRanges.in' => 'طول بازه انتخابی مشتری باید ۷، ۱۰، ۱۵ یا ۲۰ روزه باشد.',
            'createTariffs.*.zone_type.required' => 'نوع منطقه ارسالی هر پله تعرفه را انتخاب کنید.',
            'createTariffs.*.max_weight.required' => 'حداکثر وزن هر پله تعرفه را وارد کنید.',
            'createTariffs.*.max_weight.min' => 'حداکثر وزن باید بیشتر از صفر باشد.',
            'createTariffs.*.cost.required' => 'هزینه ارسال هر پله تعرفه را وارد کنید.',
        ];
    }

    /* ══════════ computed data ══════════
     * The carriers LIST (its query + eager loads) moved to ShippingList.
     * The modal only needs the ONE carrier being edited (image-removal
     * checkbox) — a targeted query instead of the whole list.
     * The modal-only computeds (provinces / cascaded cities / covered
     * chips) stay here because the modal fields live in this shell. */

    /** The carrier currently loaded into the edit modal (null = create mode). */
    public function getEditCarrierProperty(): ?Carrier
    {
        return $this->editId
            ? Carrier::query()->where('shop_id', $this->shop()->id)->find($this->editId)
            : null;
    }

    public function getProvincesProperty(): Collection
    {
        return Province::query()->orderBy('ordering')->orderBy('id')->get(['id', 'name']);
    }

    /** Cities of the origin province (شهر فروشگاه select). */
    public function getOriginCitiesProperty(): Collection
    {
        return $this->createProvinceId > 0
            ? City::query()->where('province_id', $this->createProvinceId)->orderBy('ordering')->orderBy('id')->get(['id', 'name'])
            : collect();
    }

    /** Cities of the zone-picker province filter (covered-city checkboxes). */
    public function getZoneCitiesProperty(): Collection
    {
        return $this->createZoneProvinceId > 0
            ? City::query()->where('province_id', $this->createZoneProvinceId)->orderBy('ordering')->orderBy('id')->get(['id', 'name'])
            : collect();
    }

    /** Names of the currently covered cities (chips inside the modal). */
    public function getCoveredCitiesNamesProperty(): Collection
    {
        if ($this->createCoveredCityIds === []) {
            return collect();
        }

        return City::query()->whereIn('id', $this->createCoveredCityIds)->get(['id', 'name']);
    }

    /** Province names of the covered cities (grouped chips header). */
    public function getCoveredProvincesLabelProperty(): string
    {
        if ($this->createCoveredCityIds === []) {
            return '';
        }

        $names = City::query()
            ->whereIn('cities.id', $this->createCoveredCityIds)
            ->join('provinces', 'provinces.id', '=', 'cities.province_id')
            ->pluck('provinces.name')
            ->unique()
            ->values();

        return $names->implode('، ');
    }

    public function render()
    {
        $shop = $this->shop();

        /* Province/city lookups feed ONLY the create/edit modal, which the
           blade keeps in the DOM but hides with x-show while closed — pass
           empty data on every closed render so modal toggles stay cheap.
           openCreateModal()/openEditModal() set showCreateModal=true, and
           the render that follows re-fills the selects via morph. */
        $modalOpen = $this->showCreateModal;

        return view('livewire.seller.shipping-page', [
            'shopId' => (int) ($shop->id ?? 0),
            'editCarrier' => $this->editCarrier,
            'provinces' => $modalOpen ? $this->provinces : collect(),
            'originCities' => $modalOpen ? $this->originCities : collect(),
            'zoneCities' => $modalOpen ? $this->zoneCities : collect(),
            'coveredNames' => $modalOpen ? $this->coveredCitiesNames : collect(),
            'coveredProvinces' => $modalOpen ? $this->coveredProvincesLabel : '',
        ])->title('حمل و نقل');
    }
}
