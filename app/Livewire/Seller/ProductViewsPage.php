<?php

namespace App\Livewire\Seller;

use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Seller — گزارش کامل بازدید محصولات — static shell (v0.38.0 R2-6b).
 *
 * NOT #[Lazy] anymore: the page SHELL (sticky header with the back arrow,
 * title and bell) renders inline with the page HTML and wire:navigate
 * swaps it instantly — client rule: «هدر، عنوان ها، متن ها، دکمه ها،
 * فلد ها جزو موارد ثابت هستند». Everything below the header (summary
 * chips, range filter, custom date fields, search + sort — all of which
 * directly drive the ranking query, per the decision tree — plus the
 * lazily-loaded ranking list) lives in ONE #[Lazy] child:
 * ProductViewsList, which streams in behind a same-height skeleton.
 */
#[Layout('layouts.seller-slot')]
class ProductViewsPage extends Component
{
    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.seller-page-skeleton');
        }

        return view('livewire.seller.product-views-page', [
            'shopId' => (int) ($seller->shop?->id ?? 0),
        ])->title('گزارش بازدید محصولات');
    }
}
