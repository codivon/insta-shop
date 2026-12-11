<?php

namespace App\Livewire\Seller;

use App\Livewire\Concerns\NotifiesOnValidation;
use App\Support\Bump\BumpService;
use App\Support\JDate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * صفحهٔ پروفایل فروشنده — کاملاً استاتیک و لحظه‌ای.
 *
 * NOT #[Lazy] anymore (v0.37.0): the whole page (identity card, shortcut
 * menus, theme row, logout) is static and renders inline with the page
 * HTML — wire:navigate swaps it instantly from the prefetch cache. The
 * ONLY data part (the 3 stats boxes) is a separate #[Lazy] child:
 * ProfileStats, which streams in with its own mini skeleton — client
 * request: «منوهای پروفایل موارد ثابت‌اند و باید لحظه‌ای باشند؛ سرعت صفحه
 * نباید قربانی ۳ باکس اطلاعات شود».
 */
#[Layout('layouts.seller-slot')]
class ProfilePage extends Component
{
    use NotifiesOnValidation;

    // ── Computed data ────────────────────────────────────────────────

    public function getJoinedAtProperty(): string
    {
        $seller = auth('seller')->user();

        if (! $seller?->created_at) {
            return '';
        }

        return JDate::date($seller->created_at);
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.seller-page-skeleton');
        }

        return view('livewire.seller.profile-page', [
            'seller' => $seller,
            'shop' => $seller->shop,
            'joinedAt' => $this->joinedAt,
            'bumpEnabled' => BumpService::enabled(),
        ])->title('پروفایل');
    }
}
