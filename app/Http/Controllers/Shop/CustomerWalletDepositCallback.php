<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\CustomerWalletDeposit;
use App\Support\ActivityLogger;
use App\Support\AdminNotifier;
use App\Support\Fmt;
use App\Support\Payments\CustomerWalletDepositService;
use Illuminate\Http\Request;
use Shetabit\Multipay\Exceptions\PreviouslyVerifiedException;
use Throwable;

/**
 * Gateway callback for CUSTOMER wallet deposits (v0.70.0 — W2) — public
 * on purpose (banks redirect browsers here), mirroring Seller\
 * WalletDepositCallback:
 *
 *  • the deposit is identified by the `d` query param + its stored
 *    gateway reference and is protected by a per-deposit HMAC token
 *    (`t`, prefix «customer-deposit-callback:») — a guessed URL is
 *    dropped BEFORE any verify()/credit;
 *  • only a PENDING deposit can be finalized (idempotent credit — a
 *    retried callback re-enters the success path without double-crediting);
 *  • PreviouslyVerifiedException = the money WAS taken → success path.
 */
class CustomerWalletDepositCallback extends Controller
{
    public function __invoke(Request $request)
    {
        $deposit = CustomerWalletDeposit::query()->find((int) $request->input('d', 0));

        if (! $deposit) {
            return redirect()->route('landing');
        }

        /*
         * SECURITY: this endpoint is public — the per-deposit HMAC token
         * is the ONLY acceptable proof. Every tokenless/guessed callback
         * is rejected before any money can move.
         */
        if (! CustomerWalletDepositService::callbackTokenValid($deposit, (string) $request->input('t', ''))) {
            ActivityLogger::log(
                'security.payment_forgery',
                'درخواست جعلی callback واریز کیف پول مشتری برای ردیف '.Fmt::fa($deposit->id).' رد شد (بدون امضای معتبر).',
                subject: $deposit,
            );

            // Never leak the deposit's state — behave like an unknown id.
            return redirect()->route('landing');
        }

        if ($deposit->status !== CustomerWalletDeposit::STATUS_PENDING) {
            return redirect()->route('shop.wallet')
                ->with('wallet-flash', 'وضعیت واریز: '.$deposit->statusLabel());
        }

        try {
            $receipt = CustomerWalletDepositService::verify($deposit);
            $fresh = CustomerWalletDepositService::finalizePaid($deposit, $receipt->getReferenceId());

            ActivityLogger::log(
                'customer_wallet.deposit.done',
                'واریز '.Fmt::money($fresh->amount).' به کیف پول مشتری از درگاه '.$fresh->gateway.' موفق شد — کد رهگیری '.mb_substr($receipt->getReferenceId(), 0, 40),
                subject: $fresh,
                after: ['status' => 'done', 'amount' => (int) $fresh->amount],
            );

            AdminNotifier::notify(
                'customer_wallet.deposit.done',
                'واریز کیف پول مشتری ✅ '.Fmt::money($fresh->amount),
                'مشتری '.($fresh->customer?->full_name ?: Fmt::toFa((string) ($fresh->customer?->phone ?? ''))).' مبلغ '.Fmt::money($fresh->amount).' از درگاه '.$fresh->gateway.' به کیف پول واریز کرد.',
                route('admin.users.customers.show', ['customer' => $fresh->customer_id, 'tab' => 'wallet']),
                'wallet',
                $fresh,
            );

            return redirect()->route('shop.wallet')
                ->with('wallet-flash', 'واریز '.Fmt::money($fresh->amount).' تومان با موفقیت انجام شد و به کیف پول شما اضافه شد. ✅');
        } catch (PreviouslyVerifiedException $e) {
            // The trackId was already confirmed — the money WAS taken;
            // a duplicate/retried callback must NOT take the failure path.
            $fresh = CustomerWalletDepositService::finalizePaid($deposit, (string) ($deposit->gateway_ref !== '' ? $deposit->gateway_ref : 'previously-verified'));

            ActivityLogger::log(
                'customer_wallet.deposit.done',
                'واریز کیف پول مشتری تأیید شد (callback تکراری — تراکنش قبلاً وریفای شده بود)',
                subject: $fresh,
                after: ['status' => 'done'],
            );

            return redirect()->route('shop.wallet')
                ->with('wallet-flash', 'واریز '.Fmt::money($fresh->amount).' تومان قبلاً تأیید شده و به کیف پول شما اضافه شده است. ✅');
        } catch (Throwable $e) {
            CustomerWalletDepositService::markFailed($deposit, $e->getMessage());

            ActivityLogger::log(
                'customer_wallet.deposit.failed',
                'واریز '.Fmt::money($deposit->amount).' به کیف پول مشتری ناموفق بود',
                subject: $deposit,
                after: ['status' => 'failed', 'reason' => mb_substr($e->getMessage(), 0, 190)],
            );

            return redirect()->route('shop.wallet')
                ->with('wallet-deposit-error', 'پرداخت انجام نشد: '.mb_substr($e->getMessage(), 0, 120));
        }
    }
}
