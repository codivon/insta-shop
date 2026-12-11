<?php

namespace App\Livewire\Seller;

use App\Models\ProductBump;
use App\Models\Shop;
use App\Models\ShopBump;
use App\Models\Wallet;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * دادهٔ نردبان فروشنده (کارت هیرو، وضعیت نردبان فروشگاه، فهرست
 * نردبان‌شده‌ها با جستجو و lazy load) — فرزند #[Lazy] جدا از پوستهٔ
 * BumpPage (الگوی ProfileStats، بچ R2-6b).
 *
 * The page shell (header + the shop-purchase confirm modal with all its
 * fields) renders INSTANTLY with the page HTML; this data panel streams
 * in behind a same-height skeleton. The shop-card buy button bridges to
 * the parent's confirm modal via dispatch('ip-bump-open-shop-buy'); after
 * a purchase the parent dispatches 'ip-bump-changed' and this child
 * re-queries hero/status/list.
 *
 * Null-seller guard: #[Lazy] children render via /livewire/update which
 * BYPASSES panel.auth → expired session must redirect to login.
 */
#[Lazy]
class BumpPanel extends Component
{
    public int $sellerId = 0;

    public int $shopId = 0;

    public bool $enabled = false;

    /* ── bumped list (search + lazy load) ── */
    public string $bumpSearch = '';

    public int $perPage = 8;

    public bool $hasMore = true;

    private int $lastLoadAt = 0;

    public function mount(int $sellerId, int $shopId, bool $enabled): void
    {
        $this->sellerId = $sellerId;
        $this->shopId = $shopId;
        $this->enabled = $enabled;
    }

    public function placeholder()
    {
        return view('livewire.partials.bump-panel-skeleton');
    }

    /* ───────────── bumped list (search + lazy load) ───────────── */

    public function updatingBumpSearch(): void
    {
        $this->perPage = 8;
        $this->hasMore = true;
    }

    /** Triggered by the IntersectionObserver sentinel at the bottom of the list. */
    #[On('bump-load-more')]
    public function loadMore(): void
    {
        $now = (int) (microtime(true) * 1000);

        if ($now - $this->lastLoadAt < 500) {
            return;
        }

        $this->lastLoadAt = $now;
        $this->perPage += 8;
    }

    /* ───────────── shop bump purchase (bridge) ───────────── */

    /** Shop-card buy button → the parent's purchase-confirm modal. */
    public function requestShopBuy(): void
    {
        $this->dispatch('ip-bump-open-shop-buy');
    }

    /** Parent completed a wallet purchase → re-query hero/status/list. */
    #[On('ip-bump-changed')]
    public function refreshPanel(): void
    {
        unset($this->bumpRows); // bust the per-request computed cache
    }

    /* ───────────────────────── data ───────────────────────── */

    /** The seller's bump rows (products only), searchable + paginated. */
    public function getBumpRowsProperty(): array
    {
        $search = trim($this->bumpSearch);

        $query = ProductBump::query()
            ->where('seller_id', $this->sellerId)
            ->when($search !== '', fn ($q) => $q->whereHas('product', fn ($p) => $p->where('name', 'like', '%'.$search.'%')))
            ->with('product:id,name,shop_id')
            ->orderByDesc('ends_at') // running bumps (future ends) naturally sit above ended ones
            ->orderByDesc('id');

        $total = (clone $query)->count();
        $limit = min(max($this->perPage, 1), 60);
        $rows = $query->limit($limit)->get();

        $this->hasMore = $total > $limit;

        return $rows->all();
    }

    public function render()
    {
        $seller = auth('seller')->user();

        $shop = Shop::query()->find($this->shopId);

        if (! $seller || ! $shop) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه TypeError
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.bump-panel-skeleton');
        }

        $shopBump = ShopBump::runningForShop($this->shopId);
        $activeCount = ProductBump::query()
            ->where('seller_id', $this->sellerId)
            ->where('ends_at', '>', now())
            ->count();

        $wallet = Wallet::ensureForSeller($this->sellerId);

        return view('livewire.seller.bump-panel', [
            'shop' => $shop,
            'shopBump' => $shopBump,
            'activeCount' => $activeCount,
            'bumpRows' => $this->bumpRows,
            'walletBalance' => (int) $wallet->balance,
        ]);
    }
}
