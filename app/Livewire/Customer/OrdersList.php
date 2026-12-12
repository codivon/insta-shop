<?php

namespace App\Livewire\Customer;

use Illuminate\Support\Collection;
use Livewire\Attributes\Lazy;
use Livewire\Component;

/**
 * فهرست سفارش‌های مشتری — فرزند #[Lazy] جدا از پوستهٔ OrdersPage (الگوی
 * TicketsList، بچ 2-b).
 *
 * The page shell (sticky header «سفارش‌های من») renders INSTANTLY with the
 * page HTML; this list (cards, empty state, status chips, lazy-load
 * sentinel) streams in behind a same-height skeleton.
 *
 * PERF: probe pagination — one fetch of perPage+1 rows and hasMore is
 * derived from the extra row (the old (clone $query)->count() ran a second
 * full COUNT on every render). The items.product.mainImage eager stays.
 *
 * Null-customer guard: #[Lazy] children render via /livewire/update which
 * BYPASSES panel.auth → expired session must redirect to shop.login, not
 * crash (mirror Seller\Support\TicketsList).
 */
#[Lazy]
class OrdersList extends Component
{
    /** Lazy load (infinite scroll) */
    public int $perPage = 6;

    public bool $hasMore = true;

    private int $lastLoadAt = 0;

    /** Triggered by the IntersectionObserver sentinel at the bottom of the list. */
    public function loadMore(): void
    {
        $now = (int) (microtime(true) * 1000);

        if ($now - $this->lastLoadAt < 500) {
            return;
        }

        $this->lastLoadAt = $now;
        $this->perPage += 6;
    }

    public function placeholder()
    {
        return view('livewire.partials.customer-orders-list-skeleton');
    }

    // ── Computed data ────────────────────────────────────────────────

    public function getOrdersProperty(): Collection
    {
        $customer = auth('customer')->user();

        if (! $customer) {
            return collect();
        }

        $query = $customer->orders()->with(['items' => fn ($q) => $q->with('product.mainImage')]);

        $limit = min(max($this->perPage, 1), 60);

        $rows = $query->limit($limit + 1)->get(); // probe row — no second COUNT query

        $this->hasMore = $rows->count() > $limit;

        return $rows->take($limit);
    }

    public function render()
    {
        $customer = auth('customer')->user();

        if (! $customer) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('shop.login'), navigate: true);

            return view('livewire.partials.customer-orders-list-skeleton');
        }

        return view('livewire.customer.orders-list', [
            'orders' => $this->orders,
        ]);
    }
}
