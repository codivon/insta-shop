<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * v0.84.0 — «احراز هویت فروشنده»: the seller's personal info + the review
 * state of the documents the admin asked for. One row per seller (unique).
 *
 * The admin-defined field schema (which personal fields are required, which
 * documents exist) lives in the settings table — see
 * App\Support\SellerVerification. This row only stores the seller's ANSWERS
 * and the review lifecycle (draft → pending → approved/rejected).
 */
class SellerVerification extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'seller_id', 'first_name', 'last_name', 'national_code', 'birth_date',
        'status', 'admin_note', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'reviewed_at' => 'datetime',
            'national_code_verified_at' => 'datetime',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    /** Document answers (text/number values + uploaded scans). */
    public function files(): HasMany
    {
        return $this->hasMany(SellerVerificationFile::class)->orderBy('id');
    }

    /** Human-friendly status label (seller + admin panels). */
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'در انتظار بررسی',
            self::STATUS_APPROVED => 'تأیید شده',
            self::STATUS_REJECTED => 'رد شده',
            default => 'تکمیل نشده',
        };
    }

    public function statusClasses(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300',
            self::STATUS_APPROVED => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300',
            self::STATUS_REJECTED => 'bg-rose-100 text-rose-700 dark:bg-rose-950/50 dark:text-rose-300',
            default => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
        };
    }

    /**
     * True when the seller may edit the answers — everything except an
     * APPROVED row (v0.87.0: a row «در انتظار بررسی» stays editable too —
     * the single «ذخیره» button keeps the answers fresh until the admin
     * decides; only an approval freezes them).
     */
    public function isEditable(): bool
    {
        return $this->status !== self::STATUS_APPROVED;
    }

    /* ───────────── v0.86.0 — the national-code INQUIRY lock ───────────── */

    /**
     * «فیلد کد ملی قفل شود و قابل تغییر نباشد (از طریق بک اند این محدودیت
     * رو بزار)» — the code passed the paid mobile-matching inquiry and is
     * stamped; the stamp survives any client-side tampering because every
     * write path re-checks it server-side. Only the admin's «رفع قفل»
     * (after a support ticket) clears it.
     */
    public function isNationalCodeLocked(): bool
    {
        return $this->national_code_verified_at !== null;
    }

    /** The mobile the matching inquiry approved (for the honest «تأییدشده برای …» label). */
    public function verifiedMobile(): ?string
    {
        return $this->national_code_verified_mobile !== null
            && $this->national_code_verified_mobile !== ''
                ? $this->national_code_verified_mobile
                : null;
    }
}
