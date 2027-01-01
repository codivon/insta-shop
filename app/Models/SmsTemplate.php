<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * An editable SMS template («قالب پیامک»): body with {placeholder}
 * variables, per-variable sample values for live preview, enable switch
 * and (for pattern-based providers) the panel pattern code.
 *
 * v0.94.0 — «ربات بله» mirror fields: bale_enabled (per-template Bale
 * switch, independent of the SMS toggle) + bale_body (the admin's Bale
 * text override; NULL = the SMS body verbatim — the default the owner
 * asked for: «پیش‌فرض همون چیزی هست»).
 */
class SmsTemplate extends Model
{
    protected $fillable = [
        'key', 'title', 'group', 'body', 'variables',
        'sample_data', 'enabled', 'pattern_code',
        'bale_enabled', 'bale_body',
    ];

    protected function casts(): array
    {
        return [
            'variables' => 'array',
            'sample_data' => 'array',
            'enabled' => 'boolean',
            'bale_enabled' => 'boolean',
        ];
    }

    public function scopeEnabled($query)
    {
        return $query->where('enabled', true);
    }
}
