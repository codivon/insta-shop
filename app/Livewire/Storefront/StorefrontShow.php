<?php

namespace App\Livewire\Storefront;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Favorite;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantValue;
use App\Models\SellerVerification;
use App\Models\Shop;
use App\Models\ShopAttribute;
use App\Models\ShopFilter;
use App\Models\ShopFilterItem;
use App\Models\ShopVisit;
use App\Models\Story;
use App\Models\StoryView;
use App\Support\SellerIdentity;
use App\Support\Seo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Public seller storefront — the shop's own front page (no login),
 * reachable at «دامنه/shop/{آیدی اینستا}» and directly at
 * «دامنه/{آیدی اینستا}» via the web.php fallback route.
 *
 * Beautiful modern front: hero (banner/logo/stats), ticked-category
 * chips, product sliders (جدیدترین / تخفیف‌دار / پربازدید) and a
 * filterable product grid (category + search + sort).
 */
#[Layout('layouts.storefront-slot')]
class StorefrontShow extends Component
{
    public Shop $shop;

    /** v0.23.0 — the shop resolves but its seller has NO active subscription: render the «اشتراک به پایان رسیده» page. */
    public bool $closed = false;

    /* ── URL-persisted filters ── */
    #[Url(as: 'cat')]
    public int $catId = 0;

    #[Url(as: 'sort')]
    public string $sort = 'newest';

    #[Url(as: 'q')]
    public string $q = '';

    /* ── فیلترها modal (batch 72) ── */
    public bool $showFilters = false;

    /** Active picks: block key => [value, …] — keys: «s:{spec title}» / «a:{attribute id}». */
    public array $specPicks = [];

    /** Search box inside the filters modal. */
    public string $specSearch = '';

    /* ── grid pagination ── */
    public int $perPage = 12;

    public bool $hasMore = false;

    private int $lastLoadAt = 0;

    public function mount(?string $instagram = null): void
    {
        // The fallback route matches every unmatched verb as well.
        if (! request()->isMethod('get')) {
            abort(404);
        }

        // /shop/{handle} passes the param; the bare-domain fallback has
        // no params, so there the handle IS the first URL segment.
        $handle = mb_strtolower(trim($instagram ?? (string) request()->segment(1)));

        abort_if($handle === '', 404);

        // Resolve by the seller's (immutable) instagram handle first,
        // then the shop mirror. Only publicly visible shops answer —
        // EXCEPT the subscription-closed case: an approved+active shop
        // whose seller lost their subscription still resolves so the
        // visitor sees the friendly «اشتراک فروشنده به پایان رسیده»
        // page instead of a bare 404 (v0.23.0).
        // FIX A5 — seller arrives with the shop: storefrontHandle() (hero
        // header + every product card's publicUrl()) reads it right after,
        // and the seller must be consulted BEFORE the shop mirror anyway.
        $shop = Shop::query()
            ->publiclyVisible()
            ->where(function (Builder $query) use ($handle) {
                $query
                    ->whereHas('seller', fn (Builder $s) => $s->whereRaw('lower(instagram_username) = ?', [$handle]))
                    ->orWhereRaw('lower(instagram_username) = ?', [$handle]);
            })
            ->with('seller:id,instagram_username')
            ->first();

        if ($shop === null) {
            // Same base rules as publiclyVisible (active shop + approved
            // seller) but WITHOUT the subscription gate — then confirm the
            // closed reason, so anything else stays a clean 404.
            $shop = Shop::query()
                ->where('status', 'active')
                ->whereHas('seller', fn (Builder $s) => $s->where('status', 'approved'))
                ->where(function (Builder $query) use ($handle) {
                    $query
                        ->whereHas('seller', fn (Builder $s) => $s->whereRaw('lower(instagram_username) = ?', [$handle]))
                        ->orWhereRaw('lower(instagram_username) = ?', [$handle]);
                })
                ->with('seller:id,instagram_username,status') // FIX wave-4: isClosedForSubscription() reads seller.status via isPublic() — without it every subscription-ended shop 404'd instead of rendering the «اشتراک به پایان رسیده» page (storefrontHandle() needs the handle)
                ->first();

            abort_if(! $shop, 404);

            abort_if(! $shop->isClosedForSubscription(), 404); // hidden for OTHER reasons → still 404

            $this->shop = $shop;
            $this->closed = true;

            return;
        }

        $this->shop = $shop;

        // v0.53.0 — «چند نفر وارد فروشگاه شدند؟» daily per-session counter
        // (mounted once per page load; crawler UAs skipped).
        if (! preg_match('/bot|crawl|spider|slurp|curl|wget|facebook|preview/i', (string) request()->userAgent())) {
            ShopVisit::hit($shop);
        }
    }

    /* ─────────────────── filter lifecycle ─────────────────── */

    public function updatingCatId(): void
    {
        $this->resetPagination();
    }

    public function updatingSort(): void
    {
        $this->resetPagination();
    }

    public function updatingQ(): void
    {
        $this->resetPagination();
    }

    public function updatingSpecPicks(): void
    {
        $this->resetPagination();
    }

    /* ───────── فیلترها modal (batch 72) ───────── */

    public function openFilters(): void
    {
        $this->showFilters = true;
    }

    public function closeFilters(): void
    {
        $this->showFilters = false;

        $this->skipRender(); // بستن مودال فقط فلگ است — تغییر فیلترها قبلاً رندر شده‌اند (v0.48.0)
    }

    /** Toggle one value checkbox inside a filter block (spec or attribute). */
    public function toggleSpecPick(string $key, string $value): void
    {
        $current = (array) ($this->specPicks[$key] ?? []);

        if (in_array($value, $current, true)) {
            $current = array_values(array_diff($current, [$value]));
        } else {
            $current[] = $value;
        }

        if ($current === []) {
            unset($this->specPicks[$key]);
        } else {
            $this->specPicks[$key] = $current;
        }

        $this->resetPagination();
    }

    public function clearSpecPicks(): void
    {
        $this->specPicks = [];
        $this->resetPagination();
    }

    /** Number of active (spec,value) picks — drives the badge on the button. */
    public function getSpecPicksCountProperty(): int
    {
        return array_sum(array_map('count', $this->specPicks));
    }

    private function resetPagination(): void
    {
        $this->perPage = 12;
        $this->hasMore = false;
    }

    public function loadMore(): void
    {
        $now = (int) (microtime(true) * 1000);

        if ($now - $this->lastLoadAt < 400) {
            return;
        }

        $this->lastLoadAt = $now;
        $this->perPage += 12;
    }

    /* ───────────────────── customer actions ───────────────────── */

    public function addToCart(int $productId): void
    {
        $product = $this->baseQuery()->whereKey($productId)->first();

        if (! $product) {
            return;
        }

        $product->setRelation('shop', $this->shop); // publicUrl() below stays query-free (FIX A5)

        // Variant products need an explicit combination choice → product page.
        if ($product->variants_count > 0) {
            $this->redirect($product->publicUrl(), navigate: true);

            return;
        }

        if ($product->type !== Product::TYPE_DOWNLOADABLE && $product->stock < 1) {
            $this->dispatch('storefront-toast', message: 'این محصول موجود نیست.');

            return;
        }

        // Guests fill their own cart too — the login wall stands at checkout.
        $cart = Cart::ensureForVisitor(auth('customer')->user());

        $item = $cart->items()->firstOrCreate(
            ['product_id' => $productId],
            ['quantity' => 1],
        );

        if (! $item->wasRecentlyCreated) {
            $item->increment('quantity', min(1, max(0, $product->stock - $item->quantity)));
        }

        $this->dispatch('cart-changed', count: $cart->countDistinct());
        $this->dispatch('storefront-toast', message: '«'.$product->name.'» به سبد خرید اضافه شد.');
    }

    public function toggleFavorite(int $productId): void
    {
        $customer = auth('customer')->user();

        if (! $customer) {
            $this->redirect(route('shop.login'), navigate: true);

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

    /* ─────────────────── storefront stories (per-story rings) ─────────────────── */

    /**
     * Active stories of THIS shop, oldest → newest. On the seller's own
     * storefront EVERY story is its own story ring (client: «۵ استوری =
     * انگار ۵ اکانت استوری گذاشته») — home keeps the one-ring-per-shop
     * style, this is storefront-only.
     */
    public function getStorefrontStoriesProperty(): Collection
    {
        return Story::query()
            ->visible()
            ->ofPublicShops()
            ->where('shop_id', $this->shop->id)
            ->with(['shop:id,name,logo_path,instagram_username', 'product.mainImage'])
            ->withCount('likes')
            ->orderBy('id')
            ->get();
    }

    /** Story ids the signed-in customer already watched (ring seen-state). */
    public function getStorefrontSeenIdsProperty(): array
    {
        $customer = auth('customer')->user();

        if (! $customer || $this->storefrontStories->isEmpty()) {
            return [];
        }

        return StoryView::query()
            ->where('customer_id', $customer->id)
            ->whereIn('story_id', $this->storefrontStories->pluck('id'))
            ->pluck('story_id')
            ->all();
    }

    /** Open the story viewer at a SPECIFIC story ring (not always the first). */
    public function openStoryAt(int $index): void
    {
        if ($this->storefrontStories->isEmpty()) {
            return;
        }

        $this->dispatch('open-stories', shopId: $this->shop->id, startIndex: max(0, $index));
    }

    /**
     * A story was just watched in the nested viewer — re-render so
     * `storefrontSeenIds` (computed) re-reads story_views and THAT ring
     * loses its gradient border instantly, without a manual reload
     * (client v0.17.8).
     */
    #[On('story-marked-seen')]
    public function onStoryMarkedSeen(): void {}

    /* ─────────────────────── computed data ─────────────────────── */

    /**
     * v0.74.0 — the four product sliders (جدیدترین / تخفیف‌دار /
     * پربازدید / فروش ویژه) come from ONE windowed UNION query instead
     * of four separate product fetches, each of which also paid for its
     * own image + category eager pair (strips: 12 queries → 3; whole
     * page: 34 → ~27). `row_number()` ranks each strip INSIDE its own
     * UNION branch and the outer query keeps only the top-10 per strip —
     * the row transfer is capped at ≤40 rows no matter how large the
     * shop's catalog grows. Ordering per strip is byte-for-byte the old
     * one (each branch's window ORDER BY mirrors the old orderBy chain,
     * with `id desc` added as a deterministic tie-breaker).
     *
     * Memoized per component instance: the four computed properties below
     * all read this one fetch (computed props are cached per request, but
     * this memo keeps the slices from being re-sliced).
     */
    private ?array $stripsMemo = null;

    /**
     * Window ORDER BY of each strip — mirrors the old per-strip orderBy
     * chain. The `id asc` tie-break reproduces the OLD live order inside
     * equal created_at groups (seeded/same-second batches): the old
     * un-tie-broken filesort walked the PK ascending, so «older product
     * first» is what visitors already see and what parity demands.
     */
    private function stripWindow(string $strip): string
    {
        return match ($strip) {
            'discounted' => 'order by (compare_at_price - price) desc, created_at desc, id asc',
            'popular' => 'order by views desc, created_at desc, id asc',
            'special' => 'order by special_ends_at is null, special_ends_at asc, created_at desc, id asc',
            default => 'order by created_at desc, id asc', // newest
        };
    }

    /** One UNION query for all four strips → array of four Collections keyed by strip name. */
    private function strips(): array
    {
        if ($this->stripsMemo !== null) {
            return $this->stripsMemo;
        }

        // Columns the strip cards actually read (product-card + countdown +
        // publicUrl) — everything else stays unselected inside the branches.
        $cols = ['id', 'shop_id', 'name', 'slug', 'price', 'compare_at_price', 'is_special', 'special_ends_at', 'type', 'stock', 'created_at'];

        $branch = function (string $strip, ?\Closure $extra) use ($cols): Builder {
            $query = Product::query()
                ->select($cols)
                ->selectRaw('? as strip', [$strip])
                ->selectRaw('row_number() over ('.$this->stripWindow($strip).') as rn')
                ->where('shop_id', $this->shop->id)
                ->where('status', Product::STATUS_PUBLISHED);

            if ($extra !== null) {
                $extra($query);
            }

            return $query;
        };

        $union = $branch('newest', null)
            ->unionAll($branch('discounted', fn (Builder $q) => $q
                ->whereColumn('compare_at_price', '>', 'price')
                ->where('price', '>', 0)))
            ->unionAll($branch('popular', fn (Builder $q) => $q
                ->where('views', '>', 0)))
            ->unionAll($branch('special', fn (Builder $q) => $q
                ->where('is_special', true)
                ->where(fn (Builder $w) => $w
                    ->whereNull('special_ends_at')
                    ->orWhere('special_ends_at', '>', now()))));

        $rows = Product::query()
            ->fromSub($union, 'ranked_strips')
            // select('*') first: addSelect()'s subquery form needs a
            // non-null columns list (fromSub stores an Expression as the
            // FROM, which addSelect's '*.*' default would stringify).
            ->select('*')
            ->where('rn', '<=', 10)
            // Same correlated count the old withCount carried, but applied
            // ONCE to the ≤40 surviving rows instead of once per branch scan.
            ->addSelect(['variants_count' => ProductVariant::query()
                ->whereColumn('product_variants.product_id', 'ranked_strips.id')
                ->where('status', 'active')
                ->selectRaw('count(*)')])
            ->with(['mainImage', 'category'])
            ->orderBy('strip')
            ->orderBy('rn')
            ->get();

        $byStrip = $rows->groupBy('strip');

        $slice = fn (string $strip): Collection => $byStrip
            ->get($strip, collect())
            ->values()
            // Model::offsetUnset — strip/rn are query bookkeeping, not card data.
            ->each(function (Product $product) {
                unset($product['strip'], $product['rn']);
            });

        return $this->stripsMemo = [
            'newest' => $slice('newest'),
            'discounted' => $slice('discounted'),
            'popular' => $slice('popular'),
            'special' => $slice('special'),
        ];
    }

    /**
     * All published products of this shop (base for everything).
     *
     * FIX A5 — no shop.seller eager: every row belongs to the
     * already-loaded $this->shop, so the hydrated rows share that ONE
     * Shop model (see withThisShop()) instead of eager-loading the same
     * shop + seller once per strip/grid.
     */
    private function baseQuery(): Builder
    {
        return Product::query()
            ->where('shop_id', $this->shop->id)
            ->where('status', 'published')
            ->withCount(['variants as variants_count' => fn (Builder $q) => $q->where('status', 'active')]);
    }

    /**
     * FIX A5 — share $this->shop (with its seller) with every fetched row:
     * the product cards call $product->publicUrl() and
     * $product->shop?->show_stock, which then resolve in memory instead of
     * lazy-loading shop + seller per product (identical values — every row
     * is a product of THIS shop).
     */
    private function withThisShop(Collection $products): Collection
    {
        return $products->each(fn (Product $product) => $product->setRelation('shop', $this->shop));
    }

    /** Global categories with published products in this shop (?cat= deep links). */
    public function getCategoriesProperty(): Collection
    {
        return $this->shop->usedCategories()
            ->get(['categories.id', 'categories.name'])
            ->map(fn ($cat) => (object) [
                'id' => (int) $cat->id,
                'name' => $cat->name,
                'products_count' => (int) $cat->shop_products_count,
            ]);
    }

    public function getStatsProperty(): array
    {
        // FIX A5 — two full scans (count + sum(views)) ran on EVERY
        // storefront visit; they now live in a 5-minute cache. Scalars
        // only (this project's cache store forbids unserializing objects —
        // config/cache.php serializable_classes = false); a couple of
        // minutes of staleness is acceptable for display stats.
        return Cache::remember("ip:shop:stats:{$this->shop->id}", 300, function () {
            return [
                'products' => $this->baseQuery()->count(),
                'views' => (int) $this->baseQuery()->sum('views'),
            ];
        });
    }

    /** Slider: newest published products (shop-wide) — v0.74.0: one shared fetch. */
    public function getNewestProperty(): Collection
    {
        return $this->withThisShop($this->strips()['newest']);
    }

    /**
     * Slider: discounted products, biggest discount first.
     * The subtraction MUST be «compare_at_price - price» (always positive
     * under the whereColumn guard): on MySQL both columns are UNSIGNED
     * BIGINT and the reversed «price - compare_at_price» throws
     * 1690 «Numeric value out of range» for every discounted row
     * (v0.17.14 — /shop/demo_store 500).
     */
    public function getDiscountedProperty(): Collection
    {
        return $this->withThisShop($this->strips()['discounted']);
    }

    /** Slider: most viewed products. */
    public function getPopularProperty(): Collection
    {
        return $this->withThisShop($this->strips()['popular']);
    }

    /** فروش ویژه — products whose special-sale window is open, soonest deadline first. */
    public function getSpecialProperty(): Collection
    {
        return $this->withThisShop($this->strips()['special']);
    }

    /** Filtered + sorted main grid (with spec-pick filtering — batch 72). */
    public function getGridProperty(): Collection
    {
        $query = $this->baseQuery()
            ->with(['mainImage', 'category'])
            ->when($this->catId > 0, fn (Builder $q) => $q->whereIn('category_id', Category::subtreeIds($this->catId)))
            ->when($this->q !== '', fn (Builder $q) => $q->where('name', 'like', '%'.$this->q.'%'))
            ->when($this->specPicks !== [], fn (Builder $q) => $q->whereIn('id', $this->specMatchedIds()));

        $query = match ($this->sort) {
            'cheap' => $query->orderBy('price')->latest(),
            'expensive' => $query->orderByDesc('price')->latest(),
            'popular' => $query->orderByDesc('views')->latest(),
            // same unsigned-safe direction as getDiscountedProperty() (v0.17.14)
            'discount' => $query->whereColumn('compare_at_price', '>', 'price')->orderByRaw('(compare_at_price - price) desc')->latest(),
            default => $query->latest(), // newest
        };

        /*
         * v0.42.0 wave-4 — probe pagination: fetch perPage+1 rows and derive
         * hasMore from the row count. The full COUNT(*) over the filtered
         * set ran on EVERY render (search keystroke, sort chip, loadMore).
         * Same hasMore semantics, one lightweight indexed query less.
         */
        $rows = $this->withThisShop($query->limit($this->perPage + 1)->get());

        $this->hasMore = $rows->count() > $this->perPage;

        return $this->hasMore
            ? $rows->slice(0, $this->perPage)->values()
            : $rows;
    }

    /**
     * Ids of the shop's published products matching ALL active picks.
     * A pick is either a spec title («s:نسخه بلوتوث» → values from the
     * specifications JSON) or a shop attribute («a:12» → values from the
     * products' variant combinations). Inside ONE attribute any value
     * matches (OR); across attributes every pick must match (AND).
     * specifications JSON is matched in PHP — portable across MySQL/MariaDB.
     */
    private function specMatchedIds(): array
    {
        if ($this->specPicks === []) {
            return [];
        }

        $specPicks = [];
        $attrPicks = [];

        foreach ($this->specPicks as $key => $wanted) {
            if (str_starts_with((string) $key, 'a:')) {
                $attrPicks[(int) substr((string) $key, 2)] = array_map(fn ($v) => trim((string) $v), (array) $wanted);
            } else {
                $specPicks[(string) substr((string) $key, 2)] = array_map(fn ($v) => trim((string) $v), (array) $wanted);
            }
        }

        return $this->baseQuery()
            ->when($attrPicks !== [], fn (Builder $q) => $q->with('activeVariants.values.value'))
            ->get(['id', 'specifications'])
            ->filter(function (Product $product) use ($specPicks, $attrPicks) {
                $items = collect($product->specifications ?? [])
                    ->flatMap(fn ($group) => collect($group['items'] ?? []))
                    ->groupBy(fn ($item) => trim((string) ($item['title'] ?? '')));

                foreach ($specPicks as $spec => $wanted) {
                    $values = ($items->get((string) $spec) ?? collect())
                        ->pluck('value')
                        ->map(fn ($v) => trim((string) $v))
                        ->filter()
                        ->all();

                    // ANY wanted value of this attribute on the product (OR)
                    $hit = collect($wanted)->contains(fn ($needle) => in_array($needle, $values, true));

                    if (! $hit) {
                        return false;
                    }
                }

                foreach ($attrPicks as $attributeId => $wanted) {
                    // ANY active variant carrying ANY wanted value of this attribute
                    $hit = $product->activeVariants->contains(
                        fn ($variant) => $variant->values->contains(
                            fn ($v) => (int) $v->shop_attribute_id === (int) $attributeId
                                && in_array(trim((string) ($v->value_text ?: ($v->value->value ?? ''))), $wanted, true)
                        )
                    );

                    if (! $hit) {
                        return false;
                    }
                }

                return true;
            })
            ->pluck('id')
            ->all();
    }

    /** Nearest active special-sale deadline (ms epoch) — drives the section countdown. */
    public function getSpecialDeadlineMsProperty(): ?int
    {
        $ends = $this->special
            ->pluck('special_ends_at')
            ->filter()
            ->sort()
            ->first();

        return $ends ? $ends->timestamp * 1000 : null;
    }

    public function getFavoriteIdsProperty(): array
    {
        $customer = auth('customer')->user();

        return $customer ? $customer->favoriteProductIds() : [];
    }

    /* ───────────── فیلترهای فروشگاه (batch 72) ───────────── */

    /** Published filters of THIS shop with their spec groups. */
    public function getPublishedFiltersProperty(): Collection
    {
        return ShopFilter::query()
            ->where('shop_id', $this->shop->id)
            ->published()
            ->with('items')
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->filter(fn (ShopFilter $filter) => $filter->items->isNotEmpty())
            ->values();
    }

    /**
     * Values of EVERY spec-titled filter item in ONE query: title → sorted
     * distinct non-empty values across the shop's published products.
     *
     * v0.42.0 wave-4 — the old specValues() re-SELECTed the specifications
     * JSON of every published product PER BLOCK (one query × filter item);
     * the whole index is now shaped from a single fetch of the same rows.
     * Same semantics: titles are matched INSIDE every specification group,
     * so all 10 phones contribute their own bluetooth version.
     *
     * @return array<string, list<string>>
     */
    private function specValuesIndex(): array
    {
        $needsSpecs = $this->publishedFilters
            ->flatMap(fn (ShopFilter $filter) => $filter->items)
            ->contains(fn (ShopFilterItem $item) => ! $item->isAttribute());

        if (! $needsSpecs) {
            return [];
        }

        $index = [];

        foreach ($this->baseQuery()->get(['specifications']) as $product) {
            foreach (collect($product->specifications ?? []) as $group) {
                foreach ((array) ($group['items'] ?? []) as $item) {
                    $title = trim((string) ($item['title'] ?? ''));
                    $value = trim((string) ($item['value'] ?? ''));

                    if ($title === '' || $value === '') {
                        continue;
                    }

                    $index[$title][$value] = true;
                }
            }
        }

        return array_map(
            fn (array $values): array => collect($values)->keys()->sort()->values()->all(),
            $index,
        );
    }

    /**
     * Values (+ color hexes) of EVERY attribute filter item in ONE query
     * per data source: the attribute rows and the active-variant values of
     * the shop's published products are batch-fetched for all attribute ids
     * at once (the old attributeFilterData() ran two queries PER BLOCK).
     *
     * @return array<int, array{values: list<string>, colors: array<string, string>}>
     */
    private function attributeFilterDataMap(): array
    {
        $attributeIds = $this->publishedFilters
            ->flatMap(fn (ShopFilter $filter) => $filter->items)
            ->filter(fn (ShopFilterItem $item) => $item->isAttribute())
            ->map(fn (ShopFilterItem $item) => (int) $item->shop_attribute_id)
            ->unique()
            ->values();

        if ($attributeIds->isEmpty()) {
            return [];
        }

        $attributes = ShopAttribute::query()
            ->where('shop_id', $this->shop->id)
            ->whereIn('id', $attributeIds)
            ->get()
            ->keyBy('id');

        if ($attributes->isEmpty()) {
            return [];
        }

        $rows = ProductVariantValue::query()
            ->whereIn('shop_attribute_id', $attributeIds)
            ->whereHas('variant', fn ($q) => $q
                ->where('status', 'active')
                ->whereHas('product', fn ($p) => $p
                    ->where('shop_id', $this->shop->id)
                    ->where('status', 'published')))
            ->with('value:id,shop_attribute_id,value,color_hex')
            ->get(['shop_attribute_id', 'shop_attribute_value_id', 'value_text'])
            ->groupBy('shop_attribute_id');

        $map = [];

        foreach ($attributeIds as $attributeId) {
            $attribute = $attributes->get($attributeId);

            if (! $attribute) {
                continue; // attributeFilterData() semantics: missing attribute → empty block
            }

            $attributeRows = $rows->get($attributeId, collect());

            $values = $attributeRows
                ->toBase() // dedupe plain strings on the base collection
                ->map(fn ($row) => trim((string) ($row->value_text ?: ($row->value->value ?? ''))))
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all();

            $colors = [];

            if ($attribute->type === 'color') {
                foreach ($attributeRows as $row) {
                    $preset = $row->value;

                    if ($row->value_text || ! $preset || ! $preset->color_hex) {
                        continue;
                    }

                    $label = trim((string) $preset->value);

                    if ($label !== '') {
                        $colors[$label] = $preset->color_hex;
                    }
                }
            }

            $map[$attributeId] = ['values' => $values, 'colors' => $colors];
        }

        return $map;
    }

    /**
     * Filters × their values, prepared for the modal (with active-pick counts).
     *
     * v0.42.0 wave-4 — the modal is the ONLY consumer that needs the VALUES,
     * so render() materialises these ONLY while it is open (otherwise an
     * empty collection rides to the blade — the «فیلترها» button keys off
     * the cheap publishedFilters instead). The values themselves are shaped
     * single-pass via specValuesIndex() + attributeFilterDataMap().
     */
    public function getFilterBlocksProperty(): Collection
    {
        $filters = $this->publishedFilters;

        if ($filters->isEmpty()) {
            return collect();
        }

        $specIndex = $this->specValuesIndex();
        $attributeData = $this->attributeFilterDataMap();

        return $filters->map(function (ShopFilter $filter) use ($specIndex, $attributeData) {
            $blocks = $filter->items
                ->map(function (ShopFilterItem $item) use ($specIndex, $attributeData) {
                    if ($item->isAttribute()) {
                        $data = $attributeData[(int) $item->shop_attribute_id] ?? ['values' => [], 'colors' => []];

                        if ($data['values'] === []) {
                            return null;
                        }

                        return [
                            'key' => 'a:'.$item->shop_attribute_id,
                            'label' => $item->spec_name,
                            'values' => $data['values'],
                            'colors' => $data['colors'],
                        ];
                    }

                    $values = $specIndex[trim((string) $item->spec_name)] ?? [];

                    if ($values === []) {
                        return null;
                    }

                    return [
                        'key' => 's:'.$item->spec_name,
                        'label' => $item->spec_name,
                        'values' => $values,
                        'colors' => [],
                    ];
                })
                ->filter()
                ->values();

            return [
                'filter' => $filter,
                'blocks' => $blocks,
            ];
        })->filter(fn (array $row) => $row['blocks']->isNotEmpty())->values();
    }

    /** Distinct cart lines of the current visitor — drives the header badge. */
    public function getCartCountProperty(): int
    {
        return Cart::forVisitor(auth('customer')->user())?->countDistinct() ?? 0;
    }

    /** Public shareable address of this storefront — v0.69.0: the direct form دامنه/{handle}. */
    public function getStorefrontUrlProperty(): string
    {
        $handle = $this->shop->seller?->instagram_username ?: $this->shop->instagram_username;

        return $handle ? route('storefront.root', ['instagram' => $handle]) : url('/shop');
    }

    /**
     * v0.84.0 — «هویت فروشنده احراز شده»: the shop's seller completed the
     * identity verification (اطلاعات شخصی + مدارک) and the ADMIN approved
     * it — AND the feature itself is on. One cheap indexed EXISTS per render.
     */
    public function getIdentityVerifiedProperty(): bool
    {
        $sellerId = (int) ($this->shop->seller_id ?? 0);

        if ($sellerId <= 0 || ! SellerIdentity::enabled()) {
            return false;
        }

        return SellerVerification::query()
            ->where('seller_id', $sellerId)
            ->where('status', SellerVerification::STATUS_APPROVED)
            ->exists();
    }

    public function render()
    {
        if ($this->closed) {
            return view('livewire.storefront.storefront-closed', [
                'shop' => $this->shop,
                'handle' => $this->shop->storefrontHandle(),
            ])->title($this->shop->name)
                ->layoutData(['seo' => $this->seoData()]);
        }

        return view('livewire.storefront.storefront-show', [
            'stats' => $this->stats,
            'categories' => $this->categories,
            'newest' => $this->newest,
            'discounted' => $this->discounted,
            'popular' => $this->popular,
            'special' => $this->special,
            'specialDeadlineMs' => $this->specialDeadlineMs,
            'grid' => $this->grid,
            'favoriteIds' => $this->favoriteIds,
            'storefrontUrl' => $this->storefrontUrl,
            'cartCount' => $this->cartCount,
            // v0.84.0 — نشان اعتماد «هویت فروشنده احراز شده» (فقط وقتی قابلیت روشن و مدیر تأیید کرده باشد)
            'identityVerified' => $this->identityVerified,
            /*
             * v0.42.0 wave-4 — the filter blocks cost their value queries;
             * the modal is the only consumer that needs them, so they are
             * materialised ONLY while it is open (the «فیلترها» button in
             * the toolbar keys off the cheap publishedFilters instead).
             */
            'filterBlocks' => $this->showFilters ? $this->filterBlocks : collect(),
            'publishedFilters' => $this->publishedFilters,
            'specPicksCount' => $this->specPicksCount,
            'storefrontStories' => $this->storefrontStories,
            'storefrontSeenIds' => $this->storefrontSeenIds,
        ])->title($this->shop->name)
            ->layoutData(['seo' => $this->seoData()]);
    }

    /**
     * v0.33.0 — SEO head data of the storefront: تنظیمات سئو template with
     * {shop} placeholders + Store JSON-LD.
     */
    protected function seoData(): array
    {
        $meta = Seo::forShop($this->shop);

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Store',
            'name' => $this->shop->name,
            'description' => $meta['description'],
            'url' => url()->current(),
        ];

        return [
            'title' => $meta['title'],
            'description' => $meta['description'],
            'canonical' => url()->current(),
            'schema' => json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
    }
}
