<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * SECURITY (v0.20.0): balance removed from fillable — it must only ever
 * change through WalletService increment/decrement inside lockForUpdate
 * transactions, never through a mass-assignment call site.
 */
#[Fillable(['seller_id'])]
class Wallet extends Model
{
    protected function casts(): array
    {
        return [
            'balance' => 'integer',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class)->latest('id');
    }

    /** Per-process memo of wallets already ensured, keyed by seller id. */
    protected static array $ensured = [];

    /** Get-or-create the wallet of a seller id (memoized per process). */
    public static function ensureForSeller(int $sellerId): self
    {
        // Cheap bootstrap: one SELECT per process per seller — the wallet
        // page's shell + lazy islands each call this on every render.
        if ($wallet = static::$ensured[$sellerId] ?? null) {
            return $wallet;
        }

        return static::$ensured[$sellerId] = static::query()->firstOrCreate(['seller_id' => $sellerId]);
    }
}
