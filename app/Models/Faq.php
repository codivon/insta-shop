<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Faq (v0.56.0) — «سوالات متداول» as editable rows.
 *
 * One source of truth for the two faces of the FAQ:
 *   • homepage teaser  → is_featured rows (ordered, capped in the view)
 *   • full page /faq   → every is_active row
 * Admin CRUD (admin.faqs) owns add/edit/delete/reorder/flags.
 */
class Faq extends Model
{
    protected $fillable = ['question', 'answer', 'sort_order', 'is_active', 'is_featured'];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    /** Homepage teaser rows (featured, ordered). */
    public static function featuredOrdered(int $limit = 8): Collection
    {
        return self::query()
            ->where('is_active', true)
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    /** Full /faq page rows. */
    public static function activeOrdered(): Collection
    {
        return self::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }
}
