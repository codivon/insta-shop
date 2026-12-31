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
 * v0.87.0 — «استعلام‌ها» به‌صورتِ دو سرویسِ مستقل + درایورهای نیر وب (زحل)
 * و شاهراه/جیبیت + دکمهٔ «آزمایش اتصال» (درخواست صاحب سایت):
 *
 * «سرویس دهنده های استعلام رو محدود نکن فقط به شاهکار، در قسمت اطلاعات
 * فروشنده، سرویس شاهکار (کدملی و شماره موبایل) برسی و در قسمت کارت ها
 * زمانی که کارت جدید اضافه میشه، باید هر سرویس برسی کارت و کدملی برسی
 * بشه که مطلق به فروشنده باشه» + «من api key سرویس دهنده شاهراه رو وارد
 * کردم ولی مینویسه سرویس موقتا در دسترس نیست، برسی کن».
 *
 * پوشش: درایورِ زحل (POST /inquiry/shahkar و /check_card_with_national_code)،
 * مهرِ کارتِ تأییدشده، ردِ کارتِ بی‌ملکیت، ناتوانیِ سرویس (ثبت بدون مُهر)،
 * فروشندهٔ بی‌کدملی، کلیدِ لنگ، نامِ قدیمیِ «شاهراه» → درایورِ جیبیت،
 * کلیدهای لحظه‌ایِ دو سرویس، ذخیرهٔ اطلاعات کارت، دکمهٔ آزمایش اتصال،
 * وضعیتِ احراز در صفحهٔ فروشندهٔ ادمین و کارتِ «ذخیره»ی یکتای اطلاعات شخصی.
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

    private const ZOHAL_SHAHKAR = 'service.zohal.io/api/v0/services/inquiry/shahkar';

    private const ZOHAL_CARD = 'service.zohal.io/api/v0/services/inquiry/check_card_with_national_code';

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

    private function enableMaster(): void
    {
        Setting::set('shops.inquiry_enabled', true, 'boolean');
    }

    private function enableCardService(array $overrides = []): void
    {
        $this->enableMaster();
        Setting::set('shops.inquiry_card_enabled', true, 'boolean');
        Setting::set('shops.inquiry_card_provider', $overrides['provider'] ?? 'nirweb-zohal', 'text');
        Setting::set('shops.inquiry_card_key', $overrides['key'] ?? 'zohal-test-key', 'text');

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
            '*'.$this::ZOHAL_CARD => Http::response([
                'response_body' => ['data' => ['matched' => true], 'message' => '', 'error_code' => ''],
            ]),
        ]);

        $seller = $this->makeSeller('7002');
        $this->giveSellerCode($seller);

        $this->addCardComponent($seller)
            ->call('submitCard')
            ->assertHasNoErrors();

        $card = BankCard::query()->where('seller_id', $seller->id)->firstOrFail();

        $this->assertTrue($card->isVerified());
        $this->assertNotNull($card->card_verified_at);

        // قراردادِ مستندات نیر وب: POST با کارت/کد ملی/تاریخ تولدِ جلالی + Bearer
        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), self::ZOHAL_CARD)
                && $request->method() === 'POST'
                && $request->data()['card_number'] === self::CARD
                && $request->data()['national_code'] === self::CODE_A
                && $request->data()['birth_date'] === '1370/12/30'
                && $request->hasHeader('Authorization', 'Bearer zohal-test-key');
        });
    }

    public function test_mismatching_card_inquiry_rejects_the_card_completely(): void
    {
        $this->enableCardService();

        Http::fake([
            '*'.$this::ZOHAL_CARD => Http::response([
                'response_body' => ['data' => ['matched' => false], 'message' => '', 'error_code' => ''],
            ]),
        ]);

        $seller = $this->makeSeller('7003');
        $this->giveSellerCode($seller);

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
            '*'.$this::ZOHAL_CARD => Http::response(['boom'], 500),
        ]);

        $seller = $this->makeSeller('7004');
        $this->giveSellerCode($seller);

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

        $this->addCardComponent($seller)
            ->call('submitCard')
            ->assertHasNoErrors()
            ->assertDispatched('panel-toast');

        $card = BankCard::query()->where('seller_id', $seller->id)->firstOrFail();

        $this->assertFalse($card->isVerified());
        Http::assertNothingSent(); // بدون کد ملی، استعلامِ هزینه‌دار معنی ندارد
    }

    public function test_card_service_without_a_key_never_calls(): void
    {
        $this->enableCardService(['key' => '']);

        Http::fake();

        $seller = $this->makeSeller('7006');
        $this->giveSellerCode($seller);

        $this->addCardComponent($seller)
            ->call('submitCard')
            ->assertHasNoErrors();

        $this->assertTrue(BankCard::query()->where('seller_id', $seller->id)->exists());
        Http::assertNothingSent();
    }

    /* ═══════════ ۲) درایورِ شاهکار — زحل و نامِ قدیمیِ شاهراه ═══════════ */

    public function test_zohal_shahkar_driver_posts_the_documented_body_and_parses_the_envelope(): void
    {
        $this->enableMaster();
        Setting::set('shops.inquiry_shahkar_enabled', true, 'boolean');
        Setting::set('shops.inquiry_provider', 'nirweb-zohal', 'text');
        Setting::set('shops.inquiry_shahrah_key', 'zohal-key-1', 'text');

        Http::fake([
            '*'.$this::ZOHAL_SHAHKAR => Http::response([
                'response_body' => ['data' => [], 'matched' => true, 'message' => '', 'error_code' => ''],
            ]),
        ]);

        $result = IdentityInquiry::match(self::CODE_A, '+98 913 000 2001');

        $this->assertTrue($result['ok']);
        $this->assertTrue($result['matched']);

        Http::assertSent(fn ($request): bool => str_contains($request->url(), self::ZOHAL_SHAHKAR)
            && $request->method() === 'POST'
            && $request->data()['mobile'] === '09130002001'
            && $request->data()['national_code'] === self::CODE_A
            && $request->hasHeader('Authorization', 'Bearer zohal-key-1'));
    }

    public function test_legacy_shahrah_provider_alias_maps_to_the_jibit_driver(): void
    {
        // همان مقداری که پنلِ v0.86.0 می‌نوشت — باید به درایورِ جیبیت نقشه شود
        Setting::set('shops.inquiry_provider', 'shahrah', 'text');
        Setting::set('shops.inquiry_shahrah_key', 'jibit-token-1', 'text');

        $this->assertSame('shahrah-jibit', IdentityInquiry::provider(IdentityInquiry::SERVICE_SHAHKAR));
        $this->assertSame('https://napi.jibit.ir/ide/v1/services/matching', IdentityInquiry::endpoint(IdentityInquiry::SERVICE_SHAHKAR));

        Http::fake([
            'https://napi.jibit.ir/ide/v1/services/matching*' => Http::response(['matched' => false]),
        ]);

        $result = IdentityInquiry::match(self::CODE_A, '09130002001');

        $this->assertTrue($result['ok']);
        $this->assertFalse($result['matched']);
    }

    public function test_unauthenticated_zohal_answer_reports_the_invalid_key(): void
    {
        $this->enableCardService();

        Http::fake([
            '*'.$this::ZOHAL_CARD => Http::response([
                'response_body' => ['data' => [], 'message' => 'اطلاعات برای اعتبارسنجی ارسال نشده است.', 'error_code' => 'not_authenticated'],
            ], 401),
        ]);

        $result = IdentityInquiry::matchCard(self::CODE_A, self::CARD, Carbon::create(1992, 3, 20));

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('کلید API', $result['message']);
    }

    /* ═══════════ ۳) کلیدهای لحظه‌ای دو سرویس + اطلاعات سرویس‌دهندهٔ کارت ═══════════ */

    public function test_service_toggles_persist_instantly(): void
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

        // استعلامِ شاهکار و کارت کلیدِ مستقل دارند — کارتِ بی‌کلید استعلام نمی‌گیرد
        $this->assertFalse(IdentityInquiry::active(IdentityInquiry::SERVICE_CARD));
    }

    public function test_card_provider_credentials_save_and_activate_the_service(): void
    {
        $this->enableMaster();
        $this->superAdmin();

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(ShopsSettings::class)
            ->set('inquiryCardEnabled', true) // کلیدِ سرویس — همان لحظه ذخیره می‌شود
            ->set('inquiryCardProvider', 'nirweb-zohal')
            ->set('inquiryCardKey', 'zohal-key-9')
            ->set('inquiryCardEndpoint', 'https://example.com/card-check')
            ->call('saveInquiryCard')
            ->assertHasNoErrors();

        $this->assertSame('zohal-key-9', IdentityInquiry::apiKey(IdentityInquiry::SERVICE_CARD));
        $this->assertSame('https://example.com/card-check', IdentityInquiry::endpoint(IdentityInquiry::SERVICE_CARD));
        $this->assertTrue(IdentityInquiry::active(IdentityInquiry::SERVICE_CARD));
    }

    public function test_connection_test_button_reports_success_and_failures(): void
    {
        $admin = $this->superAdmin();

        // Http::fake در یک پروسه فقط یک‌بار مؤثر است — هر سه سناریو با
        // یک پاسخِ ترتیبی: ۲۰۰ موفق → ۴۰۱ بی‌کلید → (بی‌کلیدِ خالی هیچ
        // درخواستی نمی‌زند و ترتیب تمام نمی‌شود)
        Http::fake([
            '*'.$this::ZOHAL_SHAHKAR => Http::sequence()
                ->push(['response_body' => ['data' => ['matched' => true]]])
                ->push(['response_body' => ['data' => [], 'message' => '', 'error_code' => 'not_authenticated']], 401),
        ]);

        // ۱) موفق — پاسخِ ۲۰۰ با matched
        Livewire::actingAs($admin, 'admin')
            ->test(ShopsSettings::class)
            ->set('inquiryEnabled', true)
            ->set('inquiryProvider', 'nirweb-zohal')
            ->set('inquiryApiKey', 'live-key')
            ->call('testInquiry', 'shahkar')
            ->assertDispatched('panel-toast', type: 'success');

        // ۲) کلیدِ نامعتبر — خطای صادق با کد پاسخ
        Livewire::actingAs($admin, 'admin')
            ->test(ShopsSettings::class)
            ->set('inquiryEnabled', true)
            ->set('inquiryProvider', 'nirweb-zohal')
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
            ->set('nationalCode', self::CODE_A)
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
