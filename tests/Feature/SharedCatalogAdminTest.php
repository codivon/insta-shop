<?php

namespace Tests\Feature;

use App\Livewire\Admin\SharedCatalogPage;
use App\Models\Admin;
use App\Models\AdminRole;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantValue;
use App\Models\Seller;
use App\Models\Shop;
use App\Models\ShopAttribute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * کنترل «کاتالوگ مشترک» از پنل مدیریت (v0.79.0 — درخواست صاحب سایت:
 * «در پنل مدیریت هم بتوان کنترل کرد این تنوع‌ها را»).
 *
 * پوشش: فهرست گروه‌ها (ریشه + اعضا + تنوع‌های همهٔ فروشندگان)، جست‌وجوی
 * نرمال‌شده با تا شدن عضو به ریشه و پیدا کردن ریشه‌های تک‌افتاده برای
 * ادغام، جداسازی عضو، ادغام ریشهٔ دوم (خودش + اعضایش زیر ریشهٔ مقصد)،
 * فعال/غیرفعال و حذف تنوع با همگام‌سازی جمع‌های محصول، توقف انتشار عضو،
 * و مجوزِ صفحه (ابَرمدیر/نقش‌دار/بدون نقش).
 */
class SharedCatalogAdminTest extends TestCase
{
    use RefreshDatabase;

    /* ───────────────────────── fixtures ───────────────────────── */

    private function makeSeller(string $suffix, string $shopName): Seller
    {
        $seller = Seller::create([
            'phone' => '0913'.$suffix,
            'instagram_username' => 'admc'.$suffix,
            'full_name' => 'فروشنده ادمین‌کاتالوگ '.$suffix,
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
            'name' => $name,
            'price' => $attrs['price'] ?? 100000,
            'stock' => $attrs['stock'] ?? 5,
            'status' => $attrs['status'] ?? Product::STATUS_PUBLISHED,
            'type' => Product::TYPE_PHYSICAL,
            'weight_grams' => 120,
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

    private function superAdmin(): Admin
    {
        $admin = Admin::create(['name' => 'ابَرمدیر آزمون', 'email' => 'cat-super@local.test', 'password' => 'Adm!n-Test-1405']);
        $admin->forceFill(['is_super' => true])->save();

        return $admin;
    }

    private function permittedAdmin(): Admin
    {
        $admin = Admin::create(['name' => 'مدیر نقش‌دار', 'email' => 'cat-role@local.test', 'password' => 'Adm!n-Test-1405']);

        $role = AdminRole::create([
            'name' => 'مدیر کاتالوگ',
            'slug' => 'catalog-manager',
            'permissions' => ['admin.catalog'],
        ]);

        $admin->roles()->attach($role->id);

        return $admin;
    }

    /** کامپوننت صفحه با نشست ادمین — برای call()/viewData(). */
    private function page(array $params = [])
    {
        // reuse-or-create: هر فراخوانی ادمین تازه می‌سازد و ایمیل یکتا است
        $admin = Admin::query()->where('email', 'cat-super@local.test')->first() ?? $this->superAdmin();

        $this->actingAs($admin, 'admin');

        return Livewire::test(SharedCatalogPage::class, $params);
    }

    /* ───────────── فهرست گروه‌ها: ریشه + اعضا + تنوع‌ها ───────────── */

    public function test_page_lists_groups_members_and_all_shops_variants(): void
    {
        $sellerA = $this->makeSeller('000201', 'فروشگاه ریشه');
        $sellerB = $this->makeSeller('000202', 'فروشگاه پیوسته');

        $root = $this->makeProduct($this->shopOf($sellerA), 'گوشی سامسونگ A55', [
            'variants' => [[1200000, 3], [1100000, 4]],
        ]);

        $member = $this->makeProduct($this->shopOf($sellerB), 'A55 گوشی سامسونگ', [
            'canonical_product_id' => $root->id,
            'variants' => [[1300000, 2]],
        ]);

        $this->actingAs($this->superAdmin(), 'admin')
            ->get('/admin/catalog')
            ->assertOk()
            ->assertSee('گوشی سامسونگ A55')
            ->assertSee('فروشگاه ریشه')
            ->assertSee('فروشگاه پیوسته')
            ->assertSee('پیوسته');

        $component = $this->page();
        $cards = $component->viewData('cards');

        $this->assertCount(1, $cards, 'یک گروه باید نمایش داده شود');
        $this->assertSame($root->id, $cards[0]['root']->id);
        $this->assertSame(1, $cards[0]['memberCount']);
        $this->assertSame(2, $cards[0]['products'][0]['variants']->count(), 'تنوع‌های ریشه');
        $this->assertSame(1, $cards[0]['products'][1]['variants']->count(), 'تنوع‌های عضو');
        $this->assertSame($member->id, $cards[0]['products'][1]['product']->id);
    }
    /* ───────── جست‌وجو: تا شدن عضو به ریشه + ریشهٔ تک‌افتاده ───────── */

    public function test_search_folds_member_to_root_and_finds_standalone_roots(): void
    {
        $sellerA = $this->makeSeller('000203', 'فروشگاه آلفا');
        $sellerB = $this->makeSeller('000204', 'فروشگاه بتا');
        $sellerC = $this->makeSeller('000205', 'فروشگاه گاما');

        // گروه: ریشه + عضو با عنوانِ کاملاً متفاوت (همان کالای واقعی)
        $root = $this->makeProduct($this->shopOf($sellerA), 'گوشی سامسونگ A55', [
            'variants' => [[100000, 5]],
        ]);
        $this->makeProduct($this->shopOf($sellerB), 'Samsung Galaxy A55', [
            'canonical_product_id' => $root->id,
            'variants' => [[120000, 3]],
        ]);

        // دو ریشهٔ مستقل هم‌نام (تکراری‌های قبل از v0.78 — بدون عضو)
        $this->makeProduct($this->shopOf($sellerC), 'گوشی سامسونگ A55', ['variants' => [[90000, 1]]]);

        $cards = $this->page(['search' => 'سوني A55'])->viewData('cards');

        $this->assertCount(2, $cards, 'گروهِ ریشه‌دار + ریشهٔ تک‌افتاده باید هر دو بیایند');
        $this->assertContains($root->id, $cards->pluck('root.id'));
    }
    /* ───────────── جداسازی عضو از گروه ───────────── */

    public function test_detach_member_makes_it_independent_root(): void
    {
        $sellerA = $this->makeSeller('000206', 'فروشگاه ریشه');
        $sellerB = $this->makeSeller('000207', 'فروشگاه پیوسته');

        $root = $this->makeProduct($this->shopOf($sellerA), 'کالای ریشه', ['variants' => [[100000, 5]]]);
        $member = $this->makeProduct($this->shopOf($sellerB), 'کالای پیوسته', [
            'canonical_product_id' => $root->id,
            'variants' => [[100000, 5]],
        ]);

        $this->page()->call('detachMember', $member->id);

        $member->refresh();
        $this->assertNull($member->canonical_product_id, 'عضو باید ریشهٔ مستقل شود');
        $this->assertSame(0, $root->members()->count());

        // رد فعالیت‌نگار
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'admin.catalog.detach',
            'subject_id' => $member->id,
        ]);

        // جداسازیِ یک ریشه (که عضو نیست) نباید چیزی را عوض کند
        $this->page()->call('detachMember', $root->id);
        $this->assertNull($root->fresh()->canonical_product_id);
    }
    /* ───────────── ادغام ریشهٔ دیگر (خودش + اعضایش) ───────────── */

    public function test_merge_root_moves_itself_and_its_members_under_target(): void
    {
        $sellerA = $this->makeSeller('000208', 'فروشگاه مقصد');
        $sellerB = $this->makeSeller('000209', 'فروشگاه مبدأ');
        $sellerC = $this->makeSeller('000210', 'فروشگاه عضو مبدأ');

        $target = $this->makeProduct($this->shopOf($sellerA), 'گوشی سامسونگ A55', ['variants' => [[100000, 5]]]);

        $source = $this->makeProduct($this->shopOf($sellerB), 'Samsung A55 128GB', ['variants' => [[100000, 5]]]);
        $sourceMember = $this->makeProduct($this->shopOf($sellerC), 'A55 سامسونگ', [
            'canonical_product_id' => $source->id,
            'variants' => [[100000, 5]],
        ]);

        $this->page()
            ->call('openMergePicker', $target->id)
            ->assertSet('mergeFor', $target->id)
            ->call('mergeRoot', $source->id);

        $this->assertSame($target->id, $source->fresh()->canonical_product_id, 'ریشهٔ مبدأ خودش عضو مقصد می‌شود');
        $this->assertSame($target->id, $sourceMember->fresh()->canonical_product_id, 'اعضای مبدأ به مقصد منتقل می‌شوند');
        $this->assertSame(2, $target->members()->count());

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'admin.catalog.merge',
            'subject_id' => $target->id,
        ]);

        // ادغام روی یک «عضو» نباید کار کند (فقط ریشه‌ها قابل ادغام‌اند)
        Livewire::test(SharedCatalogPage::class)
            ->call('openMergePicker', $target->id)
            ->call('mergeRoot', $sourceMember->id);

        $this->assertSame($target->id, $sourceMember->fresh()->canonical_product_id);
    }

    /* ───────── کنترل تنوع: فعال/غیرفعال + حذف با همگام‌سازی ───────── */

    public function test_variant_toggle_updates_product_aggregates(): void
    {
        $sellerA = $this->makeSeller('000211', 'فروشگاه تنوع');
        $root = $this->makeProduct($this->shopOf($sellerA), 'کالای چندتنوعه', [
            'variants' => [[120000, 3], [50000, 10]],
        ]);
        $root->syncAggregates();
        $this->assertSame(50000, $root->fresh()->price);

        $cheap = $root->variants()->where('price', 50000)->firstOrFail();

        $this->page()->call('toggleVariant', $cheap->id);

        $cheap->refresh();
        $this->assertSame('inactive', $cheap->status);
        $this->assertSame(120000, $root->fresh()->price, 'ارزان‌ترین تنوع فعال باید قیمت محصول شود');
        $this->assertSame(3, $root->fresh()->stock, 'جمع موجودی فقط تنوع‌های فعال');

        // برگرداندن
        $this->page()->call('toggleVariant', $cheap->id);
        $this->assertSame('active', $cheap->fresh()->status);
        $this->assertSame(50000, $root->fresh()->price);
        $this->assertSame(13, $root->fresh()->stock);
    }

    public function test_variant_delete_removes_values_and_updates_aggregates(): void
    {
        $sellerA = $this->makeSeller('000212', 'فروشگاه حذف');
        $shop = $this->shopOf($sellerA);
        $root = $this->makeProduct($shop, 'کالای حذف‌تنوع', [
            'variants' => [[120000, 3], [50000, 10]],
        ]);
        $root->syncAggregates();

        $attribute = ShopAttribute::create(['shop_id' => $shop->id, 'name' => 'رنگ', 'type' => 'text', 'sort' => 0]);
        $cheap = $root->variants()->where('price', 50000)->firstOrFail();

        $value = ProductVariantValue::create([
            'product_variant_id' => $cheap->id,
            'shop_attribute_id' => $attribute->id,
            'value_text' => 'مشکی',
        ]);

        $this->page()->call('deleteVariant', $cheap->id);

        $this->assertDatabaseMissing('product_variants', ['id' => $cheap->id]);
        $this->assertDatabaseMissing('product_variant_values', ['id' => $value->id]);
        $this->assertSame(120000, $root->fresh()->price);
        $this->assertSame(3, $root->fresh()->stock);
    }

    /* ───────── توقف انتشار عضو: از «فروشندگان دیگر» عمومی خارج می‌شود ───────── */

    public function test_member_unpublish_hides_from_public_other_sellers(): void
    {
        $sellerA = $this->makeSeller('000213', 'فروشگاه اصلی');
        $sellerB = $this->makeSeller('000214', 'فروشگاه دوم');

        $root = $this->makeProduct($this->shopOf($sellerA), 'کالای مشترک', ['variants' => [[100000, 5]]]);
        $member = $this->makeProduct($this->shopOf($sellerB), 'کالای مشترک نسخهٔ دوم', [
            'canonical_product_id' => $root->id,
            'variants' => [[100000, 5]],
        ]);

        $this->assertSame(1, $root->publishedMembers()->count());

        $this->page()->call('toggleMemberPublish', $member->id);

        $this->assertSame('draft', $member->fresh()->status);
        $this->assertSame(0, $root->publishedMembers()->count(), 'عضو توقف‌شده از بخش عمومی فروشندگان دیگر حذف می‌شود');

        // ادامهٔ انتشار دوباره
        $this->page()->call('toggleMemberPublish', $member->id);
        $this->assertSame('published', $member->fresh()->status);
        $this->assertSame(1, $root->publishedMembers()->count());
    }

    /* ───────── مجوز صفحه: ابَرمدیر / نقش‌دار / بدون نقش ───────── */

    public function test_page_permission_guard(): void
    {
        // ابَرمدیر: همیشه مجاز
        $this->actingAs($this->superAdmin(), 'admin')->get('/admin/catalog')->assertOk();

        // نقش‌دار با مجوز admin.catalog: مجاز
        $this->actingAs($this->permittedAdmin(), 'admin')->get('/admin/catalog')->assertOk();

        // مدیر بدون مجوز: ۴۰۳ (fail closed)
        $plain = Admin::create(['name' => 'مدیر ساده', 'email' => 'cat-plain@local.test', 'password' => 'Adm!n-Test-1405']);
        $this->actingAs($plain, 'admin')->get('/admin/catalog')->assertForbidden();
    }

    /* ───────── بجِ گروه در فهرست محصولات ادمین ───────── */

    public function test_products_index_shows_group_badges(): void
    {
        $sellerA = $this->makeSeller('000215', 'فروشگاه بج');
        $sellerB = $this->makeSeller('000216', 'فروشگاه بج دوم');

        $root = $this->makeProduct($this->shopOf($sellerA), 'کالای ریشهٔ بج', ['variants' => [[100000, 5]]]);
        $member = $this->makeProduct($this->shopOf($sellerB), 'کالای عضو بج', [
            'canonical_product_id' => $root->id,
            'variants' => [[100000, 5]],
        ]);

        $this->actingAs($this->superAdmin(), 'admin')
            ->get('/admin/products')
            ->assertOk()
            ->assertSee('عضو گروه')
            ->assertSee('ریشهٔ گروه');
    }
}
