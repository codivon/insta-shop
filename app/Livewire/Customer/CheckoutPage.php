<?php

namespace App\Livewire\Customer;

use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\Carrier;
use App\Models\City;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\CustomerWallet;
use App\Models\Discount;
use App\Models\InstallmentExclusion;
use App\Models\Order;
use App\Models\Product;
use App\Models\Province;
use App\Models\SellerBnplSetting;
use App\Models\Shop;
use App\Support\ActivityLogger;
use App\Support\AdminNotifier;
use App\Support\Checkout\DiscountEvaluator;
use App\Support\Checkout\StockShortageException;
use App\Support\Fmt;
use App\Support\IranCalendar;
use App\Support\Payments\PaymentService;
use App\Support\Phone;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.customer-slot')]
class CheckoutPage extends Component
{
    use NotifiesOnValidation;

    public string $receiver_name = '';

    public string $delivery_phone = '';

    public string $delivery_address = '';

    public string $postal_code = '';

    /* ── آدرس‌های من (73) ── */

    public ?int $selectedAddressId = null;

    /** لیست آدرس‌ها — مودال تمام‌صفحه روی موبایل (کارت ← لیست ← افزودن/ویرایش). */
    public bool $showAddressModal = false;

    /** مودال افزودن/ویرایش آدرس — همان فرم «آدرس‌های من». */
    public bool $showAddressForm = false;

    /** When set, the form modal edits this address instead of creating. */
    public ?int $addressEditId = null;

    public string $newTitle = '';

    public string $newRecipient = '';

    public string $newPhone = '';

    public int $newProvinceId = 0;

    public int $newCityId = 0;

    public string $newAddress = '';

    public string $newPostal = '';

    public string $newPlaque = '';

    public string $newUnit = '';

    public bool $newIsDefault = false;

    /** shop_id → carrier_id — حامل هر فروشگاه، برای فروشگاه‌های فیزیکی اجباری است. */
    public array $carrierPicks = [];

    /** shop_id → Y-m-d — روز تحویل انتخابی مشتری (حامل‌های «انتخاب توسط کاربر»). */
    public array $deliveryPicks = [];

    public string $discountCode = '';

    /** Result of the last «اعمال کد تخفیف» click (drives the green/red box). */
    public bool $discountApplied = false;

    public int $discountAmount = 0;

    public string $discountMessage = '';

    /** shop_id → chosen payment gateway key (in-active gateway = default). */
    public string $gateway = '';

    /**
     * v0.70.0 — W3/W4 — «پرداخت از کیف پول»: the customer ticks the
     * wallet option (shown whenever the wallet holds a balance). Full
     * balance → the WHOLE order is paid from the wallet (no gateway);
     * short balance → the wallet pays its part and the REMAINDER goes to
     * the chosen online gateway — the page states that remainder
     * explicitly. The amount is always recomputed server-side at
     * placeOrder (never trusted from the browser).
     */
    public bool $useWallet = false;

    /**
     * v0.42.0 — the double-submit guard token: minted ONCE per checkout
     * component instance and stored with the order it creates. A
     * double-clicked «پرداخت» re-fires placeOrder() on the SAME instance
     * (same token) → the server re-uses the SAME pending order instead of
     * minting a second one. Two separate tabs = two instances = two tokens
     * = two independent checkouts (as expected).
     */
    public string $checkoutToken = '';

    /**
     * v0.32.0 — the «عدم پشتیبانی خرید اقساطی» modal. It opens itself when
     * the customer picks an installment gateway the cart can NOT fully ride
     * (a shop without the opt-in, or an excluded product) and lists the
     * offenders with a one-click removal.
     */
    public bool $showBnplEligibility = false;

    /**
     * v0.32.0 — the installment radio cards sync live, so the moment a
     * blocked gateway is picked this hook opens the eligibility modal IN
     * THE SAME request that carries the selection (no Alpine/deferred
     * race — the modal body always matches the selected gateway).
     */
    public function updatedGateway(string $value): void
    {
        if (! PaymentService::isBnplGateway($value)) {
            return;
        }

        if (($this->bnplIssues[$value]['blocked'] ?? false) === true) {
            $this->showBnplEligibility = true;
        }
    }

    public function mount(): void
    {
        $customer = $this->customer();

        $this->gateway = PaymentService::activeGateway();

        // the double-submit guard token lives for this component instance
        $this->checkoutToken = (string) Str::uuid();

        // Preselect the DEFAULT address (or the only one) and fill the
        // delivery fields from it — batch 73.
        $default = $this->addresses->firstWhere('is_default', true) ?? $this->addresses->first();

        if ($default) {
            $this->selectAddress((int) $default->id);
        } else {
            $this->receiver_name = (string) ($customer?->full_name ?? '');
            $this->delivery_phone = Phone::toLocal($customer?->phone);
        }

        // preselect the FIRST usable carrier of every physical shop
        foreach ($this->shopGroups as $group) {
            $this->autoPickCarrier((int) $group['shop']->id, $group['carriers']);
        }

        /*
         * v0.72.0 — the wallet option defaults ON when the balance covers the
         * WHOLE payable (the W4 «کل پرداخت از کیف پول — درگاه لازم نیست» path),
         * OFF for partial coverage (explicit opt-in — nobody's stored money is
         * touched without a visible tick). Either way the customer can
         * tick/untick it client-side (zero roundtrip — the form-level
         * x-on:change=recalc() re-seeds the Alpine state from the checkbox).
         */
        $this->useWallet = $this->walletBalance > 0 && $this->walletBalance >= $this->payable;
    }

    /* ───────────────────── address selection (73) ───────────────────── */

    public function getAddressesProperty(): Collection
    {
        $customerId = (int) auth('customer')->id();

        return $customerId > 0
            ? CustomerAddress::query()->forCustomer($customerId)->get()
            : collect();
    }

    public function getSelectedAddressProperty(): ?CustomerAddress
    {
        return $this->selectedAddressId
            ? $this->addresses->firstWhere('id', $this->selectedAddressId)
            : null;
    }

    /** Open the address-book modal (لیست آدرس‌ها — full-screen on phones). */
    public function openAddressModal(): void
    {
        $this->showAddressForm = false;
        $this->addressEditId = null;
        $this->resetErrorBag();
        $this->showAddressModal = true;
    }

    public function closeAddressModal(): void
    {
        $this->showAddressModal = false;
        $this->showAddressForm = false;
        $this->addressEditId = null;

        $this->skipRender(); // بستن مودال فقط فلگ است — رندر مجدد لازم نیست (v0.48.0)
    }

    /** بستن مودال «عدم پشتیبانی خرید اقساطی» — فقط فلگ؛ بدون رندر مجدد (v0.48.0) */
    public function closeBnplNotice(): void
    {
        $this->showBnplEligibility = false;

        $this->skipRender();
    }

    /** Open the «افزودن آدرس» modal — the same form as the address book. */
    public function openAddAddress(): void
    {
        $customer = $this->customer();

        $this->resetNewAddressForm();
        $this->addressEditId = null;

        // prefill from the profile — saves typing on the first address
        $this->newRecipient = (string) ($customer?->full_name ?? '');
        $this->newPhone = Phone::toLocal($customer?->phone);
        $this->newIsDefault = $this->addresses->isEmpty();

        $this->resetErrorBag();

        $this->showAddressModal = false;
        $this->showAddressForm = true;
    }

    /** Open the «ویرایش آدرس» modal for one saved address. */
    public function openEditAddress(int $id): void
    {
        $address = $this->addresses->firstWhere('id', $id);

        if (! $address) {
            return;
        }

        $this->resetNewAddressForm();
        $this->resetErrorBag();

        $this->addressEditId = $address->id;
        $this->newTitle = (string) ($address->title ?? '');
        $this->newRecipient = (string) ($address->recipient_name ?? '');
        $this->newPhone = Phone::toLocal($address->phone);
        $this->newProvinceId = (int) ($address->province_id ?? 0);
        $this->newCityId = (int) ($address->city_id ?? 0);
        $this->newAddress = (string) $address->address;
        $this->newPostal = (string) ($address->postal_code ?? '');
        $this->newPlaque = (string) ($address->plaque ?? '');
        $this->newUnit = (string) ($address->unit ?? '');
        $this->newIsDefault = (bool) $address->is_default;

        $this->showAddressModal = false;
        $this->showAddressForm = true;
    }

    /** Back from the form modal to the address-book list. */
    public function backToAddressList(): void
    {
        $this->showAddressForm = false;
        $this->addressEditId = null;
        $this->showAddressModal = true;
    }

    private function resetNewAddressForm(): void
    {
        $this->addressEditId = null;
        $this->newTitle = '';
        $this->newRecipient = '';
        $this->newPhone = '';
        $this->newProvinceId = 0;
        $this->newCityId = 0;
        $this->newAddress = '';
        $this->newPostal = '';
        $this->newPlaque = '';
        $this->newUnit = '';
        $this->newIsDefault = false;
    }

    public function updatedNewProvinceId(): void
    {
        $this->newCityId = 0;
    }

    public function updatedNewPhone($value): void
    {
        $this->newPhone = Fmt::toLatin((string) $value);
    }

    public function updatedNewPostal($value): void
    {
        $this->newPostal = Fmt::toLatin((string) $value);
    }

    public function updatedNewPlaque($value): void
    {
        $this->newPlaque = Fmt::toLatin((string) $value);
    }

    public function updatedNewUnit($value): void
    {
        $this->newUnit = Fmt::toLatin((string) $value);
    }

    /** Pick an existing address from the modal — fills the delivery fields. */
    public function pickAddress(int $id): void
    {
        $this->selectAddress($id);

        /* v0.69.0 — close the modal WITH a render: the picked card, the
         * radio checkmark and the delivery summary are server-rendered —
         * the old skipRender() here (v0.48.0 close-only optimization)
         * froze the page on the pre-pick state until a manual refresh. */
        $this->showAddressModal = false;
        $this->showAddressForm = false;
        $this->addressEditId = null;

        $this->dispatch('panel-toast', message: 'آدرس تحویل انتخاب شد. ✅', type: 'success');
    }

    private function selectAddress(int $id, bool $syncFields = true): void
    {
        $address = $this->addresses->firstWhere('id', $id);

        if (! $address) {
            return;
        }

        $this->selectedAddressId = $address->id;

        if ($syncFields) {
            $this->fillDeliveryFromAddress($address);
        }

        // the carrier zone may flip (درون/بیرون استانی) → re-pick carriers
        foreach ($this->shopGroups as $group) {
            $this->autoPickCarrier((int) $group['shop']->id, $group['carriers']);
        }

        // the browser re-syncs the delivery-day section from the freshly
        // rendered carrier picks (the zone flip may auto-pick another carrier)
        $this->dispatch('address-picked');
    }

    private function fillDeliveryFromAddress(CustomerAddress $address): void
    {
        $this->receiver_name = (string) ($address->recipient_name ?: $this->customer()?->full_name ?? '');
        $this->delivery_phone = $address->phone ? Phone::toLocal($address->phone) : Phone::toLocal($this->customer()?->phone);
        $this->delivery_address = $address->fullLabel();
        $this->postal_code = (string) ($address->postal_code ?? '');
    }

    /** Save the add/edit form — same semantics as the address book page. */
    public function saveAddressForm(): void
    {
        $this->validateWithToast(fn () => $this->validate($this->newAddressRules(), $this->newAddressMessages()));

        $customer = $this->customer();

        if (! $customer) {
            return;
        }

        $province = $this->newProvinceId > 0 ? Province::find($this->newProvinceId) : null;
        $city = $this->newCityId > 0 ? City::find($this->newCityId) : null;

        $address = $this->addressEditId
            ? CustomerAddress::query()->where('customer_id', $customer->id)->find($this->addressEditId)
            : new CustomerAddress(['customer_id' => $customer->id]);

        if (! $address) {
            return;
        }

        $wasEditing = $this->addressEditId !== null;

        // v0.69.0 — a NEW address entered on checkout always becomes the
        // ACTIVE address (پیش‌فرض): the checkbox state no longer decides —
        // the freshly saved address is the one the customer ships to and it
        // must also be the default of the address book everywhere else.
        if (! $wasEditing) {
            $this->newIsDefault = true;
        }

        $address->fill([
            'title' => trim($this->newTitle) !== '' ? trim($this->newTitle) : null,
            'recipient_name' => trim($this->newRecipient) !== '' ? trim($this->newRecipient) : null,
            'phone' => $this->newPhone !== '' ? Phone::normalize($this->newPhone) : null,
            'province_id' => $province?->id,
            'city_id' => $city?->id,
            'province_name' => $province?->name,
            'city_name' => $city?->name,
            'address' => trim($this->newAddress),
            'postal_code' => $this->newPostal !== '' ? $this->newPostal : null,
            'plaque' => trim($this->newPlaque) !== '' ? trim($this->newPlaque) : null,
            'unit' => trim($this->newUnit) !== '' ? trim($this->newUnit) : null,
            'is_default' => $this->newIsDefault,
        ]);

        $address->save();

        // default promotion — exactly one row is default by definition
        $book = CustomerAddress::query()->where('customer_id', $customer->id);

        if ($this->newIsDefault) {
            (clone $book)->whereKeyNot($address->id)->update(['is_default' => false]);
        } elseif ((clone $book)->count() <= 1) {
            (clone $book)->update(['is_default' => true]);
        } elseif (! (clone $book)->where('is_default', true)->exists()) {
            $book->orderByDesc('id')->first()?->forceFill(['is_default' => true])->save();
        }

        /* v0.69.0 — MUST-REFRESH FIX (owner report: «وقتی آدرس اضافه می‌کنم
         * به صورت لحظه‌ای نمایش نمیده و باید حتماً رفرش بشه صفحه»): the
         * $addresses computed property is memoized for the WHOLE request
         * lifecycle (mounted during mount/openAddAddress) — so the fresh
         * row was invisible to selectAddress() AND to the re-rendered
         * list until a full page reload. unset() busts the memo and the
         * list + selection re-query instantly. */
        unset($this->addresses, $this->selectedAddress);

        $this->resetNewAddressForm();

        // (re)select: a fresh address is always picked; an edited one only
        // when it is the current selection — delivery fields stay in sync.
        $reselect = ! $wasEditing || (int) $this->selectedAddressId === (int) $address->id;

        if ($reselect) {
            $this->selectAddress($address->id);
        }

        if ($wasEditing) {
            // v0.69.0 — back to the address-book list WITH a render: the
            // edited row (and possibly the selected card) must refresh —
            // the old backToAddressList/skipRender froze the page.
            $this->showAddressForm = false;
            $this->addressEditId = null;
            $this->showAddressModal = true;

            $this->dispatch('panel-toast', message: 'آدرس به‌روزرسانی شد. ✅', type: 'success');
        } else {
            // v0.69.0 — new address → close the modals WITH a render: the
            // address list, the selected card and the delivery summary are
            // all server-rendered. The old closeAddressModal() here called
            // skipRender() (its v0.48.0 close-only optimization) so the
            // freshly saved address NEVER appeared without a manual page
            // refresh — the owner report: «وقتی آدرس اضافه میکنم به صورت
            // لحظه‌ای نمایش نمیده و باید حتماً رفرش بشه صفحه».
            $this->showAddressModal = false;
            $this->showAddressForm = false;
            $this->addressEditId = null;

            $this->dispatch('panel-toast', message: 'آدرس جدید ذخیره و انتخاب شد. ✅', type: 'success');
        }
    }

    protected function rules(): array
    {
        return [
            'receiver_name' => ['required', 'string', 'min:3', 'max:80'],
            'delivery_phone' => ['required', 'string'],
            'delivery_address' => ['required', 'string', 'min:10', 'max:500'],
            // v0.69.0 — postal code is REQUIRED (owner request: «کد پستی اجباری باشه»)
            'postal_code' => ['required', 'string', 'regex:/^\d{10}$/'],
        ];
    }

    protected function messages(): array
    {
        return [
            'receiver_name.required' => 'نام گیرنده را وارد کنید.',
            'receiver_name.min' => 'نام گیرنده باید حداقل ۳ حرف باشد.',
            'delivery_phone.required' => 'شماره تماس گیرنده را وارد کنید.',
            'delivery_address.required' => 'نشانی کامل تحویل را وارد کنید.',
            'delivery_address.min' => 'نشانی باید حداقل ۱۰ حرف باشد.',
            'postal_code.required' => 'کد پستی را وارد کنید.',
            'postal_code.regex' => 'کد پستی باید ۱۰ رقم باشد.',
        ];
    }

    private function newAddressRules(): array
    {
        return [
            'newTitle' => ['nullable', 'string', 'max:60'],
            'newRecipient' => ['required', 'string', 'min:3', 'max:80'],
            'newPhone' => ['required', 'string', 'min:10', 'max:14'],
            'newProvinceId' => ['required', 'integer', 'min:1', 'exists:provinces,id'],
            'newCityId' => ['required', 'integer', 'min:1', Rule::exists('cities', 'id')->where('province_id', $this->newProvinceId)],
            'newAddress' => ['required', 'string', 'min:10', 'max:500'],
            // v0.69.0 — postal code is REQUIRED (owner request)
            'newPostal' => ['required', 'string', 'regex:/^\d{10}$/'],
            'newPlaque' => ['nullable', 'string', 'max:20'],
            'newUnit' => ['nullable', 'string', 'max:20'],
            'newIsDefault' => ['boolean'],
        ];
    }

    private function newAddressMessages(): array
    {
        return [
            'newRecipient.required' => 'نام گیرنده را وارد کنید.',
            'newRecipient.min' => 'نام گیرنده باید حداقل ۳ حرف باشد.',
            'newPhone.required' => 'شماره همراه را وارد کنید.',
            'newPhone.min' => 'شماره همراه معتبر نیست.',
            'newProvinceId.required' => 'استان را انتخاب کنید.',
            'newProvinceId.min' => 'استان را انتخاب کنید.',
            'newCityId.required' => 'شهر را انتخاب کنید.',
            'newCityId.min' => 'شهر را انتخاب کنید.',
            'newCityId.exists' => 'شهر انتخابی با استان هم‌خوانی ندارد.',
            'newAddress.required' => 'نشانی کامل را وارد کنید.',
            'newAddress.min' => 'نشانی باید حداقل ۱۰ حرف باشد.',
            'newPostal.required' => 'کد پستی را وارد کنید.',
            'newPostal.regex' => 'کد پستی باید ۱۰ رقم باشد.',
        ];
    }

    /* ───────────────────── carrier zone (74) ───────────────────── */

    /** درون استانی when the delivery address shares the carrier's origin province. */
    public function isInProvince(Carrier $carrier): bool
    {
        $address = $this->selectedAddress;

        return $address
            && $address->province_id
            && $carrier->origin_province_id
            && (int) $carrier->origin_province_id === (int) $address->province_id;
    }

    private function autoPickCarrier(int $shopId, Collection $carriers): void
    {
        $current = (int) ($this->carrierPicks[$shopId] ?? 0);

        // keep the current pick when it still works for this zone
        if ($current > 0 && $carriers->contains('id', $current)) {
            return;
        }

        $first = $carriers->first();

        if ($first) {
            $this->carrierPicks[$shopId] = $first->id;
        }
    }

    /* ───────────── انتخاب روز تحویل (حامل‌های user_select) ───────────── */

    /**
     * Switching the carrier invalidates a no-longer-valid delivery day.
     *
     * The browser already drops an obsolete pick the moment the carrier
     * changes (zero-roundtrip checkout). This hook is the server-side
     * safety net — and it MUST be order-safe: when carrier + day updates
     * ride the SAME deferred commit (e.g. a quick 1→2→1 switch then a day
     * pick), Livewire can run this hook AFTER the day-pick update has been
     * applied. So never unset blindly: only drop the pick when it is
     * genuinely invalid for the NEW carrier.
     */
    public function updatedCarrierPicks($value, string $shopId): void
    {
        $shopId = (int) $shopId;

        $group = $this->shopGroups->first(fn ($g) => (int) $g['shop']->id === $shopId);

        $carrier = $group
            ? $group['carriers']->firstWhere('id', (int) $value)
            : null;

        // a non-user_select carrier has no day picker at all → drop the pick
        if (! $carrier || $carrier->delivery_time_type !== Carrier::TIME_USER_SELECT) {
            unset($this->deliveryPicks[$shopId]);

            return;
        }

        // user_select carrier: keep the pick when it is still inside the
        // new carrier's selectable days (IranCalendar filters Fridays…)
        if (! IranCalendar::isAllowedPick($carrier->selectableDeliveryDays(), (string) ($this->deliveryPicks[$shopId] ?? ''))) {
            unset($this->deliveryPicks[$shopId]);
        }
    }

    /* ───────────────────── interactions ───────────────────── */

    /** «اعمال» click — validates the code against the CURRENT cart groups. */
    public function applyDiscount(): void
    {
        $this->discountApplied = false;
        $this->discountAmount = 0;
        $this->discountMessage = '';

        $code = trim($this->discountCode);

        if ($code === '') {
            $this->discountMessage = 'کد تخفیف را وارد کنید.';
            $this->addError('discountCode', $this->discountMessage);

            return;
        }

        /*
         * SECURITY (v0.21.0): 10 tries/min per customer — scripted guessing
         * of short seller codes gets throttled (the failure messages stay
         * specific for real users, the limiter is the anti-oracle control).
         */
        $customerId = (int) (auth('customer')->id() ?? 0);

        if (RateLimiter::tooManyAttempts('discount-guess:'.$customerId, 10)) {
            $this->discountMessage = 'تعداد تلاش‌ها زیاد است — چند دقیقه بعد دوباره امتحان کنید.';
            $this->addError('discountCode', $this->discountMessage);

            return;
        }

        RateLimiter::hit('discount-guess:'.$customerId);

        $discount = Discount::findActive($code);

        $groupLines = $discount
            ? ($this->shopGroups->first(fn ($g) => (int) $g['shop']->id === (int) $discount->shop_id)['items'] ?? collect())
            : collect();

        [$ok, $amount, $message] = DiscountEvaluator::evaluate($discount, $this->customer(), $groupLines);

        $this->discountApplied = $ok;
        $this->discountAmount = $amount;
        $this->discountMessage = $message;

        if ($ok) {
            $this->dispatch('panel-toast', message: $message.' ✅', type: 'success');
            $this->resetErrorBag('discountCode');

            // the payable total is owned by the browser (zero-roundtrip
            // checkout) — hand the fresh amount over so it re-renders live
            $this->dispatch('discount-updated', amount: $amount);
        } else {
            $this->addError('discountCode', $message);
        }
    }

    /** «حذف کد» — clears the applied discount. */
    public function removeDiscount(): void
    {
        $this->discountCode = '';
        $this->discountApplied = false;
        $this->discountAmount = 0;
        $this->discountMessage = '';
        $this->resetErrorBag('discountCode');

        $this->dispatch('discount-updated', amount: 0);
    }

    /** Validate delivery info → snapshot cart (+ carriers/discount/gateway) → gateway. */
    public function placeOrder()
    {
        $customer = $this->customer();

        if (! $customer) {
            return $this->redirect(route('shop.login'), navigate: false);
        }

        // The address book is the source of truth — a customer WITH saved
        // addresses must have one selected (the manual form is only for
        // first-time customers without any address).
        if ($this->addresses->isNotEmpty() && ! $this->selectedAddress) {
            $this->addError('selectedAddressId', 'آدرس تحویل را انتخاب کنید.');
            $this->dispatch('panel-toast', message: 'آدرس تحویل را انتخاب کنید.');

            return;
        }

        try {
            $this->validate();
        } catch (ValidationException $exception) {
            $this->dispatch('panel-toast', message: collect($exception->errors())->flatten()->filter()->first()
                ?: 'لطفاً اطلاعات تحویل را کامل کنید.');

            throw $exception;
        }

        /* v0.69.0 — کد پستی اجباری است؛ for a SELECTED legacy address the
         * delivery fields are read-only, so an empty postal code needs an
         * actionable pointer to the address editor instead of a bare
         * «کد پستی را وارد کنید». */
        if ($this->selectedAddress && trim((string) $this->postal_code) === '') {
            $this->addError('postal_code', 'کد پستی در آدرس انتخابی ثبت نشده است — با «تغییر آدرس» آن را ویرایش کنید.');
            $this->dispatch('panel-toast', message: 'کد پستی در آدرس انتخابی ثبت نشده است — آدرس را ویرایش و کد پستی را وارد کنید.');

            return;
        }

        // Delivery phone accepts any common Iranian mobile shape.
        $normalized = Phone::normalize($this->delivery_phone);

        if (! Phone::isValid($normalized)) {
            $this->addError('delivery_phone', 'شماره موبایل معتبر نیست (مثلاً ۰۹۱۲۳۴۵۶۷۸۹).');
            $this->dispatch('panel-toast', message: 'شماره موبایل معتبر نیست (مثلاً ۰۹۱۲۳۴۵۶۷۸۹).');

            return;
        }

        /* ── حامل هر فروشگاه فیزیکی اجباری است ── */
        foreach ($this->shopGroups as $group) {
            if (! $group['needsCarrier']) {
                continue;
            }

            $pick = (int) ($this->carrierPicks[(int) $group['shop']->id] ?? 0);

            if ($pick < 1 || ! $group['carriers']->contains('id', $pick)) {
                $this->addError('carrierPicks.'.((int) $group['shop']->id), 'روش ارسال برای «'.$group['shop']->name.'» را انتخاب کنید.');
                $this->dispatch('panel-toast', message: 'روش ارسال برای فروشگاه «'.$group['shop']->name.'» انتخاب نشده است.');

                return;
            }
        }

        /* ── روز تحویل حامل‌های «انتخاب توسط کاربر» اجباری است ── */
        foreach ($this->shopGroups as $group) {
            if (! $group['needsCarrier']) {
                continue;
            }

            $shopId = (int) $group['shop']->id;
            $carrier = $group['carriers']->firstWhere('id', (int) ($this->carrierPicks[$shopId] ?? 0));

            if (! $carrier || $carrier->delivery_time_type !== Carrier::TIME_USER_SELECT) {
                continue;
            }

            $picked = (string) ($this->deliveryPicks[$shopId] ?? '');

            if (! IranCalendar::isAllowedPick($carrier->selectableDeliveryDays(), $picked)) {
                $this->addError('deliveryPicks.'.$shopId, 'روز تحویل سفارش از فروشگاه «'.$group['shop']->name.'» را انتخاب کنید.');
                $this->dispatch('panel-toast', message: 'روز تحویل سفارش از فروشگاه «'.$group['shop']->name.'» را انتخاب کنید.');

                return;
            }
        }

        /* ── gateway ── (v0.30.0: direct + installment groups together) */
        $available = PaymentService::availableGateways() + $this->bnplGateways;

        if ($available !== [] && ! array_key_exists($this->gateway, $available)) {
            $this->gateway = array_key_first($available);
        }

        /*
         * v0.70.0 — W4 — the wallet share is recomputed SERVER-SIDE (never
         * trusted from the browser): min(fresh balance, payable) when the
         * option is ticked, and NEVER on an installment gateway (اقساطی
         * never mixes with the wallet — the checkout section is hidden and
         * this is the enforced net).
         */
        $walletPaid = $this->useWallet && ! PaymentService::isBnplGateway($this->gateway)
            ? min(max(0, $this->walletBalance), $this->payable)
            : 0;

        /* ── discount (fresh server-side evaluation) ── */
        [$discount, $discountAmount] = $this->resolveDiscount();

        /* ── shipments snapshot (tariff-aware, batch 74) ── */
        $shipments = [];
        $shippingCost = 0;

        foreach ($this->shopGroups as $group) {
            if (! $group['needsCarrier']) {
                continue;
            }

            $pick = (int) ($this->carrierPicks[(int) $group['shop']->id] ?? 0);
            $carrier = $group['carriers']->firstWhere('id', $pick);

            if (! $carrier) {
                continue;
            }

            $cost = (int) ($carrier->costFor((int) $group['subtotal'], (int) $group['weight'], $this->isInProvince($carrier)) ?? 0);

            if (! $carrier->isPayOnDelivery()) {
                $shippingCost += $cost;
            }

            $shipments[] = [
                'shop_id' => (int) $group['shop']->id,
                'carrier_id' => $carrier->id,
                'carrier_title' => $carrier->title,
                'cost' => $cost,
                'delivery_date' => $carrier->delivery_time_type === Carrier::TIME_USER_SELECT
                    ? (string) ($this->deliveryPicks[(int) $group['shop']->id] ?? '')
                    : null,
            ];
        }

        /*
         * v0.30.0 — the BNPL surcharge is recomputed SERVER-SIDE (never
         * trusted from the browser) and frozen into the order: per-shop
         * breakdown for the monthly settlements + the grand total.
         * v0.31.0 — a BNPL gateway picked from a stale tab whose cart
         * slipped OUT of the gateway's min/max window is rejected here.
         */
        $bnplGateway = PaymentService::isBnplGateway($this->gateway) ? $this->gateway : null;
        $bnplFees = [];
        $bnplFeeTotal = 0;

        if ($bnplGateway !== null) {
            /*
             * v0.32.0 — the eligibility gate: the cart can only ride an
             * installment gateway when EVERY shop enabled it and NO product
             * was excluded by its seller. Otherwise the modal opens with the
             * offenders named (فروشگاه X روش اقساطی را فعال نکرده / محصول Y
             * جزو کالاهای اقساطی نیست) and the order never reaches a gateway.
             */
            $issue = $this->bnplIssues[$bnplGateway] ?? null;

            if ($issue !== null && $issue['blocked']) {
                $this->showBnplEligibility = true;
                $this->addError('gateway', 'همهٔ فروشگاه‌ها و محصولات این سبد از پرداخت اقساطی پشتیبانی نمی‌کنند.');
                $this->dispatch('panel-toast', message: 'برای پرداخت اقساطی، ابتدا موارد ناسازگار را از سبد حذف کنید.');

                return;
            }

            $goodsTotal = (int) $this->shopGroups->sum(fn ($group): int => (int) $group['subtotal']);

            if (! PaymentService::bnplAmountEligible($bnplGateway, $goodsTotal)) {
                [$min, $max] = [PaymentService::bnplMinAmount($bnplGateway), PaymentService::bnplMaxAmount($bnplGateway)];
                $window = ($min > 0 ? 'حداقل '.Fmt::money($min) : '')
                    .($min > 0 && $max > 0 ? ' و ' : '')
                    .($max > 0 ? 'حداکثر '.Fmt::money($max) : '');

                $this->addError('gateway', 'مبلغ کالاهای سبد شما خارج از محدودهٔ مجاز پرداخت اقساطی است ('.$window.'); درگاه دیگری انتخاب کنید.');
                $this->dispatch('panel-toast', message: 'مبلغ سبد خارج از محدودهٔ پرداخت اقساطی با '.PaymentService::BNPL_GATEWAYS[$bnplGateway].' است.');

                return;
            }

            foreach ($this->shopGroups as $group) {
                // v0.42.0 — fee read from the request-cached opt-in map
                // (was: one fresh SellerBnplSetting query per shop per call)
                $sellerId = $group['shop']?->seller_id;
                $optin = $sellerId
                    ? $this->bnplOptins->first(
                        fn (SellerBnplSetting $row): bool => $row->seller_id === (int) $sellerId && $row->gateway === $bnplGateway,
                    )
                    : null;

                $fee = $optin?->feeFor((int) $group['subtotal']) ?? 0;

                $bnplFees[(int) $group['shop']->id] = $fee;
                $bnplFeeTotal += $fee;
            }
        }

        /*
         * v0.42.0 — the checkout token rides along for the double-submit
         * guard; a StockShortageException (shelf drained between cart edits
         * and this click) surfaces as a clear Persian toast instead of a
         * silently-capped order.
         */
        $newlyCreated = false;

        try {
            $order = Order::createFromCart($customer, [
                'receiver_name' => trim($this->receiver_name),
                'delivery_phone' => (string) $normalized,
                'delivery_address' => trim($this->delivery_address),
                'postal_code' => $this->postal_code !== '' ? $this->postal_code : null,
            ], $this->gateway, [
                'shipments' => $shipments,
                'shipping_cost' => $shippingCost,
                'discount' => $discount,
                'discount_amount' => $discountAmount,
                'bnpl_gateway' => $bnplGateway,
                'bnpl_fees' => $bnplFees,
                'bnpl_fee' => $bnplFeeTotal,
                'wallet_paid_amount' => $walletPaid,
            ], $this->checkoutToken, $newlyCreated);
        } catch (StockShortageException $e) {
            $this->addError('cart', $e->getMessage());
            $this->dispatch('panel-toast', message: $e->getMessage());

            return;
        }

        if (! $order) {
            $this->addError('cart', 'سبد خرید شما خالی است یا هیچ کالای قابل خریدی ندارد.');
            $this->dispatch('panel-toast', message: 'سبد خرید شما خالی است یا هیچ کالای قابل خریدی ندارد.');

            return;
        }

        // logs + admin notification only for a REAL creation — a re-fired
        // double-submit re-uses the same order and must not re-notify
        if ($newlyCreated) {
            ActivityLogger::log(
                'order.created',
                'سفارش جدید '.Fmt::fa($order->id).' ثبت شد — مبلغ '.Fmt::money($order->total_amount)
                    .($order->wallet_paid_amount > 0 ? ' — سهم کیف‌پولی '.Fmt::money($order->wallet_paid_amount) : '')
                    .($order->isBnpl() ? ' (پرداخت اقساطی با '.PaymentService::BNPL_GATEWAYS[(string) $order->bnpl_gateway].')' : ''),
                subject: $order,
                after: ['status' => 'pending', 'gateway' => $this->gateway],
            );

            AdminNotifier::notify(
                'order.new',
                'سفارش جدید 🛍️ '.Fmt::fa($order->id),
                'مبلغ '.Fmt::money($order->total_amount).' — در انتظار پرداخت',
                route('admin.orders.show', $order->id),
                'bag',
                $order,
            );
        }

        /*
         * v0.70.0 — W4 — the wallet covered the WHOLE payable: no gateway
         * hand-off at all. The money is already inside the platform (the
         * wallet debit is internal ledger), so the order finalizes HERE —
         * stock leaves the shelf, the cart empties and the sellers are
         * settled by the same finalizePaid the gateway path uses. Any
         * stock shortage rolls the transaction back and surfaces the
         * Persian error (فروش سرِ موجودی خالی ممنوع).
         */
        if ((int) $order->wallet_paid_amount >= (int) $order->total_amount && $order->total_amount > 0) {
            try {
                $order->finalizePaid('WALLET-'.str_pad((string) $order->id, 5, '0', STR_PAD_LEFT));
            } catch (StockShortageException $e) {
                $this->addError('cart', $e->getMessage());
                $this->dispatch('panel-toast', message: $e->getMessage());

                return;
            }

            ActivityLogger::log(
                'order.paid',
                'پرداخت سفارش '.Fmt::fa($order->id).' از کیف پول مشتری انجام شد — مبلغ '.Fmt::money($order->total_amount),
                subject: $order,
                after: ['status' => 'paid', 'method' => 'wallet'],
            );

            AdminNotifier::notify(
                'order.paid',
                'پرداخت موفق با کیف پول ✅ سفارش '.Fmt::fa($order->id),
                'مبلغ '.Fmt::money($order->total_amount).' کامل از کیف پول مشتری پرداخت شد.',
                route('admin.orders.show', $order->id),
                'circle-check',
                $order,
            );

            return $this->redirect(route('shop.payment.result', $order->id), navigate: false);
        }

        // Full page load (not wire:navigate) — the next response is the
        // gateway's redirection form, not a Livewire page.
        return $this->redirect(route('shop.payment.go', $order->id), navigate: false);
    }

    // ── Computed data ────────────────────────────────────────────────

    public function getItemsProperty(): Collection
    {
        $cart = $this->customer()?->cart;

        return $cart
            ? $cart->items()->with(['product.mainImage', 'product.shop:id,name,slug,seller_id', 'variant.values.attribute', 'variant.values.value'])->get()
            : collect();
    }

    public function getValidItemsProperty(): Collection
    {
        return $this->items->filter(
            fn ($item) => $item->product
                && $item->product->status === 'published'
                && Order::lineStock($item) > 0,
        );
    }

    /**
     * Items grouped by store — each card shows its own thumbnail rows and
     * its own carrier picker (روش ارسال هر فروشگاه، هزینهٔ هر حامل جدا).
     *
     * Carriers WITHOUT any weight tariff are excluded («بدون تعرفه کار
     * نمی‌کنه» — batch 74); each kept carrier carries a zone_ok flag for
     * the current delivery province.
     *
     * @return Collection<int, array{Shop, items: Collection, subtotal: int, weight: int, carriers: Collection, allCarriers: Collection, needsCarrier: bool}>
     */
    public function getShopGroupsProperty(): Collection
    {
        // Batch-fetch EVERY group's carriers once — the per-shop
        // Carrier::…->get() inside the map below was an N+1 (one
        // carriers+tariffs query per shop group). Same scope, same
        // (sort, id) ordering; the shared rows are then sliced per shop
        // in PHP with zero extra queries.
        $shopIds = $this->validItems
            ->map(fn ($item) => (int) ($item->product->shop_id ?? 0))
            ->unique()
            ->values();

        $carriersByShop = $shopIds->isEmpty()
            ? collect()
            : Carrier::query()
                ->whereIn('shop_id', $shopIds)
                ->active()
                ->with('tariffs')
                ->orderBy('sort')
                ->orderBy('id')
                ->get()
                ->groupBy('shop_id');

        return $this->validItems
            ->groupBy(fn ($item) => (int) ($item->product->shop_id ?? 0))
            ->map(function (Collection $lines) use ($carriersByShop) {
                $shop = $lines->first()->product->shop;
                $physical = $lines->contains(fn ($item) => $item->product->type !== Product::TYPE_DOWNLOADABLE);

                // This shop's slice of the shared fetch — already active,
                // already tariff-eager-loaded, already (sort, id)-ordered.
                $allCarriers = $physical && $shop
                    ? $carriersByShop->get((int) $shop->id, collect())
                    : collect();

                $subtotal = (int) $lines->sum(fn ($item) => $item->lineTotal());
                $weight = (int) $lines->sum(fn ($item) => (int) ($item->product->weight_grams ?? 0) * (int) $item->quantity);

                // A carrier is only offered when it can actually price THIS
                // delivery zone: پس‌کرایه works everywhere; tariffed carriers
                // must own a tier for the customer's zone (in/out province) —
                // a missing tier used to silently show «رایگان» and ship for
                // free. Carriers priced by the legacy flat rate always pass.
                $carriers = $allCarriers->filter(
                    function (Carrier $carrier) use ($subtotal, $weight) {
                        if ($carrier->isPayOnDelivery()) {
                            return true;
                        }

                        $cost = $carrier->costFor($subtotal, $weight, $this->isInProvince($carrier));

                        return $cost !== null;
                    },
                )->values();

                return [
                    'shop' => $shop,
                    'items' => $lines->values(),
                    'subtotal' => $subtotal,
                    'weight' => $weight,
                    'carriers' => $carriers,
                    'allCarriers' => $allCarriers,
                    'needsCarrier' => $physical,
                ];
            })
            ->values();
    }

    public function getTotalProperty(): int
    {
        return (int) $this->validItems->sum(fn ($item) => $item->lineTotal());
    }

    public function getUnitsProperty(): int
    {
        return (int) $this->validItems->sum('quantity');
    }

    /** مجموع هزینهٔ حامل‌های انتخاب‌شده (پس‌کرایه‌ها آنلاین حساب نمی‌شوند). */
    public function getShippingCostProperty(): int
    {
        $sum = 0;

        foreach ($this->shopGroups as $group) {
            if (! $group['needsCarrier']) {
                continue;
            }

            $pick = (int) ($this->carrierPicks[(int) $group['shop']->id] ?? 0);
            $carrier = $group['carriers']->firstWhere('id', $pick);

            if ($carrier && ! $carrier->isPayOnDelivery()) {
                $sum += (int) ($carrier->costFor((int) $group['subtotal'], (int) $group['weight'], $this->isInProvince($carrier)) ?? 0);
            }
        }

        return $sum;
    }

    /** True when at least one picked carrier is پس‌کرایه (پرداخت در محل). */
    public function getHasPayOnDeliveryProperty(): bool
    {
        foreach ($this->shopGroups as $group) {
            if (! $group['needsCarrier']) {
                continue;
            }

            $pick = (int) ($this->carrierPicks[(int) $group['shop']->id] ?? 0);
            $carrier = $group['carriers']->firstWhere('id', $pick);

            if ($carrier && $carrier->isPayOnDelivery()) {
                return true;
            }
        }

        return false;
    }

    /** Live discount amount — only when the applied state is still valid. */
    public function getLiveDiscountProperty(): array
    {
        if (! $this->discountApplied) {
            return [0, null];
        }

        [$discount, $amount] = $this->resolveDiscount();

        return [$amount, $discount];
    }

    /**
     * The shop whose products the applied code discounts — seller codes are
     * scoped to their OWN shop only, so the checkout labels it explicitly
     * (the discount never touches the other shops' products).
     */
    public function getDiscountShopProperty(): ?Shop
    {
        if (! $this->discountApplied) {
            return null;
        }

        $discount = Discount::findActive(trim($this->discountCode));

        if (! $discount?->shop_id) {
            return null;
        }

        /*
         * v0.42.0 wave-4 — the shop is ALREADY inside the cart's shop
         * groups (items eager-load product.shop:id,name,slug,seller_id),
         * so resolve it in memory instead of a second query on every
         * render. The DB fallback only fires for the rare code whose shop
         * has no valid cart lines (no group to read from).
         */
        return $this->shopGroups
            ->map(fn ($group) => $group['shop'])
            ->firstWhere('id', (int) $discount->shop_id)
            ?? Shop::query()->find((int) $discount->shop_id);
    }

    /** Payable = items + BNPL surcharge + online shipping − discount. */
    public function getPayableProperty(): int
    {
        [$discountAmount] = $this->liveDiscount;

        // v0.30.0 — when an installment gateway is picked, the sellers'
        // surcharge joins the PRODUCTS total (never the shipping)
        $bnplFee = PaymentService::isBnplGateway($this->gateway)
            ? (int) ($this->bnplFees[$this->gateway] ?? 0)
            : 0;

        return max(0, $this->total + $bnplFee + $this->shippingCost - $discountAmount);
    }

    /* ───────────── wallet (v0.70.0 — W3/W4) ───────────── */

    /** The customer's wallet balance (0 for guests / empty wallets). */
    public function getWalletBalanceProperty(): int
    {
        $customerId = (int) auth('customer')->id();

        return $customerId > 0
            ? (int) CustomerWallet::ensureForCustomer($customerId)->balance
            : 0;
    }

    /**
     * The wallet share of the CURRENT payable — min(balance, payable)
     * when the option is ticked and a DIRECT gateway carries the rest;
     * installment (BNPL) methods never mix with the wallet (checkout
     * forbids it — an installment plan cannot ride a wallet debit).
     */
    public function getWalletAppliedProperty(): int
    {
        if (! $this->useWallet || PaymentService::isBnplGateway($this->gateway)) {
            return 0;
        }

        return min($this->walletBalance, $this->payable);
    }

    /** The remainder the customer pays ONLINE (the gateway invoice). */
    public function getOnlinePayableProperty(): int
    {
        return max(0, $this->payable - $this->walletApplied);
    }

    /** Gateways actually usable in this installation (credentials present). */
    public function getGatewaysProperty(): array
    {
        return PaymentService::availableGateways();
    }

    /**
     * v0.30.0 — درگاه‌های اقساطی usable for THIS cart. v0.32.0 — the rule
     * changed: the section shows when AT LEAST ONE cart seller opted in
     * (before: EVERY seller), so a partially-supported cart still gets the
     * choice — and the eligibility modal names the shops that did not
     * enable the gateway plus the products the seller excluded (محصولات
     * مستثنی). The offenders ride bnplIssues; placeOrder blocks them.
     *
     * @return array<string, string> gateway → Persian label
     */
    public function getBnplGatewaysProperty(): array
    {
        $gateways = [];

        foreach (array_keys($this->bnplIssues) as $gateway) {
            $gateways[$gateway] = PaymentService::BNPL_GATEWAYS[$gateway];
        }

        return $gateways;
    }

    /**
     * v0.42.0 — ONE request-cached query: the enabled BNPL opt-ins of
     * every cart seller. bnplIssues (per gateway × shop) AND placeOrder's
     * per-shop fee loop both read this map — the old flow ran a fresh
     * SellerBnplSetting query per gateway × shop in EACH of them (3N
     * extra queries on every checkout render).
     *
     * @return Collection<int, SellerBnplSetting>
     */
    public function getBnplOptinsProperty(): Collection
    {
        $sellerIds = $this->cartSellerIds();

        return $sellerIds === []
            ? collect()
            : SellerBnplSetting::query()
                ->whereIn('seller_id', $sellerIds)
                ->where('enabled', true)
                ->get();
    }

    /**
     * v0.32.0 — the per-gateway eligibility analysis of the CURRENT cart,
     * the single source of truth behind the section, the card chips, the
     * fee rows and the modal.
     *
     * A gateway is LISTED when the admin enabled it (and credentialed it)
     * and at least ONE cart seller opted in; it is BLOCKED for payment when
     * some cart shops never opted in, or the seller excluded products from
     * installment selling. The amount window (v0.31.0) rides the ELIGIBLE
     * subtotal — what remains AFTER the customer removes the offenders —
     * so a cart that would fit post-removal still shows the choice.
     *
     * @return array<string, array{blocked: bool, shops: list<array{id: int, name: string, items: list<array{id: int, name: string, qty: int}>}>, products: list<array{id: int, name: string, shop: string}>, eligibleSubtotal: int, fee: int}>
     */
    public function getBnplIssuesProperty(): array
    {
        $admin = PaymentService::availableBnplGateways();

        if ($admin === [] || $this->shopGroups->isEmpty()) {
            return [];
        }

        $sellerIds = $this->cartSellerIds();

        if ($sellerIds === []) {
            return [];
        }

        // ONE query: the enabled opt-ins of every cart seller (v0.42.0 —
        // request-cached computed; bnplIssues AND placeOrder's fee loop
        // both read this — the old code ran a fresh query per gateway ×
        // shop in each of them)
        $optins = $this->bnplOptins;

        // ONE query: which cart products their seller excluded (مستثنی)
        $excludedPairs = InstallmentExclusion::excludedPairs(
            $this->items->map(fn ($item): ?int => $item->product?->id)->filter()->map(fn ($id): int => (int) $id)->all(),
        );

        $issues = [];

        foreach (array_keys($admin) as $gateway) {
            $shops = [];
            $products = [];
            $eligibleSubtotal = 0;
            $feeTotal = 0;

            foreach ($this->shopGroups as $group) {
                $sellerId = $group['shop']?->seller_id;

                // v0.42.0 — single in-memory lookup (was: contains() here
                // PLUS one fresh DB query per shop inside bnplFeeForShop)
                $optin = $sellerId !== null
                    ? $optins->first(
                        fn (SellerBnplSetting $row): bool => $row->seller_id === (int) $sellerId && $row->gateway === $gateway,
                    )
                    : null;

                if ($optin !== null) {
                    // the shop opted in — only its NON-excluded lines ride
                    $eligibleLines = $group['items']->filter(
                        fn ($item): bool => ! in_array($sellerId.':'.$item->product?->id, $excludedPairs, true),
                    );

                    $groupEligible = (int) $eligibleLines->sum(fn ($item) => $item->lineTotal());
                    $eligibleSubtotal += $groupEligible;
                    $feeTotal += $optin->feeFor($groupEligible);

                    // the excluded lines get NAMED in the modal
                    $group['items']
                        ->filter(fn ($item): bool => in_array($sellerId.':'.$item->product?->id, $excludedPairs, true))
                        ->each(function ($item) use (&$products, $group): void {
                            $products[] = [
                                'id' => (int) $item->product->id,
                                'name' => (string) $item->product->name,
                                'shop' => (string) $group['shop']->name,
                            ];
                        });
                } else {
                    // the shop never enabled this gateway — every line off-limits
                    $shops[] = [
                        'id' => (int) $group['shop']->id,
                        'name' => (string) $group['shop']->name,
                        'items' => $group['items']->map(fn ($item): array => [
                            'id' => (int) $item->product?->id,
                            'name' => (string) ($item->product?->name ?? ''),
                            'qty' => (int) $item->quantity,
                        ])->all(),
                    ];
                }
            }

            // NO cart seller opted in for this gateway → hidden entirely
            // (when that holds for EVERY gateway, the whole section vanishes)
            if (count($shops) === $this->shopGroups->count()) {
                continue;
            }

            // the window check rides the eligible subtotal — the amount the
            // cart carries once the customer removes the offenders
            if (! PaymentService::bnplAmountEligible($gateway, $eligibleSubtotal)) {
                continue;
            }

            $issues[$gateway] = [
                'blocked' => $shops !== [] || $products !== [],
                'shops' => $shops,
                'products' => $products,
                'eligibleSubtotal' => $eligibleSubtotal,
                'fee' => $feeTotal,
            ];
        }

        return $issues;
    }

    /**
     * v0.30.0 — the TOTAL installment surcharge per gateway (each cart
     * seller adds their own percent/fixed fee on their OWN eligible goods
     * — v0.32.0: excluded lines never carry a fee). The sum rides the
     * PRODUCTS total and never touches the shipping.
     *
     * @return array<string, int> gateway → fee total in Toman
     */
    public function getBnplFeesProperty(): array
    {
        $fees = [];

        foreach ($this->bnplIssues as $gateway => $issue) {
            $fees[$gateway] = (int) $issue['fee'];
        }

        return $fees;
    }

    /**
     * v0.32.0 — «حذف موارد ناسازگار» from the eligibility modal: every
     * line the selected installment gateway can NOT carry (the shops that
     * never opted in + the excluded products) leaves the cart in one click,
     * the discount re-syncs and the same gateway becomes payable.
     */
    public function removeIneligibleItems(): void
    {
        $customer = $this->customer();

        if (! $customer || ! PaymentService::isBnplGateway($this->gateway)) {
            $this->showBnplEligibility = false;

            return;
        }

        $issue = $this->bnplIssues[$this->gateway] ?? null;

        if ($issue === null || ! $issue['blocked']) {
            $this->showBnplEligibility = false;

            return;
        }

        $offendingProductIds = [];

        foreach ($issue['shops'] as $shop) {
            foreach ($shop['items'] as $item) {
                $offendingProductIds[] = (int) $item['id'];
            }
        }

        foreach ($issue['products'] as $product) {
            $offendingProductIds[] = (int) $product['id'];
        }

        $offendingProductIds = array_values(array_unique(array_filter($offendingProductIds)));

        if ($offendingProductIds !== []) {
            $customer->cart?->items()
                ->whereHas('product', fn ($query) => $query->whereIn('products.id', $offendingProductIds))
                ->delete();

            // Livewire caches computed properties FOR THE WHOLE REQUEST —
            // bnplIssues was materialised pre-deletion (to find the
            // offenders), so every cart-derived computed must be dropped
            // or the render would show the OLD cart (stale chips/fees).
            $this->forgetCartComputeds();

            // the header badge follows the fresh cart size
            $this->dispatch('cart-changed', count: $customer->cart?->countDistinct() ?? 0);
        }

        $this->showBnplEligibility = false;

        // the removed lines may have carried the applied discount — re-sync
        if ($this->discountApplied) {
            [, $amount] = $this->resolveDiscount();
            $this->dispatch('discount-updated', amount: $amount);
        }

        $this->dispatch('panel-toast', message: 'محصولات ناسازگار با پرداخت اقساطی از سبد حذف شدند. ✅', type: 'success');
    }

    /**
     * v0.32.0 — drop every cart-derived computed cache. Livewire caches
     * computed properties for the whole request; any method that MUTATES
     * the cart must clear them or the same-request render shows the old
     * cart (the stale BNPL chips after «حذف موارد ناسازگار»).
     */
    private function forgetCartComputeds(): void
    {
        unset(
            $this->items,
            $this->validItems,
            $this->shopGroups,
            $this->total,
            $this->units,
            $this->shippingCost,
            $this->hasPayOnDelivery,
            $this->liveDiscount,
            $this->discountShop,
            $this->payable,
            $this->bnplIssues,
            $this->bnplGateways,
            $this->bnplFees,
            $this->bnplOptins,
        );
    }

    /** Seller ids behind the cart shops (for the BNPL availability rule). */
    private function cartSellerIds(): array
    {
        return $this->shopGroups
            ->map(fn ($group): ?int => $group['shop']?->seller_id)
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Provinces/cities of the inline «افزودن آدرس» form.
     *
     * v0.42.0 wave-4 — static geo lists that the address modal rebuilds on
     * every render. They ride a 1-hour cache as PLAIN arrays (this
     * project's cache store forbids objects: config/cache.php
     * serializable_classes = false) and are re-hydrated to the select-row
     * shape the blade consumes (->id / ->name) on the way out.
     */
    public function getNewProvincesProperty(): Collection
    {
        $provinces = Cache::remember('geo:provinces', 3600, fn (): array => Province::query()
            ->orderBy('ordering')
            ->orderBy('id')
            ->get(['id', 'name'])
            ->map(fn (Province $province): array => ['id' => (int) $province->id, 'name' => (string) $province->name])
            ->all());

        return collect($provinces)->map(fn (array $row) => (object) $row);
    }

    public function getNewCitiesProperty(): Collection
    {
        if ($this->newProvinceId < 1) {
            return collect();
        }

        /*
         * NOT a full-table fetch — the query is scoped to the picked
         * province, so each list is cached under its own key (a full
         * 'geo:cities' fetch would cache thousands of unused rows).
         */
        $cities = Cache::remember('geo:cities:'.$this->newProvinceId, 3600, fn (): array => City::query()
            ->where('province_id', $this->newProvinceId)
            ->orderBy('ordering')
            ->orderBy('id')
            ->get(['id', 'name'])
            ->map(fn (City $city): array => ['id' => (int) $city->id, 'name' => (string) $city->name])
            ->all());

        return collect($cities)->map(fn (array $row) => (object) $row);
    }

    public function render()
    {
        return view('livewire.customer.checkout-page', [
            'items' => $this->items,
            'validItems' => $this->validItems,
            'shopGroups' => $this->shopGroups,
            'total' => $this->total,
            'units' => $this->units,
            'shippingCost' => $this->shippingCost,
            'hasPayOnDelivery' => $this->hasPayOnDelivery,
            'payable' => $this->payable,
            'liveDiscount' => $this->liveDiscount,
            'gateways' => $this->gateways,
            'bnplGateways' => $this->bnplGateways,
            'bnplFees' => $this->bnplFees,
            'bnplIssues' => $this->bnplIssues,
            'addresses' => $this->addresses,
            'selectedAddress' => $this->selectedAddress,
            'newProvinces' => $this->newProvinces,
            'newCities' => $this->newCities,
            'walletBalance' => $this->walletBalance,
            'walletApplied' => $this->walletApplied,
            'onlinePayable' => $this->onlinePayable,
        ])->title('تکمیل خرید');
    }

    // ── Helpers ──────────────────────────────────────────────────────

    private function customer(): ?Customer
    {
        return auth('customer')->user();
    }

    /**
     * Fresh evaluation of the typed code (used by placeOrder and the live
     * summary) — returns [?Discount, int amount].
     *
     * @return array{0: ?Discount, 1: int}
     */
    private function resolveDiscount(): array
    {
        $code = trim($this->discountCode);

        if ($code === '') {
            return [null, 0];
        }

        $discount = Discount::findActive($code);

        // A seller's code is evaluated against ONLY that seller's cart lines —
        // when the shop has no items (or the include/exclude scope filters
        // everything out) the discount is worth nothing and must not ride
        // onto the order.
        $groupLines = $discount
            ? ($this->shopGroups->first(fn ($g) => (int) $g['shop']->id === (int) $discount->shop_id)['items'] ?? collect())
            : collect();

        [$ok, $amount] = DiscountEvaluator::evaluate($discount, $this->customer(), $groupLines);

        return $ok ? [$discount, $amount] : [null, 0];
    }
}
