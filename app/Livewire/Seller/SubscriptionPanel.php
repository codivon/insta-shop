<?php

namespace App\Livewire\Seller;

use App\Models\Plan;
use App\Models\SellerSubscription;
use App\Models\Wallet;
use App\Support\Fmt;
use Livewire\Attributes\Lazy;
use Livewire\Component;

/**
 * دادهٔ اشتراک فروشنده (کارت وضعیت، نوار کیف پول، گرید پلن‌ها، سابقه) —
 * فرزند #[Lazy] جدا از پوستهٔ SubscriptionPage (الگوی ProfileStats، R2-6b).
 *
 * The page shell (header + purchase-confirm modal with all its fields)
 * renders INSTANTLY with the page HTML; this data panel streams in behind
 * a same-height skeleton. The plan-grid buy buttons bridge to the parent's
 * confirm modal via dispatch('ip-sub-open-buy', planId:); after a wallet
 * purchase the parent dispatches 'ip-sub-changed' and this child re-queries.
 *
 * Null-seller guard: #[Lazy] children render via /livewire/update which
 * BYPASSES panel.auth → expired session must redirect to login.
 */
#[Lazy]
class SubscriptionPanel extends Component
{
    public int $sellerId = 0;

    public function mount(int $sellerId): void
    {
        $this->sellerId = $sellerId;
    }

    public function placeholder()
    {
        return view('livewire.partials.subscription-panel-skeleton');
    }

    /* ───────────────────────── actions ───────────────────────── */

    /** Plan-grid buy button → the parent's purchase-confirm modal. */
    public function requestBuy(int $planId): void
    {
        $this->dispatch('ip-sub-open-buy', planId: $planId);
    }

    /** Parent completed a wallet purchase → re-query hero/plans/history. */
    #[On('ip-sub-changed')]
    public function refreshPanel(): void
    {
        // empty on purpose: the handled event marks this component dirty
        // and render() below re-queries everything.
    }

    /* ───────────────────────── data ───────────────────────── */

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه TypeError
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.subscription-panel-skeleton');
        }

        $active = $seller->activeSubscription();
        $history = SellerSubscription::query()
            ->where('seller_id', $this->sellerId)
            ->with('plan:id,title')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        [$commissionType, $commissionValue] = $seller->resolvedCommission() ?? ['percent', 0];

        $wallet = Wallet::ensureForSeller($this->sellerId);

        // one-time plans the seller has EVER bought — their buy button is locked
        $ownedPlanIds = SellerSubscription::query()
            ->where('seller_id', $this->sellerId)
            ->whereNotNull('plan_id')
            ->pluck('plan_id');

        return view('livewire.seller.subscription-panel', [
            'active' => $active,
            'history' => $history,
            'plans' => Plan::sellable(),
            'ownedPlanIds' => $ownedPlanIds,
            'walletBalance' => (int) $wallet->balance,
            'commissionLabel' => $commissionType === 'fixed'
                ? Fmt::money($commissionValue).' ثابت به‌ازای هر سفارش'
                : Fmt::toFa($commissionValue).'٪ از فروش هر سفارش',
        ]);
    }
}
