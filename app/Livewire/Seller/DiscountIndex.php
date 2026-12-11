<?php

namespace App\Livewire\Seller;

use App\Models\Shop;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * «کدهای تخفیف» — the shop's discount codes list (reached from the
 * seller profile AND the my-shop page). Create/edit happens in the
 * full-page DiscountForm.
 *
 * NOT #[Lazy] anymore (v0.39.0 sweep R2-6a): the static shell (sticky
 * header, flash banner, «تخفیف جدید» button) renders inline with the
 * page HTML — «هدر، عنوان‌ها، متن‌ها، دکمه‌ها، فیلدها جزو موارد ثابت
 * هستند». ONLY the data area (stats boxes + codes list) is a separate
 * #[Lazy] child: DiscountList, which streams in with its own
 * same-height skeleton.
 */
#[Layout('layouts.seller-slot')]
class DiscountIndex extends Component
{
    protected function shop(): Shop
    {
        return once(function (): Shop {
            $seller = auth('seller')->user();

            if (! $seller) {
                // نشست فروشنده منقضی شده — به شیت ورود هدایت می‌شویم.
                $this->redirect(route('seller.login'), navigate: true);

                return new Shop;
            }

            return Shop::ensureForSeller($seller);
        });
    }

    public function render()
    {
        return view('livewire.seller.discount-index', [
            'shopId' => $this->shop()->id,
        ])->title('کدهای تخفیف');
    }
}
