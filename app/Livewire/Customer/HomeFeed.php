<?php

namespace App\Livewire\Customer;

use App\Models\Cart;
use App\Models\Customer;
use App\Models\Favorite;
use App\Models\Product;
use App\Models\ProductBump;
use App\Models\SellerSubscription;
use App\Models\Shop;
use App\Models\ShopBump;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/**
 * جزیرهٔ فید محصول صفحهٔ اصلی مشتری (جستجو + مرتب‌سازی + محصولات + اسکرول
 * بی‌نهایت + سبد خرید و علاقه‌مندی) — فرزند Lazy جدا (v0.42.0، الگوی
 * Seller\HomeStats).
 *
 * WHY this island exists: the monolith re-ran ~18-20 queries on EVERY
 * wire:click / debounced search keystroke / loadMore() because they all
 * re-rendered the whole page. Now:
 *   • `search` arrives as a #[Reactive] prop from the Home parent's sticky
 *     pill — each debounced keystroke is ONE bundled HTTP round-trip that
 *     re-renders ONLY this island (parent render is 0-query; the rings and
 *     showcase islands are never touched).
 *   • sort / loadMore / addToCart / toggleFavorite re-render only this
 *     island as well.
 *
 * PERF (probe pagination): the old render() ran productQuery()->count() —
 * a full COUNT(*) over the whole (possibly huge) branch on every render —
 * just to derive hasMore. The fetch now pulls perPage+1 rows and derives
 * hasMore from the row count; the header count intentionally shows the
 * LOADED count exactly like the monolith did ($products->count()).
 *
 * Boost logic is SELF-CONTAINED here (applyBoostOrdering + tier memo +
 * rotation seed + bumpProductIds rocket badge + shopBumpEnds badges for the
 * search-shop scroller): static memos do NOT share across island
 * sub-requests, so the display islands compute their own copies.
 *
 * Guest-safe (the home page is PUBLIC): favoriteIds resolves through
 * `auth('customer')->user()?->…` (never a redirect); addToCart keeps the
 * monolith's exact guest behavior — Cart::ensureForVisitor fills the
 * visitor's own cart, the login wall stands at checkout.
 */
#[Lazy]
class HomeFeed extends Component
{
    /** Search term streamed reactively from the Home parent's sticky pill (updatedSearch → feed re-render).
     *  Nullable: reactive re-hydration can pass NULL for a missing prop
     *  (a typed `string` would TypeError) — normalized to '' where read. */
    #[Reactive]
    public ?string $search = '';

    /** newest | popular | cheap | expensive */
    public string $sort = 'newest';

    /** Lazy load (infinite scroll) */
    public int $perPage = 6;

    public bool $hasMore = true;

    private int $lastLoadAt = 0;

    /**
     * B6 guard — the lazy island's mount params are FROZEN at page-render
     * time (they ride base64-encoded inside the placeholder's x-intersect
     * `__lazyLoad` payload). Any search typed before the island's lazy load
     * completes is therefore invisible to this mount, and — because a
     * pre-load island is excluded from the parent's request bundle
     * (`getDeepChildrenWithBindings` skips `isLazy && !hasBeenLazyLoaded`
     * children) — the first keystroke's reactive push never reaches a child
     * that wasn't loaded yet: the parent shows search chrome while this
     * feed stays unfiltered until the NEXT keystroke.
     *
     * So at (lazy) mount we announce what we were mounted with; the parent's
     * `@script` compares it against its CURRENT `$search` and `$refresh()`es
     * when they differ. The refresh bundles this island's `$commit` into the
     * same request, the parent renders FIRST (passing :search="$search" into
     * the child stub), and `BaseReactive::hydrate()` syncs the CURRENT value
     * through the normal #[Reactive] channel — i.e. the recovery path is the
     * same code path every ordinary keystroke uses. The one-shot dispatch +
     * value-equality check is the update-loop guard: mount() runs once per
     * island lifetime and a refresh never re-runs it.
     */
    public function mount(): void
    {
        $this->dispatch('ip-home-feed-ready', search: (string) ($this->search ?? ''));
    }

    /**
     * Per-request memo for boostTiersByShopId() — the feed is built twice
     * in some renders (render() + addToCart's lookup), each building a
     * productQuery(). STATIC like the original Home::$boostTiersMemo: a
     * plain instance property did NOT dedupe under Livewire 4's full-page
     * render, and one process serves one request here (php-fpm / php -S),
     * so it never leaks across requests. NOT shared with HomeShowcase —
     * each island memoizes its own.
     */
    private static ?array $boostTiersMemo = null;

    /** A new search/sort → back to the first page of the feed. */
    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'sort'], true)) {
            $this->perPage = 6;
            $this->hasMore = true;
        }
    }

    /** Triggered by the IntersectionObserver sentinel at the bottom of the grid. */
    #[On('home-load-more')]
    public function loadMore(): void
    {
        $now = (int) (microtime(true) * 1000);

        if ($now - $this->lastLoadAt < 500) {
            return;
        }

        $this->lastLoadAt = $now;
        $this->perPage += 6;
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

            return;
        }

        Favorite::query()->firstOrCreate([
            'customer_id' => $customer->id,
            'product_id' => $productId,
        ]);
    }

    /** Quick add-to-cart straight from the product card (guests included). */
    public function addToCart(int $productId): void
    {
        /*
         * v0.42.0 — flood guard (guest-writable write per hit — same
         * contract as ProductShow::addToCart).
         */
        $throttleKey = 'cart-add:'.(string) request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 120)) {
            $this->dispatch('home-toast', message: 'تعداد درخواست‌ها بیش از حد مجاز است — کمی بعد دوباره تلاش کنید.');

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        $product = $this->publicProductQuery()->whereKey($productId)->first();

        if (! $product) {
            return;
        }

        // Variant products need an explicit combination choice → product page.
        if ($product->variants_count > 0) {
            $this->redirect($product->publicUrl(), navigate: true);

            return;
        }

        if ($product->type !== Product::TYPE_DOWNLOADABLE && $product->stock < 1) {
            $this->dispatch('home-toast', message: 'این محصول موجود نیست.');

            return;
        }

        // Guests fill their own cart too — the login wall stands at checkout.
        $cart = Cart::ensureForVisitor($this->customer());

        $item = $cart->items()->firstOrCreate(
            ['product_id' => $productId],
            ['quantity' => 1],
        );

        // Already in cart → bump quantity (never above available stock).
        if (! $item->wasRecentlyCreated) {
            $item->increment('quantity', min(1, max(0, $product->stock - $item->quantity)));
        }

        /*
         * Cart badge + toast — BOTH are window events, and Livewire
         * dispatch() fires browser events on window from ANY component,
         * island or not: app.js's `cart-changed` listener and the parent
         * blade's `@home-toast.window` toast keep working unchanged across
         * the island boundary.
         */
        $this->dispatch('cart-changed', count: $cart->countDistinct());
        $this->dispatch('home-toast', message: '«'.$product->name.'» به سبد خرید اضافه شد.');
    }

    // ── Computed data ────────────────────────────────────────────────

    /**
     * The feed — PROBE pagination: fetch perPage+1 rows, derive hasMore
     * from the row count (was: a full productQuery()->count() per render).
     * Same eager loads + variants count + limit cap as the monolith.
     */
    public function getProductsProperty(): Collection
    {
        $limit = min(max($this->perPage, 1), 60);

        $rows = $this->productQuery()
            ->with(['mainImage', 'category', 'shop.seller:id,instagram_username'])
            ->withCount(['variants as variants_count' => fn ($q) => $q->where('status', 'active')])
            ->limit($limit + 1) // probe row — hasMore without a full COUNT
            ->get();

        $this->hasMore = $rows->count() > $limit;

        return $rows->take($limit)->values();
    }

    public function getFavoriteIdsProperty(): array
    {
        /** @var Customer|null $customer */
        $customer = auth('customer')->user();

        return $customer?->favoriteProductIds() ?? [];
    }

    /**
     * v0.25.0 — the ids of RUNNING bumped products: the rocket badge on
     * the main feed's product cards (client: «آیکونش روی محصولات باشه»).
     */
    public function getBumpProductIdsProperty(): array
    {
        return ProductBump::query()
            ->where('ends_at', '>', now())
            ->whereHas('product', fn ($q) => $q
                ->where('status', 'published')
                ->whereHas('shop', fn ($shop) => $shop->publiclyVisible()))
            ->pluck('product_id')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * v0.25.0 — نردبانِ فروشگاه: shop_id => ends_at of RUNNING shop bumps —
     * badges the matching shops in the search-results scroller below.
     */
    public function getShopBumpEndsProperty(): array
    {
        return ShopBump::activeByShopId();
    }

    /**
     * client v0.17.15: «در نتیجه جستجو، فروشگاه هم اضافه بشه» — while
     * searching, publicly visible shops whose NAME, instagram @handle or
     * seller full-name match the term appear as a scroller above products.
     */
    public function getSearchShopsProperty(): Collection
    {
        $term = trim((string) ($this->search ?? ''));

        if ($term === '') {
            return collect();
        }

        return Shop::query()
            ->publiclyVisible()
            ->where(fn (Builder $q) => $q
                ->where('name', 'like', '%'.$term.'%')
                ->orWhere('instagram_username', 'like', '%'.$term.'%')
                ->orWhereHas('seller', fn (Builder $s) => $s
                    ->where('full_name', 'like', '%'.$term.'%')
                    ->orWhere('instagram_username', 'like', '%'.$term.'%')))
            ->withCount(['publishedProducts as products_count'])
            ->with('seller:id,instagram_username') // storefrontHandle() in the search scroller
            ->orderBy('name')
            ->limit(10)
            ->get();
    }

    public function render()
    {
        return view('livewire.customer.home-feed', [
            'products' => $this->products,
            'favoriteIds' => $this->favoriteIds,
            'searchShops' => $this->searchShops,
            'bumpProductIds' => $this->bumpProductIds,
            'shopBumpEnds' => $this->shopBumpEnds,
        ]);
    }

    // ── Helpers ──────────────────────────────────────────────────────

    private function customer(): ?Customer
    {
        /** @var Customer|null $user */
        $user = auth('customer')->user();

        return $user;
    }

    /** Products that belong to a publicly visible shop. */
    private function publicProductQuery(): Builder
    {
        return Product::query()
            ->where('status', 'published')
            ->whereHas('shop', fn ($q) => $q->publiclyVisible())
            ->withCount(['variants as variants_count' => fn ($q) => $q->where('status', 'active')]);
    }

    /** Feed query with search + sort applied. */
    private function productQuery(): Builder
    {
        $query = $this->publicProductQuery();

        if (($this->search ?? '') !== '') {
            $term = (string) $this->search;

            // client v0.17.15: «اسم فروشندگان یا آیدی فروشندگان یا فروشگاه‌ها را
            // هم در جستجو داشته باشیم» — a shop-name / seller-name / @handle
            // hit surfaces that shop's products alongside name matches.
            $query->where(fn (Builder $q) => $q
                ->where('name', 'like', '%'.$term.'%')
                ->orWhereHas('shop', fn (Builder $s) => $s
                    ->where('name', 'like', '%'.$term.'%')
                    ->orWhere('instagram_username', 'like', '%'.$term.'%')
                    ->orWhereHas('seller', fn (Builder $se) => $se
                        ->where('full_name', 'like', '%'.$term.'%')
                        ->orWhere('instagram_username', 'like', '%'.$term.'%'))));
        }

        match ($this->sort) {
            'popular' => $query->orderByDesc('views'),
            'cheap' => $query->orderBy('price'),
            'expensive' => $query->orderByDesc('price'),
            // v0.23.0 — default feed: boosted shops' products FIRST
            // (plan benefit «اولویت نمایش در صفحهٔ اصلی»), then a daily
            // fair rotation inside every tier, then newest. The expression
            // is deterministic per day → infinite-scroll pagination stays
            // consistent. Explicit customer sorts (price/views) win over
            // the paid boost — customer intent beats merchandising.
            default => $this->applyBoostOrdering($query),
        };

        return $query;
    }

    /** SQL ordering: boost tier desc → daily rotation bucket → newest (portable CASE, SQLite + MySQL). */
    private function applyBoostOrdering(Builder $query): Builder
    {
        $tiers = $this->boostTiersByShopId();

        if ($tiers === []) {
            return $query->latest();
        }

        $tier2 = array_keys(array_filter($tiers, fn ($t) => $t === 2));
        $tier1 = array_keys(array_filter($tiers, fn ($t) => $t === 1));
        $seed = $this->rotationSeed();

        $cases = '';

        if ($tier2 !== []) {
            $cases .= 'case when shop_id in ('.implode(',', array_fill(0, count($tier2), '?')).') then 2 ';
        } else {
            $cases .= 'case when 1 = 0 then 2 ';
        }

        if ($tier1 !== []) {
            $cases .= 'when shop_id in ('.implode(',', array_fill(0, count($tier1), '?')).') then 1 ';
        }

        $cases .= 'else 0 end';

        // ids are server-generated integers — safe to inline in the rotation
        $bindings = [...$tier2, ...$tier1, $seed];

        return $query
            ->orderByRaw($cases.' desc, ((shop_id * 7 + ?) % 5) asc, id desc', $bindings);
    }

    /**
     * shop_id => boost tier of the shop's seller ACTIVE plan (0/1/2) —
     * feed-ordering copy of the monolith's helper (see $boostTiersMemo).
     */
    private function boostTiersByShopId(): array
    {
        if (self::$boostTiersMemo !== null) {
            return self::$boostTiersMemo;
        }

        $sellerTiers = SellerSubscription::query()
            ->where('ends_at', '>', now())
            ->whereHas('plan', fn ($q) => $q->where('boost_level', '>', 0))
            ->with('plan:id,boost_level')
            ->get(['seller_id', 'plan_id'])
            ->groupBy('seller_id')
            ->map(fn ($rows) => (int) $rows->max(fn ($row) => (int) ($row->plan?->boost_level ?? 0)));

        if ($sellerTiers->isEmpty()) {
            return self::$boostTiersMemo = [];
        }

        return self::$boostTiersMemo = Shop::query()
            ->whereIn('seller_id', $sellerTiers->keys())
            ->get(['id', 'seller_id'])
            ->mapWithKeys(fn (Shop $shop) => [$shop->id => $sellerTiers[$shop->seller_id] ?? 0])
            ->all();
    }

    /** Daily rotation seed — stable for a whole day (pagination-safe), rotates every day so heavy tiers share the front. */
    private function rotationSeed(): int
    {
        return (int) now()->format('z'); // day of year (0..365)
    }
}
