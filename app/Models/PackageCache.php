<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * v0.34.0 — local cache of one marketplace catalog entry (refreshed on
 * every market page load within the TTL, so the market still renders when
 * the marketplace server is unreachable).
 */
class PackageCache extends Model
{
    protected $table = 'packages_cache';

    protected $fillable = [
        'slug', 'name', 'description', 'latest_version', 'author',
        'category', 'thumbnail', 'price', 'is_free', 'meta',
        'versions', 'fetched_at',
    ];

    protected $casts = [
        'meta' => 'array',
        'versions' => 'array',
        'is_free' => 'boolean',
        'price' => 'integer',
        'fetched_at' => 'datetime',
    ];

    public function installedModule()
    {
        return $this->hasOne(InstalledModule::class, 'slug', 'slug');
    }

    public function isInstalled(): bool
    {
        return InstalledModule::query()->where('slug', $this->slug)->exists();
    }

    public function hasUpdate(): bool
    {
        $installed = InstalledModule::query()->where('slug', $this->slug)->first();

        return $installed !== null && version_compare((string) $this->latest_version, (string) $installed->version, '>');
    }
}
