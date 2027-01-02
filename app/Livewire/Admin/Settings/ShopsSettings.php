<?php

namespace App\Livewire\Admin\Settings;

use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\Setting;
use App\Support\ActivityLogger;
use App\Support\IdentityInquiry;
use App\Support\SellerIdentity;
use App\Support\SellerOnboarding;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * Admin — «تنظیمات فروشگاه‌ها» (batch 79 + v0.22.0 + v0.24.0 + v0.25.0):
 *   • تایید خودکار فروشنده — new sellers skip the pending queue;
 *   • اشتراک رایگان خودکار (v0.25.0 — client: «برای فروشنده ای که تازه
 *     ثبت نام میکنه، میخوام اشتراک رایگان خودکار براش فعال بشه و این
 *     مورد را در تنضیمات فروشندگان اضافه کن») — when ON, every new
 *     registration is granted the active free plan (price = 0) instantly;
 *   • کمیسیون سراسری — percent (٪ of each shop's goods total) or fixed
 *     (تومان flat per shop per order); sellers may override it personally
 *     from their own edit modal (SellersIndex);
 *   • نردبان — ONE master toggle (روشن/خاموش) ONLY (client: «در بخش
 *     نردبان فقط خاموش روشن باشد») — all bump PRICING lives in the
 *     dedicated «طرح‌های نردبان» page (BumpPlan rows), not here.
 *
 * RETIRED in v0.24.0: دورهٔ آزمایشی اشتراک (shops.subscription_trial_days)
 * — the client found it useless; no new trial is ever minted and the
 * setting is no longer written. Old trial rows in history keep rendering.
 *
 * Stored as settings group "shops": auto_approve_seller /
 * auto_free_subscription / commission_type / commission_value /
 * commission_ceiling_enabled / commission_ceiling / bump_enabled +
 * v0.84.0 «احراز هویت فروشنده»: verification_enabled (master toggle),
 * verification_personal (which of the 4 personal fields are REQUIRED)
 * and verification_documents (the admin-built document/license list —
 * each item: id/label/type text|number|image/required/active). The whole
 * seller identity flow (checklist step, «اطلاعات شخصی» page, review card
 * in seller detail, storefront badge) reads ONLY these three keys —
 * «فقط بتونیم از پنل مدیریت شخصی سازی کنیم».
 * Default commission = صفر.
 *
 * v0.46.0 — سقف کمیسیون: a master toggle + a Toman amount; when enabled,
 * the site commission NEVER exceeds the ceiling — no matter the source
 * (global percent/fixed, the seller's personal override or the active
 * plan's override). Enforced at the single choke point
 * Seller::commissionFor() so every settlement path (wallet credit, split
 * plan, BNPL settlement, slice-cancel fallback) is capped identically.
 */
class ShopsSettings extends Component
{
    use GuardsPermissions;
    use NotifiesOnValidation;

    protected static string $permission = 'admin.settings.shops';

    public bool $autoApprove = false;

    public bool $autoFreeSubscription = false;

    public string $commissionType = 'percent'; // percent | fixed

    public string $commissionValue = '0';

    /** سقف کمیسیون — ON/OFF (v0.46.0). */
    public bool $commissionCeilingEnabled = false;

    /** سقف کمیسیون — the Toman amount (string input, stored as int). */
    public string $commissionCeiling = '0';

    public bool $bumpEnabled = false;

    /* ── v0.53.0 — دورهٔ معرفی / آزمایشی / سقف منابع / وفاداری / یادآوری ── */
    public bool $introOfferEnabled = false;

    public string $introDays = '90';

    public string $introSlots = '100';

    public string $trialDays = '0';

    public string $freeSmsDaily = '20';

    public string $freeStorageMb = '200';

    public bool $loyaltyEnabled = false;

    public string $loyaltyPercent = '10';

    public string $loyaltyMinRenewals = '2';

    public string $nudgeInactiveDays = '7';

    /* ── v0.84.0 — «دریافت مدارک و مجوزها» (احراز هویت فروشنده) ── */

    /** کلید اصلی — وقتی خاموش است هیچ‌جا هیچ ردی از این قابلیت دیده نمی‌شود. */
    public bool $verificationEnabled = false;

    /** کدام فیلدهای اطلاعات شخصی اجباری‌اند (کلید => اجباری). */
    public array $verificationPersonal = [];

    /** لیست فیلدهای مدارک و مجوزها (توسط مدیر ساخته می‌شود). */
    public array $verificationDocuments = [];

    /**
     * v0.95.0 — متنِ راهنمای «عکس سلفی با کارت ملی» — خالی بودن یعنی
     * استفاده از متنِ پیش‌فرض (SellerIdentity::SELFIE_GUIDE_DEFAULT).
     */
    public string $selfieGuideText = '';

    /* ── فرم «افزودن مورد جدید» ── */
    public string $newDocLabel = '';

    public string $newDocType = 'text';

    public bool $newDocRequired = false;

    /* ── v0.88.0 — «استعلام‌ها»: یک کارت، یک سرویس‌دهنده (شاهراه)، دو چک‌باکس ──
     *
     * اصلاحِ صاحب سایت (v0.88.0): «نمیخواستم که قسمت استعلام‌ها (هویتی و
     * بانکی) را جدا کنی و نمیخواستم که یک پرووایدر استعلام جدید اضافه کنی،
     * اون پرووایدر شاهراه خودش هر دو کار رو انجام میده … پس پرووایدر نیر وب
     * رو حذف کن … یک کارد باشه که پرووایدر استعلام انتخاب بشه و بر اساس
     * پرووایدر فیلد های مورد نیاز را نمایش دهد و موارد استعلام های تطبیق
     * کد ملی و شمارهٔ موبایل و تطبیق کارت بانکی و کد ملی به صورت چک باکس
     * باشه یا رادیو باتون که بتونیم فعال و غیرفعال کنیم».
     *
     * یک سرویس‌دهنده (شاهراه) + یک کلید API مشترک؛ دو استعلام با چک‌باکس
     * لحظه‌ای فعال/غیرفعال می‌شوند و هرکدام آدرسِ API و «آزمایش اتصال»
     * خودش را دارد (فراخوانِ واقعی و هزینه‌دار با دادهٔ نمونهٔ مستندات).
     * ریشهٔ «سرویس موقتاً در دسترس نیست» هم همین‌جا در سرویس‌دهنده حل شد:
     * کلید حالا با هدرِ x-api-key به api.shahrah.dev می‌رود (کدِ قبلی
     * Bearer می‌فرستاد و پاسخِ «Invalid API Key» می‌گرفت).
     */

    /** کلید اصلی استعلام — خاموش یعنی هیچ استعلام هزینه‌داری در هیچ جایی زده نمی‌شود. */
    public bool $inquiryEnabled = false;

    /** استعلام «تطبیق کد ملی و شمارهٔ موبایل» (شاهکار) — چک‌باکسِ لحظه‌ای. */
    public bool $inquiryShahkarEnabled = true;

    /** سرویس‌دهندهٔ استعلام — مشترک بین هر دو استعلام (شاهراه). */
    public string $inquiryProvider = 'shahrah';

    /** کلید API سرویس‌دهندهٔ استعلام — مشترک بین هر دو استعلام. */
    public string $inquiryApiKey = '';

    /** آدرس API استعلام شاهکار — خالی = آدرس مستنداتِ پیش‌فرض سرویس‌دهنده. */
    public string $inquiryEndpoint = '';

    /** استعلام «تطبیق کارت بانکی و کد ملی» — چک‌باکسِ لحظه‌ای. */
    public bool $inquiryCardEnabled = false;

    /** آدرس API استعلام کارت — خالی = آدرس مستنداتِ پیش‌فرض سرویس‌دهنده. */
    public string $inquiryCardEndpoint = '';

    /** v0.89.0 — استعلام «تطبیق کد ملی و شماره شبا» — چک‌باکسِ لحظه‌ای. */
    public bool $inquiryShebaEnabled = false;

    /** v0.89.0 — آدرس API استعلام شبا — خالی = آدرس مستنداتِ پیش‌فرض سرویس‌دهنده. */
    public string $inquiryShebaEndpoint = '';

    public function mount(): void
    {
        $this->autoApprove = (bool) Setting::get('shops.auto_approve_seller', false);
        $this->autoFreeSubscription = (bool) Setting::get('shops.auto_free_subscription', false);
        $this->commissionType = (string) Setting::get('shops.commission_type', 'percent');
        $this->commissionType = in_array($this->commissionType, ['percent', 'fixed'], true) ? $this->commissionType : 'percent';
        $this->commissionValue = (string) (int) Setting::get('shops.commission_value', 0);
        $this->commissionCeilingEnabled = (bool) Setting::get('shops.commission_ceiling_enabled', false);
        $this->commissionCeiling = (string) (int) Setting::get('shops.commission_ceiling', 0);
        // v0.57.0 fix — this line previously read Setting::get('shops.bump_enabled',
        // 'shops.intro_offer_enabled', …) — a 4-arg call whose 2nd arg (the
        // DEFAULT) was the literal string 'shops.intro_offer_enabled', so a
        // missing key made bumpEnabled truthy regardless of the real toggle.
        $this->bumpEnabled = (bool) Setting::get('shops.bump_enabled', false);
        $this->introOfferEnabled = (bool) Setting::get('shops.intro_offer_enabled', false);
        $this->introDays = (string) (int) Setting::get('shops.intro_days', 90);
        $this->introSlots = (string) (int) Setting::get('shops.intro_slots', 100);
        $this->trialDays = (string) (int) Setting::get('shops.trial_days', 0);
        $this->freeSmsDaily = (string) (int) Setting::get('shops.free_sms_daily', 20);
        $this->freeStorageMb = (string) (int) Setting::get('shops.free_storage_mb', 200);
        $this->loyaltyEnabled = (bool) Setting::get('shops.loyalty_enabled', false);
        $this->loyaltyPercent = (string) (int) Setting::get('shops.loyalty_percent', 10);
        $this->loyaltyMinRenewals = (string) (int) Setting::get('shops.loyalty_min_renewals', 2);
        $this->nudgeInactiveDays = (string) (int) Setting::get('shops.nudge_inactive_days', 7);

        $this->verificationEnabled = SellerIdentity::enabled();
        $this->verificationPersonal = SellerIdentity::personalRequired();
        $this->verificationDocuments = SellerIdentity::documentFields();
        $this->selfieGuideText = SellerIdentity::selfieGuideText();

        $this->inquiryEnabled = IdentityInquiry::enabled();
        $this->inquiryShahkarEnabled = IdentityInquiry::serviceEnabled(IdentityInquiry::SERVICE_SHAHKAR);
        $this->inquiryProvider = IdentityInquiry::provider(IdentityInquiry::SERVICE_SHAHKAR);
        $this->inquiryApiKey = IdentityInquiry::apiKey(IdentityInquiry::SERVICE_SHAHKAR);
        $this->inquiryEndpoint = trim((string) Setting::get('shops.inquiry_shahrah_url', ''));
        $this->inquiryCardEnabled = IdentityInquiry::serviceEnabled(IdentityInquiry::SERVICE_CARD);
        $this->inquiryCardEndpoint = trim((string) Setting::get('shops.inquiry_card_url', ''));
        $this->inquiryShebaEnabled = IdentityInquiry::serviceEnabled(IdentityInquiry::SERVICE_SHEBA);
        $this->inquiryShebaEndpoint = trim((string) Setting::get('shops.inquiry_sheba_url', ''));
    }

    /* ═══════════ v0.85.0 — «در لحظه» رفتار کردن کلیدها ═══════════
     *
     * گزارش صاحب سایت: «فعال و غیرفعالش کار نمیکنه، وقتی فعال میشه باید
     * موارد مدارک و فیلد هایی که میخوایم رو در لحظه نمایش بده و وقتی
     * غیرفعال میشه در لحظه هم مخفی بشه» — علتش wire:model بدون .live بود
     * (تغییر فقط با درخواستِ بعدی اعمال می‌شد). حالا هر کلید بلافاصله
     * ذخیره و بخش‌های وابسته همان لحظه باز/بسته می‌شوند.
     */

    /** کلید اصلی — همان لحظه ذخیره و بخش فیلدها باز/بسته می‌شود. */
    public function updatedVerificationEnabled(bool $value): void
    {
        $pairs = ['shops.verification_enabled' => $value ? '1' : '0'];
        $snapshot = ActivityLogger::settingsSnapshot(array_keys($pairs));

        Setting::set('shops.verification_enabled', $value, 'boolean');
        SellerOnboarding::flushAll();

        ActivityLogger::logSettingsChanged('کلید «دریافت مدارک و مجوزها» '.($value ? 'روشن' : 'خاموش').' شد (ذخیرهٔ لحظه‌ای)', $snapshot, $pairs);

        $this->dispatch('panel-toast', type: 'success', message: $value
            ? 'قابلیت احراز هویت روشن شد — گام «تکمیل پروفایل» الان قدم اول چک‌لیست فروشندگان است. ✅'
            : 'قابلیت احراز هویت خاموش شد — صفحه و گام پروفایل از پنل فروشنده حذف شد. ✅');
    }

    /**
     * اجباری‌بودن فیلدهای اطلاعات شخصی — همان لحظه ذخیره می‌شود.
     * کلید تودرتو با مسیر کامل می‌آید (verificationPersonal.first_name)؛
     * ستِ کل آرایه هم ممکن است (بدون مسیر) — هر دو حالت پشتیبانی می‌شود.
     */
    public function updatedVerificationPersonal($value = null, $key = null): void
    {
        $leaf = is_string($key) && str_contains($key, '.') ? Str::after($key, 'verificationPersonal.') : null;
        $label = $leaf !== null && isset(SellerIdentity::PERSONAL_FIELDS[$leaf]) ? SellerIdentity::PERSONAL_FIELDS[$leaf] : null;

        $this->persistPersonalRequired();

        $this->dispatch('panel-toast', type: 'success', message: $label
            ? 'اجباری‌بودن «'.$label.'» ذخیره شد. ✅'
            : 'اجباری‌بودن فیلدهای اطلاعات شخصی ذخیره شد. ✅');
    }

    /** ذخیرهٔ فهرست مدارک مستقل از بقیهٔ تنظیمات (دکمهٔ داخل کارت). */
    public function saveDocuments(): void
    {
        $this->validateWithToast(fn () => $this->validate($this->documentRules(), $this->messages()));

        $this->persistDocuments();

        // v0.95.0 — متن راهنمای عکس سلفی با کارت ملی — خالی = متن پیش‌فرض
        $guide = trim($this->selfieGuideText);
        Setting::set(SellerIdentity::SELFIE_GUIDE_SETTING, $guide !== '' ? $guide : '', 'text');

        SellerOnboarding::flushAll();

        $this->dispatch('panel-toast', type: 'success', message: 'فیلدهای مدارک و مجوزها ذخیره شد. ✅');
    }

    /* ═══════════ v0.86.0 — «استعلام‌ها»: رفتارِ لحظه‌ای + اطلاعات سرویس‌دهنده ═══════════
     *
     * درخواست صاحب سایت: «در تنضیمات فروشنده در پنل مدیریت یک گزینه بزار
     * به اسم استعلام ها یا ... و بتونیم سرویس دهند را انتخاب کنیم و اطلاعات
     * لازم اون پرووایدر را وارد کنیم» — کلیدِ اصلی همان لحظه ذخیره می‌شود
     * (همان رفتارِ لحظه‌ایِ v0.85.0) و کلیدِ API با دکمهٔ خودِ کارت ذخیره
     * می‌شود. هیچ استعلامِ هزینه‌داری بدون این کلیدها زده نمی‌شود.
     */

    /** کلید اصلی استعلام — همان لحظه ذخیره می‌شود. */
    public function updatedInquiryEnabled(bool $value): void
    {
        $pairs = ['shops.inquiry_enabled' => $value ? '1' : '0'];
        $snapshot = ActivityLogger::settingsSnapshot(array_keys($pairs));

        Setting::set('shops.inquiry_enabled', $value, 'boolean');

        ActivityLogger::logSettingsChanged('کلید اصلی «استعلام‌ها» '.($value ? 'روشن' : 'خاموش').' شد (ذخیرهٔ لحظه‌ای)', $snapshot, $pairs);

        $this->dispatch('panel-toast', type: 'success', message: $value
            ? 'استعلام‌ها روشن شد — هر سرویسِ فعال، استعلامِ هزینه‌دار خودش را می‌گیرد. ✅'
            : 'استعلام‌ها خاموش شد — هیچ استعلام هزینه‌داری زده نمی‌شود و قفل‌های موجود به قفلِ خود می‌مانند. ✅');
    }

    /** کلید سرویس «شاهکار» — همان لحظه ذخیره می‌شود. */
    public function updatedInquiryShahkarEnabled(bool $value): void
    {
        $pairs = ['shops.inquiry_shahkar_enabled' => $value ? '1' : '0'];
        $snapshot = ActivityLogger::settingsSnapshot(array_keys($pairs));

        Setting::set('shops.inquiry_shahkar_enabled', $value, 'boolean');

        ActivityLogger::logSettingsChanged('سرویس «شاهکار (کد ملی و موبایل)» '.($value ? 'روشن' : 'خاموش').' شد (ذخیرهٔ لحظه‌ای)', $snapshot, $pairs);

        $this->dispatch('panel-toast', type: 'success', message: $value
            ? 'سرویس شاهکار روشن شد — کد ملی فروشندگان با شمارهٔ موبایلشان تطبیق داده می‌شود و پس از تأیید قفل می‌شود. ✅'
            : 'سرویس شاهکار خاموش شد — هنگام ذخیرهٔ «اطلاعات شخصی» استعلامی زده نمی‌شود. ✅');
    }

    /** کلید سرویس «تطبیق کارت و کد ملی» — همان لحظه ذخیره می‌شود. */
    public function updatedInquiryCardEnabled(bool $value): void
    {
        $pairs = ['shops.inquiry_card_enabled' => $value ? '1' : '0'];
        $snapshot = ActivityLogger::settingsSnapshot(array_keys($pairs));

        Setting::set('shops.inquiry_card_enabled', $value, 'boolean');

        ActivityLogger::logSettingsChanged('سرویس «تطبیق کارت بانکی و کد ملی» '.($value ? 'روشن' : 'خاموش').' شد (ذخیرهٔ لحظه‌ای)', $snapshot, $pairs);

        $this->dispatch('panel-toast', type: 'success', message: $value
            ? 'سرویس تطبیق کارت روشن شد — هنگام افزودن هر کارتِ تازه، مالکیت آن با کد ملی فروشنده استعلام می‌شود. ✅'
            : 'سرویس تطبیق کارت خاموش شد — کارت‌ها بدون استعلام ثبت می‌شوند. ✅');
    }

    /** v0.89.0 — کلید سرویس «تطبیق کد ملی و شماره شبا» — همان لحظه ذخیره می‌شود. */
    public function updatedInquiryShebaEnabled(bool $value): void
    {
        $pairs = ['shops.inquiry_sheba_enabled' => $value ? '1' : '0'];
        $snapshot = ActivityLogger::settingsSnapshot(array_keys($pairs));

        Setting::set('shops.inquiry_sheba_enabled', $value, 'boolean');

        ActivityLogger::logSettingsChanged('سرویس «تطبیق کد ملی و شماره شبا» '.($value ? 'روشن' : 'خاموش').' شد (ذخیرهٔ لحظه‌ای)', $snapshot, $pairs);

        $this->dispatch('panel-toast', type: 'success', message: $value
            ? 'سرویس تطبیق شبا روشن شد — هنگام افزودن هر کارتِ تازه، مالکیت شبا با کد ملی فروشنده استعلام می‌شود. ✅'
            : 'سرویس تطبیق شبا خاموش شد — شبای کارت‌ها بدون استعلام ثبت می‌شود. ✅');
    }

    /** تغییر سرویس‌دهندهٔ استعلام (مشترکِ هر دو استعلام) — همان لحظه ذخیره می‌شود. */
    public function updatedInquiryProvider(): void
    {
        if (! isset(IdentityInquiry::providersFor(IdentityInquiry::SERVICE_SHAHKAR)[$this->inquiryProvider])) {
            $this->inquiryProvider = IdentityInquiry::provider(IdentityInquiry::SERVICE_SHAHKAR);
        }

        Setting::set('shops.inquiry_provider', $this->inquiryProvider, 'text');

        $this->dispatch('panel-toast', type: 'success',
            message: 'سرویس‌دهندهٔ استعلام: '.IdentityInquiry::PROVIDERS[$this->inquiryProvider]['label'].' — ذخیره شد. ✅');
    }

    /** ذخیرهٔ اطلاعات سرویس‌دهندهٔ استعلام — کلیدِ مشترک + هر سه آدرسِ اختیاری. */
    public function saveInquiry(): void
    {
        $this->validateWithToast(fn () => $this->validate([
            'inquiryProvider' => ['required', 'in:'.implode(',', array_keys(IdentityInquiry::providersFor(IdentityInquiry::SERVICE_SHAHKAR)))],
            'inquiryApiKey' => ['nullable', 'string', 'max:500'],
            'inquiryEndpoint' => ['nullable', 'string', 'max:500', 'url'],
            'inquiryCardEndpoint' => ['nullable', 'string', 'max:500', 'url'],
            'inquiryShebaEndpoint' => ['nullable', 'string', 'max:500', 'url'],
        ], [
            'inquiryProvider.in' => 'سرویس‌دهندهٔ استعلام را انتخاب کنید.',
            'inquiryEndpoint.url' => 'آدرس API استعلام هویتی باید یک آدرس اینترنتی معتبر باشد (مثل https://…).',
            'inquiryCardEndpoint.url' => 'آدرس API استعلام بانکی باید یک آدرس اینترنتی معتبر باشد (مثل https://…).',
            'inquiryShebaEndpoint.url' => 'آدرس API استعلام شبا باید یک آدرس اینترنتی معتبر باشد (مثل https://…).',
        ]));

        $snapshot = ActivityLogger::settingsSnapshot(['shops.inquiry_provider', 'shops.inquiry_shahrah_key', 'shops.inquiry_shahrah_url', 'shops.inquiry_card_url', 'shops.inquiry_sheba_url']);

        Setting::set('shops.inquiry_provider', $this->inquiryProvider, 'text');
        Setting::set('shops.inquiry_shahrah_key', trim($this->inquiryApiKey), 'text');
        Setting::set('shops.inquiry_shahrah_url', trim($this->inquiryEndpoint), 'text');
        Setting::set('shops.inquiry_card_url', trim($this->inquiryCardEndpoint), 'text');
        Setting::set('shops.inquiry_sheba_url', trim($this->inquiryShebaEndpoint), 'text');

        ActivityLogger::logSettingsChanged('اطلاعات سرویس‌دهندهٔ استعلام ذخیره شد', $snapshot, [
            'shops.inquiry_provider' => $this->inquiryProvider,
            'shops.inquiry_shahrah_key' => $this->inquiryApiKey !== '' ? '(تنظیم شده)' : '(خالی)',
            'shops.inquiry_shahrah_url' => trim($this->inquiryEndpoint) !== '' ? trim($this->inquiryEndpoint) : '(پیش‌فرض)',
            'shops.inquiry_card_url' => trim($this->inquiryCardEndpoint) !== '' ? trim($this->inquiryCardEndpoint) : '(پیش‌فرض)',
            'shops.inquiry_sheba_url' => trim($this->inquiryShebaEndpoint) !== '' ? trim($this->inquiryShebaEndpoint) : '(پیش‌فرض)',
        ]);

        $this->dispatch('panel-toast', type: 'success', message: $this->inquiryApiKey !== ''
            ? 'اطلاعات سرویس‌دهندهٔ استعلام ذخیره شد — با دکمهٔ «آزمایش اتصال» سلامتِ هر سه سرویس را بسنجید. ✅'
            : 'اطلاعات سرویس‌دهندهٔ استعلام ذخیره شد (کلید API خالی است — استعلام فعلاً کار نمی‌کند). ⚠️');
    }

    /**
     * v0.88.0 — «آزمایش اتصال»: یک فراخوانِ واقعی و هزینه‌دار با دادهٔ
     * نمونهٔ مستندات، با همان مقادیری که همین حالا در فرم است (حتی قبل از
     * ذخیره) — پاسخِ خام گزارش می‌شود تا «سرویس موقتاً در دسترس نیست»
     * قابلِ تشخیص شود: کلیدِ نامعتبر، آدرسِ اشتباه یا قطعیِ اتصالِ سرور.
     */
    public function testInquiry(string $service): void
    {
        // کلید و سرویس‌دهنده مشترک است؛ فقط آدرسِ override برای هر استعلام جداست
        if ($service === IdentityInquiry::SERVICE_CARD) {
            $service = IdentityInquiry::SERVICE_CARD;
            $provider = $this->inquiryProvider;
            $key = $this->inquiryApiKey;
            $endpoint = $this->inquiryCardEndpoint;
        } elseif ($service === IdentityInquiry::SERVICE_SHEBA) {
            $service = IdentityInquiry::SERVICE_SHEBA;
            $provider = $this->inquiryProvider;
            $key = $this->inquiryApiKey;
            $endpoint = $this->inquiryShebaEndpoint;
        } else {
            $service = IdentityInquiry::SERVICE_SHAHKAR;
            $provider = $this->inquiryProvider;
            $key = $this->inquiryApiKey;
            $endpoint = $this->inquiryEndpoint;
        }

        $result = IdentityInquiry::test($service, $provider, $key, $endpoint);

        $label = IdentityInquiry::SERVICES[$service];

        if ($result['ok']) {
            $verdict = $result['matched']
                ? 'تطبیق = بله'
                : 'تطبیق = خیر (طبیعی است — دادهٔ نمونه به هیچ شخص واقعی تعلق ندارد؛ مهم این است که سرویس پاسخ داد و کلید سالم است)';

            $this->dispatch('panel-toast', type: 'success',
                message: 'آزمایش «'.$label.'» موفق بود (کد ۲۰۰) — '.$verdict.' ✅');

            return;
        }

        $detail = $result['status'] > 0
            ? 'کد پاسخ: '.$result['status']
            : 'بدون پاسخ از سرور';

        $body = trim((string) $result['body']) !== ''
            ? ' — پاسخ سرویس‌دهنده: '.mb_substr($result['body'], 0, 220)
            : '';

        $this->dispatch('panel-toast', type: 'error',
            message: 'آزمایش «'.$label.'» ناموفق بود ('.$detail.'): '.$result['message'].$body);
    }

    private function persistPersonalRequired(): void
    {
        $personalPairs = [];

        foreach (SellerIdentity::PERSONAL_FIELDS as $key => $label) {
            $personalPairs[$key] = (bool) ($this->verificationPersonal[$key] ?? SellerIdentity::PERSONAL_DEFAULTS[$key]);
        }

        $this->verificationPersonal = $personalPairs;

        Setting::set('shops.verification_personal', $personalPairs, 'json');
        SellerOnboarding::flushAll();
    }

    /** لیست مدارک را با پاک‌سازی دفاعی می‌نویسد (مشترک بین save و saveDocuments). */
    private function persistDocuments(): void
    {
        $cleanDocuments = collect($this->verificationDocuments)
            ->map(function ($row) {
                if (! is_array($row)) {
                    return null;
                }

                $label = trim((string) ($row['label'] ?? ''));
                $type = (string) ($row['type'] ?? 'text');

                if ($label === '' || ! isset(SellerIdentity::FIELD_TYPES[$type])) {
                    return null;
                }

                return [
                    'id' => (string) ($row['id'] ?? ''),
                    'label' => $label,
                    'type' => $type,
                    'required' => (bool) ($row['required'] ?? false),
                    'active' => (bool) ($row['active'] ?? true),
                ];
            })
            ->filter()
            ->values()
            ->all();

        // v0.95.0 — «عکس سلفی با کارت ملی» هرگز از لیستِ ذخیره‌شده حذف نمی‌شود
        // (حذفش یعنی دوباره‌سرِ جایش — ردیفِ پیش‌فرض). نمایش/اجباری‌بودنش با
        // همان دو کلیدِ فعال/اجباری کنترل می‌شود.
        $hasSelfie = false;

        foreach ($cleanDocuments as $row) {
            if (($row['id'] ?? null) === SellerIdentity::SELFIE_FIELD_ID) {
                $hasSelfie = true;

                break;
            }
        }

        if (! $hasSelfie) {
            $cleanDocuments[] = SellerIdentity::SELFIE_FIELD_DEFAULT;
        }

        $this->verificationDocuments = $cleanDocuments;
        Setting::set('shops.verification_documents', $cleanDocuments, 'json');
    }

    /** قواعد ولویدیشن فقط فیلدهای مدارک (کارت) — تایپ‌ها به‌صورت داینامیک از FIELD_TYPES. */
    private function documentRules(): array
    {
        return [
            'verificationDocuments' => ['array'],
            'verificationDocuments.*.label' => ['required', 'string', 'min:2', 'max:120'],
            'verificationDocuments.*.type' => ['required', 'in:'.implode(',', array_keys(SellerIdentity::FIELD_TYPES))],
            'verificationDocuments.*.required' => ['boolean'],
            'verificationDocuments.*.active' => ['boolean'],
        ];
    }

    /** «افزودن مورد جدید» در لیست مدارک و مجوزها — به لیستِ محلی می‌نشیند و با دکمهٔ ذخیره ثبت می‌شود. */
    public function addDocument(): void
    {
        $label = trim($this->newDocLabel);

        if ($label === '') {
            $this->addError('newDocLabel', 'عنوان مدرک یا مجوز را وارد کنید.');

            return;
        }

        if (mb_strlen($label) > 120) {
            $this->addError('newDocLabel', 'عنوان حداکثر ۱۲۰ کاراکتر است.');

            return;
        }

        if (! isset(SellerIdentity::FIELD_TYPES[$this->newDocType])) {
            $this->newDocType = 'text';
        }

        $this->verificationDocuments[] = [
            'id' => 'f'.substr((string) md5($label.'|'.$this->newDocType.'|'.microtime(true)), 0, 10),
            'label' => $label,
            'type' => $this->newDocType,
            'required' => $this->newDocRequired,
            'active' => true,
        ];

        $this->newDocLabel = '';
        $this->newDocType = 'text';
        $this->newDocRequired = false;
        $this->resetErrorBag('newDocLabel');
    }

    /** حذف یک فیلد از لیست محلی (با دکمهٔ ذخیره نهایی می‌شود). */
    public function removeDocument(int $index): void
    {
        if (isset($this->verificationDocuments[$index])) {
            unset($this->verificationDocuments[$index]);
            $this->verificationDocuments = array_values($this->verificationDocuments);
        }
    }

    public function updatedCommissionType(): void
    {
        $this->commissionValue = '0';
    }

    /** تغییر تایپ فیلد جدید نیمه‌ساخته — فقط همان فیلد را سالم نگه می‌دارد. */
    public function updatedNewDocType(): void
    {
        if (! isset(SellerIdentity::FIELD_TYPES[$this->newDocType])) {
            $this->newDocType = 'text';
        }
    }

    protected function rules(): array
    {
        return [
            'autoApprove' => ['boolean'],
            'autoFreeSubscription' => ['boolean'],
            'commissionType' => ['required', 'in:percent,fixed'],
            'commissionValue' => [
                'required',
                'integer',
                'min:0',
                $this->commissionType === 'percent' ? 'max:100' : 'max:999999999999',
            ],
            'commissionCeilingEnabled' => ['boolean'],
            'commissionCeiling' => [
                $this->commissionCeilingEnabled ? 'required' : 'nullable',
                'integer',
                'min:0',
                'max:999999999999',
            ],
            'bumpEnabled' => ['boolean'],
            'introOfferEnabled' => ['boolean'],
            'introDays' => ['required', 'integer', 'min:1', 'max:3650'],
            'introSlots' => ['required', 'integer', 'min:1', 'max:100000'],
            'trialDays' => ['required', 'integer', 'min:0', 'max:365'],
            'freeSmsDaily' => ['required', 'integer', 'min:0', 'max:1000'],
            'freeStorageMb' => ['required', 'integer', 'min:10', 'max:102400'],
            'loyaltyEnabled' => ['boolean'],
            'loyaltyPercent' => ['required', 'integer', 'min:1', 'max:90'],
            'loyaltyMinRenewals' => ['required', 'integer', 'min:1', 'max:50'],
            'nudgeInactiveDays' => ['required', 'integer', 'min:3', 'max:180'],

            'verificationEnabled' => ['boolean'],
            'verificationPersonal' => ['array'],
            'verificationPersonal.*' => ['boolean'],
            'verificationDocuments' => ['array'],
            'verificationDocuments.*.label' => ['required', 'string', 'min:2', 'max:120'],
            'verificationDocuments.*.type' => ['required', 'in:'.implode(',', array_keys(SellerIdentity::FIELD_TYPES))],
            'verificationDocuments.*.required' => ['boolean'],
            'verificationDocuments.*.active' => ['boolean'],

            'inquiryEnabled' => ['boolean'],
            'inquiryShahkarEnabled' => ['boolean'],
            'inquiryProvider' => ['required', 'in:'.implode(',', array_keys(IdentityInquiry::providersFor(IdentityInquiry::SERVICE_SHAHKAR)))],
            'inquiryApiKey' => ['nullable', 'string', 'max:500'],
            'inquiryEndpoint' => ['nullable', 'string', 'max:500', 'url'],
            'inquiryCardEnabled' => ['boolean'],
            'inquiryCardEndpoint' => ['nullable', 'string', 'max:500', 'url'],
            'inquiryShebaEnabled' => ['boolean'],
            'inquiryShebaEndpoint' => ['nullable', 'string', 'max:500', 'url'],
        ];
    }

    protected function messages(): array
    {
        return [
            'commissionValue.required' => 'مقدار کمیسیون را وارد کنید.',
            'commissionValue.integer' => 'مقدار کمیسیون باید عدد باشد.',
            'commissionValue.min' => 'کمیسیون نمی‌تواند منفی باشد.',
            'commissionValue.max' => 'درصد کمیسیون حداکثر ۱۰۰ است.',
            'commissionCeiling.required' => 'مبلغ سقف کمیسیون را وارد کنید.',
            'commissionCeiling.integer' => 'مبلغ سقف کمیسیون باید عدد باشد.',
            'commissionCeiling.min' => 'سقف کمیسیون نمی‌تواند منفی باشد.',
            'commissionCeiling.max' => 'مبلغ سقف کمیسیون بیش از حد بزرگ است.',
            'verificationDocuments.*.label.required' => 'عنوان هر مدرک را وارد کنید (یا آن را حذف کنید).',
            'verificationDocuments.*.label.min' => 'عنوان هر مدرک حداقل ۲ کاراکتر است.',
        ];
    }

    public function save(): void
    {
        $this->validateWithToast(fn () => $this->validate($this->rules(), $this->messages()));

        $pairs = [
            'shops.auto_approve_seller' => $this->autoApprove ? '1' : '0',
            'shops.auto_free_subscription' => $this->autoFreeSubscription ? '1' : '0',
            'shops.commission_type' => $this->commissionType,
            'shops.commission_value' => (int) $this->commissionValue,
            'shops.commission_ceiling_enabled' => $this->commissionCeilingEnabled ? '1' : '0',
            'shops.commission_ceiling' => (int) $this->commissionCeiling,
            'shops.bump_enabled' => $this->bumpEnabled ? '1' : '0',
        ];

        $snapshot = ActivityLogger::settingsSnapshot(array_keys($pairs));

        Setting::set('shops.auto_approve_seller', $this->autoApprove, 'boolean');
        Setting::set('shops.auto_free_subscription', $this->autoFreeSubscription, 'boolean');
        Setting::set('shops.commission_type', $this->commissionType, 'text');
        Setting::set('shops.commission_value', (int) $this->commissionValue, 'number');
        Setting::set('shops.commission_ceiling_enabled', $this->commissionCeilingEnabled, 'boolean');
        Setting::set('shops.commission_ceiling', (int) $this->commissionCeiling, 'number');
        Setting::set('shops.bump_enabled', $this->bumpEnabled, 'boolean');
        Setting::set('shops.intro_offer_enabled', $this->introOfferEnabled, 'boolean');
        Setting::set('shops.intro_days', (int) $this->introDays, 'number');
        Setting::set('shops.intro_slots', (int) $this->introSlots, 'number');
        Setting::set('shops.trial_days', (int) $this->trialDays, 'number');
        Setting::set('shops.free_sms_daily', (int) $this->freeSmsDaily, 'number');
        Setting::set('shops.free_storage_mb', (int) $this->freeStorageMb, 'number');
        Setting::set('shops.loyalty_enabled', $this->loyaltyEnabled, 'boolean');
        Setting::set('shops.loyalty_percent', (int) $this->loyaltyPercent, 'number');
        Setting::set('shops.loyalty_min_renewals', (int) $this->loyaltyMinRenewals, 'number');
        Setting::set('shops.nudge_inactive_days', (int) $this->nudgeInactiveDays, 'number');

        // v0.84.0/v0.85.0 — احراز هویت: کلید اصلی + اجباری‌بودن فیلدهای شخصی +
        // لیست مدارک؛ پاک‌سازی و نوشتن با همان هلپرهای مشترکِ ذخیرهٔ لحظه‌ای.
        $this->persistPersonalRequired();
        $this->persistDocuments();
        Setting::set('shops.verification_enabled', $this->verificationEnabled, 'boolean');

        // ادمین تازه فیلد اجباری اضافه/کم کرده — چک‌لیست همهٔ فروشندگان از
        // حقیقت تازه بخواند (کش ۶۰ ثانیه‌ای مرحلهٔ پروفایل بی‌اثر شود).
        SellerOnboarding::flushAll();

        ActivityLogger::logSettingsChanged('تنظیمات فروشگاه‌ها (تایید خودکار، اشتراک رایگان خودکار، کمیسیون سراسری، سقف کمیسیون، کلید نردبان و دریافت مدارک و مجوزها) ویرایش شد', $snapshot, $pairs);

        $this->dispatch('panel-toast', message: 'تنظیمات فروشگاه‌ها ذخیره شد. ✅', type: 'success');
    }

    public function render()
    {
        return view('livewire.admin.settings.shops-settings');
    }
}
