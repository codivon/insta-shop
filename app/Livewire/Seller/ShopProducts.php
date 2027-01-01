<?php

namespace App\Livewire\Seller;

use App\Models\BumpPlan;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBump;
use App\Models\Shop;
use App\Models\Wallet;
use App\Support\ActivityLogger;
use App\Support\Bump\BumpService;
use App\Support\Fmt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/**
 * ناحیهٔ محصولات صفحهٔ «فروشگاه من» — فرزند #[Lazy] جدای از پوستهٔ ثابت
 * صفحهٔ فروشگاه (split R2-3).
 *
 * The shop page shell (header, shop card, 3 shortcut buttons and the
 * STATIC search field) renders INSTANTLY on the parent ShopIndex. Only
 * this data-heavy child — the list-driving filters (category chips +
 * status/stock/special segmented controls), product rows, per-row
 * actions (نردبان / انتشار / ویرایش / حذف), infinite-scroll load-more
 * and the bump purchase modal — streams in after page load with its own
 * same-height skeleton.
 *
 * The search state stays on the PARENT (the field is static per client)
 * and arrives as the #[Reactive] $search prop — the attribute is REQUIRED:
 * without it a child prop only binds at mount and later parent re-renders
 * (every debounced keystroke) never reach the child, so the list never
 * filtered. #[Reactive] re-feeds the prop on each parent render and fires
 * the updating()/updated() hooks for it — همان الگوی HomeFeed مشتری.
 * updating() resets pagination when any filter (incl. the prop) changes,
 * preserving the previous filtering semantics — همان الگوی OrdersList.
 *
 * IMPORTANT: #[Lazy] children render via /livewire/update which BYPASSES
 * panel.auth → render() null-guards (redirect seller.login + skeleton
 * view) and shop() keeps the «new Shop» transit shell so an
 * expired-session commit can never TypeError.
 */
#[Lazy]
class ShopProducts extends Component
{
    /** Passed down from the static shell — the search field lives there.
     *  #[Reactive] = re-applied on EVERY parent render (B2 fix: prop-only
     *  binding happens once at mount, so the list never filtered); the
     *  child never writes this prop back (resetFilters asks the parent via
     *  the shop-clear-search event) → no feedback loop. */
    #[Reactive]
    public string $search = '';

    /** List-driving filters — the controls that drive ONLY this list live here. */
    public int $categoryFilter = 0;          // 0 = all categories

    public string $statusFilter = 'all';     // all|published|draft

    public string $stockFilter = 'all';      // all|in|out

    public string $specialFilter = 'all';    // all|special|plain  (فروش ویژه)

    /** Lazy load (infinite scroll) */
    public int $perPage = 8;

    public bool $hasMore = true;

    private int $lastLoadAt = 0;

    /* ── bump purchase confirm modal (v0.25.0 — از صفحهٔ نردبان به کارت محصول منتقل شد) ── */
    public bool $buyOpen = false;

    public ?int $buyProductId = null;

    public ?int $buyPlanId = null;

    /* ── v0.89.0 — «لینک فروش» (share link) modal ── */
    public ?int $shareProductId = null;

    public function openShare(int $productId): void
    {
        $this->shareProductId = $productId;
    }

    public function closeShare(): void
    {
        $this->shareProductId = null;
    }

    public function getShareUrlProperty(): string
    {
        return $this->shareProductId
            ? route('product.landing', ['productId' => $this->shareProductId])
            : '';
    }

    public function placeholder()
    {
        return view('livewire.partials.shop-products-skeleton');
    }

    /** Reset pagination when any filter (incl. the $search prop) changes. */
    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'categoryFilter', 'statusFilter', 'stockFilter', 'specialFilter'], true)) {
            $this->perPage = 8;
            $this->hasMore = true;
        }
    }

    /** Triggered by the IntersectionObserver sentinel at the bottom of the list. */
    #[On('shop-load-more')]
    public function loadMore(): void
    {
        $now = (int) (microtime(true) * 1000);

        if ($now - $this->lastLoadAt < 500) {
            return;
        }

        $this->lastLoadAt = $now;
        $this->perPage += 8;
    }

    /**
     * The single shop of the logged-in seller.
     * null-seller guard: redirect to login instead of TypeError (v0.36.0).
     */
    protected function shop(): Shop
    {
        return once(function (): Shop {
            $seller = auth('seller')->user();

            if (! $seller) {
                // نشست فروشنده منقضی شده (کامیت Lazy از مسیر update که
                // میدل‌ور panel.auth را رد نمی‌کند عبور می‌کند) — به شیت
                // ورود هدایت می‌شویم؛ «new Shop» فقط پوستهٔ گذراست تا کامیت
                // بدون TypeError تمام شود و ریدایرکت اعمال شود.
                $this->redirect(route('seller.login'), navigate: true);

                return new Shop;
            }

            return Shop::ensureForSeller($seller);
        });
    }

    /* ───────────── product bump purchase (v0.25.0) ───────────── */

    /** Product card «نردبان» button → the plan-choice modal. */
    public function openBuy(int $productId): void
    {
        if (! BumpService::enabled()) {
            return;
        }

        $product = $this->findOwnedProduct($productId);

        if ($product->status !== Product::STATUS_PUBLISHED) {
            return; // only published products can ride the bump
        }

        $this->resetErrorBag();
        $this->buyProductId = $productId;
        $this->buyPlanId = BumpService::plans()->first()?->id;
        $this->buyOpen = true;
    }

    public function closeBuy(): void
    {
        $this->buyOpen = false;
        $this->buyProductId = null;
        $this->buyPlanId = null;
        $this->resetErrorBag();
    }

    public function setBuyPlan(int $planId): void
    {
        $this->buyPlanId = BumpService::plans()->contains('id', $planId) ? $planId : $this->buyPlanId;
    }

    /** Confirm modal → debit the wallet and start/extend the product bump. */
    public function confirmBuy(): void
    {
        $seller = auth('seller')->user();

        $product = $this->buyProductId !== null
            ? Product::query()->where('shop_id', $this->shop()->id)->find($this->buyProductId)
            : null;

        $plan = BumpPlan::query()->where('is_active', true)->find($this->buyPlanId);

        if ($seller === null || $product === null || $plan === null) {
            $this->closeBuy();

            return;
        }

        [$ok, $row, $error] = BumpService::purchaseFromWallet($seller, $product, $plan);

        if (! $ok) {
            $this->addError('buy', $error ?? 'خرید نردبان انجام نشد.');

            return;
        }

        ActivityLogger::log(
            'bump.purchased',
            'فروشنده @'.($seller->instagram_username ?: $seller->phone).' محصول «'.$product->name.'» را با طرح «'.$plan->title.'» ('.$plan->daysLabel().') نردبان کرد — '.Fmt::money($row->price_paid),
            subject: $row,
            after: ['product_id' => $product->id, 'bump_plan_id' => $plan->id, 'ends_at' => $row->ends_at->toDateTimeString()],
        );

        $this->buyOpen = false;
        $this->buyProductId = null;
        $this->buyPlanId = null;

        // فرزندِ صفحه است — فلش والد با کامیت فرزند رندر نمی‌شود؛
        // بازخورد را با توست سراسری می‌دهیم (جای session('shop-flash')).
        $this->dispatch('panel-toast', message: 'نردبان «'.$product->name.'» فعال شد 🚀 مبلغ از کیف پول شما کسر شد.', type: 'success');
    }

    /** The plan chosen in the confirm modal (for the price preview). */
    public function getBuyPlanProperty(): ?BumpPlan
    {
        return $this->buyPlanId !== null ? BumpPlan::query()->find($this->buyPlanId) : null;
    }

    /** The product currently in the confirm modal. */
    public function getBuyProductProperty(): ?Product
    {
        return $this->buyProductId !== null
            ? Product::query()->with('mainImage')->where('shop_id', $this->shop()->id)->find($this->buyProductId)
            : null;
    }

    public function togglePublish(int $productId): void
    {
        $product = $this->findOwnedProduct($productId);

        $product->update([
            'status' => $product->status === 'published' ? 'draft' : 'published',
        ]);
    }

    public function removeProduct(int $productId): void
    {
        $product = Product::query()->with('images')->find($productId);

        if (! $product || $product->shop_id !== $this->shop()->id) {
            return;
        }

        $wasRoot = $product->canonical_product_id === null;

        foreach ($product->images as $image) {
            $image->deleteFile();
        }

        // v0.83.0 — اگر فروشندگان دیگری با «شما هم بفروشید» به این کالا پیوسته
        // باشند، قدیمی‌ترین عضو به‌جای ریشه می‌نشیند و گروه کاتالوگ نمی‌شکند.
        $successorId = $product->deleteWithCatalogHandover();

        // PERF: discount-form sheet + filters picker cache per-shop data
        Cache::forget('ip:df:products:'.((int) $product->shop_id).':v2');
        Cache::forget('ip:filters:data:'.((int) $product->shop_id).':v1');

        if ($successorId !== null) {
            $successor = Product::query()->find($successorId);

            ActivityLogger::log(
                'catalog.ownership_transferred',
                'کالای «'.$product->name.'» توسط فروشگاه «'.($this->shop()->name ?: '—').'» حذف شد؛ مالکیتِ کاتالوگ به اولین فروشندهٔ پیوسته «'.($successor?->shop?->name ?: '—').'» منتقل شد.',
                subject: $successor,
                before: ['root_product_id' => $product->id],
                after: ['root_product_id' => $successor?->id],
            );
        }

        // فرزندِ صفحه است — فلش والد با کامیت فرزند رندر نمی‌شود؛
        // بازخورد را با توست سراسری می‌دهیم (جای session('shop-flash')).
        $this->dispatch('panel-toast', message: $successorId !== null
            ? 'محصول حذف شد — فروشندگانِ پیوسته به این کالا به اولین فروشنده منتقل شدند.'
            : ($wasRoot ? 'محصول حذف شد.' : 'فروش شما از این کالا حذف شد.'), type: 'success');
    }

    public function resetFilters(): void
    {
        $this->categoryFilter = 0;
        $this->statusFilter = 'all';
        $this->stockFilter = 'all';
        $this->specialFilter = 'all';
        $this->perPage = 8;
        $this->hasMore = true;

        // جستجو روی پوستهٔ ثابت والد است — با رویداد پاک می‌شود تا prop
        // تازه به این فرزند برسد (همان رفتار قبلی «حذف فیلترها»).
        $this->dispatch('shop-clear-search');
    }

    // ── Computed data ────────────────────────────────────────────────

    /** Global categories present among this shop's published products (filter chips). */
    public function getCategoriesProperty(): Collection
    {
        return $this->shop()
            ->usedCategories()
            ->get(['categories.id', 'categories.name'])
            ->map(fn ($cat) => (object) [
                'id' => (int) $cat->id,
                'name' => $cat->name,
                'products_count' => (int) $cat->shop_products_count,
            ]);
    }

    public function getProductsProperty(): Collection
    {
        $total = $this->filteredQuery()->count();

        $rows = $this->filteredQuery()
            ->with(['mainImage', 'category'])
            ->latest()
            ->limit(min(max($this->perPage, 1), 60))
            ->get();

        $this->hasMore = $total > min(max($this->perPage, 1), 60);

        return $rows;
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.shop-products-skeleton');
        }

        return view('livewire.seller.shop-products', [
            'categories' => $this->categories,
            'products' => $this->products,
            'bumpEnabled' => BumpService::enabled(),
            'bumpPlans' => BumpService::plans(),
            'bumpedProductIds' => ProductBump::activeProductIds((int) $seller->id),
            'walletBalance' => (int) Wallet::ensureForSeller($seller->id)->balance,
            'buyProduct' => $this->buyProduct,
            'buyPlan' => $this->buyPlan,
        ]);
    }

    // ── Helpers ──────────────────────────────────────────────────────

    private function findOwnedProduct(int $productId): Product
    {
        $product = Product::query()->findOrFail($productId);

        abort_unless($product->shop_id === $this->shop()->id, 404);

        return $product;
    }

    private function filteredQuery(): Builder
    {
        $query = Product::query()->where('shop_id', $this->shop()->id);

        if ($this->search !== '') {
            $query->where('name', 'like', '%'.$this->search.'%');
        }

        if ($this->categoryFilter !== 0) {
            $query->whereIn('category_id', Category::subtreeIds($this->categoryFilter));
        }

        if ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->stockFilter === 'in') {
            $query->where('stock', '>', 0);
        } elseif ($this->stockFilter === 'out') {
            $query->where('stock', 0);
        }

        if ($this->specialFilter === 'special') {
            $query->where('is_special', true);
        } elseif ($this->specialFilter === 'plain') {
            $query->where('is_special', false);
        }

        return $query;
    }
}
