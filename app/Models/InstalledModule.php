<?php

namespace App\Models;

use App\Support\JDate;
use Illuminate\Database\Eloquent\Model;

/**
 * v0.34.0 — an installed marketplace package (one row per slug; the code
 * itself lives in Modules/<name>/). Status machine:
 * updating → installed | failed.
 */
class InstalledModule extends Model
{
    public const STATUS_INSTALLED = 'installed';

    public const STATUS_UPDATING = 'updating';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'slug', 'name', 'version', 'license_key', 'license_expires_at',
        'last_verified_at', 'installed_at', 'updated_at_app',
        'is_active', 'status', 'last_error',
    ];

    protected $casts = [
        'license_expires_at' => 'datetime',
        'last_verified_at' => 'datetime',
        'installed_at' => 'datetime',
        'updated_at_app' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function cache()
    {
        return $this->belongsTo(PackageCache::class, 'slug', 'slug');
    }

    public function logs()
    {
        return $this->hasMany(ModuleInstallLog::class, 'module_slug', 'slug');
    }

    public function isExpired(): bool
    {
        return $this->license_expires_at !== null && $this->license_expires_at->isPast();
    }

    /** Persian label of the license validity for the panel UI. */
    public function licenseLabel(): string
    {
        if ($this->license_expires_at === null) {
            return 'نامحدود';
        }

        return $this->isExpired()
            ? 'منقضی — '.JDate::date($this->license_expires_at)
            : 'تا '.JDate::date($this->license_expires_at);
    }

    public function isUpdatable(): bool
    {
        return $this->cache !== null
            && version_compare((string) $this->cache->latest_version, (string) $this->version, '>');
    }

    public function markAsUpdating(): void
    {
        $this->update(['status' => self::STATUS_UPDATING, 'last_error' => null]);
    }

    public function markAsInstalled(string $version): void
    {
        $this->update([
            'version' => $version,
            'status' => self::STATUS_INSTALLED,
            'updated_at_app' => now(),
            'last_error' => null,
        ]);
    }

    public function markAsFailed(string $error): void
    {
        $this->update(['status' => self::STATUS_FAILED, 'last_error' => $error]);
    }

    /**
     * «در حال نصب» record — created the moment an install is requested so
     * the UI can show progress immediately (name NOT NULL: derived from
     * slug until the real module name lands after extraction).
     */
    public static function markPending(string $slug, ?string $name = null, ?string $version = null, ?string $licenseKey = null): self
    {
        $module = static::firstOrNew(['slug' => $slug]);

        $module->status = self::STATUS_UPDATING;
        $module->is_active = false;
        $module->last_error = null;

        if (filled($name)) {
            $module->name = $name;
        }

        if ($licenseKey !== null) {
            $module->license_key = $licenseKey;
        }

        if (empty($module->name)) {
            $module->name = static::deriveNameFromSlug($slug);
        }

        if ($version !== null) {
            $module->version = $version;
        } elseif (! $module->exists && empty($module->version)) {
            $module->version = '0.0.0';
        }

        if (empty($module->installed_at)) {
            $module->installed_at = now();
        }

        $module->save();

        return $module;
    }

    /** slug → StudlyCase folder name guess (corrected after extraction). */
    public static function deriveNameFromSlug(string $slug): string
    {
        return str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $slug)));
    }

    /** Display title: cached marketplace name wins, folder name falls back. */
    public function displayName(): string
    {
        return (string) (PackageCache::query()->where('slug', $this->slug)->value('name') ?? $this->name);
    }
}
