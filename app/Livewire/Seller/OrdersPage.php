<?php

namespace App\Livewire\Seller;

use App\Models\Shop;
use App\Support\SellerExport;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Seller — سفارش‌ها — پوستهٔ ثابت صفحه (split R2-4).
 *
 * NOT #[Lazy] anymore: the sticky in-feed header and the status filter
 * chips are static and render inline with the page HTML — wire:navigate
 * swaps them instantly from the prefetch cache. The ONLY data part (the
 * orders rows + load-more + detail/shipment/cancel modals) is the
 * separate #[Lazy] child: OrdersList, which streams in with its own
 * row skeleton — client: «صفحهٔ سفارش‌ها: هدر و دکمه ها جزو ثابت هستند
 * و فقط قسمت پایین که سفارش هارو نمایش میده لودینگ داشته باشه».
 *
 * The active filter state stays HERE on the parent (chips are static
 * and write to it directly) and flows into the child as a prop — the
 * child re-renders on prop change, so filtering semantics are
 * unchanged.
 */
#[Layout('layouts.seller-slot')]
class OrdersPage extends Component
{
    /** Active status filter — source of truth lives on the static shell. */
    public string $statusFilter = 'all';

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.seller-page-skeleton');
        }

        return view('livewire.seller.orders-page')->title('سفارش‌های فروشگاه');
    }

    /** v0.53.0 — «حفظ اطلاعات فروشنده»: orders CSV download. */
    public function exportOrdersCsv()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            $this->redirect(route('seller.login'), navigate: true);

            return null;
        }

        $shop = Shop::query()->where('seller_id', $seller->id)->first();

        if ($shop === null) {
            return null;
        }

        return SellerExport::ordersResponse($shop);
    }
}
