<?php

namespace App\Livewire\Seller;

use App\Models\ShopFilter;
use Illuminate\Support\Collection;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * فهرست فیلترهای فروشگاه — فرزند #[Lazy] جدای از صفحهٔ «فیلترینگ»
 * (sweep R2-6a).
 *
 * The FilteringManager page shell (header, intro card, the
 * create/edit + spec-picker + delete-confirm modals) renders INSTANTLY;
 * only this list child streams in after page load with its own
 * same-height skeleton. Row taps are relayed to the parent's modals
 * (`filter-edit-request` / `filter-delete-request`), the parent notifies
 * this isolated child via `filters-changed` after every save/delete.
 *
 * IMPORTANT: #[Lazy] children render via /livewire/update which BYPASSES
 * panel.auth → every commit must null-guard the seller (redirect to the
 * login sheet + return the skeleton, never a TypeError).
 */
#[Lazy]
class FilterRuleList extends Component
{
    public int $shopId = 0;

    public function placeholder()
    {
        return view('livewire.partials.filter-rule-list-skeleton');
    }

    /** فرزند ایزوله است — بعد از ذخیره/حذف در والد، همین‌جا تازه می‌شویم. */
    #[On('filters-changed')]
    public function refreshList(): void {}

    public function togglePublished(int $id): void
    {
        if (! $this->sellerGuard()) {
            return;
        }

        $filter = $this->findFilter($id);

        if ($filter) {
            $filter->update(['published' => ! $filter->published]);
        }
    }

    /** «ویرایش» روی کارت — مودال در والد است (ایزوله — با ایونت). */
    public function requestEdit(int $id): void
    {
        $this->dispatch('filter-edit-request', id: $id);
    }

    /** «حذف» روی کارت — مودال تأیید در والد است (ایزوله — با ایونت). */
    public function requestDelete(int $id): void
    {
        $this->dispatch('filter-delete-request', id: $id);
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.filter-rule-list-skeleton');
        }

        return view('livewire.seller.filter-rule-list', [
            'filters' => $this->filters,
        ]);
    }

    // ── Computed data ────────────────────────────────────────────────

    public function getFiltersProperty(): Collection
    {
        return ShopFilter::query()
            ->where('shop_id', $this->shopId)
            ->with('items')
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
    }

    private function findFilter(int $id): ?ShopFilter
    {
        return ShopFilter::query()->where('shop_id', $this->shopId)->find($id);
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
