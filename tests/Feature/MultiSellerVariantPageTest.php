<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings\GeneralSettings;
use App\Livewire\Customer\ProductShow;
use App\Models\Admin;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantValue;
use App\Models\Seller;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\ShopAttribute;
use App\Models\ShopAttributeValue;
use App\Support\FaNorm;
use App\Support\OfferRules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\CreatesCheckoutFixtures;
use Tests\TestCase;

/**
 * صفحهٔ محصول چندفروشنده‌ای (v0.80.0 — درخواست صاحب سایت).
 *
 * «همیشه کمترین قیمت به‌عنوان پیش‌فرض انتخاب و نمایش داده شود» + شخصی‌سازی:
 * در تنظیمات، قاعدهٔ نمایش انتخاب می‌شود (کمترین قیمت، بیشترین،
 * پرفروش‌ترین، بیشترین/کمترین موجودی، فروشندهٔ منتخب، بیشترین امتیاز).
 * زیر کادر قیمت و بالای توضیحات، همهٔ فروشندگانِ «ترکیبِ انتخاب‌شده»
 * لیست می‌شوند و با یک فروشنده، بخش پنهان می‌شود.
 *
 * پوشش: قواعد ×۷، ادغام ویژگی‌های فروشگاه‌های مختلف با نرمال‌سازی
 * (ی/ک عربی)، سوییچ پیشنهاد با selectOffer، ثبت در سبد از ردیفِ محصولِ
 * پیشنهاد (زنجیرهٔ مالی دست‌نخورده)، پنهان‌شدن بخش تک‌فروشنده، و ذخیرهٔ
 * قاعده در تنظیمات عمومی ادمین.
 */
class MultiSellerVariantPageTest extends TestCase
{
    use CreatesCheckoutFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Setting::$memo (ستاتیک با TTL ۶۰ ثانیه) از RefreshDatabase جان سالم
        // به در می‌برد — بینِ تست‌ها صفرش می‌کنیم وگرنه قاعدهٔ تستِ قبلی
        // می‌چسبد به تستِ بعدی.
        (new \ReflectionProperty(Setting::class, 'memo'))->setValue(null, null);
    }

    /* ───────────────────────── fixtures ───────────────────────── */

    private function makeSeller(string $suffix, string $shopName): Seller
    {
        $seller = Seller::create([
            'phone' => '0914'.$suffix,
            'instagram_username' => 'msp'.$suffix,
            'full_name' => 'فروشنده چندفروشنده '.$suffix,
            'status' => 'approved',
            'commission_type' => 'percent',
            'commission_value' => 10,
        ]);

        Shop::create([
            'seller_id' => $seller->id,
            'name' => $shopName,
            'status' => 'active',
        ]);

        // فروشگاه عمومی‌نمایان = اشتراک فعال (شرط publiclyVisible)
        $this->activateShopSubscription($seller);

        return $seller;
    }

    private function shopOf(Seller $seller): Shop
    {
        return Shop::query()->where('seller_id', $seller->id)->firstOrFail();
    }

    private function makeProduct(Shop $shop, string $name, array $attrs = []): Product
    {
        return Product::create([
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
    }

    /** رنگ/select cell روی یک تنوع: فروشگاه‌های مختلف هرکدام ردیف خودشان را دارند. */
    private function makeAttribute(Shop $shop, string $name, string $type = 'select', int $sort = 0): ShopAttribute
    {
        return ShopAttribute::create(['shop_id' => $shop->id, 'name' => $name, 'type' => $type, 'sort' => $sort]);
    }

    private function makeAttributeValue(ShopAttribute $attribute, string $value, ?string $hex = null, int $sort = 0): ShopAttributeValue
    {
        return ShopAttributeValue::create([
            'shop_attribute_id' => $attribute->id,
            'value' => $value,
            'color_hex' => $hex,
            'sort' => $sort,
        ]);
    }

    /**
     * A variant of the product carrying the given (attribute, value) cells.
     * The ProductVariantValue points at the shop's OWN library row — two
     * sellers' «رنگ مشکی» live in different rows; the page merges them by
     * the NORMALIZED name/label.
     */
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

    private function show(Product $product): Testable
    {
        return Livewire::withoutLazyLoading()->test(ProductShow::class, [
            'instagram' => $product->shop->storefrontHandle(),
            'slug' => $product->slug,
        ]);
    }

    private function setRule(string $rule): void
    {
        Setting::set(OfferRules::SETTING_KEY, $rule);
    }

    private function paidOrder(Product $product, ?ProductVariant $variant, int $quantity): void
    {
        $customer = Customer::create([
            'phone' => '0935'.random_int(1000000, 9999999),
            'full_name' => 'خریدار پرفروش',
            'password' => 'Customer-Test-1405',
        ]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => Order::STATUSES[1], // paid
            'total_amount' => ($variant?->finalPrice() ?? (int) $product->price) * $quantity,
            'items_count' => $quantity,
            'gateway' => 'local',
            'paid_at' => now(),
            'receiver_name' => $customer->full_name,
            'delivery_phone' => $customer->phone,
            'delivery_address' => 'تهران، خیابان تست، پلاک ۱',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'shop_id' => $product->shop_id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'variant_id' => $variant?->id ?? 0,
            'variant_label' => $variant?->label(),
            'unit_price' => $variant?->finalPrice() ?? (int) $product->price,
            'quantity' => $quantity,
        ]);
    }

    /* ───────────── ترکیب مشترک با دو فروشنده ───────────── */

    private function twoSellerGroup(): array
    {
        $sellerA = $this->makeSeller('000301', 'مغازه آ');
        $sellerB = $this->makeSeller('000302', 'مغازه ب');

        $shopA = $this->shopOf($sellerA);
        $shopB = $this->shopOf($sellerB);

        $root = $this->makeProduct($shopA, 'گوشی سامسونگ A55', ['price' => 100000]);
        $member = $this->makeProduct($shopB, 'A55 سامسونگ', ['price' => 90000, 'canonical_product_id' => $root->id]);

        $attrA = $this->makeAttribute($shopA, 'رنگ');
        $attrB = $this->makeAttribute($shopB, 'رنگ');

        $blackA = $this->makeAttributeValue($attrA, 'مشکی', '#111827');
        $blackB = $this->makeAttributeValue($attrB, 'مشکی', '#111827');
        $redA = $this->makeAttributeValue($attrA, 'قرمز', '#DC2626');

        $variantA = $this->makeVariant($root, 100000, 4, [[$attrA, $blackA]]);
        $variantB = $this->makeVariant($member, 90000, 2, [[$attrB, $blackB]]);
        // قرمز فقط از فروشندهٔ آ (برای تستِ پنهان‌شدنِ بخشِ تک‌فروشنده)
        $variantRed = $this->makeVariant($root, 95000, 1, [[$attrA, $redA]], 1);

        return compact('sellerA', 'sellerB', 'shopA', 'shopB', 'root', 'member', 'attrA', 'attrB', 'blackA', 'blackB', 'redA', 'variantA', 'variantB', 'variantRed');
    }

    /* ───────────────────────── tests ───────────────────────── */

    public function test_cheapest_seller_is_the_default_offer_of_a_shared_combination(): void
    {
        $f = $this->twoSellerGroup();

        $component = $this->show($f['root']);

        // پیش‌فرض: کمترین قیمت → پیشنهاد فروشندهٔ ب (۹۰ هزار) روی کادر قیمت
        $this->assertSame($f['member']->id, $component->instance()->effectiveProduct->id, 'پیشنهاد پیش‌فرض = فروشندهٔ ارزان‌تر');
        $this->assertSame($f['variantB']->id, $component->instance()->selectedVariant->id);
        $this->assertSame(90000, $component->instance()->displayPrice);
        $this->assertCount(2, $component->instance()->offers, 'دو فروشندهٔ ترکیب مشکی');

        // ترکیبِ اولیهٔ انتخاب‌شده = ترکیبِ پیشنهادِ پیش‌فرض (رنگ = مشکی)
        $this->assertSame('مشکی', $component->instance()->picks[FaNorm::normalize('رنگ')]);
    }

    public function test_http_page_renders_the_sellers_section_under_the_price_box(): void
    {
        $f = $this->twoSellerGroup();

        $this->get($f['root']->publicUrl())
            ->assertOk()
            ->assertSee('فروشندگان این تنوع')
            ->assertSee('مغازه ب')
            ->assertSee('پیش‌فرض: کمترین قیمت')
            ->assertSee('فروشنده: مغازه ب');
    }

    public function test_single_seller_combination_hides_the_sellers_section(): void
    {
        $f = $this->twoSellerGroup();

        // قرمز فقط از مغازه آ → با انتخاب قرمز، بخش فروشندگان پنهان می‌شود
        $component = $this->show($f['root']);
        $component->call('selectOption', 0, 1); // ردیف اول (رنگ)، گزینهٔ دوم (قرمز)

        $this->assertSame('قرمز', $component->instance()->picks[FaNorm::normalize('رنگ')], 'انتخاب قرمز اعمال شد');
        $this->assertCount(1, $component->instance()->offers, 'قرمز فقط یک فروشنده دارد');
        $this->assertSame($f['root']->id, $component->instance()->effectiveProduct->id);
    }

    public function test_cross_shop_attributes_merge_by_normalized_labels(): void
    {
        $sellerA = $this->makeSeller('000303', 'مغازه ج');
        $sellerB = $this->makeSeller('000304', 'مغازه د');

        $shopA = $this->shopOf($sellerA);
        $shopB = $this->shopOf($sellerB);

        $root = $this->makeProduct($shopA, 'هدفون بی‌سیم', ['price' => 200000]);
        $member = $this->makeProduct($shopB, 'هدفون بی‌سیم مدل بالا', ['price' => 210000, 'canonical_product_id' => $root->id]);

        // فروشندهٔ ب همان «سایز/مشکی» را با ی/ک عربی نوشته — باید همان
        // ردیف و همان گزینهٔ ماتریس شود
        $attrA = $this->makeAttribute($shopA, 'سایز');
        $attrB = $this->makeAttribute($shopB, 'سايز'); // ي عربی
        $blackA = $this->makeAttributeValue($attrA, 'مشکی', '#111827');
        $blackB = $this->makeAttributeValue($attrB, 'مشكي', '#111827'); // ک عربی

        $this->makeVariant($root, 200000, 3, [[$attrA, $blackA]]);
        $this->makeVariant($member, 210000, 1, [[$attrB, $blackB]]);

        $component = $this->show($root);
        $matrix = $component->instance()->variantMatrix;

        $this->assertCount(1, $matrix, 'رنك/رنگ عربی و فارسی یک ردیف‌اند');
        $this->assertCount(1, $matrix[0]['options'], 'مشكي/مشکی یک گزینه‌اند');
        $this->assertCount(2, $component->instance()->offers, 'هر دو فروشنده روی همین ترکیب');
    }

    public function test_featured_seller_rule_prefers_the_featured_shop(): void
    {
        $f = $this->twoSellerGroup();

        $this->shopOf($f['sellerB'])->forceFill(['is_featured' => true])->save();
        $this->setRule('featured_seller');

        $component = $this->show($f['root']);

        $this->assertSame($f['member']->id, $component->instance()->effectiveProduct->id, 'فروشگاه منتخب پیش‌فرض می‌شود حتی با قیمت بالاتر');
        $this->assertSame(90000, $component->instance()->displayPrice);

        // حالا مغازه آ (صفحهٔ فعلی) منتخب شود → پیشنهاد خودش پیش‌فرض می‌شود
        $this->shopOf($f['sellerB'])->forceFill(['is_featured' => false])->save();
        $this->shopOf($f['sellerA'])->forceFill(['is_featured' => true])->save();

        $component = $this->show($f['root']);

        $this->assertSame($f['root']->id, $component->instance()->effectiveProduct->id, 'صفحهٔ فعلیِ منتخب = پیشنهاد خودش');
        $this->assertSame(95000, $component->instance()->displayPrice, 'در فروشگاه منتخب، ارزان‌ترین تنوعِ خودش (قرمز ۹۵ هزار) پیش‌فرض می‌شود');
    }

    public function test_top_rated_rule_prefers_the_higher_score(): void
    {
        $f = $this->twoSellerGroup();

        $this->setRule('top_rated');

        $component = $this->show($f['root']);
        $this->assertSame($f['root']->id, $component->instance()->effectiveProduct->id, 'بدون امتیاز، tie-break صفحهٔ فعلی');

        $this->shopOf($f['sellerB'])->forceFill(['admin_score' => 5])->save();
        $this->shopOf($f['sellerA'])->forceFill(['admin_score' => 3])->save();

        $component = $this->show($f['root']);
        $this->assertSame($f['member']->id, $component->instance()->effectiveProduct->id, 'امتیاز ۵ بر ۳ برتری دارد');
    }

    public function test_best_selling_rule_prefers_the_paid_variant(): void
    {
        $f = $this->twoSellerGroup();

        $this->setRule('best_selling');

        // فروشندهٔ ب ۳ واحد پرداخت‌شده فروخته؛ فروشندهٔ آ ۱ واحد
        $this->paidOrder($f['member'], $f['variantB'], 3);
        $this->paidOrder($f['root'], $f['variantA'], 1);

        $component = $this->show($f['root']);

        $this->assertSame($f['member']->id, $component->instance()->effectiveProduct->id, 'پرفروش‌ترین فروشنده پیش‌فرض می‌شود');
    }

    public function test_most_stock_and_most_expensive_rules(): void
    {
        $f = $this->twoSellerGroup();

        $this->setRule('most_stock');
        $component = $this->show($f['root']);
        $this->assertSame($f['root']->id, $component->instance()->effectiveProduct->id, 'موجودی ۴ فروشندهٔ آ بیشتر از ۲ است');

        $this->setRule('most_expensive');
        $component = $this->show($f['root']);
        $this->assertSame($f['root']->id, $component->instance()->effectiveProduct->id, 'گران‌ترین = فروشندهٔ آ');
        $this->assertSame(100000, $component->instance()->displayPrice);

        $this->setRule('least_stock');
        $component = $this->show($f['root']);
        $this->assertSame($f['root']->id, $component->instance()->effectiveProduct->id, 'کمترین موجودی = تنوع قرمز (۱ عدد) از فروشندهٔ آ');
        $this->assertSame(1, $component->instance()->displayStock);
        $this->assertSame('قرمز', $component->instance()->selectedVariant->values->first()->value?->value ?? $component->instance()->selectedVariant->values->first()->value_text);
    }

    public function test_select_offer_switches_price_stock_and_cart_line(): void
    {
        $f = $this->twoSellerGroup();

        $component = $this->show($f['root']);

        // پیش‌فرض: مغازه ب (ارزان‌تر) — حالا مشتری روی ردیف مغازه آ کلیک می‌کند
        $component->call('selectOffer', $f['variantA']->id);

        $this->assertSame($f['root']->id, $component->instance()->effectiveProduct->id);
        $this->assertSame($f['variantA']->id, $component->instance()->selectedVariant->id);
        $this->assertSame(100000, $component->instance()->displayPrice);
        $this->assertSame(4, $component->instance()->displayStock);

        // بازگشت به پیش‌فرض با انتخابِ دوبارهٔ ترکیب (رنگ)
        $component->call('selectOption', 0, 0);
        $this->assertSame($f['member']->id, $component->instance()->effectiveProduct->id, 'بعد از تغییر ترکیب، قاعده دوباره تصمیم می‌گیرد');
    }

    public function test_add_to_cart_uses_the_selected_offer_product_row(): void
    {
        $f = $this->twoSellerGroup();

        $customer = Customer::create([
            'phone' => '0936'.random_int(1000000, 9999999),
            'full_name' => 'خریدار سبد',
            'password' => 'Customer-Test-1405',
        ]);

        $component = Livewire::withoutLazyLoading()
            ->actingAs($customer, 'customer')
            ->test(ProductShow::class, [
                'instagram' => $f['root']->shop->storefrontHandle(),
                'slug' => $f['root']->slug,
            ]);

        // پیش‌فرض = فروشندهٔ ب — افزودن به سبد باید از ردیفِ محصولِ ب ثبت شود
        $component->call('addToCart');

        $this->assertDatabaseHas('cart_items', [
            'product_id' => $f['member']->id,
            'variant_id' => $f['variantB']->id,
            'quantity' => 1,
        ]);

        // سوییچ به فروشندهٔ آ و افزودن → خط دوم سبد از ردیفِ آ
        $component->call('selectOffer', $f['variantA']->id);
        $component->call('addToCart');

        $this->assertDatabaseHas('cart_items', [
            'product_id' => $f['root']->id,
            'variant_id' => $f['variantA']->id,
            'quantity' => 1,
        ]);
    }

    public function test_general_settings_saves_the_default_offer_rule(): void
    {
        $admin = Admin::create(['name' => 'ابَرمدیر تنظیمات', 'email' => 'msp-super@local.test', 'password' => 'Adm!n-Test-1405']);
        $admin->forceFill(['is_super' => true])->save();

        Livewire::withoutLazyLoading()->actingAs($admin, 'admin')
            ->test(GeneralSettings::class)
            ->assertSet('defaultOfferRule', 'cheapest')
            ->set('defaultOfferRule', 'top_rated')
            ->call('save');

        $this->assertSame('top_rated', Setting::get(OfferRules::SETTING_KEY), 'قاعده در تنظیمات ذخیره شد');

        // مقدار نامعتبر → دوباره کمترین قیمت
        Setting::set(OfferRules::SETTING_KEY, 'hacked');

        $this->assertSame('cheapest', OfferRules::normalize('hacked'));
    }
}
