<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * v0.70.0 — یک تلاشِ «واریز به کیف پول مشتری» (W2) — آینهٔ WalletDeposit
 * فروشنده: مشتری مبلغ را تایپ می‌کند، درگاه را انتخاب می‌کند و مرورگر به
 * درگاه هدایت می‌شود. کیف پول فقط پس از تأیید callback شارژ می‌شود
 * (CustomerWalletDepositService)؛ ردیف pending فقط وضعیت درانتظارِ
 * قابل‌حسابرسی است.
 *
 * Status flow: pending → done (credited) | failed | canceled — callbacks
 * idempotent (status re-checked before the credit).
 */
#[Fillable(['customer_id', 'amount', 'gateway', 'gateway_ref', 'status', 'message', 'meta'])]
class CustomerWalletDeposit extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_DONE = 'done';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELED = 'canceled';

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'meta' => 'array',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** Persian status label + chip classes for the wallet page. */
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_DONE => 'واریز شد',
            self::STATUS_FAILED => 'ناموفق',
            self::STATUS_CANCELED => 'لغو شد',
            default => 'در انتظار پرداخت',
        };
    }

    public function statusClasses(): string
    {
        return match ($this->status) {
            self::STATUS_DONE => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300',
            self::STATUS_FAILED, self::STATUS_CANCELED => 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
            default => 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
        };
    }
}
