<?php

namespace App\Jobs;

use App\Models\PackagePurchase;
use App\Services\PackageInstallerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * v0.34.0 — async install of a marketplace package (download + extract +
 * migrations can take minutes; the panel shows «در حال نصب» meanwhile).
 */
class InstallPackageJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(
        public string $slug,
        public ?string $licenseKey = null,
        public ?int $adminId = null,
        public ?int $purchaseId = null,
        public ?string $downloadToken = null,
        public ?string $knownExpiresAt = null,
    ) {
        $this->onConnection((string) config('packages.queue.connection', 'database'));
        $this->onQueue((string) config('packages.queue.queue', 'default'));
    }

    public function handle(PackageInstallerService $installer): void
    {
        Log::info('InstallPackageJob started', ['slug' => $this->slug]);

        $installed = $installer->install(
            $this->slug,
            $this->licenseKey,
            $this->adminId,
            $this->downloadToken,
            $this->knownExpiresAt,
            $this->purchaseId,
        );

        // keep the purchase ledger traceable
        if ($this->purchaseId) {
            PackagePurchase::query()->find($this->purchaseId)?->update([
                'status' => PackagePurchase::STATUS_PAID,
            ]);
        }

        Log::info('InstallPackageJob finished', ['slug' => $this->slug, 'version' => $installed->version]);
    }

    public function failed(Throwable $e): void
    {
        Log::error('InstallPackageJob FAILED', ['slug' => $this->slug, 'error' => $e->getMessage()]);
    }
}
