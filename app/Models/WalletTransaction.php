<?php

namespace App\Models;

use App\Support\Fmt;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['wallet_id', 'type', 'amount', 'commission', 'status', 'order_id', 'description', 'sheba', 'card_number', 'admin_note'])]
class WalletTransaction extends Model
{
    public const TYPE_DEPOSIT = 'deposit';

    public const TYPE_WITHDRAWAL = 'withdrawal';

    public const TYPE_PLAN = 'plan'; // v0.22.0 — خرید اشتراک از کیف پول

    public const TYPE_BUMP = 'bump'; // v0.23.0 — خرید نردبان محصول از کیف پول

    public const TYPE_BNPL = 'bnpl'; // v0.30.0 — تسویهٔ ماهانهٔ سفارش اقساطی (دیجی‌پی/اسنپ‌پی/ترب‌پی)

    /* v0.76.0 — سهم تسهیم‌شده: the ONLINE share of a تسهیم order that the
     * gateway sent DIRECTLY to the seller's bank destination. It never
     * enters the wallet balance — the row is the BANK-SIDE receipt so
     * sellers and admins see both legs (card + wallet) of every paid
     * order in the transaction tables (owner request). */
    public const TYPE_SPLIT = 'split';

    public const STATUS_DONE = 'done';

    public const STATUS_PENDING = 'pending';

    public const STATUS_REJECTED = 'rejected';

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'order_id' => 'integer',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isDeposit(): bool
    {
        return $this->type === self::TYPE_DEPOSIT;
    }

    public function isWithdrawal(): bool
    {
        return $this->type === self::TYPE_WITHDRAWAL;
    }

    /** Whether this row is the تسهیم bank-leg receipt (money straight to the seller's card). */
    public function isSplit(): bool
    {
        return $this->type === self::TYPE_SPLIT;
    }

    /** Whether this row SPENDS wallet money (withdrawals + plan/bump purchases). */
    public function isSpend(): bool
    {
        return in_array($this->type, [self::TYPE_WITHDRAWAL, self::TYPE_PLAN, self::TYPE_BUMP], true);
    }

    /** Persian label of the transaction type. */
    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_DEPOSIT => 'واریز فروش',
            self::TYPE_PLAN => 'خرید اشتراک',
            self::TYPE_BUMP => 'خرید نردبان',
            self::TYPE_BNPL => 'تسویه اقساطی',
            self::TYPE_SPLIT => 'تسهیم به کارت',
            default => 'درخواست برداشت',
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

    /** Formatted amount with a leading sign for incoming rows (deposits + تسهیم receipts). */
    public function amountLabel(): string
    {
        return ($this->isDeposit() || $this->isSplit() ? '+' : '−').Fmt::money($this->amount);
    }

    /** Chip classes of the transaction type. */
    public function typeClasses(): string
    {
        return match ($this->type) {
            self::TYPE_DEPOSIT => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300',
            self::TYPE_PLAN => 'bg-violet-100 text-violet-700 dark:bg-violet-950/60 dark:text-violet-300',
            self::TYPE_BUMP => 'bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300',
            self::TYPE_SPLIT => 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300',
            default => 'bg-slate-100 text-slate-700 dark:bg-slate-950/60 dark:text-slate-300',
        };
    }
}
