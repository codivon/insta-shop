<?php

namespace App\Livewire\Seller;

use App\Models\Shop;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Seller — «بازدید استوری‌ها» (story-views analytics, separate page inside
 * the stats panel).
 *
 * NOT #[Lazy] anymore (v0.39.0 sweep R2-6a): the static shell (sticky
 * header + back arrow) renders inline with the page HTML — «هدر،
 * عنوان‌ها، متن‌ها، دکمه‌ها، فیلدها جزو موارد ثابت هستند». ONLY the
 * data area (summary tiles + per-story chart + full story list) is a
 * separate #[Lazy] child: StoryViewsList, which streams in with its own
 * same-height skeleton.
 */
#[Layout('layouts.seller-slot')]
class StoryViewsPage extends Component
{
    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی — ریدایرکت به ورود، نه TypeError
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.seller-page-skeleton');
        }

        return view('livewire.seller.story-views-page', [
            'shopId' => Shop::ensureForSeller($seller)->id,
        ])->title('بازدید استوری‌ها');
    }
}
