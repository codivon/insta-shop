<?php

namespace App\Livewire\Customer;

use App\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/**
 * جزیرهٔ شبکهٔ دسته‌بندی‌ها (بخش‌های درختی + نتایج جستجو) — فرزند Lazy جدا
 * صفحهٔ دسته‌بندی‌ها (v0.42.0، الگوی Seller\HomeStats).
 *
 * PERF — THE fix this island exists for: the old monolith re-hydrated the
 * WHOLE 1116-node category tree into Eloquent models on EVERY debounced
 * keystroke (roots + children eager, per-child image fallback) just to
 * render the sections that search results were about to hide. The shaped
 * tree is now cached for 300s as PLAIN ARRAYS (config/cache.php
 * serializable_classes = false → no Eloquent models may cross a cache
 * round-trip), so a keystroke costs: 1 cache read + the live results query.
 * Structural edits stay honest through Category::booted()'s subtree flush
 * being the structural source of truth; a pure rename/image change lingers
 * ≤ 5 minutes — accepted reference-data staleness (same contract as the
 * home page's top-categories cache).
 *
 * `search` arrives reactively from the CategoriesPage parent's sticky input;
 * results + resultsTotal stay LIVE queries (bounded: RESULT_LIMIT rows).
 * Guest-safe: public page, no auth guard anywhere.
 */
#[Lazy]
class CategoriesGrid extends Component
{
    /** The flat search view shows at most this many matches. */
    private const RESULT_LIMIT = 30;

    /** 300s plain-array cache of the shaped tree (roots + direct children). */
    private const TREE_CACHE_KEY = 'customer:categories:tree';

    /** Free-text filter streamed reactively from the parent's sticky search box.
     *  Nullable: reactive re-hydration can pass NULL for a missing prop
     *  (a typed `string` would TypeError) — normalized to '' where read. */
    #[Reactive]
    public ?string $search = '';

    public function placeholder(array $params = [])
    {
        return view('livewire.partials.customer-categories-grid-skeleton');
    }

    /**
     * Roots with their direct children (images resolved, fallback = root
     * image) — cached as PLAIN ARRAYS; the blade consumes array shapes.
     */
    public function getSectionsProperty(): array
    {
        return Cache::remember(self::TREE_CACHE_KEY, 300, function () {
            return Category::query()
                ->roots()
                ->with(['children:id,parent_id,name,image,sort'])
                ->get(['id', 'name', 'image'])
                ->map(function (Category $root) {
                    return [
                        'id' => $root->id,
                        'name' => $root->name,
                        'image' => (string) $root->image,
                        // 2 of 1116 nodes ship without an image — fall back to the parent's
                        'children' => $root->children
                            ->map(fn (Category $child) => [
                                'id' => $child->id,
                                'name' => $child->name,
                                'image' => (string) ($child->image ?: $root->image),
                            ])
                            ->all(),
                    ];
                })
                ->all();
        });
    }

    /** Name matches from the whole tree, most relevant first (live query — models: the blade uses pathLabel()/imageOrParentUrl()). */
    public function getResultsProperty(): Collection
    {
        $needle = trim((string) ($this->search ?? ''));

        if ($needle === '') {
            return collect();
        }

        $rows = Category::query()
            ->where('name', 'like', '%'.$needle.'%')
            ->with('parent.parent.parent.parent') // pathLabel()/imageOrParentUrl() stay in-memory
            ->limit(self::RESULT_LIMIT)
            ->get(['id', 'parent_id', 'name', 'image']);

        // Names that START with the query first, then shorter names, then by id.
        return $rows->sort(function (Category $a, Category $b) use ($needle) {
            $aKey = [(int) ! str_starts_with($a->name, $needle), mb_strlen($a->name), $a->id];
            $bKey = [(int) ! str_starts_with($b->name, $needle), mb_strlen($b->name), $b->id];

            return $aKey <=> $bKey;
        })->values();
    }

    /** Total matches — may exceed the displayed RESULT_LIMIT. */
    public function getResultsTotalProperty(): int
    {
        $needle = trim((string) ($this->search ?? ''));

        return $needle === '' ? 0 : Category::query()->where('name', 'like', '%'.$needle.'%')->count();
    }

    public function render()
    {
        return view('livewire.customer.categories-grid', [
            'sections' => $this->sections,
            'results' => $this->results,
            'resultsTotal' => $this->resultsTotal,
        ]);
    }
}
