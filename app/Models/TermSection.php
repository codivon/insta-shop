<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * TermSection (v0.56.0) — one editable legal section of the /terms page.
 *
 * The whole «قوانین و مقررات» document is DB-driven so the site owner can
 * edit every section from the admin panel (admin.terms). Anchor slugs are
 * public contract — the landing footer deep-links #sellers/#buyers/#privacy/
 * #prohibited must never change silently.
 *
 * Body format (line-based, edited from a plain textarea):
 *   • non-empty line          → numbered paragraph (inline <b> allowed)
 *   • line starting with "- " → dashed sub-item of the previous paragraph
 */
class TermSection extends Model
{
    protected $fillable = ['slug', 'icon', 'title', 'lead', 'body', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** Ordered active sections for the public page. */
    public static function activeOrdered(): Collection
    {
        return self::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Parse the line-based body into render items:
     *   ['t' => 'paragraph', 'sub' => ['…']]  (t may be '' for a sub-only group)
     */
    public function items(): array
    {
        $items = [];

        foreach (preg_split('/\r\n|\r|\n/', (string) $this->body) as $raw) {
            $line = trim($raw);

            if ($line === '') {
                continue;
            }

            if (str_starts_with($line, '-')) {
                $sub = ltrim($line, "- \t");

                if ($sub === '') {
                    continue;
                }

                if ($items === [] || ($items[array_key_last($items)]['t'] ?? null) !== '') {
                    // a sub-list with no parent paragraph yet → sub-only group
                    $items[] = ['t' => '', 'sub' => []];
                }

                $items[array_key_last($items)]['sub'][] = $sub;

                continue;
            }

            $items[] = ['t' => $line, 'sub' => []];
        }

        return $items;
    }

    /** Jalali «آخرین به‌روزرسانی» stamp — max updated_at across sections. */
    public static function updatedStamp(): ?Carbon
    {
        $max = self::query()->max('updated_at');

        return $max ? Carbon::parse($max) : null;
    }
}
