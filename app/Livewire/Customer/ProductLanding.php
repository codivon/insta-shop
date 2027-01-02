<?php

namespace App\Livewire\Customer;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * v0.89.0 — «صفحهٔ خریدِ سریع» (فست‌آوردر) — the SELLER SHARE LINK the owner
 * asked for: «یک لینک بسازیم برای محصولات فروشنده‌ها وقتی از طریق اون لینک
 * وارد سایت شد یک صفحه جدا را ببینه که تصویر محصول و یکسری مشخصات هست و
 * فقط تنوع‌های فروشنده‌ای که لینک را به اشتراک گذاشته دیده بشه و مشتری یک
 * تنوع را انتخاب کنه و محصول به سبد اضافه بشه و اگر هم تنوعی نداشت، مستقیم
 * به سبد اضافه بشه (این کار برای سرعت سفارش هست)».
 *
 * The link is  mallona.ir/p/{productId}  where {productId} is the SHARING
 * seller's OWN product row (every catalog member keeps its own row with its
 * own variants since v0.78 — so scoping to the row IS scoping to the
 * seller). The page deliberately shows NOTHING but this row's variants —
 * no other seller's offers, no default-offer rule, no storefront chrome:
 * just image + specs + variant picker + «افزودن به سبد» for speed.
 *
 * Guests welcome — the cart rides the shared cookie exactly like the
 * product page; the login wall only stands at checkout.
 */
#[Layout('layouts.customer-slot')]
#[Title('خرید سریع')]
class ProductLanding extends Component
{
    public Product $product;

    /** The variant the customer picked (null = variant-less product). */
    public ?int $selectedVariantId = null;

    public function mount(int $productId): void
    {
        // Public page — only published products of publicly visible shops.
        $product = Product::query()
            ->where('status', 'published')
            ->whereHas('shop', fn ($q) => $q->publiclyVisible())
            ->with(['shop.seller:id,instagram_username,full_name', 'category:id,name', 'images', 'mainImage'])
            ->find($productId);

        abort_if(! $product, 404);

        $this->product = $product;

        // For speed the FIRST purchasable variant comes pre-selected — the
        // customer can confirm with one tap instead of picking blind.
        $this->selectedVariantId = $this->variants
            ->firstWhere(fn (ProductVariant $v) => $this->stockOf($v) > 0)
            ?->id
            ?? $this->variants->first()?->id;
    }

    /* ───────────────────── variants (ONLY the sharing seller's) ───────────────────── */

    /** This product row's own active variants — nothing from other sellers. */
    public function getVariantsProperty()
    {
        return $this->product->activeVariants()
            ->with(['values.attribute:id,name', 'values.value:id,value'])
            ->orderBy('sort')->orderBy('id')
            ->get();
    }

    public function getHasVariantsProperty(): bool
    {
        return $this->variants->isNotEmpty();
    }

    public function getSelectedVariantProperty(): ?ProductVariant
    {
        if (! $this->hasVariants) {
            return null;
        }

        return $this->variants->firstWhere('id', $this->selectedVariantId)
            ?? $this->variants->first();
    }

    /** Purchasable stock of a variant (active status only). */
    public function stockOf(ProductVariant $variant): int
    {
        return $variant->status === 'active' ? (int) $variant->stock : 0;
    }

    public function selectVariant(int $variantId): void
    {
        if ($this->variants->contains('id', $variantId)) {
            $this->selectedVariantId = $variantId;
        }
    }

    /* ───────────────────── price box ───────────────────── */

    public function getDisplayPriceProperty(): int
    {
        return $this->hasVariants
            ? ($this->selectedVariant?->finalPrice() ?? 0)
            : (int) $this->product->price;
    }

    public function getDisplayOriginalPriceProperty(): int
    {
        return $this->hasVariants
            ? (int) ($this->selectedVariant?->price ?? 0)
            : (int) $this->product->price;
    }

    public function getDisplayDiscountPercentProperty(): int
    {
        if ($this->hasVariants && $this->selectedVariant?->isDiscountActive()) {
            return (int) $this->selectedVariant->discount_percent;
        }

        return 0;
    }

    public function getDisplayStockProperty(): int
    {
        return $this->hasVariants
            ? $this->stockOf($this->selectedVariant)
            : ($this->product->isDownloadable() ? 99 : (int) $this->product->stock);
    }

    /** Purchase cap = stock limited by the variant's per-order max. */
    public function getPurchaseCapProperty(): int
    {
        $stock = $this->displayStock;

        $maxPerOrder = (int) ($this->selectedVariant?->max_purchase ?? 0);

        return $maxPerOrder > 0 ? min($stock, $maxPerOrder) : $stock;
    }

    /* ───────────────────── add to cart ───────────────────── */

    /**
     * The ONE action of the page — «محصول به سبد اضافه بشه». Works for
     * guests (the shared-cookie cart) exactly like the product page.
     *
     * v0.95.0 — owner: «بعد از افزودن به سبد مستقیم بره صفحه checkout» —
     * a successful add NAVIGATES straight to checkout (wire:navigate);
     * no success toast, no intermediate state. Failures stay on the
     * page with their honest toast.
     */
    public function addToCart(): void
    {
        $throttleKey = 'cart-add:'.(string) request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 120)) {
            $this->dispatch('product-toast', message: 'تعداد درخواست‌ها بیش از حد مجاز است — کمی بعد دوباره تلاش کنید.');

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        $variant = $this->selectedVariant;

        if ($this->hasVariants && $variant === null) {
            $this->dispatch('product-toast', message: 'یک تنوع را انتخاب کنید.');

            return;
        }

        if ($this->purchaseCap < 1) {
            $this->dispatch('product-toast', message: 'این پیشنهاد موجود نیست.');

            return;
        }

        $cart = Cart::ensureForVisitor(auth('customer')->user());

        $item = $cart->items()->firstOrCreate(
            ['product_id' => $this->product->id, 'variant_id' => (int) ($variant?->id ?? 0)],
            ['quantity' => 0],
        );

        $item->refresh();

        $stock = Order::lineStock($item);
        $cap = (int) ($variant?->max_purchase ?? 0) > 0
            ? min($stock, (int) $variant->max_purchase)
            : $stock;

        if ($item->quantity >= $cap) {
            $this->dispatch('product-toast', message: 'بیش از این مقدار نمی‌توانید خرید کنید.');

            return;
        }

        $item->update(['quantity' => $item->quantity + 1]);

        $this->dispatch('cart-changed', count: $cart->countDistinct());

        $this->redirect(route('shop.checkout'), navigate: true);
    }

    /* ───────────────────── data ───────────────────────── */

    public function getGalleryProperty()
    {
        return $this->product->images->isNotEmpty()
            ? $this->product->images
            : collect();
    }

    public function getShopNameProperty(): string
    {
        return (string) ($this->product->shop?->name ?? '');
    }

    public function render()
    {
        return view('livewire.customer.product-landing', [
            'variants' => $this->variants,
            'gallery' => $this->gallery,
        ])->title('خرید سریع — '.$this->product->name);
    }
}
