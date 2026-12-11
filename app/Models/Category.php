<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

/**
 * Platform-wide, admin-managed category tree (Basalam-style).
 * Sellers cannot create/edit/delete categories — they only pick one
 * for each product. Level 1 rows (parent_id = null) are the main
 * categories; deeper rows are sub-categories.
 */
#[Fillable(['parent_id', 'name', 'slug', 'image', 'basalam_id', 'sort'])]
class Category extends Model
{
    /**
     * Cache key of one category's subtree id list (FIX A2):
     * ip:cat:subtree:{id} → [id, …ids of every descendant]. Plain int
     * arrays only — this project's cache store forbids unserializing
     * objects (config/cache.php serializable_classes = false).
     */
    public const SUBTREE_CACHE_KEY = 'ip:cat:subtree:';

    protected function casts(): array
    {
        return [
            'sort' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // FIX A2 — keep the cached subtree id lists honest. Every admin
        // mutation flows through Eloquent save/create/delete (CategoriesPage:
        // add → create, rename → update, delete → delete, drag & drop →
        // save), so centralizing the flush here covers all of them without
        // touching the callers. Only STRUCTURAL changes touch subtree ids:
        // a create (its node joins the ancestors' subtrees), a re-parent
        // (leaves the old chain, joins the new one) and a delete. A pure
        // rename (name/slug/image) or a sibling re-sort never changes any
        // subtree id set, so those skip the flush (normalizeSiblings() even
        // uses saveQuietly, which fires no events — harmless by design).
        static::saved(function (self $category) {
            if ($category->wasRecentlyCreated || $category->wasChanged('parent_id')) {
                self::flushSubtreeCacheAround($category);
            }
        });

        static::deleted(function (self $category) {
            self::flushSubtreeCacheAround($category);
        });
    }

    /** Forget this node's subtree key + every ancestor chain (old parent's chain too after a re-parent). */
    protected static function flushSubtreeCacheAround(self $category): void
    {
        Cache::forget(self::SUBTREE_CACHE_KEY.$category->id);

        self::flushSubtreeCacheChain($category->parent_id);

        if ($category->wasChanged('parent_id')) {
            self::flushSubtreeCacheChain($category->getOriginal('parent_id'));
        }
    }

    /** Walk a parent chain up, forgetting each ancestor's subtree key (guard against cycles). */
    private static function flushSubtreeCacheChain(?int $fromId): void
    {
        $id = $fromId;
        $seen = [];

        while ($id !== null && ! isset($seen[$id])) {
            $seen[$id] = true;

            Cache::forget(self::SUBTREE_CACHE_KEY.$id);

            $id = self::query()->whereKey($id)->value('parent_id');
        }
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** Direct children, sort-order preserved. */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort')->orderBy('id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** Scope: top-level (main) categories. */
    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('parent_id')->orderBy('sort')->orderBy('id');
    }

    /**
     * Full subtree ids of the given category (itself included).
     * FIX A2 — cached for an hour: the per-level BFS used to run one
     * SELECT per tree level on EVERY call (CategoryShowPage alone called
     * it 4× per render). Invalidated from booted() on every structural
     * mutation (create / re-parent / delete).
     */
    public static function subtreeIds(int $id): array
    {
        return Cache::remember(self::SUBTREE_CACHE_KEY.$id, 3600, function () use ($id) {
            $ids = [$id];
            $frontier = [$id];

            while ($frontier !== []) {
                $next = self::query()->whereIn('parent_id', $frontier)->pluck('id')->all();

                foreach ($next as $nid) {
                    $ids[] = (int) $nid;
                }

                $frontier = array_map(intval(...), $next);
            }

            return array_values(array_unique($ids));
        });
    }

    /** Display image: own image, else nearest ancestor image. */
    public function imageOrParentUrl(): string
    {
        $node = $this;

        while ($node !== null) {
            if (filled($node->image)) {
                return (string) $node->image;
            }

            $node = $node->parent;
        }

        return '';
    }

    /** «خانه و آشپزخانه › سرویس غذاخوری» — breadcrumbs without links. */
    public function pathLabel(): string
    {
        $parts = [$this->name];
        $node = $this->parent;

        while ($node !== null) {
            array_unshift($parts, $node->name);
            $node = $node->parent;
        }

        return implode(' › ', $parts);
    }
}
