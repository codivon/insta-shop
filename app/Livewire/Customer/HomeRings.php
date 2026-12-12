<?php

namespace App\Livewire\Customer;

use App\Models\Customer;
use App\Models\Shop;
use App\Models\Story;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * جزیرهٔ رینگ‌های استوری صفحهٔ اصلی مشتری — فرزند Lazy جدا (v0.42.0،
 * الگوی Seller\HomeStats).
 *
 * The home page paints instantly; this island streams the Instagram-style
 * ring row after load with its own same-height skeleton
 * (customer-home-rings-skeleton). Guest-safe: the home page is PUBLIC —
 * the unseen-state join keys guests to customer_id 0 (no auth guard, no
 * redirect; `$customer?->id ?? 0` exactly like the old monolith).
 *
 * Event wiring across the island boundary (all Livewire dispatches are
 * GLOBAL bus events, so parent→sibling hops keep working):
 *   • ring tap → wire:click openStories() → dispatches `open-stories`
 *     → the nested customer.story-viewer (sibling of this island under
 *     the Home parent) opens — same contract as before the split.
 *   • watching a story → viewer dispatches `story-marked-seen` → this
 *     island listens (moved here FROM the Home parent — the rings are the
 *     consumer of that state) and re-renders so the last unseen ring goes
 *     grey instantly (client v0.17.8).
 */
#[Lazy]
class HomeRings extends Component
{
    /** Story ring tap → tell the StoryViewer component to open this shop. */
    public function openStories(int $shopId): void
    {
        $this->dispatch('open-stories', shopId: $shopId);
    }

    /**
     * A story was just watched in the nested viewer — re-render so
     * `storyShops` (computed) re-reads story_views; when the LAST unseen
     * story of a shop is watched, its home ring goes grey instantly
     * without a manual reload (client v0.17.8).
     */
    #[On('story-marked-seen')]
    public function onStoryMarkedSeen(): void {}

    /**
     * Instagram-style story rings: every shop that has at least one
     * visible story becomes ONE ring holding all of its running stories
     * (oldest → newest inside the viewer). The ring is “fresh” (gradient)
     * until the logged-in customer has seen every story in it.
     *
     * FIX A9 — bounded fetch (unchanged from the v0.42.0 monolith): the
     * ring renders shop meta + story count + unseen state only, so ONE
     * grouped row per shop replaces an unbounded all-stories fetch.
     * Guests (customer_id 0 in the join) always see every ring fresh.
     */
    public function getStoryShopsProperty(): Collection
    {
        /** @var Customer|null $customer */
        $customer = auth('customer')->user();

        $rings = Story::query()
            ->visible()
            ->ofPublicShops()
            ->leftJoin('story_views', fn ($join) => $join
                ->on('story_views.story_id', '=', 'stories.id')
                ->where('story_views.customer_id', $customer?->id ?? 0))
            ->groupBy('stories.shop_id')
            ->orderByRaw('min(stories.id) asc') // ring order = shops by their oldest visible story (as before)
            ->get([
                'stories.shop_id',
                DB::raw('count(*) as stories_count'),
                DB::raw('count(distinct story_views.story_id) as seen_count'),
            ]);

        if ($rings->isEmpty()) {
            return collect();
        }

        $shops = Shop::query()
            ->whereIn('id', $rings->pluck('shop_id'))
            ->get(['id', 'name', 'logo_path', 'instagram_username']) // same columns the ring renders
            ->keyBy('id');

        return $rings
            ->map(fn ($ring) => [
                'shop' => $shops->get($ring->shop_id),
                'count' => (int) $ring->stories_count,
                'hasUnseen' => (int) $ring->stories_count > (int) $ring->seen_count,
            ])
            ->filter(fn (array $ring) => $ring['shop'] !== null)
            ->values();
    }

    public function render()
    {
        return view('livewire.customer.home-rings', [
            'storyShops' => $this->storyShops,
        ]);
    }
}
