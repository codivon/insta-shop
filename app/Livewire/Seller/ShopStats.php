<?php

namespace App\Livewire\Seller;

use App\Models\Product;
use Livewire\Attributes\Lazy;
use Livewire\Component;

/**
 * ۴ باکس آمار صفحهٔ «فروشگاه من» (محصول / منتشرشده / ویژه / ناموجود) —
 * فرزند #[Lazy] جدای از خودِ صفحه (split R2-3).
 *
 * The shop page shell (sticky header, shop card with banner/logo/name,
 * action buttons, the 3 shortcut buttons and the static search field)
 * renders INSTANTLY; only these 4 stat boxes stream in after page load
 * with their own same-height skeleton — همان الگوی تأییدشدهٔ
 * ProfilePage + ProfileStats (v0.37.0) و HomeStats (v0.38.0): «موارد
 * ثابت لحظه‌ای باشند و سرعت صفحه قربانی باکس‌های اطلاعات نشود».
 *
 * IMPORTANT: #[Lazy] children render via /livewire/update which BYPASSES
 * panel.auth → every commit must null-guard the seller (redirect to the
 * login sheet + return the skeleton, never a TypeError).
 */
#[Lazy]
class ShopStats extends Component
{
    /** Passed down from the static shell (ShopIndex's ensured shop). */
    public int $shopId = 0;

    public function placeholder()
    {
        return view('livewire.partials.shop-stats-skeleton');
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.shop-stats-skeleton');
        }

        $base = Product::query()->where('shop_id', $this->shopId);

        $stats = [
            'total' => (clone $base)->count(),
            'published' => (clone $base)->where('status', 'published')->count(),
            'outOfStock' => (clone $base)->where('stock', 0)->count(),
            'special' => (clone $base)->specialActive()->count(),
        ];

        return view('livewire.seller.shop-stats', [
            'stats' => $stats,
        ]);
    }
}
