<?php

namespace Tests\Feature;

use App\Livewire\Admin\ProductsIndex;
use App\Livewire\Customer\ProductShow;
use App\Livewire\Seller\ProductForm;
use App\Livewire\Seller\ShopProducts;
use App\Models\Admin;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLazyLoading\SupportLazyLoading;
use Livewire\Livewire;
use ReflectionProperty;
use Tests\CreatesCheckoutFixtures;
use Tests\TestCase;

/**
 * مالکیتِ کاتالوگ مشترک (v0.82.0) — سه درخواست صاحب سایت:
 *
 * ① «فقط کسی که محصول را اضافه کرده باید بتونه محصول را ویرایش کنه و
 *    بقیه فروشنده‌ها فقط بتونند تنوعی که اضافه کردن را ویرایش کنند؛ اگر
 *    اون محصول حذف شده و به فروشنده اول رسید اون موقع بتونه ویرایش کنه.»
 *    → ویرایشِ عضوِ کاتالوگ قفل است (فقط وضعیت انتشار + تنوع‌ها)؛ حذفِ
 *    ریشه با عضو، مالکیت را به اولین فروشندهٔ پیوسته منتقل می‌کند.
 * ② «فیلد وزن در قسمتی که تنوع اضافه میشه نباید باشه» → فرمِ عضوِ
 *    کاتالوگ هیچ فیلد اطلاعاتِ محصول (از جمله وزن) ندارد؛ پیوستن به
 *    کالای ریشهٔ بدون وزن هم بسته نمی‌شود (وزن فیلدِ فرمِ سازنده است).
 * ③ «مشخصاتِ خودِ فروشنده + امتیاز در مودال فروشندگان» → کارتِ هر
 *    فروشنده ویژگی‌های تنوعِ خودش را نشان می‌دهد و افزودن به سبدِ همان
 *    فروشنده از خودِ مودال انجام می‌شود.
 */
class SharedCatalogOwnershipTest extends TestCase
{
    use CreatesCheckoutFixtures;
    use RefreshDatabase;

    /** Original disableWhileTesting value — restored in tearDown. */
    private $lazyWasDisabled;

    protected function setUp(): void
    {
        parent::setUp();

        // ProductForm/ShopProducts are #[Lazy] ROOT components — without this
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
            'phone' => '0913'.$suffix,
            'instagram_username' => 'own'.$suffix,
            'full_name' => 'فروشنده مالکیت '.$suffix,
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
            'specifications' => $attrs['specifications'] ?? null,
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

    /* ───────── ① ویرایشِ عضوِ کاتالوگ: فقط تنوع‌های خودش ───────── */

    public function test_member_edit_page_hides_all_product_info_fields(): void
    {
        StorageAliasWarmup::warm();

        $sellerA = $this->makeSeller('000201', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000202', 'فروشگاه ب');

        $root = $this->makeProduct($this->shopOf($sellerA), 'گوشی سامسونگ A55', [
            'description' => 'توضیح فروشندهٔ اصلی',
            'weight_grams' => 250,
        ]);
        $member = $this->makeProduct($this->shopOf($sellerB), 'گوشی سامسونگ A55', [
            'canonical_product_id' => $root->id,
            'variants' => [[95000, 2]],
        ]);

        $component = Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')
            ->test(ProductForm::class, ['product' => $member]);

        $html = (string) $component->html();

        // تبِ اطلاعات و همهٔ فیلدهای سطحِ محصول (عنوان/توضیحات/وزن/تصاویر) قفل است
        $this->assertStringNotContainsString('pf-weight', $html, 'فیلد وزن نباید در فرمِ فروشِ عضوِ کاتالوگ باشد');
        $this->assertStringNotContainsString('pf-name', $html);
        $this->assertStringNotContainsString('pf-desc', $html);
        $this->assertStringNotContainsString('pf-slug', $html);
        $this->assertStringContainsString('فروش شما از این کالا', $html);
        $this->assertStringContainsString('کالای کاتالوگ', $html, 'کارتِ مرجعِ ریشه باید دیده شود');
        // تبِ قیمت و تنوع‌ها و وضعیت انتشار باز است
        $this->assertStringContainsString('تنوع‌های محصول', $html);
        $this->assertStringContainsString('وضعیت انتشار', $html);
    }

    public function test_member_save_only_touches_status_and_own_variants(): void
    {
        StorageAliasWarmup::warm();

        $sellerA = $this->makeSeller('000203', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000204', 'فروشگاه ب');

        $shopA = $this->shopOf($sellerA);
        $root = $this->makeProduct($shopA, 'گوشی سامسونگ A55', [
            'description' => 'توضیح اصلی',
            'weight_grams' => 250,
            'variants' => [[100000, 5]],
        ]);
        $member = $this->makeProduct($this->shopOf($sellerB), 'گوشی A55 فروشگاه ب', [
            'canonical_product_id' => $root->id,
            'description' => 'توضیح عضو',
            'weight_grams' => 300,
            'variants' => [[95000, 2]],
        ]);

        Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')
            ->test(ProductForm::class, ['product' => $member])
            // تلاشِ عمدی برای عوض‌کردن اطلاعاتِ کالا از کلاینتِ دست‌کاری‌شده
            ->set('name', 'نام هک‌شده')
            ->set('description', 'توضیح هک‌شده')
            ->set('weight', '999')
            ->set('status', Product::STATUS_PUBLISHED)
            ->set('variants.0.price', '88000')
            ->set('variants.0.stock', '7')
            ->call('save');

        $member->refresh();
        $root->refresh();

        // اطلاعاتِ سطحِ محصولِ عضو دست‌نخورده — و ریشه هم هرگز لمس نشده
        $this->assertSame('گوشی A55 فروشگاه ب', $member->name, 'عنوانِ عضو نباید از فرمِ قفل عوض شود');
        $this->assertSame('توضیح عضو', $member->description);
        $this->assertSame(300, $member->weight_grams, 'وزنِ عضو نباید از فرمِ قفل عوض شود');
        $this->assertSame('گوشی سامسونگ A55', $root->name, 'کالای فروشندهٔ اصلی نباید تغییر کند');
        $this->assertSame('توضیح اصلی', $root->description);
        $this->assertSame(250, $root->weight_grams);
        $this->assertSame($root->id, $member->canonical_product_id);

        // وضعیت انتشار و تنوع‌های خودش به‌روز شده
        $this->assertSame(Product::STATUS_PUBLISHED, $member->status);
        $variant = $member->variants()->sole();
        $this->assertSame(88000, $variant->price);
        $this->assertSame(7, $variant->stock);
    }

    public function test_member_offer_of_another_shop_is_a_404(): void
    {
        StorageAliasWarmup::warm();

        $sellerA = $this->makeSeller('000205', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000206', 'فروشگاه ب');
        $sellerC = $this->makeSeller('000207', 'فروشگاه ج');

        $root = $this->makeProduct($this->shopOf($sellerA), 'گوشی سامسونگ A55');
        $member = $this->makeProduct($this->shopOf($sellerB), 'A55 فروشگاه ب', ['canonical_product_id' => $root->id]);

        $this->actingAs($sellerC, 'seller')
            ->get(route('seller.products.edit', $member))
            ->assertStatus(404);
    }

    /* ───────── ① حذفِ ریشه: انتقال مالکیت به اولین فروشندهٔ پیوسته ───────── */

    public function test_root_delete_transfers_ownership_to_the_first_member(): void
    {
        StorageAliasWarmup::warm();

        $sellerA = $this->makeSeller('000208', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000209', 'فروشگاه ب');
        $sellerC = $this->makeSeller('000210', 'فروشگاه ج');

        $root = $this->makeProduct($this->shopOf($sellerA), 'گوشی سامسونگ A55', ['variants' => [[100000, 5]]]);

        // اولین عضو (قدیمی‌تر) و عضو دوم — ترتیب created_at مبنای انتقال است
        $firstMember = $this->makeProduct($this->shopOf($sellerB), 'A55 فروشگاه ب', [
            'canonical_product_id' => $root->id,
            'variants' => [[90000, 3]],
        ]);
        $secondMember = $this->makeProduct($this->shopOf($sellerC), 'A55 فروشگاه ج', [
            'canonical_product_id' => $root->id,
            'variants' => [[91000, 1]],
        ]);

        Product::query()->whereKey($firstMember->id)->update(['created_at' => now()->subDay()]);
        Product::query()->whereKey($secondMember->id)->update(['created_at' => now()]);
        $root->refresh();

        Livewire::withoutLazyLoading()->actingAs($sellerA, 'seller')
            ->test(ShopProducts::class)
            ->call('removeProduct', $root->id);

        $this->assertDatabaseMissing('products', ['id' => $root->id]);
        $this->assertNull($firstMember->fresh()->canonical_product_id, 'اولین فروشندهٔ پیوسته حالا مالک/ریشهٔ کالاست');
        $this->assertSame($firstMember->id, $secondMember->fresh()->canonical_product_id, 'بقیهٔ اعضا به ریشهٔ جدید تا می‌خورند');
        $this->assertSame(3, $firstMember->variants()->first()->stock, 'تنوع‌های فروشندهٔ پیوسته سالم مانده‌اند');

        // بعد از انتقال، فروشندهٔ اول ویرایشِ کامل کالا را دارد (فرم باز می‌شود)
        $html = (string) Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')
            ->test(ProductForm::class, ['product' => $firstMember->fresh()])
            ->html();

        $this->assertStringContainsString('pf-weight', $html, 'مالکِ جدیدِ کالا فرمِ کامل (با وزن) می‌بیند');
        $this->assertStringContainsString('pf-name', $html);
    }

    public function test_root_delete_without_members_just_deletes(): void
    {
        StorageAliasWarmup::warm();

        $sellerA = $this->makeSeller('000211', 'فروشگاه الف');
        $root = $this->makeProduct($this->shopOf($sellerA), 'کالای تنها');

        Livewire::withoutLazyLoading()->actingAs($sellerA, 'seller')
            ->test(ShopProducts::class)
            ->call('removeProduct', $root->id);

        $this->assertDatabaseMissing('products', ['id' => $root->id]);
    }

    public function test_member_delete_only_removes_their_own_offer(): void
    {
        StorageAliasWarmup::warm();

        $sellerA = $this->makeSeller('000212', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000213', 'فروشگاه ب');

        $root = $this->makeProduct($this->shopOf($sellerA), 'گوشی سامسونگ A55');
        $member = $this->makeProduct($this->shopOf($sellerB), 'A55 فروشگاه ب', ['canonical_product_id' => $root->id]);

        Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')
            ->test(ShopProducts::class)
            ->call('removeProduct', $member->id);

        $this->assertDatabaseMissing('products', ['id' => $member->id]);
        // حذفِ فروشِ عضو نباید به ریشه آسیب بزند
        $this->assertDatabaseHas('products', ['id' => $root->id]);
    }

    public function test_admin_delete_also_transfers_ownership(): void
    {
        StorageAliasWarmup::warm();

        $admin = Admin::create(['name' => 'ادمین مالکیت', 'email' => 'ownership-admin@local.test', 'password' => 'Adm!n-Test-1405']);
        $admin->forceFill(['is_super' => true])->save();

        $sellerA = $this->makeSeller('000214', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000215', 'فروشگاه ب');

        $root = $this->makeProduct($this->shopOf($sellerA), 'گوشی سامسونگ A55');
        $member = $this->makeProduct($this->shopOf($sellerB), 'A55 فروشگاه ب', ['canonical_product_id' => $root->id]);

        Livewire::withoutLazyLoading()->actingAs($admin, 'admin')
            ->test(ProductsIndex::class)
            ->call('deleteProduct', $root->id);

        $this->assertDatabaseMissing('products', ['id' => $root->id]);
        $this->assertNull($member->fresh()->canonical_product_id);
    }

    /* ───────── ② فیلد وزن مالِ فرمِ سازندهٔ کالا است ───────── */

    public function test_joining_a_root_without_weight_still_works(): void
    {
        StorageAliasWarmup::warm();

        $sellerA = $this->makeSeller('000216', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000217', 'فروشگاه ب');

        $shopB = $this->shopOf($sellerB);
        $category = Category::create(['name' => 'موبایل', 'sort' => 1]);
        $root = $this->makeProduct($this->shopOf($sellerA), 'گوشی سامسونگ A55', [
            'category_id' => $category->id,
            'weight_grams' => null, // کالای قدیمی/سیدشده بدون وزن
            'variants' => [[100000, 5]],
        ]);

        Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')
            ->test(ProductForm::class, ['join' => $root])
            ->set('variants.0.price', '90000')
            ->set('variants.0.stock', '4')
            ->call('save')
            ->assertHasNoErrors();

        $joined = Product::query()->where('shop_id', $shopB->id)->sole();

        $this->assertSame($root->id, $joined->canonical_product_id);
        $this->assertSame(90000, $joined->variants()->sole()->price);
    }

    public function test_owner_edit_still_requires_weight_for_physical_goods(): void
    {
        StorageAliasWarmup::warm();

        $sellerA = $this->makeSeller('000218', 'فروشگاه الف');
        $root = $this->makeProduct($this->shopOf($sellerA), 'گوشی سامسونگ A55', ['weight_grams' => 250, 'variants' => [[100000, 5]]]);

        Livewire::withoutLazyLoading()->actingAs($sellerA, 'seller')
            ->test(ProductForm::class, ['product' => $root])
            ->set('weight', '')
            ->call('save')
            ->assertHasErrors(['weight']);

        $this->assertSame(250, $root->fresh()->weight_grams);
    }

    /* ───────── ③ مودال فروشندگان + افزودن به سبدِ همان فروشنده ───────── */

    public function test_sellers_modal_add_to_cart_uses_that_sellers_line(): void
    {
        StorageAliasWarmup::warm();

        $sellerA = $this->makeSeller('000219', 'مغازه پنج');
        $sellerB = $this->makeSeller('000220', 'مغازه شش');

        foreach ([$sellerA, $sellerB] as $seller) {
            $this->activateShopSubscription($seller);
        }

        $root = $this->makeProduct($this->shopOf($sellerA), 'گوشی سامسونگ A55', [
            'variants' => [[100000, 5]],
        ]);
        $member = $this->makeProduct($this->shopOf($sellerB), 'A55 فروشگاه ب', [
            'canonical_product_id' => $root->id,
            'variants' => [[92000, 4]],
        ]);

        $memberVariant = $member->variants()->sole();

        $component = Livewire::test(ProductShow::class, [
            'instagram' => 'own000219',
            'slug' => $root->slug,
        ]);

        $offers = $component->instance()->offers;
        $this->assertCount(2, $offers, 'دو فروشنده روی صفحهٔ ریشه');

        $html = (string) $component->html();
        $this->assertStringContainsString('فروشنده دیگر', $html, 'دکمهٔ «N فروشنده دیگر»');
        $this->assertStringContainsString('فروشندگان این کالا', $html, 'مودالِ فروشندگان');
        $this->assertStringContainsString('مغازه شش', $html, 'کارتِ فروشندهٔ دیگر داخل مودال');

        // افزودن از کارتِ فروشندهٔ دیگر → خطِ سبدِ همان فروشنده
        $component->call('addToCart', $memberVariant->id);

        $this->assertDatabaseHas('cart_items', [
            'product_id' => $member->id,
            'variant_id' => $memberVariant->id,
            'quantity' => 1,
        ]);

        // پیشنهادِ فعال هم روی همان فروشنده می‌نشیند
        $this->assertSame($memberVariant->id, $component->instance()->selectedOffer['variant']?->id);
    }

    public function test_sellers_modal_adds_from_each_seller_card(): void
    {
        StorageAliasWarmup::warm();

        $sellerA = $this->makeSeller('000221', 'مغازه هفت');
        $sellerB = $this->makeSeller('000222', 'مغازه هشت');

        foreach ([$sellerA, $sellerB] as $seller) {
            $this->activateShopSubscription($seller);
        }

        $root = $this->makeProduct($this->shopOf($sellerA), 'گوشی سامسونگ A55', ['variants' => [[100000, 5]]]);
        $member = $this->makeProduct($this->shopOf($sellerB), 'A55 فروشگاه ب', [
            'canonical_product_id' => $root->id,
            'variants' => [[92000, 4]],
        ]);

        $component = Livewire::test(ProductShow::class, [
            'instagram' => 'own000221',
            'slug' => $root->slug,
        ]);

        $rootVariant = $root->variants()->sole();
        $memberVariant = $member->variants()->sole();

        $component->call('addToCart', $rootVariant->id)->call('addToCart', $memberVariant->id);

        $lines = CartItem::query()->orderBy('id')->get();
        $this->assertCount(2, $lines, 'دو خطِ سبد از دو فروشندهٔ همین کالا');
        $this->assertSame($root->id, $lines->first()->product_id);
        $this->assertSame($member->id, $lines->last()->product_id);
    }
}

/**
 * Helper shim — the project's test suite keeps Storage fakes per test;
 * nothing special is needed here, this alias just documents intent.
 */
class StorageAliasWarmup
{
    public static function warm(): void
    {
        Storage::fake('public');
    }
}
