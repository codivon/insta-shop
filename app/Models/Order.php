<?php

namespace App\Models;

use App\Support\AdminNotifier;
use App\Support\Checkout\DiscountEvaluator;
use App\Support\Checkout\StockShortageException;
use App\Support\Fmt;
use App\Support\Growth;
use App\Support\IranCalendar;
use App\Support\JDate;
use App\Support\Payments\PaymentService;
use App\Support\SellerNotifier;
use App\Support\Sms\SmsTemplates;
use App\Support\Wallet\CustomerWalletService;
use App\Support\Wallet\WalletService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'customer_id', 'status', 'total_amount', 'items_count',
    'shipping_cost', 'discount_amount', 'discount_code', 'discount_shop_id', 'shipments', 'commissions',
    'receiver_name', 'delivery_phone', 'delivery_address', 'postal_code',
    'gateway', 'gateway_ref', 'receipt_ref', 'paid_at', 'wallet_paid_amount',
    'shipment_status', 'tracking_code', 'shipment_status_at',
    'bnpl_gateway', 'bnpl_fee', 'bnpl_fees',
    'stock_reserved_at', 'idempotency_token',
])]
class Order extends Model
{
    public const STATUSES = ['pending', 'paid', 'failed', 'canceled'];

    /** Shipment lifecycle for paid orders. */
    public const SHIPMENT_STATUSES = ['none', 'processing', 'shipped', 'delivered'];

    protected function casts(): array
    {
        return [
            'total_amount' => 'integer',
            'shipping_cost' => 'integer',
            'discount_amount' => 'integer',
            'discount_shop_id' => 'integer',
            'items_count' => 'integer',
            'split_payment' => 'boolean',
            'wallet_paid_amount' => 'integer',
            'shipments' => 'array',
            'commissions' => 'array',
            'paid_at' => 'datetime',
            'shipment_status_at' => 'datetime',
            'stock_reserved_at' => 'datetime',
            'bnpl_fee' => 'integer',
            'bnpl_fees' => 'array',
        ];
    }

    /* ─────────────────── Concurrency helper (v0.42.0) ─────────────── */

    /**
     * Run a checkout-critical transaction with a bounded retry on
     * TRANSIENT lock errors.
     *
     * On MySQL, InnoDB deadlocks (SQLSTATE 40001) are already retried by
     * the framework; this net additionally covers SQLite's «database is
     * locked» (HY000 / driver error 5 — the dev/demo database serializes
     * ALL writers at the file level) and MySQL's lock-wait timeout, so a
     * losing concurrent buyer surfaces the INTENDED StockShortageException
     * (or re-reads the winner's order) instead of an opaque driver error.
     *
     * Every retry starts from a fully rolled-back state (DB::transaction
     * guarantees that) — nothing ever double-applies.
     */
    private static function withLockRetry(callable $fn, int $times = 3): mixed
    {
        $attempt = 0;

        while (true) {
            try {
                return $fn();
            } catch (QueryException $e) {
                $transient = str_contains($e->getMessage(), 'database is locked')
                    || str_contains($e->getMessage(), 'Lock wait timeout exceeded')
                    || str_contains($e->getMessage(), 'Deadlock found when trying to get lock');

                if (! $transient || $attempt >= $times) {
                    throw $e;
                }

                usleep(150000 * ($attempt + 1)); // 150ms / 300ms / 450ms
                $attempt++;
            }
        }
    }

    /* ─────────────────────────── Relations ─────────────────────────── */

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    /** Per-shop shipment slices of this order (one row per shop). */
    public function shopShipments(): HasMany
    {
        return $this->hasMany(OrderShipment::class)->orderBy('id');
    }

    /* ─────────────────────── Creation from cart ────────────────────── */

    /**
     * Build a pending order from the customer's cart.
     * Only published & in-stock lines are taken (per-variant stock when a
     * variant was picked) and an over-stock line is a HARD REJECTION (see
     * below); the picked combination is snapshotted (id + human label).
     * Returns null when nothing is purchasable.
     *
     * v0.42.0 — $idempotencyToken: the server-side double-submit guard.
     * The token is minted once per checkout component instance and rides
     * every placeOrder() call; a double-clicked «پرداخت» (or a re-fired
     * Livewire request) serializes on this UNIQUE key and re-uses the SAME
     * pending order — the old flow minted a second pending order, claimed
     * a second discount use and kept both «ادامه پرداخت» paths alive.
     * $newlyCreated (by-ref) tells the caller whether notifications/logs
     * should fire at all.
     *
     * $checkout carries the checkout decisions:
     *   gateway        → chosen payment gateway key
     *   shipments      → [{shop_id, carrier_id, carrier_title, cost}]
     *   shipping_cost  → sum of the chosen carriers' online costs
     *   discount       → ?Discount applied (its used_count is bumped here)
     *   discount_amount→ checkout-time discount estimate — NEVER trusted:
     *                    the authoritative amount is recomputed under the
     *                    discount row lock against the discount's own shop
     *                    cart lines (multi-vendor settlement wave)
     *
     * v0.70.0 — wallet_paid_amount → the part of the order the customer
     * pays from THEIR wallet (پرداخت ترکیبی، W4). NEVER trusted from the
     * wire: the amount is re-clamped to the FRESH wallet balance under the
     * row lock INSIDE the creation transaction — the order row, the wallet
     * debit and the purchase ledger row commit or roll back together. BNPL
     * orders never carry a wallet share (checkout forbids the mix).
     */
    /**
     * v0.30.0 — BNPL payload of $checkout (درگاه‌های اقساطی):
     *   bnpl_gateway → the installment gateway the customer picked
     *   bnpl_fees    → {shop_id: fee} — each seller's surcharge frozen at
     *                  checkout so the monthly settlements always match
     *                  what the customer paid
     *   bnpl_fee     → Σ bnpl_fees — rides the PRODUCTS total (never the
     *                  shipping, client request)
     */
    public static function createFromCart(Customer $customer, array $delivery, string $gateway, array $checkout = [], ?string $idempotencyToken = null, ?bool &$newlyCreated = null): ?self
    {
        $newlyCreated = true;

        $cart = $customer->cart;

        if (! $cart) {
            return null;
        }

        $cartLines = $cart->items()->with(['product', 'variant'])->get()
            ->filter(fn ($item) => $item->product
                && $item->product->status === 'published'
                && self::lineStock($item) > 0);

        $lines = $cartLines
            ->map(function ($item) {
                $stock = self::lineStock($item);
                $requested = (int) $item->quantity;

                /*
                 * v0.42.0 — the old code SILENTLY capped the ordered
                 * quantity to the shelf (min(qty, stock)) and the customer
                 * paid for fewer units than they clicked without ever
                 * being told. Reaching here means the shelf drained between
                 * the cart edits and checkout — reject with a clear Persian
                 * message instead of mutating the order under the customer.
                 */
                if ($requested > $stock) {
                    throw StockShortageException::forLine($item->product->name, $stock);
                }

                return [
                    'shop_id' => $item->product->shop_id,
                    'product_id' => $item->product->id,
                    'product_name' => $item->product->name,
                    'variant_id' => (int) $item->variant_id,
                    'variant_label' => $item->variant_id > 0 ? $item->variant?->label() : null,
                    'unit_price' => $item->unitPrice(),
                    'quantity' => $requested,
                ];
            })
            ->values();

        if ($lines->isEmpty()) {
            return null;
        }

        $shipping = max(0, (int) ($checkout['shipping_cost'] ?? 0));
        $discount = $checkout['discount'] ?? null;

        /* v0.30.0 — the installment surcharge (validated server-side by the
         * caller): only a KNOWN BNPL gateway carries it, the per-shop map
         * is re-clamped to non-negative ints and the grand total recomputed
         * from it (never trusted from the wire). */
        $bnplGateway = array_key_exists((string) ($checkout['bnpl_gateway'] ?? ''), PaymentService::BNPL_GATEWAYS)
            ? (string) $checkout['bnpl_gateway']
            : null;

        $bnplFees = [];

        foreach ((array) ($checkout['bnpl_fees'] ?? []) as $shopId => $fee) {
            $bnplFees[(int) $shopId] = max(0, (int) $fee);
        }

        $bnplFeeTotal = array_sum($bnplFees);

        $created = true;

        try {
            /*
             * NOTE: the flag rides the RETURN VALUE (not a &captured
             * variable) — arrow functions capture outer variables BY VALUE,
             * so a mutation inside the closure would never reach the caller.
             */
            [$order, $created] = self::withLockRetry(fn () => DB::transaction(function () use ($customer, $delivery, $gateway, $lines, $cartLines, $shipping, $discount, $bnplGateway, $bnplFees, $bnplFeeTotal, $checkout, $idempotencyToken) {
                /*
                 * v0.42.0 — double-submit idempotency FIRST (before any side
                 * effect): the unique token either resolves to the order the
                 * racing request already created (re-used untouched — no
                 * second discount claim, no second insert) or falls through
                 * to the regular creation below. The DB-level unique index
                 * backstops the tiny check-then-insert window: the loser of
                 * the race gets a UniqueConstraintViolationException, re-reads
                 * the winner's row OUTSIDE the failed transaction and returns
                 * it exactly like an early hit.
                 */
                if ($idempotencyToken !== null && $idempotencyToken !== '') {
                    $existing = static::query()
                        ->where('idempotency_token', $idempotencyToken)
                        ->first();

                    if ($existing) {
                        return [$existing, false];
                    }
                }

                /*
                 * SECURITY (v0.21.0): the discount is CLAIMED atomically while
                 * holding the discount row lock. The old code blindly did
                 * increment('used_count') after the checkout-time evaluation —
                 * N concurrent placeOrder calls all evaluated BEFORE any of
                 * them committed, so a code with quantity=1 / quantity_per_user=1
                 * could yield N discounted orders. Every creator now serializes
                 * on the row lock and the caps are re-checked under it; a lost
                 * claim simply drops the discount (order proceeds undiscounted).
                 */
                $claimedDiscount = null;
                $appliedAmount = 0;

                if ($discount instanceof Discount) {
                    $locked = Discount::query()->whereKey($discount->id)->lockForUpdate()->first();

                    $stillValid = $locked !== null
                        && $locked->published
                        && ($locked->starts_at === null || ! now()->lt($locked->starts_at))
                        && ($locked->ends_at === null || ! now()->gt($locked->ends_at))
                        && ($locked->quantity <= 0 || $locked->used_count < $locked->quantity);

                    // per-user quota — re-checked UNDER the row lock (all creators
                    // for this code serialize here, so the count below sees the
                    // previous creator's committed order row → no per-user race)
                    if ($stillValid && $locked->quantity_per_user > 0) {
                        $used = static::query()
                            ->where('customer_id', $customer->id)
                            ->whereIn('status', ['pending', 'paid'])
                            ->where('discount_code', $locked->code)
                            ->count();

                        $stillValid = $used < $locked->quantity_per_user;
                    }

                    if ($stillValid) {
                        /*
                         * SECURITY (multi-vendor settlement wave): the
                         * caller-passed discount_amount is NEVER trusted.
                         * The authoritative amount is recomputed HERE, under
                         * the discount row lock, by re-running the evaluator
                         * against ONLY the discount's own shop's cart lines
                         * — the same scoping the checkout page uses. A stale
                         * or tampered caller value can never inflate the
                         * order's discount (and a code whose shop's lines
                         * drifted below the minimum simply drops, with its
                         * quota claim released).
                         */
                        $shopLines = $cartLines
                            ->filter(fn ($item) => $item->product && (int) $item->product->shop_id === (int) $locked->shop_id)
                            ->values();

                        [$revalidated, $recomputedAmount] = DiscountEvaluator::evaluate($locked, $customer, $shopLines);

                        if ($revalidated) {
                            $locked->increment('used_count');
                            $claimedDiscount = $locked;
                            $appliedAmount = max(0, (int) $recomputedAmount);
                        } else {
                            // the shop's lines no longer qualify under the
                            // lock — order proceeds undiscounted, the claim
                            // is released so no quota is burned
                            $locked->decrement('used_count');
                        }
                    }
                }

                $order = static::query()->create([
                    'customer_id' => $customer->id,
                    'status' => 'pending',
                    'total_amount' => max(0, (int) $lines->sum(fn ($line) => $line['unit_price'] * $line['quantity']) + $bnplFeeTotal + $shipping - $appliedAmount),
                    'shipping_cost' => $shipping,
                    'discount_amount' => $appliedAmount,
                    'discount_code' => $claimedDiscount?->code,
                    'discount_shop_id' => $claimedDiscount?->shop_id,
                    'shipments' => array_values((array) ($checkout['shipments'] ?? [])),
                    'items_count' => (int) $lines->sum('quantity'),
                    'receiver_name' => (string) $delivery['receiver_name'],
                    'delivery_phone' => (string) $delivery['delivery_phone'],
                    'delivery_address' => (string) $delivery['delivery_address'],
                    'postal_code' => $delivery['postal_code'] ?? null,
                    'gateway' => $gateway,
                    'bnpl_gateway' => $bnplGateway,
                    'bnpl_fees' => $bnplFees !== [] ? $bnplFees : null,
                    'bnpl_fee' => $bnplFeeTotal,
                    'idempotency_token' => $idempotencyToken !== null && $idempotencyToken !== '' ? $idempotencyToken : null,
                ]);

                /*
                 * v0.70.0 — the wallet debit rides the SAME transaction:
                 * debit first (re-clamped to the fresh balance), then freeze
                 * the ACTUAL amount on the order. A raced/emptied wallet can
                 * never overdraw — the order simply records the smaller
                 * wallet share and the remainder stays online.
                 */
                $requestedWallet = (int) ($checkout['wallet_paid_amount'] ?? 0);

                if ($requestedWallet > 0 && $bnplGateway === null) {
                    $requestedWallet = min($requestedWallet, (int) $order->total_amount);

                    $order->forceFill([
                        'wallet_paid_amount' => CustomerWalletService::debitForOrder($customer, $requestedWallet, $order),
                    ])->save();
                }

                $order->items()->createMany($lines->all());
                $order->ensureShopShipments();

                return [$order, true];
            }));
        } catch (UniqueConstraintViolationException) {
            /*
             * Two placeOrder() calls with the same token raced past the
             * in-transaction check and both tried the INSERT — the unique
             * index declared the winner. Re-read the winner's order and
             * behave exactly like an early idempotency hit.
             */
            $created = false;

            $order = static::query()
                ->where('idempotency_token', (string) $idempotencyToken)
                ->firstOrFail();
        }

        $newlyCreated = $created;

        // seller notifications AFTER the transaction (Web Push = HTTP calls
        // must never hold a DB write lock): «سفارش جدید شامل محصولات شما»
        // — only for a REAL creation; a re-fired double-submit re-uses the
        // same order and must not re-notify the sellers
        if ($newlyCreated) {
            SellerNotifier::toShops(
                $lines->pluck('shop_id')->all(),
                'order.new',
                'سفارش جدید '.Fmt::fa($order->id).' ثبت شد 🛍️',
                Fmt::fa($lines->sum('quantity')).' قلم کالا از فروشگاه شما در این سفارش وجود دارد.',
                route('seller.orders'),
                'bag',
                $order,
            );
        }

        return $order;
    }

    /* ──────────────────────── State transitions ────────────────────── */

    /**
     * Mark the order paid, settle the stock and empty the cart.
     * Idempotent: only a pending order can be finalized (double callbacks
     * from the gateway are safely ignored).
     *
     * v0.42.0 — the stock now leaves the shelf at the payment hand-off
     * (PaymentRedirect → reserveStockForPayment). When the order carries
     * a reservation, this step only settles the paperwork; WITHOUT one
     * (legacy rows / a direct verify) the conditional decrement happens
     * here — FAIL-CLOSED: a decrement that touches ZERO rows (someone
     * else bought the last unit while we were at the gateway) throws and
     * rolls the whole transaction back, so the order is marked failed by
     * the caller instead of being sold goods that never left the shelf
     * (the old code ignored the affected-row count and still marked the
     * order paid — money taken, stock untouched, seller credited).
     *
     * The seller notification moved OUT of the transaction (Web Push =
     * synchronous HTTPS fan-out per device and must never hold the
     * order/product/wallet row locks — the create path already followed
     * this rule; the finalize path now does too).
     */
    public function finalizePaid(string $receiptRef): bool
    {
        [$paid, $shopIds] = self::withLockRetry(fn () => DB::transaction(function () use ($receiptRef) {
            $order = static::query()->whereKey($this->id)->lockForUpdate()->first();

            if (! $order || $order->status !== 'pending') {
                return [false, []];
            }

            $reserved = $order->stock_reserved_at !== null;

            if (! $reserved) {
                foreach ($order->items as $item) {
                    $taken = $item->variant_id > 0
                        ? ProductVariant::query()
                            ->whereKey($item->variant_id)
                            ->where('stock', '>=', $item->quantity)
                            ->decrement('stock', $item->quantity)
                        : Product::query()
                            ->whereKey($item->product_id)
                            ->where('stock', '>=', $item->quantity)
                            ->decrement('stock', $item->quantity);

                    // SECURITY: the decrement MUST have actually happened —
                    // a zero-row update means the shelf is empty; the
                    // transaction rolls back and the caller marks the
                    // order failed (فروش سرِ موجودی خالی ممنوع).
                    if ($taken === 0) {
                        $left = $item->variant_id > 0
                            ? (int) (ProductVariant::query()->whereKey($item->variant_id)->value('stock') ?? 0)
                            : (int) (Product::query()->whereKey($item->product_id)->value('stock') ?? 0);

                        throw StockShortageException::forLine($item->product_name, $left);
                    }
                }

                // Variant items drained per-variant stock → refresh the
                // denormalized product price/stock aggregates once per
                // affected product.
                $order->items
                    ->filter(fn ($item) => $item->variant_id > 0)
                    ->map(fn ($item) => $item->product_id)
                    ->unique()
                    ->each(function ($productId) {
                        $product = Product::query()->find($productId);

                        $product?->syncAggregates();
                    });
            }

            $order->forceFill([
                'status' => 'paid',
                'receipt_ref' => $receiptRef,
                'paid_at' => now(),
            ])->save();

            ($order->customer->cart)?->items()->delete();

            // seller wallets: credit each shop's share of this paid order
            WalletService::creditOrder($order);

            return [true, $order->items->pluck('shop_id')->all()];
        }));

        if ($paid) {
            // notify every shop's seller: «پرداخت شد — آماده پردازش/ارسال»
            SellerNotifier::toShops(
                $shopIds,
                'order.paid',
                'پرداخت سفارش '.Fmt::fa($this->id).' موفق شد ✅',
                'مبلغ '.Fmt::money($this->total_amount).' پرداخت شد — سفارش آماده پردازش و ارسال است.',
                route('seller.orders'),
                'circle-check',
                $this,
            );

            // v0.59.0 — «ثبت سفارش موفق برای فروشنده» SMS: every shop's
            // seller gets a notification SMS on their own phone
            // (best-effort — a gateway SMS never breaks the payment flow).
            foreach (array_unique($shopIds) as $placedShopId) {
                $placedShop = Shop::query()->find($placedShopId);
                $placedPhone = (string) ($placedShop?->seller?->phone ?? '');

                if ($placedShop === null || $placedPhone === '') {
                    continue;
                }

                try {
                    SmsTemplates::send('order.placed', $placedPhone, [
                        'shop' => (string) $placedShop->name,
                        'order_number' => Fmt::toFa(WalletService::orderCode($this)),
                    ], 'seller');
                } catch (\Throwable $e) {
                    logger()->warning('order.placed SMS failed: '.$e->getMessage());
                }
            }

            // v0.58.0 — customer SMS «پرداخت موفق سفارش» through the
            // «قالب‌های پیامک» center (own pattern code per template).
            // Best-effort: the payment flow never breaks on a gateway SMS.
            $customerPhone = (string) ($this->customer?->phone ?? '');

            if ($customerPhone !== '') {
                try {
                    SmsTemplates::send('order.paid', $customerPhone, [
                        'order_number' => Fmt::toFa(WalletService::orderCode($this)),
                        'trace' => $receiptRef !== '' ? $receiptRef : '—',
                    ], 'landing');
                } catch (\Throwable $e) {
                    logger()->warning('order.paid SMS failed: '.$e->getMessage());
                }
            }

            // v0.53.0 — funnel step 6 (milestone): «چند نفر اولین سفارش
            // موفق را دریافت می‌کنند؟» — once per seller ever.
            foreach (array_unique($shopIds) as $paidShopId) {
                $shopSellerId = Shop::query()->whereKey($paidShopId)->value('seller_id');

                if ($shopSellerId !== null) {
                    $hadPrior = OrderItem::query()
                        ->join('orders', 'orders.id', '=', 'order_items.order_id')
                        ->where('order_items.shop_id', $paidShopId)
                        ->where('orders.status', 'paid')
                        ->where('orders.id', '!=', $this->id)
                        ->exists();

                    if (! $hadPrior && ($shopSeller = Seller::find($shopSellerId)) !== null) {
                        Growth::trackSeller(Growth::FIRST_ORDER, $shopSeller);
                    }
                }
            }
        }

        return $paid;
    }

    /**
     * v0.42.0 — take the ordered stock off the shelf at the payment
     * hand-off (payment.go), BEFORE the customer reaches the gateway.
     * This is the anti-oversell choke point: «۱ عدد مانده و دو نفر همزمان
     * روی پرداخت کلیک کردند» now serializes on the product/variant row
     * through the conditional decrement — exactly ONE of them takes the
     * unit; the loser's transaction rolls back and surfaces a clear
     * Persian error (StockShortageException) instead of both paying for
     * goods that never existed.
     *
     * Idempotent: a re-entered payment.go (double tab, «ادامه پرداخت»)
     * sees the reservation stamp and skips. Every non-paid exit releases
     * the reservation back through markFailed (verify failure, gateway
     * error, the stale-pending reaper) — an abandoned checkout can never
     * hold stock hostage.
     */
    public function reserveStockForPayment(): void
    {
        self::withLockRetry(fn () => DB::transaction(function () {
            $order = static::query()->whereKey($this->id)->lockForUpdate()->first();

            if (! $order || $order->status !== 'pending' || $order->stock_reserved_at !== null) {
                return; // already settled or already reserved
            }

            foreach ($order->items()->with(['product', 'variant'])->get() as $item) {
                $product = $item->product;

                // Downloadable goods are never stock-limited.
                if ($product && $product->type === Product::TYPE_DOWNLOADABLE) {
                    continue;
                }

                // defence in depth: the shelf may have gone stale between
                // checkout and this redirect (unpublished / combination gone)
                if (! $product || $product->status !== 'published') {
                    throw StockShortageException::forLine($item->product_name, 0);
                }

                if ($item->variant_id > 0) {
                    if ($item->variant && $item->variant->status !== 'active') {
                        throw StockShortageException::forLine($item->product_name, 0);
                    }

                    $taken = ProductVariant::query()
                        ->whereKey($item->variant_id)
                        ->where('stock', '>=', $item->quantity)
                        ->decrement('stock', $item->quantity);
                } else {
                    $taken = Product::query()
                        ->whereKey($item->product_id)
                        ->where('stock', '>=', $item->quantity)
                        ->decrement('stock', $item->quantity);
                }

                if ($taken === 0) {
                    $left = $item->variant_id > 0
                        ? (int) (ProductVariant::query()->whereKey($item->variant_id)->value('stock') ?? 0)
                        : (int) (Product::query()->whereKey($item->product_id)->value('stock') ?? 0);

                    throw StockShortageException::forLine($item->product_name, $left);
                }
            }

            // Variant lines drained per-variant stock → refresh the
            // denormalized product aggregates once per affected product.
            $order->items()->get()
                ->filter(fn ($item) => $item->variant_id > 0)
                ->map(fn ($item) => $item->product_id)
                ->unique()
                ->each(fn ($productId) => Product::query()->find($productId)?->syncAggregates());

            $order->forceFill(['stock_reserved_at' => now()])->save();
        }));
    }

    /**
     * Return a pending order's RESERVED stock to the shelf (the companion
     * of reserveStockForPayment). Runs inside the caller's row-locked
     * transaction (markFailed) — the caller also clears the stamp.
     */
    private function releaseReservedStock(): void
    {
        $items = $this->items()->get();

        foreach ($items as $item) {
            if ($item->variant_id > 0) {
                ProductVariant::query()->whereKey($item->variant_id)->increment('stock', $item->quantity);
            } elseif ($item->product_id) {
                Product::query()->whereKey($item->product_id)->increment('stock', $item->quantity);
            }
        }

        $items->filter(fn ($item) => $item->variant_id > 0)
            ->map(fn ($item) => $item->product_id)
            ->unique()
            ->each(fn ($productId) => Product::query()->find($productId)?->syncAggregates());
    }

    /**
     * Mark a pending order failed (canceled / verification error).
     *
     * SECURITY (v0.21.0): the status is re-read from the DB under a row
     * lock — the old check trusted the stale in-memory instance, so a
     * duplicate gateway callback racing finalizePaid could flip a PAID
     * order to failed (stock/wallet already settled). Also: a failed
     * order RELEASES the discount quota it reserved at creation, so
     * abandoned checkouts no longer burn a seller's global cap.
     */
    public function markFailed(): bool
    {
        return (bool) self::withLockRetry(fn () => DB::transaction(function () {
            $fresh = static::query()->whereKey($this->id)->lockForUpdate()->first();

            if (! $fresh || $fresh->status !== 'pending') {
                return false;
            }

            $fresh->forceFill(['status' => 'failed'])->save();

            /*
             * v0.42.0 — release the stock reservation taken at the payment
             * hand-off: every non-paid exit (verify failure, gateway error,
             * the stale-pending reaper) must put the goods back on the
             * shelf, or an abandoned checkout would hold stock hostage
             * until someone manually cleans up.
             */
            if ($fresh->stock_reserved_at !== null) {
                $fresh->releaseReservedStock();

                $fresh->forceFill(['stock_reserved_at' => null])->save();
            }

            if ((string) $fresh->discount_code !== '') {
                Discount::query()
                    ->where('code', $fresh->discount_code)
                    ->where('used_count', '>', 0)
                    ->decrement('used_count');
            }

            /*
             * v0.70.0 — PAYMENT FAILED with a wallet share (پرداخت ترکیبی):
             * the customer's wallet was ALREADY debited at order creation —
             * every non-paid exit (verify failure, gateway error, the
             * stale-pending reaper) must put that money BACK into the
             * customer wallet (idempotent — one refund row per order).
             */
            if ($fresh->wallet_paid_amount > 0) {
                CustomerWalletService::refundOrder($fresh, 'بازگشت وجه سفارش #'.WalletService::orderCode($fresh)
                    .' — پرداخت آنلاین ناموفق بود؛ '.Fmt::money((int) $fresh->wallet_paid_amount).' به کیف پول شما بازگشت');
            }

            return true;
        }));
    }

    /* ──────────────────────────── Helpers ──────────────────────────── */

    public function statusLabel(): string
    {
        return match ($this->status) {
            'paid' => 'پرداخت‌شده',
            'failed' => 'پرداخت ناموفق',
            'canceled' => 'لغو شده',
            default => 'در انتظار پرداخت',
        };
    }

    /** Tailwind chip classes per status. */
    public function statusClasses(): string
    {
        return match ($this->status) {
            'paid' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400',
            'failed' => 'bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:text-rose-400',
            'canceled' => 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400',
            default => 'bg-amber-50 text-amber-600 dark:bg-amber-950/40 dark:text-amber-400',
        };
    }

    /** Human-friendly gateway name for receipts. */
    public function gatewayLabel(): string
    {
        // PaymentService::GATEWAYS + BNPL_GATEWAYS are the single source of
        // truth (v0.30.0 — the BNPL trio renders everywhere automatically).
        return PaymentService::GATEWAYS[$this->gateway]
            ?? PaymentService::BNPL_GATEWAYS[$this->gateway]
            ?? match ($this->gateway) {
                'idpay' => 'آیدی‌پی', // legacy rows from before multipay v3
                null, '' => 'درگاه آزمایشی (محلی)',
                default => (string) $this->gateway,
            };
    }

    /** v0.30.0 — was this order paid through an installment (BNPL) gateway? */
    public function isBnpl(): bool
    {
        return (string) $this->bnpl_gateway !== ''
            && array_key_exists((string) $this->bnpl_gateway, PaymentService::BNPL_GATEWAYS);
    }

    /* ───────────────────────── Shipment lifecycle ───────────────────── */

    /**
     * Make sure every shop that has items in this order owns an
     * order_shipments slice (legacy orders get backfilled lazily).
     *
     * v0.42.0 wave-4 — this runs on EVERY OrderDetailPage render (and the
     * admin OrderShow), but it is a write-if-missing reconciliation that
     * only ever ADDS slices: once every item shop owns one, the steady
     * state can never regress (order items are immutable after payment).
     * A single indexed EXISTS query decides that — the aggregate + write
     * machinery below only fires when a slice is genuinely missing.
     */
    public function ensureShopShipments(): void
    {
        $missing = OrderItem::query()
            ->where('order_id', $this->id)
            ->whereNotExists(function ($query): void {
                $query->selectRaw(1)
                    ->from('order_shipments')
                    ->whereColumn('order_shipments.order_id', 'order_items.order_id')
                    ->whereColumn('order_shipments.shop_id', 'order_items.shop_id');
            })
            ->exists();

        if (! $missing) {
            return; // steady state: one cheap query, nothing else
        }

        $existing = OrderShipment::query()->where('order_id', $this->id)->pluck('shop_id')->all();

        $shares = OrderItem::query()
            ->where('order_id', $this->id)
            ->selectRaw('shop_id, SUM(unit_price * quantity) as items_total')
            ->groupBy('shop_id')
            ->get();

        $grand = max(1, (int) $shares->sum('items_total'));

        /*
         * Multi-vendor settlement wave — the discount's shop takes 100% of
         * the order discount on ITS slice; every other shop's slice pays
         * full price. Legacy rows (discount_code set but discount_shop_id
         * NULL — pre-backfill data) keep the old proportional spread.
         */
        $discountShopId = $this->discount_shop_id !== null ? (int) $this->discount_shop_id : null;

        foreach ($shares as $share) {
            $shopId = (int) $share->shop_id;

            if (in_array($shopId, array_map('intval', $existing), true)) {
                continue;
            }

            // per-shop carrier cost + customer-picked delivery day from the
            // shipments JSON snapshot (pay-on-delivery carriers are NOT
            // charged online → 0)
            $shipping = 0;
            $deliveryDate = null;

            foreach ((array) ($this->shipments ?? []) as $entry) {
                if ((int) ($entry['shop_id'] ?? 0) === $shopId) {
                    $carrier = Carrier::query()->find((int) ($entry['carrier_id'] ?? 0));
                    $shipping = ($carrier && $carrier->isPayOnDelivery())
                        ? 0
                        : max(0, (int) ($entry['cost'] ?? 0));

                    $deliveryDate = IranCalendar::isAllowedPick(
                        $carrier?->selectableDeliveryDays() ?? [],
                        isset($entry['delivery_date']) ? (string) $entry['delivery_date'] : null,
                    ) ? (string) $entry['delivery_date'] : null;

                    break;
                }
            }

            // the discount's shop carries the WHOLE code discount (legacy
            // rows without discount_shop_id keep the proportional spread)
            $discount = $discountShopId !== null
                ? ($shopId === $discountShopId ? (int) $this->discount_amount : 0)
                : (int) floor(((int) $this->discount_amount) * ((int) $share->items_total) / $grand);
            $itemsTotal = max(0, (int) $share->items_total);

            OrderShipment::query()->create([
                'order_id' => $this->id,
                'shop_id' => $shopId,
                'items_total' => $itemsTotal,
                'shipping_cost' => $shipping,
                'discount_amount' => $discount,
                'total' => max(0, $itemsTotal + $shipping - $discount),
                'delivery_date' => $deliveryDate,
            ]);
        }
    }

    /** The shipment slice of one shop (row is created on demand). */
    public function shipmentForShop(int $shopId): OrderShipment
    {
        $this->ensureShopShipments();

        return OrderShipment::query()
            ->where('order_id', $this->id)
            ->where('shop_id', $shopId)
            ->first()
            ?? new OrderShipment(['order_id' => $this->id, 'shop_id' => $shopId]);
    }

    /**
     * Transition the shipment state of ONE shop's slice on a PAID order.
     * «در حال ارسال» requires a post tracking code.
     */
    public function setShopShipment(int $shopId, string $status, ?string $trackingCode = null): bool
    {
        // re-read status from DB (the in-memory instance can be stale —
        // e.g. finalizePaid mutates a fresh clone inside its transaction)
        if (static::query()->whereKey($this->id)->value('status') !== 'paid'
            || ! in_array($status, OrderShipment::STATUSES, true)) {
            return false;
        }

        if (! $this->hasShopItems($shopId)) {
            return false;
        }

        $trackingCode = trim((string) $trackingCode);

        if ($status === 'shipped' && $trackingCode === '') {
            return false;
        }

        $shipment = $this->shipmentForShop($shopId);

        if ($shipment->isCanceled()) {
            return false;
        }

        $shipment->forceFill([
            'shipment_status' => $status,
            'tracking_code' => $trackingCode !== '' ? $trackingCode : ($status === 'none' ? null : $shipment->tracking_code),
            'shipment_status_at' => now(),
        ])->save();

        $this->syncOverallShipment();

        // v0.59.0 — customer SMS on shipment transitions («ارسال سفارش» با
        // کد رهگیری / «تحویل سفارش») — best-effort, a gateway SMS never
        // breaks the seller's action.
        $customerPhone = (string) ($this->customer?->phone ?? '');

        if ($customerPhone !== '' && in_array($status, ['shipped', 'delivered'], true)) {
            try {
                SmsTemplates::send(
                    $status === 'shipped' ? 'order.shipped' : 'order.delivered',
                    $customerPhone,
                    [
                        'order_number' => Fmt::toFa(WalletService::orderCode($this)),
                        'tracking' => (string) ($trackingCode !== '' ? $trackingCode : ($shipment->tracking_code ?? '')),
                    ],
                    'landing',
                );
            } catch (\Throwable $e) {
                logger()->warning('order.shipment SMS failed: '.$e->getMessage());
            }
        }

        return true;
    }

    /**
     * Derive the overall orders.shipment_status from the shop slices so
     * existing lists/labels keep working: delivered only when EVERY active
     * slice is delivered, else the furthest state in progress.
     */
    public function syncOverallShipment(): void
    {
        $rows = OrderShipment::query()->where('order_id', $this->id)->get();

        if ($rows->isEmpty()) {
            return;
        }

        $active = $rows->reject(fn (OrderShipment $row) => $row->isCanceled());

        $status = 'none';

        if ($active->isNotEmpty()) {
            $status = $active->every(fn (OrderShipment $row) => $row->shipment_status === 'delivered')
                ? 'delivered'
                : ($active->contains(fn (OrderShipment $row) => $row->shipment_status === 'shipped')
                    ? 'shipped'
                    : ($active->contains(fn (OrderShipment $row) => $row->shipment_status === 'processing') ? 'processing' : 'none'));
        }

        $this->forceFill(['shipment_status' => $status, 'shipment_status_at' => now()])->save();

        // keep a representative tracking code for legacy displays
        $tracking = $rows->first(fn (OrderShipment $row) => (string) ($row->tracking_code ?? '') !== '')?->tracking_code;

        if ($tracking) {
            $this->forceFill(['tracking_code' => $tracking])->save();
        }
    }

    /**
     * Cancel ONE shop's slice of a paid order (seller or admin action):
     * goods return to stock, the seller wallet pays back its credited
     * share and refund_amount records what must go back to the customer.
     */
    public function cancelShopSlice(int $shopId, string $reason, string $by): bool
    {
        if (static::query()->whereKey($this->id)->value('status') !== 'paid' || ! $this->hasShopItems($shopId)) {
            return false;
        }

        $shipment = $this->shipmentForShop($shopId);

        if ($shipment->isCanceled() || $shipment->shipment_status === 'delivered') {
            return false;
        }

        $reason = trim($reason) !== '' ? trim($reason) : 'بدون دلیل ثبت‌شده';

        DB::transaction(function () use ($shopId, $reason, $by, $shipment) {
            // 1) goods go back to stock (they left at finalizePaid)
            $items = $this->items()->where('shop_id', $shopId)->get();

            foreach ($items as $item) {
                if ($item->variant_id > 0) {
                    ProductVariant::query()->whereKey($item->variant_id)->increment('stock', $item->quantity);
                } elseif ($item->product_id) {
                    Product::query()->whereKey($item->product_id)->increment('stock', $item->quantity);
                }
            }

            $items->filter(fn ($item) => $item->variant_id > 0)
                ->map(fn ($item) => $item->product_id)
                ->unique()
                ->each(fn ($productId) => Product::query()->find($productId)?->syncAggregates());

            // 2) slice → canceled, refund snapshot frozen
            $shipment->forceFill([
                'canceled_at' => now(),
                'cancel_reason' => mb_substr($reason, 0, 300),
                'canceled_by' => $by === 'admin' ? 'admin' : 'seller',
                'refund_amount' => (int) $shipment->total,
                'shipment_status' => 'none',
                'shipment_status_at' => now(),
            ])->save();

            // 3) seller wallet pays back the credited payout for this slice —
            // the persisted settlement snapshot (orders.commissions, written
            // by WalletService::creditOrder) is the source of truth for what
            // was ACTUALLY credited; a missing row falls back to the current
            // payout formula (goods − discount + shipping − commission)
            $shop = Shop::query()->find($shopId);

            if ($shop && $shop->seller_id) {
                $seller = Seller::query()->find($shop->seller_id);

                $snapshotRow = collect((array) $this->commissions)
                    ->first(fn ($row) => (int) ($row['shop_id'] ?? 0) === $shopId);

                $payout = $snapshotRow !== null && array_key_exists('payout', $snapshotRow)
                    ? max(0, (int) $snapshotRow['payout'])
                    : null;

                if ($payout === null) {
                    $goodsNet = max(0, (int) $shipment->items_total - (int) $shipment->discount_amount);
                    $commission = $seller?->commissionFor($goodsNet) ?? 0;
                    $payout = max(0, $goodsNet + (int) $shipment->shipping_cost - $commission);
                }

                if ($payout > 0) {
                    /*
                     * v0.42.0 — the payout decrement is now floor-guarded
                     * under a wallet row lock: two concurrent slice
                     * cancellations (or an already-withdrawn balance) must
                     * never drive the seller's wallet negative — clamp to
                     * what the wallet actually holds.
                     */
                    $wallet = Wallet::ensureForSeller((int) $shop->seller_id);
                    $wallet = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->first() ?? $wallet;

                    $payBack = min($payout, max(0, (int) $wallet->balance));

                    if ($payBack > 0) {
                        $wallet->forceFill(['balance' => (int) $wallet->balance - $payBack])->save();

                        WalletTransaction::query()->create([
                            'wallet_id' => $wallet->id,
                            'type' => WalletTransaction::TYPE_WITHDRAWAL,
                            'amount' => $payBack,
                            'commission' => 0,
                            'status' => WalletTransaction::STATUS_DONE,
                            'order_id' => $this->id,
                            'description' => 'لغو سهم فروشگاه «'.($shop->name ?? '—').'» از سفارش #'.WalletService::orderCode($this)
                                .' — بازگشت '.Fmt::money($payBack).' به مشتری',
                        ]);
                    }
                }
            }

            /*
             * v0.70.0 — CUSTOMER REFUND (owner request: «در صورت کنسل شدن
             * سفارش، هزینه به کیف پول واریز شود»): the canceled slice's
             * total goes straight back into the CUSTOMER's wallet — the
             * internal-ledger path needs no bank transfer, no admin
             * payout. Idempotent per (order, shop).
             */
            CustomerWalletService::refundSlice($this, $shopId, (int) $shipment->total);
        });

        $this->syncOverallShipment();

        // notify the seller of this shop
        $shop = Shop::query()->find($shopId);

        if ($shop?->seller_id) {
            SellerNotifier::notify(
                (int) $shop->seller_id,
                'order.canceled',
                'سهم فروشگاه شما از سفارش '.Fmt::fa($this->id).' لغو شد ⛔',
                'دلیل: '.$reason.' — مبلغ '.Fmt::money((int) $shipment->total).' باید به مشتری بازگردانده شود.',
                route('seller.orders'),
                'circle-x',
                $this,
            );
        }

        // and the admin panel
        AdminNotifier::notify(
            'order.canceled',
            'لغو سهم فروشگاه از سفارش '.Fmt::fa($this->id),
            'توسط '.($by === 'admin' ? 'مدیر' : 'فروشنده').' — دلیل: '.$reason,
            route('admin.orders.show', $this->id),
            'circle-x',
            $this,
        );

        // v0.58.0 — customer SMS «لغو سفارش» through the «قالب‌های پیامک»
        // center (best-effort, never throws — the refund path above is
        // already settled).
        $customerPhone = (string) ($this->customer?->phone ?? '');

        if ($customerPhone !== '') {
            try {
                SmsTemplates::send('order.cancelled', $customerPhone, [
                    'order_number' => Fmt::toFa(WalletService::orderCode($this)),
                    'reason' => mb_substr($reason, 0, 120),
                ], 'landing');
            } catch (\Throwable $e) {
                logger()->warning('order.cancelled SMS failed: '.$e->getMessage());
            }
        }

        return true;
    }

    /** Seller-side guard: does any order item belong to this shop? */
    public function hasShopItems(int $shopId): bool
    {
        return $this->items()->where('shop_id', $shopId)->exists();
    }

    /** Persian label of the derived overall shipment status. */
    public function shipmentStatusLabel(): string
    {
        return match ($this->shipment_status) {
            'processing' => 'در حال پردازش',
            'shipped' => 'در حال ارسال',
            'delivered' => 'تحویل شد',
            default => 'پردازش نشده',
        };
    }

    /** Tailwind chip classes for the derived overall shipment status. */
    public function shipmentStatusClasses(): string
    {
        return match ($this->shipment_status) {
            'processing' => 'bg-sky-50 text-sky-600 dark:bg-sky-950/40 dark:text-sky-400',
            'shipped' => 'bg-violet-50 text-violet-600 dark:bg-violet-950/40 dark:text-violet-400',
            'delivered' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400',
            default => 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400',
        };
    }

    /** Persian (Jalali) creation date, e.g. «۱۴۰۵/۰۸/۰۹ — ۲۳:۲۱». */
    public function dateFa(): string
    {
        return $this->created_at ? JDate::dateTime($this->created_at) : '';
    }

    public function paidAtFa(): string
    {
        return $this->paid_at ? JDate::dateTime($this->paid_at) : '';
    }

    /** Current purchasable stock of a cart line (variant-aware; 0 when the combination is gone). */
    public static function lineStock(CartItem $item): int
    {
        if ((int) $item->variant_id > 0) {
            $variant = $item->variant;

            return ($variant && $variant->status === 'active') ? (int) $variant->stock : 0;
        }

        // Downloadable goods are never stock-limited.
        if ($item->product && $item->product->type === Product::TYPE_DOWNLOADABLE) {
            return 99;
        }

        return (int) ($item->product->stock ?? 0);
    }
}
