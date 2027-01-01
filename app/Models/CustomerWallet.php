<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * v0.70.0 — کیف پول مشتری (W1/W2/W3): واریز از درگاه، برداشت به کارت،
 * پرداخت سفارش (کامل یا ترکیبی) و بازگشت وجهِ لغو/خطا.
 *
 * SECURITY (آینهٔ Wallet فروشنده): balance هرگز fillable نیست — فقط از
 * مسیر CustomerWalletService داخل تراکنش‌های lockForUpdate تغییر می‌کند.
 */
#[Fillable(['customer_id'])]
class CustomerWallet extends Model
{
    protected function casts(): array
    {
        return [
            'balance' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CustomerWalletTransaction::class)->latest('id');
    }

    public static function ensureForCustomer(int $customerId): self
    {
        /*
         * NO static memo here (unlike the seller Wallet): this helper runs
         * inside order-creation transactions, callbacks and admin actions
         * where a stale memoized row from a previous database state (test
         * process reuse) would poison FOREIGN KEYs. firstOrCreate is one
         * indexed SELECT — the checkout render is the only hot path and it
         * already runs several queries.
         */
        $wallet = static::query()->firstOrCreate(['customer_id' => $customerId]);

        // v0.91.0 — Eloquent مقادیرِ defaultِ دیتابیس را در مدلِ تازه‌ساخته
        // نمی‌گذارد؛ balance در ستون defaultِ ۰ دارد ولی مدلِ درست‌اشده
        // null می‌خوانَد و اولین بازدیدِ کیف پولِ هر مشتریِ جدید در
        // Fmt::moneyShort($wallet->balance) با TypeError می‌شکند.
        // فقط روی مسیرِ نخستِ ساخته‌شدن — یک SELECT اضافه، یک‌بار برای همیشه.
        if ($wallet->balance === null) {
            $wallet->refresh();
        }

        return $wallet;
    }
}
