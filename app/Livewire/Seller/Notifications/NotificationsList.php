<?php

namespace App\Livewire\Seller\Notifications;

use App\Models\SellerNotification;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * فهرست نوتیفیکیشن‌های فروشنده (چیپ‌های فیلتر، فهرست، صفحه‌بندی، اکشن‌های
 * خواندم/مشاهده/پاک‌سازی) — فرزند #[Lazy] جدا از پوستهٔ NotificationsPage
 * (الگوی ProfileStats، بچ R2-6b).
 *
 * The page shell (header + unread badge + «خواندن همه» + Web Push device
 * card) renders INSTANTLY with the page HTML; this feed streams in behind
 * a same-height skeleton. Row actions dispatch 'ip-notifs-changed' so the
 * shell's badge stays fresh; the shell's markAllRead dispatches the same
 * event back here (dispatcher never hears its own dispatch — no loop).
 *
 * client v0.17.15: «وقتی مشاهده میزنم اون نوتیف باید خوانده شده باشه» —
 * open() marks read BEFORE navigating in ONE server action.
 *
 * Null-seller guard: #[Lazy] children render via /livewire/update which
 * BYPASSES panel.auth → expired session must redirect to login.
 */
#[Lazy]
class NotificationsList extends Component
{
    use WithPagination;

    public int $sellerId = 0;

    /** all | unread */
    public string $filter = 'all';

    public function mount(int $sellerId): void
    {
        $this->sellerId = $sellerId;
    }

    public function placeholder()
    {
        return view('livewire.partials.notifications-list-skeleton');
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    /* ───────────────────────── actions ───────────────────────── */

    public function markRead(int $id): void
    {
        SellerNotification::query()
            ->where('seller_id', $this->sellerId)
            ->whereKey($id)
            ->first()?->markRead();

        // header badge lives on the shell — keep it honest
        $this->dispatch('ip-notifs-changed');
    }

    public function openNotification(int $id): void
    {
        $item = SellerNotification::query()
            ->where('seller_id', $this->sellerId)
            ->whereKey($id)
            ->first();

        if ($item === null) {
            return;
        }

        if (! $item->is_read) {
            $item->markRead();
        }

        if ($item->link) {
            $this->redirect($item->link, navigate: true);
        }

        // header badge lives on the shell — keep it honest
        $this->dispatch('ip-notifs-changed');
    }

    public function clearRead(): void
    {
        SellerNotification::query()
            ->where('seller_id', $this->sellerId)
            ->where('is_read', true)
            ->delete();

        // the shell's «خواندن همه» visibility + badge live up there
        $this->dispatch('ip-notifs-changed');
    }

    /** Shell's markAllRead button fired → re-query the list. */
    #[On('ip-notifs-changed')]
    public function refreshList(): void
    {
        // empty on purpose: the handled event marks this component dirty
        // and render() below re-queries the feed.
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه TypeError
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.notifications-list-skeleton');
        }

        $items = SellerNotification::query()
            ->where('seller_id', $this->sellerId)
            ->when($this->filter === 'unread', fn ($q) => $q->unread())
            ->latest()
            ->paginate(20);

        return view('livewire.seller.notifications.notifications-list', [
            'items' => $items,
        ]);
    }
}
