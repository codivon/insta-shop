<?php

namespace App\Livewire\Customer\Support;

use App\Models\Customer;
use App\Models\SupportTicket;
use Illuminate\Support\Collection;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * فهرست تیکت‌های پشتیبانی مشتری — فرزند #[Lazy] جدا از پوستهٔ
 * TicketsPage (الگوی TicketsList پنل فروشنده، بچ 2-b).
 *
 * The page shell (header, «تیکت جدید» button, create-ticket modal with all
 * its fields) renders INSTANTLY with the page HTML; this ticket list streams
 * in behind a same-height skeleton. After the parent's submitTicket() the
 * parent dispatches 'customer-tickets-changed' and this child re-queries.
 * Threads open in shop.support.show (CustomerTicketShowPage — untouched).
 *
 * PERF: probe pagination — one fetch of perPage+1 rows and hasMore is
 * derived from the extra row (the old (clone $query)->count() ran a second
 * full COUNT on every render).
 *
 * Null-customer guard: #[Lazy] children render via /livewire/update which
 * BYPASSES panel.auth → expired session must redirect to shop.login, not
 * crash (mirror Seller\Support\TicketsList).
 */
#[Lazy]
class TicketsList extends Component
{
    public int $customerId = 0;

    public int $perPage = 10;

    public bool $hasMore = true;

    private int $lastLoadAt = 0;

    public function mount(int $customerId): void
    {
        $this->customerId = $customerId;
    }

    public function placeholder()
    {
        return view('livewire.partials.customer-tickets-list-skeleton');
    }

    public function loadMore(): void
    {
        $now = (int) (microtime(true) * 1000);

        if ($now - $this->lastLoadAt < 400) {
            return;
        }

        $this->lastLoadAt = $now;
        $this->perPage += 10;
    }

    /** Parent submitted a new ticket → re-query the list. */
    #[On('customer-tickets-changed')]
    public function refreshList(): void
    {
        unset($this->tickets); // bust the per-request computed cache
    }

    public function getTicketsProperty(): Collection
    {
        $limit = min(max($this->perPage, 1), 50);

        $rows = SupportTicket::query()
            ->where('ticketable_type', Customer::class)
            ->where('ticketable_id', $this->customerId)
            ->withCount('messages')
            ->orderByDesc('last_reply_at')
            ->orderByDesc('id')
            ->limit($limit + 1) // probe row — no second COUNT query
            ->get();

        $this->hasMore = $rows->count() > $limit;

        return $rows->take($limit);
    }

    public function render()
    {
        $customer = auth('customer')->user();

        if (! $customer) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('shop.login'), navigate: true);

            return view('livewire.partials.customer-tickets-list-skeleton');
        }

        return view('livewire.customer.support.tickets-list', [
            'tickets' => $this->tickets,
        ]);
    }
}
