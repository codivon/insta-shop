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
 * جزیرهٔ فید محصولات صفحهٔ دسته‌بندی (همهٔ محصولات / نتایج جستجو + اسکرول
 * بی‌نهایت + علاقه‌مندی) — فرزند Lazy جدا (v0.42.0، الگوی Seller\HomeStats).
 *
 * TWO views of ONE island, switched by the reactively-streamed search term:
 *   • searching  → «نتایج جستجو» + branch-matching grid (was the @if
 *                  (filled($search)) branch of the monolith)
 *   • idle       → «همهٔ محصولات» grid when the branch holds > SHOWCASE_SIZE
 *                  products, NOTHING when 1..8 (the showcases island already
 *                  showed them all), or the «هنوز محصولی…» empty state
 *   Both views keep their own sentinel + the empty states in the exact
 *   position the monolith rendered them, so the page looks identical.
 *
 * PERF — probe pagination: the old feed derived hasMore from
 * `(clone productQuery())->count()` — a full branch COUNT on every render
 * AND every loadMore. The fetch now pulls perPage+1 rows and derives
 * hasMore from the row count. The exact branch total still displays in the
 * section headers («X محصول») — but only when a header actually renders:
 * the branch feed header (big branch) and the results header (searching).
 * The 1..8-products and idle views run NO COUNT at all.
 *
 * Guest-safe (category pages are PUBLIC): favoriteIds resolves through
 * `auth('customer')->user()?->…` (never a redirect); hearts are inert for
 * guests. Heart toggles from the sibling showcases island arrive as the
 * `favorite-toggled` event and re-sync our cards.
 */
#[Lazy]
class CategoryShowFeed extends Component
{
    /** Small branches (≤ SHOWCASE_SIZE products) never render a feed section — the showcases island covers them. */
    public const SHOWCASE_SIZE = 8;

    public Category $category;

    /** Reactive search term from the parent header — switches results/idle views.
     *  Nullable: reactive re-hydration can pass NULL for a missing prop
     *  (a typed `string` would TypeError) — normalized to '' where read. */
    #[Reactive]
    public ?string $search = '';

    /** Lazy load (infinite scroll) */
    public int $perPage = 8;

    public bool $hasMore = true;

    private int $lastLoadAt = 0;

    /**
     * Per-request memo of Category::subtreeIds() — STATIC like the original
     * CategoryShowPage::$subtreeIdsMemo (each island memoizes its OWN copy).
     */
    private static array $subtreeIdsMemo = [];

    public function mount(Category $category): void
    {
        $this->category = $category;
    }

    public function placeholder(array $params = [])
    {
        return view('livewire.partials.customer-category-show-feed-skeleton');
    }

    /** A new search term → back to the first page of the feed. */
    public function updating(string $property): void
    {
        if ($property === 'search') {
            $this->perPage = self::SHOWCASE_SIZE;
            $this->hasMore = true;
        }
    }

    #[On('categories-load-more')]
    public function loadMore(): void
    {
        $now = (int) (microtime(true) * 1000);

        if ($now - $this->lastLoadAt < 500) {
            return;
        }

        $this->lastLoadAt = $now;
        $this->perPage += 8;
    }

    /** Toggle the heart on a product card. */
    public function toggleFavorite(int $productId): void
    {
        /** @var Customer|null $customer */
        $customer = auth('customer')->user();

        if (! $customer) {
            return;
        }

        $existing = Favorite::query()
            ->where('customer_id', $customer->id)
            ->where('product_id', $productId)
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            Favorite::query()->firstOrCreate([
                'customer_id' => $customer->id,
                'product_id' => $productId,
            ]);
        }

        /*
         * The newest showcase rows ARE the first feed rows — the sibling
         * showcases island listens to this global event and re-syncs its
         * own hearts (Livewire dispatches are a global bus across islands).
         */
        $this->dispatch('favorite-toggled', productId: $productId);
    }

    /** The sibling showcases island toggled a heart → re-render so our cards match. */
    #[On('favorite-toggled')]
    public function onFavoriteToggled(): void {}

    // ── Computed data ────────────────────────────────────────────────

    /** Exact branch total (header count, results header, empty-state gates). */
    public function getTotalProperty(): int
    {
        return (clone $this->productQuery())->count();
    }

    /**
     * The feed — PROBE pagination: fetch perPage+1 rows, derive hasMore
     * from the row count (was: `(clone productQuery())->count()` per
     * render). The heavy withSum correlated subquery now scans at most
     * perPage+1 rows instead of riding alongside a full-table COUNT.
     */
    public function getProductsProperty(): Collection
    {
        $limit = min(max($this->perPage, 1), 60);

        $rows = $this->feedQuery()
            ->orderByDesc('id')
            ->limit($limit + 1) // probe row — hasMore without a full COUNT
            ->get();

        $this->hasMore = $rows->count() > $limit;

        return $rows->take($limit)->values();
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
        // The probe fetch decides the view mode — a full COUNT is only paid
        // for when a header that displays the total actually renders.
        $products = $this->products; // probe fetch (perPage + 1 rows)

        if ($this->searching) {
            return view('livewire.customer.category-show-feed', [
                'mode' => 'results',
                'products' => $products,
                'total' => $this->total,
                'hasMore' => $this->hasMore,
                'favoriteIds' => $this->favoriteIds,
            ]);
        }

        if ($products->isEmpty()) {
            // Empty branch: the monolith's final @else state.
            return view('livewire.customer.category-show-feed', [
                'mode' => 'empty',
                'products' => $products,
                'total' => 0,
                'hasMore' => false,
                'favoriteIds' => $this->favoriteIds,
            ]);
        }

        if ($products->count() > self::SHOWCASE_SIZE || $this->hasMore) {
            // Branch feed — same gate as the monolith's `@elseif ($total > 8)`:
            // while perPage == SHOWCASE_SIZE the probe answers total>8 for us
            // (hasMore ⇔ 9 rows came back); after loadMore() perPage only
            // grows and a loaded page of >8 rows keeps the mode sticky.
            return view('livewire.customer.category-show-feed', [
                'mode' => 'feed',
                'products' => $products,
                'total' => $this->total,
                'hasMore' => $this->hasMore,
                'favoriteIds' => $this->favoriteIds,
            ]);
        }

        // 1..8 products: the showcases island already rendered the whole
        // branch — render an empty root (no feed section, as before).
        return view('livewire.customer.category-show-feed', [
            'mode' => 'idle',
            'products' => $products,
            'total' => 0,
            'hasMore' => false,
            'favoriteIds' => $this->favoriteIds,
        ]);
    }

    // ── Helpers ──────────────────────────────────────────────────────

    /** Published products of public shops inside this branch (incl. self), filtered by the streamed search term. */
    private function productQuery(): Builder
    {
        $query = Product::query()
            ->where('status', 'published')
            ->whereHas('shop', fn ($q) => $q->publiclyVisible())
            ->whereIn('category_id', $this->subtreeCategoryIds());

        if (filled($this->search)) {
            $query->where('name', 'like', '%'.trim((string) ($this->search ?? '')).'%');
        }

        return $query;
    }

    /**
     * productQuery + the eager loads and the paid-sales sum every product
     * card needs. Alias must be exactly `paid_sales`: MySQL resolves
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
