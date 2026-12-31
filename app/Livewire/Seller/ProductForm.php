<?php

namespace App\Livewire\Seller;

use App\Livewire\Concerns\NotifiesOnValidation;
use App\Livewire\Concerns\SellerLazySkeleton;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductFile;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Shop;
use App\Models\SpecificationTemplate;
use App\Support\ActivityLogger;
use App\Support\AdminNotifier;
use App\Support\CategoryTree;
use App\Support\FaNorm;
use App\Support\Fmt;
use App\Support\FreeTier;
use App\Support\Growth;
use App\Support\ImagePayload;
use App\Support\SellerOnboarding;
use App\Support\Seo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Lazy;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Lazy]
#[Layout('layouts.seller-slot', ['hideTabbar' => true])]
class ProductForm extends Component
{
    use NotifiesOnValidation;
    use SellerLazySkeleton;
    use WithFileUploads;

    public ?int $productId = null;

    public int $shopId = 0;

    /* ── حالت «شما هم بفروشید» (پیوستن به کالای کاتالوگ — v0.78.0) ──
     * فروشنده از صفحهٔ کاتالوگ با ?join به همین فرم می‌آید؛ اطلاعات محصول
     * از کالای ریشه قفل و کپی می‌شود و فقط تب «قیمت و تنوع‌ها» فعال است. */
    public bool $joinMode = false;

    public ?int $joinRootId = null;

    /* ── ویرایشِ «عضو کاتالوگ» (v0.82.0) ──
     * فروشنده‌ای که با «شما هم بفروشید» به کالای دیگری پیوسته، ردیفِ محصولِ
     * خودش را در فهرست می‌بیند — اما این ردیف فقط «فروشِ او از کالای مشترک»
     * است: ویرایشش فقط قیمت/موجودی/ویژگی‌های تنوع‌های خودش را عوض می‌کند و
     * اطلاعاتِ کالا (عنوان، دسته، توضیحات، مشخصات، وزن، تصاویر، فروش ویژه)
     * دستِ سازندهٔ اصلی کالا می‌ماند. بعد از حذفِ ریشه، مالکیت به اولین
     * فروشندهٔ پیوسته منتقل می‌شود و ویرایش کامل برای او باز می‌شود. */
    public bool $memberEdit = false;

    /* ── مشخصات محصول ── */
    public string $name = '';

    /**
     * آدرس اختصاصی محصول (slug) — در صورت خالی بودن از عنوان ساخته می‌شود؛
     * فارسی هم پشتیبانی می‌شود و آدرس نهایی:
     *   دامنه/shop/{آیدی اینستا}/{اسلاگ}
     */
    public string $slug = '';

    public string $description = '';

    public int $categoryId = 0;

    /**
     * PERF: memo of the currently picked category's path label (a PUBLIC
     * prop on purpose — it rides the Livewire snapshot, so the 2 queries
     * of selectedCategoryLabel() run once per picked category instead of
     * on every render/keystroke). Reset by updatedCategoryId().
     */
    public ?string $selectedCategoryLabelMemo = null;

    public string $productType = Product::TYPE_PHYSICAL;

    public string $weight = '';

    public string $unit = 'تعداد';

    public string $status = Product::STATUS_DRAFT;

    /* ── فروش ویژه (special sale) ── */

    /** Part of the storefront's «فروش ویژه» block (with live countdown). */
    public bool $isSpecial = false;

    /** ISO (Y-m-d) end date picked with the Jalali datepicker; the sale runs to the END of this day. */
    public string $specialEndsAt = '';

    /** Newly picked gallery photos (TemporaryUploadedFile[]) */
    public array $photos = [];

    /** Key of the newly-picked photo chosen as the featured (شاخص) image. */
    public ?int $featuredPhotoKey = null;

    /* ── مشخصات فنی (گروه‌های مشخصه) ── */
    public array $specifications = [];

    /** نوع مشخصات — reusable template title, e.g. «گوشی موبایل» */
    public string $specType = '';

    /** Selected template row id (0 = new/none). */
    public int $specTemplateId = 0;

    /* ── سئو (v0.33.0) — meta override; خالی = خودکار از نام و توضیحات ──
     *  سمت فروشنده به‌صورت خودکار پر می‌شود (فروشنده درگیر سئو نمی‌شود)؛
     *  فقط پنل مدیریت فیلدهای ویرایش اختصاصی دارد (AdminProductForm). */
    public string $metaTitle = '';

    public string $metaDescription = '';

    /* ── تنوع‌ها (physical) ── */
    public array $variants = [];

    /** Index of the variant currently open in the edit modal (null = closed). */
    public ?int $variantModalIndex = null;

    /* ── فایل‌های دانلودی (downloadable) ── */
    public array $files = [];

    /** Existing file rows the seller removed */
    public array $removedFileIds = [];

    public function mount(?Product $product = null, ?Product $join = null): void
    {
        $shop = $this->shop();

        $this->shopId = $shop->id;

        /* ── حالت «شما هم بفروشید» (v0.78.0) ──
         * پیوند همیشه به «ریشه» برقرار می‌شود: اگر خودِ لینک عضو بود،
         * به کالای مبدأ آن تا می‌کنیم (گروه‌های تو‌در‌تو ساخته نمی‌شوند). */
        if ($product === null && $join !== null) {
            $root = $join->canonical_product_id ? $join->canonical : $join;

            abort_unless($root !== null && $root->exists, 404, 'کالای مبدأ یافت نشد.');
            abort_unless($root->shop_id !== $shop->id, 404, 'این کالا از قبل متعلق به فروشگاه شماست.');
            abort_unless($root->status === Product::STATUS_PUBLISHED && $root->type === Product::TYPE_PHYSICAL, 404, 'پیوستن به این کالا ممکن نیست.');

            $this->joinMode = true;
            $this->joinRootId = (int) $root->id;
            $this->fillFromJoinRoot($root);

            if ($this->variants === []) {
                $this->addVariant();
            }

            return;
        }

        if ($product !== null) {
            abort_unless($product->shop_id === $shop->id, 404, 'محصول یافت نشد.');

            $this->productId = $product->id;
            // v0.82.0 — عضوِ کاتالوگ: فرم فقط تب «قیمت و تنوع‌ها» را باز می‌کند
            $this->memberEdit = $product->canonical_product_id !== null;
            $this->name = $product->name;
            $this->slug = (string) ($product->slug ?? '');
            $this->description = (string) $product->description;
            $this->categoryId = (int) $product->category_id;
            $this->productType = $product->type ?: Product::TYPE_PHYSICAL;
            $this->weight = $product->weight_grams ? (string) $product->weight_grams : '';
            $this->unit = (string) ($product->unit ?: 'تعداد');
            $this->status = $product->status;
            $this->isSpecial = (bool) $product->is_special;
            $this->specialEndsAt = $product->special_ends_at?->toDateString() ?? '';
            $this->specifications = $product->specifications ?? [];
            $this->specType = (string) ($product->spec_type ?? '');
            $this->metaTitle = (string) ($product->meta_title ?? '');
            $this->metaDescription = (string) ($product->meta_description ?? '');

            if ($this->specType !== '') {
                $template = SpecificationTemplate::query()
                    ->where('shop_id', $this->shop()->id)
                    ->where('title', $this->specType)
                    ->first();

                $this->specTemplateId = (int) ($template?->id ?? 0);
            }

            $this->loadVariants($product);
        }

        if ($this->productType === Product::TYPE_PHYSICAL && $this->variants === []) {
            $this->addVariant();
        }

        if ($this->productType === Product::TYPE_DOWNLOADABLE && $this->files === []) {
            // Editing a product that already has saved files → those render as
            // their own cards in the files tab; don't force an empty new row.
            if (! ($product !== null && $product->files()->exists())) {
                $this->addFile();
            }
        }
    }

    protected function shop(): Shop
    {
        return once(function (): Shop {
            $seller = auth('seller')->user();

            if (! $seller) {
                // نشست فروشنده منقضی شده (کامیت Lazy از مسیر update که
                // میدل‌ور panel.auth را رد نمی‌کند عبور می‌کند) — به شیت
                // ورود هدایت می‌شویم؛ «new Shop» فقط پوستهٔ گذراست تا کامیت
                // بدون TypeError تمام شود و ریدایرکت اعمال شود.
                $this->redirect(route('seller.login'), navigate: true);

                return new Shop;
            }

            return Shop::ensureForSeller($seller);
        });
    }

    /**
     * آیا اطلاعاتِ سطحِ محصول در این فرم قفل است؟
     * فروشنده روی «عضوِ کاتالوگ» فقط تنوع‌های خودش را ویرایش می‌کند؛
     * نسخهٔ پنل مدیریت این قفل را ندارد (ادمین مالِ کل پلتفرم است).
     */
    protected function locksProductInfo(): bool
    {
        return $this->memberEdit;
    }

    /** کالای ریشهٔ کاتالوگ برای ویرایش عضو — کارتِ مرجع بالای فرم. */
    public function getEditRootProperty(): ?Product
    {
        if (! $this->memberEdit || ! $this->productId) {
            return null;
        }

        $root = Product::query()
            ->with(['shop:id,name,instagram_username,seller_id', 'mainImage'])
            ->find($this->productId)?->canonical;

        if ($root === null) {
            return null; // عضوِ یتیم (ریشه حذف شده) — کارت مرجع ندارد
        }

        return $root;
    }

    /* ══════════════════ input normalizers ══════════════════ */

    /**
     * بررسی زندهٔ محصول مشابه (v0.78.0) — نام به‌صورت live/debounced می‌آید؛
     * هشدارِ «این کالا در کاتالوگ هست» از computed زیر رندر می‌شود.
     */
    public function updatedName(): void
    {
        $this->similarMemo = null;
        $this->similarMemoKey = null;
    }

    public function updatedVariants(mixed $value, ?string $key = null): void
    {
        if ($key === null) {
            return;
        }

        if (preg_match('/\.(price|stock|discount|max_purchase|min_purchase)$/', $key)) {
            data_set($this->variants, $key, Fmt::toLatin((string) $value));
        }
    }

    public function updatedFiles(mixed $value, ?string $key = null): void
    {
        if ($key === null) {
            return;
        }

        if (preg_match('/\.(price|discount)$/', $key)) {
            data_set($this->files, $key, Fmt::toLatin((string) $value));
        }
    }

    public function updatedWeight(string $value): void
    {
        $this->weight = Fmt::toLatin($value);
    }

    /** Any category re-pick invalidates the memoized combobox label. */
    public function updatedCategoryId(): void
    {
        $this->selectedCategoryLabelMemo = null;
    }

    public function updatedProductType(string $value): void
    {
        $this->productType = $value === Product::TYPE_DOWNLOADABLE
            ? Product::TYPE_DOWNLOADABLE
            : Product::TYPE_PHYSICAL;

        if ($this->productType === Product::TYPE_PHYSICAL && $this->variants === []) {
            $this->addVariant();
        }

        if ($this->productType === Product::TYPE_DOWNLOADABLE && $this->files === []) {
            $this->addFile();
        }
    }

    /* ══════════════════ حالت «شما هم بفروشید» (v0.78.0) ══════════════════ */

    /**
     * پیش‌پرکردن فرم از کالای ریشهٔ کاتالوگ — عنوان/دسته/توضیحات قفل
     * می‌شوند و فروشنده فقط تنوع‌های خودش را مدیریت می‌کند (تب قیمت).
     */
    protected function fillFromJoinRoot(Product $root): void
    {
        $this->name = $root->name;
        $this->slug = ''; // خودکار ساخته می‌شود (یکتا در فروشگاه خودش)
        $this->description = (string) $root->description;
        $this->categoryId = (int) $root->category_id;
        $this->productType = Product::TYPE_PHYSICAL;
        $this->weight = $root->weight_grams ? (string) $root->weight_grams : '';
        $this->unit = (string) ($root->unit ?: 'تعداد');
        $this->status = Product::STATUS_DRAFT; // پیش‌نویس؛ انتشار با دکمهٔ فرم
        $this->isSpecial = false;
        $this->specialEndsAt = '';
        $this->specifications = $root->specifications ?? [];
        $this->specType = (string) ($root->spec_type ?? '');

        if ($this->specType !== '') {
            $template = SpecificationTemplate::query()
                ->where('shop_id', $this->shop()->id)
                ->where('title', $this->specType)
                ->first();

            $this->specTemplateId = (int) ($template?->id ?? 0);
        }
    }

    /**
     * تصاویر کالای ریشه به فروشگاهِ پیوسته کپی می‌شود (فایل واقعی روی
     * دیسک عمومی) — ویترین مشتریِ فروشندهٔ جدید خالی نمی‌ماند و بعداً
     * می‌تواند با ویرایش عادی، تصاویر خودش را جایگزین کند. سقف فضای
     * پلن رعایت می‌شود؛ اگر جا نبود بی‌دردسر همان‌جا می‌ایستیم.
     */
    protected function copyJoinPhotos(Product $product): void
    {
        $root = Product::query()->find($this->joinRootId);

        if (! $root) {
            return;
        }

        $disk = Storage::disk('public');
        $sort = 0;

        foreach ($root->images()->orderBy('sort')->orderBy('id')->get() as $image) {
            $bytes = 0;

            if ($disk->exists($image->path)) {
                $bytes = (int) @filesize($disk->path($image->path));
            }

            if (FreeTier::storageExceedsCap($this->shop(), $bytes)) {
                break;
            }

            $target = 'products/'.$product->id.'/'.basename($image->path);

            if (! $disk->exists($target) && $disk->exists($image->path)) {
                $disk->copy($image->path, $target);
            }

            FreeTier::forgetStorage($this->shop());

            ProductImage::query()->create([
                'product_id' => $product->id,
                'path' => $target,
                'sort' => $sort++,
            ]);
        }
    }

    /** کالای ریشه‌ای که فروشنده به آن پیوسته (برای کارت مرجع فرم). */
    public function getJoinRootProperty(): ?Product
    {
        if (! $this->joinMode || ! $this->joinRootId) {
            return null;
        }

        return Product::query()
            ->with(['shop:id,name,instagram_username,seller_id', 'mainImage', 'activeVariants.values.attribute', 'activeVariants.values.value'])
            ->find($this->joinRootId);
    }

    /* ══════════════════ بررسی زندهٔ محصول مشابه (v0.78.0) ══════════════════ */

    protected ?Collection $similarMemo = null;

    protected ?string $similarMemoKey = null;

    /**
     * «قبل از افزودن، چک کنید» — با هر توقفِ تایپ، کالاهای منتشرشدهٔ
     * فروشگاه‌های دیگر که عنوانشان با نرمالِ متنِ فعلی هم‌خانواده است.
     * تطبیق: زیررشتهٔ دوطرفه (قوی) یا اشتراک توکن ≥⅓ (هم‌خانوادگی).
     * نتیجه به ریشهٔ کاتالوگ تا می‌شود تا «شما هم بفروشید» به همان کالا برسد.
     */
    public function getSimilarProductsProperty(): Collection
    {
        if ($this->joinMode) {
            return collect();
        }

        $norm = FaNorm::normalize($this->name);
        $key = $norm.'|'.$this->shopId.'|'.$this->productId;

        if ($this->similarMemoKey === $key && $this->similarMemo !== null) {
            return $this->similarMemo;
        }

        if (mb_strlen($norm) < 3 || ($this->shopId <= 0 && ! $this->productId)) {
            return $this->similarMemo = collect();
        }

        $queryTokens = FaNorm::tokens($this->name);

        if ($queryTokens === []) {
            return $this->similarMemo = collect();
        }

        $candidates = Product::query()
            ->where('status', Product::STATUS_PUBLISHED)
            ->where('type', Product::TYPE_PHYSICAL)
            ->when($this->shopId > 0, fn ($q) => $q->where('shop_id', '!=', $this->shopId))
            ->when($this->productId, fn ($q) => $q->whereKeyNot($this->productId))
            ->where(function ($w) use ($norm, $queryTokens) {
                $w->where('name_norm', 'like', '%'.$norm.'%');

                foreach ($queryTokens as $token) {
                    $w->orWhere('name_norm', 'like', '%'.$token.'%');
                }
            })
            ->limit(80)
            ->get(['id', 'shop_id', 'canonical_product_id', 'name', 'name_norm']);

        if ($candidates->isEmpty()) {
            return $this->similarMemo = collect();
        }

        /* امتیازدهی → بهترین عضو هر گروه به ریشهٔ خودش تا می‌شود */
        $scores = collect();

        foreach ($candidates as $candidate) {
            $candidateTokens = FaNorm::tokens($candidate->name);

            if ($candidateTokens === []) {
                continue;
            }

            $shared = FaNorm::overlap($queryTokens, $candidateTokens);
            $strong = FaNorm::mutuallyContains($norm, FaNorm::normalize($candidate->name));
            $need = max(1, (int) ceil(count($queryTokens) / 3));
            $oneToken = count($queryTokens) === 1 && str_contains(FaNorm::normalize($candidate->name), $norm);

            if (! $strong && ! $oneToken && $shared < $need / count($queryTokens)) {
                continue;
            }

            $rootId = $candidate->rootId();
            $score = ($strong ? 2.0 : 0.0) + $shared;

            if ($score > (float) ($scores[$rootId] ?? 0)) {
                $scores[$rootId] = $score;
            }
        }

        if ($scores->isEmpty()) {
            return $this->similarMemo = collect();
        }

        $roots = Product::query()
            ->with(['shop:id,name', 'mainImage'])
            ->whereIn('id', $scores->keys()->all())
            ->get()
            ->sortByDesc(fn (Product $p) => $scores[$p->id] ?? 0)
            ->take(4)
            ->values();

        return $this->similarMemo = $roots;
    }

    /**
     * تیک «دیگر نمایش نده» مودال راهنمای کاتالوگ — ماندگار برای این فروشنده.
     */
    public function dismissCatalogHint(): void
    {
        $seller = auth('seller')->user();

        if ($seller && $seller->catalog_hint_dismissed_at === null) {
            $seller->forceFill(['catalog_hint_dismissed_at' => now()])->save();
        }

        $this->skipRender();
    }

    /**
     * مودال راهنمای کاتالوگ فقط در «افزودن محصول» و تا وقتی تیک نخورده.
     * از فروشندهٔ احرازشدهٔ همین درخواست می‌خوانیم — نه رابطهٔ کش‌شدهٔ
     * فروشگاه — تا بعد از تیک، در همان نشست هم بلافاصله خاموش شود.
     */
    public function getShowCatalogHintProperty(): bool
    {
        if ($this->productId !== null || $this->joinMode) {
            return false;
        }

        return auth('seller')->user() !== null
            && auth('seller')->user()->catalog_hint_dismissed_at === null;
    }

    /* ══════════════════ specifications (گروه‌های مشخصه + نوع مشخصات) ══════════════════ */

    /**
     * Apply a saved spec type (نوع مشخصات): its groups load as fresh rows
     * (values empty) so the seller only fills values / deletes extras.
     */
    public function applySpecTemplate(int $templateId): void
    {
        $template = SpecificationTemplate::query()
            ->where('shop_id', $this->shop()->id)
            ->find($templateId);

        if (! $template) {
            return;
        }

        $this->resetErrorBag(['specifications']);

        $this->specType = $template->title;
        $this->specTemplateId = (int) $template->id;

        $this->loadTemplateIntoSpecifications($template);
    }

    /**
     * Picking/typing a spec type (نوع مشخصات):
     *  - matching saved template → its groups load as fresh rows (values empty)
     *  - unknown title → kept as a new type (template is created on save)
     */
    public function updatedSpecType(string $value): void
    {
        $title = trim($value);

        if ($title === '') {
            $this->specTemplateId = 0;

            return;
        }

        $template = SpecificationTemplate::query()
            ->where('shop_id', $this->shop()->id)
            ->where('title', $title)
            ->first();

        if ($template) {
            $this->specTemplateId = (int) $template->id;
            $this->loadTemplateIntoSpecifications($template);
        } else {
            $this->specTemplateId = 0;
        }
    }

    protected function loadTemplateIntoSpecifications(SpecificationTemplate $template): void
    {
        $groups = [];

        foreach (array_slice($template->groups ?? [], 0, 10) as $group) {
            $items = [];

            foreach (array_slice($group['items'] ?? [], 0, 25) as $item) {
                $items[] = ['title' => (string) ($item['title'] ?? ''), 'value' => ''];
            }

            if ($items === []) {
                $items[] = ['title' => '', 'value' => ''];
            }

            $groups[] = ['name' => (string) ($group['name'] ?? ''), 'items' => $items];
        }

        $this->specifications = $groups;
    }

    public function addSpecGroup(): void
    {
        $this->specifications[] = ['name' => '', 'items' => [['title' => '', 'value' => '']]];

        $this->dispatch('scroll-specs-bottom');
    }

    public function removeSpecGroup(int $gi): void
    {
        unset($this->specifications[$gi]);
        $this->specifications = array_values($this->specifications);
    }

    public function addSpecItem(int $gi): void
    {
        if (! isset($this->specifications[$gi])) {
            return;
        }

        $this->specifications[$gi]['items'][] = ['title' => '', 'value' => ''];
    }

    public function removeSpecItem(int $gi, int $ii): void
    {
        if (! isset($this->specifications[$gi]['items'][$ii])) {
            return;
        }

        unset($this->specifications[$gi]['items'][$ii]);
        $this->specifications[$gi]['items'] = array_values($this->specifications[$gi]['items']);

        if ($this->specifications[$gi]['items'] === []) {
            $this->specifications[$gi]['items'][] = ['title' => '', 'value' => ''];
        }
    }

    /**
     * Persist the spec-type library: current groups (title superset) are
     * merged back into the template so they re-appear on the next product.
     */
    protected function syncSpecTemplate(): void
    {
        $title = trim($this->specType);

        if ($title === '') {
            $this->specTemplateId = 0;

            return;
        }

        $template = SpecificationTemplate::query()->firstOrNew([
            'shop_id' => $this->shop()->id,
            'title' => $title,
        ]);

        $template->mergeGroups($this->normalizedSpecifications());

        if (($template->groups ?? []) === []) {
            if ($template->exists) {
                $template->delete();
            }

            $this->specTemplateId = 0;

            return;
        }

        $template->save();

        $this->specTemplateId = (int) $template->id;
    }

    /* ══════════════════ specs modal ══════════════════ */

    /** Whether the «مشخصات محصول» editor modal is open. */
    public bool $specModalOpen = false;

    public function openSpecModal(): void
    {
        $this->resetErrorBag(['specifications', 'specType']);
        $this->specModalOpen = true;
    }

    public function closeSpecModal(): void
    {
        // بستن مودال در کلاینت انجام شده (__ipOpen) — رندر مجدد سرور لازم نیست (v0.48.0)
        $this->skipRender();

        $this->specModalOpen = false;
    }

    /* ══════════════════ variant modal ══════════════════ */

    /**
     * Badge count — real variant rows only. Rows opened as unsaved modal
     * drafts (marked with '_draft') must not inflate «تنوع‌های محصول»
     * before the seller confirms them with «ثبت تنوع».
     */
    public function variantsCount(): int
    {
        return count(array_filter(
            $this->variants,
            fn (array $row) => ! ($row['_draft'] ?? false),
        ));
    }

    /**
     * BUG (v0.82.0 — گزارش صاحب سایت): «افزودن تنوع جدید» وقتی ردیفِ
     * جای‌نگه‌دارِ خالیِ mount هنوز سر جایش بود، ردیفِ دومی می‌ساخت؛
     * نتیجه «یک تنوع پر + یک تنوع خالیِ خودکار» بود که ذخیره را با خطای
     * «قیمت هر تنوع الزامی است» می‌بُرد. حالا ردیفِ خالیِ بدون انتخاب،
     * پیش‌نویسِ مودال می‌شود (بازیافت) — نه ردیف تازه.
     */
    private function isEmptyPlaceholderRow(array $row): bool
    {
        if (($row['id'] ?? null) !== null
            || trim((string) ($row['price'] ?? '')) !== ''
            || trim((string) ($row['stock'] ?? '')) !== '') {
            return false;
        }

        foreach ($row['values'] ?? [] as $pick) {
            if ((int) ($pick['value_id'] ?? 0) !== 0
                || trim((string) ($pick['text'] ?? '')) !== '') {
                return false;
            }
        }

        return true;
    }

    public function openVariantModal(?int $index = null): void
    {
        if ($index === null || ! isset($this->variants[$index])) {
            // v0.82.0 — بازیافت ردیف جای‌نگه‌دارِ خالی به‌جای ساختن ردیف دوم
            foreach ($this->variants as $i => $row) {
                if (($row['_draft'] ?? false) === false && $this->isEmptyPlaceholderRow($row)) {
                    $this->variants[$i]['_draft'] = true;
                    $index = (int) $i;

                    break;
                }
            }
        }

        if ($index === null || ! isset($this->variants[$index])) {
            $values = [];

            foreach ($this->attributesWithValues as $attribute) {
                $values[$attribute->id] = ['value_id' => 0, 'text' => ''];
            }

            // UX (E2E BUG 2): the modal opens on an UNSAVED draft row — it is
            // never rendered into the counts as a saved variant and can never
            // be silently persisted: only «ثبت تنوع» (confirmVariantModal)
            // promotes it to a real row, closing the modal discards it,
            // and persistVariants() skips rows still marked '_draft'.
            $this->variants[] = [
                'id' => null,
                'price' => '',
                'stock' => '',
                'discount' => '',
                'discount_expires_at' => '',
                'max_purchase' => '',
                'min_purchase' => '',
                'status' => 'active',
                'values' => $values,
                '_draft' => true,
            ];

            $index = count($this->variants) - 1;
        }

        $this->resetErrorBag();
        $this->variantModalIndex = $index;
    }

    public function closeVariantModal(): void
    {
        // a brand-new row that was never confirmed is dropped again
        $index = $this->variantModalIndex;

        if ($index !== null && isset($this->variants[$index])) {
            $row = $this->variants[$index];

            // modal draft (openVariantModal(null)) → ALWAYS discarded on
            // close, even if a price was typed: only «ثبت تنوع» keeps it.
            if ($row['_draft'] ?? false) {
                unset($this->variants[$index]);
                $this->variants = array_values($this->variants);
            } elseif ($row['id'] === null && trim((string) ($row['price'] ?? '')) === '') {
                // placeholder row (addVariant backup): empty and unconfirmed
                unset($this->variants[$index]);
                $this->variants = array_values($this->variants);
            }
        }

        $this->variantModalIndex = null;
        $this->resetErrorBag();
    }

    /** Confirm the row being edited in the modal (inline per-row validation). */
    public function confirmVariantModal(): void
    {
        $index = $this->variantModalIndex;

        if ($index === null || ! isset($this->variants[$index])) {
            $this->closeVariantModal();

            return;
        }

        $row = $this->variants[$index];

        try {
            $this->validate([
                "variants.$index.price" => ['required', 'numeric', 'min:0', 'max:999999999999'],
                "variants.$index.stock" => ['required', 'integer', 'min:0', 'max:1000000'],
                "variants.$index.discount" => ['nullable', 'integer', 'min:0', 'max:100'],
                "variants.$index.max_purchase" => ['nullable', 'integer', 'min:1', 'max:1000000'],
                "variants.$index.min_purchase" => ['nullable', 'integer', 'min:1', 'max:1000000'],
            ], [
                "variants.$index.price.required" => 'قیمت این تنوع را وارد کنید.',
                "variants.$index.stock.required" => 'موجودی انبار این تنوع را وارد کنید.',
            ]);
        } catch (ValidationException $exception) {
            // مودال باز می‌ماند و خطاها زیر فیلدها نشان داده می‌شوند — به‌همراه پیام پررنگ
            $this->dispatch('panel-toast', message: collect($exception->errors())->flatten()->filter()->first()
                ?: 'قیمت و موجودی این تنوع را تکمیل کنید.');

            throw $exception;
        }

        $min = (int) ($row['min_purchase'] ?? 0);
        $max = (int) ($row['max_purchase'] ?? 0);

        if ($min > 0 && $max > 0 && $min > $max) {
            $this->addError("variants.$index.min_purchase", 'حداقل خرید نمی‌تواند بیشتر از حداکثر خرید باشد.');

            return;
        }

        // «ثبت تنوع» clicked — the row (if it was a modal draft) is now real
        unset($this->variants[$index]['_draft']);

        $this->variantModalIndex = null;
    }

    public function removeVariant(int $index): void
    {
        if ($this->variantModalIndex === $index) {
            $this->variantModalIndex = null;
        }

        unset($this->variants[$index]);
        $this->variants = array_values($this->variants);

        // close the modal on the client too (Alpine state lives there)
        $this->dispatch('variant-close');

        if ($this->variants === []) {
            $this->addVariant();
        }
    }

    /** Keep a raw empty row so the «افزودن تنوع» button always has backup (never rendered directly). */
    public function addVariant(): void
    {
        $values = [];

        foreach ($this->attributesWithValues as $attribute) {
            $values[$attribute->id] = ['value_id' => 0, 'text' => ''];
        }

        $this->variants[] = [
            'id' => null,
            'price' => '',
            'stock' => '',
            'discount' => '',
            'discount_expires_at' => '',
            'max_purchase' => '',
            'min_purchase' => '',
            'status' => 'active',
            'values' => $values,
        ];
    }

    /* ══════════════════ file row ops ══════════════════ */

    public function addFile(): void
    {
        $this->files[] = [
            'id' => null,
            'title' => '',
            'price' => '',
            'discount' => '',
            'status' => 'active',
            'file' => null,
        ];
    }

    public function removeNewFile(int $index): void
    {
        unset($this->files[$index]);
        $this->files = array_values($this->files);

        if ($this->files === []) {
            $this->addFile();
        }
    }

    public function removeExistingFile(int $fileId): void
    {
        $this->removedFileIds[] = $fileId;
        $this->removedFileIds = array_values(array_unique($this->removedFileIds));
    }

    public function undoRemoveExistingFile(int $fileId): void
    {
        $this->removedFileIds = array_values(array_diff($this->removedFileIds, [$fileId]));
    }

    /* ══════════════════ gallery ops ══════════════════ */

    public function removeNewPhoto(int $index): void
    {
        unset($this->photos[$index]);
        $this->photos = array_values($this->photos);

        if ($this->featuredPhotoKey !== null && ! isset($this->photos[$this->featuredPhotoKey])) {
            $this->featuredPhotoKey = null;
        }
    }

    public function setFeaturedPhoto(int $key): void
    {
        if (isset($this->photos[$key])) {
            $this->featuredPhotoKey = $key;
        }
    }

    public function removeImage(int $imageId): void
    {
        $image = ProductImage::query()->find($imageId);

        if (! $image || $image->product->shop_id !== $this->shop()->id) {
            return;
        }

        $image->deleteFile();
        $image->delete();
    }

    public function makeMain(int $imageId): void
    {
        $image = ProductImage::query()->find($imageId);

        if (! $image || $image->product->shop_id !== $this->shop()->id) {
            return;
        }

        // Resequence deterministically: the picked image gets sort 0 and every
        // other image shifts after it. Never produces negative values (the
        // `sort` column is UNSIGNED → MySQL error 1264 on -1).
        $product = $image->product;
        $ordered = $product->images()->orderBy('sort')->orderBy('id')->get()
            ->reject(fn (ProductImage $row) => $row->id === $image->id)
            ->values()
            ->prepend($image);

        foreach ($ordered as $index => $row) {
            if ((int) $row->sort !== $index) {
                $row->update(['sort' => $index]);
            }
        }
    }

    /* ══════════════════ save ══════════════════ */

    /**
     * v0.33.0 — live SEO preview (سئوی خودکار): what the product page will
     * show as meta title/description RIGHT NOW, from the current inputs.
     * The seller never edits SEO — this card just shows the automation.
     */
    public function getSeoPreviewProperty(): array
    {
        $draft = new Product([
            'shop_id' => $this->shopId,
            'name' => trim($this->name) !== '' ? trim($this->name) : 'نام محصول',
            'description' => trim($this->description) ?: null,
            'price' => null,
        ]);

        $draft->setRelation('shop', $this->shop());

        $auto = Seo::autoForProduct($draft);

        // admin-typed override wins in the admin panel form
        $title = trim($this->metaTitle) !== '' ? trim($this->metaTitle) : $auto['title'];
        $description = trim($this->metaDescription) !== '' ? trim($this->metaDescription) : $auto['description'];

        return ['title' => $title, 'description' => $description];
    }

    public function save(): void
    {
        // v0.82.0 — ردیف جای‌نگه‌دارِ خالی هرگز حق ندارد ذخیره را با خطای
        // «قیمت هر تنوع الزامی است» ببُرد یا به‌صورت تنوعِ بدونِ قیمت ذخیره شود.
        $this->variants = array_values(array_filter(
            $this->variants,
            fn (array $row) => ($row['_draft'] ?? false) || ! $this->isEmptyPlaceholderRow($row),
        ));

        /* ── ویرایشِ عضوِ کاتالوگ (v0.83.0): فقط وضعیت انتشار + تنوع‌های خودش ──
         * اطلاعاتِ کالا (عنوان/دسته/توضیحات/مشخصات/وزن/تصاویر/فروش ویژه) هرگز
         * از این مسیر عوض نمی‌شود — مالِ سازندهٔ اصلی کالاست. وضعیتِ عضو از
         * دیتابیس خوانده می‌شود (نه از پراپِ کلاینت) تا دست‌کاریِ snapshot
         * هیچ‌وقت به ویرایشِ اطلاعاتِ کالای دیگری ختم نشود. */
        $existing = $this->productId
            ? Product::query()->find($this->productId)
            : null;

        if ($existing !== null && $existing->canonical_product_id !== null && $this->locksProductInfo()) {
            $this->saveMemberOffer($existing);

            return;
        }

        try {
            $this->validateBase();
            $this->productType === Product::TYPE_DOWNLOADABLE
                ? $this->validateFiles()
                : $this->validateVariants();
        } catch (ValidationException $exception) {
            $this->announceFormErrors($exception->errors());

            throw $exception;
        }

        // دستی addError شده‌ها (مثل حداقل/حداکثر خرید) هم بی‌صدا نمانند
        if ($this->getErrorBag()->isNotEmpty()) {
            $this->announceFormErrors($this->getErrorBag()->toArray());

            return; // روی فرم بمان — خطاها زیر فیلدها نمایش داده شده‌اند
        }

        $product = $this->productId
            ? Product::query()->findOrFail($this->productId)
            : new Product;

        abort_if($product->exists && $product->shop_id !== $this->shop()->id, 404);

        // capture BEFORE the save mutates the model — needed for the audit diff
        $originalStatus = $product->exists ? $product->getOriginal('status') : null;

        DB::transaction(function () use ($product) {
            $product->fill([
                'shop_id' => $this->shop()->id,
                'category_id' => $this->categoryId ?: null,
                'name' => trim($this->name),
                // خالی → خودکار از عنوان ساخته می‌شود (هوک مدل، فارسی‌پسند)
                'slug' => trim($this->slug) !== '' ? trim($this->slug) : null,
                'description' => trim($this->description) ?: null,
                'specifications' => $this->normalizedSpecifications(),
                'spec_type' => trim($this->specType) !== '' ? trim($this->specType) : null,
                'type' => $this->productType,
                'weight_grams' => $this->productType === Product::TYPE_PHYSICAL && $this->weight !== '' ? (int) $this->weight : null,
                'unit' => $this->productType === Product::TYPE_PHYSICAL ? (trim($this->unit) ?: 'تعداد') : null,
                'status' => $this->status,
                'is_special' => $this->isSpecial,
                // the picked Jalali day counts as a full sale day → 23:59:59
                'special_ends_at' => $this->isSpecial && $this->specialEndsAt !== ''
                    ? $this->specialEndsAt.' 23:59:59'
                    : null,
            ]);

            /* ── کاتالوگ مشترک (v0.78.0): پیوستن به کالای ریشه ──
             * فقط در همین مسیر ثبت می‌شود؛ ویرایش عادی هرگز ستون پیوند را
             * دست نمی‌زند (پیوند یک‌بار در لحظهٔ پیوستن برقرار می‌ماند). */
            if ($this->joinMode) {
                $product->forceFill(['canonical_product_id' => $this->joinRootId]);
            }

            /* ── سئوی خودکار (v0.33.0): سمت فروشنده هیچ ورودی لازم نیست —
             *  عنوان/توضیح متا وقتی خالی باشند از نام و توضیحات محصول ساخته
             *  می‌شوند؛ پنل مدیریت می‌تواند در فرم خودش مقادیر اختصاصی بگذارد. */
            $product->forceFill([
                'meta_title' => trim($this->metaTitle) !== '' ? mb_substr(trim($this->metaTitle), 0, 150) : null,
                'meta_description' => trim($this->metaDescription) !== '' ? mb_substr(trim($this->metaDescription), 0, 300) : null,
            ]);
            $product->save();

            $this->syncSpecTemplate();

            $this->storePhotos($product);

            if ($this->joinMode && $product->wasRecentlyCreated) {
                $this->copyJoinPhotos($product);
            }

            if ($this->productType === Product::TYPE_PHYSICAL) {
                $this->persistVariants($product);
                $product->files()->get()->each(fn (ProductFile $f) => $f->delete());
            } else {
                $this->persistFiles($product);
                $product->variants()->get()->each(fn (ProductVariant $v) => $v->delete());
            }

            $product->syncAggregates();

            /* ── هوکِ پس از ذخیره (v0.79.0) — فروشنده: هیچ؛ پنل مدیریت:
             * ثبتِ محصول برای فروشگاه‌های انتخابی (کپیِ عضو کاتالوگ با
             * کپی تصاویر/تنوع‌ها). داخل تراکنش می‌ماند تا ریشه و کپی‌ها
             * با هم اتمیک باشند. ── */
            $this->afterProductSaved($product);

            // v0.53.0 — funnel step 5: «چند نفر اولین محصول را ثبت می‌کنند؟»
            // (wasRecentlyCreated = این ردیف همین حالا ساخته شد؛ afterCommit
            // چون داخل تراکنش هستیم)
            if ($product->wasRecentlyCreated
                && Product::query()->where('shop_id', $product->shop_id)->count() === 1) {
                Growth::trackSeller(Growth::FIRST_PRODUCT, auth('seller')->user() ?? $this->shop()->seller);
            }
        });

        /* PERF: the discount-form product sheet (ip:df:products) and the
         * filters picker snapshot (ip:filters:data) cache per-shop data —
         * refresh them now that specs/variants changed. */
        $savedShopId = (int) $this->shop()->id;
        Cache::forget("ip:df:products:{$savedShopId}:v2");
        Cache::forget("ip:filters:data:{$savedShopId}:v1");

        // v0.69.0 — the first product completes the first checklist step of
        // the seller home — flush the memo so the step vanishes at once.
        SellerOnboarding::flush($this->shop()->seller_id);

        ActivityLogger::log(
            $this->productId ? 'product.updated' : 'product.created',
            $this->joinMode && ! $this->productId
                ? 'فروشنده به کالای کاتالوگ «'.$product->name.'» پیوست (شما هم بفروشید)'.($this->status === 'published' ? ' — منتشر شد' : ' — پیش‌نویس')
                : 'محصول «'.$product->name.'» '.($this->productId ? 'ویرایش' : 'ایجاد').($this->status === 'published' ? ' شد (منتشر)' : ' شد (پیش‌نویس)'),
            subject: $product,
            before: $originalStatus ? ['status' => $originalStatus] : [],
            after: ['status' => $this->status],
        );

        if (! $this->productId && $this->status === 'published') {
            AdminNotifier::notify(
                'product.new',
                'محصول جدید 📦 '.$product->name,
                'از فروشگاه '.($product->shop?->name ?: '—').' منتشر شد.',
                $product->publicUrl(),
                'package',
                $product,
            );
        }

        $this->dispatch('panel-toast', type: 'success', message: $this->savedToast());

        $this->redirect($this->afterSaveUrl(), navigate: true);
    }

    /** پیام موفقیتِ ذخیره — زیرکلاسِ ادمین برای «ثبت در فروشگاه‌ها» گسترش می‌دهد. */
    protected function savedToast(): string
    {
        return $this->joinMode && ! $this->productId
            ? 'به کالای کاتالوگ پیوستید — تنوع‌های شما ثبت شد.'
            : ($this->productId ? 'محصول به‌روزرسانی شد.' : 'محصول جدید اضافه شد.');
    }

    /**
     * ذخیرهٔ «فروشِ عضوِ کاتالوگ» (v0.82.0) — تنها وضعیت انتشار و تنوع‌های
     * خودِ فروشنده عوض می‌شود؛ ستون‌های سطحِ محصول همان‌جا که بودند می‌مانند
     * (حتی اگر کلاینتِ دست‌کاری‌شده‌ای مقدارهای تازه بفرستد — هیچ‌کدام
     * خوانده نمی‌شوند). ریشهٔ کاتالوگ و اعضای دیگر هرگز لمس نمی‌شوند.
     */
    protected function saveMemberOffer(Product $product): void
    {
        abort_if($product->shop_id !== $this->shop()->id, 404);

        // دیگر عضو نیست (مثلاً بعد از انتقال مالکیت ریشه شده) — فرمِ قفل‌شده
        // کهنه است؛ رفرش صفحه فرم کامل را باز می‌کند.
        abort_if($product->canonical_product_id === null, 404, 'این کالا دیگر عضو کاتالوگ نیست — صفحه را بازخوانی کنید.');

        try {
            $this->validate(['status' => ['required', 'in:draft,published']], [
                'status.required' => 'وضعیت انتشار را انتخاب کنید.',
                'status.in' => 'وضعیت انتشار معتبر نیست.',
            ]);
            $this->validateVariants();
        } catch (ValidationException $exception) {
            $this->announceFormErrors($exception->errors());

            throw $exception;
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            $this->announceFormErrors($this->getErrorBag()->toArray());

            return;
        }

        $originalStatus = $product->getOriginal('status');

        DB::transaction(function () use ($product) {
            $product->fill(['status' => $this->status])->save();

            $this->persistVariants($product);

            $product->syncAggregates();
        });

        /* PERF: کش‌های per-shopِ فرم تخفیف و انتخابگر فیلترها — هماهنگ با save() */
        Cache::forget('ip:df:products:'.((int) $product->shop_id).':v2');
        Cache::forget('ip:filters:data:'.((int) $product->shop_id).':v1');

        ActivityLogger::log(
            'product.member.updated',
            'فروشِ فروشگاه «'.($product->shop?->name ?: '—').'» از کالای کاتالوگ «'.$product->name.'» به‌روزرسانی شد (فقط تنوع‌ها).'.($this->status === 'published' ? ' — منتشر شد' : ' — پیش‌نویس'),
            subject: $product,
            before: ['status' => $originalStatus],
            after: ['status' => $this->status],
        );

        $this->dispatch('panel-toast', type: 'success', message: 'فروش شما از این کالا به‌روزرسانی شد.');

        $this->redirect($this->afterSaveUrl(), navigate: true);
    }

    /**
     * هوکِ پس از ذخیرهٔ محصول (v0.79.0) — در نسخهٔ فروشنده هیچ است؛
     * نسخهٔ پنل مدیریت برای «تعیین فروشگاه‌های محصول» override می‌کند.
     * داخل همان تراکنشِ ذخیرهٔ محصول صدا زده می‌شود.
     */
    protected function afterProductSaved(Product $product): void {}

    /** Where the form lands after a successful save (admin subclass overrides). */
    protected function afterSaveUrl(): string
    {
        return route('seller.shop');
    }

    /**
     * «هیچ ذخیره‌ای بی‌پیام» — the seller ALWAYS gets a toast with the first
     * error message and the form auto-jumps to the tab holding that error.
     */
    protected function announceFormErrors(array $errors): void
    {
        $firstMsg = collect($errors)->flatten()->filter()->first();
        $firstKey = array_key_first($errors);

        $this->dispatch('panel-toast', message: $firstMsg ?: 'لطفاً خطاهای فرم محصول را برطرف کنید.');
        $this->dispatch('product-form-errors', tab: $this->errorTabOf((string) $firstKey));
    }

    /** Which form tab owns a failing field key (for the auto-jump on errors). */
    protected function errorTabOf(string $key): string
    {
        if (str_starts_with($key, 'variants')) {
            return 'pricing';
        }

        if (str_starts_with($key, 'files')) {
            return 'files';
        }

        return 'info';
    }

    /** Clean specification groups (drop empty titles/values, cap counts). */
    protected function normalizedSpecifications(): array
    {
        $clean = [];

        foreach (array_slice($this->specifications, 0, 10) as $group) {
            $name = trim((string) ($group['name'] ?? ''));
            $items = [];

            foreach (array_slice($group['items'] ?? [], 0, 25) as $item) {
                $title = trim((string) ($item['title'] ?? ''));
                $value = trim((string) ($item['value'] ?? ''));

                if ($title !== '' || $value !== '') {
                    $items[] = ['title' => $title, 'value' => $value];
                }
            }

            if ($name !== '' && $items !== []) {
                $clean[] = ['name' => $name, 'items' => $items];
            }
        }

        return $clean;
    }

    protected function validateBase(): void
    {
        $existingCount = $this->productId
            ? ProductImage::query()->where('product_id', $this->productId)->count()
            : 0;

        // دسته‌بندی الزامی است — هر محصول به یکی از دسته‌های سراسری
        // (هر سطحی: شاخهٔ اصلی یا هر زیر‌دسته‌ای) وصل می‌شود.
        //
        // v0.82.0 — وزن، فیلدِ اطلاعاتِ کالای سازنده است: در حالت «شما هم
        // بفروشید» تب اطلاعات قفل است و فروشنده هیچ ورودی برای وزن ندارد؛
        // کالای ریشهٔ بدون وزن نباید پیوستنِ بقیه را ببندد.
        $weightRules = $this->joinMode
            ? ['exclude_unless:productType,'.Product::TYPE_PHYSICAL, 'nullable', 'numeric', 'max:10000000']
            : ['exclude_unless:productType,'.Product::TYPE_PHYSICAL, 'required', 'numeric', 'min:1', 'max:10000000'];

        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'slug' => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9\x{0600}-\x{06FF}]+(?:-[a-z0-9\x{0600}-\x{06FF}]+)*$/u'],
            'description' => ['nullable', 'string', 'max:5000'],
            'categoryId' => ['required', 'integer', 'exists:categories,id'],
            'productType' => ['required', 'in:'.Product::TYPE_PHYSICAL.','.Product::TYPE_DOWNLOADABLE],
            'weight' => $weightRules,
            'unit' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'in:draft,published'],
            'isSpecial' => ['boolean'],
            'specialEndsAt' => ['nullable', 'exclude_unless:isSpecial,true', 'required', 'date'],
            'photos' => ['nullable', 'array', 'max:'.max(0, 6 - $existingCount)],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048', ImagePayload::rule()],
            'specifications' => ['nullable', 'array', 'max:10'],
            'specifications.*.name' => ['nullable', 'string', 'max:80'],
            'specifications.*.items' => ['nullable', 'array', 'max:25'],
            'specifications.*.items.*.title' => ['nullable', 'string', 'max:80'],
            'specifications.*.items.*.value' => ['nullable', 'string', 'max:200'],
            'specType' => ['nullable', 'string', 'max:120'],
        ], [
            'name.required' => 'نام محصول را وارد کنید.',
            'name.min' => 'نام محصول حداقل ۲ کاراکتر است.',
            'categoryId.required' => 'دسته‌بندی محصول را انتخاب کنید.',
            'slug.regex' => 'آدرس محصول فقط می‌تواند شامل حروف کوچک انگلیسی، حروف فارسی، عدد و خط تیره باشد (بدون فاصله).',
            'slug.max' => 'آدرس محصول حداکثر ۱۹۰ کاراکتر است.',
            'photos.max' => 'حداکثر ۶ تصویر برای هر محصول مجاز است (تصاویر فعلی + جدید).',
            'photos.*.image' => 'فایل انتخاب‌شده تصویر نیست.',
            'photos.*.max' => 'حجم هر تصویر حداکثر ۲ مگابایت است.',
            'specialEndsAt.required' => 'تاریخ پایان فروش ویژه را انتخاب کنید.',
            'specialEndsAt.date' => 'تاریخ پایان فروش ویژه معتبر نیست.',
            'weight.required' => 'برای کالای فیزیکی، وزن محصول (گرم) الزامی است.',
            'weight.numeric' => 'وزن محصول باید عدد باشد.',
            'weight.min' => 'وزن محصول باید بیشتر از صفر باشد.',
        ]);

        if ($this->isSpecial && trim($this->specialEndsAt) === '') {
            $this->addError('specialEndsAt', 'تاریخ پایان فروش ویژه را انتخاب کنید.');
        }

        // آدرس محصول باید داخل این فروشگاه یکتا باشد.
        $slugCandidate = trim($this->slug);

        if ($slugCandidate !== '') {
            $taken = Product::query()
                ->where('shop_id', $this->shop()->id)
                ->where('slug', $slugCandidate)
                ->when($this->productId, fn ($q) => $q->whereKeyNot($this->productId))
                ->exists();

            if ($taken) {
                $this->addError('slug', 'این آدرس قبلاً در فروشگاه شما استفاده شده است؛ آدرس دیگری وارد کنید یا خالی بگذارید تا خودکار ساخته شود.');
            }
        }
    }

    protected function validateVariants(): void
    {
        $validValueIds = $this->shop()->attributes()->with('values')->get()
            ->flatMap(fn ($a) => $a->values->pluck('id'))
            ->push(0) // 0 = «بدون انتخاب»
            ->all();

        $this->validate([
            'variants' => ['required', 'array', 'min:1'],
            'variants.*.price' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'variants.*.stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'variants.*.discount' => ['nullable', 'integer', 'min:0', 'max:100'],
            'variants.*.discount_expires_at' => ['nullable', 'date'],
            'variants.*.max_purchase' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'variants.*.min_purchase' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'variants.*.status' => ['required', 'in:active,hidden'],
            'variants.*.values.*.value_id' => ['nullable', 'integer', Rule::in($validValueIds)],
            'variants.*.values.*.text' => ['nullable', 'string', 'max:120'],
        ], [
            'variants.required' => 'حداقل یک تنوع باید وجود داشته باشد.',
            'variants.min' => 'حداقل یک تنوع باید وجود داشته باشد.',
            'variants.*.price.required' => 'قیمت هر تنوع الزامی است.',
            'variants.*.stock.required' => 'موجودی انبار هر تنوع الزامی است.',
            'variants.*.discount.max' => 'تخفیف باید بین ۰ تا ۱۰۰ درصد باشد.',
            'variants.*.values.*.value_id.in' => 'مقدار انتخاب‌شده معتبر نیست؛ ویژگی‌ها را به‌روز کنید.',
        ]);

        foreach ($this->variants as $i => $variant) {
            $min = (int) ($variant['min_purchase'] ?? 0);
            $max = (int) ($variant['max_purchase'] ?? 0);

            if ($min > 0 && $max > 0 && $min > $max) {
                $this->addError("variants.{$i}.min_purchase", 'حداقل خرید نمی‌تواند بیشتر از حداکثر خرید باشد.');

                return;
            }
        }
    }

    protected function validateFiles(): void
    {
        // Saved files (minus removed ones) already satisfy the «at least one file»
        // rule — the new-row array is only REQUIRED when nothing is saved yet.
        $existingCount = $this->productId
            ? $this->existingFiles->whereNotIn('id', $this->removedFileIds)->count()
            : 0;

        $this->validate([
            'files' => $existingCount > 0 ? ['nullable', 'array'] : ['required', 'array', 'min:1'],
            'files.*.title' => ['required', 'string', 'min:1', 'max:150'],
            'files.*.price' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'files.*.discount' => ['nullable', 'integer', 'min:0', 'max:100'],
            'files.*.status' => ['required', 'in:active,hidden'],
            'files.*.file' => ['nullable', 'file', 'max:102400'],
        ], [
            'files.required' => 'حداقل یک فایل دانلودی اضافه کنید.',
            'files.min' => 'حداقل یک فایل دانلودی اضافه کنید.',
            'files.*.title.required' => 'عنوان فایل را وارد کنید.',
            'files.*.price.required' => 'قیمت فایل را وارد کنید.',
            'files.*.discount.max' => 'تخفیف باید بین ۰ تا ۱۰۰ درصد باشد.',
            'files.*.file.max' => 'حجم فایل حداکثر ۱۰۰ مگابایت است.',
        ]);

        if ($this->status === 'published' && ($existingCount + count($this->files)) === 0) {
            $this->addError('files', 'برای انتشار محصول دانلودی، حداقل یک فایل لازم است.');
        }

        foreach ($this->files as $i => $row) {
            if (($row['file'] ?? null) === null && $row['title'] !== '') {
                // new row without a chosen file — only blocks when nothing else is saved
                if ($existingCount === 0 && count($this->files) === 1) {
                    $this->addError("files.{$i}.file", 'فایل را انتخاب کنید.');
                }
            }
        }
    }

    protected function storePhotos(Product $product): void
    {
        $photos = $this->photos;

        // the picked featured (شاخص) photo goes first → lowest sort
        if ($this->featuredPhotoKey !== null && isset($photos[$this->featuredPhotoKey])) {
            $featured = $photos[$this->featuredPhotoKey];
            unset($photos[$this->featuredPhotoKey]);
            $photos = array_merge([$this->featuredPhotoKey => $featured], $photos);
        }

        $baseSort = $product->images()->count() === 0 ? 0 : ((int) $product->images()->max('sort') + 1);

        foreach (array_values($photos) as $i => $photo) {
            // v0.53.0 — free-tier storage cap: refuse BEFORE the file lands
            if (FreeTier::storageExceedsCap($this->shop(), (int) ($photo->getSize() ?? 0))) {
                $this->addError('photos', FreeTier::storageLimitMessage($this->shop()));

                break;
            }

            $path = $photo->store("products/{$product->id}", 'public');
            FreeTier::forgetStorage($this->shop());

            ProductImage::query()->create([
                'product_id' => $product->id,
                'path' => $path,
                'sort' => $baseSort + $i,
            ]);
        }

        $this->photos = [];
        $this->featuredPhotoKey = null;
    }

    protected function persistVariants(Product $product): void
    {
        $keepIds = [];
        $validAttributes = $this->shop()->attributes()->with('values')->get()->keyBy('id');

        // PERF: تنوع‌های موجود + مقدار ویژگی‌هایشان یک‌جا پیش‌بارگذاری می‌شوند —
        // جست‌وجوی «existing pick» در حلقهٔ پایین قبلاً به‌ازای هر تنوع × هر ویژگی
        // یک کوئری جداگانه می‌ساخت (~۳۰ کوئری برای ۱۰×۳).
        $existingVariants = $product->variants()->with('values')->get()->keyBy('id');

        foreach (array_values($this->variants) as $i => $row) {
            // never persist an unconfirmed modal draft (closeVariantModal
            // already drops them — belt & braces against silent persistence)
            if ($row['_draft'] ?? false) {
                continue;
            }

            $variant = $row['id']
                ? $existingVariants->get($row['id'])
                : new ProductVariant;

            if (! $variant) {
                $variant = new ProductVariant;
            }

            $variant->fill([
                'product_id' => $product->id,
                'price' => (int) $row['price'],
                'stock' => (int) $row['stock'],
                'discount_percent' => (int) ($row['discount'] ?: 0),
                'discount_expires_at' => $row['discount_expires_at'] !== '' ? $row['discount_expires_at'] : null,
                'max_purchase' => $row['max_purchase'] !== '' ? (int) $row['max_purchase'] : null,
                'min_purchase' => $row['min_purchase'] !== '' ? (int) $row['min_purchase'] : null,
                'status' => $row['status'],
                'sort' => $i,
            ]);
            $variant->save();

            $keepIds[] = $variant->id;

            /* ── attribute picks ── */
            // PERF: picks همین تنوع یک‌بار خوانده/گروه‌بندی می‌شود؛ هر
            // (تنوع، ویژگی) دقیقاً یک‌بار در حلقهٔ پایین بازدید می‌شود،
            // پس این کلکسیون در حافظه همیشه به‌روز است.
            $picks = $variant->wasRecentlyCreated
                ? collect()
                : $variant->values->groupBy('shop_attribute_id');

            foreach ($validAttributes as $attributeId => $attribute) {
                $picked = $row['values'][$attributeId] ?? ['value_id' => 0, 'text' => ''];

                $valueId = (int) ($picked['value_id'] ?? 0);
                $text = trim((string) ($picked['text'] ?? ''));

                if ($attribute->type === 'text') {
                    $payload = ['value_text' => $text !== '' ? $text : null, 'shop_attribute_value_id' => null];
                } else {
                    $payload = ['shop_attribute_value_id' => $valueId > 0 ? $valueId : null, 'value_text' => null];
                }

                $hasSomething = ($payload['shop_attribute_value_id'] ?? null) !== null
                    || ($payload['value_text'] ?? null) !== null;

                $existing = $picks->get($attributeId)?->first();

                if ($hasSomething) {
                    if ($existing) {
                        $existing->update($payload);
                    } else {
                        $variant->values()->create($payload + ['shop_attribute_id' => $attributeId]);
                    }
                } elseif ($existing) {
                    $existing->delete();
                }
            }
        }

        $product->variants()->whereNotIn('id', $keepIds)->get()->each(fn (ProductVariant $v) => $v->delete());
    }

    protected function persistFiles(Product $product): void
    {
        /* removed existing rows */
        if ($this->removedFileIds !== []) {
            $product->files()->whereIn('id', $this->removedFileIds)->get()
                ->each(function (ProductFile $f) {
                    $f->deleteFile();
                    $f->delete();
                });
        }

        $baseSort = $product->files()->count() === 0 ? 0 : ((int) $product->files()->max('sort') + 1);

        foreach (array_values($this->files) as $i => $row) {
            $file = $row['id']
                ? ProductFile::query()->where('product_id', $product->id)->find($row['id'])
                : null;

            if ($row['id'] && ! $file) {
                $file = null; // stale id — treat as new
            }

            if ($file) {
                $file->fill([
                    'title' => trim($row['title']),
                    'price' => (int) $row['price'],
                    'discount_percent' => (int) ($row['discount'] ?: 0),
                    'status' => $row['status'],
                ]);
                $file->save();

                if ($row['file'] !== null) { // replaced file
                    $file->deleteFile();
                    $file->update(['file_path' => $this->storeProductFile($product, $row['file']), 'file_size' => $row['file']->getSize()]);
                }

                continue;
            }

            if ($row['file'] === null) {
                continue; // nothing chosen yet — skip creating an empty row
            }

            ProductFile::query()->create([
                'product_id' => $product->id,
                'title' => trim($row['title']),
                'price' => (int) $row['price'],
                'discount_percent' => (int) ($row['discount'] ?: 0),
                'status' => $row['status'],
                'file_path' => $this->storeProductFile($product, $row['file']),
                'file_size' => $row['file']->getSize(),
                'sort' => $baseSort + $i,
            ]);
        }
    }

    protected function storeProductFile(Product $product, $uploaded): string
    {
        /*
         * SECURITY: extension allowlist — a client-controlled extension must
         * never survive onto the disk (.php/.phtml/.htaccess/.svg/.html would
         * become executable/renderable if the private disk is ever moved
         * under a web-served root). Disallowed extensions fall back to a
         * neutral ".bin" and stay downloadable.
         */
        $allowed = [
            'pdf', 'zip', 'rar', '7z', 'mp4', 'mp3', 'wav', 'ogg',
            'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt',
            'jpg', 'jpeg', 'png', 'webp',
        ];

        $ext = strtolower($uploaded->getClientOriginalExtension() ?: 'bin');

        if (! in_array($ext, $allowed, true)) {
            $ext = 'bin';
        }

        $name = $product->id.'-'.bin2hex(random_bytes(8)).'.'.$ext;

        return $uploaded->storeAs('product-files/'.$product->id, $name, 'local');
    }

    /* ══════════════════ computed ══════════════════ */

    public function render()
    {
        return view('livewire.seller.product-form', [
            'shop' => $this->shop(),
            'existingImages' => $this->existingImages,
            'existingFiles' => $this->existingFiles,
            'shopAttributes' => $this->attributesWithValues,
            'selectedCategoryLabel' => $this->selectedCategoryLabel(),
            'specTemplates' => $this->specTemplates,
            'joinRoot' => $this->joinRoot,
            'editRoot' => $this->editRoot,
            'showCatalogHint' => $this->showCatalogHint,
        ])->title($this->joinMode ? 'شما هم بفروشید' : ($this->productId ? 'ویرایش محصول' : 'افزودن محصول'));
    }

    /** Category hooks ─ global tree helpers shared with the admin form. */

    /**
     * Whole platform category tree as compact nested JSON for the
     * Basalam-style client-side picker ({i: id, n: name, c: children}).
     *
     * PERF: delegates to the shared cached builder (the JSON is rendered
     * ONCE into the layout's #ip-cat-tree, outside this component root).
     */
    protected function categoryTreeJson(): string
    {
        return CategoryTree::json();
    }

    /** Path label of the currently picked category (for the closed combobox).
     * PERF: memoized in $selectedCategoryLabelMemo (public → survives across
     * requests in the component snapshot); the ONLY mutation point of
     * categoryId is the picker's $wire.set (updatedCategoryId resets it) and
     * mount(), where the memo is still null anyway. */
    protected function selectedCategoryLabel(): string
    {
        if ($this->categoryId <= 0) {
            return '';
        }

        if ($this->selectedCategoryLabelMemo !== null) {
            return $this->selectedCategoryLabelMemo;
        }

        $category = Category::query()->with('parent')->find($this->categoryId);

        return $this->selectedCategoryLabelMemo = $category ? $category->pathLabel() : '';
    }

    /** Per-request memo of the saved spec-type library (shop never changes
     * within a request — shop() is once()-memoized; a NEW template only
     * appears after save() which redirects, so the stale window is nil). */
    protected ?Collection $specTemplatesMemo = null;

    /** Saved spec-type library of this shop (for the نوع مشخصات selector). */
    public function getSpecTemplatesProperty(): Collection
    {
        return $this->specTemplatesMemo ??= SpecificationTemplate::query()
            ->where('shop_id', $this->shop()->id)
            ->orderBy('title')
            ->get(['id', 'title']);
    }

    /** Shop attribute fields with their values (for the variant pickers). */
    public function getAttributesWithValuesProperty(): Collection
    {
        return $this->shop()->attributes()->with('values')->get();
    }

    /** Already-saved gallery images (edit mode only). */
    public function getExistingImagesProperty(): Collection
    {
        if (! $this->productId) {
            return collect();
        }

        return ProductImage::query()
            ->where('product_id', $this->productId)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
    }

    /** Already-saved downloadable files (edit mode only). */
    public function getExistingFilesProperty(): Collection
    {
        if (! $this->productId) {
            return collect();
        }

        return ProductFile::query()
            ->where('product_id', $this->productId)
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->reject(fn (ProductFile $f) => in_array($f->id, $this->removedFileIds));
    }

    /* ══════════════════ helpers ══════════════════ */

    protected function loadVariants(Product $product): void
    {
        // PERF: بارگذاری یک‌جای ردیف‌های ویژگی تنوع‌ها — valueForAttribute() در
        // حلقهٔ زیر به $variant->values برای هر تنوع دست می‌زند؛ بدون eager-load
        // هر تنوع یک کوئری اضافه می‌سازد (N+1 در لود صفحهٔ ویرایش).
        $product->loadMissing('variants.values');

        $this->variants = $product->variants->map(function (ProductVariant $variant) {
            $values = [];

            foreach ($this->attributesWithValues as $attribute) {
                $picked = $variant->valueForAttribute($attribute->id);

                $values[$attribute->id] = $attribute->type === 'text'
                    ? ['value_id' => 0, 'text' => (string) ($picked?->value_text ?? '')]
                    : ['value_id' => (int) ($picked?->shop_attribute_value_id ?? 0), 'text' => ''];
            }

            return [
                'id' => $variant->id,
                'price' => (string) $variant->price,
                'stock' => (string) $variant->stock,
                'discount' => (string) $variant->discount_percent,
                'discount_expires_at' => $variant->discount_expires_at?->format('Y-m-d') ?? '',
                'max_purchase' => $variant->max_purchase ? (string) $variant->max_purchase : '',
                'min_purchase' => $variant->min_purchase ? (string) $variant->min_purchase : '',
                'status' => $variant->status,
                'values' => $values,
            ];
        })->all();
    }
}
