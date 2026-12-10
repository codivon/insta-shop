<?php

namespace App\Livewire\Admin\Packages;

use App\Jobs\InstallPackageJob;
use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Models\InstalledModule;
use App\Models\PackagePurchase;
use App\Services\PackageApiException;
use App\Services\PackageApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use RuntimeException;
use Throwable;

/**
 * Admin — marketplace payment return (callback) page (v0.34.0).
 *
 * mount() does the whole job: verify the transaction on the marketplace,
 * mark the purchase paid/failed, queue the install on success and send
 * the admin back to the market with a session payment_result modal.
 */
#[Layout('layouts.admin-slot')]
#[Title('نتیجه پرداخت پکیج')]
class PaymentCallback extends Component
{
    use GuardsPermissions;

    protected static string $permission = 'admin.packages';

    public function mount(Request $request): void
    {
        $transactionId = $request->query('transaction_id')
            ?? $request->query('transactionId')
            ?? $request->query('Authority')
            ?? $request->query('tracking_code');

        $isCancelled = $request->query('cancel') === 'true' || $request->query('status') === 'failed';
        $gatewayError = $request->query('error');

        $purchase = PackagePurchase::query()
            ->when($transactionId, fn ($q) => $q->where('transaction_id', $transactionId))
            ->orderByDesc('created_at')
            ->first();

        if ($transactionId === null || $purchase === null) {
            $this->finish('failed', 'پرداخت ناموفق بود', $gatewayError ?: 'اطلاعات تراکنش ناقص است یا رکورد خرید یافت نشد.');

            return;
        }

        try {
            $verify = app(PackageApiService::class)->verifyPayment($transactionId);

            if (! ($verify['paid'] ?? false)) {
                $reason = $verify['message'] ?? $gatewayError ?? 'پرداخت تأیید نشد.';
                $purchase->markAsFailed($reason);

                $this->finish(
                    'failed',
                    $isCancelled ? 'پرداخت لغو شد' : 'پرداخت ناموفق بود',
                    $isCancelled
                        ? 'پرداخت توسط شما لغو شد و مبلغی کسر نشده است — هر وقت بخواهید دوباره تلاش کنید.'
                        : 'پرداخت تأیید نشد. در صورت کسر مبلغ، حداکثر تا ۷۲ ساعت بازمی‌گردد.',
                    $purchase,
                );

                return;
            }

            $licenseKey = $verify['license_key'] ?? null;

            if (empty($licenseKey)) {
                throw new RuntimeException('لایسنس از سرور پکیج‌ها دریافت نشد.');
            }

            $purchase->markAsPaid([
                'license_key' => $licenseKey,
                'license_expires_at' => $verify['expires_at'] ?? null,
                'gateway' => $verify['gateway'] ?? null,
            ]);

            // single install slot — if busy, the license is stored and the
            // admin installs later with «بررسی و نصب» (no second payment)
            if (InstalledModule::query()
                ->where('status', InstalledModule::STATUS_UPDATING)
                ->where('updated_at', '>', now()->subMinutes(10))
                ->exists()) {
                $this->finish('success', 'پرداخت با موفقیت انجام شد', 'پرداخت تأیید شد؛ اما اکنون نصب دیگری در جریان است. پس از پایان آن، از بازار «بررسی و نصب» را بزنید (بدون پرداخت مجدد).', $purchase);

                return;
            }

            InstalledModule::markPending(
                $purchase->package_slug,
                $purchase->package_name,
                $purchase->version,
                $licenseKey,
            );

            InstallPackageJob::dispatch(
                $purchase->package_slug,
                $licenseKey,
                $purchase->admin_id,
                $purchase->id,
                $verify['download_token'] ?? null,
                $verify['expires_at'] ?? null,
            );

            $this->finish('success', 'پرداخت با موفقیت انجام شد', 'مبلغ پرداخت‌شده تأیید شد و نصب پکیج آغاز گردید.', $purchase);
        } catch (PackageApiException $e) {
            Log::error('Package payment callback failed', ['transaction' => $transactionId, 'error' => $e->getMessage()]);

            $this->finish('error', 'خطا در تأیید پرداخت', $e->getMessage(), $purchase);
        } catch (Throwable $e) {
            Log::error('Package payment callback failed', ['transaction' => $transactionId, 'error' => $e->getMessage()]);

            $this->finish('error', 'خطا در تأیید پرداخت', 'در تأیید پرداخت مشکلی پیش آمد. اگر مبلغ کسر شده است حداکثر تا ۷۲ ساعت وضعیت به‌روز می‌شود.', $purchase);
        }
    }

    protected function finish(string $status, string $title, string $message, ?PackagePurchase $purchase = null): void
    {
        session()->flash('payment_result', [
            'status' => $status,
            'title' => $title,
            'message' => $message,
            'package_name' => $purchase?->package_name ?? $purchase?->package_slug,
            'amount' => $purchase?->amount,
        ]);

        $this->redirect(route('admin.packages'));
    }

    public function render()
    {
        // mount always redirects — this is only a fallback
        return view('livewire.admin.packages.payment-callback')
            ->title('نتیجه پرداخت پکیج')
            ->layout('layouts.admin-slot', ['breadcrumb' => 'مدیریت کل — نتیجه پرداخت']);
    }
}
