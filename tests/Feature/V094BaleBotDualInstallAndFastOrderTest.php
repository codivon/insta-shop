<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings\BaleSettings;
use App\Livewire\Customer\ProductLanding;
use App\Models\Admin;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\SmsTemplate;
use App\Support\Bale\BaleService;
use App\Support\Sms\SmsManager;
use App\Support\Sms\SmsMessage;
use App\Support\Sms\SmsTemplates;
use Database\Seeders\SmsTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\CreatesCheckoutFixtures;
use Tests\TestCase;

/**
 * v0.94.0 — سه درخواست صاحب سایت:
 *
 * ① «ربات بله» — پیام‌رسان بله به‌عنوان کانال دومِ اعلان‌ها: یک کلید فعال +
 *    توکن API + شناسهٔ گفتگو در صفحهٔ تنظیمات، و «پیام‌ها دقیقاً همون چیزی
 *    که در قالب‌های پیامک داریم» — هر قالبِ sms_templates یک کلید
 *    فعال/غیرفعال و متنِ ویرایش‌پذیرِ خودش را در صفحهٔ بله دارد و پیش‌فرض
 *    همان متن پیامک است. رله از یک نقطه (SmsManager::send) همهٔ رویدادها
 *    را می‌گیرد؛ مستقل از پیامک (خاموشیِ پیامکِ یک رویداد، پیامِ بله را
 *    نمی‌کُشد) و شکستِ بله هرگز جریانِ پیامک را نمی‌شکند.
 * ② نصب دوگانه PWA — scopeهای disjoint (/seller و /shop) + نام‌های صاحب
 *    سایت («Mallona» و «Mallona | فروشنده»): چکِ «همین برنامه نصب است» در
 *    کروم به scope نگاه می‌کند (Chromium 568841400) و scopeِ «/» مشترک،
 *    نصبِ اپ دوم را قفل می‌کرد.
 * ③ صفحهٔ خرید سریع — شلِ فokus‌شده: تب‌بار + فوتر + پیلِ بازگشتِ فروشنده
 *    پنهان، نوارِ «افزودن به سبد» چسبیده به لبهٔ پایین و صفحهٔ بازطراحی‌شده.
 */
class V094BaleBotDualInstallAndFastOrderTest extends TestCase
{
    use CreatesCheckoutFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new \ReflectionProperty(Setting::class, 'memo'))->setValue(null, null);
    }

    /* ───────────────────────── fixtures ───────────────────────── */

    private function enableBale(string $token = '123456789:test-token-abcdefghij-test-token-abcdefghij', string $chatId = '987654'): void
    {
        Setting::set('bale.enabled', '1');
        Setting::set('bale.token', $token);
        Setting::set('bale.chat_id', $chatId);
        BaleService::forgetSettings();
    }

    private function makePublishedProduct(): Product
    {
        $seller = Seller::create([
            'phone' => '09151112233',
            'instagram_username' => 'v94shop',
            'full_name' => 'فروشنده ۹۴',
            'status' => 'approved',
        ]);

        $this->activateShopSubscription($seller); // فروشگاهِ بدونِ اشتراک عمومی نیست

        Shop::create(['seller_id' => $seller->id, 'name' => 'فروشگاه ۹۴', 'status' => 'active']);

        return Product::create([
            'shop_id' => Shop::query()->where('seller_id', $seller->id)->firstOrFail()->id,
            'name' => 'کالای خرید سریع',
            'price' => 12000000,
            'stock' => 10,
            'status' => 'published',
            'type' => 'physical',
            'unit' => 'تعداد',
            'description' => 'مشخصات آزمایشی محصول خرید سریع',
        ]);
    }

    private function superAdmin(): Admin
    {
        $admin = Admin::query()->firstOrCreate(
            ['email' => 'v094-admin@local.test'],
            ['name' => 'مدیر آزمون ۹۴', 'password' => 'Adm!n-Test-1405'],
        );

        if (! $admin->is_super) {
            $admin->forceFill(['is_super' => true])->save();
        }

        return $admin;
    }

    /* ───────────────────────── ① رلهٔ بله ───────────────────────── */

    public function test_bale_relay_sends_the_rendered_sms_text_when_configured(): void
    {
        $this->seed(SmsTemplateSeeder::class);
        $this->enableBale();

        $tpl = SmsTemplate::query()->where('key', 'subscription.reminder')->firstOrFail();
        $this->assertTrue($tpl->bale_enabled); // پیش‌فرض: روشن
        $this->assertNull($tpl->bale_body); // پیش‌فرض: متنِ پیامک

        Http::fake(['tapi.bale.ai/*' => Http::response(['ok' => true], 200)]);

        SmsTemplates::send('subscription.reminder', '09120000000', ['plan' => 'طلایی', 'days' => '۳', 'date' => '۱۰ دی'], 'seller');

        Http::assertSent(function ($request) {
            return str_starts_with($request->url(), 'https://tapi.bale.ai/bot123456789:')
                && str_ends_with($request->url(), '/sendMessage')
                && $request->data()['chat_id'] === '987654'
                && str_contains($request->data()['text'], 'طلایی')
                && str_contains($request->data()['text'], 'Mallona');
        });
    }

    public function test_bale_relay_stays_silent_when_master_switch_is_off(): void
    {
        $this->seed(SmsTemplateSeeder::class);
        Setting::set('bale.token', '123456789:test-token-abcdefghij');
        Setting::set('bale.chat_id', '987654');
        BaleService::forgetSettings();

        Http::fake(['tapi.bale.ai/*' => Http::response(['ok' => true], 200)]);

        SmsTemplates::send('subscription.reminder', '09120000000', ['plan' => 'x', 'days' => '۱', 'date' => 'y'], 'seller');

        Http::assertNothingSent();
    }

    public function test_bale_relay_stays_silent_when_the_template_toggle_is_off(): void
    {
        $this->seed(SmsTemplateSeeder::class);
        $this->enableBale();

        SmsTemplate::query()->where('key', 'subscription.reminder')->update(['bale_enabled' => false]);
        SmsTemplates::flush('subscription.reminder');

        Http::fake(['tapi.bale.ai/*' => Http::response(['ok' => true], 200)]);

        SmsTemplates::send('subscription.reminder', '09120000000', ['plan' => 'x', 'days' => '۱', 'date' => 'y'], 'seller');

        Http::assertNothingSent();
    }

    public function test_bale_relay_uses_the_admin_edited_bale_body_when_present(): void
    {
        $this->seed(SmsTemplateSeeder::class);
        $this->enableBale();

        SmsTemplate::query()->where('key', 'subscription.reminder')->update([
            'bale_body' => 'متنِ مخصوص بله — {plan} تا {days} دیگر',
        ]);
        SmsTemplates::flush('subscription.reminder');

        Http::fake(['tapi.bale.ai/*' => Http::response(['ok' => true], 200)]);

        SmsTemplates::send('subscription.reminder', '09120000000', ['plan' => 'دورهٔ آزمایشی', 'days' => '۷', 'date' => 'x'], 'seller');

        Http::assertSent(function ($request) {
            $text = $request->data()['text'];

            return str_contains($text, 'متنِ مخصوص بله — دورهٔ آزمایشی تا ۷ دیگر');
        });
    }

    public function test_bale_relay_is_independent_of_the_sms_toggle(): void
    {
        $this->seed(SmsTemplateSeeder::class);
        $this->enableBale();

        // پیامکِ این رویداد خاموش — بله باید همچنان پیام بدهد
        SmsTemplate::query()->where('key', 'subscription.reminder')->update(['enabled' => false]);
        SmsTemplates::flush('subscription.reminder');

        Http::fake(['tapi.bale.ai/*' => Http::response(['ok' => true], 200)]);

        $result = SmsTemplates::send('subscription.reminder', '09120000000', ['plan' => 'x', 'days' => '۱', 'date' => 'y'], 'seller');

        // پیامک: skipped + نتیجهٔ صادقانه
        $this->assertFalse($result->ok);
        $this->assertDatabaseHas('sms_logs', [
            'template' => 'subscription.reminder',
            'status' => 'skipped',
        ]);

        // بله: پیام واقعی از متنِ قالبِ رجیستری
        Http::assertSent(fn ($request) => str_contains($request->data()['text'], 'Mallona'));
    }

    public function test_bale_relay_never_runs_for_the_explicit_log_driver(): void
    {
        $this->seed(SmsTemplateSeeder::class);
        $this->enableBale();

        Http::fake(['tapi.bale.ai/*' => Http::response(['ok' => true], 200)]);

        $message = SmsTemplates::make('subscription.reminder', '09120000000', ['plan' => 'x', 'days' => '۱', 'date' => 'y'], 'admin');

        app(SmsManager::class)->send($message, 'log');

        Http::assertNothingSent();
    }

    public function test_a_bale_failure_never_breaks_the_sms_flow(): void
    {
        $this->seed(SmsTemplateSeeder::class);
        $this->enableBale();

        Http::fake(['tapi.bale.ai/*' => Http::response(['ok' => false, 'description' => 'Unauthorized'], 401)]);

        $result = SmsTemplates::send('subscription.reminder', '09120000000', ['plan' => 'x', 'days' => '۱', 'date' => 'y'], 'seller');

        // پیامک از مسیرِ لاگ، سلامت؛ شکستِ بله فقط لاگ + وضعیتِ آخر
        $this->assertTrue($result->ok);
        $this->assertDatabaseHas('sms_logs', ['template' => 'subscription.reminder', 'status' => 'sent']);

        $last = BaleService::lastSend();
        $this->assertNotNull($last);
        $this->assertFalse($last['ok']);
        $this->assertSame('Unauthorized', $last['error']);
    }

    public function test_discover_chat_id_reads_the_bots_get_updates(): void
    {
        Setting::set('bale.token', '123456789:test-token-abcdefghij');
        BaleService::forgetSettings();

        Http::fake(['tapi.bale.ai/*' => Http::response([
            'ok' => true,
            'result' => [
                ['message' => ['chat' => ['id' => 551234, 'first_name' => 'مهدی']]],
            ],
        ], 200)]);

        $result = BaleService::discoverChatId();

        $this->assertTrue($result['ok']);
        $this->assertSame('551234', $result['chat_id']);
        $this->assertSame('مهدی', $result['title']);
    }

    public function test_raw_text_sends_without_a_template_are_never_relayed(): void
    {
        $this->enableBale();

        Http::fake(['tapi.bale.ai/*' => Http::response(['ok' => true], 200)]);

        app(SmsManager::class)->send(SmsMessage::make('09120000000')->text('پیام بدون قالب')->panel('admin'));

        Http::assertNothingSent();
    }

    /* ───────────────────────── صفحهٔ ادمینِ بله ───────────────────────── */

    public function test_bale_page_renders_inside_the_settings_hub(): void
    {
        $this->seed(SmsTemplateSeeder::class);

        $this->actingAs($this->superAdmin(), 'admin')
            ->get('/admin/settings?tab=bale')
            ->assertOk()
            ->assertSee('ربات بله')
            ->assertSee('کلید API ربات')
            ->assertSee('شناسهٔ گفتگو');
    }

    public function test_bale_connection_save_keeps_the_token_secret_and_validates(): void
    {
        $validToken = '123456789:test-token-abcdefghij-test-token-abcdefghij';

        $component = Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(BaleSettings::class)
            ->set('token', 'نه-یک-توکن-درست')
            ->set('chatId', '987654')
            ->call('saveConnection');

        $component->assertHasErrors(['token']);
        $this->assertNull(Setting::get('bale.token'));

        $component->set('token', $validToken)->call('saveConnection');

        $this->assertSame($validToken, (string) Setting::get('bale.token'));
        $this->assertSame('987654', (string) Setting::get('bale.chat_id'));

        // توکن هرگز به snapshot برنمی‌گردد (فقط نوشتنی)
        $component->assertSet('token', '');
    }

    public function test_bale_master_toggle_persists_and_forgets_the_memo(): void
    {
        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(BaleSettings::class)
            ->call('toggleEnabled');

        $this->assertSame('1', (string) Setting::get('bale.enabled'));
        $this->assertTrue(BaleService::enabled());

        Livewire::actingAs($this->superAdmin(), 'admin')
            ->test(BaleSettings::class)
            ->call('toggleEnabled');

        $this->assertSame('0', (string) Setting::get('bale.enabled'));
        $this->assertFalse(BaleService::enabled());
    }

    public function test_bale_template_edit_and_default_restoration(): void
    {
        $this->seed(SmsTemplateSeeder::class);

        $tpl = SmsTemplate::query()->where('key', 'subscription.reminder')->firstOrFail();

        $component = Livewire::actingAs($this->superAdmin(), 'admin')->test(BaleSettings::class);

        $component->call('openEdit', $tpl->id)
            ->set('editBody', 'متنِ ویرایش‌شدهٔ بله {plan}')
            ->set('editEnabled', true)
            ->call('saveTemplate');

        $tpl->refresh();
        $this->assertSame('متنِ ویرایش‌شدهٔ بله {plan}', $tpl->bale_body);
        $this->assertTrue($tpl->bale_enabled);

        // ذخیرهٔ متنِ خالی = بازگشت به پیش‌فرض (متنِ پیامک)
        $component->call('openEdit', $tpl->id)
            ->set('editBody', '')
            ->call('saveTemplate');

        $tpl->refresh();
        $this->assertNull($tpl->bale_body);
    }

    /* ───────────────────────── ② PWA دوگانه ───────────────────────── */

    public function test_seller_manifest_has_the_owner_titles_and_disjoint_scope(): void
    {
        $response = $this->get('/pwa/manifest/seller')->assertOk();

        $response->assertHeader('Content-Type', 'application/manifest+json; charset=utf-8');

        $payload = $response->json();

        $this->assertSame('Mallona | فروشنده', $payload['name']);
        $this->assertSame('Mallona | فروشنده', $payload['short_name']);
        $this->assertSame('/seller/', $payload['id']);
        $this->assertSame('/seller?source=pwa', $payload['start_url']);
        $this->assertSame('/seller', $payload['scope']);
        $this->assertSame('/pwa/icons/seller-512.png', $payload['icons'][1]['src']);
    }

    public function test_customer_manifest_has_the_owner_titles_and_disjoint_scope(): void
    {
        $payload = $this->get('/pwa/manifest/customer')->assertOk()->json();

        $this->assertSame('Mallona', $payload['name']);
        $this->assertSame('Mallona', $payload['short_name']);
        $this->assertSame('/shop/', $payload['id']);
        $this->assertSame('/shop?source=pwa', $payload['start_url']);
        $this->assertSame('/shop', $payload['scope']);
        $this->assertSame('/pwa/icons/customer-512.png', $payload['icons'][1]['src']);
    }

    public function test_the_two_manifest_scopes_never_overlap(): void
    {
        $seller = $this->get('/pwa/manifest/seller')->json();
        $customer = $this->get('/pwa/manifest/customer')->json();

        // ریشهٔ قفلِ نصبِ دوگانه: scopeِ «/» مشترک
        $this->assertNotSame('/', $seller['scope']);
        $this->assertNotSame('/', $customer['scope']);
        $this->assertNotSame($seller['scope'], $customer['scope']);

        // هر start_url داخلِ scopeِ خودش و بیرونِ scopeِ دیگری
        $sellerPath = '/seller';
        $customerPath = '/shop';
        $this->assertTrue(str_starts_with($seller['start_url'], $seller['scope']));
        $this->assertTrue(str_starts_with($customer['start_url'], $customer['scope']));
        $this->assertFalse(str_starts_with($sellerPath, $customer['scope']));
        $this->assertFalse(str_starts_with($customerPath, $seller['scope']));

        // هویت‌های متمایز
        $this->assertNotSame($seller['id'], $customer['id']);
    }

    public function test_admin_manifest_declares_its_own_scope(): void
    {
        $payload = json_decode((string) file_get_contents(public_path('manifest.json')), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('/admin', $payload['scope']);
        $this->assertSame('/admin/', $payload['id']);
    }

    public function test_pwa_icon_files_ship_with_the_new_logo(): void
    {
        foreach ([
            'pwa/icons/customer-192.png', 'pwa/icons/customer-512.png',
            'pwa/icons/customer-maskable-512.png', 'pwa/icons/customer-180.png',
            'pwa/icons/seller-192.png', 'pwa/icons/seller-512.png',
            'pwa/icons/seller-maskable-512.png', 'pwa/icons/seller-180.png',
        ] as $file) {
            $this->assertFileExists(public_path($file));
        }
    }

    public function test_ios_home_screen_labels_mirror_the_owner_titles(): void
    {
        $head = (string) file_get_contents(resource_path('views/partials/pwa-head.blade.php'));

        $this->assertStringContainsString('apple-mobile-web-app-title" content="{{ $pwaAppName.\' | فروشنده\' }}"', $head);
    }

    /* ───────────────────────── ③ خرید سریع ───────────────────────── */

    public function test_fast_order_landing_hides_the_tab_bar_and_pins_the_cta(): void
    {
        $product = $this->makePublishedProduct();

        $response = $this->get('/p/'.$product->id)->assertOk();

        // تب‌بار و فوترِ فروشگاه در این صفحه نیستند (شلِ فokus‌شده)
        $response->assertDontSee('data-ip-tabs', false);
        $response->assertDontSee('trust-badges', false);

        // نوارِ CTA چسبیده به لبهٔ پایین + دکمهٔ افزودن
        $response->assertSee('افزودن مستقیم به سبد');
        $response->assertSee('pb-[calc(0.75rem+env(safe-area-inset-bottom))]', false);
        $response->assertSee('مشخصات آزمایشی محصول');
    }

    public function test_fast_order_landing_still_adds_to_cart(): void
    {
        $product = $this->makePublishedProduct();

        Livewire::test(ProductLanding::class, ['productId' => $product->id])
            ->call('addToCart')
            ->assertDispatched('cart-changed');

        $line = CartItem::query()->where('product_id', $product->id)->firstOrFail();
        $this->assertSame(1, (int) $line->quantity);
    }
}
