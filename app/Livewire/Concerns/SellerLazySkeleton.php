<?php

namespace App\Livewire\Concerns;

use Illuminate\View\View;

/**
 * اسکلت لحظه‌ای صفحات اپ فروشنده — Lazy placeholder مشترک.
 *
 * Every seller full-page component marked with #[Lazy] renders this
 * skeleton INSTANTLY (the static app shell — sticky header shape +
 * shimmering blocks) while the real data-heavy render streams in
 * right after page load. Client request: «در اپ فروشنده، موارد ثابت
 * باید لحظه‌ای لود شوند، و اگر اون صفحه شامل اطلاعات بود بعد از
 * بارگذاری صفحه لود شود».
 */
trait SellerLazySkeleton
{
    public function placeholder(): View
    {
        return view('livewire.partials.seller-page-skeleton');
    }
}
