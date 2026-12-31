<?php

namespace Tests\Feature;

use App\Livewire\Customer\ProductShow;
use App\Livewire\Seller\CatalogIndex;
use App\Livewire\Seller\ProductForm;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\Shop;
use App\Support\FaNorm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLazyLoading\SupportLazyLoading;
use Livewire\Livewire;
use ReflectionProperty;
use Tests\CreatesCheckoutFixtures;
use Tests\TestCase;

/**
 * کاتالوگ مشترک محصولات (v0.78.0) — جلوگیری از محصول تکراری.
 *
 * مدل: هر فروشگاه ردیف محصول خودش را دارد؛ عضو با canonical_product_id
 * به «کالای ریشه» گره می‌خورد. کل زنجیرهٔ سبد/سفارش/تسهیم دست‌نخورده
 * می‌ماند (variant → product → shop همان قبل).
 *
 * پوشش: نرمال‌سازی عنوان (ی/ک عربی، نیم‌فاصله، ارقام) → کاتالوگ فقط
 * ریشه‌های فروشگاه‌های دیگر → جست‌وجو به عضو بخورد، ریشه نشان داده شود →
 * «شما هم بفروشید»: پیش‌پرکردن از ریشه، ۴۰۴ محصول خودی، ذخیرهٔ پیوند‌دار
 * با کپی تصاویر → هشدار زندهٔ محصول مشابه → مودال راهنما با تیک ماندگار →
 * بخش «فروشندگان دیگر» در صفحهٔ عمومی محصول.
 */
class SharedCatalogTest extends TestCase
{
    use CreatesCheckoutFixtures;
    use RefreshDatabase;

    /** Original disableWhileTesting value — restored in tearDown. */
    private $lazyWasDisabled;

    protected function setUp(): void
    {
        parent::setUp();

        // ProductForm/CatalogIndex are #[Lazy] ROOT components — without this
        // Livewire::test() renders the placeholder and NEVER runs mount.
        $this->lazyWasDisabled = (new ReflectionProperty(SupportLazyLoading::class, 'disableWhileTesting'))->getValue();
        SupportLazyLoading::disableWhileTesting();
    }

    protected function tearDown(): void
    {
        (new ReflectionProperty(SupportLazyLoading::class, 'disableWhileTesting'))->setValue(null, $this->lazyWasDisabled);

        parent::tearDown();
    }

    /* ───────────────────────── fixtures ───────────────────────── */

    private function makeSeller(string $suffix, string $shopName): Seller
    {
        $seller = Seller::create([
            'phone' => '0912'.$suffix,
            'instagram_username' => 'cat'.$suffix,
            'full_name' => 'فروشنده کاتالوگ '.$suffix,
            'status' => 'approved',
            'commission_type' => 'percent',
            'commission_value' => 10,
        ]);

        Shop::create([
            'seller_id' => $seller->id,
            'name' => $shopName,
            'status' => 'active',
        ]);

        return $seller;
    }

    private function shopOf(Seller $seller): Shop
    {
        return Shop::query()->where('seller_id', $seller->id)->firstOrFail();
    }

    private function makeProduct(Shop $shop, string $name, array $attrs = []): Product
    {
        $product = Product::create([
            'shop_id' => $shop->id,
            'category_id' => $attrs['category_id'] ?? null,
            'name' => $name,
            'description' => $attrs['description'] ?? null,
            'price' => $attrs['price'] ?? 100000,
            'compare_at_price' => $attrs['compare_at_price'] ?? null,
            'stock' => $attrs['stock'] ?? 5,
            'status' => $attrs['status'] ?? Product::STATUS_PUBLISHED,
            'type' => $attrs['type'] ?? Product::TYPE_PHYSICAL,
            'weight_grams' => $attrs['weight_grams'] ?? 120,
            'unit' => 'تعداد',
            'canonical_product_id' => $attrs['canonical_product_id'] ?? null,
        ]);

        foreach ($attrs['variants'] ?? [] as $i => [$price, $stock]) {
            ProductVariant::query()->create([
                'product_id' => $product->id,
                'price' => $price,
                'stock' => $stock,
                'status' => 'active',
                'sort' => $i,
            ]);
        }

        return $product;
    }

    private function addImage(Product $product, string $path): ProductImage
    {
        Storage::disk('public')->put($path, 'fake-image-bytes');

        return ProductImage::query()->create([
            'product_id' => $product->id,
            'path' => $path,
            'sort' => 0,
        ]);
    }

    /* ───────────── نرمال‌سازی عنوان (پایهٔ تکراریابی) ───────────── */

    public function test_name_norm_normalizes_arabic_letters_zwnj_and_digits(): void
    {
        $this->assertSame('سونی 128 گیگ a55', FaNorm::normalize("سوني ۱۲۸\u{200C}گیگ — A55!"));
        $this->assertSame(['سونی', '128', 'گیگ', 'a55'], FaNorm::tokens("سوني ۱۲۸\u{200C}گیگ A55"));

        $seller = $this->makeSeller('000101', 'فروشگاه الف');
        $product = $this->makeProduct($this->shopOf($seller), "كوشي سوني ۱۲۸\u{200C}گیگ");

        $this->assertSame('کوشی سونی 128 گیگ', $product->fresh()->name_norm);
    }

    /* ───────────── فهرست کاتالوگ: فقط ریشه‌های فروشگاه‌های دیگر ───────────── */

    public function test_catalog_lists_only_other_shops_published_physical_roots(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000102', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000103', 'فروشگاه ب');
        $sellerC = $this->makeSeller('000104', 'فروشگاه ج');

        $shopA = $this->shopOf($sellerA);
        $shopB = $this->shopOf($sellerB);
        $shopC = $this->shopOf($sellerC);

        $root = $this->makeProduct($shopA, 'گوشی سامسونگ A55', ['price' => 900000, 'variants' => [[900000, 4], [950000, 2]]]);
        $this->makeProduct($shopA, 'پیش‌نویس پنهان', ['status' => Product::STATUS_DRAFT]);
        $this->makeProduct($shopA, 'کتاب آموزشی', ['type' => Product::TYPE_DOWNLOADABLE, 'price' => 50000]);
        $this->makeProduct($shopB, 'کالای خود فروشگاه ب', ['price' => 300000]);
        // عضوِ فروشگاه ج با عنوان متفاوت — نباید به‌صورت جدا دیده شود
        $this->makeProduct($shopC, 'A55 نسخه ۱۲۸ گیگ سامسونگ', ['price' => 880000, 'canonical_product_id' => $root->id]);

        $component = Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')->test(CatalogIndex::class);

        $rows = $component->instance()->render()->getData()['rows'];

        $this->assertCount(1, $rows, 'فقط ریشهٔ کاتالوگ باید دیده شود: نه پیش‌نویس، نه دانلودی، نه عضو، نه محصول خودی');
        $this->assertSame($root->id, $rows->first()->id);
        $this->assertSame(2, $rows->first()->activeVariants()->count());
    }

    public function test_catalog_search_matching_a_member_folds_to_the_root(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000105', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000106', 'فروشگاه ب');
        $sellerC = $this->makeSeller('000107', 'فروشگاه ج');

        $root = $this->makeProduct($this->shopOf($sellerA), 'سونی اکسپریا 5G');
        $this->makeProduct($this->shopOf($sellerC), 'اکسپریا سوني نسل جدید', ['price' => 700000, 'canonical_product_id' => $root->id]);

        $component = Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')
            ->test(CatalogIndex::class)
            ->set('search', 'سوني');

        $rows = $component->instance()->render()->getData()['rows'];

        $this->assertCount(1, $rows);
        $this->assertSame($root->id, $rows->first()->id, 'جست‌وجوی عنوانِ عضو باید به ریشه تا شود');
    }

    public function test_catalog_category_filter_and_cheapest_sort(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000108', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000109', 'فروشگاه ب');

        $phones = Category::create(['name' => 'موبایل', 'sort' => 1]);
        $laptops = Category::create(['name' => 'لپ‌تاپ', 'sort' => 2]);

        $this->makeProduct($this->shopOf($sellerA), 'گوشی مدل ۱', ['category_id' => $phones->id, 'price' => 800000]);
        $this->makeProduct($this->shopOf($sellerA), 'گوشی مدل ۲', ['category_id' => $phones->id, 'price' => 600000]);
        $this->makeProduct($this->shopOf($sellerA), 'لپ‌تاپ مدل ۳', ['category_id' => $laptops->id, 'price' => 500000]);

        $component = Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')->test(CatalogIndex::class);

        $this->assertCount(3, $component->instance()->render()->getData()['rows']);

        $component->set('categoryId', $phones->id);
        $rows = $component->instance()->render()->getData()['rows'];
        $this->assertCount(2, $rows, 'فقط زیردرخت «موبایل»');

        $component->set('categoryId', 0)->set('sort', 'cheap');
        $rows = $component->instance()->render()->getData()['rows'];
        $this->assertSame('لپ‌تاپ مدل ۳', $rows->first()->name, 'ارزان‌ترین اول');
    }

    public function test_suspended_seller_products_disappear_from_catalog(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000110', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000111', 'فروشگاه ب');

        $this->makeProduct($this->shopOf($sellerA), 'کالای فروشگاه معلق');

        $component = Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')->test(CatalogIndex::class);
        $this->assertCount(1, $component->instance()->render()->getData()['rows']);

        $sellerA->forceFill(['status' => 'suspended'])->save();
        $component->call('$refresh');

        $this->assertCount(0, $component->instance()->render()->getData()['rows']);
    }

    /* ───────────── جریان «شما هم بفروشید» ───────────── */

    public function test_join_page_prefills_from_root_and_hides_the_info_tab(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000112', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000113', 'فروشگاه ب');

        $root = $this->makeProduct($this->shopOf($sellerA), 'گوشی سامسونگ A55', [
            'price' => 900000,
            'variants' => [[900000, 4]],
            'description' => 'توضیح کالای ریشه',
        ]);

        Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')
            ->test(ProductForm::class, ['join' => $root])
            ->assertSet('joinMode', true)
            ->assertSet('joinRootId', $root->id)
            ->assertSet('name', $root->name)
            ->assertSet('categoryId', (int) $root->category_id)
            ->assertSet('status', Product::STATUS_DRAFT)
            ->assertSee('تنوع‌های فروشندهٔ اصلی')
            ->assertSee('وضعیت انتشار')
            ->assertDontSee('اطلاعات محصول', false);
    }

    public function test_joining_your_own_product_is_a_404(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000114', 'فروشگاه الف');
        $root = $this->makeProduct($this->shopOf($sellerA), 'کالای خودم');

        $this->actingAs($sellerA, 'seller')
            ->get(route('seller.products.join', $root))
            ->assertStatus(404);
    }

    public function test_joining_through_a_member_resolves_to_the_root(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000115', 'فروشگاه الف');
        $sellerC = $this->makeSeller('000116', 'فروشگاه ج');
        $sellerB = $this->makeSeller('000117', 'فروشگاه ب');

        $root = $this->makeProduct($this->shopOf($sellerA), 'پاوربانک انکر 20000', ['price' => 400000]);
        $member = $this->makeProduct($this->shopOf($sellerC), 'انکر Anker مدل مخصوص سفر', [
            'price' => 390000,
            'canonical_product_id' => $root->id,
        ]);

        Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')
            ->test(ProductForm::class, ['join' => $member])
            ->assertSet('joinRootId', $root->id)
            ->assertSet('name', $root->name);
    }

    public function test_join_save_creates_a_linked_draft_with_own_variants_and_copied_photos(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000118', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000119', 'فروشگاه ب');

        $shopB = $this->shopOf($sellerB);
        $category = Category::create(['name' => 'موبایل', 'sort' => 1]);
        $root = $this->makeProduct($this->shopOf($sellerA), 'گوشی سامسونگ A55', [
            'category_id' => $category->id,
            'price' => 900000,
            'variants' => [[900000, 4], [950000, 2]],
        ]);
        $this->addImage($root, "products/{$root->id}/src.jpg");

        $component = Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')
            ->test(ProductForm::class, ['join' => $root])
            ->set('variants.0.price', '150000')
            ->set('variants.0.stock', '3')
            ->call('save');

        $joined = Product::query()->where('shop_id', $shopB->id)->sole();

        $this->assertSame($root->id, $joined->canonical_product_id, 'پیوند به ریشهٔ کاتالوگ');
        $this->assertSame(Product::STATUS_DRAFT, $joined->status);
        $this->assertSame($root->name, $joined->name);
        $this->assertSame('گوشی-سامسونگ-a55', $joined->slug, 'اسلاگ فارسی‌پسند خودکار');

        $variant = $joined->variants()->sole();
        $this->assertSame(150000, $variant->price);
        $this->assertSame(3, $variant->stock);

        // تصاویر ریشه کپی شده‌اند (فایل واقعی + ردیف) — و ریشه دست‌نخورده است
        $copied = $joined->images()->sole();
        $this->assertSame("products/{$joined->id}/src.jpg", $copied->path);
        Storage::disk('public')->assertExists($copied->path);
        $this->assertSame(1, $root->images()->count());

        // انتشار از همان فرم
        Livewire::withoutLazyLoading();
        Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')
            ->test(ProductForm::class, ['product' => $joined])
            ->set('status', Product::STATUS_PUBLISHED)
            ->call('save');

        $this->assertSame(Product::STATUS_PUBLISHED, $joined->fresh()->status);
        $this->assertSame($root->id, $joined->fresh()->canonical_product_id);
    }

    public function test_normal_edit_never_touches_the_canonical_link(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000120', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000121', 'فروشگاه ب');

        $root = $this->makeProduct($this->shopOf($sellerA), 'گوشی سامسونگ A55');
        $member = $this->makeProduct($this->shopOf($sellerB), 'گوشی A55 نسخه دیگر', ['canonical_product_id' => $root->id]);

        Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')
            ->test(ProductForm::class, ['product' => $member])
            ->set('variants.0.price', '120000')
            ->set('variants.0.stock', '2')
            ->call('save');

        $this->assertSame($root->id, $member->fresh()->canonical_product_id, 'ویرایش عادی نباید پیوند را پاک کند');
    }

    /* ───────────── بررسی زندهٔ محصول مشابه ───────────── */

    public function test_duplicate_alert_finds_cross_shop_matches_with_arabic_ya(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000122', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000123', 'فروشگاه ب');

        $root = $this->makeProduct($this->shopOf($sellerA), 'سونی اکسپریا 5G', ['price' => 750000]);
        $this->makeProduct($this->shopOf($sellerB), 'کالای خود ب', ['price' => 300000]);

        $component = Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')
            ->test(ProductForm::class)
            ->set('name', 'گوشی سوني اکسپریا');

        $similar = $component->instance()->similarProducts;

        $this->assertCount(1, $similar);
        $this->assertSame($root->id, $similar->first()->id);
    }

    public function test_duplicate_alert_excludes_own_shop_and_draft_products(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000124', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000125', 'فروشگاه ب');

        $shopB = $this->shopOf($sellerB);

        $this->makeProduct($this->shopOf($sellerA), 'سونی اکسپریا 5G');
        $own = $this->makeProduct($shopB, 'سونی اکسپریا ۱۰ پرو', ['price' => 600000]);
        $this->makeProduct($shopB, 'سونی اکسپریا پیش‌نویس', ['status' => Product::STATUS_DRAFT]);

        $component = Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')
            ->test(ProductForm::class)
            ->set('name', 'سونی اکسپریا');

        $similarIds = $component->instance()->similarProducts->pluck('id')->all();

        $this->assertNotContains($own->id, $similarIds, 'محصول خودِ فروشگاه نباید در هشدار بیاید');
        $this->assertCount(1, $similarIds, 'فقط ریشهٔ فروشگاه الف — نه پیش‌نویس خودی');
    }

    public function test_duplicate_alert_typed_member_title_points_at_the_root(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000126', 'فروشگاه الف');
        $sellerC = $this->makeSeller('000127', 'فروشگاه ج');
        $sellerB = $this->makeSeller('000128', 'فروشگاه ب');

        $root = $this->makeProduct($this->shopOf($sellerA), 'پاوربانک انکر 20000');
        $this->makeProduct($this->shopOf($sellerC), 'انکر مدل مخصوص سفر', ['canonical_product_id' => $root->id]);

        $component = Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')
            ->test(ProductForm::class)
            ->set('name', 'پاوربانک انکر مدل مخصوص سفر');

        $similar = $component->instance()->similarProducts;

        $this->assertNotEmpty($similar);
        $this->assertSame($root->id, $similar->first()->id, 'هشدار باید به ریشه اشاره کند');
    }

    /* ───────────── مودال راهنمای کاتالوگ + تیک ماندگار ───────────── */

    public function test_catalog_hint_modal_shows_then_stays_dismissed(): void
    {
        Storage::fake('public');

        $sellerB = $this->makeSeller('000129', 'فروشگاه ب');

        $component = Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')->test(ProductForm::class);
        $this->assertStringContainsString('catalog-hint', (string) $component->html(), 'اولین ورود: مودال راهنما دیده می‌شود');

        $component->call('dismissCatalogHint');

        $this->assertNotNull($sellerB->fresh()->catalog_hint_dismissed_at, 'تیک باید ماندگار ذخیره شود');

        $component = Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')->test(ProductForm::class);
        $this->assertStringNotContainsString('catalog-hint', (string) $component->html(), 'بعد از تیک: دیگر نمایش داده نمی‌شود');
    }

    /* ───────────── فروشندگان دیگر در صفحهٔ عمومی محصول ───────────── */

    public function test_storefront_product_page_shows_other_sellers_offers(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000130', 'مغازه پنج');
        $sellerC = $this->makeSeller('000131', 'مغازه چهار');
        $sellerD = $this->makeSeller('000132', 'مغازه شیش');

        foreach ([$sellerA, $sellerC, $sellerD] as $seller) {
            $this->activateShopSubscription($seller);
        }

        $root = $this->makeProduct($this->shopOf($sellerA), 'گوشی سامسونگ A55', ['price' => 900000]);
        $member = $this->makeProduct($this->shopOf($sellerC), 'A55 نسخه ۱۲۸', ['price' => 880000, 'canonical_product_id' => $root->id]);
        $hiddenMember = $this->makeProduct($this->shopOf($sellerD), 'A55 پیش‌نویس', ['price' => 800000, 'canonical_product_id' => $root->id, 'status' => Product::STATUS_DRAFT]);

        // صفحهٔ ریشه: عضو منتشرشده دیده می‌شود، پیش‌نویس نه
        $this->get($root->publicUrl())
            ->assertOk()
            ->assertSee('فروشندگان این کالا')
            ->assertSee('مغازه چهار')
            ->assertDontSee('مغازه شیش');

        // صفحهٔ عضو: پیشنهادِ ریشه هم دیده می‌شود
        $this->get($member->publicUrl())
            ->assertOk()
            ->assertSee('فروشندگان این کالا')
            ->assertSee('مغازه پنج');
    }

    public function test_storefront_page_of_a_lone_product_has_no_other_sellers_section(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000133', 'فروشگاه الف');
        $this->activateShopSubscription($sellerA);

        $root = $this->makeProduct($this->shopOf($sellerA), 'کالای تنها');

        $this->get($root->publicUrl())
            ->assertOk()
            ->assertDontSee('فروشندگان این کالا');
    }

    public function test_product_show_component_resolves_other_offers_via_root(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000134', 'فروشگاه الف');
        $sellerC = $this->makeSeller('000135', 'فروشگاه ج');

        foreach ([$sellerA, $sellerC] as $seller) {
            $this->activateShopSubscription($seller);
        }

        $root = $this->makeProduct($this->shopOf($sellerA), 'گوشی سامسونگ A55', ['price' => 900000]);
        $this->makeProduct($this->shopOf($sellerC), 'A55 نسخه ۱۲۸', ['price' => 880000, 'canonical_product_id' => $root->id]);

        $component = Livewire::test(ProductShow::class, [
            'instagram' => 'cat000134',
            'slug' => $root->slug,
        ]);

        $offers = $component->instance()->offers;

        $this->assertCount(2, $offers, 'هر عضوِ گروه یک پیشنهاد (بدون ویژگی انتخابی)');
        $this->assertSame(880000, $offers->first()['variant']?->finalPrice() ?? $offers->first()['product']->price, 'ارزان‌ترین فروشنده اول (قاعدهٔ کمترین قیمت)');
        $this->assertSame($this->shopOf($sellerC)->id, $offers->first()['product']->shop_id, 'پیشنهاد پیش‌فرض = فروشندهٔ ارزان‌تر');
    }

    /* ───────────── صفحهٔ کامل کاتالوگ داخل پوستهٔ فروشنده (v0.79.0) ───────────── */

    public function test_catalog_route_renders_inside_the_seller_shell(): void
    {
        $seller = $this->makeSeller('000140', 'فروشگاه پوسته');
        $other = $this->makeSeller('000141', 'فروشگاه دیگر');
        $this->makeProduct($this->shopOf($other), 'گوشی سامسونگ A55');

        Livewire::withoutLazyLoading();

        $this->actingAs($seller, 'seller')
            ->get(route('seller.catalog'))
            ->assertOk()
            // پوستهٔ اپ فروشنده رندر شده باشد — بدون #[Layout] لایوتِ
            // پیشفرضِ Livewire («layouts::app») می‌افتد که در این پروژه
            // وجود ندارد و روی هاست با «View [app] not found» می‌مُرد.
            ->assertSee('data-ip-tabs', false)
            // محتوای واقعی کاتالوگ (نه اسکلتِ Lazy)
            ->assertSee('گوشی سامسونگ A55', false)
            ->assertSee('کاتالوگ محصولات');
    }

    public function test_shop_page_catalog_card_describes_the_join_flow(): void
    {
        $seller = $this->makeSeller('000142', 'فروشگاه کارت');

        Livewire::withoutLazyLoading();

        $this->actingAs($seller, 'seller')
            ->get(route('seller.shop'))
            ->assertOk()
            ->assertSee('کاتالوگ محصولات')
            // توضیحِ جدیدِ کارت (v0.79.0) — روان‌تر از نسخهٔ اولیه
            ->assertSee('محصول تکراری ساخته نشود', false);
    }
}
