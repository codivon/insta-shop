<?php

namespace App\Livewire\Customer;

use App\Models\CartItem;
use App\Models\Customer;
use Livewire\Attributes\Lazy;
use Livewire\Component;

/**
 * سه باکس آماری پروفایل مشتری (علاقه‌مندی / سبد خرید / سفارش‌ها) — فرزند
 * #[Lazy] جدا از خودِ صفحه (الگوی تأییدشدهٔ پنل فروشنده: Seller\ProfileStats).
 *
 * The profile page renders INSTANTLY (identity card, name form, links menu,
 * logout — all static). Only these three stat boxes stream in after page
 * load, exactly per client request (v0.42 batch 2-b): «پنل مشتری هم سرعتش و
 * کوئری هارو برسی که و اون موارد ثابت هایی که گفتم اول کار باید لود بشه هم
 * در این پنل اعمال کن».
 *
 * PERF: ONE query instead of 3 separate COUNTs + a lazy-loaded cart
 * relation — favorites_count / orders_count / cart_items_count all ride a
 * single SELECT (withCount + one correlated selectSub for the cart items).
 *
 * Null-customer guard: #[Lazy] children render via /livewire/update which
 * BYPASSES panel.auth → expired session must redirect to shop.login, not
 * crash (mirror Seller\HomeStats: نشست منقضی روی مسیر update، نه TypeError).
 */
#[Lazy]
class ProfileStats extends Component
{
    public function placeholder()
    {
        return view('livewire.partials.customer-profile-stats-skeleton');
    }

    public function render()
    {
        $customer = auth('customer')->user();

        if (! $customer) {
            // نشست منقضی روی مسیر update (Lazy) — ریدایرکت به ورود، نه TypeError
            $this->redirect(route('shop.login'), navigate: true);

            return view('livewire.partials.customer-profile-stats-skeleton');
        }

        // ONE query: favorites_count + orders_count + cart_items_count.
        // NOTE: nested withCount('cart.items') is NOT supported by this
        // Laravel build (getRelationWithoutConstraints cannot resolve dot
        // paths) — verified at runtime — so the cart-items count rides the
        // same SELECT as a correlated selectSub over carts/cart_items.
        $aggregate = Customer::query()
            ->whereKey($customer->id)
            ->withCount(['favorites', 'orders'])
            ->selectSub(
                CartItem::query()
                    ->selectRaw('COUNT(*)')
                    ->join('carts', 'carts.id', '=', 'cart_items.cart_id')
                    ->whereColumn('carts.customer_id', 'customers.id'),
                'cart_items_count',
            )
            ->first();

        $stats = [
            'favorites' => (int) ($aggregate?->favorites_count ?? 0),
            'cart' => (int) ($aggregate?->cart_items_count ?? 0),
            'orders' => (int) ($aggregate?->orders_count ?? 0),
        ];

        return view('livewire.customer.profile-stats', [
            'stats' => $stats,
        ]);
    }
}
