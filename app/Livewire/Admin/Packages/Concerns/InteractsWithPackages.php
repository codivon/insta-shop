<?php

namespace App\Livewire\Admin\Packages\Concerns;

use App\Jobs\InstallPackageJob;
use App\Models\InstalledModule;
use App\Models\PackageCache;
use App\Models\PackagePurchase;
use App\Services\PackageApiService;
use App\Support\Fmt;
use App\Support\JDate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Shared install flow of «بازار پکیج‌ها» — port of the shop-pro reference
 * (startInstall / checkPurchaseState / dispatchInstall /
 * reinstallWithExistingLicense), adapted to InstaShop's admin guard and
 * toast. Free packages, previously purchased licenses and marketplace
 * recorded purchases install WITHOUT payment; paid ones redirect to the
 * gateway and come back through the payment callback.
 */
trait InteractsWithPackages
{
    /** Last install-flow error — rendered INSIDE the detail modal. */
    public ?string $lastInstallError = null;

    protected function api(): PackageApiService
    {
        return app(PackageApiService::class);
    }

    protected function paymentCallbackUrl(): string
    {
        return route((string) config('packages.payment.callback_route', 'admin.packages.payment.callback'));
    }

    /** Any install dispatched in the last 10 minutes (single-slot lock). */
    protected function hasOtherInstallationInProgress(?string $exceptSlug = null): bool
    {
        return InstalledModule::query()
            ->where('status', InstalledModule::STATUS_UPDATING)
            ->where('updated_at', '>', now()->subMinutes(10))
            ->when($exceptSlug, fn ($q) => $q->where('slug', '!=', $exceptSlug))
            ->exists();
    }

    protected function isSlugInstalling(string $slug): bool
    {
        $installed = InstalledModule::query()->where('slug', $slug)->first();

        return $installed !== null
            && $installed->status === InstalledModule::STATUS_UPDATING
            && $installed->updated_at !== null
            && $installed->updated_at->gt(now()->subMinutes(10));
    }

    /**
     * Install entry point of the detail modal («نصب پکیج»).
     * Decides free / license / purchase, or redirects to the gateway.
     */
    public function startInstall(string $slug, ?int $pricingPlanId = null): void
    {
        $this->lastInstallError = null;

        if (! app(PackageApiService::class)->configured()) {
            $this->lastInstallError = 'سرور پکیج‌ها تنظیم نشده است — توکن را از تنظیمات برنامه‌نویس (کلیدهای بازار پکیج‌ها) وارد کنید یا PACKAGES_API_TOKEN را در .env بگذارید.';

            return;
        }

        if ($this->isSlugInstalling($slug)) {
            $this->lastInstallError = 'نصب این پکیج همچنان در جریان است — تا پایان آن صبر کنید.';

            return;
        }

        if ($this->hasOtherInstallationInProgress($slug)) {
            $this->lastInstallError = 'یک نصب دیگر در جریان است — تا پایان آن فقط یک عملیات مجاز است.';

            return;
        }

        try {
            $package = $this->api()->getPackage($slug);
            $package = $package['data'] ?? $package;

            $version = collect($package['active_versions'] ?? [])
                ->first()['version'] ?? ($package['latest_version']['version'] ?? null);

            // default plan = the cheapest active one (like the reference UI)
            $plans = collect($package['active_pricing_plans'] ?? []);

            if ($pricingPlanId === null && $plans->isNotEmpty()) {
                $cheapest = $plans->sortBy(fn ($plan) => (int) ($plan['discount_price'] ?? $plan['price'] ?? PHP_INT_MAX))->first();
                $pricingPlanId = filled($cheapest['id'] ?? null) ? (int) $cheapest['id'] : null;
            }

            $selectedPlan = $plans->firstWhere('id', $pricingPlanId);
            $isFree = $selectedPlan
                ? ((int) ($selectedPlan['discount_price'] ?? $selectedPlan['price'] ?? 0) === 0)
                : ($package['is_free'] ?? false);

            // previously purchased on the marketplace itself → sync + install free
            $purchasedLicense = $package['purchased_license'] ?? null;

            if (($package['is_purchased'] ?? false) && is_array($purchasedLicense) && filled($purchasedLicense['license_key'] ?? null)) {
                if ($this->licenseHasTime($purchasedLicense['expires_at'] ?? null)) {
                    $this->syncMarketplacePurchase($slug, $package, $purchasedLicense);
                    $this->installWithLicense($slug, (string) $purchasedLicense['license_key'], $version);

                    return;
                }

                $this->lastInstallError = 'خرید قبلی شما برای این پکیج منقضی شده است — برای نصب، پلن موردنظر را انتخاب کنید.';

                return;
            }

            if (InstalledModule::query()->where('slug', $slug)->where('status', '!=', InstalledModule::STATUS_FAILED)->exists()) {
                $this->lastInstallError = 'این پکیج قبلاً نصب شده است.';

                return;
            }

            // local paid purchase with a still-valid license → install without payment
            $purchase = PackagePurchase::query()
                ->where('package_slug', $slug)
                ->where('status', PackagePurchase::STATUS_PAID)
                ->whereNotNull('license_key')
                ->orderByDesc('paid_at')
                ->first();

            if ($purchase && $this->licenseHasTime(null, $purchase->license_expires_at)) {
                try {
                    $verify = $this->api()->verifyLicense($slug, $purchase->license_key);

                    if (($verify['valid'] ?? false) && $this->licenseHasTime($verify['expires_at'] ?? null, $purchase->license_expires_at)) {
                        $this->installWithLicense($slug, $purchase->license_key, $verify['version'] ?? $version);

                        return;
                    }
                } catch (Throwable) {
                    // marketplace unreachable — fall through to the normal flow
                }
            }

            if ($isFree) {
                $this->dispatchInstall($slug, $version, $pricingPlanId);

                return;
            }

            // paid → gateway
            $purchaseResponse = $this->api()->createPurchase($slug, $this->paymentCallbackUrl(), auth('admin')->id(), $pricingPlanId);

            PackagePurchase::query()->create([
                'admin_id' => auth('admin')->id(),
                'package_slug' => $slug,
                'package_name' => $package['name'] ?? $slug,
                'version' => $version,
                'amount' => $purchaseResponse['amount'] ?? ($package['price'] ?? 0),
                'gateway' => $purchaseResponse['gateway'] ?? null,
                'transaction_id' => $purchaseResponse['transaction_id'] ?? null,
                'payment_url' => $purchaseResponse['payment_url'] ?? null,
                'status' => PackagePurchase::STATUS_PENDING,
                'meta' => $purchaseResponse,
            ]);

            if (! empty($purchaseResponse['payment_url'])) {
                $this->redirect($purchaseResponse['payment_url']);

                return;
            }

            $this->lastInstallError = 'درخواست خرید ثبت شد اما آدرس درگاه پرداخت دریافت نشد.';
        } catch (RuntimeException $e) {
            $this->lastInstallError = $e->getMessage();
        } catch (Throwable $e) {
            Log::error('Package install failed', ['slug' => $slug, 'error' => $e->getMessage()]);
            $this->lastInstallError = 'خطا در ارتباط با سرور پکیج‌ها.';
        }
    }

    /** License-backed install (purchased before — no payment needed). */
    protected function installWithLicense(string $slug, string $licenseKey, ?string $version = null): void
    {
        try {
            $verify = $this->api()->verifyLicense($slug, $licenseKey);

            if (! ($verify['valid'] ?? false)) {
                $this->lastInstallError = $verify['message'] ?? 'لایسنس نامعتبر است.';

                return;
            }
        } catch (Throwable $e) {
            $this->lastInstallError = 'بررسی لایسنس ناموفق بود: '.$e->getMessage();

            return;
        }

        InstalledModule::markPending(
            $slug,
            PackageCache::query()->where('slug', $slug)->value('name'),
            $verify['version'] ?? $version,
            $licenseKey,
        );

        InstallPackageJob::dispatch(
            $slug,
            $licenseKey,
            auth('admin')->id(),
            null,
            $verify['download_token'] ?? null,
            $verify['expires_at'] ?? null,
        );

        $this->dispatch('panel-toast', message: 'نصب پکیج آغاز شد — تا پایان، وضعیت «در حال نصب» نمایش داده می‌شود.', type: 'success');

        if (method_exists($this, 'refreshAfterInstallQueued')) {
            $this->refreshAfterInstallQueued();
        }
    }

    /**
     * Free-package install: the marketplace issues a license for free
     * packages through the same purchase endpoint (no gateway redirect).
     */
    protected function dispatchInstall(string $slug, ?string $version, ?int $pricingPlanId): void
    {
        try {
            $purchase = $this->api()->createPurchase($slug, $this->paymentCallbackUrl(), auth('admin')->id(), $pricingPlanId);

            $licenseKey = $purchase['license_key'] ?? null;

            if (empty($licenseKey) && ! empty($purchase['payment_url'])) {
                // server insists on payment even for this plan — record + redirect
                $package = ['name' => PackageCache::query()->where('slug', $slug)->value('name') ?? $slug, 'price' => $purchase['amount'] ?? 0];

                PackagePurchase::query()->create([
                    'admin_id' => auth('admin')->id(),
                    'package_slug' => $slug,
                    'package_name' => $package['name'],
                    'version' => $version,
                    'amount' => $purchase['amount'] ?? 0,
                    'gateway' => $purchase['gateway'] ?? null,
                    'transaction_id' => $purchase['transaction_id'] ?? null,
                    'payment_url' => $purchase['payment_url'] ?? null,
                    'status' => PackagePurchase::STATUS_PENDING,
                    'meta' => $purchase,
                ]);

                $this->redirect($purchase['payment_url']);

                return;
            }

            if (empty($licenseKey)) {
                throw new RuntimeException('لایسنس رایگان از سرور دریافت نشد.');
            }

            PackagePurchase::query()->create([
                'admin_id' => auth('admin')->id(),
                'package_slug' => $slug,
                'package_name' => PackageCache::query()->where('slug', $slug)->value('name') ?? $slug,
                'version' => $version,
                'amount' => 0,
                'transaction_id' => $purchase['transaction_id'] ?? null,
                'license_key' => $licenseKey,
                'license_expires_at' => $purchase['expires_at'] ?? null,
                'status' => PackagePurchase::STATUS_PAID,
                'paid_at' => now(),
                'meta' => $purchase,
            ]);

            InstalledModule::markPending($slug, PackageCache::query()->where('slug', $slug)->value('name'), $version, $licenseKey);

            InstallPackageJob::dispatch(
                $slug,
                $licenseKey,
                auth('admin')->id(),
                null,
                $purchase['download_token'] ?? null,
                $purchase['expires_at'] ?? null,
            );

            $this->dispatch('panel-toast', message: 'نصب پکیج آغاز شد — تا پایان، وضعیت «در حال نصب» نمایش داده می‌شود.', type: 'success');

            if (method_exists($this, 'refreshAfterInstallQueued')) {
                $this->refreshAfterInstallQueued();
            }
        } catch (RuntimeException $e) {
            $this->lastInstallError = $e->getMessage();
        } catch (Throwable $e) {
            Log::error('Free package install failed', ['slug' => $slug, 'error' => $e->getMessage()]);
            $this->lastInstallError = 'خطا در ارتباط با سرور پکیج‌ها.';
        }
    }

    /** Sync a marketplace-recorded purchase into the local ledger. */
    protected function syncMarketplacePurchase(string $slug, array $package, array $purchasedLicense): void
    {
        try {
            $licenseKey = (string) $purchasedLicense['license_key'];

            $existing = PackagePurchase::query()
                ->where('package_slug', $slug)
                ->where('license_key', $licenseKey)
                ->orderByDesc('paid_at')
                ->first();

            $payload = [
                'admin_id' => auth('admin')->id(),
                'package_slug' => $slug,
                'package_name' => $package['name'] ?? $slug,
                'version' => $package['latest_version']['version'] ?? null,
                'license_key' => $licenseKey,
                'license_expires_at' => $purchasedLicense['expires_at'] ?? null,
                'status' => PackagePurchase::STATUS_PAID,
                'paid_at' => $existing?->paid_at ?? now(),
            ];

            if ($existing) {
                $existing->fill($payload)->save();
            } else {
                PackagePurchase::query()->create($payload + ['meta' => ['source' => 'marketplace']]);
            }
        } catch (Throwable $e) {
            Log::warning('Marketplace purchase sync failed', ['slug' => $slug, 'error' => $e->getMessage()]);
        }
    }

    /** null = lifetime license (still valid). */
    protected function licenseHasTime($apiExpiresAt = null, $dbExpiresAt = null): bool
    {
        $date = $apiExpiresAt ?: $dbExpiresAt;

        if (empty($date)) {
            return true;
        }

        try {
            return Carbon::parse($date)->isFuture();
        } catch (Throwable) {
            return false;
        }
    }

    /** Jalali expiry for the detail modal (null-safe). */
    protected function jexpiry($date): ?string
    {
        if (empty($date)) {
            return null;
        }

        try {
            return JDate::date(Carbon::parse($date));
        } catch (Throwable) {
            return null;
        }
    }

    /** Format a price in Toman with Persian digits. */
    protected function priceFa($amount): string
    {
        return Fmt::fa(number_format((int) $amount)).' تومان';
    }
}
