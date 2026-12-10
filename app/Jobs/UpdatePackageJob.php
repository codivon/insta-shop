<?php

namespace App\Jobs;

use App\Services\PackageInstallerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * v0.34.0 — async update of an installed marketplace package.
 */
class UpdatePackageJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(
        public string $slug,
        public ?int $adminId = null,
    ) {
        $this->onConnection((string) config('packages.queue.connection', 'database'));
        $this->onQueue((string) config('packages.queue.queue', 'default'));
    }

    public function handle(PackageInstallerService $installer): void
    {
        Log::info('UpdatePackageJob started', ['slug' => $this->slug]);

        $installer->update($this->slug, $this->adminId);
    }

    public function failed(Throwable $e): void
    {
        Log::error('UpdatePackageJob FAILED', ['slug' => $this->slug, 'error' => $e->getMessage()]);
    }
}
