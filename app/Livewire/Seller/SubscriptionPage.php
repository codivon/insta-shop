<?php

namespace App\Livewire\Seller;

use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\Plan;
use App\Models\Seller;
use App\Models\SellerSubscription;
use App\Models\Shop;
use App\Models\Wallet;
use App\Support\ActivityLogger;
use App\Support\Fmt;
use App\Support\JDate;
use App\Support\Sms\SmsTemplates;
use App\Support\Subscription\SubscriptionService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Seller — «اشتراک و ارتقا» — static shell (v0.38.0 R2-6b):
 *
 * NOT #[Lazy] anymore: the SHELL (header, flash, the purchase-confirm
 * modal with its fields/buttons) renders inline with the page HTML —
 * client rule: «هدر، عنوان ها، متن ها، دکمه ها، فلد ها جزو موارد ثابت
 * هستند». All subscription DATA (status hero card, wallet strip, plans
 * grid, history) is the separate #[Lazy] child: SubscriptionPanel, which
 * streams in behind a same-height skeleton.
 *
 * Payment today = wallet balance (the commission the seller already
 * earned) or a manual admin grant — the Instagram-seller way. Online
 * gateway checkout for plans can ride on the same service later.
 *
 * Bridge (no orphaned pairs):
 *  • child → parent : #[On('ip-sub-open-buy')] → openBuy(planId) — the
 *    plan-grid buy buttons live in the child, the confirm modal HERE.
 *  • parent → child : dispatch('ip-sub-changed') after confirmBuy() so
 *    the child re-queries hero/plans/history.
 */
#[Layout('layouts.seller-slot')]
class SubscriptionPage extends Component
{
    use NotifiesOnValidation;

    /* ── purchase confirm modal ── */
    public bool $buyOpen = false;

    public ?int $buyPlanId = null;

    /** Plan-grid buy button (inside the #[Lazy] SubscriptionPanel child)
     *  → this parent's confirm modal. One event hop, same request cycle. */
    #[On('ip-sub-open-buy')]
    public function openBuy(int $planId): void
    {
        $plan = Plan::query()->where('is_active', true)->find($planId);

        if ($plan === null) {
            return;
        }

        // one-time plan already bought → the seller can never buy it again
        if ($plan->isOneTime()
            && SellerSubscription::query()
                ->where('seller_id', (int) auth('seller')->id())
                ->where('plan_id', $planId)
                ->exists()) {
            $this->addError('buy', 'این پلن «یک‌بارمصرف» است و شما قبلاً یک بار آن را خریداری کرده‌اید.');

            return;
        }

        $this->resetErrorBag();
        $this->buyPlanId = $planId;
        $this->buyOpen = true;
    }

    public function closeBuy(): void
    {
        $this->buyOpen = false;
        $this->buyPlanId = null;
        $this->resetErrorBag();
    }

    /** Confirm modal → debit the wallet and activate. */
    public function confirmBuy(): void
    {
        $seller = auth('seller')->user();

        $plan = Plan::query()->where('is_active', true)->find($this->buyPlanId);

        if ($seller === null || $plan === null) {
            $this->closeBuy();

            return;
        }

        [$ok, $row, $error] = SubscriptionService::purchaseFromWallet($seller, $plan);

        if (! $ok) {
            $this->addError('buy', $error ?? 'موجودی کیف پول شما برای این پلن کافی نیست. با فروش بیشتر، کیف پول‌تان شارژ می‌شود — یا با پشتیبانی تماس بگیرید.');

            return;
        }

        ActivityLogger::log(
            'subscription.purchased',
            'فروشنده @'.($seller->instagram_username ?: $seller->phone).' اشتراک «'.$plan->title.'» را از کیف پول خرید — '.Fmt::money($plan->price),
            subject: $row,
            after: ['plan_id' => $plan->id, 'price' => (int) $plan->price, 'ends_at' => $row->ends_at->toDateTimeString()],
        );

        // v0.59.0 — «فعال‌سازی اشتراک» SMS to the seller's own phone
        // (best-effort — an SMS failure never breaks the purchase).
        if ((string) $seller->phone !== '') {
            try {
                SmsTemplates::send('subscription.purchased', (string) $seller->phone, [
                    'plan' => (string) $plan->title,
                    'date' => (string) JDate::date($row->ends_at),
                ], 'seller');
            } catch (\Throwable $e) {
                logger()->warning('subscription.purchased SMS failed: '.$e->getMessage());
            }
        }

        $this->buyOpen = false;
        $this->buyPlanId = null;

        // hero/plans/history live in the #[Lazy] SubscriptionPanel child
        // now — tell it to re-query (the old single-render covered it)
        $this->dispatch('ip-sub-changed');

        $this->dispatch('panel-toast', type: 'success', message: 'اشتراک «'.$plan->title.'» فعال شد 🎉 مبلغ از کیف پول شما کسر شد.');
    }

    /* ───────────────────────── data ─────────────────────────
     * All subscription data (hero, plans grid, history, owned one-time
     * locks, resolved commission) moved to SubscriptionPanel. This shell
     * only keeps what the purchase-confirm modal renders: the active
     * subscription (تمدید/جایگزینی copy) + wallet balance. */

    protected function seller(): ?Seller
    {
        return auth('seller')->user();
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.seller-page-skeleton');
        }

        // defensive shop bootstrap — unchanged from v0.22.0
        Shop::ensureForSeller($seller);

        $wallet = Wallet::ensureForSeller($seller->id);

        return view('livewire.seller.subscription-page', [
            'sellerId' => (int) $seller->id,
            'active' => $seller->activeSubscription(),
            'walletBalance' => (int) $wallet->balance,
            'buyPlan' => $this->buyPlanId ? Plan::find($this->buyPlanId) : null,
        ])->title('اشتراک و ارتقا');
    }
}
