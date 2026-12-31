<?php

namespace App\Models;

use App\Support\FaNorm;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable(['shop_id', 'category_id', 'name', 'slug', 'description', 'meta_title', 'meta_description', 'specifications', 'spec_type', 'type', 'price', 'compare_at_price', 'stock', 'weight_grams', 'unit', 'status', 'is_special', 'special_ends_at', 'canonical_product_id'])]
class Product extends Model
{
    public const TYPE_PHYSICAL = 'physical';

    public const TYPE_DOWNLOADABLE = 'downloadable';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    protected static function booted(): void
    {
        // Every product always carries a slug (Persian-friendly): when the
        // seller leaves the field empty it is generated from the title.
        static::saving(function (self $product) {
            if (trim((string) $product->slug) === '') {
                $product->slug = null; // resolved right after save (needs the id for fallbacks)
            }

            // کاتالوگ مشترک (v0.78.0) — عنوان نرمال‌شده برای جست‌وجو و
            // تکراریابی: «سوني ۱۲۸» و «سونی ۱۲۸» به یک رشته می‌رسند.
            $product->name_norm = FaNorm::normalize($product->name);
        });

        static::created(function (self $product) {
            $product->refreshSlug();
        });

        static::updated(function (self $product) {
            if ($product->wasChanged('slug') && $product->slug === null) {
                $product->refreshSlug();
            }
        });
    }

    /**
     * Fill an empty slug from the title (Unicode-safe → Persian letters
     * survive) and make it unique inside the shop. Saves quietly so callers
     * keep their own transaction flow.
     */
    public function refreshSlug(): void
    {
        if (trim((string) $this->slug) !== '') {
            $this->makeSlugUnique()->saveQuietly();

            return;
        }

        // Str::slug with language=null keeps Unicode letters (\pL) — فارسی سالم می‌ماند.
        $base = Str::slug((string) $this->name, '-', null);
        $base = trim($base, '-') ?: 'product';

        $slug = $base;
        $i = 1;

        while (static::query()->where('shop_id', $this->shop_id)->where('slug', $slug)->whereKeyNot($this->id ?? 0)->exists()) {
            $slug = $base.'-'.(++$i);
        }

        $this->forceFill(['slug' => $slug])->saveQuietly();
    }

    /** Ensure a seller-typed slug does not collide inside the shop (suffix -2, -3 …). */
    protected function makeSlugUnique(): self
    {
        $base = trim((string) $this->slug);
        $slug = $base;
        $i = 1;

        while (static::query()->where('shop_id', $this->shop_id)->where('slug', $slug)->whereKeyNot($this->id ?? 0)->exists()) {
            $slug = $base.'-'.(++$i);
        }

        $this->slug = $slug;

        return $this;
    }

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'compare_at_price' => 'integer',
            'stock' => 'integer',
            'views' => 'integer',
            'weight_grams' => 'integer',
            'specifications' => 'array',
            'is_special' => 'boolean',
            'special_ends_at' => 'datetime',
        ];
    }

    /** The «فروش ویژه» window is currently open (flag on + deadline in the future). */
    public function isSpecialActive(): bool
    {
        if (! $this->is_special) {
            return false;
        }

        return $this->special_ends_at === null || $this->special_ends_at->isFuture();
    }

    /** Scope: published products whose special-sale window is open. */
    public function scopeSpecialActive(Builder $query): Builder
    {
        return $query->where('is_special', true)
            ->where(fn (Builder $q) => $q
                ->whereNull('special_ends_at')
                ->orWhere('special_ends_at', '>', now()));
    }

    public function isDownloadable(): bool
    {
        return $this->type === self::TYPE_DOWNLOADABLE;
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort')->orderBy('id');
    }

    public function activeVariants(): HasMany
    {
        return $this->variants()->where('status', 'active');
    }

    public function files(): HasMany
    {
        return $this->hasMany(ProductFile::class)->orderBy('sort')->orderBy('id');
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /* ═══════════ کاتالوگ مشترک (v0.78.0) ═══════════ */

    /** کالای ریشهٔ کاتالوگ که این عضو به آن پیوسته (NULL = خودش ریشه است). */
    public function canonical(): BelongsTo
    {
        return $this->belongsTo(self::class, 'canonical_product_id');
    }

    /** فروشندگانی که با «شما هم بفروشید» به این کالای ریشه پیوسته‌اند. */
    public function members(): HasMany
    {
        return $this->hasMany(self::class, 'canonical_product_id');
    }

    /** اعضای منتشرشدهٔ این ریشه (فروشندگان دیگر این کالا). */
    public function publishedMembers(): HasMany
    {
        return $this->members()->where('status', self::STATUS_PUBLISHED);
    }

    /** شناسهٔ ریشهٔ گروه کاتالوگ: خودِ کالا اگر ریشه است، وگرنه کالای مبدأ. */
    public function rootId(): int
    {
        return (int) ($this->canonical_product_id ?: $this->id);
    }

    /**
     * حذفِ امنِ کالا با تحویل گروه کاتالوگ (v0.82.0 — گزارش صاحب سایت).
     *
     * اگر فروشگاهِ اصلی کالای ریشه را حذف کند ولی فروشندگان دیگری با
     * «شما هم بفروشید» به آن پیوسته باشند، حذفِ خام باعث می‌شد FK
     * canonical_product_id همهٔ اعضا را NULL کند — یعنی گروهِ کاتالوگ
     * بی‌صدا می‌شکست: بخش «فروشندگان این تنوع»، پیوند «شما هم بفروشید» و
     * گروه‌بندی پنل مدیریت همه از هم گسسته می‌شدند.
     *
     * راه‌حل (تأیید صاحب سایت): قدیمی‌ترین عضو (اولین فروشنده‌ای که تنوع
     * اضافه کرده) به‌جای ریشه ارتقا می‌یابد (canonical_product_id = NULL)
     * و بقیهٔ اعضا به او گره می‌خورند؛ سپس ریشهٔ اصلی حذف می‌شود.
     * ردیف هر عضو مستقل است (سبد/سفارش/تسهیم از variant → product → shop
     * همان مسیر قبلی) — هیچ اثر مالی‌ای ندارد.
     *
     * @return int|null شناسهٔ فروشندهٔ جانشین (ریشهٔ جدید)؛ null = حذف معمولی بدون عضو
     */
    public function deleteWithCatalogHandover(): ?int
    {
        $successorId = null;

        DB::transaction(function () use (&$successorId) {
            /** @var self|null $successor قدیمی‌ترین عضو — اولین فروشندهٔ پیوسته */
            $successor = self::query()
                ->where('canonical_product_id', $this->id)
                ->orderBy('created_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            $successorId = $successor?->id;

            if ($successor !== null) {
                // اول اعضای دیگر به جانشین گره می‌خورند، بعد جانشین ریشه می‌شود
                self::query()
                    ->where('canonical_product_id', $this->id)
                    ->whereKeyNot($successor->id)
                    ->update(['canonical_product_id' => $successor->id]);

                $successor->forceFill(['canonical_product_id' => null])->save();
            }

            $this->delete();
        });

        return $successorId;
    }

    /** فقط ریشه‌های کاتالوگ (کالاهایی که عضو کالای دیگری نیستند). */
    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('canonical_product_id');
    }


    /** Purchase-line snapshots that point at this product (survive deletion). */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort')->orderBy('id');
    }

    /** First image (lowest sort) — used as the card thumbnail. */
    public function mainImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->orderBy('sort')->orderBy('id');
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    /**
     * Public URL of this product:
     *   دامنه/shop/{آیدی اینستا}/{اسلاگ}
     * Products without a slug (legacy rows) fall back to «p{id}».
     */
    public function publicUrl(): string
    {
        $handle = $this->shop?->storefrontHandle();

        if (! $handle) {
            return route('shop.product.show', ['productId' => $this->id]);
        }

        return route('shop.storefront.product', [
            'instagram' => $handle,
            'slug' => $this->slug ?: ('p'.$this->id),
        ]);
    }

    /** The product sells through active variants (price/stock live per combination). */
    public function hasVariants(): bool
    {
        return $this->activeVariants()->exists();
    }

    /**
     * Sync the denormalized price/stock used by the customer app:
     * price = cheapest active variant/file, stock = summed variant stock.
     */
    public function syncAggregates(): void
    {
        if ($this->isDownloadable()) {
            $minFilePrice = $this->files()->where('status', 'active')->min('price');

            $this->forceFill(['price' => (int) ($minFilePrice ?: $this->price)])->saveQuietly();

            return;
        }

        $variants = $this->variants()->where('status', 'active')->get(['price', 'stock']);

        if ($variants->isNotEmpty()) {
            $this->forceFill([
                'price' => (int) $variants->min('price'),
                'stock' => (int) $variants->sum('stock'),
            ])->saveQuietly();
        }
    }
}
