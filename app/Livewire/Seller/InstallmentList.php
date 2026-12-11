<?php

namespace App\Livewire\Seller;

use App\Models\Category;
use App\Models\InstallmentExclusion;
use App\Models\Product;
use App\Models\Shop;
use App\Support\ActivityLogger;
use App\Support\Fmt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Lazy;
use Livewire\Component;

/**
 * ناحیهٔ دادهٔ صفحهٔ «محصولات مستثنی اقساطی» — فرزند #[Lazy] جدای از
 * خودِ صفحه (sweep R2-6a).
 *
 * Owns the product rows AND the list-driving controls (live search,
 * status filter, sort, category chips, bulk exclude/restore, per-row
 * toggle, infinite-scroll load-more) — every control here directly
 * drives the query, so it moved into the child with the list; the
 * static shell (header, guidance, intro card) stayed in the parent and
 * renders instantly — «هدر، عنوان‌ها، متن‌ها، دکمه‌ها، فیلدها جزو
 * موارد ثابت هستند».
 *
 * IMPORTANT: #[Lazy] children render via /livewire/update which BYPASSES
 * panel.auth → every commit must null-guard the seller (redirect to the
 * login sheet + return the skeleton, never a TypeError).
 */
#[Lazy]
class InstallmentList extends Component
{
    public int $shopId = 0;

    /** جستجوی زندهٔ نام محصول (لاتین/فارسی هر دو با like ساده). */
    public string $search = '';

    /** all | allowed | excluded — وضعیت اقساطی بودن. */
    public string $filter = 'all';

    public int $categoryFilter = 0;

    /** new | old | expensive | cheap. */
    public string $sort = 'new';

    public int $perPage = 12;

    public bool $hasMore = true;

    public function placeholder()
    {
        return view('livewire.partials.installment-list-skeleton');
    }

    public function updatedSearch(): void
    {
        $this->resetPaging();
    }

    public function updatedFilter(): void
    {
        $this->resetPaging();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPaging();
    }

    public function updatedSort(): void
    {
        $this->resetPaging();
    }

    private function resetPaging(): void
    {
        $this->perPage = 12;
        $this->hasMore = true;
    }

    public function loadMore(): void
    {
        if (! $this->hasMore) {
            return;
        }

        $this->perPage += 12;
    }

    /**
     * v0.32.0 — «محصولات مستثنی اقساطی»: a product the seller does NOT
     * want to sell through the installment gateways. Toggling is one tap
     * and the effect is immediate — the product-page badge disappears and
     * checkout names the product in the eligibility modal.
     */
    public function toggleExclusion(int $productId): void
    {
        if (! $this->sellerGuard()) {
            return;
        }

        $product = Product::query()->find($productId);

        if (! $product || $product->shop_id !== $this->shopId) {
            return;
        }

        $sellerId = (int) auth('seller')->id();
        $existing = InstallmentExclusion::query()
            ->where('seller_id', $sellerId)
            ->where('product_id', $productId)
            ->first();

        if ($existing) {
            $existing->delete();

            ActivityLogger::log(
                'installment.restored',
                'محصول «'.$product->name.'» دوباره به خرید اقساطی برگشت',
                subject: $product,
            );

            $this->dispatch('panel-toast', message: '«'.$product->name.'» دوباره قابل خرید اقساطی شد. ✅', type: 'success');
        } else {
            InstallmentExclusion::query()->create([
                'seller_id' => $sellerId,
                'product_id' => $productId,
            ]);

            ActivityLogger::log(
                'installment.excluded',
                'محصول «'.$product->name.'» از خرید اقساطی مستثنی شد',
                subject: $product,
            );

            $this->dispatch('panel-toast', message: '«'.$product->name.'» از خرید اقساطی مستثنی شد.', type: 'success');
        }
    }

    /**
     * استثنا کردن همهٔ محصولاتِ نتایج فعلی (جستجو/فیلتر جاری) — one shot.
     */
    public function excludeFiltered(): void
    {
        if (! $this->sellerGuard()) {
            return;
        }

        $ids = $this->filteredQuery()->pluck('products.id')->all();
        $sellerId = (int) auth('seller')->id();

        $already = InstallmentExclusion::idsForSeller($sellerId);
        $fresh = array_values(array_diff($ids, $already));

        foreach ($fresh as $productId) {
            InstallmentExclusion::query()->create([
                'seller_id' => $sellerId,
                'product_id' => (int) $productId,
            ]);
        }

        if ($fresh !== []) {
            ActivityLogger::log(
                'installment.excluded',
                Fmt::toFa(count($fresh)).' محصول از خرید اقساطی مستثنی شدند (گروهی)',
            );

            $this->dispatch('panel-toast', message: Fmt::toFa(count($fresh)).' محصول از خرید اقساطی مستثنی شد. ✅', type: 'success');
        } else {
            $this->dispatch('panel-toast', message: 'همهٔ محصولات نتایج فعلی قبلاً مستثنی شده‌اند.');
        }
    }

    /**
     * برگرداندن همهٔ محصولاتِ نتایج فعلی به خرید اقساطی — one shot.
     */
    public function restoreFiltered(): void
    {
        if (! $this->sellerGuard()) {
            return;
        }

        $ids = $this->filteredQuery()->pluck('products.id')->all();
        $sellerId = (int) auth('seller')->id();

        $removed = InstallmentExclusion::query()
            ->where('seller_id', $sellerId)
            ->whereIn('product_id', $ids)
            ->count();

        InstallmentExclusion::query()
            ->where('seller_id', $sellerId)
            ->whereIn('product_id', $ids)
            ->delete();

        if ($removed > 0) {
            ActivityLogger::log(
                'installment.restored',
                Fmt::toFa($removed).' محصول به خرید اقساطی برگشت (گروهی)',
            );

            $this->dispatch('panel-toast', message: Fmt::toFa($removed).' محصول دوباره قابل خرید اقساطی شد. ✅', type: 'success');
        } else {
            $this->dispatch('panel-toast', message: 'در نتایج فعلی محصول مستثنی‌شده‌ای نیست.');
        }
    }

    // ── Computed data ────────────────────────────────────────────────

    public function getStatsProperty(): array
    {
        $excluded = count($this->exclusionIds);
        $total = Product::query()->where('shop_id', $this->shopId)->count();

        return [
            'total' => $total,
            'excluded' => $excluded,
            'allowed' => max(0, $total - $excluded),
        ];
    }

    /** Global categories present among this shop's products (filter chips). */
    public function getCategoriesProperty(): Collection
    {
        $shop = Shop::query()->find($this->shopId);

        if (! $shop) {
            return collect();
        }

        return $shop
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
        $limit = min(max($this->perPage, 1), 60);

        // PERF: filteredQuery یک‌بار ساخته می‌شود؛ برای شمارش کل از کلون استفاده
        // می‌کنیم تا ساخت کوئری (subtreeIds / exclusionIds) تکرار نشود.
        $query = $this->filteredQuery();
        $total = (clone $query)->count();

        $rows = $query
            ->with(['mainImage', 'category'])
            ->limit($limit)
            ->get();

        $this->hasMore = $total > $limit;

        return $rows;
    }

    /** استثناهای فروشنده — computed مِمویز: یک‌بار در هر ریکوئست خوانده می‌شود. */
    public function getExclusionIdsProperty(): array
    {
        return InstallmentExclusion::idsForSeller((int) auth('seller')->id());
    }

    /** The exclusion ids of the loaded rows only — the blade checks membership. */
    public function getExcludedIdsProperty(): array
    {
        return $this->exclusionIds;
    }

    private function filteredQuery(): Builder
    {
        $query = Product::query()->where('products.shop_id', $this->shopId);

        if ($this->search !== '') {
            $query->where('products.name', 'like', '%'.$this->search.'%');
        }

        if ($this->categoryFilter !== 0) {
            $query->whereIn('products.category_id', Category::subtreeIds($this->categoryFilter));
        }

        $excludedIds = $this->exclusionIds;

        if ($this->filter === 'excluded') {
            $query->whereIn('products.id', $excludedIds ?: [0]);
        } elseif ($this->filter === 'allowed') {
            $query->whereNotIn('products.id', $excludedIds ?: [0]);
        }

        return match ($this->sort) {
            'old' => $query->oldest(),
            'expensive' => $query->orderByDesc('products.price'),
            'cheap' => $query->orderBy('products.price'),
            default => $query->latest('products.id'),
        };
    }

    /**
     * گارد نشست منقضی روی مسیر update (کامیت‌ها میدل‌ور panel.auth را
     * رد نمی‌کنند) — اکشن‌های تغییردهنده داده نباید بی‌احراز هویت اجرا شوند.
     */
    private function sellerGuard(): bool
    {
        if (auth('seller')->user() === null) {
            $this->redirect(route('seller.login'), navigate: true);

            return false;
        }

        return true;
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.installment-list-skeleton');
        }

        return view('livewire.seller.installment-list', [
            'stats' => $this->stats,
            'categories' => $this->categories,
            'products' => $this->products,
            'excludedIds' => $this->excludedIds,
        ]);
    }
}
