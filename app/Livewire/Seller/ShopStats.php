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

        // PERF: سه شمارش ساده در یک SELECT شرطی (۱ کوئری به‌جای ۳) —
        // COUNT(*) و SUM(شرط) دقیقاً همان مقایسه‌های where() را روی همان
        // ردیف‌ها انجام می‌دهند؛ نتیجهٔ یکسان، فقط در یک پاس.
        $aggregate = $base->selectRaw(
            "COUNT(*) AS total, COALESCE(SUM(status = 'published'), 0) AS published, COALESCE(SUM(stock = 0), 0) AS out_of_stock"
        )->first();

        $stats = [
            'total' => (int) $aggregate->total,
            'published' => (int) $aggregate->published,
            'outOfStock' => (int) $aggregate->out_of_stock,
            // شرط «ویژه» scope مدل است (specialActive، شرط زمانی با now()) —
            // با همان scope شمرده می‌شود تا منطق فقط یک‌جا باشد.
            'special' => (clone $base)->specialActive()->count(),
        ];

        return view('livewire.seller.shop-stats', [
            'stats' => $stats,
        ]);
    }
}
