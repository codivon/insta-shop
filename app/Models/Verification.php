<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * v0.33.0 — «مجوزها» entry: a trust badge image (uploaded or by URL, with
 * an optional certificate link) or a raw HTML verification snippet, shown
 * on the public site. Managed from تنظیمات سیستم → مجوزها.
 *
 * v0.34.0 — every entry (image AND html) renders in the ONE dedicated
 * spot: the public footer (partials/trust-badges). The old «position»
 * column keeps its default for schema stability but is no longer used.
 */
#[Fillable(['title', 'type', 'image_path', 'image_url', 'link', 'code', 'position', 'is_active', 'sort'])]
class Verification extends Model
{
    public const TYPE_IMAGE = 'image';

    public const TYPE_HTML = 'html';

    protected $casts = [
        'is_active' => 'boolean',
        'sort' => 'integer',
    ];

    /** Resolved public URL of an image-type badge (upload wins over URL). */
    public function imageUrl(): string
    {
        if ($this->image_path) {
            try {
                return (string) Storage::disk('public')->url($this->image_path);
            } catch (\Throwable) {
                return '';
            }
        }

        return (string) $this->image_url;
    }

    public function isHtml(): bool
    {
        return $this->type === self::TYPE_HTML;
    }
}
