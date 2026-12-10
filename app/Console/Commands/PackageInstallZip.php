<?php

namespace App\Console\Commands;

use App\Services\PackageInstallerService;
use App\Support\PackageModules;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

/**
 * v0.34.0 — Developer tool: install a package from a local ZIP file with
 * the same pipeline as marketplace installs (extract → register →
 * migrations → activate). Handy when shipping a package manually.
 *
 *   php artisan packages:install-zip /path/to/Package.zip
 */
class PackageInstallZip extends Command
{
    protected $signature = 'packages:install-zip {path : Path to the package ZIP file} {--slug= : Marketplace slug (defaults to the ZIP folder name)}';

    protected $description = 'نصب پکیج از فایل ZIP محلی (همان خط لولهٔ نصب بازار)';

    public function handle(): int
    {
        $path = (string) $this->argument('path');
        $fullPath = str_starts_with($path, '/') ? $path : base_path($path);

        if (! is_file($fullPath)) {
            $this->error('فایل ZIP یافت نشد: '.$fullPath);

            return self::FAILURE;
        }

        $slug = trim((string) ($this->option('slug') ?: ''));

        if ($slug === '') {
            try {
                $slug = Str::slug((string) (PackageModules::detectModuleNameFromZip($fullPath)['name'] ?? ''), '-');
            } catch (Throwable) {
                $slug = '';
            }
        }

        if ($slug === '') {
            $this->error('نام پکیج از module.json خوانده نشد — با گزینهٔ --slug نام را مشخص کنید.');

            return self::FAILURE;
        }

        try {
            $installed = app(PackageInstallerService::class)->installFromZip($fullPath, $slug, null);
        } catch (Throwable $e) {
            $this->error('نصب ناموفق بود: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('پکیج نصب شد: '.$installed->name.' — نسخه '.$installed->version);
        $this->line('وضعیت: '.$installed->status.' | فعال: '.($installed->is_active ? 'بله' : 'خیر'));

        return self::SUCCESS;
    }
}
