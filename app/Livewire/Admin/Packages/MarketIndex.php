<?php

namespace App\Livewire\Admin\Packages;

use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Livewire\Admin\Packages\Concerns\InteractsWithPackages;
use App\Models\InstalledModule;
use App\Models\PackageCache;
use App\Models\PackagePurchase;
use App\Services\PackageApiException;
use App\Support\Fmt;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

/**
 * Admin — «بازار پکیج‌ها» (v0.34.0, port of the shop-pro packages market).
 *
 * Lists the marketplace catalog (cached in packages_cache so the page
 * still renders when the market is down), search/category/sort/price
 * filters, a detail modal with the install flow (free / purchased license
 * / gateway purchase), pagination and a payment-result modal returned
 * from the gateway callback.
 */
#[Layout('layouts.admin-slot')]
#[Title('بازار پکیج‌ها')]
class MarketIndex extends Component
{
    use GuardsPermissions;
    use InteractsWithPackages;

    protected static string $permission = 'admin.packages';

    /* ── filters (URL-bound) ── */
    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'category')]
    public string $category = '';

    #[Url(as: 'sort')]
    public string $sort = '';

    /** '' همه | free | paid */
    #[Url(as: 'price')]
    public string $priceFilter = '';

    #[Url]
    public int $page = 1;

    /* ── data ── */
    public array $packages = [];

    public array $paginationMeta = [];

    public array $installedMap = [];

    public array $purchasedSlugs = [];

    public array $pendingSlugs = [];

    public array $priceCounts = ['free' => 0, 'paid' => 0, 'total' => 0];

    public ?string $apiError = null;

    public bool $offlineMode = false;

    /** Detail modal state. */
    public bool $detailOpen = false;

    public bool $detailLoading = false;

    public ?array $detail = null;

    /** paid | license | subscription */
    public string $detailMode = 'paid';

    public array $detailLicense = [];

    public ?string $detailWarning = null;

    public ?int $selectedPlanId = null;

    /** Payment result modal (after gateway callback redirect). */
    public ?array $paymentResult = null;

    public function mount(): void
    {
        $this->paymentResult = session('payment_result');

        $this->loadPackages();
    }

    public function updatingSearch(): void
    {
        $this->page = 1;
    }

    public function loadPackages(): void
    {
        $this->installedMap = InstalledModule::query()->pluck('status', 'slug')->toArray();
        $this->pendingSlugs = InstalledModule::query()
            ->where('status', InstalledModule::STATUS_UPDATING)
            ->pluck('slug')
            ->toArray();
        $this->purchasedSlugs = PackagePurchase::query()
            ->where('status', PackagePurchase::STATUS_PAID)
            ->whereNotNull('license_key')
            ->groupBy('package_slug')
            ->pluck('package_slug')
            ->toArray();

        $api = $this->api();

        if (! $api->configured()) {
            $this->apiError = 'سرور پکیج‌ها تنظیم نشده است — «شماره سفارش (توکن آپدیت‌کننده)» را از تنظیمات برنامه‌نویس (کلیدهای بازار پکیج‌ها) وارد کنید یا PACKAGES_API_TOKEN را در .env بگذارید.';
            $this->offlineMode = false;
            $this->packages = [];
            $this->paginationMeta = [];

            return;
        }

        $this->offlineMode = false;

        try {
            $response = $api->listPackages(array_filter([
                'search' => $this->search,
                'category' => $this->category,
                'sort' => $this->sort,
                'page' => $this->page,
                'per_page' => (int) config('packages.api.per_page', 12),
            ], fn ($v) => filled($v)));

            $this->packages = array_values((array) ($response['data'] ?? $response['packages'] ?? []));
            $this->paginationMeta = is_array($response['meta'] ?? null) ? $response['meta'] : [];

            $this->cacheCatalog($this->packages);
            $this->apiError = null;
        } catch (PackageApiException $e) {
            // market unreachable → serve the cached catalog, never a blank page
            $this->apiError = $e->getMessage();
            $this->offlineMode = $e->unreachable;
            $this->packages = $this->cachedPackages();
            $this->paginationMeta = [];
        } catch (Throwable $e) {
            // v0.34.2 — surface the REAL failure (e.g. a DB cache-write error
            // was silently wiping a successful listing before) + log it
            Log::error('Package market listing failed', [
                'class' => get_class($e),
                'error' => $e->getMessage(),
            ]);

            $this->apiError = 'خواندن فهرست پکیج‌ها ناموفق بود: '.$e->getMessage();
            $this->packages = [];
        }

        $this->priceCounts = [
            'free' => collect($this->packages)->where(fn ($p) => (int) ($p['price'] ?? 0) === 0 || ($p['is_free'] ?? false))->count(),
            'paid' => collect($this->packages)->where(fn ($p) => (int) ($p['price'] ?? 0) > 0 && ! ($p['is_free'] ?? false))->count(),
            'total' => count($this->packages),
        ];
    }

    /**
     * Persist fresh catalog rows into packages_cache (offline fallback).
     *
     * v0.34.2 — a single bad row or a DB write failure (e.g. a utf8mb3
     * table/connection refusing the 4-byte emoji the marketplace puts in
     * descriptions) must NEVER break the market listing: rows are sanitized
     * to the schema limits, stored 3-byte-safe and every write is guarded
     * individually — the live catalog always comes from the API, the cache
     * is only the offline bonus.
     */
    protected function cacheCatalog(array $packages): void
    {
        foreach ($packages as $package) {
            if (! is_array($package)) {
                continue;
            }

            $slug = (string) self::safeText($package['slug'] ?? '', 255, '');

            if ($slug === '') {
                continue;
            }

            try {
                $versions = collect(is_array($package['active_versions'] ?? null) ? $package['active_versions'] : [])
                    ->pluck('version')
                    ->filter()
                    ->values()
                    ->all();

                PackageCache::query()->updateOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => (string) self::safeText($package['name'] ?? $slug, 255, $slug),
                        'description' => self::safeText($package['description'] ?? null, 60000, cutBytes: true),
                        'latest_version' => (string) self::safeText((string) ($package['latest_version']['version'] ?? ($versions[0] ?? '1.0.0')), 50, '1.0.0'),
                        'author' => self::safeText($package['author'] ?? null, 255),
                        'category' => self::safeText((string) ($package['category'] ?? ''), 255),
                        'thumbnail' => self::safeText($package['thumbnail'] ?? ($package['thumbnail_url'] ?? null), 255),
                        'price' => (int) ($package['price'] ?? 0),
                        'is_free' => (bool) ($package['is_free'] ?? ((int) ($package['price'] ?? 0) === 0)),
                        'meta' => self::safeArray($package),
                        'versions' => collect($versions)->map(fn ($v) => (string) self::safeText((string) $v, 50, ''))->all(),
                        'fetched_at' => now(),
                    ],
                );
            } catch (Throwable $e) {
                // offline cache is a bonus, never a requirement
                Log::warning('Package cache write failed', ['slug' => $slug, 'error' => $e->getMessage()]);
            }
        }
    }

    /**
     * 3-byte-safe text within a character limit. Strips astral-plane
     * characters (emoji) that utf8mb3 columns reject, and optionally
     * byte-cuts (mb_strcut) for TEXT-sized columns.
     */
    protected static function safeText($value, int $limit, ?string $fallback = null, bool $cutBytes = false): ?string
    {
        $text = is_scalar($value) ? (string) $value : '';

        $text = (string) preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $text);

        if ($text !== '') {
            $text = $cutBytes
                ? mb_strcut($text, 0, max($limit, 1), 'UTF-8')
                : mb_substr($text, 0, max($limit, 1));
        }

        if ($text === '') {
            return $fallback;
        }

        return $text;
    }

    /** Recursively strip astral-plane chars so utf8mb3 JSON columns accept the payload. */
    protected static function safeArray(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $clean[$key] = self::safeArray($value);
            } elseif (is_string($value)) {
                $clean[$key] = (string) preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $value);
            } else {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }

    /** Offline listing from the local cache table. */
    protected function cachedPackages(): array
    {
        $query = PackageCache::query()->orderByDesc('fetched_at');

        if (filled($this->search)) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('description', 'like', "%{$this->search}%"));
        }

        if (filled($this->category)) {
            $query->where('category', $this->category);
        }

        if ($this->priceFilter === 'free') {
            $query->where(fn ($q) => $q->where('is_free', true)->orWhere('price', 0));
        } elseif ($this->priceFilter === 'paid') {
            $query->where('is_free', false)->where('price', '>', 0);
        }

        return $query->get()->map(fn (PackageCache $row) => array_merge($row->meta ?? [], [
            'slug' => $row->slug,
            'name' => $row->name,
            'description' => $row->description,
            'price' => $row->price,
            'is_free' => $row->is_free,
            'thumbnail' => $row->thumbnail,
            'category' => $row->category,
            'author' => $row->author,
            'cached' => true,
            'latest_version' => ['version' => $row->latest_version],
        ]))->all();
    }

    public function openDetail(string $slug): void
    {
        $this->detailOpen = true;
        $this->detailLoading = true;
        $this->detail = null;
        $this->detailWarning = null;
        $this->detailLicense = [];
        $this->detailMode = 'paid';
        $this->selectedPlanId = null;
        $this->lastInstallError = null;

        $cached = PackageCache::query()->where('slug', $slug)->first();

        try {
            $response = $this->api()->getPackage($slug);
            $package = $response['data'] ?? $response;

            $this->cacheCatalog([$package]);
            $this->detail = $package;
        } catch (Throwable) {
            // offline → show what we cached earlier
            $this->detail = $cached ? array_merge($cached->meta ?? [], [
                'slug' => $cached->slug,
                'name' => $cached->name,
                'description' => $cached->description,
                'price' => $cached->price,
                'is_free' => $cached->is_free,
                'thumbnail' => $cached->thumbnail,
                'latest_version' => ['version' => $cached->latest_version],
                'active_versions' => collect($cached->versions ?? [])->map(fn ($v) => ['version' => $v])->all(),
                'cached' => true,
            ]) : null;

            if ($this->detail === null) {
                $this->detailOpen = false;
                $this->dispatch('panel-toast', message: 'اطلاعات این پکیج در دسترس نیست.', type: 'error');

                return;
            }
        }

        $this->resolveDetailPurchaseState();
        $this->detailLoading = false;
    }

    /** Which install path applies right now? (like the reference checkPurchaseState) */
    protected function resolveDetailPurchaseState(): void
    {
        $package = $this->detail ?? [];

        $subscription = $package['subscription'] ?? null;

        if ($subscription && ($subscription['is_free_with_subscription'] ?? false)) {
            $expiresAt = $subscription['subscription_expires_at'] ?? null;
            $active = true;

            if (filled($expiresAt)) {
                try {
                    $active = Carbon::parse($expiresAt)->isFuture();
                } catch (Throwable) {
                    $active = false;
                }
            }

            if ($active) {
                $this->detailMode = 'subscription';
                $this->detailLicense = [
                    'plan_name' => $subscription['plan_name'] ?? null,
                    'expires_at_jalali' => $this->jexpiry($expiresAt),
                ];

                return;
            }

            $this->detailWarning = 'اشتراک شما منقضی شده است — برای نصب، پلن موردنظر را انتخاب کنید.';
        }

        $purchasedLicense = $package['purchased_license'] ?? null;

        if (($package['is_purchased'] ?? false) && is_array($purchasedLicense) && filled($purchasedLicense['license_key'] ?? null)) {
            if ($this->licenseHasTime($purchasedLicense['expires_at'] ?? null)) {
                $this->detailMode = 'license';
                $this->detailLicense = [
                    'license_key' => $purchasedLicense['license_key'],
                    'expires_at_jalali' => $this->jexpiry($purchasedLicense['expires_at'] ?? null),
                ];

                return;
            }

            $this->detailWarning = 'خرید قبلی شما برای این پکیج منقضی شده است.';
        }

        $this->detailMode = 'paid';
    }

    public function closeDetail(): void
    {
        $this->detailOpen = false;
        $this->detail = null;
        $this->lastInstallError = null;
    }

    /** «بررسی و نصب» — a previously paid package installs without payment. */
    public function installPurchased(string $slug): void
    {
        $purchase = PackagePurchase::query()
            ->where('package_slug', $slug)
            ->where('status', PackagePurchase::STATUS_PAID)
            ->whereNotNull('license_key')
            ->orderByDesc('paid_at')
            ->first();

        if ($purchase === null) {
            $this->dispatch('panel-toast', message: 'خرید معتبری برای این پکیج یافت نشد.', type: 'error');

            return;
        }

        $this->installWithLicense($slug, $purchase->license_key, $purchase->version);
        $this->loadPackages();
    }

    /** Check every installed package for a newer marketplace version. */
    public function checkUpdates(): void
    {
        $installed = InstalledModule::query()->where('status', InstalledModule::STATUS_INSTALLED)->get();
        $found = 0;

        foreach ($installed as $module) {
            try {
                $response = $this->api()->checkUpdate($module->slug, (string) $module->version);

                if ($response['has_update'] ?? false) {
                    $latest = (string) ($response['latest_version'] ?? '');

                    if (filled($latest)) {
                        PackageCache::query()->where('slug', $module->slug)->update(['latest_version' => $latest]);
                        $found++;
                    }
                }
            } catch (Throwable $e) {
                // one unreachable package must not abort the whole sweep
                continue;
            }
        }

        $this->loadPackages();

        $this->dispatch('panel-toast', message: $found > 0
            ? 'بررسی انجام شد — '.Fmt::fa($found).' پکیج نسخهٔ جدید دارند.'
            : 'بررسی انجام شد — همهٔ پکیج‌ها به‌روز هستند.', type: 'success');
    }

    public function refreshAfterInstallQueued(): void
    {
        $this->loadPackages();
    }

    public function render()
    {
        return view('livewire.admin.packages.market-index', [
            'categories' => collect($this->packages)->pluck('category')->filter()->unique()->values(),
        ])
            ->title('بازار پکیج‌ها')
            ->layout('layouts.admin-slot', ['breadcrumb' => 'مدیریت کل — بازار پکیج‌ها']);
    }
}
