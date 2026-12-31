<?php

namespace App\Livewire\Admin\Settings;

use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\Setting;
use App\Support\ActivityLogger;
use App\Support\Branding;
use App\Support\ImagePayload;
use App\Support\OfferRules;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Admin — General settings: site title, logo & favicon (with upload
 * progress), meta description and store contact info. Everything lands
 * in the settings table (groups: theme / branding / seo / store).
 */
#[Layout('layouts.admin-slot')]
#[Title('تنظیمات عمومی')]
class GeneralSettings extends Component
{
    use GuardsPermissions;
    use NotifiesOnValidation;
    use WithFileUploads;

    protected static string $permission = 'admin.settings.general';

    public string $appName = '';

    public string $metaDescription = '';

    public string $storePhone = '';

    public string $storeInstagram = '';

    /** v0.49.0 — the «فروشنده شو» banner on /shop (enabled + its text) */
    public bool $sellerCtaEnabled = false;

    public string $sellerCtaText = '';

    /**
     * v0.80.0 — «قاعدهٔ انتخاب پیش‌فرض فروشنده» در صفحهٔ محصول: وقتی یک
     * ترکیبِ تنوع چند فروشنده دارد، کدام پیشنهاد پیش‌فرض روی کادر قیمت
     * بنشیند (کمترین قیمت / بیشترین / پرفروش‌ترین / موجودی / منتخب / امتیاز).
     */
    public string $defaultOfferRule = OfferRules::DEFAULT;

    /** Livewire temporary uploads */
    public $logo;

    public $favicon;

    public function mount(): void
    {
        $this->appName = (string) Setting::get('theme.app_name', 'Mallona');
        $this->metaDescription = (string) Setting::get('seo.meta_description', '');
        $this->storePhone = (string) Setting::get('store.phone', '');
        $this->storeInstagram = (string) Setting::get('store.instagram', '');
        $this->sellerCtaEnabled = (bool) Setting::get('shop.seller_cta_enabled', false);
        $this->sellerCtaText = (string) Setting::get('shop.seller_cta_text', '');
        $this->defaultOfferRule = OfferRules::normalize(
            Setting::get(OfferRules::SETTING_KEY, OfferRules::DEFAULT),
        );
    }

    public function rules(): array
    {
        return [
            'appName' => ['required', 'min:2', 'max:60'],
            'metaDescription' => ['nullable', 'max:300'],
            'storePhone' => ['nullable', 'max:20'],
            'storeInstagram' => ['nullable', 'max:60', 'regex:/^[A-Za-z0-9._]+$/'],
            'sellerCtaText' => [$this->sellerCtaEnabled ? 'required' : 'nullable', 'string', 'max:120'],
            'defaultOfferRule' => ['required', 'in:'.implode(',', array_keys(OfferRules::RULES))],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', ImagePayload::rule()],
            'favicon' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,ico', 'max:1024', ImagePayload::rule()],
        ];
    }

    protected $messages = [
        'appName.required' => 'عنوان سایت را وارد کنید.',
        'storeInstagram.regex' => 'آیدی اینستاگرام فقط می‌تواند شامل حروف انگلیسی، عدد، نقطه و آندرلاین باشد.',
        'sellerCtaText.required' => 'متن بنر دعوت به فروشندگی را وارد کنید.',
        'sellerCtaText.max' => 'متن بنر حداکثر ۱۲۰ کاراکتر است.',
        'logo.image' => 'لوگو باید یک تصویر باشد.',
        'logo.max' => 'حجم لوگو حداکثر ۲ مگابایت است.',
        'favicon.image' => 'فاوآیکون باید یک تصویر باشد.',
        'favicon.max' => 'حجم فاوآیکون حداکثر ۱ مگابایت است.',
    ];

    public function updatedLogo(): void
    {
        $this->validateOnly('logo');
    }

    public function updatedFavicon(): void
    {
        $this->validateOnly('favicon');
    }

    public function save(): void
    {
        $this->validateWithToast(fn () => $this->validate());

        $snapshot = ActivityLogger::settingsSnapshot(['theme.app_name', 'seo.meta_description', 'store.phone', 'store.instagram', 'shop.seller_cta_enabled', 'shop.seller_cta_text', 'shop.default_offer_rule']);

        Setting::setMany([
            'theme.app_name' => $this->appName,
            'seo.meta_description' => $this->metaDescription,
            'store.phone' => $this->storePhone,
            'store.instagram' => $this->storeInstagram,
            'shop.seller_cta_text' => $this->sellerCtaText,
            'shop.default_offer_rule' => $this->defaultOfferRule,
        ]);

        Setting::set('shop.seller_cta_enabled', $this->sellerCtaEnabled, 'boolean');

        ActivityLogger::logSettingsChanged('تنظیمات عمومی (عنوان، توضیح، تماس، بنر فروشنده، قاعدهٔ پیش‌فرض فروشنده) ویرایش شد', $snapshot, [
            'theme.app_name' => $this->appName,
            'seo.meta_description' => $this->metaDescription,
            'store.phone' => $this->storePhone,
            'store.instagram' => $this->storeInstagram,
            'shop.seller_cta_enabled' => $this->sellerCtaEnabled,
            'shop.seller_cta_text' => $this->sellerCtaText,
            'shop.default_offer_rule' => $this->defaultOfferRule,
        ]);

        if ($this->logo) {
            Setting::set('branding.logo', Branding::store($this->logo, 'logo'));
            $this->reset('logo');
        }

        if ($this->favicon) {
            Setting::set('branding.favicon', Branding::store($this->favicon, 'favicon'));
            $this->reset('favicon');
        }

        $this->dispatch('panel-toast', type: 'success', message: 'تنظیمات عمومی با موفقیت ذخیره شد.');
    }

    public function removeLogo(): void
    {
        Branding::delete('logo');
        $this->reset('logo');
        $this->dispatch('panel-toast', type: 'success', message: 'لوگو حذف شد.');
    }

    public function removeFavicon(): void
    {
        Branding::delete('favicon');
        $this->reset('favicon');
        $this->dispatch('panel-toast', type: 'success', message: 'فاوآیکون حذف شد.');
    }

    public function render()
    {
        return view('livewire.admin.settings.general-settings')
            ->title('تنظیمات عمومی')
            ->layout('layouts.admin-slot', ['breadcrumb' => 'مدیریت کل — تنظیمات — تنظیمات عمومی']);
    }
}
