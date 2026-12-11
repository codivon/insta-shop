<?php

namespace App\Support;

use App\Models\Category;
use Illuminate\Support\Facades\Cache;

/**
 * Whole platform category tree as compact nested JSON for the Basalam-style
 * client-side pickers ({i: id, n: name, c: children}).
 *
 * PERF: the ~1,116-node rebuild (SELECT of every category + recursive
 * grouping + json_encode) used to run on EVERY Livewire action of the
 * product / discount forms. It is built once here, cached forever and
 * invalidated wherever the admin mutates the tree (CategoriesPage) or the
 * seeder refreshes it. The JSON is rendered ONCE into the layout
 * (<script type="application/json" id="ip-cat-tree">) — outside the
 * Livewire root — so it never rides along in component diffs.
 */
class CategoryTree
{
    /** Cache key of the picker JSON — bump the version suffix on shape changes. */
    public const CACHE_KEY = 'ip:cat-tree:v1';

    /** Exact same JSON the old per-component builders produced. */
    public static function json(): string
    {
        return (string) Cache::rememberForever(self::CACHE_KEY, function (): string {
            $nodes = Category::query()
                ->orderBy('sort')
                ->orderBy('id')
                ->get(['id', 'parent_id', 'name']);

            $byParent = $nodes->groupBy(fn ($node) => $node->parent_id === null ? 0 : (int) $node->parent_id);

            $build = function (int $parentId) use (&$build, $byParent): array {
                return $byParent
                    ->get($parentId, collect())
                    ->map(fn ($node) => [
                        'i' => (int) $node->id,
                        'n' => $node->name,
                        'c' => $build((int) $node->id),
                    ])
                    ->values()
                    ->all();
            };

            return (string) json_encode($build(0), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        });
    }

    /** Drop the cached tree — call after any category save/delete/reorder. */
    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
