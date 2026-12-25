<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * GrowthEvent (v0.53.0) — one funnel row. Write-once analytics; the admin
 * dashboard (admin/growth) aggregates these into the acquisition funnel.
 */
class GrowthEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['event', 'seller_id', 'visitor_token', 'meta', 'created_at'];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
