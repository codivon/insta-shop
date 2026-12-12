<?php

namespace App\Livewire\Customer;

use App\Models\Cart;
use App\Models\Product;
use Illuminate\Support\Collection;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * فهرست علاقه‌مندی‌های مشتری — فرزند #[Lazy] جدا از پوستهٔ FavoritesPage
 * (الگوی TicketsList، بچ 2-b).
 *
 * The page shell (sticky header with the saved-products count, fav toast)
 * renders INSTANTLY with the page HTML; this list streams in behind a
 * same-height skeleton. Heart/remove/cart actions live HERE (the old parent
 * methods moved) and the «قاب شمارش» header stays in sync: after
 * removeFavorite() this child dispatches 'customer-favorites-changed' and
 * the parent re-counts.
 *
 * Query fixes (audit 2-b, all INSIDE this child):
 *  • published filter moved INTO the query (whereHas) — the old code ran an
 *    UNBOUNDED get() and PHP-filtered `$fav->product->status ===
 *    'published'` afterwards;
 *  • N+1 killed: the blade called $product->hasVariants() (an EXISTS query)
 *    per card → withExists('product as has_variants' + whereHas active
 *    variants) folds it into the same SELECT;
 *  • product/shop eager loads are column-subsetted and the list is bounded
 *    with probe pagination (perPage+1 fetch, no full COUNT).
 *
 * Null-customer guard: #[Lazy] children render via /livewire/update which
 * BYPASSES panel.auth → expired session must redirect to shop.login, not
 * crash (mirror Seller\Support\TicketsList).
 */
#[Lazy]
class FavoritesList extends Component
{
    public int $perPage = 20;

    public bool $hasMore = false;

    private int $lastLoadAt = 0;

    public function placeholder()
    {
        return view('livewire.partials.customer-favorites-list-skeleton');
    }

    public function loadMore(): void
    {
        $now = (int) (microtime(true) * 1000);

        if ($now - $this->lastLoadAt < 400) {
            return;
        }

        $this->lastLoadAt = $now;
        $this->perPage += 20;
    }

    /** Un-favorite straight from the list. */
    public function removeFavorite(int $productId): void
    {
        $customer = auth('customer')->user();

        $customer?->favorites()
            ->where('product_id', $productId)
            ->delete();

        unset($this->favorites); // re-query the list

        // the saved-products count lives in the parent's static header
        $this->dispatch('customer-favorites-changed');
    }

    /** Quick add-to-cart from the favorites list. */
    public function addToCart(int $productId): void
    {
        $customer = auth('customer')->user();
        $product = $customer?->favorites()->where('product_id', $productId)->first()?->product;

        if (! $customer || ! $product || $product->status !== 'published') {
            return;
        }

        // Variant products need an explicit combination choice → product page.
        if ($product->hasVariants()) {
            $this->redirect(route('shop.product.show', $productId), navigate: true);

            return;
        }

        if ($product->type !== Product::TYPE_DOWNLOADABLE && $product->stock < 1) {
            $this->dispatch('fav-toast', message: 'این محصول موجود نیست.');

            return;
        }

        $cart = Cart::ensureForCustomer($customer);

        $item = $cart->items()->firstOrCreate(
            ['product_id' => $productId],
            ['quantity' => 1],
        );

        if (! $item->wasRecentlyCreated) {
            $item->increment('quantity', min(1, max(0, $product->stock - $item->quantity)));
        }

        $this->dispatch('cart-changed', count: $cart->countDistinct());
        $this->dispatch('fav-toast', message: '«'.$product->name.'» به سبد خرید اضافه شد.');
    }

    public function getFavoritesProperty(): Collection
    {
        $customer = auth('customer')->user();

        if (! $customer) {
            return collect();
        }

        // hard cap keeps the probe fetch light on shared hosting
        $limit = min(max($this->perPage, 1), 200);

        $rows = $customer->favorites()
            ->with([
                'product:id,name,slug,price,compare_at_price,stock,type,shop_id',
                'product.mainImage',
                'product.shop:id,name,slug,instagram_username',
                'product.shop.seller:id,instagram_username',
            ])
            // published filter in SQL (was: unbounded get() + PHP filter)
            ->whereHas('product', fn ($q) => $q->where('status', 'published'))
            // existence flag instead of a per-card hasVariants() EXISTS query (N+1).
            // NOTE: withExists on the nested path 'product.variants' is NOT
            // supported by this Laravel build (dot paths fail in
            // getRelationWithoutConstraints — verified at runtime), so the
            // flag rides the top-level product relation with a whereHas on
            // active variants; semantics identical to Product::hasVariants().
            ->withExists(['product as has_variants' => fn ($q) => $q->whereHas('variants', fn ($v) => $v->where('status', 'active'))])
            ->latest('id')
            ->limit($limit + 1) // probe row — no second COUNT query
            ->get();

        $this->hasMore = $rows->count() > $limit;

        return $rows->take($limit);
    }

    public function render()
    {
        $customer = auth('customer')->user();

        if (! $customer) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('shop.login'), navigate: true);

            return view('livewire.partials.customer-favorites-list-skeleton');
        }

        return view('livewire.customer.favorites-list', [
            'favorites' => $this->favorites,
        ]);
    }
}
