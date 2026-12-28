<?php

namespace App\Livewire\Seller;

use App\Models\Shop;
use App\Support\SellerExport;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * «فروشگاه من» — پوستهٔ ثابت صفحه (split R2-3، همان الگوی تأییدشدهٔ
 * ProfilePage + ProfileStats در v0.37.0).
 *
 * NOT #[Lazy] anymore: the sticky page header, the shop card (banner,
 * logo, name, action buttons), the 3 shortcut buttons (ویژگی‌ها و
 * تنوع‌ها / کدهای تخفیف / فیلترینگ) and the STATIC search field render
 * inline with the page HTML — wire:navigate swaps them instantly from
 * the prefetch cache. The ONLY data parts are separate #[Lazy] children:
 *   - ShopStats    → the 4 stat boxes (محصول / منتشرشده / ویژه / ناموجود)
 *   - ShopProducts → the products section (list-driving category/status/
 *                    stock/special filters, rows, row actions, load-more,
 *                    bump purchase modal)
 * each streaming in with its own same-height skeleton — client: «هدر،
 * عکس و لوگو و نام فروشگاه، دکمه‌ها، ۳ دکمهٔ میان‌بر و فیلد جستجو جزو
 * ثابت هستند؛ فقط ۴ باکس آمار و بخش محصولات لودینگ داشته باشند».
 *
 * The search wire:model stays HERE (the field is static per client) and
 * flows into ShopProducts as the $search prop — the child re-renders on
 * prop change, so search semantics are unchanged.
 */
#[Layout('layouts.seller-slot')]
class ShopIndex extends Component
{
    /** Search state lives on the static shell (the field is static per client). */
    public string $search = '';

    public function mount(): void
    {
        // Defensive: also ensure the shop exists for sellers created before Phase 3.
        $this->shop();
    }

    /**
     * The single shop of the logged-in seller (cached per request via once()).
     * null-seller guard: redirect to login instead of TypeError (v0.36.0).
     */
    protected function shop(): Shop
    {
        return once(function (): Shop {
            $seller = auth('seller')->user();

            if (! $seller) {
                // نشست فروشنده منقضی شده (کامیت از مسیر update که
                // میدل‌ور panel.auth را رد نمی‌کند عبور می‌کند) — به شیت
                // ورود هدایت می‌شویم؛ «new Shop» فقط پوستهٔ گذراست تا کامیت
                // بدون TypeError تمام شود و ریدایرکت اعمال شود.
                $this->redirect(route('seller.login'), navigate: true);

                return new Shop;
            }

            return Shop::ensureForSeller($seller);
        });
    }

    /** «حذف فیلترها» در فرزند (ShopProducts) جستجوی پوستهٔ ثابت را با این رویداد پاک می‌کند. */
    #[On('shop-clear-search')]
    public function clearSearch(): void
    {
        $this->search = '';
    }

    // ── Computed data ────────────────────────────────────────────────

    public function getShopProperty(): Shop
    {
        return $this->shop();
    }

    /** Public storefront address (only when the shop is publicly visible). */
    public function getStorefrontUrlProperty(): ?string
    {
        $seller = auth('seller')->user();

        if (! $seller || $seller->status !== 'approved') {
            return null; // pending shops 404 publicly → hide the button
        }

        $shop = $this->shop();

        // v0.69.0 — a PAUSED shop 404s publicly — hide the dead copy-link button.
        if ($shop->status !== 'active') {
            return null;
        }

        $handle = $shop->instagram_username ?: $seller->instagram_username;

        // v0.69.0 — the direct form (دامنه/{handle}) — the «کپی لینک فروشگاه»
        // button hands out the shortest shareable address.
        return $handle ? route('storefront.root', ['instagram' => $handle]) : null;
    }

    /** v0.53.0 — «حفظ اطلاعات فروشنده»: full products CSV download. */
    public function exportProductsCsv()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            $this->redirect(route('seller.login'), navigate: true);

            return null;
        }

        return SellerExport::productsResponse($this->shop());
    }

    public function render()
    {
        return view('livewire.seller.shop-index', [
            'shop' => $this->shop,
            'storefrontUrl' => $this->storefrontUrl,
        ])->title('فروشگاه من');
    }
}
