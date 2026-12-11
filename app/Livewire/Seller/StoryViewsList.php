<?php

namespace App\Livewire\Seller;

use App\Models\Shop;
use App\Models\Story;
use App\Models\StoryView;
use App\Support\Fmt;
use App\Support\JDate;
use Illuminate\Support\Collection;
use Livewire\Attributes\Lazy;
use Livewire\Component;

/**
 * ناحیهٔ دادهٔ صفحهٔ «بازدید استوری‌ها» (کاشی‌های خلاصه + نمودار بازدید
 * هر استوری + فهرست کامل) — فرزند #[Lazy] جدای از خودِ صفحه (sweep
 * R2-6a).
 *
 * The StoryViewsPage shell (sticky header + back) renders INSTANTLY;
 * only this child streams in after page load with its own same-height
 * skeleton. The chart data covers the 14 most recent stories of the
 * shop.
 *
 * IMPORTANT: #[Lazy] children render via /livewire/update which BYPASSES
 * panel.auth → every commit must null-guard the seller (redirect to the
 * login sheet + return the skeleton, never a TypeError).
 */
#[Lazy]
class StoryViewsList extends Component
{
    public int $shopId = 0;

    public function placeholder()
    {
        return view('livewire.partials.story-views-list-skeleton');
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.story-views-list-skeleton');
        }

        $shop = Shop::query()->find($this->shopId);

        if (! $shop) {
            return view('livewire.seller.story-views-list', [
                'stories' => collect(),
                'totals' => ['views' => 0, 'likes' => 0, 'comments' => 0, 'active' => 0],
                'chart' => collect(),
                'chartMax' => 1,
                'uniqueViewers' => 0,
            ]);
        }

        $stories = Story::query()
            ->where('shop_id', $shop->id)
            ->with(['product:id,name'])
            ->withCount(['likes', 'comments'])
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        $totals = [
            'views' => (int) $stories->sum('views'),
            'likes' => (int) $stories->sum('likes_count'),
            'comments' => (int) $stories->sum('comments_count'),
            'active' => $stories->filter(fn (Story $s) => $s->stateLabel() === 'فعال')->count(),
        ];

        $chart = $this->chart($stories);

        return view('livewire.seller.story-views-list', [
            'stories' => $stories,
            'totals' => $totals,
            'chart' => $chart['series'],
            'chartMax' => $chart['max'],
            'uniqueViewers' => $this->uniqueViewers($shop),
        ]);
    }

    /** Views per story for the chart (recent 14). */
    private function chart(Collection $stories): array
    {
        $rows = $stories->take(14)->values();

        return [
            'series' => $rows->map(fn (Story $story) => [
                'id' => $story->id,
                'label' => $story->caption !== null && $story->caption !== ''
                    ? mb_substr($story->caption, 0, 18)
                    : ($story->link_title !== null && $story->link_title !== '' ? mb_substr($story->link_title, 0, 18) : 'استوری #'.Fmt::toFa($story->id)),
                'value' => (int) $story->views,
                'date' => JDate::date($story->created_at),
            ]),
            'max' => max(1, (int) $rows->max('views')),
        ];
    }

    /** Unique logged-in viewers across all of this shop's stories. */
    private function uniqueViewers(Shop $shop): int
    {
        return (int) StoryView::query()
            ->whereHas('story', fn ($q) => $q->where('shop_id', $shop->id))
            ->count();
    }
}
