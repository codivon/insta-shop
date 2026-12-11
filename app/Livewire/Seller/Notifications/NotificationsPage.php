<?php

namespace App\Livewire\Seller\Notifications;

use App\Models\SellerNotification;
use App\Support\WebPusher;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Seller — «نوتیفیکیشن‌ها» page — static shell (v0.38.0 R2-6b).
 *
 * NOT #[Lazy] anymore: the SHELL (sticky header with the unread badge +
 * «خواندن همه», and the Web Push device-registration card with its enable
 * button — static chrome per client rule «هدر، عنوان ها، متن ها، دکمه ها،
 * فلد ها جزو موارد ثابت هستند») renders inline with the page HTML and
 * wire:navigate swaps it instantly. The notification FEED (filter chips,
 * list, pagination, mark-read / open row actions) is the separate #[Lazy]
 * child: NotificationsList, which streams in behind a same-height skeleton.
 *
 * Bridge (no orphaned pairs):
 *  • parent → child : markAllRead() dispatches 'ip-notifs-changed' → the
 *    child re-queries its list (was: dispatch('$refresh') on one component).
 *  • child → parent : #[On('ip-notifs-changed')] after the child's
 *    markRead / openNotification / clearRead so this shell's unread badge
 *    and the «خواندن همه» visibility stay honest.
 *
 * The push listeners (ip-push-subscribed / ip-push-state) MUST stay on
 * this shell — the layouts' JS bridge dispatches them and the device
 * registration card renders here (the Admin NotificationsBell uses the
 * same two event names, untouched).
 */
#[Layout('layouts.seller-slot')]
#[Title('نوتیفیکیشن‌ها')]
class NotificationsPage extends Component
{
    /** Browser push permission state: default|granted|denied|unsupported|subscribed */
    public string $pushState = 'default';

    public string $vapidKey = '';

    public function mount(): void
    {
        $this->vapidKey = WebPusher::publicKey();

        $this->pushState = $this->vapidKey === '' ? 'unsupported' : 'default';
    }

    protected function sellerId(): int
    {
        return (int) (auth('seller')->id() ?? 0);
    }

    public function markAllRead(): void
    {
        SellerNotification::query()
            ->where('seller_id', $this->sellerId())
            ->unread()
            ->update(['is_read' => true, 'read_at' => now()]);

        // the list lives in the #[Lazy] NotificationsList child now — tell
        // it to re-query (was: $this->dispatch('$refresh') on one component)
        $this->dispatch('ip-notifs-changed');
    }

    /** Child marked read / opened / cleared rows → re-render the shell so
     * the header unread badge and «خواندن همه» visibility stay fresh. */
    #[On('ip-notifs-changed')]
    public function onNotificationsChanged(): void
    {
        // empty on purpose: the handled event marks this component dirty
        // and render() below re-queries the badge + visibility.
    }

    /** JS bridge: the browser push permission changed. */
    public function setPushState(string $state): void
    {
        if (in_array($state, ['default', 'granted', 'denied', 'unsupported', 'subscribed'], true)) {
            $this->pushState = $state;
        }
    }

    /** JS bridge: device successfully registered for Web Push. */
    #[On('ip-push-subscribed')]
    public function pushSubscribed(): void
    {
        $this->pushState = 'subscribed';
    }

    /**
     * JS bridge: the browser reported an unsuitable push state on page
     * load (unsupported / denied) so the page shows the right hint
     * instead of a dead enable button.
     */
    #[On('ip-push-state')]
    public function browserPushState($state = null): void
    {
        if (is_array($state)) {
            $state = $state['state'] ?? null;
        }

        $this->setPushState((string) $state);
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.seller-page-skeleton');
        }

        return view('livewire.seller.notifications.notifications-page', [
            'sellerId' => (int) $seller->id,
            'unreadCount' => SellerNotification::query()->where('seller_id', $this->sellerId())->unread()->count(),
            'hasItems' => SellerNotification::query()->where('seller_id', $this->sellerId())->exists(),
        ])->title('نوتیفیکیشن‌ها');
    }
}
