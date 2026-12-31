<?php

namespace Tests\Feature;

use App\Livewire\Admin\ProductForm;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\ProductVariantValue;
use App\Models\Seller;
use App\Models\Shop;
use App\Models\ShopAttribute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLazyLoading\SupportLazyLoading;
use Livewire\Livewire;
use ReflectionProperty;
use Tests\TestCase;

/**
 * پنل مدیریت — «فروشگاه‌های این محصول» (v0.79.0).
 *
 * در تب «قیمت و تنوع‌ها» فرم محصولِ ادمین، به‌صورت اختیاری تعیین می‌شود
 * کالا برای کدام فروشگاه‌ها هم باشد: مودال با جست‌وجو + انتخاب چندگانه.
 * برای هر فروشگاهِ تازه‌انتخاب‌شده یک «عضو کاتالوگ» (canonical_product_id
 * → ریشه) ساخته می‌شود که عنوان/دسته/وضعیت/تصاویر/تنوع‌ها از همین کالا
 * کپی می‌شوند و ویژگی‌های per-shop با «عنوانِ ویژگی + برچسبِ مقدار»
 * نگاشت می‌شوند. ذخیره‌های بعدی هرگز کپیِ تکراری نمی‌سازند و هیچ ردیفِ
 * ساخته‌شده‌ای را پاک نمی‌کنند (سبد/سفارش هرگز نمی‌شکنند).
 */
class AdminProductShopAssignmentTest extends TestCase
{
    use RefreshDatabase;

    /** Original disableWhileTesting value — restored in tearDown. */
    private $lazyWasDisabled;

    protected function setUp(): void
    {
        parent::setUp();

        // ProductForm is a #[Lazy] ROOT component — without this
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

    private function admin(): Admin
    {
        $admin = Admin::create(['name' => 'مدیر آزمون', 'email' => 'shop-assign@local.test', 'password' => 'Adm!n-Test-1405']);
        $admin->forceFill(['is_super' => true])->save();

        return $admin;
    }

    private function shopWithSeller(string $suffix, string $shopName): Shop
    {
        $seller = Seller::create([
            'phone' => '0912'.$suffix,
            'instagram_username' => 'assign'.$suffix,
            'full_name' => 'فروشنده آزمون '.$suffix,
            'status' => 'approved',
            'commission_type' => 'percent',
            'commission_value' => 10,
        ]);

        return Shop::create([
            'seller_id' => $seller->id,
            'name' => $shopName,
            'status' => 'active',
        ]);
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

    /**
     * کالای فیزیکی با دو تنوع رنگی (مشکی/سفید) روی ویژگیِ «رنگ»ی که
     * هوکِ ساختِ فروشگاه برای هر فروشگاه می‌کارد (نگاشتِ per-shop را
     * به‌صورت واقعی می‌آزماید).
     */
    private function colorProduct(Shop $shop, array $attrs = []): Product
    {
        $product = Product::create([
            'shop_id' => $shop->id,
            'category_id' => $attrs['category_id'] ?? null,
            'name' => $attrs['name'] ?? 'گوشی سامسونگ A55',
            'description' => 'توضیح کامل کالا',
            'price' => 900000,
            'stock' => 6,
            'status' => $attrs['status'] ?? Product::STATUS_PUBLISHED,
            'type' => Product::TYPE_PHYSICAL,
            'weight_grams' => 120,
            'unit' => 'تعداد',
        ]);

        // ویژگی «رنگ» را صریح می‌سازیم — seedDefaultsFor در طول یک فرایند
        // phpunit memo static دارد و با RefreshDatabase ممکن است فروشگاه‌های
        // همین آزمون بدونِ ویژگیِ پیشفرض بمانند؛ این‌طوری قطعی می‌شود.
        $color = ShopAttribute::query()->firstOrCreate(
            ['shop_id' => $shop->id, 'name' => 'رنگ'],
            ['type' => 'color', 'sort' => 0],
        );
        $black = $color->values()->where('value', 'مشکی')->first()
            ?? $color->values()->create(['value' => 'مشکی', 'color_hex' => '#111827', 'sort' => 0]);
        $white = $color->values()->where('value', 'سفید')->first()
            ?? $color->values()->create(['value' => 'سفید', 'color_hex' => '#F8FAFC', 'sort' => 1]);

        $first = ProductVariant::query()->create([
            'product_id' => $product->id, 'price' => 900000, 'stock' => 4, 'status' => 'active', 'sort' => 0,
        ]);
        ProductVariantValue::query()->create([
            'product_variant_id' => $first->id, 'shop_attribute_id' => $color->id, 'shop_attribute_value_id' => $black->id,
        ]);

        $second = ProductVariant::query()->create([
            'product_id' => $product->id, 'price' => 950000, 'stock' => 2, 'status' => 'active', 'sort' => 1,
        ]);
        ProductVariantValue::query()->create([
            'product_variant_id' => $second->id, 'shop_attribute_id' => $color->id, 'shop_attribute_value_id' => $white->id,
        ]);

        return $product;
    }

    /* ───────────────────────── آزمون‌ها ───────────────────────── */

    public function test_edit_save_with_new_shops_replicates_product_photos_variants_and_attribute_map(): void
    {
        Storage::fake('public');

        $admin = $this->admin();
        $shopA = $this->shopWithSeller('000151', 'فروشگاه الف');
        $shopB = $this->shopWithSeller('000152', 'فروشگاه ب');
        $shopC = $this->shopWithSeller('000153', 'فروشگاه ج');
        $category = Category::create(['name' => 'موبایل', 'sort' => 1]);

        $product = $this->colorProduct($shopA, ['category_id' => $category->id]);
        $this->addImage($product, "products/{$product->id}/src.jpg");

        Livewire::actingAs($admin, 'admin')
            ->test(ProductForm::class, ['product' => $product])
            ->assertSet('assignedShopIds', [$shopA->id])
            ->set('assignShopIds', [$shopB->id, $shopC->id])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.products'));

        foreach ([$shopB, $shopC] as $targetShop) {
            $copy = Product::query()->where('shop_id', $targetShop->id)->sole();

            $this->assertSame($product->id, $copy->canonical_product_id, 'کپی باید عضوِ کاتالوگِ همین کالا باشد');
            $this->assertSame($product->name, $copy->name);
            $this->assertSame($category->id, $copy->category_id);
            $this->assertSame(Product::STATUS_PUBLISHED, $copy->status, 'وضعیتِ کالا از مبدأ می‌آید');
            $this->assertSame(900000, $copy->price, 'قیمتِ همگام‌شده با ارزان‌ترین تنوع');
            $this->assertSame(6, $copy->stock, 'موجودیِ همگام‌شده = Σ تنوع‌ها');

            $variants = $copy->variants()->orderBy('sort')->get();
            $this->assertCount(2, $variants);
            $this->assertSame(900000, $variants[0]->price);
            $this->assertSame(4, $variants[0]->stock);
            $this->assertSame(950000, $variants[1]->price);

            // نگاشتِ ویژگی per-shop: «رنگ»ی از فروشگاهِ مقصد، نه از مبدأ
            $blackPick = $variants[0]->values()->sole();
            $this->assertSame('رنگ', $blackPick->attribute->name);
            $this->assertSame($targetShop->id, $blackPick->attribute->shop_id);
            $this->assertSame('مشکی', $blackPick->value?->value);

            $whitePick = $variants[1]->values()->sole();
            $this->assertSame($targetShop->id, $whitePick->attribute->shop_id);
            $this->assertSame('سفید', $whitePick->value?->value);

            // تصاویر کپی شده‌اند (فایل واقعی روی دیسکِ فروشگاهِ مقصد)
            $image = $copy->images()->sole();
            $this->assertSame("products/{$copy->id}/src.jpg", $image->path);
            Storage::disk('public')->assertExists($image->path);
        }

        // کالای مبدأ دست‌نخورده
        $this->assertSame(1, $product->images()->count());
        $this->assertNull($product->fresh()->canonical_product_id);
        $this->assertSame(1, Product::query()->where('shop_id', $shopA->id)->count());
    }

    public function test_resaving_ignores_already_assigned_shops_and_never_duplicates(): void
    {
        Storage::fake('public');

        $admin = $this->admin();
        $shopA = $this->shopWithSeller('000161', 'فروشگاه الف');
        $shopB = $this->shopWithSeller('000162', 'فروشگاه ب');
        $category = Category::create(['name' => 'موبایل', 'sort' => 1]);

        $product = $this->colorProduct($shopA, ['category_id' => $category->id]);

        // ذخیرهٔ اول: فروشگاهِ ب پیوست
        Livewire::actingAs($admin, 'admin')
            ->test(ProductForm::class, ['product' => $product])
            ->set('assignShopIds', [$shopB->id])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(1, Product::query()->where('shop_id', $shopB->id)->count());

        // ذخیرهٔ دوم: ادمینِ «ب» را دوباره می‌فرستد (UI قفلش می‌کند؛
        // سرورسم هم باید بدونِ ساختنِ کپیِ تکراری بی‌صدا رد شود)
        Livewire::actingAs($admin, 'admin')
            ->test(ProductForm::class, ['product' => $product])
            ->assertSet('assignedShopIds', [$shopA->id, $shopB->id])
            ->set('assignShopIds', [$shopA->id, $shopB->id])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(1, Product::query()->where('shop_id', $shopB->id)->count(), 'کپیِ تکراری ساخته نشد');
        $this->assertSame(1, Product::query()->where('shop_id', $shopA->id)->count());
    }

    public function test_editing_a_member_prefills_the_whole_catalog_group(): void
    {
        $admin = $this->admin();
        $shopA = $this->shopWithSeller('000171', 'فروشگاه الف');
        $shopB = $this->shopWithSeller('000172', 'فروشگاه ب');
        $shopC = $this->shopWithSeller('000173', 'فروشگاه ج');
        $category = Category::create(['name' => 'موبایل', 'sort' => 1]);

        $root = $this->colorProduct($shopA, ['category_id' => $category->id]);
        $member = Product::create([
            'shop_id' => $shopB->id,
            'category_id' => $category->id,
            'name' => 'A55 نسخه فروشگاه ب',
            'price' => 880000,
            'stock' => 3,
            'status' => Product::STATUS_PUBLISHED,
            'type' => Product::TYPE_PHYSICAL,
            'weight_grams' => 120,
            'canonical_product_id' => $root->id,
        ]);

        Livewire::actingAs($admin, 'admin')
            ->test(ProductForm::class, ['product' => $member])
            ->assertSet('assignedShopIds', [$shopA->id, $shopB->id])
            // عضو بدونِ تنوع است → ردیفِ placeholderِ فرم را پر می‌کنیم
            ->set('variants.0.price', '120000')
            ->set('variants.0.stock', '2')
            // فروشگاهِ ج هنوز در گروه نیست → کپیِ تازه می‌سازد
            ->set('assignShopIds', [$shopC->id])
            ->call('save')
            ->assertHasNoErrors();

        $copy = Product::query()->where('shop_id', $shopC->id)->sole();
        $this->assertSame($root->id, $copy->canonical_product_id, 'پیوندِ عضوِ تازه همیشه به «ریشه» است نه عضوِ در حال ویرایش');
        $this->assertSame($member->name, $copy->name, 'عنوان از کالای در حال ویرایش (عضو) می‌آید');
    }

    public function test_create_mode_replicates_to_selected_shops_under_the_new_root(): void
    {
        $admin = $this->admin();
        $shopA = $this->shopWithSeller('000181', 'فروشگاه الف');
        $shopB = $this->shopWithSeller('000182', 'فروشگاه ب');
        $category = Category::create(['name' => 'گیمینگ', 'sort' => 2]);

        Livewire::actingAs($admin, 'admin')
            ->test(ProductForm::class) // بدون ?shop= → اولین فروشگاه (الف)
            ->assertSet('assignedShopIds', [$shopA->id])
            ->set('name', 'هدست بازی سونی')
            ->set('categoryId', $category->id)
            ->set('weight', '300')
            ->set('status', Product::STATUS_PUBLISHED)
            ->set('variants.0.price', '250000')
            ->set('variants.0.stock', '5')
            ->set('assignShopIds', [$shopB->id])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.products'));

        $root = Product::query()->where('shop_id', $shopA->id)->sole();
        $copy = Product::query()->where('shop_id', $shopB->id)->sole();

        $this->assertSame($root->id, $copy->canonical_product_id);
        $this->assertSame($root->name, $copy->name);
        $this->assertSame(Product::STATUS_PUBLISHED, $copy->status);
        $this->assertSame(1, $copy->variants()->count());
        $this->assertSame(250000, $copy->variants()->sole()->price);
        $this->assertSame(5, $copy->variants()->sole()->stock);
    }
}
