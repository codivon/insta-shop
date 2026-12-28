<?php

namespace App\Models;

use App\Support\Fmt;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * v0.70.0 — دفتر کل کیف پول مشتری (آینهٔ WalletTransaction فروشنده).
 *
 * Types:
 *   deposit   → واریز از درگاه پرداخت (+)
 *   withdraw  → درخواست برداشت به کارت بانکی (−؛ pending تا تأیید مدیر)
 *   purchase  → پرداخت سفارش از کیف پول (−؛ کامل یا بخش ترکیبی)
 *   refund    → بازگشت وجه لغو سفارش / شکست پرداخت آنلاین (+)
 */
#[Fillable(['customer_wallet_id', 'customer_id', 'type', 'amount', 'status', 'order_id', 'description', 'card_number', 'sheba', 'admin_note', 'meta'])]
class CustomerWalletTransaction extends Model
{
    public const TYPE_DEPOSIT = 'deposit';

    public const TYPE_WITHDRAW = 'withdraw';

    public const TYPE_PURCHASE = 'purchase';

    public const TYPE_REFUND = 'refund';

    public const STATUS_DONE = 'done';

    public const STATUS_PENDING = 'pending';

    public const STATUS_REJECTED = 'rejected';

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'order_id' => 'integer',
            'meta' => 'array',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(CustomerWallet::class, 'customer_wallet_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isDeposit(): bool
    {
        return $this->type === self::TYPE_DEPOSIT;
    }

    public function isWithdraw(): bool
    {
        return $this->type === self::TYPE_WITHDRAW;
    }

    /** Rows that SPEND wallet money (withdrawals + order purchases). */
    public function isSpend(): bool
    {
        return in_array($this->type, [self::TYPE_WITHDRAW, self::TYPE_PURCHASE], true);
    }

    /** Persian label of the transaction type. */
    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_DEPOSIT => 'واریز از درگاه',
            self::TYPE_WITHDRAW => 'برداشت به کارت',
            self::TYPE_PURCHASE => 'پرداخت سفارش',
            default => 'بازگشت وجه',
        };
    }

    /** Persian label + classes of the status chip. */
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'در انتظار تأیید',
            self::STATUS_REJECTED => 'رد شد',
            default => 'تسویه شد',
        };
    }

    public function statusClasses(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
            self::STATUS_REJECTED => 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
            default => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300',
        };
    }

    /** Chip classes of the transaction type. */
    public function typeClasses(): string
    {
        return match ($this->type) {
            self::TYPE_DEPOSIT, self::TYPE_REFUND => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300',
            self::TYPE_PURCHASE => 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300',
            default => 'bg-slate-100 text-slate-700 dark:bg-slate-950/60 dark:text-slate-300',
        };
    }

    /** Formatted amount with a leading sign — spends are negative. */
    public function amountLabel(): string
    {
        return ($this->isSpend() ? '−' : '+').Fmt::money($this->amount);
    }
}
