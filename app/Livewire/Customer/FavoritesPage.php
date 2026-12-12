<?php

namespace App\Livewire\Customer;

use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Customer — «علاقه‌مندی‌ها» — static shell (v0.42 batch 2-b).
 *
 * The SHELL (sticky header with the saved-products count + fav toast)
 * renders inline with the page HTML — client rule: «موارد ثابت هایی که گفتم
 * اول کار باید لود بشه». The LIST is a separate #[Lazy] child: FavoritesList
 * (heart/remove/cart actions live there), which streams in behind a
 * same-height skeleton.
 *
 * Bridge (no orphaned pairs):
 *  • child → parent : FavoritesList::removeFavorite() dispatches
 *    'customer-favorites-changed' → this shell re-counts its header line
 *    (the old single-render covered it).
 *
 * The header count is one indexed COUNT with an EXISTS subquery (published
 * products only — same semantics as the pre-split PHP-filtered count) so the
 * static header paints instantly without dragging the heavy list query into
 * the page render.
 */
#[Layout('layouts.customer-slot')]
class FavoritesPage extends Component
{
    // ── Computed data ────────────────────────────────────────────────

    public function getFavoritesCountProperty(): int
    {
        $customer = auth('customer')->user();

        return $customer
            ? $customer->favorites()
                ->whereHas('product', fn ($q) => $q->where('status', 'published'))
                ->count()
            : 0;
    }

    /** The #[Lazy] FavoritesList child removed a favorite → re-count the header line. */
    #[On('customer-favorites-changed')]
    public function refreshCount(): void
    {
        unset($this->favoritesCount); // bust the per-request computed cache
    }

    public function render()
    {
        return view('livewire.customer.favorites-page', [
            'favoritesCount' => $this->favoritesCount,
        ])->title('علاقه‌مندی‌ها');
    }
}
