<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\BankCard;
use App\Models\Carrier;
use App\Models\Category;
use App\Models\Discount;
use App\Models\Favorite;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\ShopFilter;
use App\Models\Wallet;
use App\Support\ActivityLogger;
use App\Support\Fmt;
use App\Support\Phone;
use App\Support\SellerNotifier;
use App\Support\Sms\SmsTemplates;
use App\Support\Wallet\WalletService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Admin — shop SHOW page (v0.69.0 — owner request: «در پنل مدیریت و صفحه
 * مدیریت فروشگاه ها، وقتی روی فروشگاه ها کلیک میشه میخوام یک صفحه براش
 * درست کنی که همه اطلاعات رو در اون صفحه ببینیم هم به صورت تعداد و نمودار
 * … کل پنل فروشنده را باید بتونیم ببینیم، انگار که در پنل فروشنده هستیم.
 * حتی بتوانیم تراکنش کیف پول (افزایش و کاهش) ثبت کنیم»).
 *
 * The whole shop — seller-panel-style — in URL-persisted tabs:
 *
 *   overview  → identity + seller card + stat cards (محصولات/سفارش/مشتری/
 *               کیف پول) + 14-day sales chart + commission + status toggle
 *   products  → the shop's products with search + status filter
 *   orders    → orders that contain this shop's items (status filter)
 *   discounts → the shop's discount codes
 *   wallet    → balance + MANUAL admin increase/decrease + the full ledger
 *   catalog   → categories / carriers / filters / bank cards inventory
 *
 * The manual wallet entry goes through WalletService::adminAdjust —
 * lockForUpdate, never negative, in the seller's own ledger, with an
 * in-app notification + activity-log row.
 */
#[Layout('layouts.admin-slot')]
class ShopsShow extends Component
{
    use GuardsPermissions;
    use NotifiesOnValidation;

    protected static string $permission = 'admin.shops';

    public int $shopId = 0;

    #[Url]
    public string $tab = 'overview';

    #[Url]
    public string $productSearch = '';

    #[Url]
    public string $productStatus = 'all'; // all|published|draft

    #[Url]
    public string $orderStatus = 'all'; // all|pending|paid|failed|canceled

    public int $perPage = 12;

    public bool $hasMore = true;

    private int $lastLoadAt = 0;

    /* ── manual wallet adjustment form ── */
    public string $adjustDirection = 'deposit'; // deposit|withdraw

    public string $adjustAmount = '';

    public string $adjustNote = '';

    public bool $adjustOpen = false;

    public function mount(Shop $shop): void
    {
        $this->shopId = $shop->id;

        $valid = ['overview', 'products', 'orders', 'discounts', 'wallet', 'catalog'];

        if (! in_array($this->tab, $valid, true)) {
            $this->tab = 'overview';
        }

        if (! in_array($this->productStatus, ['all', 'published', 'draft'], true)) {
            $this->productStatus = 'all';
        }

        if (! in_array($this->orderStatus, array_merge(['all'], Order::STATUSES), true)) {
            $this->orderStatus = 'all';
        }
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['productSearch', 'productStatus', 'orderStatus'], true)) {
            $this->perPage = 12;
            $this->hasMore = true;
        }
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

    // ── Core ─────────────────────────────────────────────────────────

    public function getShopProperty(): ?Shop
    {
        return Shop::query()->with(['seller:id,full_name,instagram_username,status,phone,commission_type,commission_value'])->find($this->shopId);
    }

    /** The owning seller (null for orphaned shops). */
    public function getSellerProperty(): ?Seller
    {
        return $this->shop?->seller;
    }

    private function shopId(): int
    {
        return $this->shopId;
    }

    // ── Status toggle (same semantics as ShopsIndex::toggleStatus) ───

    public function toggleStatus(): void
    {
        $shop = $this->shop;

        if (! $shop) {
            return;
        }

        $shop->forceFill(['status' => $shop->status === 'active' ? 'paused' : 'active'])->save();

        // SECURITY (v0.20.0): remember WHO paused the shop — the seller
        // must not be able to flip it back from their own edit form.
        if ($shop->status === 'paused') {
            Setting::set('shops.admin_pause.'.$shop->id, '1');
        } else {
            Setting::forget('shops.admin_pause.'.$shop->id);
        }

        // seller notification: «وضعیت فروشگاه»
        SellerNotifier::notify(
            $shop->seller_id,
            'shop.status',
            $shop->status === 'active' ? 'فروشگاه شما فعال شد ✅' : 'فروشگاه شما موقتاً متوقف شد ⛔',
            $shop->status === 'active'
                ? 'فروشگاه «'.$shop->name.'» برای مشتریان قابل مشاهده است.'
                : 'فروشگاه «'.$shop->name.'» از دید مشتریان خارج شد — با پشتیبانی تماس بگیرید.',
            route('seller.shop.edit'),
            'store',
            $shop,
        );

        ActivityLogger::log(
            'shop.status',
            'فروشگاه «'.$shop->name.'» '.($shop->status === 'active' ? 'فعال شد' : 'موقتاً متوقف شد'),
            subject: $shop,
            after: ['status' => $shop->status],
        );

        $this->dispatch('panel-toast', type: 'success', message: 'فروشگاه «'.$shop->name.'» '.($shop->status === 'active' ? 'فعال شد.' : 'موقتاً متوقف شد و از دید مشتریان خارج است.'));

        // «فعال/توقف فروشگاه» SMS to the seller's own phone (best-effort)
        $seller = $shop->seller_id !== null ? Seller::query()->find($shop->seller_id) : null;

        if ($seller !== null && (string) $seller->phone !== '') {
            try {
                SmsTemplates::send('shop.status', (string) $seller->phone, [
                    'shop' => (string) $shop->name,
                    'status' => $shop->status === 'active' ? 'فعال شد' : 'موقتاً متوقف شد',
                ], 'seller');
            } catch (\Throwable $e) {
                logger()->warning('shop.status SMS failed: '.$e->getMessage());
            }
        }

        unset($this->shop);
    }

    // ── فروشندهٔ منتخب / امتیاز فروشنده (v0.80.0) ──────────────────────

    /**
     * «فروشندهٔ منتخب» — منبع قاعدهٔ featured_seller در صفحهٔ محصول: وقتی
     * تنظیمات عمومی روی این قاعده است، پیشنهادِ فروشگاهِ منتخب به‌عنوان
     * پیش‌فرض روی کادر قیمت می‌نشیند (موجود همیشه بر ناموجود ترجیح دارد).
     */
    public function toggleFeatured(): void
    {
        $shop = $this->shop;

        if (! $shop) {
            return;
        }

        $shop->forceFill(['is_featured' => ! $shop->is_featured])->save();

        ActivityLogger::log(
            'shop.featured',
            'فروشگاه «'.$shop->name.'» '.($shop->is_featured ? 'به فروشندگان منتخب اضافه شد ★' : 'از فروشندگان منتخب حذف شد'),
            subject: $shop,
            after: ['is_featured' => $shop->is_featured],
        );

        $this->dispatch('panel-toast', type: 'success', message: $shop->is_featured
            ? 'فروشگاه «'.$shop->name.'» منتخب شد — با قاعدهٔ «فروشندهٔ منتخب» پیشنهادش پیش‌فرض می‌شود.'
            : 'فروشگاه «'.$shop->name.'» از حالت منتخب خارج شد.');

        unset($this->shop);
    }

    /**
     * امتیاز فروشنده (۰ تا ۵ یا بدون امتیاز) — منبع قاعدهٔ top_rated در
     * صفحهٔ محصول. صفر/خالی یعنی این فروشگاه در قاعدهٔ امتیازی اثری ندارد.
     */
    public function saveScore(?int $score = null): void
    {
        $shop = $this->shop;

        if (! $shop) {
            return;
        }

        $score = $score === null ? null : max(1, min(5, $score));

        $shop->forceFill(['admin_score' => $score])->save();

        ActivityLogger::log(
            'shop.score',
            'امتیاز فروشگاه «'.$shop->name.'» '.($score === null ? 'پاک شد' : 'به '.Fmt::toFa($score).' تنظیم شد'),
            subject: $shop,
            after: ['admin_score' => $score],
        );

        $this->dispatch('panel-toast', type: 'success', message: $score === null
            ? 'امتیاز فروشگاه «'.$shop->name.'» پاک شد.'
            : 'امتیاز فروشگاه «'.$shop->name.'» به '.Fmt::toFa($score).' ذخیره شد.');

        unset($this->shop);
    }

    // ── Manual wallet adjustment (افزایش/کاهش ثبت کردن) ──────────────

    public function openAdjust(string $direction): void
    {
        $this->resetErrorBag();

        $this->adjustDirection = $direction === 'withdraw' ? 'withdraw' : 'deposit';
        $this->adjustAmount = '';
        $this->adjustNote = '';
        $this->adjustOpen = true;
    }

    public function closeAdjust(): void
    {
        $this->skipRender();
        $this->adjustOpen = false;
    }

    /** Persian/Arabic digits + thousand separators normalized as-you-type. */
    public function updatedAdjustAmount($value): void
    {
        $this->adjustAmount = str_replace([',', '،'], '', Fmt::toLatin((string) $value));
    }

    public function submitAdjust(): void
    {
        $this->validateWithToast(fn () => $this->validate([
            'adjustAmount' => ['required', 'integer', 'min:1000', 'max:10000000000'],
            'adjustNote' => ['nullable', 'string', 'max:300'],
        ], [
            'adjustAmount.required' => 'مبلغ تراکنش را وارد کنید.',
            'adjustAmount.integer' => 'مبلغ باید عدد باشد.',
            'adjustAmount.min' => 'حداقل مبلغ ۱٬۰۰۰ تومان است.',
            'adjustAmount.max' => 'مبلغ واردشده بیش از حد مجاز است.',
            'adjustNote.max' => 'توضیحات حداکثر ۳۰۰ کاراکتر است.',
        ]), 'ثبت تراکنش کیف پول ناموفق بود');

        $wallet = $this->wallet;

        if (! $wallet) {
            $this->dispatch('panel-toast', type: 'error', message: 'کیف پولی برای این فروشنده یافت نشد.');

            return;
        }

        $amount = (int) str_replace([',', '،'], '', Fmt::toLatin($this->adjustAmount));

        $tx = WalletService::adminAdjust(
            $wallet,
            $this->adjustDirection,
            $amount,
            trim($this->adjustNote) !== '' ? trim($this->adjustNote) : null,
        );

        if ($tx === null) {
            $this->dispatch('panel-toast', type: 'error', message: $this->adjustDirection === 'withdraw'
                ? 'موجودی کیف پول برای این کسر کافی نیست.'
                : 'ثبت تراکنش ناموفق بود.');

            return;
        }

        ActivityLogger::log(
            'wallet.adjust',
            ($this->adjustDirection === 'deposit' ? 'افزایش دستی' : 'کاهش دستی').' کیف پول فروشگاه «'.($this->shop?->name ?? '—').'» — '.Fmt::money($amount),
            subject: $tx,
            after: [
                'direction' => $this->adjustDirection,
                'amount' => $amount,
                'wallet_id' => (int) $wallet->id,
            ],
        );

        $this->adjustOpen = false;
        $this->adjustAmount = '';
        $this->adjustNote = '';

        // the ledger computed must re-query on this render
        unset($this->wallet, $this->transactions, $this->shop);

        $this->dispatch('panel-toast', type: 'success', message: ($this->adjustDirection === 'deposit' ? 'افزایش ' : 'کاهش ').Fmt::money($amount).' در کیف پول ثبت شد. ✅');
    }

    // ── Overview stats ───────────────────────────────────────────────

    /** 14-day chart of this shop's PAID order totals. */
    public function getChartProperty(): Collection
    {
        $from = Carbon::today()->subDays(13);

        $rows = Order::query()
            ->where('status', 'paid')
            ->whereHas('items', fn ($q) => $q->where('shop_id', $this->shopId()))
            ->whereBetween('paid_at', [$from->copy()->startOfDay(), now()])
            ->get(['paid_at', 'total_amount'])
            ->groupBy(fn ($order) => $order->paid_at?->format('Y-m-d'));

        return collect(range(0, 13))->map(function (int $i) use ($from, $rows) {
            $day = $from->copy()->addDays($i);
            $key = $day->format('Y-m-d');

            return [
                'label' => $day->locale('fa')->minDayName.' '.Fmt::toFa($day->day),
                'orders' => (int) ($rows[$key] ?? collect())->count(),
                'total' => (int) ($rows[$key] ?? collect())->sum('total_amount'),
            ];
        });
    }

    public function getStatsProperty(): array
    {
        $shopId = $this->shopId();

        $paidOrders = Order::query()
            ->where('status', 'paid')
            ->whereHas('items', fn ($q) => $q->where('shop_id', $shopId))
            ->with('items:id,order_id,shop_id,unit_price,quantity')
            ->get();

        $goodsTotal = (int) $paidOrders->sum(fn ($order) => $order->items
            ->where('shop_id', $shopId)
            ->sum(fn ($item) => $item->unit_price * $item->quantity));

        $wallet = $this->wallet;

        return [
            'products' => Product::query()->where('shop_id', $shopId)->count(),
            'published' => Product::query()->where('shop_id', $shopId)->where('status', 'published')->count(),
            'orders' => $paidOrders->count(),
            'goods_total' => $goodsTotal,
            // v0.69.0 — «مشتری‌ها»: distinct customers with a PAID order
            // containing this shop's items (the number a seller cares about)
            'customers' => $paidOrders->pluck('customer_id')->filter()->unique()->count(),
            'all_customers' => Order::query()
                ->whereHas('items', fn ($q) => $q->where('shop_id', $shopId))
                ->distinct('customer_id')->count('customer_id'),
            'discounts' => Discount::query()->where('shop_id', $shopId)->count(),
            'wallet_balance' => (int) ($wallet?->balance ?? 0),
            'categories' => $shopId > 0 ? Category::query()->whereIn('id', Product::query()->where('shop_id', $shopId)->where('status', 'published')->select('category_id'))->count() : 0,
            'carriers' => Carrier::query()->where('shop_id', $shopId)->count(),
            'filters' => ShopFilter::query()->where('shop_id', $shopId)->count(),
            'views' => Product::query()->where('shop_id', $shopId)->sum('views'),
            'favorites' => $shopId > 0 ? Favorite::query()->whereHas('product', fn ($q) => $q->where('shop_id', $shopId))->count() : 0,
        ];
    }

    // ── Tab datasets ─────────────────────────────────────────────────

    public function getProductsProperty(): Collection
    {
        $term = Fmt::toLatin($this->productSearch);

        $query = Product::query()
            ->where('shop_id', $this->shopId())
            ->when($term !== '', fn ($q) => $q->where('name', 'like', "%{$this->productSearch}%"))
            ->when($this->productStatus !== 'all', fn ($q) => $q->where('status', $this->productStatus))
            ->with(['mainImage', 'category:id,name'])
            ->latest('id');

        $total = (clone $query)->count();
        $rows = $query->limit($this->perPage)->get();

        $this->hasMore = $total > $this->perPage;

        return $rows;
    }

    public function getOrdersProperty(): Collection
    {
        return Order::query()
            ->whereHas('items', fn ($q) => $q->where('shop_id', $this->shopId()))
            ->when($this->orderStatus !== 'all', fn ($q) => $q->where('status', $this->orderStatus))
            ->with('customer:id,full_name,phone')
            ->latest('id')
            ->limit(20)
            ->get();
    }

    public function getDiscountsProperty(): Collection
    {
        return Discount::query()
            ->where('shop_id', $this->shopId())
            ->latest('id')
            ->limit(20)
            ->get();
    }

    public function getWalletProperty(): ?Wallet
    {
        $sellerId = (int) ($this->shop?->seller_id ?? 0);

        return $sellerId > 0 ? Wallet::ensureForSeller($sellerId) : null;
    }

    public function getTransactionsProperty(): Collection
    {
        $wallet = $this->wallet;

        return $wallet
            ? $wallet->transactions()->with('order:id,total_amount,status')->limit(30)->get()
            : collect();
    }

    public function getBankCardsProperty(): Collection
    {
        $sellerId = (int) ($this->shop?->seller_id ?? 0);

        return $sellerId > 0
            ? BankCard::query()->where('seller_id', $sellerId)->orderByDesc('id')->limit(10)->get()
            : collect();
    }

    public function getCategoriesProperty(): Collection
    {
        $shop = $this->shop;

        return $shop
            ? $shop->usedCategories()->limit(30)->get()
            : collect();
    }

    public function getCarriersProperty(): Collection
    {
        return $this->shopId() > 0
            ? Carrier::query()->where('shop_id', $this->shopId())->with('tariffs')->orderBy('sort')->orderBy('id')->get()
            : collect();
    }

    public function getFiltersProperty(): Collection
    {
        return $this->shopId() > 0
            ? ShopFilter::query()->where('shop_id', $this->shopId())->with('items')->orderBy('sort')->get()
            : collect();
    }

    public function render()
    {
        $shop = $this->shop;

        abort_if(! $shop, 404);

        return view('livewire.admin.shops-show', [
            'shop' => $shop,
            'seller' => $shop->seller,
            'stats' => $this->stats,
            'chart' => $this->chart,
            'products' => $this->products,
            'orders' => $this->orders,
            'discounts' => $this->discounts,
            'wallet' => $this->wallet,
            'transactions' => $this->transactions,
            'bankCards' => $this->bankCards,
            'categories' => $this->categories,
            'carriers' => $this->carriers,
            'filters' => $this->filters,
            'hasMore' => $this->hasMore,
        ])->title('فروشگاه: '.$shop->name)
            ->layout('layouts.admin-slot', ['breadcrumb' => 'مدیریت کل — فروشگاه‌ها']);
    }
}
