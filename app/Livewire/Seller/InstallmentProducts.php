<?php

namespace App\Livewire\Seller;

use App\Models\SellerBnplSetting;
use App\Models\Shop;
use App\Support\Payments\PaymentService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * «محصولات مستثنی اقساطی» — installment-exclusion manager.
 *
 * NOT #[Lazy] anymore (v0.39.0 sweep R2-6a): the static shell (sticky
 * header, the BNPL-off guidance state, the intro card with the enabled
 * gateway chips) renders inline with the page HTML — «هدر، عنوان‌ها،
 * متن‌ها، دکمه‌ها، فیلدها جزو موارد ثابت هستند». ONLY the data area
 * (stats boxes + the list-driving search/filter/sort/category bar +
 * product rows + bulk actions + load-more) is a separate #[Lazy] child:
 * InstallmentList, which streams in with its own same-height skeleton.
 */
#[Layout('layouts.seller-slot')]
class InstallmentProducts extends Component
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

    /**
     * The page only means anything when the seller actually enabled at
     * least ONE installment gateway («وقتی روش پرداخت اقساطی از سمت
     * فروشنده فعال هست») — otherwise a guidance state renders.
     */
    public function getHasBnplEnabledProperty(): bool
    {
        return SellerBnplSetting::query()
            ->where('seller_id', (int) auth('seller')->id())
            ->where('enabled', true)
            ->whereIn('gateway', array_keys(PaymentService::availableBnplGateways()))
            ->exists();
    }

    /** The installment gateways THIS seller enabled (header chips). */
    public function getEnabledGatewaysProperty(): array
    {
        $rows = SellerBnplSetting::query()
            ->where('seller_id', (int) auth('seller')->id())
            ->where('enabled', true)
            ->pluck('gateway')
            ->all();

        $labels = [];

        foreach ($rows as $gateway) {
            if (isset(PaymentService::BNPL_GATEWAYS[$gateway])) {
                $labels[$gateway] = PaymentService::BNPL_GATEWAYS[$gateway];
            }
        }

        return $labels;
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی — ریدایرکت به ورود، نه خطا
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.seller-page-skeleton');
        }

        return view('livewire.seller.installment-products', [
            'shopId' => $this->shop()->id,
            'hasBnplEnabled' => $this->hasBnplEnabled,
            'enabledGateways' => $this->enabledGateways,
        ])->title('محصولات مستثنی اقساطی');
    }
}
