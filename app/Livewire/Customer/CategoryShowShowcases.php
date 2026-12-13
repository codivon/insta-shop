<?php

namespace App\Livewire\Customer;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Favorite;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/**
 * جزیرهٔ «پرفروش‌ترین‌ها» / «جدیدترین‌ها» صفحهٔ دسته‌بندی — فرزند Lazy جدا
 * (v0.42.0، الگوی Seller\HomeStats).
 *
 * Skip-while-searching (preserved from the monolith): while a search term
 * streams in reactively, render() returns an EMPTY root without running a
 * single query — the results grid is the feed island's job. When the term
 * clears, the island re-renders in the same round-trip with no skeleton
 * flash (it never unmounts).
 *
 * PERF — COUNT-free gating: the old page computed a full branch COUNT per
 * render just to decide `total > 8` (showcases vs small-branch) and
 * `total > 0`. bestSellers now fetches SHOWCASE_SIZE+1 probe rows and the
 * mode derives from the row count; the exact branch total is only computed
 * when the small-branch header actually displays it (a cheap query by
 * definition — the branch holds ≤ SHOWCASE_SIZE products there).
 *
 * PERF — the `newest` showcase drops the paid_sales withSum correlated
 * subquery: ordering by id needs no aggregate; only bestSellers (ordered
 * by paid_sales + the «پرفروش» badge) still carries it.
 *
 * Guest-safe (category pages are PUBLIC): hearts render from favoriteIds
 * ([] for guests) and toggleFavorite() no-ops without a customer.
 */
#[Lazy]
class CategoryShowShowcases extends Component
{
    /** Showcases are pointless until they beat one full page of the feed. */
    public const SHOWCASE_SIZE = 8;

    public Category $category;

    /** Reactive search term from the parent header — non-empty ⇒ render an empty root (skip).
     *  Nullable: reactive re-hydration can pass NULL for a missing prop
     *  (a typed `string` would TypeError) — filled(null) reads as false. */
    #[Reactive]
    public ?string $search = '';

    /**
     * Per-request memo of Category::subtreeIds() — STATIC like the original
     * CategoryShowPage::$subtreeIdsMemo (one process = one request here, so
     * it never leaks; each island memoizes its OWN copy — statics do NOT
     * share across island sub-requests). Keyed by category id for safety.
     */
    private static array $subtreeIdsMemo = [];

    public function mount(Category $category): void
    {
        $this->category = $category;
    }

    public function placeholder(array $params = [])
    {
        return view('livewire.partials.customer-category-show-showcases-skeleton');
    }

    /** Toggle the heart on a showcase card. */
    public function toggleFavorite(int $productId): void
    {
        /** @var Customer|null $customer */
        $customer = auth('customer')->user();

        if (! $customer) {
            return;
        }

        $this->persistFavorite($customer->id, $productId);

        /*
         * The same product usually appears in BOTH islands (newest showcase
         * rows ARE the first feed rows). The heart tap re-renders THIS
         * island via the action; the sibling feed island listens to this
         * global event and re-syncs its own hearts.
         */
        $this->dispatch('favorite-toggled', productId: $productId);
    }

    /** The sibling feed island toggled a heart → re-render so our cards match. */
    #[On('favorite-toggled')]
    public function onFavoriteToggled(): void {}

    // ── Computed data ────────────────────────────────────────────────

    /**
     * Top sellers of the branch: paid-order quantity, newest tiebreak —
     * fetched as SHOWCASE_SIZE+1 PROBE rows so the branch mode (showcases
     * vs small-branch vs empty) derives without a full COUNT.
     */
    public function getBestSellersProperty(): Collection
    {
        return $this->feedQuery()
            ->orderByDesc('paid_sales')
            ->orderByDesc('id')
            ->limit(self::SHOWCASE_SIZE + 1)
            ->get();
    }

    /**
     * Freshest products of the branch — NO paid_sales withSum (the
     * correlated subquery was pure waste for an id-ordered list; only
     * bestSellers orders/aggregates by paid sales).
     */
    public function getNewestProperty(): Collection
    {
        return $this->productQuery()
            ->with(['mainImage', 'category', 'shop.seller:id,instagram_username'])
            ->orderByDesc('id')
            ->limit(self::SHOWCASE_SIZE)
            ->get();
    }

    /** Exact branch total — only consumed by the small-branch header count. */
    public function getTotalProperty(): int
    {
        return (clone $this->productQuery())->count();
    }

    public function getFavoriteIdsProperty(): array
    {
        /** @var Customer|null $customer */
        $customer = auth('customer')->user();

        return $customer ? $customer->favoriteProductIds() : [];
    }

    /** True while the visitor is filtering the branch by a search term. */
    public function getSearchingProperty(): bool
    {
        return filled($this->search);
    }

    public function render()
    {
        if ($this->searching) {
            // Skip-while-searching (as before): the showcases make no sense
            // under a product-name filter. Empty root keeps the single-root
            // morph contract; the feed island owns the results view.
            return view('livewire.customer.category-show-showcases', [
                'mode' => 'idle',
                'bestSellers' => collect(),
                'newest' => collect(),
                'total' => 0,
                'favoriteIds' => $this->favoriteIds,
            ]);
        }

        $bestSellers = $this->bestSellers; // probe fetch (SHOWCASE_SIZE + 1 rows)
        $bigBranch = $bestSellers->count() > self::SHOWCASE_SIZE;

        if ($bigBranch) {
            return view('livewire.customer.category-show-showcases', [
                'mode' => 'showcases',
                'bestSellers' => $bestSellers->take(self::SHOWCASE_SIZE)->values(),
                'newest' => $this->newest,
                'total' => 0,
                'favoriteIds' => $this->favoriteIds,
            ]);
        }

        if ($bestSellers->isNotEmpty()) {
            // Small branch (≤ SHOWCASE_SIZE products): the old
            // `@elseif ($total > 0)` view — one sales-ordered section with
            // the exact branch count in the header (the ONLY place a COUNT
            // runs on this island, and a small branch makes it cheap).
            return view('livewire.customer.category-show-showcases', [
                'mode' => 'small',
                'bestSellers' => $bestSellers,
                'newest' => collect(),
                'total' => $this->total,
                'favoriteIds' => $this->favoriteIds,
            ]);
        }

        // Empty branch: the «هنوز محصولی…» empty state is rendered by the
        // feed island (same position as the monolith's @else branch).
        return view('livewire.customer.category-show-showcases', [
            'mode' => 'idle',
            'bestSellers' => collect(),
            'newest' => collect(),
            'total' => 0,
            'favoriteIds' => $this->favoriteIds,
        ]);
    }

    // ── Helpers ──────────────────────────────────────────────────────

    private function persistFavorite(int $customerId, int $productId): void
    {
        $existing = Favorite::query()
            ->where('customer_id', $customerId)
            ->where('product_id', $productId)
            ->first();

        if ($existing) {
            $existing->delete();

            return;
        }

        Favorite::query()->firstOrCreate([
            'customer_id' => $customerId,
            'product_id' => $productId,
        ]);
    }

    /** Published products of public shops inside this branch (incl. self). */
    private function productQuery(): Builder
    {
        return Product::query()
            ->where('status', 'published')
            ->whereHas('shop', fn ($q) => $q->publiclyVisible())
            ->whereIn('category_id', $this->subtreeCategoryIds());
    }

    /**
     * productQuery + the eager loads and the paid-sales sum the showcase
     * cards need. Alias must be exactly `paid_sales`: MySQL resolves
     * ORDER BY/backtick identifiers strictly against it (sqlite would
     * silently treat a mismatched "paid_sales" as a constant string and
     * skip the sort).
     */
    private function feedQuery(): Builder
    {
        return $this->productQuery()
            ->with(['mainImage', 'category', 'shop.seller:id,instagram_username'])
            ->withSum(['orderItems as paid_sales' => fn ($q) => $q->whereHas('order', fn ($w) => $w->where('status', 'paid'))], 'quantity');
    }

    /** The branch's subtree id list, computed once per request (FIX A2 pattern kept). */
    private function subtreeCategoryIds(): array
    {
        $categoryId = $this->category->id;

        return self::$subtreeIdsMemo[$categoryId] ??= Category::subtreeIds($categoryId);
    }
}
