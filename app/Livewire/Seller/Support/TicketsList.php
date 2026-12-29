<?php

namespace App\Livewire\Seller\Support;

use App\Models\Seller;
use App\Models\SupportTicket;
use Illuminate\Support\Collection;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * فهرست تیکت‌های پشتیبانی فروشنده — فرزند #[Lazy] جدا از پوستهٔ
 * TicketsPage (الگوی ProfileStats، بچ R2-6b).
 *
 * The page shell (header, «تیکت جدید» button, create-ticket modal with all
 * its fields, hint box) renders INSTANTLY with the page HTML; this ticket
 * list streams in behind a same-height skeleton. After the parent's
 * submitTicket() the parent dispatches 'ip-tickets-changed' and this child
 * re-queries. Threads open in seller.support.show (TicketShowPage — out
 * of scope, untouched).
 *
 * Null-seller guard: #[Lazy] children render via /livewire/update which
 * BYPASSES panel.auth → expired session must redirect to login.
 */
#[Lazy]
class TicketsList extends Component
{
    public int $sellerId = 0;

    public int $perPage = 10;

    public bool $hasMore = true;

    private int $lastLoadAt = 0;

    public function mount(int $sellerId): void
    {
        $this->sellerId = $sellerId;
    }

    public function placeholder()
    {
        return view('livewire.partials.tickets-list-skeleton');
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
    #[On('ip-tickets-changed')]
    public function refreshList(): void
    {
        unset($this->tickets); // bust the per-request computed cache
    }

    public function getTicketsProperty(): Collection
    {
        $query = SupportTicket::query()
            ->where('ticketable_type', Seller::class)
            ->where('ticketable_id', $this->sellerId)
            ->withCount('messages')
            ->orderByDesc('last_reply_at')
            ->orderByDesc('id');

        $total = (clone $query)->count();
        $rows = $query->limit(min(max($this->perPage, 1), 50))->get();

        $this->hasMore = $total > min(max($this->perPage, 1), 50);

        return $rows;
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه TypeError
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.tickets-list-skeleton');
        }

        return view('livewire.seller.support.tickets-list', [
            'tickets' => $this->tickets,
        ]);
    }
}
