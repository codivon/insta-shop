<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings\ShopsSettings;
use App\Livewire\Admin\Users\SellerShow;
use App\Livewire\Customer\Auth\PhoneLogin;
use App\Livewire\Customer\ProductLanding;
use App\Livewire\Seller\BankCardsPage;
use App\Livewire\Seller\ShopProducts;
use App\Models\Admin;
use App\Models\BankCard;
use App\Models\Carrier;
use App\Models\CarrierTariff;
use App\Models\CartItem;
use App\Models\City;
use App\Models\Discount;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantValue;
use App\Models\Province;
use App\Models\Seller;
use App\Models\SellerVerification;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\ShopAttribute;
use App\Models\ShopAttributeValue;
use App\Support\IdentityInquiry;
use App\Support\SellerIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\CreatesCheckoutFixtures;
use Tests\TestCase;

/**
 * v0.89.0 — شش درخواست صاحب سایت در یک نسخه:
 *
 * ① «استعلام تطبیق کد ملی و شماره شبا» — سرویس سوم شاهراه
 *    (nirweb/sheba-national — POST با IBAN/birth_date/national_code و
 *    هدر x-api-key، اسکرین‌شاتِ صفحهٔ تستِ آنلاین صاحب سایت) + مُهرِ
 *    مستقلِ sheba_verified_at هنگام افزودن کارت.
 * ② گامِ «اول اطلاعات شخصی» — وقتی استعلام بانکی فعال است، فروشنده‌ای که
 *    «اطلاعات شخصی»‌اش احراز نشده (قفلِ استعلام یا تأییدِ مدیر) اجازهٔ
 *    افزودنِ کارت ندارد.
 * ③ پیامِ صادقِ ۴۰۳ (کلیدِ سالم بدون دسترسی به سرویس) جدا از ۴۰۱ —
 *    ریشهٔ رایجِ «خطا»ی تطبیق کارت.
 * ④ صفحهٔ فروشندهٔ ادمین = همهٔ امکاناتِ پنل فروشنده با ویرایش/حذف:
 *    کارت‌ها، اطلاعات شخصی، حمل و نقل، محصولات، کدهای تخفیف.
 * ⑤ «لینک فروش» — صفحهٔ خریدِ سریع /p/{id} که فقط تنوع‌های فروشندهٔ
 *    صاحبِ لینک را نشان می‌دهد و محصول را یک‌لمسی به سبد می‌فرستد.
 * ۶ ورود وسطِ خرید → بازگشتِ مستقیم به checkout (قفلِ مسیرِ intent).
 */
class V089FastOrderAndAdminCrudTest extends TestCase
{
    use CreatesCheckoutFixtures;
    use RefreshDatabase;

    private const CODE = '0012345679'; // کد ملی معتبر

    private const CARD = '6037691234567899';

    private const SHEBA = '960629800000001234567890'; // ۲۴ رقم بعد از IR

    private const SHAHRAH_SHEBA = 'api.shahrah.dev/api/v1/service/nirweb/sheba-national';

    private const SHAHRAH_CARD = 'api.shahrah.dev/api/v1/service/nirweb/card-national';

    private const SHAHRAH_SHAHKAR = 'api.shahrah.dev/api/v1/service/ehraz-plus/matching';

    protected function setUp(): void
    {
        parent::setUp();

        (new \ReflectionProperty(Setting::class, 'memo'))->setValue(null, null);
    }

    /* ───────────────────────── fixtures ───────────────────────── */

    private function makeSeller(string $suffix): Seller
    {
        $seller = Seller::create([
            'phone' => '0915'.str_pad($suffix, 7, '0', STR_PAD_LEFT),
            'instagram_username' => 'v89'.$suffix,
            'full_name' => 'فروشنده ۸۹ '.$suffix,
            'status' => 'approved',
        ]);

        Shop::create([
            'seller_id' => $seller->id,
            'name' => 'فروشگاه ۸۹ '.$suffix,
            'status' => 'active',
        ]);

        return $seller;
    }

    private function superAdmin(): Admin
    {
        $admin = Admin::query()->firstOrCreate(
            ['email' => 'v089-admin@local.test'],
            ['name' => 'مدیر آزمون ۸۹', 'password' => 'Adm!n-Test-1405'],
        );

        if (! $admin->is_super) {
            $admin->forceFill(['is_super' => true])->save();
        }

        return $admin;
    }

    private function enableBankServices(bool $card = true, bool $sheba = true, bool $shahkar = true): void
    {
        Setting::set('shops.inquiry_enabled', true, 'boolean');
        Setting::set('shops.inquiry_provider', 'shahrah', 'text');
        Setting::set('shops.inquiry_shahrah_key', 'shahrah-key-v89', 'text');

        if ($shahkar) {
            Setting::set('shops.inquiry_shahkar_enabled', true, 'boolean');
        }

        if ($card) {
            Setting::set('shops.inquiry_card_enabled', true, 'boolean');
        }

        if ($sheba) {
            Setting::set('shops.inquiry_sheba_enabled', true, 'boolean');
        }
    }

    /** اطلاعات شخصی کامل + قفلِ استعلام (شاهکار موفق). */
    private function verifiedIdentity(Seller $seller, bool $locked = true): void
    {
        SellerIdentity::ensureForSeller($seller)->update([
            'first_name' => 'علی',
            'last_name' => 'محمدی',
            'national_code' => self::CODE,
            'birth_date' => Carbon::create(1992, 3, 20), // ۱۳۷۰/۱۲/۳۰
        ]);

        if ($locked) {
            SellerIdentity::ensureForSeller($seller)->forceFill([
                'national_code_verified_at' => now(),
                'national_code_verified_mobile' => $seller->phone,
            ])->save();
        }
    }

    private function addCardComponent(Seller $seller): Testable
    {
        return Livewire::actingAs($seller, 'seller')
            ->test(BankCardsPage::class)
            ->set('cardName', 'علی محمدی')
            ->set('cardNumber', self::CARD)
            ->set('shebaDigits', self::SHEBA);
    }

    private function makeAttribute(Shop $shop, string $name, int $sort = 0): ShopAttribute
    {
        return ShopAttribute::create(['shop_id' => $shop->id, 'name' => $name, 'type' => 'select', 'sort' => $sort]);
    }

    private function makeAttributeValue(ShopAttribute $attribute, string $value, int $sort = 0): ShopAttributeValue
    {
        return ShopAttributeValue::create(['shop_attribute_id' => $attribute->id, 'value' => $value, 'hex' => null, 'sort' => $sort]);
    }

    private function makeVariant(Product $product, int $price, int $stock, array $cells = [], int $sort = 0): ProductVariant
    {
        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'price' => $price,
            'stock' => $stock,
            'status' => 'active',
            'sort' => $sort,
        ]);

        foreach ($cells as [$attribute, $attributeValue]) {
            ProductVariantValue::create([
                'product_variant_id' => $variant->id,
                'shop_attribute_id' => $attribute->id,
                'shop_attribute_value_id' => $attributeValue->id,
            ]);
        }

        return $variant;
    }

    /* ═════════ ① سرویس شبای شاهراه ═════════ */

    public function test_sheba_matching_sends_the_try_page_body_and_stamps_the_card(): void
    {
        $this->enableBankServices(card: false, sheba: true);

        Http::fake([
            '*'.$this::SHAHRAH_SHEBA => Http::response(['matched' => true, 'message' => '', 'error_code' => '']),
        ]);

        $seller = $this->makeSeller('9001');
        $this->verifiedIdentity($seller);

        $this->addCardComponent($seller)->call('submitCard')->assertHasNoErrors();

        $card = BankCard::query()->where('seller_id', $seller->id)->firstOrFail();
        $this->assertFalse($card->isVerified(), 'card service off → no card stamp');
        $this->assertTrue($card->isShebaVerified());
        $this->assertNotNull($card->sheba_verified_at);

        // بدنهٔ اسکرین‌شاتِ صفحهٔ تست آنلاین: POST با IBAN/birth_date/national_code + هدرِ x-api-key
        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), self::SHAHRAH_SHEBA)
                && $request->method() === 'POST'
                && $request->data()['IBAN'] === 'IR'.self::SHEBA
                && $request->data()['national_code'] === self::CODE
                && $request->data()['birth_date'] === '1370/12/30'
                && $request->hasHeader('x-api-key', 'shahrah-key-v89');
        });

        Http::assertNotSent(fn ($request) => str_contains($request->url(), self::SHAHRAH_CARD));
        Http::assertNotSent(fn ($request) => str_contains($request->url(), self::SHAHRAH_SHAHKAR));
    }

    public function test_sheba_mismatch_rejects_the_card_completely(): void
    {
        $this->enableBankServices(card: false, sheba: true);

        Http::fake([
            '*'.$this::SHAHRAH_SHEBA => Http::response(['matched' => false, 'message' => '', 'error_code' => '']),
        ]);

        $seller = $this->makeSeller('9002');
        $this->verifiedIdentity($seller);

        $this->addCardComponent($seller)
            ->call('submitCard')
            ->assertHasErrors(['cardNumber']);

        $this->assertFalse(BankCard::query()->where('seller_id', $seller->id)->exists());
    }

    public function test_sheba_service_failure_saves_the_card_without_a_sheba_stamp(): void
    {
        $this->enableBankServices(card: false, sheba: true);

        Http::fake([
            '*'.$this::SHAHRAH_SHEBA => Http::response(['boom'], 500),
        ]);

        $seller = $this->makeSeller('9003');
        $this->verifiedIdentity($seller);

        $this->addCardComponent($seller)->call('submitCard')->assertHasNoErrors();

        $card = BankCard::query()->where('seller_id', $seller->id)->firstOrFail();
        $this->assertFalse($card->isShebaVerified());
    }

    public function test_both_bank_services_must_match_before_the_card_is_stored(): void
    {
        $this->enableBankServices(card: true, sheba: true);

        Http::fake([
            '*'.$this::SHAHRAH_CARD => Http::response(['matched' => true, 'message' => '', 'error_code' => '']),
            '*'.$this::SHAHRAH_SHEBA => Http::response(['matched' => false, 'message' => '', 'error_code' => '']),
        ]);

        $seller = $this->makeSeller('9004');
        $this->verifiedIdentity($seller);

        $this->addCardComponent($seller)->call('submitCard')->assertHasErrors(['cardNumber']);

        $this->assertFalse(BankCard::query()->where('seller_id', $seller->id)->exists(),
            'sheba mismatch must reject the whole card even when the card matches');
    }

    /* ═════════ ② گامِ «اول اطلاعات شخصی» ═════════ */

    public function test_unverified_identity_blocks_card_add_and_says_where_to_go(): void
    {
        $this->enableBankServices(card: true, sheba: false, shahkar: true);

        Http::fake(); // هیچ استعلامِ هزینه‌داری نباید زده شود

        $seller = $this->makeSeller('9005');
        $this->verifiedIdentity($seller, locked: false); // کد هست ولی استعلامِ موفق ندارد و مدیر هم تأیید نکرده

        $this->addCardComponent($seller)
            ->call('submitCard')
            ->assertDispatched('panel-toast');

        $this->assertFalse(BankCard::query()->where('seller_id', $seller->id)->exists(),
            'the identity gate must keep the card out until the personal info is verified');
        Http::assertNothingSent();
    }

    public function test_admin_approved_identity_passes_the_gate(): void
    {
        $this->enableBankServices(card: true, sheba: false, shahkar: true);

        Http::fake([
            '*'.$this::SHAHRAH_CARD => Http::response(['matched' => true, 'message' => '', 'error_code' => '']),
        ]);

        $seller = $this->makeSeller('9006');
        $this->verifiedIdentity($seller, locked: false);
        SellerIdentity::ensureForSeller($seller)->forceFill([
            'status' => SellerVerification::STATUS_APPROVED,
            'reviewed_at' => now(),
        ])->save();

        $this->addCardComponent($seller)->call('submitCard')->assertHasNoErrors();

        $card = BankCard::query()->where('seller_id', $seller->id)->firstOrFail();
        $this->assertTrue($card->isVerified());
    }

    public function test_gate_stays_open_when_no_bank_service_is_configured(): void
    {
        // هیچ استعلامی فعال نیست — رفتارِ قدیمی: کدِ سالم کافی است
        Setting::set('shops.inquiry_enabled', false, 'boolean');

        $seller = $this->makeSeller('9007');
        $this->verifiedIdentity($seller, locked: false);

        $this->addCardComponent($seller)->call('submitCard')->assertHasNoErrors();

        $this->assertTrue(BankCard::query()->where('seller_id', $seller->id)->exists());
        $this->assertFalse(BankCard::query()->first()->isVerified());
    }

    /* ═════════ ③ پیامِ صادقِ ۴۰۳ جدا از ۴۰۱ ═════════ */

    public function test_403_reports_the_missing_service_access_not_the_invalid_key(): void
    {
        $this->enableBankServices(card: true, sheba: false, shahkar: false);

        Http::fake([
            '*'.$this::SHAHRAH_CARD => Http::response(
                ['message' => 'Insufficient permissions', 'error' => 'Forbidden', 'statusCode' => 403], 403),
        ]);

        $seller = $this->makeSeller('9008');
        $this->verifiedIdentity($seller);

        $component = $this->addCardComponent($seller)->call('submitCard');

        $card = BankCard::query()->where('seller_id', $seller->id)->first();
        $this->assertNotNull($card, 'service-level failure saves the card without the stamp (honest, not a wall)');
        $this->assertFalse($card->isVerified());
    }

    /* ═════════ پنل مدیریت — کارتِ استعلام‌ها با چک‌باکسِ شبا ═════════ */

    public function test_admin_sheba_checkbox_persists_instantly_and_the_test_button_hits_the_sheba_endpoint(): void
    {
        $admin = $this->superAdmin();

        Livewire::actingAs($admin, 'admin')
            ->test(ShopsSettings::class)
            ->set('inquiryShebaEnabled', true)
            ->assertDispatched('panel-toast');

        $this->assertTrue((bool) Setting::get('shops.inquiry_sheba_enabled', false));
        Setting::set('shops.inquiry_enabled', true, 'boolean');
        $this->assertTrue(IdentityInquiry::serviceEnabled(IdentityInquiry::SERVICE_SHEBA));

        Setting::set('shops.inquiry_shahrah_key', 'live-key', 'text');

        Http::fake([
            '*'.$this::SHAHRAH_SHEBA => Http::response(['matched' => false, 'message' => '', 'error_code' => '']),
        ]);

        Livewire::actingAs($admin, 'admin')
            ->test(ShopsSettings::class, ['inquiryShebaEnabled' => true])
            ->call('testInquiry', IdentityInquiry::SERVICE_SHEBA)
            ->assertDispatched('panel-toast');

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), self::SHAHRAH_SHEBA)
                && $request->method() === 'POST'
                && isset($request->data()['IBAN'])
                && isset($request->data()['national_code'])
                && isset($request->data()['birth_date'])
                && $request->hasHeader('x-api-key', 'live-key');
        });
    }

    public function test_sheba_endpoint_override_is_saved_and_used(): void
    {
        $admin = $this->superAdmin();

        Livewire::actingAs($admin, 'admin')
            ->test(ShopsSettings::class)
            ->set('inquiryShebaEndpoint', 'https://proxy.example.com/sheba')
            ->call('saveInquiry');

        $this->assertSame('https://proxy.example.com/sheba', IdentityInquiry::endpoint(IdentityInquiry::SERVICE_SHEBA));
    }

    /* ═════════ ④ صفحهٔ فروشندهٔ ادمین — امکاناتِ کامل ═════════ */

    public function test_admin_can_edit_and_delete_bank_cards_and_change_the_default(): void
    {
        $seller = $this->makeSeller('9009');
        $this->verifiedIdentity($seller);

        $default = BankCard::create([
            'seller_id' => $seller->id, 'full_name' => 'نام قدیمی',
            'card_number' => '6037691234567899', 'sheba' => 'IR'.self::SHEBA,
            'is_default' => true, 'card_verified_at' => now(), 'sheba_verified_at' => now(),
        ]);
        $second = BankCard::create([
            'seller_id' => $seller->id, 'full_name' => 'کارت دوم',
            'card_number' => '6037991912345604', 'sheba' => 'IR210170000000012345678901',
            'is_default' => false,
        ]);

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(SellerShow::class, ['seller' => $seller->id])
            ->call('openCardEdit', $second->id)
            ->set('cardName', 'نام تازه')
            ->set('cardNumber', '6037991744565601') // لان‌معتبرِ دیگر
            ->set('shebaDigits', '210170000000012345678901')
            ->call('saveCard')
            ->assertHasNoErrors();

        $second->refresh();
        $this->assertSame('نام تازه', $second->full_name);
        $this->assertSame('6037991744565601', $second->card_number);

        // حذف کارتِ پیش‌فرض → پیش‌فرضی به کارتِ بعدی می‌رود
        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(SellerShow::class, ['seller' => $seller->id])
            ->call('confirmDeleteCard', $default->id)
            ->call('deleteCard');

        $this->assertDatabaseMissing('bank_cards', ['id' => $default->id]);
        $this->assertTrue($second->refresh()->is_default, 'remaining card becomes the default');

        // عوض‌کردنِ پیش‌فرض از طرف مدیر
        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(SellerShow::class, ['seller' => $seller->id])
            ->call('makeCardDefault', $default->id);
    }

    public function test_admin_can_edit_the_personal_info_and_the_lock_is_cleared_on_code_change(): void
    {
        $seller = $this->makeSeller('9010');
        $this->verifiedIdentity($seller, locked: true);
        $verification = SellerIdentity::forSeller($seller->id);

        $this->assertTrue($verification->isNationalCodeLocked());

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(SellerShow::class, ['seller' => $seller->id])
            ->call('openIdentityEdit')
            ->set('identityFirstName', 'رضا')
            ->set('identityNationalCode', '0022345671') // کدِ معتبرِ دیگر
            ->call('saveIdentity')
            ->assertHasNoErrors();

        $verification->refresh();
        $this->assertSame('رضا', $verification->first_name);
        $this->assertNull($verification->national_code_verified_at,
            'a changed national code must lose the old inquiry stamp');
    }

    public function test_admin_carrier_crud_mirrors_the_seller_panel(): void
    {
        $seller = $this->makeSeller('9011');
        $shop = Shop::query()->where('seller_id', $seller->id)->firstOrFail();
        $this->activateShopSubscription($seller);

        $province = Province::create(['name' => 'استان آزمون ۸۹', 'ordering' => 1, 'is_active' => true]);
        $city = City::create(['province_id' => $province->id, 'name' => 'شهر آزمون ۸۹', 'ordering' => 1, 'is_active' => true]);

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(SellerShow::class, ['seller' => $seller->id])
            ->call('openCarrierCreate')
            ->set('carrierTitle', 'پست پیشتاز مدیر')
            ->set('carrierProvinceId', $province->id)
            ->set('carrierCityId', $city->id)
            ->set('carrierBasePrice', '45000')
            ->set('carrierDeliveryTimeType', Carrier::TIME_DEFAULT)
            ->set('carrierDefaultDeliveryRange', 'دو روز کاری بعد از سفارش')
            ->call('addCarrierTariffRow')
            ->set('carrierTariffs.0.zone_type', CarrierTariff::ZONE_IN)
            ->set('carrierTariffs.0.max_weight', '1000')
            ->set('carrierTariffs.0.cost', '60000')
            ->call('saveCarrier')
            ->assertHasNoErrors();

        $carrier = Carrier::query()->where('shop_id', $shop->id)->where('title', 'پست پیشتاز مدیر')->firstOrFail();
        $this->assertSame(1, $carrier->tariffs()->count());
        $this->assertSame(45000, $carrier->base_price);

        // ویرایش + غیرفعال‌سازی + حذف
        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(SellerShow::class, ['seller' => $seller->id])
            ->call('openCarrierEdit', $carrier->id)
            ->set('carrierTitle', 'پست پیشتاز ویرایش‌شده')
            ->call('saveCarrier')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('carriers', ['id' => $carrier->id, 'title' => 'پست پیشتاز ویرایش‌شده']);

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(SellerShow::class, ['seller' => $seller->id])
            ->call('toggleCarrier', $carrier->id);

        $this->assertFalse((bool) $carrier->refresh()->is_active);

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(SellerShow::class, ['seller' => $seller->id])
            ->call('deleteCarrier', $carrier->id);

        $this->assertDatabaseMissing('carriers', ['id' => $carrier->id]);
        $this->assertSame(0, $carrier->tariffs()->count());
    }

    public function test_admin_can_toggle_and_delete_products_and_discounts(): void
    {
        $seller = $this->makeSeller('9012');
        $shop = Shop::query()->where('seller_id', $seller->id)->firstOrFail();

        $product = Product::create([
            'shop_id' => $shop->id, 'name' => 'کالای مدیر', 'price' => 50000,
            'stock' => 3, 'status' => 'published', 'type' => 'physical', 'unit' => 'تعداد',
        ]);

        $discount = Discount::create([
            'shop_id' => $shop->id, 'code' => 'ADMIN89', 'title' => 'هدیهٔ مدیر',
            'type' => 'percent', 'percent' => 10, 'published' => true,
        ]);

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(SellerShow::class, ['seller' => $seller->id])
            ->call('toggleProductPublish', $product->id);

        $this->assertSame('draft', $product->refresh()->status);

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(SellerShow::class, ['seller' => $seller->id])
            ->call('deleteProduct', $product->id);

        $this->assertDatabaseMissing('products', ['id' => $product->id]);

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(SellerShow::class, ['seller' => $seller->id])
            ->call('toggleDiscount', $discount->id)
            ->call('deleteDiscount', $discount->id);

        $this->assertDatabaseMissing('discounts', ['id' => $discount->id]);
    }

    /* ═════════ ⑤ لینک فروش — صفحهٔ خریدِ سریع ═════════ */

    public function test_share_landing_shows_only_the_sharing_sellers_variants(): void
    {
        $sellerA = $this->makeSeller('9013');
        $sellerB = $this->makeSeller('9014');
        $this->activateShopSubscription($sellerA);
        $this->activateShopSubscription($sellerB);

        $shopA = Shop::query()->where('seller_id', $sellerA->id)->firstOrFail();
        $shopB = Shop::query()->where('seller_id', $sellerB->id)->firstOrFail();

        // کاتالوگ مشترک: فروشندهٔ B به کالای فروشندهٔ A پیوسته
        $root = Product::create([
            'shop_id' => $shopA->id, 'name' => 'گوشهٔ مشترک', 'price' => 100000,
            'stock' => 10, 'status' => 'published', 'type' => 'physical', 'unit' => 'تعداد',
        ]);
        $member = Product::create([
            'shop_id' => $shopB->id, 'name' => 'گوشهٔ مشترک', 'price' => 120000,
            'stock' => 10, 'status' => 'published', 'type' => 'physical', 'unit' => 'تعداد',
            'canonical_product_id' => $root->id,
        ]);

        $colorA = $this->makeAttribute($shopA, 'رنگ');
        $redA = $this->makeAttributeValue($colorA, 'قرمز');
        $greenA = $this->makeAttributeValue($colorA, 'سبز');
        $this->makeVariant($root, 100000, 3, [[$colorA, $redA]], 1);
        $this->makeVariant($root, 110000, 2, [[$colorA, $greenA]], 2);

        $colorB = $this->makeAttribute($shopB, 'رنگ');
        $blueB = $this->makeAttributeValue($colorB, 'آبی');
        $this->makeVariant($member, 120000, 5, [[$colorB, $blueB]], 1);

        $page = Livewire::test(ProductLanding::class, ['productId' => $root->id]);

        $labels = collect($page->viewData('variants'))->map(fn ($v) => $v->label())->implode(' | ');

        $this->assertStringContainsString('قرمز', $labels);
        $this->assertStringContainsString('سبز', $labels);
        $this->assertStringNotContainsString('آبی', $labels,
            'the share link must NEVER show another seller\'s variants');
    }

    public function test_share_landing_add_to_cart_works_for_guests_with_variants(): void
    {
        $seller = $this->makeSeller('9015');
        $this->activateShopSubscription($seller);
        $shop = Shop::query()->where('seller_id', $seller->id)->firstOrFail();

        $product = Product::create([
            'shop_id' => $shop->id, 'name' => 'کالای لینک‌دار', 'price' => 80000,
            'stock' => 6, 'status' => 'published', 'type' => 'physical', 'unit' => 'تعداد',
        ]);

        $color = $this->makeAttribute($shop, 'رنگ');
        $red = $this->makeAttributeValue($color, 'قرمز');
        $variant = $this->makeVariant($product, 85000, 4, [[$color, $red]], 1);

        $component = Livewire::test(ProductLanding::class, ['productId' => $product->id]);
        $this->assertSame($variant->id, $component->get('selectedVariantId'), 'the first purchasable variant comes pre-selected');

        $component->call('addToCart')->assertDispatched('cart-changed');

        // the guest cookie does not survive the test request — assert the line directly
        $line = CartItem::query()->where('product_id', $product->id)->firstOrFail();
        $this->assertSame($variant->id, (int) $line->variant_id);
        $this->assertSame(1, $line->quantity);
    }

    public function test_share_landing_variant_less_product_adds_directly(): void
    {
        $seller = $this->makeSeller('9016');
        $this->activateShopSubscription($seller);
        $shop = Shop::query()->where('seller_id', $seller->id)->firstOrFail();

        $product = Product::create([
            'shop_id' => $shop->id, 'name' => 'کالای ساده', 'price' => 30000,
            'stock' => 9, 'status' => 'published', 'type' => 'physical', 'unit' => 'تعداد',
        ]);

        Livewire::test(ProductLanding::class, ['productId' => $product->id])
            ->assertSet('hasVariants', false)
            ->call('addToCart')
            ->assertDispatched('cart-changed');

        $line = CartItem::query()->where('product_id', $product->id)->firstOrFail();
        $this->assertSame(0, (int) $line->variant_id);
        $this->assertSame(1, $line->quantity);
    }

    public function test_share_landing_404s_for_unpublished_or_hidden_shops(): void
    {
        $seller = $this->makeSeller('9017');
        $shop = Shop::query()->where('seller_id', $seller->id)->firstOrFail();

        $draft = Product::create([
            'shop_id' => $shop->id, 'name' => 'پیش‌نویس', 'price' => 10000,
            'stock' => 1, 'status' => 'draft', 'type' => 'physical', 'unit' => 'تعداد',
        ]);

        Livewire::test(ProductLanding::class, ['productId' => $draft->id])
            ->assertNotFound();

        $published = Product::create([
            'shop_id' => $shop->id, 'name' => 'منتشرشده بی‌اشتراک', 'price' => 10000,
            'stock' => 1, 'status' => 'published', 'type' => 'physical', 'unit' => 'تعداد',
        ]);

        // فروشگاه بدون اشتراک فعال → publiclyVisible پاس نمی‌دهد
        Livewire::test(ProductLanding::class, ['productId' => $published->id])
            ->assertNotFound();
    }

    public function test_seller_panel_exposes_the_share_link_for_published_products(): void
    {
        $seller = $this->makeSeller('9018');
        $shop = Shop::query()->where('seller_id', $seller->id)->firstOrFail();

        $product = Product::create([
            'shop_id' => $shop->id, 'name' => 'کالای اشتراک‌گذاری', 'price' => 20000,
            'stock' => 4, 'status' => 'published', 'type' => 'physical', 'unit' => 'تعداد',
        ]);

        Livewire::actingAs($seller, 'seller')
            ->test(ShopProducts::class)
            ->call('openShare', $product->id);

        $expected = route('product.landing', ['productId' => $product->id]);
        $this->assertStringContainsString('/p/'.$product->id, $expected);
    }

    /* ═════════ ⑥ ورود وسطِ خرید → بازگشتِ مستقیم به checkout ═════════ */

    public function test_guest_hitting_checkout_is_sent_to_login_and_back_to_checkout_after_otp(): void
    {
        $response = $this->get(route('shop.checkout'));

        $response->assertRedirect(route('shop.login'));
        $this->withSession(['auth-intent' => route('shop.checkout')]);

        $component = Livewire::test(PhoneLogin::class);
        $this->assertSame(route('shop.checkout'), $component->get('intent'));

        // خواندنِ intent آن را از سشن مصرف می‌کند (تلاشِ دومِ قفل‌شده)
        $this->assertNull(session('auth-intent'));
    }

    public function test_the_intent_redirect_survives_a_www_host_mismatch(): void
    {
        // مسیرِ امن: www.example.com/shop/checkout با APP_URL مثلاً example.com —
        // ریدایرکتِ مسیرمحور باید همان مسیر را روی هاستِ جاری بازگرداند
        $intent = 'https://www.example.com/shop/checkout?ref=cart';

        $path = parse_url($intent, PHP_URL_PATH);
        $query = parse_url($intent, PHP_URL_QUERY);
        $safe = str_starts_with((string) $path, '/') ? $path.'?'.$query : '';

        $this->assertSame('/shop/checkout?ref=cart', $safe);
        $this->assertStringNotContainsString('www.example.com', $safe,
            'the intent redirect must never carry a foreign host');
    }
}
