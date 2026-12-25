<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One feature line (title + hint) of the /features catalog (v0.57.0) —
 * belongs to a FeatureGroup; toggling is_active hides the line from the
 * public page while the admin keeps it in /admin/features.
 */
#[Fillable(['feature_group_id', 'title', 'hint', 'sort_order', 'is_active'])]
class FeatureItem extends Model
{
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(FeatureGroup::class, 'feature_group_id');
    }
}
