<?php

namespace App\Livewire\Seller;

use App\Models\Order;
use App\Models\Wallet;
use Livewire\Attributes\Lazy;
use Livewire\Component;

/**
 * سه باکس آماری صفحهٔ پروفایل (محصولات / سفارش‌ها / موجودی کیف پول) —
 * فرزند Lazy جدا از خودِ صفحه.
 *
 * The profile page renders INSTANTLY (menus, identity card, logout — all
 * static). Only this small stats child streams in after page load, exactly
 * per client request: «موارد ثابت مثل منوهای پروفایل لحظه‌ای باشند و سرعت
 * صفحه قربانی ۳ باکس اطلاعات نشود».
 */
#[Lazy]
class ProfileStats extends Component
{
    public function placeholder()
    {
        return view('livewire.partials.profile-stats-skeleton');
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه TypeError
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.profile-stats-skeleton');
        }

        $shop = $seller->shop;
        $shopId = $shop?->id ?? 0;

        $stats = [
            'products' => $shop ? $shop->products()->count() : 0,
            'orders' => $shopId > 0 ? Order::query()
                ->whereHas('items', fn ($q) => $q->where('shop_id', $shopId))
                ->count() : 0,
            'balance' => (int) Wallet::ensureForSeller($seller->id)->balance,
        ];

        return view('livewire.seller.profile-stats', [
            'stats' => $stats,
        ]);
    }
}
