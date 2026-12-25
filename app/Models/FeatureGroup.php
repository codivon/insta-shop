<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Feature group (v0.57.0) — one card of the public /features page
 * («همهٔ امکانات مالونا»). The v0.56.0 page was a hardcoded Blade array;
 * the owner asked for full admin control («بتونیم امکانات جدید را وارد یا
 * ویرایش یا حذف کنیم یا وضعیت نمایش را تغییر دهیم») so the catalog moved
 * into feature_groups + feature_items, managed from /admin/features.
 *
 * is_active=false hides the WHOLE group (and its items) from the public
 * page without deleting anything — the owner can re-show it any time.
 */
#[Fillable(['icon', 'title', 'desc', 'sort_order', 'is_active'])]
class FeatureGroup extends Model
{
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(FeatureItem::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /** All ACTIVE items regardless of the group's own state (admin counts). */
    public function allItems(): HasMany
    {
        return $this->hasMany(FeatureItem::class);
    }

    /** Public page payload: active groups, active items only, stable order. */
    public static function publicGroups(): Collection
    {
        $groups = static::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($groups->isEmpty()) {
            return collect();
        }

        $items = FeatureItem::query()
            ->whereIn('feature_group_id', $groups->pluck('id'))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('feature_group_id');

        return $groups->map(fn (FeatureGroup $g) => [
            'icon' => (string) $g->icon,
            'title' => (string) $g->title,
            'desc' => $g->desc,
            'items' => $items->get($g->id, collect())
                ->map(fn (FeatureItem $i) => [(string) $i->title, (string) ($i->hint ?? '')])
                ->values()
                ->all(),
        ])->reject(fn (array $g) => $g['items'] === [])->values();
    }
}
