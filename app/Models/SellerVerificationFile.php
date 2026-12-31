<?php

namespace App\Models;

use App\Support\Fmt;
use App\Support\SellerIdentity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * v0.84.0 — one answer of a seller to one admin-defined document field.
 *
 * type=text|number → value carries the answer; type=image → file_path on
 * the PRIVATE `local` disk (accessed only through the guarded streaming
 * routes for the admin and the owning seller — never a public URL).
 *
 * label/type are SNAPSHOTS of the admin's field definition at submit time:
 * renaming or retyping a field in the panel later must not rewrite what
 * the seller actually sent (the review is of what was submitted).
 */
class SellerVerificationFile extends Model
{
    protected $fillable = [
        'seller_verification_id', 'field_id', 'label', 'type', 'value', 'file_path',
    ];

    public function verification(): BelongsTo
    {
        // FK صریح — belongsTo پیش‌فرض «verification_id» حدس می‌زد، نه این ستون
        return $this->belongsTo(SellerVerification::class, 'seller_verification_id');
    }

    /**
     * The answer text for review panels. Numeric answers are stored latin
     * and displayed Persian; email/url stay LATIN (a digit-fa'd email or
     * link is unusable) — v0.85.0.
     */
    public function displayValue(): string
    {
        $value = (string) $this->value;

        return in_array($this->type, SellerIdentity::LTR_TYPES, true) ? $value : Fmt::toFa($value);
    }
}
