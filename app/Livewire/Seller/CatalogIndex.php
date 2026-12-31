<?php

namespace App\Livewire\Seller;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Shop;
use App\Support\FaNorm;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Lazy;
use Livewire\Component;

/**
 * «کاتالوگ محصولات» (v0.78.0) — جلوگیری از محصول تکراری.
 *
 * فروشنده قبل از ساختن محصول، اینجا کالاهای موجودِ کل پلتفرم را با
 * جست‌وجوی متنیِ نرمال‌شده (ی/ک عربی، نیم‌فاصله، ارقام) و فیلتر دسته
 * بررسی می‌کند؛ اگر کالا از قبل بود، با «شما هم بفروشید» به آن می‌پیوندد
 * و فقط تنوع‌های خودش را اضافه می‌کند — به‌جای ساختن محصول تکراری.
 *
 * نمایش گروه‌محور است: هر گروه کاتالوگ (ریشه) فقط یک کارت می‌گیرد؛ اگر
 * جست‌وجو به «عضو» بخورد (عنوان متفاوت همان کالا)، به ریشه تا می‌شود
 * تا همان کالا یک‌بار با بجِ «N فروشنده» دیده شود.
 *
 * IMPORTANT: #[Lazy] children render via /livewire/update which BYPASSES
 * panel.auth → render() null-guards (redirect seller.login + skeleton)
 * همان الگوی ShopProducts — نشست منقضی هرگز TypeError نمی‌سازد.
 *
 * #[Layout] (v0.79.0): بدون این attribute، Livewire روی لایوتِ پیشفرضِ
 * خودش («layouts::app» — که در این پروژه وجود ندارد) می‌افتد و صفحهٔ
 * کاتالوگ روی هاست با خطای «View [app] not found» می‌مُرد؛ همهٔ صفحات
 * دیگر اپ فروشنده همین لایوت را صریح می‌گذارند.
 */
#[Layout('layouts.seller-slot')]
#[Lazy]
class CatalogIndex extends Component
{
    public string $search = '';

    /** 0 = همهٔ دسته‌ها؛ وگرنه کل زیردرختِ این دستهٔ سراسری. */
    public int $categoryId = 0;

    /** newest | cheap | expensive | sellers */
    public string $sort = 'newest';

    public int $perPage = 8;

    /** هر تغییری در فیلترها، پنجرهٔ اسکرول از سر شروع می‌شود. */
    public function updatingSearch(): void
    {
        $this->perPage = 8;
    }

    public function updatingCategoryId(): void
    {
        $this->perPage = 8;
    }

    public function updatingSort(): void
    {
        $this->perPage = 8;
    }

    public function loadMore(): void
    {
        $this->perPage = min($this->perPage + 8, 64);
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی — مسیر Lazy از update می‌گذرد؛ هدایت به ورود
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.seller.catalog-index', [
                'rows' => collect(),
                'hasMore' => false,
                'sellerCounts' => collect(),
                'variantCounts' => collect(),
                'joinedMap' => collect(),
                'categories' => collect(),
            ])->title('کاتالوگ محصولات');
        }

        $shop = Shop::ensureForSeller($seller);

        return view('livewire.seller.catalog-index', $this->catalogRows($shop))
            ->title('کاتالوگ محصولات');
    }

    /* ══════════════════ query ══════════════════ */

    /**
     * ریشه‌های قابل‌پیوستن: فیزیکی + منتشرشده + فروشگاه فعال با فروشندهٔ
     * تأییدشده + متعلق به فروشگاه دیگر. (اشتراک فعال لازم نیست — هدف
     * کشف تکراری است، نه ویترین مشتری.)
     */
    private function joinableRoots(Shop $shop): Builder
    {
        return Product::query()
            ->whereNull('canonical_product_id') // فقط ریشه‌های کاتالوگ
            ->where('status', Product::STATUS_PUBLISHED)
            ->where('type', Product::TYPE_PHYSICAL)
            ->where('products.shop_id', '!=', $shop->id)
            ->whereHas('shop', fn (Builder $q) => $q
                ->where('shops.status', 'active')
                ->whereHas('seller', fn (Builder $s) => $s->where('sellers.status', 'approved')));
    }

    /**
     * جست‌وجو به هر ردیفی (ریشه یا عضو) که بخورد تا می‌شود به ریشه.
     * «سونی» و «سوني» و «سونی‌اکسپریا» همه به یک نرمال می‌رسند.
     */
    private function matchedRootIds(Shop $shop): array
    {
        $norm = FaNorm::normalize($this->search);
        $tokens = FaNorm::tokens($this->search);

        if ($norm === '') {
            return [];
        }

        $matched = Product::query()
            ->where('status', Product::STATUS_PUBLISHED)
            ->where('type', Product::TYPE_PHYSICAL)
            ->where('shop_id', '!=', $shop->id)
            ->where(function (Builder $w) use ($norm, $tokens) {
                $w->where('name_norm', 'like', '%'.$norm.'%');

                foreach ($tokens as $token) {
                    $w->orWhere('name_norm', 'like', '%'.$token.'%');
                }
            })
            ->get(['id', 'canonical_product_id']);

        return $matched->map(fn (Product $p) => $p->rootId())
            ->unique()
            ->values()
            ->all();
    }

    private function catalogRows(Shop $shop): array
    {
        $query = $this->joinableRoots($shop);

        $term = trim($this->search);

        if ($term !== '') {
            $rootIds = $this->matchedRootIds($shop);
            $query->whereIn('products.id', $rootIds === [] ? [0] : $rootIds);
        }

        if ($this->categoryId > 0) {
            $query->whereIn('products.category_id', Category::subtreeIds($this->categoryId));
        }

        $query = match ($this->sort) {
            'cheap' => $query->orderBy('products.price')->orderByDesc('products.created_at')->orderByDesc('products.id'),
            'expensive' => $query->orderByDesc('products.price')->orderByDesc('products.created_at')->orderByDesc('products.id'),
            // «بیشترین فروشنده» — شمارِ اعضای منتشرشدهٔ هر ریشه (زیرکوئری
            // مرتب‌سازی؛ بدون GROUP BY → روی MariaDB سخت‌گیر هم بی‌خطر است)
            'sellers' => $query->orderByDesc(Product::query()
                ->from('products as pm')
                ->whereColumn('pm.canonical_product_id', 'products.id')
                ->where('pm.status', Product::STATUS_PUBLISHED)
                ->selectRaw('count(*)'))
                ->orderByDesc('products.created_at')->orderByDesc('products.id'),
            default => $query->orderByDesc('products.created_at')->orderByDesc('products.id'),
        };

        $query->with(['mainImage', 'category:id,name', 'shop:id,name,instagram_username,seller_id']);

        $rows = $query->limit($this->perPage + 1)->get();
        $hasMore = $rows->count() > $this->perPage;
        $rows = $rows->take($this->perPage);
        $ids = $rows->pluck('id')->all();

        /* ── تجمیع کارت‌ها: تعداد فروشندگان / تنوع‌ها / فروش فعلی شما ──
         * یک کوئری گروهی برای همهٔ کارت‌ها (بدون N+1). فقط ستونِ گروه‌شده
         * انتخاب می‌شود → ONLY_FULL_GROUP_BY روی MariaDB هم بی‌خطر است. */

        $sellerCounts = $ids === [] ? collect() : Product::query()
            ->whereIn('canonical_product_id', $ids)
            ->where('status', Product::STATUS_PUBLISHED)
            ->groupBy('canonical_product_id')
            ->selectRaw('canonical_product_id, count(*) as sellers')
            ->pluck('sellers', 'canonical_product_id');

        $variantCounts = $ids === [] ? collect() : ProductVariant::query()
            ->whereIn('product_id', $ids)
            ->where('status', 'active')
            ->groupBy('product_id')
            ->selectRaw('product_id, count(*) as variants')
            ->pluck('variants', 'product_id');

        $joinedMap = $ids === [] ? collect() : Product::query()
            ->where('shop_id', $shop->id)
            ->whereIn('canonical_product_id', $ids)
            ->get(['id', 'canonical_product_id'])
            ->pluck('id', 'canonical_product_id');

        return [
            'rows' => $rows,
            'hasMore' => $hasMore,
            'sellerCounts' => $sellerCounts,
            'variantCounts' => $variantCounts,
            'joinedMap' => $joinedMap,
            'categories' => Category::query()->whereNull('parent_id')->orderBy('sort')->orderBy('id')->get(['id', 'name']),
        ];
    }
}
