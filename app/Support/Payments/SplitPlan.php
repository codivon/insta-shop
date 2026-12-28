<?php

namespace App\Support\Payments;

use App\Models\BankCard;
use App\Models\Order;
use App\Models\OrderShipment;
use App\Models\Seller;
use App\Models\Setting;
use App\Models\Shop;
use App\Support\Phone;

/**
 * پرداخت تسهیمی (split payment) — سهم فروشنده مستقیماً از درگاه به
 * مقصد بانکی او می‌رود، نه از طریق کیف پول.
 *
 * RESEARCH (v0.27.0 / v0.28.0) — among the gateways wired into this
 * project, exactly three expose a real, documented split/settlement API
 * at PURCHASE time:
 *
 *   • payping       → POST /v3/pay/shared with items[] = {amount (toman),
 *                     userIdentity, description} — the recipient is the
 *                     seller's registered PayPing identity (mobile).
 *   • asanpardakht  → the sharing/settlement service (تسهیم) of the REST
 *                     IPG — the Token request rides the seller slices;
 *                     the vendor's own error table (482 «settlement slices
 *                     does not match total amount», 483 «unregistered iban»,
 *                     491 «too many settlement destinations», 578 «no
 *                     default sharing») proves the server-side API.
 *   • sep           → the SEP (سامان) token request documented in the
 *                     official guide «راهنمای تراکنش تسویه به چند حساب»
 *                     (v1.0, خرداد ۱۴۰۱): SettlementIbanInfo[] = {IBAN,
 *                     Amount (ریال), PurchaseID} — max 9 destinations,
 *                     PurchaseID = 30 zeros for normal (non-government)
 *                     settlements.
 *
 * Every other gateway (novinopay, sadad, behpardakht, parsian, irankish,
 * pasargad, sepehr) has NO documented purchase-time split parameter —
 * for them the toggle is never offered and the money always takes the
 * wallet path.
 *
 * The toggle lives in the admin panel (تنظیمات درگاه) as
 * settings «payment.{gateway}.split_enabled».
 *
 * BANK-CARD GATE (v0.28.0 — client request): a split purchase only
 * happens when EVERY seller of the order has completed their bank-cards
 * section (حداقل یک کارت ثبت‌شده) — a seller without any card always
 * takes the wallet path, which per the ONE-path rule below means the
 * WHOLE order goes through the wallet.
 *
 * FAIL-SAFE: PaymentService falls back to the standard flow (wallet
 * settlement) whenever a split purchase dies before creating a gateway
 * transaction, or when ANY shop of the order has no split destination —
 * a partial split would double-track the money, so the whole order
 * always takes ONE path.
 */
final class SplitPlan
{
    /** Gateway → human explanation shown in the admin panel. */
    public const CAPABLE = [
        'payping' => 'از طریق «پرداخت اشتراکی» پی‌پینگ (v3/pay/shared) — سهم هر فروشگاه به هویت ثبت‌شدهٔ او در پی‌پینگ (شماره موبایل فروشنده) واریز می‌شود.',
        'asanpardakht' => 'از طریق سرویس تسهیم آسان‌پرداخت در درخواست توکن — شبا هر فروشنده باید پیشاپیش در پنل آسان‌پرداخت ثبت و تأیید شده باشد.',
        'sep' => 'از طریق پارامتر SettlementIbanInfo در درخواست توکن سپ (سامان) — مستند رسمی «تراکنش تسویه به چند حساب»؛ شبای فروشندگان باید در پنل سامان برای تسویهٔ چندحسابی مجاز شده باشد و هر تراکنش حداکثر ۹ مقصد می‌پذیرد.',
    ];

    /** Driver classes swapped in at purchase time (vendor stays untouched). */
    public const SPLIT_DRIVER_MAP = [
        'payping' => Drivers\SplitPayping::class,
        'asanpardakht' => Drivers\SplitAsanpardakht::class,
        'sep' => Drivers\SplitSep::class,
    ];

    /**
     * Per-gateway ceiling on split destinations (SEP guide: «حداکثر طول
     * آرایه ۹ می‌باشد») — an order with more shops than the ceiling takes
     * the wallet path as a whole.
     */
    private const MAX_SHARES = [
        'sep' => 9,
    ];

    public static function capable(string $gateway): bool
    {
        return array_key_exists($gateway, self::CAPABLE);
    }

    /** The admin toggle: settings payment.{gateway}.split_enabled = '1'. */
    public static function enabled(string $gateway): bool
    {
        return self::capable($gateway)
            && Setting::get('payment.'.$gateway.'.split_enabled', '0') === '1';
    }

    /**
     * The split destination of a seller for the given gateway — used both
     * while building the plan and later when the paid-order report is
     * written (so both sides describe the SAME destination).
     */
    public static function sellerDestination(string $gateway, Seller $seller): ?string
    {
        return $gateway === 'payping'
            ? self::paypingIdentity($seller)
            : self::defaultSheba($seller);
    }

    /**
     * v0.70.0 — THE WALLET ALLOCATION of a (possibly mixed-paid) order —
     * the SINGLE source of truth shared by SplitPlan::forOrder (gateway
     * shares) AND WalletService::creditOrder (settlement snapshot), so
     * both sides always describe the SAME money.
     *
     * The customer-wallet part of a mixed order (orders.wallet_paid_amount)
     * is allocated across the per-shop shipment slices IN ORDER: each
     * slice absorbs min(sliceTotal, remaining wallet) — sliceTotal =
     * goodsNet + shipping (the slice's payable share; پس‌کرایه shipping
     * rides cash and the discount is already inside goodsNet).
     *
     * @return array<int, array{wallet: int, online: int}> shop_id → {wallet share, online share}
     */
    public static function walletSlices(Order $order): array
    {
        $slices = OrderShipment::query()
            ->where('order_id', $order->id)
            ->whereNotNull('shop_id')
            ->orderBy('id')
            ->get();

        $remaining = max(0, (int) $order->wallet_paid_amount);
        $allocation = [];

        foreach ($slices as $slice) {
            $shopId = (int) $slice->shop_id;
            $goodsNet = max(0, (int) $slice->items_total - (int) $slice->discount_amount);
            $sliceTotal = $goodsNet + max(0, (int) $slice->shipping_cost);

            $walletShare = min($sliceTotal, $remaining);
            $remaining -= $walletShare;

            $allocation[$shopId] = [
                'wallet' => $walletShare,
                'online' => max(0, $sliceTotal - $walletShare),
            ];
        }

        return $allocation;
    }

    /**
     * Build the split plan for an order — NULL means «the standard flow»:
     * the whole amount lands in the platform merchant account and every
     * seller's share is credited to the in-app wallet after verification
     * (WalletService::creditOrder).
     *
     * Share rules mirror WalletService EXACTLY (multi-vendor settlement
     * wave): the per-shop base is the order_shipments slice —
     *   goodsNet   = max(0, slice.items_total − slice.discount_amount)
     *   shipping   = slice.shipping_cost (پس‌کرایه slices are 0 by
     *                construction — the seller collects that cash himself)
     *   commission = seller override (else global default) applied to the
     *                goods AFTER discount ONLY, never on the shipping
     *   payout     = max(0, goodsNet + shipping − commission)
     * These shares become the gateway's split destinations.
     *
     * v0.70.0 — MIXED PAYMENT (پرداخت ترکیبی, owner's worked example):
     * order 5,000,000 — 2,000,000 paid from the customer wallet, 3,000,000
     * online, 10% commission → seller receives 4,500,000 total, platform
     * keeps 500,000. The ONLINE slice (3M) rides تسهیم: the gateway sends
     * the seller onlineShare − FULL commission (2.5M) and the commission
     * stays in the platform merchant account. The wallet slice (2M) never
     * touched the gateway — it is credited to the SELLER WALLET directly
     * by WalletService::creditOrder (internal ledger). The FULL commission
     * is always computed on the whole goodsNet (never only the online
     * part), and when the commission is bigger than a slice's online
     * share, the excess is deducted from that slice's WALLET credit — the
     * seller's total payout never exceeds goodsNet + shipping − commission.
     *
     * @return array{gateway: string, shares: list<array{shop_id: int, shop_name: string, seller_id: int, destination: string, amount: int, items_total: int, discount_amount: int, shipping_cost: int, wallet_share: int, online_share: int}>}|null
     */
    public static function forOrder(Order $order, string $gateway): ?array
    {
        if (! self::enabled($gateway)) {
            return null;
        }

        /*
         * The per-shop settlement slices are the single source of truth
         * (created inside Order::createFromCart → ensureShopShipments) —
         * they already carry each shop's discount share and shipping cost.
         */
        $slices = OrderShipment::query()
            ->where('order_id', $order->id)
            ->whereNotNull('shop_id')
            ->get();

        $walletByShop = self::walletSlices($order);
        $plan = [];

        foreach ($slices as $slice) {
            $shop = Shop::query()->find((int) $slice->shop_id);

            if (! $shop || ! $shop->seller_id) {
                return null; // orphan shop — whole order takes the wallet path
            }

            /** @var Seller $seller */
            $seller = Seller::query()->find((int) $shop->seller_id);

            if (! $seller) {
                return null;
            }

            // v0.28.0 — الزام کارت بانکی: without at least ONE registered
            // card the seller's money has no reliable bank destination →
            // the WHOLE order takes the wallet path (never a partial split).
            if (! self::sellerHasBankCard($seller)) {
                return null;
            }

            $goodsNet = max(0, (int) $slice->items_total - (int) $slice->discount_amount);
            $shipping = max(0, (int) $slice->shipping_cost);
            $commission = $goodsNet > 0 ? $seller->commissionFor($goodsNet) : 0;

            // v0.70.0 — the wallet/online split of THIS slice (0 wallet when
            // the order was paid online in full)
            $walletShare = (int) ($walletByShop[(int) $shop->id]['wallet'] ?? 0);
            $onlineShare = max(0, $goodsNet + $shipping - $walletShare);

            // تسهیم only carries the ONLINE money: the gateway sends the
            // seller what remains of the online share after the FULL
            // commission; when the commission exceeds the online share the
            // split share clips to zero (WalletService then deducts the
            // excess from the seller's wallet credit instead).
            $payout = max(0, $onlineShare - $commission);

            if ($payout <= 0 && $walletShare <= 0) {
                continue; // commission swallows the whole share — nothing to split
            }

            $destination = self::sellerDestination($gateway, $seller);

            if ($destination === null || $destination === '') {
                /*
                 * ONE shop without a destination → the WHOLE order goes to
                 * the wallet path. A partial split would send one shop's
                 * money to a sheba and another's into the wallet, leaving
                 * the books irreconcilable.
                 */
                return null;
            }

            if ($payout > 0) {
                $plan[] = [
                    'shop_id' => (int) $shop->id,
                    'shop_name' => (string) $shop->name,
                    'seller_id' => (int) $seller->id,
                    'destination' => $destination,
                    'amount' => $payout,
                    'items_total' => (int) $slice->items_total,
                    'discount_amount' => (int) $slice->discount_amount,
                    'shipping_cost' => $shipping,
                    'wallet_share' => $walletShare,
                    'online_share' => $onlineShare,
                ];
            }
        }

        if ($plan === []) {
            return null; // nothing to split (all-commission order) — standard flow
        }

        $max = self::MAX_SHARES[$gateway] ?? null;

        if ($max !== null && count($plan) > $max) {
            return null; // gateway's split-array limit exceeded — wallet path
        }

        return [
            'gateway' => $gateway,
            'shares' => $plan,
        ];
    }

    /**
     * BANK-CARD GATE (v0.28.0): split payment is only allowed for sellers
     * who completed the bank-cards section of their panel (حداقل یک کارت).
     */
    public static function sellerHasBankCard(Seller $seller): bool
    {
        return BankCard::query()->where('seller_id', $seller->id)->exists();
    }

    /**
     * PayPing shared payment identifies the recipient by the identity the
     * seller registered at PayPing — for sellers that is their login
     * mobile in the LOCAL 09xxxxxxxxx form. The DB stores the E.164-ish
     * 989xxxxxxxxx (Phone::normalize) — convert before matching
     * (v0.28.0 BUGFIX: the raw stored value never matched ^09\d{9}$, so
     * the payping split silently ALWAYS fell back to the wallet path).
     */
    private static function paypingIdentity(Seller $seller): ?string
    {
        $local = Phone::toLocal(trim((string) $seller->phone));

        return preg_match('/^09\d{9}$/', $local) === 1 ? $local : null;
    }

    /** The seller's default bank card's sheba (falls back to any card with one). */
    private static function defaultSheba(Seller $seller): ?string
    {
        $card = BankCard::query()
            ->where('seller_id', $seller->id)
            ->where('sheba', '!=', '')
            ->whereNotNull('sheba')
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();

        $sheba = trim((string) ($card?->sheba ?? ''));

        return $sheba !== '' ? $sheba : null;
    }
}
