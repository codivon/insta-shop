<?php

namespace App\Livewire\Customer;

use App\Models\Category;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * صفحهٔ یک دسته‌بندی — پوستهٔ ثابت لحظه‌ای (v0.42.0، الگوی Seller\Home).
 *
 * The page paints instantly with the static chrome only — sticky header
 * (title + path label + search box shell), the breadcrumb trail and the
 * child-category image cards. Two #[Lazy] islands stream the product data
 * with their own same-height skeletons:
 *
 *   customer.category-show-showcases → «پرفروش‌ترین‌ها» / «جدیدترین‌ها»
 *   customer.category-show-feed      → branch feed / search results
 *
 * WHY search stays on THIS parent: the input is sticky chrome painted with
 * the page HTML; each keystroke re-renders only this 2-cheap-query blade
 * (children + trail — both are tiny indexed fetches) and streams the term
 * into BOTH islands via #[Reactive] props. The feed island switches to its
 * results view and the showcases island renders an empty root (the old
 * skip-while-searching behavior — zero queries) inside the SAME round-trip.
 *
 * The product queries (bestSellers / newest / feed / total / favorites)
 * all live in the islands now — this parent runs NO product queries at
 * all. Category::subtreeIds() stays cached in the Category model (1h,
 * structural-flush guarded) and each island keeps its own static
 * per-request memo of the id list.
 */
#[Layout('layouts.customer-slot')]
class CategoryShowPage extends Component
{
    public Category $category;

    /** In-branch product search («جستجو در این دسته‌بندی») — streamed reactively into the islands. */
    public string $search = '';

    public function mount(Category $category): void
    {
        $this->category = $category;
    }

    /** Direct children as image cards (image fallback = this category's). */
    public function getChildrenProperty(): Collection
    {
        return $this->category->children()
            ->get(['id', 'parent_id', 'name', 'image'])
            ->each(fn (Category $child) => $child->image = $child->image ?: $this->category->image);
    }

    /**
     * Ancestors root → … → this category (breadcrumb trail).
     *
     * FIX A11 — the parent chain arrives in ONE query (parent + grandparent;
     * the platform tree is 3 levels deep, so the old walk paid a SELECT per
     * level for 88% of nodes). The wired relations also keep the header's
     * `$category->pathLabel()` (which walks the same chain) query-free.
     * Deeper chains (not producible by the admin UI) keep walking lazily.
     */
    public function getTrailProperty(): Collection
    {
        $trail = collect([$this->category]);

        $this->loadAncestorChain();

        $node = $this->category->parent;

        while ($node !== null) {
            $trail->prepend($node);
            $node = $node->parent; // relations are in memory (≤ 3 levels); beyond that this lazily resumes per level
        }

        return $trail;
    }

    /** Wire parent + grandparent relations from ONE query (no-op for roots). */
    private function loadAncestorChain(): void
    {
        if ($this->category->parent_id === null) {
            return;
        }

        $ancestors = Category::query()
            ->where('id', $this->category->parent_id)
            ->orWhere('id', fn ($q) => $q
                ->select('parent_id')
                ->from('categories')
                ->where('id', $this->category->parent_id))
            ->get()
            ->keyBy('id');

        $node = $this->category;

        while (($parent = $ancestors->get((int) $node->parent_id)) !== null) {
            $node->setRelation('parent', $parent);
            $node = $parent;
        }
    }

    public function render()
    {
        return view('livewire.customer.category-show-page', [
            'children' => $this->children,
            'trail' => $this->trail,
        ])->title($this->category->name);
    }
}
