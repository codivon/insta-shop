<?php

namespace App\Models;

use App\Support\Fmt;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

#[Fillable(['product_id', 'shop_id', 'day', 'views'])]
class ProductView extends Model
{
    protected function casts(): array
    {
        return [
            'views' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * Record one view for today (Asia/Tehran): +1 on products.views and
     * +1 on the (product, day) aggregate row.
     *
     * v0.42.0 — one ATOMIC statement (was: increment-then-insert with a
     * report() on the unique collision — under concurrent first-views per
     * day the losers of the race each wrote a stack trace to the log,
     * and the two-statement window could lose counts). upsert rides the
     * (product_id, day) unique key: insert the row with 1 or bump the
     * existing one — no second query, no exception to swallow. The
     * hottest public write path on the site just got 1 statement.
     */
    public static function recordView(Product $product): void
    {
        $product->increment('views');

        static::query()->upsert(
            ['product_id' => $product->id, 'shop_id' => $product->shop_id, 'day' => now()->toDateString(), 'views' => 1],
            ['product_id', 'day'],
            ['views' => DB::raw('views + 1')],
        );
    }

    /** ۱۴۰۵/۰۸/۰۹-style Jalali label for a day row (chart axis). */
    public function dayLabel(): string
    {
        $date = Carbon::parse($this->day);

        return Fmt::fa($date->locale('fa')->dayName.' '.$date->day);
    }
}
