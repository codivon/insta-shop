<?php

namespace Tests\Feature;

use App\Livewire\Admin\ProductsIndex;
use App\Livewire\Seller\ProductForm;
use App\Livewire\Seller\ShopProducts;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\Shop;
use App\Support\WeightBackfill;
use Database\Seeders\DemoProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLazyLoading\SupportLazyLoading;
use Livewire\Livewire;
use ReflectionProperty;
use Tests\TestCase;

/**
 * v0.82.0 — سه گزارش صاحب سایت:
 *
 * ① «یک تنوع اضافه کردم ولی خودکار یک تنوع خالی هم ایجاد کرد و به خاطر
 *    همین ارور قیمت و … می‌دهد» — ردیف جای‌نگه‌دارِ خالیِ mount با مودال
 *    «افزودن تنوع جدید» دو ردیف می‌ساخت؛ حالا ردیف خالی بازیافت می‌شود و
 *    هر ردیف خالیِ سرگردان موقع ذخیره پُرکِنی می‌شود.
 * ② «اگر کالای ریشه توسط فروشگاه اصلی حذف شود، فروشندگانِ پیوسته چه
 *    می‌شوند؟» — قدیمی‌ترین عضو به‌جای ریشه می‌نشیند و گروه کاتالوگ
 *    نمی‌شکند (انتقال مالکیت به اولین فروشندهٔ پیوسته — تأیید صاحب سایت).
 * ③ «محصولات پیش‌فرض با وزن خالی نصب می‌شوند» — سید همیشه وزن می‌دهد و
 *    مایگریشنِ بک‌فیل وزنِ ردیف‌های قدیمی را پُر می‌کند.
 */
class VariantPlaceholderAndHandoverTest extends TestCase
{
    use RefreshDatabase;

    /** Original disableWhileTesting value — restored in tearDown. */
    private $lazyWasDisabled;

    protected function setUp(): void
    {
        parent::setUp();

        // ProductForm/ShopProducts are #[Lazy] components — without this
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
            'instagram_username' => 'hand'.$suffix,
            'full_name' => 'فروشنده آزمون '.$suffix,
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
            'price' => $attrs['price'] ?? 100000,
            'stock' => $attrs['stock'] ?? 5,
            'status' => $attrs['status'] ?? Product::STATUS_PUBLISHED,
            'type' => $attrs['type'] ?? Product::TYPE_PHYSICAL,
            'weight_grams' => array_key_exists('weight_grams', $attrs) ? $attrs['weight_grams'] : 120,
            'unit' => 'تعداد',
            'canonical_product_id' => $attrs['canonical_product_id'] ?? null,
        ]);

        // خط زمانی مشخص برای «قدیمی‌ترین عضو» — همان الگوی fixtureهای دیگر پروژه
        if ($attrs['created_at'] ?? null) {
            DB::table('products')->where('id', $product->id)->update(['created_at' => $attrs['created_at']]);
            $product->refresh();
        }

        return $product;
    }

    private function admin(): Admin
    {
        $admin = Admin::create(['name' => 'مدیر آزمون', 'email' => 'handover@local.test', 'password' => 'Adm!n-Test-1405']);
        $admin->forceFill(['is_super' => true])->save();

        return $admin;
    }

    /* ═══════════ ① تنوعِ خالیِ خودکار ═══════════ */

    /** «افزودن تنوع جدید» باید ردیفِ خالیِ mount را بازیافت کند — نه ردیف دوم بسازد. */
    public function test_add_variant_modal_reuses_the_empty_placeholder_row(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000201', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000202', 'فروشگاه ب');

        $root = $this->makeProduct($this->shopOf($sellerA), 'گوشی سامسونگ A55', ['price' => 900000]);

        $component = Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')
            ->test(ProductForm::class, ['join' => $root]);

        // mount یک ردیف جای‌نگه‌دار خالی ساخته است
        $this->assertSame(1, $this->realRows($component));

        $component->call('openVariantModal', null)
            ->assertSet('variantModalIndex', 0);

        // ردیف خالی به پیش‌نویس مودال تبدیل شد — ردیف دومی اضافه نشد
        $this->assertCount(1, $component->instance()->variants);

        $component->call('closeVariantModal');

        // بستن مودال، پیش‌نویس تأییدنشده را دور می‌ریزد — بدون ردیف زائد
        $this->assertSame(0, $this->realRows($component));
        $this->assertCount(0, $component->instance()->variants);
    }

    /** سناریوی دقیق صاحب سایت: یک تنوع با مودال → ذخیره → دقیقاً یک تنوع. */
    public function test_adding_one_variant_via_modal_saves_exactly_one_variant(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000203', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000204', 'فروشگاه ب');
        $shopB = $this->shopOf($sellerB);

        $category = Category::create(['name' => 'موبایل آزمون', 'sort' => 1]);
        $root = $this->makeProduct($this->shopOf($sellerA), 'گوشی سامسونگ A55', [
            'category_id' => $category->id,
            'price' => 900000,
            'weight_grams' => 250,
        ]);

        Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')
            ->test(ProductForm::class, ['join' => $root])
            ->call('openVariantModal', null)
            ->set('variants.0.price', '120000')
            ->set('variants.0.stock', '7')
            ->call('confirmVariantModal')
            ->call('save');

        $joined = Product::query()->where('shop_id', $shopB->id)->sole();
        $variants = $joined->variants()->get();

        $this->assertCount(1, $variants, 'باید فقط تنوعِ فروشنده ذخیره شود — بدون تنوعِ خالیِ خودکار');
        $this->assertSame(120000, (int) $variants[0]->price);
        $this->assertSame(7, (int) $variants[0]->stock);
    }

    /** حالت قدیمیِ خراب (یک ردیف خالی + یک ردیف واقعی) دیگر ذخیره را نمی‌بُرد. */
    public function test_stale_empty_placeholder_is_pruned_on_save(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000205', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000206', 'فروشگاه ب');
        $shopB = $this->shopOf($sellerB);

        $category = Category::create(['name' => 'موبایل آزمون ۲', 'sort' => 1]);
        $root = $this->makeProduct($this->shopOf($sellerA), 'گوشی سامسونگ A55', [
            'category_id' => $category->id,
            'price' => 900000,
            'weight_grams' => 250,
        ]);

        // شبیه‌سازیِ دقیقِ وضعیتِ گزارش‌شده: addVariant ردیف خالی دومی می‌سازد
        // (حالتِ قبل از فیکس) و فروشنده روی ردیف اول تنوعِ واقعی ثبت می‌کند
        Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')
            ->test(ProductForm::class, ['join' => $root])
            ->call('addVariant')
            ->call('openVariantModal', null)
            ->set('variants.0.price', '150000')
            ->set('variants.0.stock', '3')
            ->call('confirmVariantModal')
            ->call('save');

        $joined = Product::query()->where('shop_id', $shopB->id)->sole();
        $variants = $joined->variants()->get();

        $this->assertCount(1, $variants, 'ردیف خالی باید موقع ذخیره پُرکِنی شود');
        $this->assertSame(150000, (int) $variants[0]->price);
        $this->assertSame(3, (int) $variants[0]->stock);
    }

    /**
     * v0.83.0 — خواستهٔ صاحب سایت: «فیلد وزن رو اضافه کردی در قسمتی که تنوع
     * اضافه میشه، حذفش کن». جعبهٔ وزنِ حالت join حذف شد؛ پیوستن به کالای
     * ریشهٔ بی‌وزن هم بسته نمی‌شود (وزن مالِ فرمِ سازندهٔ کالا است).
     */
    public function test_join_form_has_no_weight_field_and_weightless_roots_still_join(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000207', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000208', 'فروشگاه ب');

        $category = Category::create(['name' => 'موبایل', 'sort' => 1]);
        $heavy = $this->makeProduct($this->shopOf($sellerA), 'کالای وزن‌دار', ['category_id' => $category->id, 'weight_grams' => 900]);
        $weightless = $this->makeProduct($this->shopOf($sellerA), 'کالای بی‌وزن', ['category_id' => $category->id, 'weight_grams' => null]);

        Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')
            ->test(ProductForm::class, ['join' => $heavy])
            ->assertDontSee('وزن کالا')
            ->assertDontSee('pf-join-weight', false);

        Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')
            ->test(ProductForm::class, ['join' => $weightless])
            ->assertDontSee('وزن کالا')
            ->assertSet('weight', '', 'وزنِ خالیِ ریشه نباید پیوستن را ببندد');

        $shopB = $this->shopOf($sellerB);

        Livewire::withoutLazyLoading()->actingAs($sellerB, 'seller')
            ->test(ProductForm::class, ['join' => $weightless])
            ->set('variants.0.price', '50000')
            ->set('variants.0.stock', '2')
            ->call('save')
            ->assertHasNoErrors();

        $joined = Product::query()->where('shop_id', $shopB->id)->sole();

        $this->assertSame($weightless->id, $joined->canonical_product_id);
    }

    private function realRows($component): int
    {
        $variants = $component->instance()->variants;

        return count(array_filter($variants, fn (array $row) => ! ($row['_draft'] ?? false)));
    }

    /* ═══════════ ② انتقال گروه کاتالوگ بعد از حذف ریشه ═══════════ */

    /** حذف ریشه توسط فروشگاه اصلی → قدیمی‌ترین عضو ریشه می‌شود، بقیه به او گره می‌خورند. */
    public function test_deleting_root_hands_group_to_the_first_joining_seller(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000209', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000210', 'فروشگاه ب');
        $sellerC = $this->makeSeller('000211', 'فروشگاه ج');
        $sellerD = $this->makeSeller('000212', 'فروشگاه د');

        $root = $this->makeProduct($this->shopOf($sellerA), 'گوشی اصلی', ['price' => 900000]);
        $memberB = $this->makeProduct($this->shopOf($sellerB), 'عضو قدیمی ب', [
            'price' => 880000,
            'canonical_product_id' => $root->id,
            'created_at' => now()->subDays(5),
        ]);
        $memberC = $this->makeProduct($this->shopOf($sellerC), 'عضو جدیدتر ج', [
            'price' => 870000,
            'canonical_product_id' => $root->id,
            'created_at' => now()->subDays(1),
        ]);
        $memberD = $this->makeProduct($this->shopOf($sellerD), 'عضو تازه د', [
            'price' => 860000,
            'canonical_product_id' => $root->id,
            'created_at' => now(),
        ]);

        ProductVariant::query()->create(['product_id' => $root->id, 'price' => 900000, 'stock' => 4, 'status' => 'active', 'sort' => 0]);
        ProductVariant::query()->create(['product_id' => $memberB->id, 'price' => 880000, 'stock' => 2, 'status' => 'active', 'sort' => 0]);

        Livewire::withoutLazyLoading()->actingAs($sellerA, 'seller')
            ->test(ShopProducts::class)
            ->call('removeProduct', $root->id);

        $this->assertNull(Product::query()->find($root->id), 'ریشه حذف شده است');
        $this->assertNull($memberB->fresh()->canonical_product_id, 'قدیمی‌ترین عضو ریشهٔ جدید شد');
        $this->assertSame($memberB->id, $memberC->fresh()->canonical_product_id, 'عضو جدیدتر به جانشین گره خورد');
        $this->assertSame($memberB->id, $memberD->fresh()->canonical_product_id, 'عضو تازه هم به جانشین گره خورد');

        // تنوع‌های اعضا دست‌نخورده ماندند؛ تنوع‌های ریشه با خودِ ریشه رفت
        $this->assertSame(1, $memberB->variants()->count());
        $this->assertSame(0, $memberC->variants()->count());
        $this->assertDatabaseMissing('products', ['id' => $root->id]);
    }

    /** حذف کالای بی‌عضو همان حذفِ معمولی قبل است. */
    public function test_deleting_root_without_members_is_a_plain_delete(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000213', 'فروشگاه الف');
        $lonely = $this->makeProduct($this->shopOf($sellerA), 'کالای تنها', ['price' => 500000]);

        Livewire::withoutLazyLoading()->actingAs($sellerA, 'seller')
            ->test(ShopProducts::class)
            ->call('removeProduct', $lonely->id);

        $this->assertNull(Product::query()->find($lonely->id));
    }

    /** پنل مدیریت هم با همان قاعده حذف می‌کند — گروه می‌ماند. */
    public function test_admin_delete_also_hands_over_the_group(): void
    {
        Storage::fake('public');

        $sellerA = $this->makeSeller('000214', 'فروشگاه الف');
        $sellerB = $this->makeSeller('000215', 'فروشگاه ب');
        $sellerC = $this->makeSeller('000216', 'فروشگاه ج');

        $root = $this->makeProduct($this->shopOf($sellerA), 'ریشه پنل مدیریت', ['price' => 700000]);
        $memberB = $this->makeProduct($this->shopOf($sellerB), 'عضو قدیمی', [
            'canonical_product_id' => $root->id,
            'created_at' => now()->subDays(3),
        ]);
        $memberC = $this->makeProduct($this->shopOf($sellerC), 'عضو جدید', [
            'canonical_product_id' => $root->id,
            'created_at' => now(),
        ]);

        Livewire::actingAs($this->admin(), 'admin')
            ->test(ProductsIndex::class)
            ->call('deleteProduct', $root->id);

        $this->assertNull(Product::query()->find($root->id));
        $this->assertNull($memberB->fresh()->canonical_product_id);
        $this->assertSame($memberB->id, $memberC->fresh()->canonical_product_id);
    }

    /* ═══════════ ③ وزنِ خالی ممنوع ═══════════ */

    /** دادهٔ سید هرگز محصولِ بی‌وزن نمی‌سازد (تضمینِ کد). */
    public function test_demo_seed_data_always_ships_weights(): void
    {
        $groups = require database_path('seeders/data/demo-products.php');
        $checked = 0;

        foreach ($groups as $group) {
            foreach ($group['products'] as $row) {
                $this->assertGreaterThan(0, (int) ($row['weight_grams'] ?? 0), 'ردیف سید بی‌وزن است: '.$row['slug']);

                $checked++;
            }
        }

        $this->assertSame(43, $checked);

        $profiles = (new \ReflectionClass(DemoProductSeeder::class))->getConstant('ROOT_PROFILES');

        $this->assertNotEmpty($profiles);

        foreach ($profiles as $root => $profile) {
            $this->assertArrayHasKey('weight', $profile, 'پروفایل دسته «'.$root.'» بازهٔ وزن ندارد');
            $this->assertGreaterThan(0, $profile['weight'][0]);
            $this->assertGreaterThan($profile['weight'][0], $profile['weight'][1]);
        }
    }

    /** بک‌فیل وزن: همهٔ کالاهای فیزیکی بی‌وزن وزن می‌گیرند، دانلودی دست‌نخورده می‌ماند. */
    public function test_weight_backfill_fills_every_physical_product(): void
    {
        $root = Category::create(['name' => 'کالای دیجیتال', 'sort' => 1]);
        $child = Category::create(['name' => 'گوشی موبایل', 'sort' => 1, 'parent_id' => $root->id]);
        $mysteryRoot = Category::create(['name' => 'دستهٔ ناشناخته', 'sort' => 99]);
        $mystery = Category::create(['name' => 'زیر‌دستهٔ ناشناخته', 'sort' => 99, 'parent_id' => $mysteryRoot->id]);

        $known = $this->makeProduct($this->shopOf($this->makeSeller('000217', 'الف')), 'بی‌وزنِ شناخته', [
            'category_id' => $child->id, 'weight_grams' => null,
        ]);
        $zero = $this->makeProduct($this->shopOf($this->makeSeller('000218', 'ب')), 'وزن صفرِ ناشناخته', [
            'category_id' => $mystery->id, 'weight_grams' => 0,
        ]);
        $noCategory = $this->makeProduct($this->shopOf($this->makeSeller('000219', 'ج')), 'بی‌دسته', [
            'weight_grams' => null,
        ]);
        $digital = $this->makeProduct($this->shopOf($this->makeSeller('000220', 'د')), 'فایل دانلودی', [
            'type' => Product::TYPE_DOWNLOADABLE, 'weight_grams' => null,
        ]);

        $fixed = WeightBackfill::run();

        $this->assertSame(3, $fixed, 'فقط ۳ کالای فیزیکی وزن می‌گیرند');
        $this->assertSame(320, (int) $known->fresh()->weight_grams, 'زیر‌دستهٔ شناخته: گوشی موبایل = ۳۲۰ گرم');
        $this->assertSame(500, (int) $zero->fresh()->weight_grams, 'دستهٔ ناشناخته: پیش‌فرض ۵۰۰ گرم');
        $this->assertSame(500, (int) $noCategory->fresh()->weight_grams, 'بی‌دسته: پیش‌فرض ۵۰۰ گرم');
        $this->assertNull($digital->fresh()->weight_grams, 'کالای دانلودی اصلاً دست نمی‌خورد');
    }
}
