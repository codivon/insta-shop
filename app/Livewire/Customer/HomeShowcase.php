<?php

namespace App\Livewire\Customer;

use App\Models\Banner;
use App\Models\Product;
use App\Models\ProductBump;
use App\Models\SellerSubscription;
use App\Models\Shop;
use App\Models\ShopBump;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Lazy;
use Livewire\Component;

/**
 * جزیره‌های نمایشی صفحهٔ اصلی مشتری (بنرها + نردبان‌ها + پیشنهاد شگفت‌انگیز +
 * بنرهای مدیریتی + فروشگاه‌های فعال) — فرزند Lazy جدا (v0.42.0، الگوی
 * Seller\HomeStats با پارامتر part).
 *
 * TWO islands of this ONE component sit on the home page — the admin-managed
 * category grid (parent chrome) renders BETWEEN them, so the DOM order of the
 * old monolith is preserved exactly:
 *   part="top"    → hero banner slider (or default promo) + «نردبان‌ها» strip
 *   part="bottom" → «پیشنهاد شگفت‌انگیز» flash strip + banner cards 2×2 +
 *                   «فروشگاه‌های فعال» spotlight scroller
 * Each streams in with its own same-height skeleton branch
 * (customer-home-showcase-skeleton).
 *
 * Boost helpers (shopBumpEnds / boostTiers / rotationSeed) are SELF-CONTAINED
 * here: display-ordering of the shop strips lives in THIS island; the feed
 * island (HomeFeed) computes its own copies because static memos do NOT share
 * across island sub-requests. Display-only bump data stays here; the
 * feed-ordering boost CASE expression + the feed's rocket badge live in
 * HomeFeed.
 *
 * Guest-safe: the home page is PUBLIC — every query below reads published
 * products of publicly visible shops only; no auth guard anywhere.
 */
#[Lazy]
class HomeShowcase extends Component
{
    /** Which island this instance renders: top (banner+bump) or bottom (flash+banners+shops). */
    public string $part = 'top'; // top | bottom

    /**
     * Per-process memo for boostTiersByShopId() — one render of part="bottom"
     * calls it up to 2× (shops + spotlightShops via sortShopsByBoost). STATIC
     * like the original Home::$boostTiersMemo it was cloned from: a plain
     * instance property did NOT dedupe under Livewire 4's full-page render,
     * and one process serves one request here (php-fpm / php -S), so it never
     * leaks across requests. This island's memo is SEPARATE from HomeFeed's —
     * static memos do NOT share across island sub-requests, so each island
     * computes its own tiny boost-tier map.
     */
    private static ?array $boostTiersMemo = null;

    public function placeholder(array $params = [])
    {
        // Lazy placeholder receives the TAG params array as its first (and
        // only) argument — the per-island skeleton branch reads part from it.
        return view('livewire.partials.customer-home-showcase-skeleton', [
            'part' => $params['part'] ?? $this->part,
        ]);
    }

    public function render()
    {
        if ($this->part === 'bottom') {
            return view('livewire.customer.home-showcase', [
                'part' => 'bottom',
                'flashProducts' => $this->flashProducts,
                'homeBanners' => $this->homeBanners,
                'shops' => $this->shops, // count only («X فروشگاه» in the header)
                'spotlightShops' => $this->spotlightShops,
                'shopBumpEnds' => $this->shopBumpEnds,
            ]);
        }

        return view('livewire.customer.home-showcase', [
            'part' => 'top',
            'banners' => $this->banners,
            'bumpProducts' => $this->bumpProducts,
        ]);
    }

    // ── part="top" data ──────────────────────────────────────────────

    /** Admin-managed hero slides (falls back to the static promo card). */
    public function getBannersProperty(): Collection
    {
        return Banner::query()->homeHero()->get();
    }

    /**
     * «نردبان‌ها» — products whose seller bought a RUNNING bump window:
     * they render in the dedicated strip (Divar-style). Expired bumps
     * drop out by date, no cron needed. DISPLAY-only here (the feed's
     * ordering boost is a separate concern owned by HomeFeed).
     */
    public function getBumpProductsProperty(): Collection
    {
        return ProductBump::homeStrip(10);
    }

    // ── part="bottom" data ───────────────────────────────────────────

    /** «پیشنهاد شگفت‌انگیز» — published products with a real compare-at discount. */
    public function getFlashProductsProperty(): Collection
    {
        // FIX A1 — the strip blade calls publicUrl() on every row →
        // storefrontHandle() touches shop + seller. Eager exactly the
        // columns the accessor chain reads, so the card never lazy-loads.
        return Product::query()
            ->where('status', 'published')
            ->whereHas('shop', fn ($q) => $q->publiclyVisible())
            ->where('compare_at_price', '>', 0)
            ->whereColumn('compare_at_price', '>', 'price')
            ->with(['mainImage', 'shop:id,instagram_username', 'shop.seller:id,instagram_username'])
            ->latest('updated_at')
            ->limit(10)
            ->get();
    }

    /** Admin-managed banner cards row under the hero slider. */
    public function getHomeBannersProperty(): Collection
    {
        return Banner::query()->homeBanners()->get();
    }

    /**
     * v0.25.0 — نردبانِ فروشگاه: shop_id => ends_at timestamp of RUNNING
     * shop bumps. Bumped shops lead the shop lists + carry the rocket badge.
     */
    public function getShopBumpEndsProperty(): array
    {
        return ShopBump::activeByShopId();
    }

    /**
     * Basalam-style «پیشنهادهای امروز بازار» — active shops + 3 products each.
     * (unmoved from the monolith, including the FIX A10 ROW_NUMBER cap)
     */
    public function getSpotlightShopsProperty(): Collection
    {
        $candidates = Shop::query()
            ->publiclyVisible()
            ->whereHas('publishedProducts')
            ->withCount(['publishedProducts as products_count'])
            ->with('seller:id,instagram_username') // storefrontHandle() in the strip blade
            ->latest()
            ->limit(20) // wide candidate pool — the bump/boost ordering narrows it below
            ->get();

        // v0.25.0 — a bumped shop that fell outside the 20-newest candidate
        // pool MUST still reach the strip (that is what it paid for).
        $bumpShopIds = array_keys($this->shopBumpEnds);

        if ($bumpShopIds !== []) {
            $bumped = Shop::query()
                ->publiclyVisible()
                ->whereHas('publishedProducts')
                ->withCount(['publishedProducts as products_count'])
                ->with('seller:id,instagram_username')
                ->whereIn('id', $bumpShopIds)
                ->get();

            $candidates = $candidates->merge($bumped)->unique('id')->values();
        }

        $shops = $this->sortShopsByBoost($candidates)->take(8);

        // ONE bounded query for every shop's newest published products —
        // a ROW_NUMBER window caps the fetch at the 3 newest rows per shop
        // (≤ 24 rows for the 8 spotlight shops) with identical visible output.
        $inner = Product::query()
            ->whereIn('shop_id', $shops->pluck('id'))
            ->where('status', 'published') // = Shop::publishedProducts() scope
            ->select(['id', 'shop_id', 'name', 'price', 'compare_at_price', 'type', 'stock'])
            ->selectRaw('row_number() over (partition by shop_id order by created_at desc, id asc) as shop_rank')
            ->toBase();

        $productsByShop = Product::query()
            ->fromSub($inner, 'ranked_products')
            ->where('shop_rank', '<=', 3)
            ->with('mainImage')
            ->orderBy('shop_id')
            ->orderBy('shop_rank') // within a shop: newest first, as the old created_at desc order
            ->get()
            ->groupBy('shop_id');

        return $shops
            ->map(function (Shop $shop) use ($productsByShop) {
                $shop->spotlight_products = $productsByShop->get($shop->id, collect())->take(3);

                return $shop;
            })
            ->filter(fn (Shop $shop) => $shop->spotlight_products->isNotEmpty())
            ->values();
    }

    /**
     * v0.42.0 — the shop list rides a 60s snapshot (was: a fresh, UNBOUNDED
     * shop query on every render AND on every debounced search keystroke).
     * Only the ID ORDER is cached — config/cache.php keeps
     * `serializable_classes => false`, so model objects can NEVER survive a
     * cache round-trip; the bounded whereIn re-fetch keeps every render
     * O(snapshot size) on the PRIMARY KEY. (The header only displays the
     * count, but the ordered snapshot is what the original page computed —
     * kept verbatim so the number stays identical.)
     */
    public function getShopsProperty(): Collection
    {
        $orderedIds = Cache::remember('shop:home:order:v1', 60, function () {
            return $this->sortShopsByBoost(
                Shop::query()
                    ->publiclyVisible()
                    ->withCount(['publishedProducts as products_count'])
                    ->with('seller:id,instagram_username') // storefrontHandle() per card
                    ->get()
            )->pluck('id')->all();
        });

        if ($orderedIds === []) {
            return collect();
        }

        $shops = Shop::query()
            ->whereIn('id', $orderedIds)
            ->withCount(['publishedProducts as products_count'])
            ->with('seller:id,instagram_username')
            ->get()
            ->keyBy('id');

        return collect($orderedIds)
            ->map(fn ($id) => $shops->get($id))
            ->filter()
            ->values();
    }

    // ── boost ordering helpers (self-contained copy from the monolith) ──

    /**
     * shop_id => boost tier of the shop's seller ACTIVE plan (0/1/2).
     * Plans with boost_level > 0 sell «اولویت نمایش در صفحهٔ اصلی» — the
     * strongest tier wins when a seller somehow holds several rows.
     * The result is tiny (only boosted sellers). This island's own memo:
     * statics do NOT share across island sub-requests.
     */
    private function boostTiersByShopId(): array
    {
        // Runs up to 2× per render (see $boostTiersMemo) — query once.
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

    /** Sort shops: SHOP BUMP first → boost tier desc → daily rotation → newest (PHP-side, portable, no pagination involved). */
    private function sortShopsByBoost(Collection $shops): Collection
    {
        $bumps = $this->shopBumpEnds;
        $tiers = $this->boostTiersByShopId();

        if ($bumps === [] && $tiers === []) {
            return $shops;
        }

        $seed = $this->rotationSeed();

        return $shops->sort(function (Shop $a, Shop $b) use ($bumps, $tiers, $seed) {
            // v0.25.0 — نردبانِ فروشگاه: صدرِ مطلق؛ میان نردبانی‌ها، پایانِ دورتر جلوتر.
            $bumpA = $bumps[$a->id] ?? 0;
            $bumpB = $bumps[$b->id] ?? 0;

            if ($bumpA !== $bumpB) {
                return $bumpB <=> $bumpA;
            }

            $tierA = $tiers[$a->id] ?? 0;
            $tierB = $tiers[$b->id] ?? 0;

            if ($tierA !== $tierB) {
                return $tierB <=> $tierA;
            }

            // Fair rotation INSIDE a tier: many boosted shops share the
            // front — every day each shop drifts one bucket forward.
            $bucketA = ($a->id + $seed) % 5;
            $bucketB = ($b->id + $seed) % 5;

            if ($bucketA !== $bucketB) {
                return $bucketA <=> $bucketB;
            }

            return $b->id <=> $a->id;
        })->values();
    }
}
