<?php

namespace App\Livewire\Seller;

use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\BumpPlan;
use App\Models\Shop;
use App\Models\Wallet;
use App\Support\ActivityLogger;
use App\Support\Bump\BumpService;
use App\Support\Fmt;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Seller — «نردبان» — static shell (v0.38.0 R2-6b, plan-based):
 *
 * NOT #[Lazy] anymore: the SHELL (sticky header, flash toast, and the
 * shop-purchase confirm modal with all its fields/buttons) renders inline
 * with the page HTML — client rule: «هدر، عنوان ها، متن ها، دکمه ها،
 * فلد ها جزو موارد ثابت هستند». All bump DATA (hero counters, shop-bump
 * status card, the bumped-products list with search + lazy load) is the
 * separate #[Lazy] child: BumpPanel, which streams in behind a
 * same-height skeleton.
 *
 *   ① نردبانِ خودِ فروشگاه (client: «نردبان خود فروشگاه هم به صفحه نردبان
 *      اضافه کن، که فروشنده بتونه خود فروشگاهش را هم نردبان کنه») — کارتِ
 *      فروشگاه با دکمهٔ خرید طرح؛ پرداخت از کیف پول؛ تمدید = انباشت از
 *      انتهای نردبان فعلی.
 *   ② فهرستِ نردبان‌شده‌ها با جستجو و lazy load (client: «در صفحه نردبان،
 *      محصولاتی که نردبان میشوند را نمایش بده با لیزی لودینگ و سرچ») —
 *      «افزودن نردبان» از این صفحه رفت و روی کارت محصول در «فروشگاه من»
 *      نشست (ShopIndex).
 *
 * When the admin's master toggle is OFF («تنظیمات فروشگاه‌ها»), the whole
 * section is hidden from the seller panel (home strip) and this page
 * shows a friendly disabled state (rendered inside the child).
 *
 * Bridge (no orphaned pairs):
 *  • child → parent : #[On('ip-bump-open-shop-buy')] → openShopBuy() —
 *    the shop-card buy button lives in the child, the confirm modal HERE.
 *  • parent → child : dispatch('ip-bump-changed') after confirmShopBuy()
 *    so the child re-queries hero/status/list.
 */
#[Layout('layouts.seller-slot')]
class BumpPage extends Component
{
    use NotifiesOnValidation;

    /* ── shop purchase confirm modal ── */
    public bool $buyShopOpen = false;

    public ?int $buyShopPlanId = null;

    /* ───────────── shop bump purchase ───────────── */

    /** Shop-card buy button (inside the #[Lazy] BumpPanel child) → this
     *  parent's confirm modal. One event hop, same request cycle. */
    #[On('ip-bump-open-shop-buy')]
    public function openShopBuy(): void
    {
        if (! BumpService::enabled()) {
            return;
        }

        $this->resetErrorBag();
        $this->buyShopPlanId = BumpService::plans()->first()?->id;
        $this->buyShopOpen = true;
    }

    public function closeShopBuy(): void
    {
        $this->buyShopOpen = false;
        $this->buyShopPlanId = null;
        $this->resetErrorBag();
    }

    public function setShopPlan(int $planId): void
    {
        $this->buyShopPlanId = BumpService::plans()->contains('id', $planId) ? $planId : $this->buyShopPlanId;
    }

    /** Confirm modal → debit the wallet and start/extend the SHOP bump. */
    public function confirmShopBuy(): void
    {
        $seller = auth('seller')->user();
        $plan = BumpPlan::query()->where('is_active', true)->find($this->buyShopPlanId);

        if ($seller === null || $plan === null) {
            $this->closeShopBuy();

            return;
        }

        [$ok, $row, $error] = BumpService::purchaseShopFromWallet($seller, $plan);

        if (! $ok) {
            $this->addError('buyShop', $error ?? 'خرید نردبان فروشگاه انجام نشد.');

            return;
        }

        $shop = Shop::ensureForSeller($seller);

        ActivityLogger::log(
            'bump.purchased',
            'فروشنده @'.($seller->instagram_username ?: $seller->phone).' فروشگاه «'.$shop->name.'» را با طرح «'.$plan->title.'» ('.$plan->daysLabel().') نردبان کرد — '.Fmt::money($row->price_paid),
            subject: $row,
            after: ['shop_id' => $shop->id, 'bump_plan_id' => $plan->id, 'ends_at' => $row->ends_at->toDateTimeString()],
        );

        $this->buyShopOpen = false;
        $this->buyShopPlanId = null;

        // hero/status/list live in the #[Lazy] BumpPanel child now — tell
        // it to re-query (the old single-render covered it)
        $this->dispatch('ip-bump-changed');

        $this->dispatch('panel-toast', type: 'success', message: 'نردبان فروشگاه «'.$shop->name.'» فعال شد 🚀 مبلغ از کیف پول شما کسر شد.');
    }

    /* ── bumped list (search + lazy load) → moved to BumpPanel (row data
     *    of the lazy list child): bumpSearch / perPage / hasMore /
     *    updatingBumpSearch / loadMore #[On('bump-load-more')]. ── */

    /* ───────────────────────── data ─────────────────────────
     * The bumped rows (searchable + paginated list) moved to BumpPanel.
     * This shell only keeps what the purchase-confirm modal renders:
     * plans, the shop identity and the wallet balance. */

    /** The plan chosen in the shop-purchase confirm modal (price preview). */
    public function getBuyShopPlanProperty(): ?BumpPlan
    {
        return $this->buyShopPlanId !== null ? BumpPlan::query()->find($this->buyShopPlanId) : null;
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی‌شده روی مسیر update (Lazy) — ریدایرکت به ورود
            // به‌جای TypeError «ensureForSeller(): null given» (گزارش تولید).
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.seller-page-skeleton');
        }

        $shop = Shop::ensureForSeller($seller);

        $wallet = $seller ? Wallet::ensureForSeller($seller->id) : null;

        return view('livewire.seller.bump-page', [
            'sellerId' => (int) $seller->id,
            'shopId' => (int) $shop->id,
            'enabled' => BumpService::enabled(),
            'plans' => BumpService::plans(),
            'shop' => $shop,
            'walletBalance' => (int) ($wallet?->balance ?? 0),
            'buyShopPlan' => $this->buyShopPlan,
        ])->title('نردبان');
    }
}
