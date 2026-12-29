<?php

namespace Tests\Feature;

use App\Livewire\Storefront\StorefrontShow;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\CreatesCheckoutFixtures;
use Tests\TestCase;

/**
 * v0.74.0 — the four storefront sliders (جدیدترین / تخفیف‌دار / پربازدید /
 * فروش ویژه) are served by ONE windowed UNION query (StorefrontShow::strips())
 * instead of four separate product fetches.
 *
 * These tests pin the MERGED query to the legacy per-strip semantics:
 *   newest    → latest() , 10
 *   discounted → compare_at_price > price AND price > 0, (diff desc, latest), 10
 *   popular   → views > 0, (views desc, latest), 10
 *   special   → is_special AND window open, (ends null LAST, ends asc, latest), 10
 *
 * Distinct created_at minutes make the legacy order well-defined, so the
 * first test can demand EXACT id-order parity. A second, degenerate batch
 * (all rows one second) demands determinism + the id-asc tie-break (the
 * legacy un-tie-broken filesort order is engine-plan-dependent and cannot
 * be pinned). variants_count, the special-window edge cases and the
 * ONLY_FULL_GROUP_BY-safe usedCategories() (v0.74.0 500-fix) are covered
 * here as well.
 */
class StorefrontStripsMergeTest extends TestCase
{
    use CreatesCheckoutFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resetModelStaticMemos();
    }

    /* ────────────── fixture helpers ────────────── */

    /** Publish a product and pin its created_at / views / special flags on the table row. */
    private function makeProduct(Shop $shop, string $name, array $overrides = []): Product
    {
        $product = Product::create([
            'shop_id' => $shop->id,
            'name' => $name,
            'status' => 'published',
            'type' => $overrides['type'] ?? Product::TYPE_PHYSICAL,
            'price' => $overrides['price'] ?? 50000,
            'compare_at_price' => $overrides['compare_at_price'] ?? 0,
            'stock' => $overrides['stock'] ?? 5,
            'weight_grams' => 0,
        ]);

        $row = [];

        if (array_key_exists('created_at', $overrides)) {
            $row['created_at'] = $overrides['created_at'];
        }

        if (array_key_exists('views', $overrides)) {
            $row['views'] = $overrides['views'];
        }

        if (array_key_exists('is_special', $overrides)) {
            $row['is_special'] = $overrides['is_special'];
        }

        if (array_key_exists('special_ends_at', $overrides)) {
            $row['special_ends_at'] = $overrides['special_ends_at'];
        }

        if ($row !== []) {
            DB::table('products')->where('id', $product->id)->update($row);
        }

        return $product->refresh();
    }

    /** The four strip computed properties, off a component with the shop injected (guest context). */
    private function stripsFor(Shop $shop): array
    {
        // Fresh instance each call = fresh strips memo; injecting the shop
        // avoids mount()'s re-resolution + visit counter side effects.
        $component = app(StorefrontShow::class);
        $component->shop = $shop;

        return [
            'newest' => $component->getNewestProperty(),
            'discounted' => $component->getDiscountedProperty(),
            'popular' => $component->getPopularProperty(),
            'special' => $component->getSpecialProperty(),
        ];
    }

    /** Legacy per-strip logic (pre-merge) — the parity reference. */
    private function legacyIds(Shop $shop, string $kind, int $limit = 10): array
    {
        $base = Product::query()
            ->where('shop_id', $shop->id)
            ->where('status', 'published');

        $query = match ($kind) {
            'newest' => $base->latest(),
            'discounted' => $base
                ->whereColumn('compare_at_price', '>', 'price')
                ->where('price', '>', 0)
                ->orderByRaw('(compare_at_price - price) desc')
                ->latest(),
            'popular' => $base
                ->where('views', '>', 0)
                ->orderByDesc('views')
                ->latest(),
            'special' => $base
                ->where('is_special', true)
                ->where(fn ($w) => $w->whereNull('special_ends_at')->orWhere('special_ends_at', '>', now()))
                ->orderByRaw('special_ends_at IS NULL, special_ends_at ASC')
                ->latest(),
        };

        return $query->limit($limit)->get(['id'])->pluck('id')->all();
    }

    /* ────────────── tests ────────────── */

    public function test_merged_strips_match_legacy_semantics_with_real_timestamps(): void
    {
        $fixture = $this->createShopFixture();
        $shop = $fixture['shop'];
        $base = now()->subDays(3);

        // The fixture's own product (created_at = NOW) must not outrank the
        // pinned batch — pin it to the same timeline's minute 0.
        DB::table('products')->where('id', $fixture['product']->id)->update(['created_at' => $base]);

        // 14 products spread across every category of the four strips,
        // each with a DISTINCT minute — the legacy order is well-defined.
        $this->makeProduct($shop, 'plain-1', ['created_at' => $base->copy()->addMinutes(1)]);
        $this->makeProduct($shop, 'plain-2', ['created_at' => $base->copy()->addMinutes(2)]);
        $this->makeProduct($shop, 'disc-1', ['created_at' => $base->copy()->addMinutes(3), 'price' => 30000, 'compare_at_price' => 60000]); // diff 30000
        $this->makeProduct($shop, 'disc-2', ['created_at' => $base->copy()->addMinutes(4), 'price' => 40000, 'compare_at_price' => 50000]); // diff 10000
        $this->makeProduct($shop, 'disc-not-real', ['created_at' => $base->copy()->addMinutes(5), 'price' => 50000, 'compare_at_price' => 50000]); // equal → NOT discounted
        $this->makeProduct($shop, 'disc-cheap-free', ['created_at' => $base->copy()->addMinutes(6), 'price' => 0, 'compare_at_price' => 90000]); // price 0 → NOT discounted
        $this->makeProduct($shop, 'pop-1', ['created_at' => $base->copy()->addMinutes(7), 'views' => 100]);
        $this->makeProduct($shop, 'pop-2', ['created_at' => $base->copy()->addMinutes(8), 'views' => 7]);
        $this->makeProduct($shop, 'pop-zero-views', ['created_at' => $base->copy()->addMinutes(9), 'views' => 0]);
        $this->makeProduct($shop, 'special-open-1', ['created_at' => $base->copy()->addMinutes(10), 'is_special' => true, 'special_ends_at' => now()->addDays(2)]);
        $this->makeProduct($shop, 'special-open-2', ['created_at' => $base->copy()->addMinutes(11), 'is_special' => true, 'special_ends_at' => now()->addDays(1)]); // sooner ends → FIRST
        $this->makeProduct($shop, 'special-expired', ['created_at' => $base->copy()->addMinutes(12), 'is_special' => true, 'special_ends_at' => now()->subHour()]); // window closed
        $this->makeProduct($shop, 'special-null-end', ['created_at' => $base->copy()->addMinutes(13), 'is_special' => true, 'special_ends_at' => null]); // open forever → LAST
        $this->makeProduct($shop, 'plain-3', ['created_at' => $base->copy()->addMinutes(14)]);

        $strips = $this->stripsFor($shop);

        /* newest — every strip ≤ 10, exact legacy parity */
        $this->assertSame($this->legacyIds($shop, 'newest'), $strips['newest']->pluck('id')->all(), 'newest strip must match the legacy latest()-limit(10) semantics');
        $this->assertCount(10, $strips['newest']);
        $this->assertSame('plain-3', $strips['newest']->first()->name, 'newest = the last-created product first');

        /* discounted — only REAL discounts, biggest difference first */
        $this->assertSame(
            ['disc-1', 'disc-2'],
            $strips['discounted']->pluck('name')->all(),
            'discounted strip: diff desc order, no equal-price and no free-price rows',
        );

        /* popular — views > 0, views desc */
        $this->assertSame(
            ['pop-1', 'pop-2'],
            $strips['popular']->pluck('name')->all(),
            'popular strip: views desc, zero-views excluded',
        );

        /* special — open windows only; sooner deadline first; null-end LAST; expired gone */
        $this->assertSame(
            ['special-open-2', 'special-open-1', 'special-null-end'],
            $strips['special']->pluck('name')->all(),
            'special strip: sooner ends first, null-end last, expired excluded',
        );
    }

    public function test_each_strip_is_capped_at_ten_rows(): void
    {
        $fixture = $this->createShopFixture();
        $shop = $fixture['shop'];
        $base = now()->subDays(2);

        for ($i = 1; $i <= 14; $i++) {
            $this->makeProduct($shop, 'disc-'.$i, [
                'created_at' => $base->copy()->addMinutes($i),
                'price' => 10000 * $i,
                'compare_at_price' => 10000 * $i + 5000 * $i, // growing diff → deterministic order
            ]);
        }

        $strips = $this->stripsFor($shop);

        $this->assertCount(10, $strips['discounted']);
        $this->assertSame(
            range(14, 5), // diff grows with i → top-10 = i 14…5 (id asc breaks no tie: all distinct diffs)
            $strips['discounted']->map(fn (Product $p) => (int) str_replace('disc-', '', $p->name))->all(),
        );
        $this->assertTrue($strips['discounted']->pluck('price')->every(fn ($v) => $v > 0));
    }

    public function test_variants_count_rides_the_merged_query(): void
    {
        $fixture = $this->createShopFixture();
        $shop = $fixture['shop'];
        $base = now()->subDays(1);

        $varianted = $this->makeProduct($shop, 'varianted', ['created_at' => $base->copy()->addMinutes(1)]);
        $simple = $this->makeProduct($shop, 'simple', ['created_at' => $base->copy()->addMinutes(2)]);

        foreach ([1, 2, 3] as $i) {
            $varianted->variants()->create([
                'price' => 60000,
                'stock' => 3,
                'discount_percent' => 0,
                'max_purchase' => 0,
                'min_purchase' => 0,
                'status' => 'active',
                'sort' => $i,
            ]);
        }

        $varianted->variants()->create([ // inactive → must NOT be counted
            'price' => 60000,
            'stock' => 3,
            'discount_percent' => 0,
            'max_purchase' => 0,
            'min_purchase' => 0,
            'status' => 'inactive',
            'sort' => 9,
        ]);

        $varianted->syncAggregates();

        $strips = $this->stripsFor($shop);

        $this->assertSame(3, $strips['newest']->firstWhere('id', $varianted->id)->variants_count, 'active variants counted (inactive ignored)');
        $this->assertSame(0, (int) $strips['newest']->firstWhere('id', $simple->id)->variants_count);
    }

    public function test_degenerate_same_second_batch_stays_deterministic_with_catalog_order_ties(): void
    {
        $fixture = $this->createShopFixture();
        $shop = $fixture['shop'];
        $sameSecond = Carbon::parse('2026-12-29 09:14:16');

        for ($i = 1; $i <= 12; $i++) {
            $this->makeProduct($shop, 'tied-'.$i, ['created_at' => $sameSecond]);
        }

        $strips = $this->stripsFor($shop);
        $again = $this->stripsFor($shop);

        foreach (['newest', 'discounted', 'popular', 'special'] as $kind) {
            $this->assertSame(
                $strips[$kind]->pluck('id')->all(),
                $again[$kind]->pluck('id')->all(),
                "{$kind} strip must be deterministic for tied created_at",
            );
        }

        // The id-asc tie-break: among equal created_at the OLDEST catalog
        // rows come first (what the legacy filesort actually returned).
        $this->assertSame(
            $shop->products()->where('status', 'published')->orderBy('id')->limit(10)->pluck('id')->all(),
            $strips['newest']->pluck('id')->all(),
            'newest tie order = catalog (id asc) order',
        );
    }

    public function test_used_categories_are_only_full_group_by_safe_and_correct(): void
    {
        $fixture = $this->createShopFixture();
        $shop = $fixture['shop'];

        $catA = Category::create(['name' => 'دسته الف', 'sort' => 1]);
        $catB = Category::create(['name' => 'دسته ب', 'sort' => 2]);
        Category::create(['name' => 'دسته استفاده‌نشده', 'sort' => 3]);

        foreach ([$catA, $catA, $catB] as $cat) { // A twice, B once
            $p = $this->makeProduct($shop, 'کالا دسته‌دار', ['price' => 10000, 'stock' => 1]);
            DB::table('products')->where('id', $p->id)->update(['category_id' => $cat->id]);
        }

        $rows = $shop->usedCategories()->get();

        $this->assertCount(2, $rows, 'only categories actually used by this shop');
        $this->assertSame(['دسته الف', 'دسته ب'], $rows->pluck('name')->all(), 'ordered by sort then id');
        $this->assertSame([2, 1], $rows->pluck('shop_products_count')->map(fn ($c) => (int) $c)->all(), 'per-shop published counts');
    }

    public function test_storefront_page_renders_with_the_merged_strips(): void
    {
        $fixture = $this->createShopFixture();
        $this->activateShopSubscription($fixture['seller']);

        $this->makeProduct($fixture['shop'], 'اسلایدر قابل مشاهده', [
            'created_at' => now()->subMinutes(5),
            'price' => 20000,
            'compare_at_price' => 40000,
            'views' => 3,
        ]);

        $handle = $fixture['seller']->instagram_username;

        $this->get('/shop/'.$handle)
            ->assertOk('storefront must render with the merged strip query')
            ->assertSee('جدیدترین محصولات')
            ->assertSee('اسلایدر قابل مشاهده');
    }
}
