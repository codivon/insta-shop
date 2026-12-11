<?php

namespace App\Livewire\Seller;

use App\Models\Wallet;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * عدد موجودی کیف پول — فرزند Lazy جدا از پوستهٔ ثابت صفحهٔ کیف پول.
 *
 * الگوی صفحهٔ پروفایل (ProfileStats): پوستهٔ کارت موجودی (عنوان «موجودی قابل
 * برداشت»، چیپ «در انتظار تأیید» و دکمه‌های واریز/درخواست برداشت) لحظه‌ای
 * داخل HTML صفحهٔ والد رندر می‌شود و فقط همین عدد پس از لود صفحه ستریم
 * می‌شود — دقیقاً طبق درخواست مشتری: «عنوان‌ها و دکمه‌های واریز و درخواست
 * برداشت جزو ثابت‌ها هستند و فقط موجودی باید لودینگ داشته باشد».
 *
 * تازه‌سازی پس از برداشت موفق: والد ایونت «wallet-updated» می‌فرستد و این
 * فرزند (و نمونه‌های WalletActivity) با listener تازه‌سازی می‌شوند. واریز
 * از درگاه، کل صفحه را از نو لود می‌کند (بازگشت از درگاه = لود کامل) پس
 * ایونت جداگانه لازم ندارد.
 */
#[Lazy]
class WalletBalance extends Component
{
    public function placeholder()
    {
        return view('livewire.partials.wallet-balance-skeleton');
    }

    /** بعد از هر تغییر کیف‌پول‌ساز (برداشت موفق) والد این ایونت را می‌فرستد. */
    #[On('wallet-updated')]
    public function refreshWallet(): void {}

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه TypeError
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.wallet-balance-skeleton');
        }

        return view('livewire.seller.wallet-balance', [
            'balance' => (int) Wallet::ensureForSeller($seller->id)->balance,
        ]);
    }
}
