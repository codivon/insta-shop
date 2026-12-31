<?php

namespace App\Models;

use App\Support\Fmt;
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

    /** The answer text (values are stored normalized to latin digits). */
    public function displayValue(): string
    {
        return Fmt::toFa((string) $this->value);
    }
}
