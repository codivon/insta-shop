<?php

namespace App\Models;

use App\Support\Phone;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['phone', 'full_name', 'status', 'phone_verified_at'])]
#[Hidden(['remember_token'])]
class Customer extends Authenticatable
{
    protected function casts(): array
    {
        return [
            'phone_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Storage format is 989XXXXXXXXX (E.164-ish) — anything written as a
     * LOCAL mobile (09…/9…) converges to it, so a pre-created 09… row and
     * the OTP login's normalized 98… firstOrCreate can no longer fork
     * duplicate customers for the same phone. 98…/other strings are stored
     * untouched.
     */
    protected function phone(): Attribute
    {
        return Attribute::make(
            set: fn (mixed $value) => $this->normalizeLocalMobile($value),
        );
    }

    private function normalizeLocalMobile(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return $value;
        }

        $digits = preg_replace('/\D+/', '', (string) $value);

        // normalize ONLY local mobile shapes (09XXXXXXXXX / 9XXXXXXXXX)
        if (is_string($digits) && preg_match('/^(?:09\d{9}|9\d{9})$/', $digits)) {
            return Phone::normalize($digits);
        }

        return $value;
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->latest('id');
    }

    /** Favorite product ids (cheap lookup for heart toggles). */
    public function favoriteProductIds(): array
    {
        return $this->favorites()->pluck('product_id')->all();
    }

    public function routeNotificationForSms(): string
    {
        return $this->phone;
    }

    /** Human-friendly status label for the admin panel. */
    public function statusLabel(): string
    {
        return $this->status === 'blocked' ? 'مسدود' : 'فعال';
    }

    public function statusClasses(): string
    {
        return $this->status === 'blocked'
            ? 'bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:text-rose-400'
            : 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400';
    }
}
