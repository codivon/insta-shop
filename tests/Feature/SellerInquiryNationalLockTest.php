<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings\ShopsSettings;
use App\Livewire\Admin\Users\SellerShow;
use App\Livewire\Seller\IdentityPage;
use App\Models\Admin;
use App\Models\Seller;
use App\Models\SellerNotification;
use App\Models\Setting;
use App\Models\Shop;
use App\Support\IdentityInquiry;
use App\Support\SellerIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * v0.86.0 — «استعلام شاهکار + دسترسی فروشندهٔ در انتظار تأیید» (درخواست
 * صاحب سایت):
 *
 * «وقتی یک فروشنده جدید ثبت نام میکند و در انتظار تایید توسط مدیریت هست،
 * بعد از ثبت نام وارد پنل بتواند شود … در صفحه اصلی در بالا بنویس که
 * پروفایلش را تکمیل کند و منتظر بماند تایید شود و تا زمان تایید شدنش
 * بتواند مراحل چک لیست راه اندازی فروشگاه را انجام دهد» + «وقتی کد ملی را
 * وارد میکند، کد ملی باید استعلام شود که با شماره موبایل مطلقاً به یک نفر
 * هست یا خیر … در پنل مدیریت یک گزینه بزار به اسم استعلام ها … سرویس‌دهنده
 * شاهراه … وقتی استعلام تایید شد فیلد کد ملی قفل شود و قابل تغییر نباشد
 * (از طریق بک اند این محدودیت رو بزار …) و برای تغییرش باید تیکت ارسال
 * کنند. چون استعلام ها هزینه بردار هست».
 *
 * پوشش: ورودِ فروشندهٔ pending به پنل + بنر پروفایل، تعلیق هنوز بیرون
 * می‌اندازد، کلید لحظه‌ای استعلام + اطلاعات سرویس‌دهنده، انطباق استعلام
 * (قفل) / عدم انطباق (ردِ ذخیره) / خطای سرویس (ذخیرهٔ بدون قفل)، قفلِ
 * بک‌اندی حتی با دستکاریِ ورودی، هزینهٔ استعلام (بدون استعلام تکراری)،
 * رفع قفل مدیر و «هیچ استعلامی بدون تنظیم/روشن‌بودن».
 */
class SellerInquiryNationalLockTest extends TestCase
{
    use RefreshDatabase;

    private const VALID_NATIONAL_A = '0012345679';

    private const VALID_NATIONAL_B = '0022345671';

    /* ───────────────────────── fixtures ───────────────────────── */

    private function makeSeller(string $suffix, array $attrs = []): Seller
    {
        $seller = Seller::create([
            // ۰۹۱۳ + صفرِ توکر + پسوند — همیشه ۱۱ رقمِ معتبر برای استعلام موبایل
            'phone' => $attrs['phone'] ?? '0913'.str_pad($suffix, 7, '0', STR_PAD_LEFT),
            'instagram_username' => $attrs['instagram_username'] ?? 'inq'.$suffix,
            'full_name' => $attrs['full_name'] ?? 'فروشنده استعلام '.$suffix,
            'status' => $attrs['status'] ?? 'approved',
        ]);

        Shop::create([
            'seller_id' => $seller->id,
            'name' => 'فروشگاه استعلام '.$suffix,
            'status' => 'active',
        ]);

        return $seller;
    }

    private function enableFeature(): void
    {
        Setting::set('shops.verification_enabled', true, 'boolean');
        Setting::set('shops.verification_personal', [
            'first_name' => true,
            'last_name' => true,
            'national_code' => true,
            'birth_date' => false,
        ], 'json');
        Setting::set('shops.verification_documents', [], 'json');
    }

    private function enableInquiry(array $overrides = []): void
    {
        Setting::set('shops.inquiry_enabled', true, 'boolean');
        Setting::set('shops.inquiry_provider', 'shahrah', 'text');
        Setting::set('shops.inquiry_shahrah_key', $overrides['key'] ?? 'test-api-key', 'text');

        if (array_key_exists('endpoint', $overrides)) {
            Setting::set('shops.inquiry_shahrah_url', $overrides['endpoint'], 'text');
        }
    }

    private function superAdmin(): Admin
    {
        $admin = Admin::query()->firstOrCreate(
            ['email' => 'inquiry@local.test'],
            ['name' => 'مدیر آزمون', 'password' => 'Adm!n-Test-1405'],
        );

        if (! $admin->is_super) {
            $admin->forceFill(['is_super' => true])->save();
        }

        return $admin;
    }

    /* ═══════════ ① ورود فروشندهٔ در انتظار تأیید به پنل ═══════════ */

    public function test_pending_seller_enters_the_panel_and_sees_the_profile_banner(): void
    {
        $this->enableFeature();

        $seller = $this->makeSeller('1001', ['status' => 'pending']);

        $this->actingAs($seller, 'seller')
            ->get(route('seller.home'))
            ->assertOk()
            ->assertSee('در انتظار تأیید مدیریت است')
            ->assertSee('پروفایل خود را کامل کنید')
            ->assertSee('چک‌لیست راه‌اندازی فروشگاه را انجام دهید')
            ->assertSee(route('seller.profile.identity'));
    }

    public function test_pending_seller_can_open_the_identity_page_and_fill_it(): void
    {
        $this->enableFeature();

        $seller = $this->makeSeller('1002', ['status' => 'pending']);

        Livewire::actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->assertOk()
            ->set('firstName', 'علی')
            ->set('lastName', 'محمدی')
            ->set('nationalCode', self::VALID_NATIONAL_A)
            ->call('save')
            ->assertHasNoErrors();

        $verification = SellerIdentity::forSeller((int) $seller->id);

        $this->assertNotNull($verification);
        $this->assertSame(self::VALID_NATIONAL_A, $verification->national_code);
        $this->assertFalse($verification->isNationalCodeLocked());
    }

    public function test_suspended_seller_still_loses_the_session(): void
    {
        $seller = $this->makeSeller('1003', ['status' => 'suspended']);

        $this->actingAs($seller, 'seller')
            ->get(route('seller.home'))
            ->assertRedirect(route('seller.login'));
    }

    /* ═══════════ ② کارت «استعلام‌ها» در پنل مدیریت ═══════════ */

    public function test_inquiry_master_toggle_persists_instantly_without_save(): void
    {
        $this->superAdmin();

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(ShopsSettings::class)
            ->set('inquiryEnabled', true)
            ->assertDispatched('panel-toast');

        $this->assertTrue((bool) Setting::get('shops.inquiry_enabled', false));

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(ShopsSettings::class)
            ->set('inquiryEnabled', false);

        $this->assertFalse((bool) Setting::get('shops.inquiry_enabled', false));
    }

    public function test_inquiry_provider_credentials_save_and_activate_the_service(): void
    {
        $this->superAdmin();
        $this->enableInquiry(['key' => '']);

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(ShopsSettings::class)
            ->set('inquiryProvider', 'shahrah')
            ->set('inquiryApiKey', 'shahrah-key-123')
            ->set('inquiryEndpoint', 'https://example.com/matching')
            ->call('saveInquiry')
            ->assertHasNoErrors();

        $this->assertSame('shahrah-key-123', IdentityInquiry::apiKey());
        $this->assertSame('https://example.com/matching', IdentityInquiry::endpoint());
        $this->assertTrue(IdentityInquiry::active());
    }

    public function test_inquiry_endpoint_must_be_a_valid_url(): void
    {
        $this->superAdmin();

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(ShopsSettings::class)
            ->set('inquiryEndpoint', 'not-a-url')
            ->call('saveInquiry')
            ->assertHasErrors(['inquiryEndpoint']);
    }

    /* ═══════════ ③ استعلام شاهکار — تطبیق و قفل ═══════════ */

    public function test_matched_inquiry_locks_the_national_code_and_records_the_mobile(): void
    {
        $this->enableFeature();
        $this->enableInquiry();

        Http::fake([
            '*/ehraz-plus/matching*' => Http::response(['matched' => true]),
        ]);

        $seller = $this->makeSeller('2001');

        Livewire::actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('firstName', 'علی')
            ->set('lastName', 'محمدی')
            ->set('nationalCode', self::VALID_NATIONAL_A)
            ->call('save')
            ->assertHasNoErrors();

        $verification = SellerIdentity::forSeller((int) $seller->id);

        $this->assertTrue($verification->isNationalCodeLocked());
        $this->assertNotNull($verification->national_code_verified_at);
        $this->assertSame($seller->phone, $verification->verifiedMobile());

        Http::assertSent(fn ($request) => str_contains($request->url(), 'nationalCode='.self::VALID_NATIONAL_A)
            && str_contains($request->url(), 'mobileNumber='.rawurlencode($seller->phone))
            && $request->hasHeader('x-api-key', 'test-api-key'));
    }

    public function test_mismatching_inquiry_blocks_the_save_and_keeps_the_old_value(): void
    {
        $this->enableFeature();
        $this->enableInquiry();

        Http::fake([
            '*/ehraz-plus/matching*' => Http::response(['matched' => false]),
        ]);

        $seller = $this->makeSeller('2002');

        $livewire = Livewire::actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('firstName', 'علی')
            ->set('lastName', 'محمدی')
            ->set('nationalCode', self::VALID_NATIONAL_A)
            ->call('save');

        $livewire->assertHasErrors(['nationalCode']);

        // هیچ چیزی ذخیره نشده — نه کد ملی و نه نام‌ها
        $verification = SellerIdentity::forSeller((int) $seller->id);

        $this->assertNull($verification->national_code);
        $this->assertNull($verification->first_name);
        $this->assertFalse($verification->isNationalCodeLocked());
    }

    /**
     * v0.88.0 — قاعدهٔ صاحب سایت: «خطای اعتبارسنجی از طرف پرووایدر استعلام»
     * هم مانعِ ذخیره است — هیچ چیزی نوشته نمی‌شود و گامِ «تکمیل اطلاعات»
     * اشتباهی کامل نمی‌شود؛ پس از بهبودِ سرویس، ذخیرهٔ بعدی استعلامِ تازه
     * می‌گیرد و کد قفل می‌شود.
     */
    public function test_service_failure_blocks_the_save_and_a_recovered_retry_locks(): void
    {
        $this->enableFeature();
        $this->enableInquiry();

        // درخواستِ اول: سرویس پایین است؛ درخواستِ دوم: بهبود یافته و «تطبیق» می‌دهد
        Http::fake([
            '*/ehraz-plus/matching*' => Http::sequence()
                ->push(['error' => 'boom'], 500)
                ->push(['matched' => true]),
        ]);

        $seller = $this->makeSeller('2003');

        // ناتوانیِ سرویس — ذخیره رد می‌شود و هیچ چیزی نوشته نمی‌شود
        Livewire::actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('firstName', 'علی')
            ->set('lastName', 'محمدی')
            ->set('nationalCode', self::VALID_NATIONAL_A)
            ->call('save')
            ->assertHasErrors(['nationalCode']);

        $verification = SellerIdentity::forSeller((int) $seller->id);

        $this->assertNull($verification->national_code);
        $this->assertNull($verification->first_name);
        $this->assertFalse($verification->isNationalCodeLocked());

        // سرویس بهبود یافته — ذخیرهٔ دوباره استعلام می‌گیرد و قفل می‌شود
        Livewire::actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('firstName', 'علی')
            ->set('lastName', 'محمدی')
            ->set('nationalCode', self::VALID_NATIONAL_A)
            ->call('save')
            ->assertHasNoErrors();

        $verification = SellerIdentity::forSeller((int) $seller->id);

        $this->assertSame(self::VALID_NATIONAL_A, $verification->national_code);
        $this->assertTrue($verification->refresh()->isNationalCodeLocked());
    }

    public function test_locked_code_cannot_change_even_by_removing_disabled_in_devtools(): void
    {
        $this->enableFeature();

        $seller = $this->makeSeller('2004');

        $verification = SellerIdentity::ensureForSeller($seller);

        $verification->update([
            'first_name' => 'علی',
            'last_name' => 'محمدی',
            'national_code' => self::VALID_NATIONAL_A,
        ]);

        $verification->forceFill([
            'national_code_verified_at' => now(),
            'national_code_verified_mobile' => $seller->phone,
        ])->save();

        // «حذف disable با اینسپکت» — فروشنده مقدارِ متفاوت را از طریق wire می‌فرستد
        Livewire::actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('nationalCode', self::VALID_NATIONAL_B)
            ->call('save')
            ->assertHasErrors(['nationalCode']);

        // هیچ چیزی تغییر نکرده — نه کد ملی، نه قفل، نه نام‌ها
        $verification->refresh();

        $this->assertSame(self::VALID_NATIONAL_A, $verification->national_code);
        $this->assertTrue($verification->isNationalCodeLocked());
        $this->assertSame('علی', $verification->first_name);
    }

    public function test_locked_code_overwrite_writes_the_stored_value_without_error(): void
    {
        $this->enableFeature();

        $seller = $this->makeSeller('2005');

        $verification = SellerIdentity::ensureForSeller($seller);

        $verification->update([
            'first_name' => 'علی',
            'national_code' => self::VALID_NATIONAL_A,
        ]);

        $verification->forceFill([
            'national_code_verified_at' => now(),
            'national_code_verified_mobile' => $seller->phone,
        ])->save();

        // با کدِ قفل‌شده، ویرایشِ بقیهٔ فیلدها آزاد است — کد همان مقدارِ ذخیره‌شده می‌ماند
        Livewire::actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('nationalCode', self::VALID_NATIONAL_A)
            ->set('lastName', 'محمدی')
            ->call('save')
            ->assertHasNoErrors();

        $verification->refresh();

        $this->assertSame(self::VALID_NATIONAL_A, $verification->national_code);
        $this->assertSame('محمدی', $verification->last_name);
        $this->assertTrue($verification->isNationalCodeLocked());
    }

    public function test_inquiry_is_not_called_twice_for_a_locked_code(): void
    {
        $this->enableFeature();
        $this->enableInquiry();

        Http::fake([
            '*/ehraz-plus/matching*' => Http::response(['matched' => true]),
        ]);

        $seller = $this->makeSeller('2006');

        Livewire::actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('firstName', 'علی')
            ->set('lastName', 'محمدی')
            ->set('nationalCode', self::VALID_NATIONAL_A)
            ->call('save')
            ->assertHasNoErrors();

        Livewire::actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->call('save')
            ->assertHasNoErrors();

        // استعلام هزینه‌دار فقط یک‌بار زده شد — پس از قفل دیگر هیچ
        Http::assertSentCount(1);
    }

    /* ═══════════ ④ هزینه — استعلام فقط وقتی فعال و تنظیم‌شده است ═══════════ */

    public function test_no_inquiry_call_when_the_feature_is_off_or_key_missing(): void
    {
        $this->enableFeature();

        Http::fake();

        $seller = $this->makeSeller('3001');

        // خاموش — هیچ درخواستی
        Livewire::actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('firstName', 'علی')
            ->set('lastName', 'محمدی')
            ->set('nationalCode', self::VALID_NATIONAL_A)
            ->call('save')
            ->assertHasNoErrors();

        // روشن ولی بی‌کلید — باز هم هیچ درخواستی (و بدون خطا).
        // فروشندهٔ اول با ذخیرهٔ کامل به نوبتِ بررسی رفت (فقط‌خواندنی است) —
        // فروشندهٔ تازهٔ دوم همین سناریو را با بی‌کلیدی می‌سنجد.
        $this->enableInquiry(['key' => '']);

        $seller2 = $this->makeSeller('3002');

        Livewire::actingAs($seller2, 'seller')
            ->test(IdentityPage::class)
            ->set('firstName', 'حسن')
            ->set('lastName', 'مرادی')
            ->set('nationalCode', self::VALID_NATIONAL_B)
            ->call('save')
            ->assertHasNoErrors();

        Http::assertNothingSent();

        $verification = SellerIdentity::forSeller((int) $seller2->id);

        $this->assertSame(self::VALID_NATIONAL_B, $verification->national_code);
        $this->assertFalse($verification->isNationalCodeLocked());
    }

    /* ═══════════ ⑤ رفع قفل مدیر (بعد از تیکت) ═══════════ */

    public function test_admin_unlock_clears_the_lock_and_notifies_the_seller(): void
    {
        $this->enableFeature();

        $seller = $this->makeSeller('4001');
        $admin = $this->superAdmin();

        $verification = SellerIdentity::ensureForSeller($seller);

        $verification->forceFill([
            'national_code' => self::VALID_NATIONAL_A,
            'national_code_verified_at' => now(),
            'national_code_verified_mobile' => $seller->phone,
        ])->save();

        Livewire::actingAs($admin, 'admin')
            ->test(SellerShow::class, ['seller' => $seller])
            ->call('unlockNationalCode')
            ->assertHasNoErrors();

        $verification->refresh();

        $this->assertFalse($verification->isNationalCodeLocked());
        $this->assertNull($verification->verifiedMobile());
        $this->assertSame(self::VALID_NATIONAL_A, $verification->national_code);

        $this->assertTrue(
            SellerNotification::query()->where('seller_id', $seller->id)->where('type', 'verification.status')->exists(),
            'the seller must be notified that the lock was lifted',
        );
    }

    public function test_unlock_without_a_lock_answers_without_changing_anything(): void
    {
        $this->enableFeature();

        $seller = $this->makeSeller('4002');
        $admin = $this->superAdmin();

        $verification = SellerIdentity::ensureForSeller($seller);

        $verification->update(['national_code' => self::VALID_NATIONAL_A]);

        Livewire::actingAs($admin, 'admin')
            ->test(SellerShow::class, ['seller' => $seller])
            ->call('unlockNationalCode')
            ->assertHasNoErrors();

        $this->assertFalse($verification->refresh()->isNationalCodeLocked());
        $this->assertSame(self::VALID_NATIONAL_A, $verification->national_code);
    }

    /* ═══════════ ۶ درایورِ سرویس — قرارداد مستندات شاهراه ═══════════ */

    public function test_shahrah_match_contract_follows_the_documented_api(): void
    {
        $this->enableInquiry();

        Http::fake([
            'https://api.shahrah.dev/api/v1/service/ehraz-plus/matching*' => Http::response(['matched' => true]),
        ]);

        $result = IdentityInquiry::match(self::VALID_NATIONAL_A, '+98 913 000 2001');

        $this->assertTrue($result['ok']);
        $this->assertTrue($result['matched']);

        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://api.shahrah.dev/api/v1/service/ehraz-plus/matching')
            && str_contains($request->url(), 'nationalCode=0012345679')
            && str_contains($request->url(), 'mobileNumber=09130002001')
            && $request->hasHeader('x-api-key', 'test-api-key'));
    }

    public function test_shahrah_match_reports_definitive_mismatch_and_service_failures(): void
    {
        $this->enableInquiry();

        // پاسخِ اول: «تطبیق نکرد»؛ پاسخِ دوم: ۵۰۰ سمتِ سرویس
        Http::fake([
            '*/ehraz-plus/matching*' => Http::sequence()
                ->push(['matched' => false])
                ->push(['error' => 'boom'], 500),
        ]);

        $mismatch = IdentityInquiry::match(self::VALID_NATIONAL_A, '09130002001');

        $this->assertTrue($mismatch['ok']);
        $this->assertFalse($mismatch['matched']);

        $failure = IdentityInquiry::match(self::VALID_NATIONAL_A, '09130002001');

        $this->assertFalse($failure['ok']);
        $this->assertNull($failure['matched']);
        $this->assertNotSame('', $failure['message']);
    }

    public function test_unauthorized_key_reports_an_honest_message(): void
    {
        $this->enableInquiry();

        Http::fake([
            '*/ehraz-plus/matching*' => Http::response([
                'message' => 'Invalid API Key', 'error' => 'Unauthorized', 'statusCode' => 401,
            ], 401),
        ]);

        $result = IdentityInquiry::match(self::VALID_NATIONAL_A, '09130002001');

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('کلید API', $result['message']);
    }
}
