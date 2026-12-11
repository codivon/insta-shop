<?php

namespace App\Livewire\Seller;

use App\Models\Story;
use Illuminate\Support\Collection;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * گرید «استوری‌های من» — فرزند #[Lazy] جدای از صفحهٔ «استوری‌ها»
 * (sweep R2-6a).
 *
 * The StoriesPage shell (header, hero capacity card, add/edit modal)
 * renders INSTANTLY; only this grid child streams in after page load
 * with its own same-height skeleton. This child is data + relays: the
 * create/edit/delete taps are forwarded to the parent's modal /
 * actions via `story-create-request` / `story-edit-request` /
 * `story-delete-request`, and the parent notifies this isolated child
 * via `stories-changed` after every mutation.
 *
 * IMPORTANT: #[Lazy] children render via /livewire/update which BYPASSES
 * panel.auth → every commit must null-guard the seller (redirect to the
 * login sheet + return the skeleton, never a TypeError).
 */
#[Lazy]
class StoriesList extends Component
{
    public int $shopId = 0;

    public function placeholder()
    {
        return view('livewire.partials.stories-list-skeleton');
    }

    /** فرزند ایزوله است — بعد از ثبت/ویرایش/حذف در والد، همین‌جا تازه می‌شویم. */
    #[On('stories-changed')]
    public function refreshList(): void {}

    /** دکمهٔ «انتشار اولین استوری» / «استوری جدید» در حالت خالی. */
    public function requestCreate(): void
    {
        $this->dispatch('story-create-request');
    }

    /** «ویرایش» روی کارت — مودال در والد است (ایزوله — با ایونت). */
    public function requestEdit(int $storyId): void
    {
        $this->dispatch('story-edit-request', storyId: $storyId);
    }

    /** «حذف» روی کارت — حذف در والد است (کانتر hero هم عوض می‌شود). */
    public function requestDelete(int $storyId): void
    {
        $this->dispatch('story-delete-request', storyId: $storyId);
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.stories-list-skeleton');
        }

        return view('livewire.seller.stories-list', [
            'stories' => $this->stories,
        ]);
    }

    // ── Computed data ────────────────────────────────────────────────

    public function getStoriesProperty(): Collection
    {
        return Story::query()
            ->where('shop_id', $this->shopId)
            ->withCount(['likes', 'comments'])
            ->with('product:id,name')
            ->orderByDesc('id')
            ->limit(60)
            ->get();
    }
}
