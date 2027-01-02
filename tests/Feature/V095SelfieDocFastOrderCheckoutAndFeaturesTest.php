<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings\ShopsSettings;
use App\Livewire\Customer\ProductLanding;
use App\Livewire\Seller\IdentityPage;
use App\Models\Admin;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Setting;
use App\Models\Shop;
use App\Support\SellerIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreatesCheckoutFixtures;
use Tests\TestCase;

/**
 * v0.95.0 — چهار درخواست صاحب سایت:
 *
 * ① «قسمت نمایش محصول میخوام شبیه تصویری که فرستادم بشه، یک دکمه هم بزار
 *    مشاهده محصول، بعد از افزودن به سبد مستقیم بره صفحه checkout» —
 *    کارتِ محصولِ دوستونی + دکمهٔ «مشاهده محصول» + ریدایرکتِ مستقیم به
 *    checkout پس از افزودن موفق به سبد.
 * ② «میخوام یک مورد دیگه به مدارک و مجوزها اضافه کنی و به صورت پیشفرض
 *    در لیست … باشد، و قابلیت نمایش و عدم نمایش و اجباری بودن و نبودن را
 *    دارا باشه» — «عکس سلفی با کارت ملی» به‌عنوان ردیفِ پیش‌فرضِ فهرستِ
 *    مدارک (بدون مایگریشن؛ merge روی settings)، با مودالِ راهنمای
 *    تصویری + متنِ قابل‌ویرایشِ مدیر.
 * ③ «این امکاناتی که اضافه کردیم، میخوام در صفحه امکانات اضافه بشن» —
 *    کاتالوگِ /features.
 * ④ «از سایت های خارجی نباید cdn داشته باشیم» + «مودال نصب را نمایش
 *    نمیدهد» — سنتینلِ همان‌ها در V092PerfRebuildAndOtpScriptTest.
 */
class V095SelfieDocFastOrderCheckoutAndFeaturesTest extends TestCase
{
    use CreatesCheckoutFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new \ReflectionProperty(Setting::class, 'memo'))->setValue(null, null);
    }

    /* ═══════════ ① خرید سریع — ریدایرکتِ مستقیم به checkout ═══════════ */

    public function test_fast_order_add_to_cart_navigates_straight_to_checkout(): void
    {
        $product = $this->makePublishedProduct();

        Livewire::test(ProductLanding::class, ['productId' => $product->id])
            ->call('addToCart')
            ->assertRedirect(route('shop.checkout'));

        $line = CartItem::query()->where('product_id', $product->id)->firstOrFail();
        $this->assertSame(1, (int) $line->quantity);
    }

    public function test_fast_order_page_renders_the_mockup_display_and_view_product_button(): void
    {
        $product = $this->makePublishedProduct();

        $this->get('/p/'.$product->id)
            ->assertOk()
            ->assertSee('مشاهده محصول')
            ->assertSee($product->publicUrl(), false)
            ->assertSee('افزودن مستقیم به سبد');
    }

    public function test_fast_order_page_links_the_full_product_page(): void
    {
        $product = $this->makePublishedProduct();

        $component = Livewire::test(ProductLanding::class, ['productId' => $product->id]);

        // دکمهٔ «مشاهده محصول» همان آدرسِ عمومیِ محصول است
        $this->assertStringContainsString(
            $product->publicUrl(),
            (string) $component->html(),
        );
    }

    /* ═══════════ ② عکس سلفی با کارت ملی ═══════════ */

    public function test_selfie_field_is_a_default_member_of_the_document_list(): void
    {
        // لیستِ خالیِ مدیر — سلفی باید به‌صورتِ پیش‌فرض حاضر باشد
        Setting::set('shops.verification_documents', [], 'json');

        $fields = SellerIdentity::documentFields();

        $selfie = array_values(array_filter($fields, fn ($f) => $f['id'] === SellerIdentity::SELFIE_FIELD_ID));

        $this->assertCount(1, $selfie);
        $this->assertSame(SellerIdentity::SELFIE_FIELD_LABEL, $selfie[0]['label']);
        $this->assertSame('image', $selfie[0]['type']);
        $this->assertTrue($selfie[0]['active']); // «نمایش» پیش‌فرض روشن
        $this->assertFalse($selfie[0]['required']); // فروشندهٔ تأییدشده فقط‌خواندنی است — اجباریِ پیش‌فرض او را گروگان نمی‌گیرد
    }

    public function test_selfie_field_is_not_duplicated_and_respects_the_stored_row(): void
    {
        // اگر مدیر ردیفِ سلفی را ذخیره کرده، merge نباید نسخهٔ دوم بسازد
        Setting::set('shops.verification_documents', [
            ['id' => SellerIdentity::SELFIE_FIELD_ID, 'label' => 'سلفیِ دلخواهِ من', 'type' => 'image', 'required' => true, 'active' => true],
            ['id' => 'f1', 'label' => 'مجوز کسب‌وکار', 'type' => 'image', 'required' => false, 'active' => true],
        ], 'json');

        $selfieRows = array_filter(
            SellerIdentity::documentFields(),
            fn ($f) => $f['id'] === SellerIdentity::SELFIE_FIELD_ID,
        );

        $this->assertCount(1, $selfieRows);
        $this->assertSame('سلفیِ دلخواهِ من', array_values($selfieRows)[0]['label']);
        $this->assertTrue(array_values($selfieRows)[0]['required']);
    }

    public function test_turning_the_selfie_row_off_hides_it_everywhere(): void
    {
        Setting::set('shops.verification_enabled', true, 'boolean');
        Setting::set('shops.verification_documents', [
            ['id' => SellerIdentity::SELFIE_FIELD_ID, 'label' => SellerIdentity::SELFIE_FIELD_LABEL, 'type' => 'image', 'required' => false, 'active' => false],
        ], 'json');

        // فرمِ فروشنده فقط فیلدهای فعال را می‌بیند — سلفیِ خاموش غایب است
        $active = SellerIdentity::documentFields(onlyActive: true);

        $this->assertSame([], array_values(array_filter(
            $active,
            fn ($f) => $f['id'] === SellerIdentity::SELFIE_FIELD_ID,
        )));

        // پنلِ مدیریت همچنان ردیف را می‌بیند (برای روشن‌کردنِ دوباره)
        $adminView = SellerIdentity::documentFields();
        $this->assertCount(1, array_filter($adminView, fn ($f) => $f['id'] === SellerIdentity::SELFIE_FIELD_ID));
    }

    public function test_a_required_selfie_blocks_completeness(): void
    {
        $seller = $this->makeSeller('9501');

        Setting::set('shops.verification_documents', [
            ['id' => SellerIdentity::SELFIE_FIELD_ID, 'label' => SellerIdentity::SELFIE_FIELD_LABEL, 'type' => 'image', 'required' => true, 'active' => true],
        ], 'json');

        $verification = SellerIdentity::ensureForSeller($seller);

        $this->assertContains(SellerIdentity::SELFIE_FIELD_LABEL, SellerIdentity::missingRequired($verification));
        $this->assertFalse(SellerIdentity::isComplete($verification));
    }

    public function test_selfie_guide_text_falls_back_to_the_default_and_honours_the_admin_edit(): void
    {
        // پیش‌فرض: متنِ مالونا-سازی‌شده
        $default = SellerIdentity::selfieGuideText();

        $this->assertStringContainsString('کارت ملی', $default);
        $this->assertStringContainsString('مالونا', $default);
        $this->assertStringContainsString('نام و نام خانوادگی', $default);
        $this->assertStringContainsString('رعایت حجاب اسلامی', $default);
        $this->assertStringNotContainsString('سیزپی', $default); // متنِ سایتِ دیگر نباید بنشیند

        // ویرایشِ مدیر — ذخیره و بازخوانی
        Setting::set(SellerIdentity::SELFIE_GUIDE_SETTING, 'متنِ سفارشیِ مدیر برای سلفی', 'text');
        $this->assertSame('متنِ سفارشیِ مدیر برای سلفی', SellerIdentity::selfieGuideText());

        // خالی‌کردن = برگشت به پیش‌فرض
        Setting::set(SellerIdentity::SELFIE_GUIDE_SETTING, '   ', 'text');
        $this->assertSame($default, SellerIdentity::selfieGuideText());
    }

    public function test_seller_identity_page_shows_the_selfie_field_guide_banner_and_modal(): void
    {
        Setting::set('shops.verification_enabled', true, 'boolean');
        Setting::set('shops.verification_documents', [], 'json'); // سلفیِ پیش‌فرض

        $seller = $this->makeSeller('9502');

        $component = Livewire::actingAs($seller, 'seller')->test(IdentityPage::class);

        // فیلدِ پیش‌فرض + بنرِ راهنما + مودالِ از پایین + تصویرِ راهنما + متنِ پیش‌فرض
        $component->assertSee(SellerIdentity::SELFIE_FIELD_LABEL)
            ->assertSee('راهنمای گرفتن عکس سلفی را حتما بخوانید')
            ->assertSee('open-selfie-guide', false)
            ->assertSee(SellerIdentity::SELFIE_GUIDE_IMAGE, false)
            ->assertSee('selfie-guide-title', false)
            ->assertSee('ضمن مطالعه و تأیید قوانین استفاده از خدمات مالونا');
    }

    public function test_the_deactivated_selfie_row_hides_the_guide_banner(): void
    {
        Setting::set('shops.verification_enabled', true, 'boolean');
        Setting::set('shops.verification_documents', [
            ['id' => SellerIdentity::SELFIE_FIELD_ID, 'label' => SellerIdentity::SELFIE_FIELD_LABEL, 'type' => 'image', 'required' => false, 'active' => false],
        ], 'json');

        $seller = $this->makeSeller('9503');

        Livewire::actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->assertDontSee('راهنمای گرفتن عکس سلفی را حتما بخوانید');
    }

    public function test_the_guide_image_ships_with_the_project(): void
    {
        $this->assertFileExists(public_path('images/guide/selfie-card.jpg'));
    }

    /* ═══════════ ③ پنلِ مدیریت — ردیفِ پیش‌فرض + textboxِ راهنما ═══════════ */

    public function test_admin_settings_shows_the_selfie_row_and_the_guide_textbox(): void
    {
        // کارتِ مدارک وقتی باز است که قابلیت روشن باشد
        Setting::set('shops.verification_enabled', true, 'boolean');

        $this->actingAs($this->superAdmin(), 'admin')
            ->get('/admin/settings?tab=shops')
            ->assertOk()
            ->assertSee(SellerIdentity::SELFIE_FIELD_LABEL)
            ->assertSee('پیش‌فرض', false)
            ->assertSee('راهنمای «عکس سلفی با کارت ملی»')
            ->assertSee('selfieGuideText', false);
    }

    public function test_admin_save_documents_persists_the_guide_text_and_keeps_the_selfie_row(): void
    {
        Setting::set('shops.verification_documents', [], 'json');

        // مدیر حتی اگر ردیفِ سلفی را از لیستِ فرم حذف کند، ذخیره آن را نگه می‌دارد
        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(ShopsSettings::class)
            ->set('selfieGuideText', 'راهنمای ویرایش‌شدهٔ مدیر')
            ->call('saveDocuments')
            ->assertDispatched('panel-toast', type: 'success');

        $this->assertSame('راهنمای ویرایش‌شدهٔ مدیر', SellerIdentity::selfieGuideText());

        $stored = Setting::get('shops.verification_documents');

        $this->assertCount(1, array_filter(
            (array) $stored,
            fn ($row) => ($row['id'] ?? null) === SellerIdentity::SELFIE_FIELD_ID,
        ));
    }

    /* ═══════════ ④ صفحهٔ امکانات ═══════════ */

    public function test_features_page_lists_the_new_v095_capabilities(): void
    {
        $this->get(route('features'))
            ->assertOk()
            ->assertSee('لینک خرید سریع هر محصول')
            ->assertSee('نصب هم‌زمان دو اپ با عنوان‌های جدا')
            ->assertSee('احراز هویت فروشنده با استعلام شاهکار')
            ->assertSee('تطبیق کارت بانکی با استعلام')
            ->assertSee('اعلان‌رسان ربات بله')
            ->assertSee('عکس سلفی با کارت ملی');
    }

    /* ═══════════ fixtures ═══════════ */

    private function makeSeller(string $suffix): Seller
    {
        $seller = Seller::create([
            'phone' => '0915'.$suffix,
            'instagram_username' => 'selfie'.$suffix,
            'full_name' => 'فروشندهٔ آزمون ۹۵',
            'status' => 'approved',
        ]);

        return $seller;
    }

    private function makePublishedProduct(): Product
    {
        $seller = $this->makeSeller('9555');

        $this->activateShopSubscription($seller); // فروشگاهِ بدونِ اشتراک عمومی نیست

        Shop::create(['seller_id' => $seller->id, 'name' => 'فروشگاه ۹۵', 'status' => 'active']);

        return Product::create([
            'shop_id' => Shop::query()->where('seller_id', $seller->id)->firstOrFail()->id,
            'name' => 'کالای آزمون ۹۵',
            'price' => 120000000,
            'stock' => 10,
            'status' => 'published',
            'type' => 'physical',
            'unit' => 'تعداد',
            'description' => 'مشخصات آزمایشی محصول ۹۵',
        ]);
    }

    private function superAdmin(): Admin
    {
        $admin = Admin::query()->firstOrCreate(
            ['email' => 'v095-admin@local.test'],
            ['name' => 'مدیر آزمون ۹۵', 'password' => 'Adm!n-Test-1405'],
        );

        if (! $admin->is_super) {
            $admin->forceFill(['is_super' => true])->save();
        }

        return $admin;
    }
}
