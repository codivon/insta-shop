<?php

namespace App\Support\Wallet;

use App\Models\Order;
use App\Models\OrderShipment;
use App\Models\Seller;
use App\Models\Shop;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Support\Banking;
use App\Support\Fmt;
use App\Support\Payments\BnplSettlements;
use App\Support\Payments\PaymentService;
use App\Support\Payments\SplitPlan;
use App\Support\SellerNotifier;
use App\Support\Sms\SmsTemplates;
use Illuminate\Support\Facades\DB;

/**
 * Wallet ledger service.
 *
 * A paid order credits every shop that has items in it — AFTER deducting
 * the platform commission (batch 80, multi-vendor settlement wave):
 *   • the authoritative per-shop base is the shop's order_shipments SLICE:
 *     goodsNet   = max(0, slice.items_total − slice.discount_amount)
 *     shipping   = slice.shipping_cost (پس‌کرایه slices are 0 by construction
 *                  — the seller collects that cash on delivery, never here)
 *     commission = seller->commissionFor(goodsNet) — applies to the goods
 *                  AFTER discount ONLY, never on the shipping;
 *     payout     = max(0, goodsNet + shipping − commission);
 *   • the SELLER's own commission override (percent|fixed) wins, else the
 *     global default from settings («تنظیمات فروشگاه‌ها»);
 *   • the deposit report states exactly how each component was derived.
 * Withdrawals reserve the balance immediately (pending); rejecting a
 * withdrawal refunds it.
 */
final class WalletService
{
    /**
     * Credit the shops of a paid order (called inside finalizePaid).
     *
     * v0.27.0 — پرداخت تسهیمی: when the order's seller shares were settled
     * DIRECTLY to the sellers' bank destinations through the gateway's
     * split API (orders.split_payment), the money NEVER entered the
     * platform account — so no wallet deposit happens; the settlement
     * snapshot is still persisted (settlement=sheba) so the admin income
     * reports stay complete, and the seller gets an explicit
     * «واریز مستقیم به شبا» notification.
     */
    public static function creditOrder(Order $order): void
    {
        /*
         * v0.30.0 — درگاه‌های اقساطی (دیجی‌پی/اسنپ‌پی/ترب‌پی): تسویهٔ پذیرنده
         * نزد این درگاه‌ها سرِ ماه انجام می‌شود، پس پرداخت هرگز آنی به کیف
         * پول نمی‌رسد — به‌جای واریز، یک ردیف «در انتظار تسویه» برای هر
         * فروشگاه ساخته می‌شود که کران روزانه (bnpl:settle) در سررسیدِ
         * پیکربندی‌شده واریزش می‌کند و در کیف پول فروشنده به‌صورت کم‌رنگ با
         * پیام «بعد از تسویه … به کیف پول شما واریز می‌شود» دیده می‌شود.
         */
        if ($order->isBnpl()) {
            BnplSettlements::createForOrder($order);

            return;
        }

        /*
         * The per-shop settlement slices are the single source of truth.
         * Order::createFromCart runs ensureShopShipments INSIDE the creation
         * transaction, so every paid order already owns its slices; the
         * call below is a cheap write-if-missing reconciliation that only
         * ever fires for legacy rows (steady state = one indexed EXISTS).
         */
        $order->ensureShopShipments();

        $slices = OrderShipment::query()
            ->where('order_id', $order->id)
            ->whereNotNull('shop_id')
            ->get();

        $snapshot = [];
        $split = (bool) $order->split_payment;

        /*
         * v0.70.0 — MIXED PAYMENT (پرداخت ترکیبی): the part of the order
         * the customer paid from THEIR wallet. The allocation per shop
         * slice comes from SplitPlan::walletSlices — the SAME helper the
         * split plan used, so the gateway shares and this settlement
         * always describe the same money.
         */
        $walletPaid = (int) $order->wallet_paid_amount;
        $walletByShop = $walletPaid > 0 ? SplitPlan::walletSlices($order) : [];

        foreach ($slices as $slice) {
            $shopId = (int) $slice->shop_id;

            /*
             * THE settlement formula (multi-vendor wave):
             *   goodsNet   = max(0, items_total − discount_amount)
             *   shipping   = slice shipping (POD slices are 0 by construction)
             *   commission = commissionFor(goodsNet) — goods AFTER discount
             *                only, never on the shipping — v0.70.0: on the
             *                FULL slice goods (never only the online part)
             *   payout     = max(0, goodsNet + shipping − commission)
             */
            $goodsNet = max(0, (int) $slice->items_total - (int) $slice->discount_amount);
            $shipping = max(0, (int) $slice->shipping_cost);

            // order_shipments carry shop_id — wallets belong to the seller
            $shop = Shop::query()->find($shopId);

            if (! $shop || ! $shop->seller_id) {
                continue;
            }

            $sellerId = (int) $shop->seller_id;

            /** @var Seller $seller */
            $seller = Seller::query()->find($sellerId);

            [$commissionType, $commissionValue] = $seller?->resolvedCommission() ?? ['percent', 0];

            // سقف کمیسیون (v0.46.0) — commissionFor is the capped cut; the raw
            // cut before the cap is only used for the transparency report
            // («سقف کمیسیون اعمال شد» + the snapshot's commission_capped keys)
            $rawCommission = $goodsNet > 0 && $seller ? $seller->rawCommissionFor($goodsNet) : 0;
            $commission = $goodsNet > 0 && $seller ? $seller->commissionFor($goodsNet) : 0;
            $commissionCapped = $rawCommission > $commission;
            $payout = max(0, $goodsNet + $shipping - $commission);

            /*
             * v0.70.0 — this slice's customer-wallet share and its online
             * share. On a split order the ONLINE share rides تسهیم (the
             * gateway sends the seller onlineShare − FULL commission) and
             * the WALLET share is credited to the seller wallet here —
             * exactly the owner's worked example: 2M wallet + 3M online −
             * 500K commission ⇒ seller 4.5M (2M wallet credit + 2.5M sheba),
             * platform 500K.
             */
            $walletShare = (int) ($walletByShop[$shopId]['wallet'] ?? 0);
            $onlineShare = max(0, $goodsNet + $shipping - $walletShare);
            $onlineSplitAmount = $split ? max(0, $onlineShare - $commission) : 0;
            $sellerWalletCredit = $split ? max(0, $payout - $onlineSplitAmount) : $payout;

            $snapshot[] = [
                'shop_id' => $shopId,
                'shop_name' => (string) ($shop->name ?? ''),
                'items_total' => (int) $slice->items_total,
                // multi-vendor wave — component breakdown (additive keys;
                // every pre-existing key keeps its meaning for old rows)
                'discount_amount' => (int) $slice->discount_amount,
                'shipping_cost' => $shipping,
                'commission_base' => $goodsNet,
                'commission_type' => $commissionType,
                'commission_value' => (int) $commissionValue,
                'commission_amount' => $commission,
                // v0.46.0 — سقف کمیسیون transparency (additive keys; old rows
                // and the admin income page simply never see them — every
                // reader there maps with `?? 0` defaults)
                ...($commissionCapped ? ['commission_capped' => true, 'commission_ceiling' => (int) Seller::commissionCeiling()] : []),
                'payout' => $payout,
                // v0.70.0 — mixed-payment reporting (گزارش‌ها): what the
                // customer paid from their wallet for this slice, what the
                // gateway split to the seller's destination, and what the
                // seller wallet received internally
                ...($walletShare > 0 ? [
                    'wallet_paid_share' => $walletShare,
                    'online_share' => $onlineShare,
                    'online_split_amount' => $onlineSplitAmount,
                    'seller_wallet_credit' => $sellerWalletCredit,
                    'customer_wallet' => true,
                ] : []),
                // v0.27.0 — split orders record WHERE the payout went
                ...($split ? ['settlement' => 'sheba', 'sheba' => $seller !== null
                    ? SplitPlan::sellerDestination(self::splitGateway($order), $seller)
                    : null] : []),
            ];

            if ($sellerWalletCredit <= 0) {
                if ($split && $onlineSplitAmount > 0) {
                    /*
                     * تسهیم WITHOUT any wallet share (pure online split — the
                     * v0.27.0 path): the share left the gateway directly for
                     * the seller's bank destination.
                     *
                     * v0.76.0 — owner request «هر جدول تراکنش بانکی یا کیف پول
                     * باید توضیحات کامل داشته باشند»: the bank leg now leaves
                     * a TYPE_SPLIT ledger row — the full breakdown + gateway
                     * + destination — so the seller's transaction table shows
                     * the money that never touched the wallet. Balance is
                     * NOT incremented (it is a bank receipt, not wallet cash).
                     */
                    $gateway = self::splitGateway($order);
                    $destinationRaw = $seller !== null ? SplitPlan::sellerDestination($gateway, $seller) : null;
                    $destination = self::destinationClause($destinationRaw, $gateway);
                    $commissionCarried = max(0, min($commission, $onlineShare));

                    self::recordSplitLeg(
                        $order,
                        Wallet::ensureForSeller($sellerId),
                        $onlineSplitAmount,
                        $commissionCarried,
                        'سهم فروش از سفارش #'.self::orderCode($order)
                            .' — '.self::goodsClause((int) $slice->items_total, (int) $slice->discount_amount, $shipping)
                            .self::commissionClause($commission, $commissionType, $commissionValue, $commissionCapped)
                            .' — تسهیم مستقیم از طریق '.self::gatewayLabelOf($gateway).' به '.$destination.' واریز شد — این مبلغ وارد موجودی کیف پول نمی‌شود',
                    );

                    SellerNotifier::notify(
                        $sellerId,
                        'wallet.deposit',
                        'واریز مستقیم به حساب شما 💳 '.Fmt::money($onlineSplitAmount),
                        self::depositDescription($order, (int) $slice->items_total, (int) $slice->discount_amount, $shipping, $commission, $commissionType, $commissionValue, $commissionCapped)
                            .' — مستقیماً از درگاه پرداخت به '.($destinationRaw !== null && $destinationRaw !== '' ? ($gateway === 'payping' ? $destinationRaw : Banking::formatSheba($destinationRaw)) : 'حساب تسهیم شما در درگاه').' واریز شد.',
                        route('seller.orders'),
                        'wallet',
                    );
                }

                continue;
            }

            if ($split) {
                /*
                 * تسهیم + mixed wallet: the online share left the gateway
                 * directly for the seller's bank destination; the WALLET
                 * share the gateway never saw is credited to the seller
                 * wallet here (internal ledger money — the customer's
                 * wallet balance was debited INTO the platform at
                 * checkout). Idempotent like the standard deposit.
                 */
                $wallet = Wallet::ensureForSeller($sellerId);

                $exists = WalletTransaction::query()
                    ->where('wallet_id', $wallet->id)
                    ->where('order_id', $order->id)
                    ->where('type', WalletTransaction::TYPE_DEPOSIT)
                    ->exists();

                if ($exists) {
                    continue; // idempotent
                }

                $wallet->increment('balance', $sellerWalletCredit);

                $gateway = self::splitGateway($order);
                $destinationRaw = $seller !== null ? SplitPlan::sellerDestination($gateway, $seller) : null;
                $destination = self::destinationClause($destinationRaw, $gateway);

                /*
                 * v0.76.0 — the FULL payment composition in the description:
                 * which part came from the customer wallet (this row), which
                 * part the gateway split to the seller's bank destination,
                 * and through which gateway — so the seller never has to
                 * guess how the order was settled.
                 */
                $mixedDescription = 'سهم فروش از سفارش #'.self::orderCode($order)
                    .' — پرداخت ترکیبی: سهم کیف‌پولی مشتری '.Fmt::money($walletShare)
                    .($sellerWalletCredit === $walletShare
                        ? ' به کیف پول شما واریز شد'
                        : ' به کیف پول شما واریز شد (پس از کسر مازاد کمیسیون: '.Fmt::money(max(0, $walletShare - $sellerWalletCredit)).')')
                    .($onlineSplitAmount > 0
                        ? '؛ سهم آنلاین پس از کسر کمیسیون، '.Fmt::money($onlineSplitAmount).' به '.$destination.' از طریق '.self::gatewayLabelOf($gateway).' واریز شد'
                        : '؛ کمیسیون، کل سهم آنلاین این سفارش را پوشش داد');

                WalletTransaction::query()->create([
                    'wallet_id' => $wallet->id,
                    'type' => WalletTransaction::TYPE_DEPOSIT,
                    'amount' => $sellerWalletCredit,
                    'commission' => max(0, $commission - max(0, $onlineShare - $commission)),
                    'status' => WalletTransaction::STATUS_DONE,
                    'order_id' => $order->id,
                    'description' => mb_substr($mixedDescription, 0, 255),
                ]);

                if ($onlineSplitAmount > 0) {
                    self::recordSplitLeg(
                        $order,
                        $wallet,
                        $onlineSplitAmount,
                        max(0, min($commission, $onlineShare)),
                        'سهم آنلاین از سفارش #'.self::orderCode($order)
                            .' — '.self::goodsClause((int) $slice->items_total, (int) $slice->discount_amount, $shipping)
                            .' — تسهیم پس از کسر کمیسیون '.Fmt::money(max(0, min($commission, $onlineShare))).' از طریق '.self::gatewayLabelOf($gateway).' به '.$destination.' واریز شد — این مبلغ وارد موجودی کیف پول نمی‌شود',
                    );
                }

                SellerNotifier::notify(
                    $sellerId,
                    'wallet.deposit',
                    'واریز بخش کیف‌پولی سفارش 💰 '.Fmt::money($sellerWalletCredit),
                    $mixedDescription.' — بخش آنلاین سفارش مستقیماً از درگاه به حساب تسهیم شما واریز شده است.',
                    route('seller.wallet'),
                    'wallet',
                );

                continue;
            }

            $wallet = Wallet::ensureForSeller($sellerId);

            $exists = WalletTransaction::query()
                ->where('wallet_id', $wallet->id)
                ->where('order_id', $order->id)
                ->where('type', WalletTransaction::TYPE_DEPOSIT)
                ->exists();

            if ($exists) {
                continue; // idempotent
            }

            $wallet->increment('balance', $sellerWalletCredit);

            /*
             * v0.76.0 — the deposit description now also states HOW the
             * order was paid: full-online through which gateway, or the
             * mixed wallet+online composition — alongside the classic
             * goods/discount/shipping/commission breakdown.
             */
            $depositText = self::depositDescription($order, (int) $slice->items_total, (int) $slice->discount_amount, $shipping, $commission, $commissionType, $commissionValue, $commissionCapped)
                .self::walletPathComposition($order, $walletShare, $onlineShare);

            WalletTransaction::query()->create([
                'wallet_id' => $wallet->id,
                'type' => WalletTransaction::TYPE_DEPOSIT,
                'amount' => $sellerWalletCredit,
                'commission' => $commission,
                'status' => WalletTransaction::STATUS_DONE,
                'order_id' => $order->id,
                'description' => mb_substr($depositText, 0, 255),
            ]);

            // seller notification: «واریز به کیف پول»
            SellerNotifier::notify(
                $sellerId,
                'wallet.deposit',
                'واریز به کیف پول 💰 '.Fmt::money($sellerWalletCredit),
                $depositText,
                route('seller.wallet'),
                'wallet',
            );

            /* v0.69.0 — owner request: «وقتی سفارشی ثبت میشود و اگر هزینهٔ سفارش
             * به کیف پول فروشنده واریز میشود، باید پیام واریز هم برای فروشنده
             * بره» — the deposit SMS rides the exact notification above (the
             * قالب wallet.deposit of مرکز پیامک; best-effort — an SMS
             * failure never breaks the settlement).
             *
             * v0.70.0 — the MIXED path above (split + wallet share) sends
             * its own seller notification; the wallet-part SMS rides it too
             * (same template, same best-effort rule). */
            if ($seller !== null && (string) $seller->phone !== '') {
                try {
                    SmsTemplates::send('wallet.deposit', (string) $seller->phone, [
                        'amount' => Fmt::fa($sellerWalletCredit),
                        'balance' => Fmt::fa((int) $wallet->balance),
                    ], 'seller');
                } catch (\Throwable $e) {
                    logger()->warning('wallet.deposit SMS failed: '.$e->getMessage());
                }
            }
        }

        // Persist the settlement snapshot (used by the admin income page).
        if ($snapshot !== [] && ! $order->commissions) {
            $order->forceFill(['commissions' => $snapshot])->save();
        }
    }

    /**
     * Deposit report text — states the FULL breakdown explicitly:
     * goods (raw slice total) − discount + shipping − commission.
     * When «سقف کمیسیون» actually capped the cut, a short note is appended
     * so the seller understands why the commission looks smaller.
     */
    private static function depositDescription(Order $order, int $itemsTotal, int $discount, int $shipping, int $commission, string $type, int $value, bool $commissionCapped = false): string
    {
        return 'سهم فروش از سفارش #'.self::orderCode($order)
            .' — '.self::goodsClause($itemsTotal, $discount, $shipping)
            .self::commissionClause($commission, $type, $value, $commissionCapped);
    }

    /* ───── v0.76.0 — «توضیحات کامل» building blocks (owner request) ─────
     * Every wallet/bank transaction row carries a self-contained Persian
     * explanation: WHAT the money is, HOW the order was paid (wallet vs
     * online, through which gateway), WHERE the تسهیم share landed and
     * WHY the commission looks the way it does — so sellers and admins
     * never have to reconstruct the settlement by hand. */

    /** «کالا: X − تخفیف: D + ارسال: S» — the goods breakdown clause. */
    private static function goodsClause(int $itemsTotal, int $discount, int $shipping): string
    {
        return 'کالا: '.Fmt::money($itemsTotal)
            .' − تخفیف: '.Fmt::money($discount)
            .' + ارسال: '.Fmt::money($shipping);
    }

    /** The commission clause — zero, percent or fixed, + the ceiling note. */
    private static function commissionClause(int $commission, string $type, int $value, bool $commissionCapped): string
    {
        if ($commission <= 0) {
            return ' — بدون کمیسیون'.($commissionCapped ? ' — سقف کمیسیون اعمال شد' : '');
        }

        $label = $type === 'fixed'
            ? 'مبلغ ثابت '.Fmt::money($value)
            : Fmt::toFa($value).'٪';

        return ' — کمیسیون ('.$label.'): '.Fmt::money($commission).' کسر شد'
            .($commissionCapped ? ' — سقف کمیسیون اعمال شد' : '');
    }

    /** Persian label of a gateway key (the raw key as a last resort). */
    private static function gatewayLabelOf(string $gateway): string
    {
        return PaymentService::GATEWAYS[$gateway] ?? $gateway;
    }

    /**
     * Masked split-destination clause for descriptions — «شبا IR…۱۲۳۴»
     * for sheba gateways, «هویت پی‌پینگ 0912***789» for PayPing identities.
     */
    private static function destinationClause(?string $destination, string $gateway): string
    {
        $destination = trim((string) $destination);

        if ($destination === '') {
            return 'حساب تسهیم شما در درگاه';
        }

        if ($gateway === 'payping') {
            return 'هویت پی‌پینگ '.substr($destination, 0, 4).'***'.substr($destination, -3);
        }

        return 'شبا IR…'.Banking::shebaTail($destination);
    }

    /**
     * The payment-composition clause of a WALLET-PATH deposit (non-split
     * orders): full-online vs the mixed wallet+online composition, always
     * naming the gateway the online part came through.
     */
    private static function walletPathComposition(Order $order, int $walletShare, int $onlineShare): string
    {
        $gateway = self::gatewayLabelOf(self::splitGateway($order));

        if ($walletShare <= 0) {
            return ' — پرداخت آنلاین کامل از طریق '.$gateway.'؛ سهم خالص به کیف پول واریز شد';
        }

        return ' — پرداخت ترکیبی: '.Fmt::money($walletShare).' از کیف پول مشتری + '
            .Fmt::money($onlineShare).' آنلاین از طریق '.$gateway
            .'؛ سهم خالص به کیف پول واریز شد';
    }

    /**
     * v0.76.0 — THE BANK-LEG LEDGER ROW: on a تسهیم order the seller's
     * online share never enters the platform — the gateway sends it
     * straight to the seller's bank destination. Until now that money
     * left NO trace in the transaction tables (only a notification). The
     * TYPE_SPLIT row is that trace: amount = the split share, commission =
     * the cut the online leg carried, description = the full breakdown
     * + gateway + destination + the explicit note that it never joins the
     * wallet balance. Idempotent per (wallet, order, type).
     */
    private static function recordSplitLeg(Order $order, Wallet $wallet, int $amount, int $commissionCarried, string $description): void
    {
        if ($amount <= 0) {
            return;
        }

        $exists = WalletTransaction::query()
            ->where('wallet_id', $wallet->id)
            ->where('order_id', $order->id)
            ->where('type', WalletTransaction::TYPE_SPLIT)
            ->exists();

        if ($exists) {
            return; // idempotent — a retried finalize never double-records
        }

        WalletTransaction::query()->create([
            'wallet_id' => $wallet->id,
            'type' => WalletTransaction::TYPE_SPLIT,
            'amount' => $amount,
            'commission' => $commissionCarried,
            'status' => WalletTransaction::STATUS_DONE,
            'order_id' => $order->id,
            'description' => mb_substr($description, 0, 255),
        ]);
    }

    /**
     * Reserve balance and log a pending withdrawal request (null = insufficient).
     *
     * The destination is the seller's DEFAULT bank CARD (the request box no
     * longer asks for a sheba) — both the masked card number and the card's
     * sheba are snapshotted so the admin can actually pay it out later.
     */
    public static function requestWithdrawal(Wallet $wallet, int $amount, string $sheba, ?string $cardNumber = null): ?WalletTransaction
    {
        return DB::transaction(function () use ($wallet, $amount, $sheba, $cardNumber) {
            $fresh = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->first();

            // HARDENING (v0.21.0): reject non-positive amounts explicitly —
            // decrement('balance', -N) would CREDIT the wallet; the only
            // caller validates today, but the service must not trust that.
            if (! $fresh || $amount <= 0 || $fresh->balance < $amount) {
                return null;
            }

            $fresh->decrement('balance', $amount);

            return WalletTransaction::query()->create([
                'wallet_id' => $fresh->id,
                'type' => WalletTransaction::TYPE_WITHDRAWAL,
                'amount' => $amount,
                'status' => WalletTransaction::STATUS_PENDING,
                'description' => $cardNumber
                    ? 'درخواست برداشت به کارت '.Banking::maskCard($cardNumber)
                    : 'درخواست برداشت به شبا '.$sheba,
                'sheba' => $sheba,
                'card_number' => $cardNumber,
            ]);
        });
    }

    /**
     * Admin approves a pending withdrawal (money was reserved at request time).
     * The optional note (توضیحات) is shown to the seller verbatim.
     */
    public static function approveWithdrawal(WalletTransaction $tx, ?string $adminNote = null): bool
    {
        if (! $tx->isWithdrawal()) {
            return false;
        }

        /*
         * SECURITY (v0.21.0): atomic pending→done transition (affected-rows
         * check). The old check-then-act allowed approve+reject in two tabs
         * to BOTH succeed — refunding the reserved balance AND paying out.
         */
        $claimed = WalletTransaction::query()
            ->whereKey($tx->id)
            ->where('status', WalletTransaction::STATUS_PENDING)
            ->update([
                'status' => WalletTransaction::STATUS_DONE,
                'admin_note' => $adminNote !== '' && $adminNote !== null ? trim($adminNote) : null,
                'description' => 'برداشت تأییدشده — '.Fmt::money($tx->amount).' به '.($tx->card_number ? 'کارت '.Banking::maskCard($tx->card_number) : (string) $tx->sheba).' واریز شد',
            ]);

        if ($claimed === 0) {
            return false;
        }

        $destination = $tx->card_number
            ? 'کارت '.Banking::maskCard($tx->card_number)
            : (string) $tx->sheba;

        SellerNotifier::notify(
            $tx->wallet?->seller_id,
            'wallet.withdraw',
            'درخواست برداشت تأیید شد ✅ '.Fmt::money($tx->amount),
            'مبلغ برداشت به '.$destination.' ارسال شد.'.($tx->admin_note ? ' توضیح مدیر: '.$tx->admin_note : ''),
            route('seller.wallet'),
            'wallet',
            $tx,
        );

        // v0.59.0 — «برداشت کیف پول» SMS to the seller's own phone
        // (best-effort — an SMS failure never breaks the payout).
        $approvedSeller = $tx->wallet?->seller_id !== null ? Seller::query()->find($tx->wallet->seller_id) : null;

        if ($approvedSeller !== null && (string) $approvedSeller->phone !== '') {
            try {
                SmsTemplates::send('wallet.withdraw_approved', (string) $approvedSeller->phone, [
                    'amount' => Fmt::fa($tx->amount),
                ], 'seller');
            } catch (\Throwable $e) {
                logger()->warning('wallet.withdraw_approved SMS failed: '.$e->getMessage());
            }
        }

        return true;
    }

    /**
     * Admin rejects a pending withdrawal → refund the reserved balance.
     * The note (توضیحات) tells the seller WHY — e.g. wrong card digits.
     */
    public static function rejectWithdrawal(WalletTransaction $tx, ?string $adminNote = null): bool
    {
        if (! $tx->isWithdrawal()) {
            return false;
        }

        /*
         * SECURITY (v0.21.0): atomic pending→rejected transition — the
         * refund increment runs ONLY when this call wins the pending row
         * (mirrors approveWithdrawal; kills the approve+reject double-spend).
         */
        $refunded = DB::transaction(function () use ($tx, $adminNote): bool {
            $claimed = WalletTransaction::query()
                ->whereKey($tx->id)
                ->where('status', WalletTransaction::STATUS_PENDING)
                ->update([
                    'status' => WalletTransaction::STATUS_REJECTED,
                    'admin_note' => $adminNote !== '' && $adminNote !== null ? trim($adminNote) : null,
                    'description' => 'درخواست رد شد — مبلغ به کیف پول بازگشت',
                ]);

            if ($claimed === 0) {
                return false;
            }

            $tx->wallet->increment('balance', $tx->amount);

            return true;
        });

        if (! $refunded) {
            return false;
        }

        SellerNotifier::notify(
            $tx->wallet?->seller_id,
            'wallet.withdraw',
            'درخواست برداشت رد شد ⛔ '.Fmt::money($tx->amount),
            'مبلغ به کیف پول فروشگاه شما بازگشت.'.($tx->admin_note ? ' توضیح مدیر: '.$tx->admin_note : ''),
            route('seller.wallet'),
            'wallet',
            $tx,
        );

        // v0.59.0 — «رد درخواست برداشت» SMS (best-effort).
        $rejectedSeller = $tx->wallet?->seller_id !== null ? Seller::query()->find($tx->wallet->seller_id) : null;

        if ($rejectedSeller !== null && (string) $rejectedSeller->phone !== '') {
            try {
                SmsTemplates::send('wallet.withdraw_rejected', (string) $rejectedSeller->phone, [
                    'amount' => Fmt::fa($tx->amount),
                ], 'seller');
            } catch (\Throwable $e) {
                logger()->warning('wallet.withdraw_rejected SMS failed: '.$e->getMessage());
            }
        }

        return true;
    }

    /** Human order code (#id padded). */
    public static function orderCode(Order $order): string
    {
        return str_pad((string) $order->id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * v0.69.0 — ADMIN MANUAL WALLET ADJUSTMENT (owner request: «حتی بتوانیم
     * تراکنش کیف پول (افزایش و کاهش) ثبت کنیم» — the admin shop page).
     *
     * A signed entry: direction 'deposit' credits the wallet (+amount),
     * 'withdraw' debits it (−amount, refused when the balance would go
     * negative — the ledger must never show more money than exists).
     * The row lands in the seller's ledger with the admin note verbatim,
     * the seller gets an in-app notification, and the action is logged to
     * the admin activity trail.
     *
     * @param  string  $direction  'deposit'|'withdraw'
     * @param  string|null  $note  Optional admin note shown to the seller
     * @return WalletTransaction|null null when the balance cannot cover a withdraw
     */
    public static function adminAdjust(Wallet $wallet, string $direction, int $amount, ?string $note = null): ?WalletTransaction
    {
        $amount = max(0, $amount);

        if ($amount <= 0 || ! in_array($direction, ['deposit', 'withdraw'], true)) {
            return null;
        }

        $isDeposit = $direction === 'deposit';

        $tx = DB::transaction(function () use ($wallet, $isDeposit, $amount, $note): ?WalletTransaction {
            $fresh = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->first();

            if (! $fresh) {
                return null;
            }

            if (! $isDeposit && $fresh->balance < $amount) {
                return null; // never let the ledger go negative
            }

            $fresh->{$isDeposit ? 'increment' : 'decrement'}('balance', $amount);

            return WalletTransaction::query()->create([
                'wallet_id' => $fresh->id,
                'type' => $isDeposit ? WalletTransaction::TYPE_DEPOSIT : WalletTransaction::TYPE_WITHDRAWAL,
                'amount' => $amount,
                'status' => WalletTransaction::STATUS_DONE,
                'description' => ($isDeposit ? 'افزایش دستی توسط مدیریت' : 'کاهش دستی توسط مدیریت')
                    .($note !== null && trim($note) !== '' ? ' — '.trim($note) : ''),
            ]);
        });

        if ($tx === null) {
            return null;
        }

        $sellerId = $tx->wallet?->seller_id;

        if ($sellerId !== null) {
            SellerNotifier::notify(
                $sellerId,
                'wallet.deposit',
                ($isDeposit ? 'افزایش کیف پول 🪙 ' : 'کاهش کیف پول ⛔ ').Fmt::money($amount),
                ($isDeposit ? 'مبلغ '.Fmt::money($amount).' توسط پشتیبانی به کیف پول شما اضافه شد.' : 'مبلغ '.Fmt::money($amount).' توسط پشتیبانی از کیف پول شما کسر شد.')
                    .($note !== null && trim($note) !== '' ? ' توضیح: '.trim($note) : ''),
                route('seller.wallet'),
                'wallet',
                $tx,
            );
        }

        return $tx;
    }

    /** The gateway that carried a (possibly split) order's payment. */
    private static function splitGateway(Order $order): string
    {
        return (string) ($order->gateway !== '' && $order->gateway !== null ? $order->gateway : 'asanpardakht');
    }
}
