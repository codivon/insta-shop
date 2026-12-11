<?php

namespace App\Livewire\Seller;

use App\Models\Discount;
use Illuminate\Support\Collection;
use Livewire\Attributes\Lazy;
use Livewire\Component;

/**
 * ناحیهٔ دادهٔ صفحهٔ «کدهای تخفیف» (سه باکس آمار + فهرست کدها) — فرزند
 * #[Lazy] جدای از خودِ صفحه (sweep R2-6a).
 *
 * The DiscountIndex page shell (header, flash, create button) renders
 * INSTANTLY; only this child streams in after page load with its own
 * same-height skeleton — client: «هدر، عنوان‌ها، متن‌ها، دکمه‌ها،
 * فیلدها جزو موارد ثابت هستند».
 *
 * IMPORTANT: #[Lazy] children render via /livewire/update which BYPASSES
 * panel.auth → every commit must null-guard the seller (redirect to the
 * login sheet + return the skeleton, never a TypeError).
 */
#[Lazy]
class DiscountList extends Component
{
    public int $shopId = 0;

    public function placeholder()
    {
        return view('livewire.partials.discount-list-skeleton');
    }

    // ── Row actions (mutate the list → they live here, inside the child) ──

    public function deleteDiscount(int $id): void
    {
        if (! $this->sellerGuard()) {
            return;
        }

        $discount = $this->findDiscount($id);

        if (! $discount) {
            return;
        }

        $discount->delete();

        $this->dispatch('panel-toast', message: 'کد تخفیف حذف شد.', type: 'success');
    }

    public function togglePublished(int $id): void
    {
        if (! $this->sellerGuard()) {
            return;
        }

        $discount = $this->findDiscount($id);

        if ($discount) {
            $discount->update(['published' => ! $discount->published]);
        }
    }

    // ── Computed data ────────────────────────────────────────────────

    public function getDiscountsProperty(): Collection
    {
        return Discount::query()
            ->forShop($this->shopId)
            ->withCount([])
            ->get();
    }

    public function getStatsProperty(): array
    {
        $rows = $this->discounts;

        return [
            'total' => $rows->count(),
            'published' => $rows->where('published', true)->count(),
            'used' => (int) $rows->sum('used_count'),
        ];
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.discount-list-skeleton');
        }

        return view('livewire.seller.discount-list', [
            'discounts' => $this->discounts,
            'stats' => $this->stats,
        ]);
    }

    private function findDiscount(int $id): ?Discount
    {
        return Discount::query()->where('shop_id', $this->shopId)->find($id);
    }

    /**
     * گارد نشست منقضی روی مسیر update (کامیت‌ها میدل‌ور panel.auth را
     * رد نمی‌کنند) — اکشن‌های تغییردهنده داده نباید بی‌احراز هویت اجرا شوند.
     */
    private function sellerGuard(): bool
    {
        if (auth('seller')->user() === null) {
            $this->redirect(route('seller.login'), navigate: true);

            return false;
        }

        return true;
    }
}
