<?php

namespace App\Livewire\Admin\Settings;

use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\Setting;
use App\Support\ActivityLogger;
use App\Support\Branding;
use App\Support\ImagePayload;
use App\Support\Seo;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Admin — «تنظیمات سئو» (SEO): the full SEO cockpit of the platform —
 *
 *  1. Page metas: home, storefront template, product template, categories
 *     (placeholders {shop} {product} {price} {app}; a per-product override
 *     still wins on the product page).
 *  2. Ownership verification — Google Search Console / Bing / Yandex meta
 *     content values (injected as <meta name=... content=...> in <head>).
 *  3. Google Analytics — one measurement id (GTM-… / G-…) loaded in every
 *     public page.
 *  4. AI crawlers — allow/deny each AI bot in the generated robots.txt.
 *  5. Sitemap (sitemap.xml) + llms.txt + JSON-LD structured data +
 *     noindex of internal app pages + social share (og:image).
 *
 * Enforcement lives in app/Support/Seo.php + partials/seo-head + the
 * /robots.txt, /sitemap.xml and /llms.txt routes.
 */
#[Layout('layouts.admin-slot')]
#[Title('تنظیمات سئو')]
class SeoSettings extends Component
{
    use GuardsPermissions;
    use NotifiesOnValidation;
    use WithFileUploads;

    protected static string $permission = 'admin.settings.seo';

    /* ── 1) page metas ── */
    public string $homeTitle = '';

    public string $homeDescription = '';

    public string $shopTitle = '';

    public string $shopDescription = '';

    public string $productTitle = '';

    public string $productDescription = '';

    public string $categoriesTitle = '';

    public string $categoriesDescription = '';

    /* ── 2) ownership verification ── */
    public string $webmasterGoogle = '';

    public string $webmasterBing = '';

    public string $webmasterYandex = '';

    /* ── 3) analytics ── */
    public string $analyticsId = '';

    /* ── 4) AI crawlers (bot => allowed) ── */
    public array $aiBots = [
        'GPTBot' => true,
        'ClaudeBot' => true,
        'Claude-Web' => true,
        'PerplexityBot' => true,
        'Google-Extended' => true,
        'Meta-ExternalAgent' => true,
        'Applebot-Extended' => true,
        'Bytespider' => true,
        'CCBot' => true,
    ];

    /* ── 5) sitemap / llms / schema / noindex / og ── */
    public bool $sitemapEnabled = true;

    public bool $llmsEnabled = false;

    public string $llmsCustom = '';

    public bool $schemaEnabled = true;

    public bool $noindexInternal = true;

    public $ogImage;

    public function mount(): void
    {
        $home = Seo::home();

        $this->homeTitle = (string) Setting::get('seo.home.title', '');
        $this->homeDescription = (string) Setting::get('seo.home.description', (string) Setting::get('seo.meta_description', ''));
        $this->shopTitle = (string) Setting::get('seo.shop.title', '{shop} | خرید آنلاین از فروشگاه');
        $this->shopDescription = (string) Setting::get('seo.shop.description', 'خرید آنلاین از فروشگاه {shop} در {app} با پرداخت امن و ارسال سریع');
        $this->productTitle = (string) Setting::get('seo.product.title', '{product} | {shop}');
        $this->productDescription = (string) Setting::get('seo.product.description', '{product} با قیمت {price} از فروشگاه {shop} — {app}');
        $this->categoriesTitle = (string) Setting::get('seo.categories.title', '');
        $this->categoriesDescription = (string) Setting::get('seo.categories.description', '');

        $this->webmasterGoogle = (string) Setting::get('seo.webmaster.google', '');
        $this->webmasterBing = (string) Setting::get('seo.webmaster.bing', '');
        $this->webmasterYandex = (string) Setting::get('seo.webmaster.yandex', '');

        $this->analyticsId = (string) Setting::get('seo.analytics.id', '');

        try {
            $stored = Setting::get('seo.ai_bots', '[]');
            $stored = is_array($stored) ? $stored : (json_decode((string) $stored, true) ?: []);
        } catch (\Throwable) {
            $stored = [];
        }

        foreach ($this->aiBots as $bot => $default) {
            $this->aiBots[$bot] = (bool) ($stored[$bot] ?? $default);
        }

        $this->sitemapEnabled = (bool) Setting::get('seo.sitemap.enabled', true);
        $this->llmsEnabled = (bool) Setting::get('seo.llms.enabled', false);
        $this->llmsCustom = (string) Setting::get('seo.llms.custom', '');
        $this->schemaEnabled = (bool) Setting::get('seo.schema.enabled', true);
        $this->noindexInternal = (bool) Setting::get('seo.noindex_internal', true);
    }

    public function rules(): array
    {
        return [
            'homeTitle' => ['nullable', 'max:150'],
            'homeDescription' => ['nullable', 'max:300'],
            'shopTitle' => ['nullable', 'max:150'],
            'shopDescription' => ['nullable', 'max:300'],
            'productTitle' => ['nullable', 'max:150'],
            'productDescription' => ['nullable', 'max:300'],
            'categoriesTitle' => ['nullable', 'max:150'],
            'categoriesDescription' => ['nullable', 'max:300'],
            'webmasterGoogle' => ['nullable', 'string', 'max:200'],
            'webmasterBing' => ['nullable', 'string', 'max:200'],
            'webmasterYandex' => ['nullable', 'string', 'max:200'],
            'analyticsId' => ['nullable', 'string', 'max:40', 'regex:/^(GTM-[A-Z0-9]+|G-[A-Z0-9]+|)$/i'],
            'llmsCustom' => ['nullable', 'string', 'max:20000'],
            'ogImage' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', ImagePayload::rule()],
        ];
    }

    protected $messages = [
        'analyticsId.regex' => 'شناسهٔ اندازه‌گیری فقط می‌تواند GTM-XXXX یا G-XXXX باشد (یا خالی).',
        'ogImage.image' => 'فایل انتخابی باید تصویر باشد.',
        'ogImage.max' => 'حجم تصویر حداکثر ۲ مگابایت است.',
    ];

    public function updatedOgImage(): void
    {
        $this->validateOnly('ogImage');
    }

    public function save(): void
    {
        $this->validateWithToast(fn () => $this->validate());

        $snapshot = ActivityLogger::settingsSnapshot(['seo.home.title', 'seo.analytics.id', 'seo.sitemap.enabled']);

        Setting::setMany([
            'seo.home.title' => $this->homeTitle,
            'seo.home.description' => $this->homeDescription,
            'seo.shop.title' => $this->shopTitle,
            'seo.shop.description' => $this->shopDescription,
            'seo.product.title' => $this->productTitle,
            'seo.product.description' => $this->productDescription,
            'seo.categories.title' => $this->categoriesTitle,
            'seo.categories.description' => $this->categoriesDescription,

            'seo.webmaster.google' => trim($this->webmasterGoogle),
            'seo.webmaster.bing' => trim($this->webmasterBing),
            'seo.webmaster.yandex' => trim($this->webmasterYandex),

            'seo.analytics.id' => strtoupper(trim($this->analyticsId)),

            'seo.ai_bots' => ['value' => json_encode($this->aiBots, JSON_UNESCAPED_UNICODE), 'type' => 'json'],

            'seo.sitemap.enabled' => ['value' => $this->sitemapEnabled ? '1' : '0', 'type' => 'boolean'],
            'seo.llms.enabled' => ['value' => $this->llmsEnabled ? '1' : '0', 'type' => 'boolean'],
            'seo.llms.custom' => $this->llmsCustom,
            'seo.schema.enabled' => ['value' => $this->schemaEnabled ? '1' : '0', 'type' => 'boolean'],
            'seo.noindex_internal' => ['value' => $this->noindexInternal ? '1' : '0', 'type' => 'boolean'],
        ]);

        if ($this->ogImage) {
            Setting::set('seo.og_image', Branding::store($this->ogImage, 'og'));
            $this->reset('ogImage');
        }

        // the sitemap cache must reflect the new shop/product set immediately
        Cache::forget('instashop.seo.sitemap');

        ActivityLogger::logSettingsChanged('تنظیمات سئو ذخیره شد (متاها، تأیید مالکیت، آنالیتیکس، خزنده‌های AI، سایت‌مپ)', $snapshot, [
            'seo.home.title' => $this->homeTitle,
            'seo.analytics.id' => $this->analyticsId,
            'seo.sitemap.enabled' => $this->sitemapEnabled,
        ]);

        $this->dispatch('panel-toast', type: 'success', message: 'تنظیمات سئو با موفقیت ذخیره شد.');
    }

    /** Live links for the operator. */
    public function previewLinks(): array
    {
        return [
            'robots' => url('/robots.txt'),
            'sitemap' => url('/sitemap.xml'),
            'llms' => url('/llms.txt'),
        ];
    }

    public function render()
    {
        return view('livewire.admin.settings.seo-settings')
            ->title('تنظیمات سئو')
            ->layout('layouts.admin-slot', ['breadcrumb' => 'مدیریت کل — تنظیمات — تنظیمات سئو']);
    }
}
