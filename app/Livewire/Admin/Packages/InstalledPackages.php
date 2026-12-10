<?php

namespace App\Livewire\Admin\Packages;

use App\Jobs\UpdatePackageJob;
use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Models\InstalledModule;
use App\Models\ModuleInstallLog;
use App\Models\PackageCache;
use App\Services\PackageApiService;
use App\Services\PackageInstallerService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

/**
 * Admin — «پکیج‌های نصب‌شده» (v0.34.0): every installed marketplace
 * package with its version/license/status, one-click update (async job),
 * activate/deactivate and uninstall — plus the full install/update log
 * history per package.
 */
#[Layout('layouts.admin-slot')]
#[Title('پکیج‌های نصب‌شده')]
class InstalledPackages extends Component
{
    use GuardsPermissions;

    protected static string $permission = 'admin.packages.installed';

    public string $search = '';

    /** slug → open logs modal */
    public bool $showLogs = false;

    public ?string $logsSlug = null;

    public function toggleActivation(string $slug): void
    {
        try {
            $module = app(PackageInstallerService::class)->toggleActivation($slug);

            $this->dispatch('panel-toast', message: 'پکیج «'.$module->displayName().'» '.($module->is_active ? 'فعال شد.' : 'غیرفعال شد.'), type: 'success');
        } catch (Throwable $e) {
            $this->dispatch('panel-toast', message: 'تغییر وضعیت پکیج ناموفق بود: '.$e->getMessage(), type: 'error');
        }
    }

    public function uninstall(string $slug): void
    {
        try {
            app(PackageInstallerService::class)->uninstall($slug, auth('admin')->id());

            $this->dispatch('panel-toast', message: 'پکیج با موفقیت حذف شد.', type: 'success');
        } catch (Throwable $e) {
            $this->dispatch('panel-toast', message: 'حذف پکیج ناموفق بود: '.$e->getMessage(), type: 'error');
        }
    }

    /** Queue an async update (the row shows «در حال آپدیت» meanwhile). */
    public function update(string $slug): void
    {
        $module = InstalledModule::query()->where('slug', $slug)->first();

        if ($module === null) {
            return;
        }

        if ($module->isExpired()) {
            $this->dispatch('panel-toast', message: 'لایسنس این پکیج منقضی شده است — برای آپدیت ابتدا از بازار تمدید کنید.', type: 'error');

            return;
        }

        if (! $this->canCheckLatest($slug, (string) $module->version)) {
            $this->dispatch('panel-toast', message: 'نسخهٔ جدیدی برای این پکیج یافت نشد — به‌روز است.', type: 'success');

            return;
        }

        $module->markAsUpdating();

        UpdatePackageJob::dispatch($slug, auth('admin')->id());

        $this->dispatch('panel-toast', message: 'آپدیت پکیج آغاز شد — تا پایان، وضعیت «در حال آپدیت» نمایش داده می‌شود.', type: 'success');
    }

    /** Is a newer version really available? (offline-safe: cache or API) */
    protected function canCheckLatest(string $slug, string $currentVersion): bool
    {
        try {
            $response = app(PackageApiService::class)->checkUpdate($slug, $currentVersion);

            if (isset($response['has_update'])) {
                return (bool) $response['has_update'];
            }
        } catch (Throwable) {
            // market unreachable — fall back to the cached catalog
        }

        $cached = PackageCache::query()->where('slug', $slug)->value('latest_version');

        return filled($cached) && version_compare((string) $cached, $currentVersion, '>');
    }

    public function openLogs(string $slug): void
    {
        $this->logsSlug = $slug;
        $this->showLogs = true;
    }

    public function closeLogs(): void
    {
        $this->showLogs = false;
        $this->logsSlug = null;
    }

    public function render()
    {
        $query = InstalledModule::query()->orderBy('name');

        if (filled($this->search)) {
            $query->where(fn ($q) => $q->where('slug', 'like', "%{$this->search}%")->orWhere('name', 'like', "%{$this->search}%"));
        }

        return view('livewire.admin.packages.installed-packages', [
            'modules' => $query->get(),
            'logs' => $this->logsSlug !== null
                ? ModuleInstallLog::query()->where('module_slug', $this->logsSlug)->orderByDesc('created_at')->limit(30)->get()
                : collect(),
        ])
            ->title('پکیج‌های نصب‌شده')
            ->layout('layouts.admin-slot', ['breadcrumb' => 'مدیریت کل — پکیج‌های نصب‌شده']);
    }
}
