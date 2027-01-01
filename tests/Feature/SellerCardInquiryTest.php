<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings\ShopsSettings;
use App\Livewire\Admin\Users\SellerShow;
use App\Livewire\Seller\BankCardsPage;
use App\Livewire\Seller\IdentityPage;
use App\Models\Admin;
use App\Models\AdminNotification;
use App\Models\BankCard;
use App\Models\Seller;
use App\Models\Setting;
use App\Models\Shop;
use App\Support\IdentityInquiry;
use App\Support\SellerIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * v0.88.0 — «استعلام‌ها» روی یک سرویس‌دهندهٔ یکتا (شاهراه) — اصلاحِ صاحب
 * سایت: «نمیخواستم که قسمت استعلام‌ها (هویتی و بانکی) را جدا کنی و
 * نمیخواستم که یک پرووایدر استعلام جدید اضافه کنی، اون پرووایدر شاهراه
 * خودش هر دو کار رو انجام میده … پس پرووایدر نیر وب رو حذف کن … یک کارد
 * باشه که پرووایدر استعلام انتخاب بشه … و موارد استعلام‌های تطبیق کد ملی
 * و شمارهٔ موبایل و تطبیق کارت بانکی و کد ملی به صورت چک باکس … وقتی هم
 * که تطبیق کارت بانکی و کد ملی فعال بود، در پنل فروشنده موقع اضافه شدن
 * کارت استعلام بگیره».
 *
 * پوشش: درایورِ شاهراه (GET ehraz-plus/matching با هدرِ x-api-key + POST
 * nirweb/card-national با card_number/national_code/birth_date جلالی)،
 * مهرِ کارتِ تأییدشده، ردِ کارتِ بی‌ملکیت، ناتوانیِ سرویس (ثبت کارت بدون
 * مُهر)، فروشندهٔ بی‌کدملی، کلیدِ لنگ، نام‌های قدیمیِ پرووایدرها → شاهراه،
 * کلیدِ مشترکِ دو استعلام + fallback کلیدِ کارتِ v0.87، ذخیرهٔ اطلاعاتِ
 * سرویس‌دهنده، دکمهٔ آزمایش اتصال، وضعیتِ احراز در صفحهٔ فروشندهٔ ادمین و
 * کارتِ «ذخیره»ی یکتای اطلاعات شخصی.
 */
class SellerCardInquiryTest extends TestCase
{
    use RefreshDatabase;

    /** کد ملی معتبر (۱۱۲ ٪ ۱۱ = ۲ → رقم آخر ۹). */
    private const CODE_A = '0012345679';

    /** کد ملی معتبر دوم. */
    private const CODE_B = '0022345671';

    /** شماره کارتِ لان‌معتبر (کارت آزمایشی). */
    private const CARD = '6037691234567899';

    /** شماره شبای معتبر (mod-97) — فقط ۲۴ رقمِ بعد از IR. */
    private const SHEBA = '960629800000001234567890';

    private const SHAHRAH_SHAHKAR = 'api.shahrah.dev/api/v1/service/ehraz-plus/matching';

    private const SHAHRAH_CARD = 'api.shahrah.dev/api/v1/service/nirweb/card-national';

    /* ───────────────────────── fixtures ───────────────────────── */

    private function makeSeller(string $suffix, array $attrs = []): Seller
    {
        $seller = Seller::create([
            'phone' => $attrs['phone'] ?? '0913'.str_pad($suffix, 7, '0', STR_PAD_LEFT),
            'instagram_username' => $attrs['instagram_username'] ?? 'crd'.$suffix,
            'full_name' => $attrs['full_name'] ?? 'فروشنده کارت '.$suffix,
            'status' => 'approved',
        ]);

        Shop::create([
            'seller_id' => $seller->id,
            'name' => 'فروشگاه کارت '.$suffix,
            'status' => 'active',
        ]);

        return $seller;
    }

    /** ردیف اطلاعات شخصی با کد ملی معتبر + تولد جلالی ۱۳۷۰/۱۲/۳۰. */
    private function giveSellerCode(Seller $seller, string $code = self::CODE_A): void
    {
        SellerIdentity::ensureForSeller($seller)->update([
            'first_name' => 'علی',
            'last_name' => 'محمدی',
            'national_code' => $code,
            'birth_date' => Carbon::create(1992, 3, 20), // ۱۳۷۰/۱۲/۳۰
        ]);
    }

    /**
     * v0.89.0 — گامِ تازهٔ صاحب سایت: تا «اطلاعات شخصی» احراز نشده (استعلامِ
     * شاهکارِ موفق = قفلِ کد، یا تأییدِ مدیر)، افزودنِ کارتِ بانکی بسته است؛
     * آزمون‌هایِ استعلامِ کارت پس از احراز، کارت اضافه می‌کنند.
     */
    private function lockSellerCode(Seller $seller, string $code = self::CODE_A): void
    {
        SellerIdentity::ensureForSeller($seller)->forceFill([
            'national_code_verified_at' => now(),
            'national_code_verified_mobile' => $seller->phone,
        ])->save();
    }

    private function enableMaster(): void
    {
        Setting::set('shops.inquiry_enabled', true, 'boolean');
    }

    /** v0.88.0 — کلید و پرووایدر برای هر دو استعلام مشترک است. */
    private function enableCardService(array $overrides = []): void
    {
        $this->enableMaster();
        Setting::set('shops.inquiry_card_enabled', true, 'boolean');
        Setting::set('shops.inquiry_provider', $overrides['provider'] ?? 'shahrah', 'text');
        Setting::set('shops.inquiry_shahrah_key', $overrides['key'] ?? 'shahrah-test-key', 'text');

        if (array_key_exists('url', $overrides)) {
            Setting::set('shops.inquiry_card_url', $overrides['url'], 'text');
        }
    }

    private function superAdmin(): Admin
    {
        $admin = Admin::query()->firstOrCreate(
            ['email' => 'card-inquiry@local.test'],
            ['name' => 'مدیر آزمون', 'password' => 'Adm!n-Test-1405'],
        );

        if (! $admin->is_super) {
            $admin->forceFill(['is_super' => true])->save();
        }

        return $admin;
    }

    private function addCardComponent(Seller $seller): Testable
    {
        return Livewire::actingAs($seller, 'seller')
            ->test(BankCardsPage::class)
            ->set('cardName', 'علی محمدی')
            ->set('cardNumber', self::CARD)
            ->set('shebaDigits', self::SHEBA);
    }

    /* ═══════════ ۱) سرویس کارت — مهرِ مالکیت ═══════════ */

    public function test_card_service_off_saves_the_card_without_stamp_or_calls(): void
    {
        Http::fake();

        $seller = $this->makeSeller('7001');
        $this->giveSellerCode($seller); // حتی با کد ملی — سرویس خاموش است

        $this->addCardComponent($seller)
            ->call('submitCard')
            ->assertHasNoErrors();

        $card = BankCard::query()->where('seller_id', $seller->id)->firstOrFail();

        $this->assertNotNull($card);
        $this->assertFalse($card->isVerified());
        Http::assertNothingSent();
    }

    public function test_matched_card_inquiry_stamps_the_card_as_verified(): void
    {
        $this->enableCardService();

        Http::fake([
            '*'.$this::SHAHRAH_CARD => Http::response([
                'matched' => true, 'message' => '', 'error_code' => '',
            ]),
        ]);

        $seller = $this->makeSeller('7002');
        $this->giveSellerCode($seller);
        $this->lockSellerCode($seller);

        $this->addCardComponent($seller)
            ->call('submitCard')
            ->assertHasNoErrors();

        $card = BankCard::query()->where('seller_id', $seller->id)->firstOrFail();

        $this->assertTrue($card->isVerified());
        $this->assertNotNull($card->card_verified_at);

        // قراردادِ مستندات شاهراه (nirweb/card-national): POST با کارت/کد ملی/تاریخ تولدِ جلالی + هدرِ x-api-key
        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), self::SHAHRAH_CARD)
                && $request->method() === 'POST'
                && $request->data()['card_number'] === self::CARD
                && $request->data()['national_code'] === self::CODE_A
                && $request->data()['birth_date'] === '1370/12/30'
                && $request->hasHeader('x-api-key', 'shahrah-test-key');
        });
    }

    public function test_mismatching_card_inquiry_rejects_the_card_completely(): void
    {
        $this->enableCardService();

        Http::fake([
            '*'.$this::SHAHRAH_CARD => Http::response([
                'matched' => false, 'message' => '', 'error_code' => '',
            ]),
        ]);

        $seller = $this->makeSeller('7003');
        $this->giveSellerCode($seller);
        $this->lockSellerCode($seller);

        $this->addCardComponent($seller)
            ->call('submitCard')
            ->assertHasErrors(['cardNumber']);

        $this->assertFalse(BankCard::query()->where('seller_id', $seller->id)->exists(),
            'a card that does not belong to the seller must never be stored');
    }

    public function test_card_service_failure_saves_the_card_without_a_stamp(): void
    {
        $this->enableCardService();

        Http::fake([
            '*'.$this::SHAHRAH_CARD => Http::response(['boom'], 500),
        ]);

        $seller = $this->makeSeller('7004');
        $this->giveSellerCode($seller);
        $this->lockSellerCode($seller);

        $this->addCardComponent($seller)
            ->call('submitCard')
            ->assertHasNoErrors();

        $card = BankCard::query()->where('seller_id', $seller->id)->firstOrFail();

        $this->assertFalse($card->isVerified());
    }

    public function test_seller_without_national_code_gets_an_unstamped_card_and_a_warning(): void
    {
        $this->enableCardService();

        Http::fake();

        $seller = $this->makeSeller('7005'); // بدون «اطلاعات شخصی»

        // v0.89.0 — گامِ صاحب سایت: بی‌کدملیِ احرازشده، افزودن کارت بسته است
        $this->addCardComponent($seller)
            ->call('submitCard')
            ->assertHasNoErrors()
            ->assertDispatched('panel-toast');

        $this->assertFalse(BankCard::query()->where('seller_id', $seller->id)->exists(),
            'without a completed personal-info the gate must keep the card out');

        Http::assertNothingSent(); // بدون کد ملی، استعلامِ هزینه‌دار معنی ندارد
    }

    public function test_card_service_without_a_key_never_calls(): void
    {
        $this->enableCardService(['key' => '']);

        Http::fake();

        $seller = $this->makeSeller('7006');
        $this->giveSellerCode($seller);

        // v0.90.0 — گیتِ احراز حالا مستقل از شاهکار است: تا «اطلاعات شخصی»
        // احراز/استعلام نشود، حتی با کدِ سالمِ ثبت‌شده، کارت ثبت نمی‌شود.
        $this->lockSellerCode($seller);

        $this->addCardComponent($seller)
            ->call('submitCard')
            ->assertHasNoErrors();

        $this->assertTrue(BankCard::query()->where('seller_id', $seller->id)->exists());
        Http::assertNothingSent();
    }

    /** v0.90.0 — گزارشِ صاحب سایت: «پیغامش رو اضافه کردی، ولی باز میتوان
     * کارت را اضافه کرد» — وقتی فقط تطبیقِ کارت/شبا فعال است (شاهکار خاموش)
     * کدِ سالمِ احرازنشده از گیت می‌گذشت و کارت ساخته می‌شد؛ حالا گیت به
     * احرازِ واقعی (قفلِ استعلام یا تأییدِ مدیر) وابسته است، نه به روشن بودنِ
     * سرویسِ شاهکار. */
    public function test_unestablished_identity_is_blocked_even_when_only_card_matching_is_on(): void
    {
        $this->enableCardService(); // شاهکار خاموش، فقط تطبیق کارت روشن

        Http::fake([
            '*'.$this::SHAHRAH_CARD => Http::response(['matched' => true, 'message' => '', 'error_code' => '']),
        ]);

        $seller = $this->makeSeller('7007');
        $this->giveSellerCode($seller); // کدِ سالم ولی بدون قفلِ استعلام و بدون تأییدِ مدیر

        $this->addCardComponent($seller)
            ->call('submitCard')
            ->assertDispatched('panel-toast');

        $this->assertFalse(BankCard::query()->where('seller_id', $seller->id)->exists(),
            'a valid but unverified national code must not open the card gate');

        Http::assertNothingSent(); // استعلامِ هزینه‌دار روی هویتِ احرازنشده زده نمی‌شود
    }

    /** v0.90.0 — درخواستِ صاحب سایت: «وقتی روی افزودن کلیک میشه این مورد را
     * برسی کن و بهش بگو» — کلیکِ «افزودن» خودش گیت را چک می‌کند؛ مودال باز
     * نمی‌شود و فقط پیام می‌آید. */
    public function test_open_add_click_checks_the_identity_gate_and_never_opens_the_modal(): void
    {
        $this->enableCardService();

        Http::fake();

        $seller = $this->makeSeller('7008');
        $this->giveSellerCode($seller); // بدون احراز

        $this->addCardComponent($seller)
            ->call('openAdd')
            ->assertDispatched('panel-toast')
            ->assertSet('addOpen', false); // مودال تا احراز باز نمی‌شود

        Http::assertNothingSent();

        // حالا احراز می‌شود — همان کلیک، مودال را باز می‌کند
        $this->lockSellerCode($seller);

        $this->addCardComponent($seller)
            ->call('openAdd')
            ->assertSet('addOpen', true);
    }

    public function test_v087_card_only_key_still_works_until_a_shared_key_is_set(): void
    {
        // پنلِ v0.87 کلیدِ کارت را جداگانه می‌نوشت — تا وقتی کلیدِ مشترک خالی
        // است، همان کلید قدیمی کار می‌کند
        $this->enableCardService(['key' => '']);
        Setting::set('shops.inquiry_card_key', 'legacy-card-key', 'text');

        $this->assertSame('legacy-card-key', IdentityInquiry::apiKey(IdentityInquiry::SERVICE_CARD));
        $this->assertTrue(IdentityInquiry::active(IdentityInquiry::SERVICE_CARD));

        // کلیدِ مشترک هر دو سرویس را برمی‌گیرد
        Setting::set('shops.inquiry_shahrah_key', 'shared-key', 'text');

        $this->assertSame('shared-key', IdentityInquiry::apiKey(IdentityInquiry::SERVICE_CARD));
        $this->assertSame('shared-key', IdentityInquiry::apiKey(IdentityInquiry::SERVICE_SHAHKAR));
    }

    /* ═══════════ ۲) درایورِ شاهکارِ شاهراه + نام‌های قدیمی ═══════════ */

    public function test_shahrah_shahkar_driver_sends_the_documented_request_and_parses_matched(): void
    {
        $this->enableMaster();
        Setting::set('shops.inquiry_shahkar_enabled', true, 'boolean');
        Setting::set('shops.inquiry_provider', 'shahrah', 'text');
        Setting::set('shops.inquiry_shahrah_key', 'shahrah-key-1', 'text');

        Http::fake([
            '*'.$this::SHAHRAH_SHAHKAR.'*' => Http::response(['matched' => true]),
        ]);

        $result = IdentityInquiry::match(self::CODE_A, '+98 913 000 2001');

        $this->assertTrue($result['ok']);
        $this->assertTrue($result['matched']);

        Http::assertSent(fn ($request): bool => str_contains($request->url(), self::SHAHRAH_SHAHKAR)
            && $request->method() === 'GET'
            && str_contains($request->url(), 'nationalCode='.self::CODE_A)
            && str_contains($request->url(), 'mobileNumber=09130002001')
            && $request->hasHeader('x-api-key', 'shahrah-key-1'));
    }

    public function test_legacy_provider_values_all_normalize_to_shahrah(): void
    {
        // مقادیری که پنل‌های v0.86/v0.87 می‌نوشتند — همه به شاهراه نقشه می‌شوند
        foreach (['shahrah', 'shahrah-jibit', 'nirweb-zohal'] as $legacy) {
            Setting::set('shops.inquiry_provider', $legacy, 'text');

            $this->assertSame('shahrah', IdentityInquiry::provider(IdentityInquiry::SERVICE_SHAHKAR));
            $this->assertSame('shahrah', IdentityInquiry::provider(IdentityInquiry::SERVICE_CARD));
        }

        $this->assertSame(
            'https://api.shahrah.dev/api/v1/service/ehraz-plus/matching',
            IdentityInquiry::endpoint(IdentityInquiry::SERVICE_SHAHKAR),
        );
        $this->assertSame(
            'https://api.shahrah.dev/api/v1/service/nirweb/card-national',
            IdentityInquiry::endpoint(IdentityInquiry::SERVICE_CARD),
        );
    }

    public function test_unauthenticated_gateway_answer_reports_the_invalid_key(): void
    {
        $this->enableCardService();

        Http::fake([
            '*'.$this::SHAHRAH_CARD => Http::response([
                'message' => 'Invalid API Key', 'error' => 'Unauthorized', 'statusCode' => 401,
            ], 401),
        ]);

        $result = IdentityInquiry::matchCard(self::CODE_A, self::CARD, Carbon::create(1992, 3, 20));

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('کلید API', $result['message']);
        $this->assertStringContainsString('Invalid API Key', $result['message']);
    }

    /* ═══════════ ۳) چک‌باکس‌های لحظه‌ای + اطلاعات سرویس‌دهندهٔ مشترک ═══════════ */

    public function test_service_checkboxes_persist_instantly(): void
    {
        $admin = $this->superAdmin();

        Livewire::actingAs($admin, 'admin')
            ->test(ShopsSettings::class)
            ->set('inquiryEnabled', true)
            ->set('inquiryShahkarEnabled', false)
            ->set('inquiryCardEnabled', true)
            ->assertDispatched('panel-toast');

        $this->assertTrue((bool) Setting::get('shops.inquiry_enabled'));
        $this->assertFalse((bool) Setting::get('shops.inquiry_shahkar_enabled', true));
        $this->assertTrue((bool) Setting::get('shops.inquiry_card_enabled', false));

        $this->assertFalse(IdentityInquiry::serviceEnabled(IdentityInquiry::SERVICE_SHAHKAR));
        $this->assertTrue(IdentityInquiry::serviceEnabled(IdentityInquiry::SERVICE_CARD));

        // استعلامِ بی‌کلید فعال نمی‌شود — کلیدِ مشترک خالی است
        $this->assertFalse(IdentityInquiry::active(IdentityInquiry::SERVICE_CARD));
    }

    public function test_shared_provider_credentials_save_and_activate_both_services(): void
    {
        $this->enableMaster();
        $this->superAdmin();

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(ShopsSettings::class)
            ->set('inquiryProvider', 'shahrah')
            ->set('inquiryApiKey', 'shahrah-key-9')
            ->set('inquiryShahkarEnabled', true) // چک‌باکس‌ها لحظه‌ای ذخیره می‌شوند
            ->set('inquiryCardEnabled', true)
            ->set('inquiryEndpoint', 'https://example.com/matching')
            ->set('inquiryCardEndpoint', 'https://example.com/card-check')
            ->call('saveInquiry')
            ->assertHasNoErrors();

        $this->assertSame('shahrah-key-9', IdentityInquiry::apiKey(IdentityInquiry::SERVICE_SHAHKAR));
        $this->assertSame('shahrah-key-9', IdentityInquiry::apiKey(IdentityInquiry::SERVICE_CARD));
        $this->assertSame('https://example.com/matching', IdentityInquiry::endpoint(IdentityInquiry::SERVICE_SHAHKAR));
        $this->assertSame('https://example.com/card-check', IdentityInquiry::endpoint(IdentityInquiry::SERVICE_CARD));
        $this->assertTrue(IdentityInquiry::active(IdentityInquiry::SERVICE_SHAHKAR));
        $this->assertTrue(IdentityInquiry::active(IdentityInquiry::SERVICE_CARD));
    }

    public function test_connection_test_button_reports_success_and_failures(): void
    {
        $admin = $this->superAdmin();

        // Http::fake در یک پروسه فقط یک‌بار مؤثر است — هر سه سناریو با
        // یک پاسخِ ترتیبی: ۲۰۰ موفق → ۴۰۱ بی‌کلید → (بی‌کلیدِ خالی هیچ
        // درخواستی نمی‌زند و ترتیب تمام نمی‌شود)
        Http::fake([
            '*'.$this::SHAHRAH_SHAHKAR.'*' => Http::sequence()
                ->push(['matched' => true])
                ->push(['message' => 'Invalid API Key', 'statusCode' => 401], 401),
        ]);

        // ۱) موفق — پاسخِ ۲۰۰ با matched
        Livewire::actingAs($admin, 'admin')
            ->test(ShopsSettings::class)
            ->set('inquiryEnabled', true)
            ->set('inquiryProvider', 'shahrah')
            ->set('inquiryApiKey', 'live-key')
            ->call('testInquiry', 'shahkar')
            ->assertDispatched('panel-toast', type: 'success');

        // ۲) کلیدِ نامعتبر — خطای صادق با کد پاسخ
        Livewire::actingAs($admin, 'admin')
            ->test(ShopsSettings::class)
            ->set('inquiryEnabled', true)
            ->set('inquiryProvider', 'shahrah')
            ->set('inquiryApiKey', 'live-key')
            ->call('testInquiry', 'shahkar')
            ->assertDispatched('panel-toast', type: 'error');

        // ۳) بی‌کلید — بدون هیچ درخواستی
        Livewire::actingAs($admin, 'admin')
            ->test(ShopsSettings::class)
            ->set('inquiryEnabled', true)
            ->set('inquiryApiKey', '')
            ->call('testInquiry', 'shahkar')
            ->assertDispatched('panel-toast', type: 'error');

        Http::assertSentCount(2);
    }

    /* ═══════════ ۴) وضعیتِ احراز در صفحهٔ فروشندهٔ ادمین ═══════════ */

    public function test_seller_show_reports_the_identity_and_card_status(): void
    {
        $this->superAdmin();

        Setting::set('shops.verification_enabled', true, 'boolean');

        $seller = $this->makeSeller('8001');

        // هنوز چیزی ثبت نشده — پیامِ «انجام نشده»
        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(SellerShow::class, ['seller' => $seller])
            ->assertOk()
            ->assertSee('احراز هویت فروشنده')
            ->assertSee('هنوز احراز کدملی و شماره موبایل انجام نشده است');

        // اطلاعات شخصیِ ثبت‌شده ولی بی‌استعلام — باز هم «انجام نشده»
        $verification = SellerIdentity::ensureForSeller($seller);
        $verification->update([
            'first_name' => 'علی',
            'last_name' => 'محمدی',
            'national_code' => self::CODE_A,
            'birth_date' => Carbon::create(1992, 3, 20),
        ]);

        $card = BankCard::query()->create([
            'seller_id' => $seller->id,
            'full_name' => 'علی محمدی',
            'card_number' => self::CARD,
            'sheba' => 'IR'.self::SHEBA,
            'is_default' => true,
        ]);

        // نشانِ کارت در تبِ «کاتالوگ» است — همان تبِ موجودی کارت‌ها
        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(SellerShow::class, ['seller' => $seller])
            ->assertOk()
            ->assertSee('هنوز احراز کدملی و شماره موبایل انجام نشده است');

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(SellerShow::class, ['seller' => $seller, 'tab' => 'catalog'])
            ->assertOk()
            ->assertSee('احراز نشده');

        // استعلامِ موفق → «احراز شده است» + کارتِ تأییدشده
        $verification->forceFill([
            'national_code_verified_at' => now(),
            'national_code_verified_mobile' => $seller->phone,
        ])->save();

        $card->forceFill(['card_verified_at' => now()])->save();

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(SellerShow::class, ['seller' => $seller])
            ->assertOk()
            ->assertSee('کد ملی و شمارهٔ موبایل احراز شده است');

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(SellerShow::class, ['seller' => $seller, 'tab' => 'catalog'])
            ->assertOk()
            ->assertSee('کارت تأییدشده');
    }

    /* ═══════════ ۵) دکمهٔ یکتای «ذخیره» — ثبت برای بررسی و اعلان ═══════════ */

    public function test_a_complete_save_goes_to_review_and_a_pending_edit_does_not_spam_the_admin(): void
    {
        Setting::set('shops.verification_enabled', true, 'boolean');
        Setting::set('shops.verification_personal', [
            'first_name' => true, 'last_name' => true, 'national_code' => true, 'birth_date' => false,
        ], 'json');
        Setting::set('shops.verification_documents', [], 'json');

        $seller = $this->makeSeller('9001');

        Livewire::actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('firstName', 'علی')
            ->set('lastName', 'محمدی')
            ->set('nationalCode', self::CODE_B)
            ->call('save')
            ->assertDispatched('panel-toast', type: 'success');

        $verification = SellerIdentity::forSeller((int) $seller->id);

        $this->assertSame('pending', $verification->status);
        $this->assertSame(1, AdminNotification::query()->where('type', 'seller.verification')->count());

        // ذخیرهٔ دوباره در نوبتِ بررسی — به‌روزرسانی می‌شود ولی اعلانِ تکراری نمی‌سازد
        Livewire::actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('lastName', 'محمدی‌رضا')
            ->call('save')
            ->assertDispatched('panel-toast', type: 'success');

        $verification->refresh();

        $this->assertSame('محمدی‌رضا', $verification->last_name);
        $this->assertSame('pending', $verification->status);
        $this->assertSame(1, AdminNotification::query()->where('type', 'seller.verification')->count(),
            'a pending-row save must not re-notify the admin');
    }
}
