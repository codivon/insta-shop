<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings\ShopsSettings;
use App\Livewire\Admin\Users\SellerShow;
use App\Livewire\Seller\Home as SellerHome;
use App\Livewire\Seller\IdentityPage;
use App\Livewire\Seller\ProfilePage as SellerProfilePage;
use App\Livewire\Storefront\StorefrontShow;
use App\Models\Admin;
use App\Models\AdminNotification;
use App\Models\Seller;
use App\Models\SellerNotification;
use App\Models\SellerVerification;
use App\Models\SellerVerificationFile;
use App\Models\Setting;
use App\Models\Shop;
use App\Support\JDate;
use App\Support\SellerIdentity;
use App\Support\SellerOnboarding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * v0.84.0 — «احراز هویت فروشنده» (درخواست صاحب سایت):
 *
 * «در هنگام ثبت نام فروشنده بنویس که شماره باید به نام خودتان باشد» +
 * «در پنل فروشنده یک مرحله هم میخوام اضافه بشه به چک لیست راه اندازی
 * فروشگاه … به اسم تکمیل پروفایل که مرحله اول باید قرار بگیره اگه فعال
 * باشه» + «یک صفحه هم به پروفایل اضافه کن به اسم اطلاعات شخصی … فیلد های
 * مدارک و مجوز باید از پنل مدیریت کنترل شود … اجباری بودن یا نبودن هم از
 * پنل کنترل شود» + «باید از یک راهی فروشنده را تایید کنم».
 *
 * پوشش: الگوریتم کد ملی، ذخیرهٔ اسکیمای ادمین (کلید + اجباری‌بودن + لیست
 * مدارک)، یادداشت ثبت‌نام، گامِ اولِ چک‌لیست، صفحهٔ «اطلاعات شخصی»
 * (پیش‌نویس/ثبت/ولویدیشن/کد ملی تکراری)، آپلود مدرک روی دیسک خصوصی +
 * مسیرهای استریم گاردشده، تایید/رد مدیر با دلیل، اعلان دوطرفه و نشانِ
 * «هویت فروشنده احراز شده» در فروشگاه عمومی.
 */
class SellerIdentityVerificationTest extends TestCase
{
    use RefreshDatabase;

    /** کد ملی معتبر — محاسبهٔ مستقل با الگوریتم رسمی: 112 % 11 = 2 → رقم آخر 9. */
    private const VALID_NATIONAL_A = '0012345679';

    /** کد ملی معتبر دوم برای تستِ یکتایی: 120 % 11 = 10 → رقم آخر 1. */
    private const VALID_NATIONAL_B = '0022345671';

    /* ───────────────────────── fixtures ───────────────────────── */

    private function makeSeller(string $suffix, array $attrs = []): Seller
    {
        $seller = Seller::create([
            'phone' => '0913'.$suffix,
            'instagram_username' => 'idv'.$suffix,
            'full_name' => $attrs['full_name'] ?? 'فروشنده احراز '.$suffix,
            'status' => 'approved',
        ]);

        Shop::create([
            'seller_id' => $seller->id,
            'name' => $attrs['shop_name'] ?? 'فروشگاه احراز '.$suffix,
            'status' => 'active',
        ]);

        return $seller;
    }

    private function superAdmin(): Admin
    {
        // firstOrCreate — بعضی تست‌ها ادمین را بیش از یک‌بار لازم دارند (کلیدهای لحظه‌ای)
        $admin = Admin::query()->firstOrCreate(
            ['email' => 'identity@local.test'],
            ['name' => 'مدیر آزمون', 'password' => 'Adm!n-Test-1405'],
        );

        if (! $admin->is_super) {
            $admin->forceFill(['is_super' => true])->save();
        }

        return $admin;
    }

    /** اسکیمای پیش‌فرض قابلیت: نام/نام‌خانوادگی/کد ملی اجباری + یک مدرک عددی اجباری + یک تصویر اختیاری. */
    private function enableFeature(): void
    {
        Setting::set('shops.verification_enabled', true, 'boolean');
        Setting::set('shops.verification_personal', [
            'first_name' => true,
            'last_name' => true,
            'national_code' => true,
            'birth_date' => false,
        ], 'json');
        Setting::set('shops.verification_documents', [
            ['id' => 'fdoc1', 'label' => 'شماره دوم', 'type' => 'number', 'required' => true, 'active' => true],
            ['id' => 'fdoc2', 'label' => 'تصویر کد ملی', 'type' => 'image', 'required' => false, 'active' => true],
        ], 'json');
    }

    private function completeDraft(Seller $seller): SellerVerification
    {
        $verification = SellerIdentity::ensureForSeller($seller);

        $verification->update([
            'first_name' => 'علی',
            'last_name' => 'محمدی',
            'national_code' => self::VALID_NATIONAL_A,
        ]);

        SellerVerificationFile::query()->create([
            'seller_verification_id' => $verification->id,
            'field_id' => 'fdoc1',
            'label' => 'شماره دوم',
            'type' => 'number',
            'value' => '09120000000',
        ]);

        return $verification->refresh();
    }

    /* ═══════════ الگوریتم کد ملی ═══════════ */

    public function test_national_code_checksum_rejects_garbage_and_accepts_real_codes(): void
    {
        $this->assertTrue(SellerIdentity::isValidNationalCode(self::VALID_NATIONAL_A));
        $this->assertTrue(SellerIdentity::isValidNationalCode(self::VALID_NATIONAL_B));

        // ارقام فارسی هم پذیرفته و نرمال می‌شود
        $this->assertTrue(SellerIdentity::isValidNationalCode('۰۰۱۲۳۴۵۶۷۹'));

        // غلط‌ها: رقم کنترل اشتباه، ارقام تکراری، کوتاه، بلند، حروف
        $this->assertFalse(SellerIdentity::isValidNationalCode('0012345678'));
        $this->assertFalse(SellerIdentity::isValidNationalCode('1111111111'));
        $this->assertFalse(SellerIdentity::isValidNationalCode('001234567'));
        $this->assertFalse(SellerIdentity::isValidNationalCode('00123456790'));
        $this->assertFalse(SellerIdentity::isValidNationalCode('abc1234567'));

        // نرمال‌سازی ارقام فارسی → لاتین
        $this->assertSame(self::VALID_NATIONAL_A, SellerIdentity::normalizeNationalCode('۰۰۱۲۳۴۵۶۷۹'));
    }

    /* ═══════════ تنظیمات پنل مدیریت ═══════════ */

    public function test_admin_settings_persist_schema_and_flush_every_sellers_checklist(): void
    {
        $seller = $this->makeSeller('000301');

        // یادسپاری چک‌لیست فروشنده گرم می‌شود — ذخیرهٔ تنظیمات باید پاکش کند
        Cache::remember(SellerOnboarding::cacheKey($seller->id), 60, fn () => ['stale' => true]);
        $this->assertTrue(Cache::has(SellerOnboarding::cacheKey($seller->id)));

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->withoutLazyLoading()
            ->test(ShopsSettings::class)
            ->set('verificationEnabled', true)
            ->set('verificationPersonal', ['first_name' => true, 'last_name' => false, 'national_code' => true, 'birth_date' => false])
            ->set('verificationDocuments', [
                ['id' => 'fx1', 'label' => 'شماره دوم', 'type' => 'number', 'required' => true, 'active' => true],
            ])
            ->call('save')
            ->assertDispatched('panel-toast');

        $this->assertTrue((bool) Setting::get('shops.verification_enabled'));
        $this->assertSame(['first_name' => true, 'last_name' => false, 'national_code' => true, 'birth_date' => false], SellerIdentity::personalRequired());

        // v0.95.0 — «عکس سلفی با کارت ملی» ردیفِ پیش‌فرضِ فهرست است: حتی وقتی
        // مدیر فقط «شماره دوم» را ذخیره کرده، سلفی هم در لیست می‌ماند.
        $fields = SellerIdentity::documentFields();
        $this->assertCount(2, $fields);
        $this->assertSame('شماره دوم', $fields[0]['label']);
        $this->assertSame(SellerIdentity::SELFIE_FIELD_ID, $fields[1]['id']);

        // مورف چک‌لیستِ همهٔ فروشندگان از حقیقت تازه می‌خواند
        $this->assertFalse(Cache::has(SellerOnboarding::cacheKey($seller->id)));
    }

    /* ═══════════ یادداشت ثبت‌نام ═══════════ */

    public function test_registration_note_appears_on_the_seller_register_tab(): void
    {
        $response = $this->get(route('seller.login', ['mode' => 'register']));

        $response->assertOk();
        // «نام خودتان» داخل <b> است — عبارت کامل «به نام خودتان» در HTML پیوسته نیست
        $response->assertSee('نام خودتان', false);
        $response->assertSee('شمارهٔ موبایل باید به', false);
        $response->assertSee('احراز فروشندگی شماست', false);
    }

    /* ═══════════ گامِ اولِ چک‌لیست راه‌اندازی ═══════════ */

    public function test_checklist_has_no_profile_step_when_feature_disabled(): void
    {
        $seller = $this->makeSeller('000302');

        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(SellerHome::class)
            ->assertOk()
            ->assertDontSee('تکمیل پروفایل');
    }

    public function test_profile_is_the_first_checklist_step_and_done_only_when_complete(): void
    {
        $seller = $this->makeSeller('000303');
        $this->enableFeature();

        $component = Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(SellerHome::class)
            ->assertOk()
            ->assertSee('تکمیل پروفایل');

        // گام پروفایل قدمِ اول است («قدم بعدی» روی آن می‌نشیند)
        $onboarding = $component->viewData('onboarding');
        $this->assertSame('profile', $onboarding['steps'][0]['key']);
        $this->assertFalse($onboarding['steps'][0]['done']);

        SellerOnboarding::flush($seller->id);

        // کامل + در انتظار بررسی → مرحله تمام‌شده
        $this->completeDraft($seller);
        SellerIdentity::forSeller($seller->id)->forceFill(['status' => SellerVerification::STATUS_PENDING])->save();
        SellerOnboarding::flush($seller->id);

        $component2 = Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(SellerHome::class);

        $onboarding2 = $component2->viewData('onboarding');
        $this->assertTrue($onboarding2['steps'][0]['done']);
    }

    public function test_rejected_verification_reopens_the_checklist_step(): void
    {
        $seller = $this->makeSeller('000304');
        $this->enableFeature();

        $this->completeDraft($seller);
        SellerIdentity::forSeller($seller->id)->forceFill(['status' => SellerVerification::STATUS_REJECTED])->save();

        $component = Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(SellerHome::class);

        $onboarding = $component->viewData('onboarding');
        $this->assertFalse($onboarding['steps'][0]['done']);
    }

    /* ═══════════ صفحهٔ «اطلاعات شخصی» ═══════════ */

    public function test_identity_page_redirects_to_profile_when_feature_disabled(): void
    {
        $seller = $this->makeSeller('000305');

        // قابلیت خاموش → mount ریدایرکت می‌فرستد و render اسکلتِ خالی برمی‌گرداند
        // (اسکلت هیچ محتوایی از صفحهٔ واقعی ندارد)
        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->assertDontSee('احراز هویت فروشنده')
            ->assertDontSee('کد ملی');
    }

    public function test_profile_menu_row_renders_only_when_enabled(): void
    {
        $seller = $this->makeSeller('000306');

        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(SellerProfilePage::class)
            ->assertOk()
            ->assertDontSee('اطلاعات شخصی و مدارک');

        $this->enableFeature();
        SellerOnboarding::flush($seller->id);

        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(SellerProfilePage::class)
            ->assertOk()
            ->assertSee('اطلاعات شخصی و مدارک');
    }

    public function test_incomplete_required_items_block_the_save_and_write_nothing(): void
    {
        $seller = $this->makeSeller('000307');
        $this->enableFeature();

        // v0.87.0 — دکمهٔ یکتای «ذخیره»: تا موارد اجباری کامل نشوند هیچ
        // چیزی ذخیره نمی‌شود (دکمهٔ «ذخیرهٔ پیش‌نویس» حذف شده است).
        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('firstName', 'علی')
            ->call('save')
            ->assertDispatched('panel-toast', type: 'error');

        $verification = SellerIdentity::forSeller($seller->id);

        $this->assertNull($verification->first_name); // هیچ چیزی نوشته نشد
        $this->assertSame(SellerVerification::STATUS_DRAFT, $verification->status);
    }

    public function test_incomplete_save_reports_the_missing_items_and_a_complete_one_goes_for_review(): void
    {
        $seller = $this->makeSeller('000308');
        $this->enableFeature();

        // فقط نام — نام خانوادگی/کد ملی/شماره دوم (اجباری) خالی می‌ماند
        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('firstName', 'علی')
            ->call('save')
            ->assertDispatched('panel-toast', type: 'error');

        $this->assertSame(SellerVerification::STATUS_DRAFT, SellerIdentity::forSeller($seller->id)->status);
        $this->assertNull(SellerIdentity::forSeller($seller->id)->first_name);

        SellerOnboarding::flush($seller->id);

        // همهٔ موارد اجباری از خودِ فرم → ذخیره و ارسال برای بررسی
        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('firstName', 'علی')
            ->set('lastName', 'محمدی')
            ->set('nationalCode', self::VALID_NATIONAL_A)
            ->set('docValues.fdoc1', '09120000000')
            ->call('save')
            ->assertDispatched('panel-toast', type: 'success');

        $verification = SellerIdentity::forSeller($seller->id);
        $this->assertSame(SellerVerification::STATUS_PENDING, $verification->status);
        $this->assertSame(self::VALID_NATIONAL_A, $verification->national_code);

        // اعلانِ مدیر ساخته شد
        $this->assertTrue(AdminNotification::query()->where('type', 'seller.verification')->exists());
    }

    public function test_invalid_national_code_blocks_save_and_valid_persian_digits_normalize(): void
    {
        $seller = $this->makeSeller('000309');
        $this->enableFeature();

        $component = Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('nationalCode', '0012345678') // رقم کنترل غلط
            ->call('save');

        $component->assertHasErrors(['nationalCode']);
        $this->assertNull(SellerIdentity::forSeller($seller->id)->national_code);

        // ارقام فارسی معتبر → ذخیرهٔ لاتین (با بقیهٔ مواردِ اجباری)
        $component->set('firstName', 'علی')
            ->set('lastName', 'محمدی')
            ->set('docValues.fdoc1', '09120000000')
            ->set('nationalCode', '۰۰۱۲۳۴۵۶۷۹')
            ->call('save')
            ->assertDispatched('panel-toast', type: 'success');

        $this->assertSame(self::VALID_NATIONAL_A, SellerIdentity::forSeller($seller->id)->national_code);
    }

    public function test_duplicate_national_code_is_rejected_for_a_second_seller(): void
    {
        $sellerA = $this->makeSeller('000310');
        $this->enableFeature();
        $this->completeDraft($sellerA); // کد ملی A برای فروشندهٔ اول

        $sellerB = $this->makeSeller('000311');

        Livewire::withoutLazyLoading()
            ->actingAs($sellerB, 'seller')
            ->test(IdentityPage::class)
            ->set('firstName', 'رضا')
            ->set('lastName', 'کریمی')
            ->set('docValues.fdoc1', '09120000001')
            ->set('nationalCode', self::VALID_NATIONAL_A)
            ->call('save')
            ->assertHasErrors(['nationalCode']);

        $this->assertNull(SellerIdentity::forSeller($sellerB->id)->national_code);

        // کد ملی دیگری → آزاد است
        Livewire::withoutLazyLoading()
            ->actingAs($sellerB, 'seller')
            ->test(IdentityPage::class)
            ->set('firstName', 'رضا')
            ->set('lastName', 'کریمی')
            ->set('docValues.fdoc1', '09120000001')
            ->set('nationalCode', self::VALID_NATIONAL_B)
            ->call('save')
            ->assertDispatched('panel-toast', type: 'success');

        $this->assertSame(self::VALID_NATIONAL_B, SellerIdentity::forSeller($sellerB->id)->national_code);
    }

    public function test_partial_birth_date_is_rejected_and_a_valid_jalali_date_persists(): void
    {
        $seller = $this->makeSeller('000312');
        $this->enableFeature();

        // سال بدون ماه/روز → خطا
        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('birthYear', '1370')
            ->call('save')
            ->assertHasErrors(['birthDay']);

        // تاریخ معتبر جلالی: ۳۰ اسفند ۱۳۷۰ (سال کبیسه — رجیستر رفت‌وبرگشت)
        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('firstName', 'علی')
            ->set('lastName', 'محمدی')
            ->set('nationalCode', self::VALID_NATIONAL_A)
            ->set('docValues.fdoc1', '09120000000')
            ->set('birthYear', '1370')
            ->set('birthMonth', '12')
            ->set('birthDay', '30')
            ->call('save')
            ->assertDispatched('panel-toast', type: 'success');

        $verification = SellerIdentity::forSeller($seller->id);

        $this->assertNotNull($verification->birth_date);
        $this->assertSame('۱۳۷۰/۱۲/۳۰', JDate::date($verification->birth_date));

        // ۳۱ اسفند ۱۳۷۱ (غیرکبیسه — روز ناموجود) → خطا
        $seller2 = $this->makeSeller('000313');

        Livewire::withoutLazyLoading()
            ->actingAs($seller2, 'seller')
            ->test(IdentityPage::class)
            ->set('birthYear', '1371')
            ->set('birthMonth', '12')
            ->set('birthDay', '31')
            ->call('save')
            ->assertHasErrors(['birthDay']);
    }

    /* ═══════════ مدرک تصویری — دیسک خصوصی + استریم گاردشده ═══════════ */

    public function test_image_upload_stores_on_private_disk_and_streams_only_to_owner_and_admin(): void
    {
        Storage::fake('local');

        $seller = $this->makeSeller('000314');
        $otherSeller = $this->makeSeller('000315');
        $admin = $this->superAdmin();
        $this->enableFeature();

        // PNG — تولیدِ تصویرِ آزمایشی به imagepng تکیه می‌کند (مستقل از کتابخانهٔ JPEG محیط)
        $upload = File::fake()->image('national-card.png');

        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('firstName', 'علی')
            ->set('lastName', 'محمدی')
            ->set('nationalCode', self::VALID_NATIONAL_A)
            ->set('docValues.fdoc1', '09120000000')
            ->set('docFiles.fdoc2', $upload)
            ->call('save')
            ->assertDispatched('panel-toast', type: 'success');

        $answer = SellerVerificationFile::query()->where('field_id', 'fdoc2')->firstOrFail();

        $this->assertSame('image', $answer->type);
        $this->assertStringStartsWith('seller-documents/'.$seller->id, $answer->file_path);
        Storage::disk('local')->assertExists($answer->file_path);

        // مهمان — گاردها را واقعاً خالی کن (Livewire::actingAs قبلی روی گارد ماند)
        $this->app['auth']->guard('seller')->forgetUser();
        $this->app['auth']->guard('admin')->forgetUser();

        $this->get(route('seller.profile.identity.file', ['file' => $answer->id]))
            ->assertRedirect(route('seller.login'));

        $this->get(route('admin.users.sellers.verification-file', ['file' => $answer->id]))
            ->assertRedirect(route('admin.login'));

        // خودِ فروشنده — 200
        $this->actingAs($seller, 'seller')
            ->get(route('seller.profile.identity.file', ['file' => $answer->id]))
            ->assertOk();

        // فروشندهٔ دیگر — 404 (دسترسی به مدارک دیگران ممنوع)
        $this->actingAs($otherSeller, 'seller')
            ->get(route('seller.profile.identity.file', ['file' => $answer->id]))
            ->assertNotFound();

        // ادمین — 200 (کارت بررسی ادمین)
        $this->actingAs($admin, 'admin')
            ->get(route('admin.users.sellers.verification-file', ['file' => $answer->id]))
            ->assertOk();
    }

    /* ═══════════ تایید / رد مدیر ═══════════ */

    public function test_admin_approval_notifies_seller_and_lights_the_storefront_badge(): void
    {
        $seller = $this->makeSeller('000316');
        $this->enableFeature();

        $verification = $this->completeDraft($seller);
        $verification->forceFill(['status' => SellerVerification::STATUS_PENDING, 'reviewed_at' => null])->save();

        Livewire::withoutLazyLoading()
            ->actingAs($this->superAdmin(), 'admin')
            ->test(SellerShow::class, ['seller' => $seller])
            ->call('approveVerification')
            ->assertDispatched('panel-toast', type: 'success');

        $verification->refresh();
        $this->assertSame(SellerVerification::STATUS_APPROVED, $verification->status);
        $this->assertNotNull($verification->reviewed_at);

        // اعلانِ فروشنده
        $this->assertTrue(SellerNotification::query()
            ->where('seller_id', $seller->id)
            ->where('type', 'verification.status')
            ->exists());

        // نشانِ فروشگاه عمومی روشن می‌شود (همان نشانهٔ صفحهٔ فروشگاه)
        $seller->refresh();
        $this->assertTrue($seller->hasApprovedVerification());
    }

    public function test_rejection_requires_a_note_the_seller_can_see_and_edit_again(): void
    {
        $seller = $this->makeSeller('000317');
        $this->enableFeature();

        $verification = $this->completeDraft($seller);
        $verification->forceFill(['status' => SellerVerification::STATUS_PENDING])->save();

        $component = Livewire::withoutLazyLoading()
            ->actingAs($this->superAdmin(), 'admin')
            ->test(SellerShow::class, ['seller' => $seller])
            ->call('openRejectVerification')
            ->assertSet('showRejectModal', true);

        // دلیلِ خیلی کوتاه → خطا، وضعیت دست‌نخورده
        $component->set('rejectNote', 'نه')->call('rejectVerification')->assertHasErrors(['rejectNote']);
        $this->assertSame(SellerVerification::STATUS_PENDING, $verification->fresh()->status);

        // دلیلِ کامل → رد + ذخیرهٔ دلیل + اعلان
        $component->set('rejectNote', 'تصویر کارت ملی واضح نیست — از روی نسخهٔ اصلی عکس بگیرید.')
            ->call('rejectVerification')
            ->assertDispatched('panel-toast', type: 'success');

        $verification->refresh();
        $this->assertSame(SellerVerification::STATUS_REJECTED, $verification->status);
        $this->assertStringContainsString('واضح نیست', $verification->admin_note);

        $this->assertTrue(SellerNotification::query()
            ->where('seller_id', $seller->id)
            ->where('type', 'verification.status')
            ->where('body', 'like', '%دلیل:%')
            ->exists());

        // فروشنده دلیل را می‌بیند و صفحه دوباره قابل ویرایش است
        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->assertOk()
            ->assertSee('واضح نیست')
            ->assertSee('ذخیره اطلاعات');

        // ردشده دوباره به «در انتظار بررسی» می‌رود (اصلاح و ثبت مجدد)
        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->call('save')
            ->assertDispatched('panel-toast', type: 'success');

        $this->assertSame(SellerVerification::STATUS_PENDING, $verification->fresh()->status);
    }

    public function test_pending_rows_stay_editable_but_approved_rows_are_frozen(): void
    {
        $seller = $this->makeSeller('000318');
        $this->enableFeature();

        $verification = $this->completeDraft($seller);
        $verification->forceFill(['status' => SellerVerification::STATUS_PENDING])->save();

        // v0.87.0 — نوبتِ بررسی هم قابل ویرایش است: ذخیرهٔ دوباره اطلاعات را
        // به‌روز می‌کند (مدیر همیشه آخرین نسخه را می‌بیند)
        $this->assertTrue($verification->isEditable());

        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('firstName', 'علیِ اصلاح‌شده')
            ->call('save')
            ->assertDispatched('panel-toast', type: 'success');

        $this->assertSame('علیِ اصلاح‌شده', $verification->fresh()->first_name);
        $this->assertSame(SellerVerification::STATUS_PENDING, $verification->fresh()->status);

        // تایید مدیر → فقط‌خواندنی
        $verification->forceFill(['status' => SellerVerification::STATUS_APPROVED])->save();

        $this->assertFalse($verification->fresh()->isEditable());

        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('firstName', 'تغییرِ ممنوع')
            ->call('save');

        $this->assertSame('علیِ اصلاح‌شده', $verification->fresh()->first_name);
    }

    /* ═══════════ نشانِ فروشگاه عمومی ═══════════ */

    public function test_storefront_identity_badge_tracks_the_feature_and_approval_state(): void
    {
        $seller = $this->makeSeller('000319');
        $this->enableFeature();

        $shop = Shop::query()->where('seller_id', $seller->id)->firstOrFail();

        // computed prop در هر نمونه memoize می‌شود — هر وضعیت، نمونهٔ تازه
        $component = app(StorefrontShow::class);
        $component->shop = $shop;

        $this->assertFalse($component->identityVerified); // هنوز تایید نشده

        $this->completeDraft($seller);
        SellerIdentity::forSeller($seller->id)->forceFill(['status' => SellerVerification::STATUS_APPROVED])->save();

        $component2 = app(StorefrontShow::class);
        $component2->shop = $shop;
        $this->assertTrue($component2->identityVerified); // تایید شد

        // قابلیت خاموش → نشان خاموش (حتی با تاییدِ مانده از قبل)
        Setting::set('shops.verification_enabled', false, 'boolean');

        $component3 = app(StorefrontShow::class);
        $component3->shop = $shop;
        $this->assertFalse($component3->identityVerified);
    }

    /* ═══════════ v0.85.0 — کلیدهای «در لحظه» در تنظیمات ادمین ═══════════ */

    public function test_master_verification_toggle_persists_instantly_without_save(): void
    {
        $seller = $this->makeSeller('000320');

        // کش چک‌لیست گرم — روشن‌کردنِ لحظه‌ای باید پاکش کند
        Cache::remember(SellerOnboarding::cacheKey($seller->id), 60, fn () => ['stale' => true]);

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->withoutLazyLoading()
            ->test(ShopsSettings::class)
            ->assertSee('حالت خاموش')
            ->set('verificationEnabled', true)
            ->assertDispatched('panel-toast');

        // ذخیرهٔ لحظه‌ای — بدون call('save')
        $this->assertTrue((bool) Setting::get('shops.verification_enabled'));
        $this->assertFalse(Cache::has(SellerOnboarding::cacheKey($seller->id)));

        // خاموش‌کردن هم همان لحظه ثبت می‌شود
        Livewire::actingAs($this->superAdmin(), 'admin')
            ->withoutLazyLoading()
            ->test(ShopsSettings::class)
            ->set('verificationEnabled', false);

        $this->assertFalse((bool) Setting::get('shops.verification_enabled'));
    }

    public function test_personal_requiredness_toggle_persists_instantly(): void
    {
        $this->enableFeature();

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->withoutLazyLoading()
            ->test(ShopsSettings::class)
            ->set('verificationPersonal.birth_date', true) // تولد اجباری شد
            ->assertDispatched('panel-toast');

        $this->assertTrue(SellerIdentity::personalRequired()['birth_date']);

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->withoutLazyLoading()
            ->test(ShopsSettings::class)
            ->set('verificationPersonal.last_name', false);

        $this->assertFalse(SellerIdentity::personalRequired()['last_name']);
        $this->assertTrue(SellerIdentity::personalRequired()['first_name']); // بقیه دست‌نخورده
    }

    public function test_document_fields_save_independently_from_the_rest_of_the_page(): void
    {
        $seller = $this->makeSeller('000321');
        $this->enableFeature();

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->withoutLazyLoading()
            ->test(ShopsSettings::class)
            ->set('verificationDocuments.0.label', 'تصویر کارت ملی')
            ->set('verificationDocuments.0.type', 'image')
            ->set('verificationDocuments.0.required', false)
            ->call('saveDocuments')
            ->assertDispatched('panel-toast', type: 'success');

        $fields = SellerIdentity::documentFields();
        $this->assertSame('تصویر کارت ملی', $fields[0]['label']);
        $this->assertFalse($fields[0]['required']);

        // عنوانِ خیلی کوتاه → ولویدیشن رد می‌شود و تنظیمات دست‌نخورده می‌ماند
        Livewire::actingAs($this->superAdmin(), 'admin')
            ->withoutLazyLoading()
            ->test(ShopsSettings::class)
            ->set('verificationDocuments.0.label', 'ا')
            ->call('saveDocuments')
            ->assertHasErrors(['verificationDocuments.0.label']);

        $this->assertSame('تصویر کارت ملی', SellerIdentity::documentFields()[0]['label']);

        // کش چک‌لیست فروشنده پاک شد
        $this->assertFalse(Cache::has(SellerOnboarding::cacheKey($seller->id)));
    }

    /* ═══════════ v0.85.0 — تایپ‌های تازه و اعتبارسنجی بر اساس تایپ ═══════════ */

    /** اسکیمای تازه: موبایل اجباری + ایمیل/لینک/متن بلند/عدد اختیاری. */
    private function enableRichSchema(): void
    {
        Setting::set('shops.verification_enabled', true, 'boolean');
        Setting::set('shops.verification_personal', [
            'first_name' => false,
            'last_name' => false,
            'national_code' => false,
            'birth_date' => false,
        ], 'json');
        Setting::set('shops.verification_documents', [
            ['id' => 'fmob', 'label' => 'شماره دوم', 'type' => 'mobile', 'required' => true, 'active' => true],
            ['id' => 'fmail', 'label' => 'ایمیل', 'type' => 'email', 'required' => false, 'active' => true],
            ['id' => 'furl', 'label' => 'اینستاگرام', 'type' => 'url', 'required' => false, 'active' => true],
            ['id' => 'ftxt', 'label' => 'دربارهٔ فروشگاه', 'type' => 'textarea', 'required' => false, 'active' => true],
            ['id' => 'fnum', 'label' => 'کد پستی', 'type' => 'number', 'required' => false, 'active' => true],
        ], 'json');
    }

    public function test_normalize_mobile_accepts_persian_digits_and_international_forms(): void
    {
        $this->assertSame('09123456789', SellerIdentity::normalizeMobile('09123456789'));
        $this->assertSame('09123456789', SellerIdentity::normalizeMobile('+98 912 345 6789'));
        $this->assertSame('09123456789', SellerIdentity::normalizeMobile('00989123456789'));
        $this->assertSame('09123456789', SellerIdentity::normalizeMobile('۹۸ ۹۱۲ ۳۴۵ ۶۷۸۹')); // بدون صفر → صفر می‌گیرد
        $this->assertSame('09123456789', SellerIdentity::normalizeMobile('۰۹۱۲۳۴۵۶۷۸۹'));
        $this->assertNull(SellerIdentity::normalizeMobile('12345'));
        $this->assertNull(SellerIdentity::normalizeMobile('0912345678')); // ۱۰ رقم
        $this->assertNull(SellerIdentity::normalizeMobile('0912a3456789')); // حرف داخل شماره
        $this->assertNull(SellerIdentity::normalizeMobile(''));
    }

    public function test_url_with_scheme_validates_bare_and_full_urls(): void
    {
        $this->assertSame('https://instagram.com/myshop', SellerIdentity::urlWithScheme('instagram.com/myshop'));
        $this->assertSame('https://myshop.ir', SellerIdentity::urlWithScheme('https://myshop.ir'));
        $this->assertSame('http://myshop.ir', SellerIdentity::urlWithScheme('http://myshop.ir'));
        $this->assertNull(SellerIdentity::urlWithScheme('not a url'));
        $this->assertNull(SellerIdentity::urlWithScheme(''));
    }

    public function test_new_field_types_validate_and_normalize_per_type(): void
    {
        $seller = $this->makeSeller('000322');
        $this->enableRichSchema();

        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('docValues.fmob', '+98 912 345 6789')
            ->set('docValues.fmail', 'Ali@Shop.ir')
            ->set('docValues.furl', 'instagram.com/myshop')
            ->set('docValues.ftxt', "مغازهٔ ما از سال ۹۰ فعال است.\nپخش سراسری داریم.")
            ->set('docValues.fnum', '۱۲۳۴۵')
            ->call('save')
            ->assertDispatched('panel-toast', type: 'success');

        $files = SellerIdentity::forSeller($seller->id)->files->keyBy('field_id');
        $this->assertSame('09123456789', $files['fmob']->value);      // موبایل نرمال شد
        $this->assertSame('Ali@Shop.ir', $files['fmail']->value);     // ایمیل لاتینِ دست‌نخورده
        $this->assertSame('instagram.com/myshop', $files['furl']->value);
        $this->assertStringContainsString("\n", $files['ftxt']->value); // متن بلند چندخطی
        $this->assertSame('12345', $files['fnum']->value);            // عدد → لاتین

        // حالت‌های غلط — هر تایپ پیامِ خودش را می‌دهد
        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('docValues.fmob', '12345')
            ->call('save')
            ->assertHasErrors(['docValues.fmob']);

        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('docValues.fmail', 'not-an-email')
            ->call('save')
            ->assertHasErrors(['docValues.fmail']);

        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('docValues.furl', 'not a url')
            ->call('save')
            ->assertHasErrors(['docValues.furl']);

        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('docValues.fnum', '12a3')
            ->call('save')
            ->assertHasErrors(['docValues.fnum']);
    }

    public function test_required_mobile_doc_blocks_save_until_answered(): void
    {
        $seller = $this->makeSeller('000323');
        $this->enableRichSchema();

        // موبایل اجباری خالی → ذخیره رد می‌شود و لیبلِ کمبود می‌آید
        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->call('save')
            ->assertDispatched('panel-toast', type: 'error');

        $component = Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(IdentityPage::class);

        $missing = $component->viewData('missing');
        $this->assertContains('شماره دوم', $missing);

        // نوار پیشرفت: صفر از یک
        $this->assertSame(['done' => 0, 'total' => 1], $component->viewData('progress'));

        // با پاسخِ موبایل → ذخیرهٔ موفق
        Livewire::withoutLazyLoading()
            ->actingAs($seller, 'seller')
            ->test(IdentityPage::class)
            ->set('docValues.fmob', '۰۹۱۲۰۰۰۰۰۰۰')
            ->call('save')
            ->assertDispatched('panel-toast', type: 'success');

        $this->assertSame('09120000000', SellerIdentity::forSeller($seller->id)->files->firstWhere('field_id', 'fmob')->value);
    }

    public function test_review_display_keeps_email_url_and_mobile_latin_but_fa_digits_elsewhere(): void
    {
        $seller = $this->makeSeller('000324');
        $verification = SellerIdentity::ensureForSeller($seller);

        $file = SellerVerificationFile::query()->create([
            'seller_verification_id' => $verification->id,
            'field_id' => 'fx',
            'label' => 'تست',
            'type' => 'email',
            'value' => 'Ali@Shop.ir',
        ]);

        $this->assertSame('Ali@Shop.ir', $file->displayValue());

        $file->forceFill(['type' => 'url', 'value' => 'instagram.com/shop'])->save();
        $this->assertSame('instagram.com/shop', $file->displayValue());

        $file->forceFill(['type' => 'mobile', 'value' => '09123456789'])->save();
        $this->assertSame('09123456789', $file->displayValue()); // موبایل لاتین می‌ماند (LTR)

        $file->forceFill(['type' => 'number', 'value' => '12345'])->save();
        $this->assertSame('۱۲۳۴۵', $file->displayValue());
    }

    public function test_type_icons_and_hints_cover_every_field_type(): void
    {
        foreach (SellerIdentity::FIELD_TYPES as $type => $label) {
            $this->assertNotSame('info', SellerIdentity::typeIcon($type), "icon missing for $type");
        }

        $this->assertSame('image', SellerIdentity::typeIcon('image'));
        $this->assertSame('smartphone', SellerIdentity::typeIcon('mobile'));
        $this->assertSame('mail', SellerIdentity::typeIcon('email'));
        $this->assertSame('external-link', SellerIdentity::typeIcon('url'));
        $this->assertSame('hash', SellerIdentity::typeIcon('number'));
    }
}
