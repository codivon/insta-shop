<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Livewire\Seller\ProductForm as SellerProductForm;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Shop;
use App\Models\ShopAttribute;
use App\Support\ActivityLogger;
use App\Support\Fmt;
use App\Support\FreeTier;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;

/**
 * Admin — full-featured product form (ADD/EDIT with EVERYTHING the seller
 * form has: gallery, variants, specs, downloadable files, special sale,
 * pricing, plus the shop-category assignment). It REUSES the seller
 * ProductForm logic end-to-end; only the shop resolution (any shop of the
 * platform, picked via ?shop=), the layout and the post-save landing page
 * differ.
 *
 * Create → /admin/products/create?shop={id}   Edit → /admin/products/{product}/edit
 *
 * ── فروشگاه‌های محصول (v0.79.0) ──
 * در تب «قیمت و تنوع‌ها» ادمین می‌تواند به‌صورت اختیاری تعیین کند این کالا
 * برای کدام فروشگاه‌ها هم باشد: مودال با جست‌وجو + انتخاب چندگانه. برای هر
 * فروشگاهِ تازه‌انتخاب‌شده یک «عضو کاتالوگ» (canonical_product_id → ریشه)
 * ساخته می‌شود که عنوان/دسته/توضیحات/مشخصات/تصاویر/تنوع‌ها از همین کالا
 * کپی می‌شوند (نگاشت ویژگی‌های per-shop با عنوانِ ویژگی و برچسبِ مقدار).
 * پیوند و کپی یک‌بار ساخته می‌ماند — انتخاب‌های بعدی فقط کپیِ تازه می‌سازند
 * و هیچ‌وقت ردیفِ ساخته‌شده را پاک نمی‌کنند (سبد/سفارش هرگز نمی‌شکنند).
 */
#[Layout('layouts.admin-slot')]
class ProductForm extends SellerProductForm
{
    use GuardsPermissions;

    protected static string $permission = 'admin.products';

    /* ── فروشگاه‌های محصول (v0.79.0) ──
     * $assignShopIds: انتخاب‌های تازهٔ مودال (پیش از ذخیره) —
     * $assignedShopIds: فروشگاه‌هایی که همین کالا از قبل برایشان ثبت شده
     * (فروشگاه خودِ کالا + فروشگاه‌های اعضای گروه کاتالوگ) — فقط نمایش و
     * قفل؛ ادمین سرورسم هم دوباره چک می‌کند. */
    public array $assignShopIds = [];

    public array $assignedShopIds = [];

    /** تعداد کپی‌های ساخته‌شده در آخرین ذخیره — برای پیام موفقیت. */
    protected int $replicatedShopsCount = 0;

    /** جست‌وجوی زندهٔ مودال انتخاب فروشگاه (سرورسم — نرمال برای متن فارسی). */
    public string $shopPickerQuery = '';

    public function mount(?Product $product = null, ?Product $join = null): void
    {
        // Any platform shop: picked via query string, falls back to the
        // first shop so the page never boots into a crash. ($join is part
        // of the seller-form signature (کاتالوگ مشترک) — admin never uses it.)
        $this->shopId = (int) (request()->query('shop', 0));

        if ($product !== null) {
            $this->shopId = (int) $product->shop_id;
        }

        if ($this->shopId <= 0 || ! Shop::query()->whereKey($this->shopId)->exists()) {
            $this->shopId = (int) (Shop::query()->orderBy('id')->value('id') ?? 0);
        }

        abort_if($this->shopId <= 0, 404, 'هیچ فروشگاهی برای مدیریت محصول وجود ندارد.');

        parent::mount($product);

        // فروشگاه‌هایی که این کالا از قبل برایشان هست: در ساخت، فقط
        // فروشگاهِ مقصدِ فرم؛ در ویرایش، کل گروهِ کاتالوگ (ریشه + اعضا).
        if ($product !== null) {
            $rootId = $product->rootId();

            $this->assignedShopIds = Product::query()
                ->where(fn ($q) => $q->where('id', $rootId)->orWhere('canonical_product_id', $rootId))
                ->get(['id', 'shop_id'])
                ->pluck('shop_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
        } else {
            $this->assignedShopIds = [$this->shopId];
        }
    }

    /** The shop this product belongs to (admin = the ?shop=/product's shop). */
    protected function shop(): Shop
    {
        return once(fn () => Shop::query()->findOrFail($this->shopId));
    }

    /**
     * قفلِ «عضوِ کاتالوگ» فقط برای اپ فروشنده است (v0.82.0) — ادمین مالِ کل
     * پلتفرم است و همهٔ ردیف‌ها (ریشه و عضو) را کامل ویرایش می‌کند.
     */
    protected function locksProductInfo(): bool
    {
        return false;
    }

    protected function validateBase(): void
    {
        parent::validateBase();

        $this->validate([
            'assignShopIds' => ['nullable', 'array', 'max:100'],
            'assignShopIds.*' => ['integer', 'distinct', 'exists:shops,id'],
        ], [
            'assignShopIds.max' => 'حداکثر ۱۰۰ فروشگاه در هر ذخیره قابل انتخاب است.',
            'assignShopIds.*.exists' => 'یکی از فروشگاه‌های انتخاب‌شده دیگر وجود ندارد.',
        ]);
    }

    /** Which form tab owns a failing field key — shop picker errors live in the pricing tab. */
    protected function errorTabOf(string $key): string
    {
        if (str_starts_with($key, 'assignShopIds')) {
            return 'pricing';
        }

        return parent::errorTabOf($key);
    }

    /**
     * هوکِ پس از ذخیرهٔ محصول — «این کالا برای کدام فروشگاه‌هاست».
     * فقط کپیِ تازه می‌سازد؛ هرگز چیزی را پاک یا بازنویسی نمی‌کند.
     * داخل تراکنشِ ذخیرهٔ محصول صدا زده می‌شود (اتمیک با ریشه).
     */
    protected function afterProductSaved(Product $product): void
    {
        $pending = collect($this->assignShopIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->reject(fn ($id) => $id === (int) $product->shop_id || in_array($id, $this->assignedShopIds, true))
            ->values();

        if ($pending->isEmpty()) {
            return;
        }

        $rootId = $product->rootId();
        $createdShops = collect();

        foreach (Shop::query()->whereIn('id', $pending->all())->orderBy('id')->get() as $targetShop) {
            // فروشگاهی که از قبل عضوی از این گروه کاتالوگ دارد، دوباره نساز
            $alreadyInGroup = Product::query()
                ->where('shop_id', $targetShop->id)
                ->where(fn ($q) => $q->where('id', $rootId)->orWhere('canonical_product_id', $rootId))
                ->exists();

            if ($alreadyInGroup) {
                continue;
            }

            $this->replicateProductToShop($product, $targetShop, $rootId);
            $createdShops->push($targetShop->name);
        }

        if ($createdShops->isEmpty()) {
            return;
        }

        $this->replicatedShopsCount = $createdShops->count();

        ActivityLogger::log(
            'product.replicated',
            'محصول «'.$product->name.'» برای '.Fmt::fa($createdShops->count())
            .' فروشگاه '.($this->productId ? 'دیگر ' : '').'ثبت شد: '.$createdShops->implode('، '),
            subject: $product,
        );
    }

    /**
     * کپیِ کاملِ کالا برای یک فروشگاه دیگر: ردیفِ عضوِ کاتالوگ + تصاویر
     * (کپیِ فایل واقعی روی دیسک، با احترام به سقفِ فضای فروشگاه مقصد) +
     * تنوع‌ها با نگاشتِ ویژگی‌های per-shop.
     */
    private function replicateProductToShop(Product $source, Shop $target, int $rootId): void
    {
        $copy = new Product;
        $copy->fill([
            'shop_id' => $target->id,
            'category_id' => $source->category_id,
            'name' => $source->name,
            // خالی → هوکِ مدل برای فروشگاهِ مقصد یکتا می‌سازد
            'slug' => null,
            'description' => $source->description,
            'specifications' => $source->specifications,
            'spec_type' => $source->spec_type,
            'type' => $source->type,
            'weight_grams' => $source->weight_grams,
            'unit' => $source->unit,
            'status' => $source->status,
            'is_special' => $source->is_special,
            'special_ends_at' => $source->special_ends_at,
        ]);
        $copy->forceFill([
            'canonical_product_id' => $rootId,
            'meta_title' => $source->meta_title,
            'meta_description' => $source->meta_description,
        ]);
        $copy->save();

        $this->copyProductPhotos($source, $copy, $target);
        $this->copyVariantsWithAttributeMap($source, $copy, $target);
        $copy->syncAggregates();

        // کش‌های per-shop که فرم/فیلترهای فروشگاهِ مقصد می‌سازند
        Cache::forget("ip:df:products:{$target->id}:v2");
        Cache::forget("ip:filters:data:{$target->id}:v1");
    }

    /** کپیِ تصاویر کالای مبدأ برای کالای مقصد (همان الگوی «شما هم بفروشید»). */
    private function copyProductPhotos(Product $source, Product $copy, Shop $target): void
    {
        $disk = Storage::disk('public');
        $sort = 0;

        foreach ($source->images()->orderBy('sort')->orderBy('id')->get() as $image) {
            $bytes = 0;

            if ($disk->exists($image->path)) {
                $bytes = (int) @filesize($disk->path($image->path));
            }

            if (FreeTier::storageExceedsCap($target, $bytes)) {
                break;
            }

            $targetPath = 'products/'.$copy->id.'/'.basename($image->path);

            if (! $disk->exists($targetPath) && $disk->exists($image->path)) {
                $disk->copy($image->path, $targetPath);
            }

            FreeTier::forgetStorage($target);

            ProductImage::query()->create([
                'product_id' => $copy->id,
                'path' => $targetPath,
                'sort' => $sort++,
            ]);
        }
    }

    /**
     * کپیِ تنوع‌ها با نگاشتِ ویژگی‌ها — ویژگی‌ها per-shop هستند؛ نگاشت با
     * «عنوانِ ویژگی» + «برچسبِ مقدار» انجام می‌شود و مقدار/ویژگیِ نبود در
     * فروشگاهِ مقصد با همان نام ساخته می‌شود تا هر تنوع همان معنا را در
     * فروشگاهِ جدید داشته باشد (رنگ مشکی → رنگ مشکیِ فروشگاهِ جدید).
     */
    private function copyVariantsWithAttributeMap(Product $source, Product $copy, Shop $target): void
    {
        $targetAttributes = $target->attributes()->with('values')->get()->keyBy('name');

        foreach ($source->variants()->with(['values.attribute', 'values.value'])->get() as $variant) {
            $copyVariant = $variant->replicate(['product_id']);
            $copyVariant->product_id = $copy->id;
            $copyVariant->save();

            foreach ($variant->values as $pick) {
                $attribute = $pick->attribute;

                if (! $attribute) {
                    continue;
                }

                $tAttribute = $targetAttributes->get($attribute->name);

                if (! $tAttribute || $tAttribute->type !== $attribute->type) {
                    $tAttribute = ShopAttribute::query()->create([
                        'shop_id' => $target->id,
                        'name' => $attribute->name,
                        'type' => $attribute->type,
                        'sort' => $attribute->sort,
                    ]);
                    $tAttribute->setRelation('values', $tAttribute->values()->get());
                    $targetAttributes->put($tAttribute->name, $tAttribute);
                }

                if ($attribute->type === 'text') {
                    if (trim((string) $pick->value_text) === '') {
                        continue;
                    }

                    $copyVariant->values()->create([
                        'shop_attribute_id' => $tAttribute->id,
                        'shop_attribute_value_id' => null,
                        'value_text' => $pick->value_text,
                    ]);

                    continue;
                }

                $label = $pick->value?->value;

                if ($label === null || $label === '') {
                    continue;
                }

                $tValue = $tAttribute->values->firstWhere('value', $label);

                if (! $tValue) {
                    $tValue = $tAttribute->values()->create([
                        'value' => $label,
                        'color_hex' => $pick->value?->color_hex,
                        'sort' => $tAttribute->values->count(),
                    ]);
                    $tAttribute->values->push($tValue);
                }

                $copyVariant->values()->create([
                    'shop_attribute_id' => $tAttribute->id,
                    'shop_attribute_value_id' => $tValue->id,
                    'value_text' => null,
                ]);
            }
        }
    }

    protected function savedToast(): string
    {
        $base = parent::savedToast();

        if ($this->replicatedShopsCount > 0) {
            return $base.' برای '.Fmt::fa($this->replicatedShopsCount).' فروشگاه دیگر هم ثبت شد.';
        }

        return $base;
    }

    protected function afterSaveUrl(): string
    {
        return route('admin.products');
    }

    /** همهٔ فروشگاه‌های پلتفرم برای مودال انتخاب + فیلتر جست‌وجو (سقف ۵۰۰). */
    protected function shopPickerShops()
    {
        $term = trim($this->shopPickerQuery);

        return Shop::query()
            ->when($term !== '', fn ($q) => $q->where(
                fn ($w) => $w->where('name', 'like', '%'.$term.'%')
                    ->orWhere('instagram_username', 'like', '%'.$term.'%')
            ))
            ->orderBy('name')
            ->limit(500)
            ->get(['id', 'name', 'instagram_username']);
    }

    public function render()
    {
        return view('livewire.admin.product-form', [
            'shop' => $this->shop(),
            'existingImages' => $this->existingImages,
            'existingFiles' => $this->existingFiles,
            'shopAttributes' => $this->attributesWithValues,
            'selectedCategoryLabel' => $this->selectedCategoryLabel(),
            'specTemplates' => $this->specTemplates,
            'shopPickerShops' => $this->shopPickerShops(),
            'assignedShops' => Shop::query()
                ->whereIn('id', $this->assignedShopIds === [] ? [0] : $this->assignedShopIds)
                ->orderBy('id')
                ->get(['id', 'name']),
        ])->title($this->productId ? 'ویرایش محصول' : 'افزودن محصول')
            ->layout('layouts.admin-slot', ['breadcrumb' => 'مدیریت کل — محصولات — '.($this->productId ? 'ویرایش محصول' : 'افزودن محصول')]);
    }
}
