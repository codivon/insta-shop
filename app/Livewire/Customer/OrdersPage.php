<?php

namespace App\Livewire\Customer;

use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Customer — «سفارش‌های من» — static shell (v0.42 batch 2-b).
 *
 * NOT #[Lazy]: the SHELL (sticky header «سفارش‌های من» + back link) renders
 * inline with the page HTML — client rule: «موارد ثابت هایی که گفتم اول کار
 * باید لود بشه». The LIST (cards, empty state, status chips, lazy-load
 * sentinel, loadMore) is a separate #[Lazy] child: OrdersList, which streams
 * in behind a same-height skeleton and runs the probe-paginated query.
 */
#[Layout('layouts.customer-slot')]
class OrdersPage extends Component
{
    /* perPage / hasMore / loadMore → moved to OrdersList (lazy list child) */

    public function render()
    {
        return view('livewire.customer.orders-page')->title('سفارش‌های من');
    }
}
