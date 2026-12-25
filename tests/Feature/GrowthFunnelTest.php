<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings\ShopsSettings;
use App\Models\Admin;
use App\Models\GrowthEvent;
use App\Models\Plan;
use App\Models\Seller;
use App\Models\SellerNotification;
use App\Models\SellerSubscription;
use App\Models\Setting;
use App\Models\Wallet;
use App\Support\FreeTier;
use App\Support\Growth;
use App\Support\Sms\SmsTemplates;
use App\Support\Subscription\SubscriptionService;
use Database\Seeders\SmsTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use ReflectionProperty;
use Tests\CreatesCheckoutFixtures;
use Tests\TestCase;

/**
 * v0.53.0 — «رشد، دورهٔ معرفی و نگهداشت» — the growth wave:
 *
 * ① the acquisition FUNNEL (landing_view → cta_click → seller_registered →
 *    shop_created → first_product → first_order) records once-per-session/
 *    seller, the anonymous events dedupe per session per day;
 * ② the WELCOME campaigns — «۹۰ روز رایگان برای اولین فروشگاه‌ها» with a
 *    hard slot budget, then the follow-up trial days, then the legacy
 *    auto-free toggle (strict precedence, never replacing a running sub);
 * ③ LOYALTY pricing — the Nth wallet renewal after the configured threshold
 *    pays a percent discount (admin gifts never count toward loyalty);
 * ④ the FREE-TIER guards — SMS to a free-tier seller beyond the daily cap
 *    is diverted to the log driver (OTP never capped), storage uploads
 *    beyond the MB cap are refused.
 */
class GrowthFunnelTest extends TestCase
{
    use CreatesCheckoutFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resetModelStaticMemos();

        $memo = new ReflectionProperty(Setting::class, 'memo');
        $memo->setValue(null, null);
    }

    /* ───────────────── ① funnel events ───────────────── */

    public function test_anonymous_funnel_events_dedupe_per_session_per_day(): void
    {
        // the landing controller records the first step
        $this->get(route('landing'))->assertOk();
        $this->get(route('landing'))->assertOk();

        $this->assertSame(1, GrowthEvent::query()->where('event', Growth::LANDING_VIEW)->count());

        // CTA beacon (same session, once per day)
        $this->post(route('growth.cta'))->assertNoContent($status = 204);
        $this->post(route('growth.cta'))->assertNoContent(204);

        $this->assertSame(1, GrowthEvent::query()->where('event', Growth::CTA_CLICK)->count());
        $this->assertSame(1, GrowthEvent::query()->where('event', Growth::LANDING_VIEW)->count());
    }

    public function test_seller_milestones_record_once(): void
    {
        $seller = Seller::create([
            'phone' => '989121111111',
            'instagram_username' => 'funnel_tester',
            'status' => 'approved',
        ]);

        Growth::trackSeller(Growth::SELLER_REGISTERED, $seller);
        Growth::trackSeller(Growth::SELLER_REGISTERED, $seller);

        $this->assertSame(1, GrowthEvent::query()->where('event', Growth::SELLER_REGISTERED)->count());

        Growth::trackSeller(Growth::FIRST_ORDER, $seller);
        Growth::trackSeller(Growth::FIRST_ORDER, $seller);

        $this->assertSame(1, GrowthEvent::query()->where('event', Growth::FIRST_ORDER)->count());
    }

    public function test_funnel_events_carry_seller_link_for_milestones(): void
    {
        $seller = Seller::create([
            'phone' => '989122222222',
            'instagram_username' => 'funnel_link',
            'status' => 'approved',
        ]);

        Growth::trackSeller(Growth::SHOP_CREATED, $seller);

        $row = GrowthEvent::query()->where('event', Growth::SHOP_CREATED)->first();

        $this->assertNotNull($row);
        $this->assertSame($seller->id, $row->seller_id);
        $this->assertNotSame('', (string) $row->visitor_token);
    }

    /* ───────────────── ② welcome campaigns ───────────────── */

    private function freePlan(): Plan
    {
        return Plan::query()->create([
            'title' => 'رایگان',
            'duration_days' => 30,
            'price' => 0,
            'is_active' => true,
            'sort' => 1,
        ]);
    }

    public function test_intro_campaign_granted_with_slots_and_custom_duration(): void
    {
        $this->freePlan();

        Setting::set('shops.intro_offer_enabled', true, 'boolean');
        Setting::set('shops.intro_days', 90, 'number');
        Setting::set('shops.intro_slots', 2, 'number');
        Setting::set('shops.trial_days', 0, 'number');

        $seller = Seller::create(['phone' => '989123333301', 'instagram_username' => 'intro_a', 'status' => 'approved']);

        $row = SubscriptionService::grantWelcome($seller);

        $this->assertNotNull($row);
        $this->assertSame(SellerSubscription::CAMPAIGN_INTRO, $row->campaign);
        $this->assertSame(90, (int) $row->starts_at->diffInDays($row->ends_at));

        // second seller — slot 2 of 2
        $sellerB = Seller::create(['phone' => '989123333302', 'instagram_username' => 'intro_b', 'status' => 'approved']);
        $rowB = SubscriptionService::grantWelcome($sellerB);
        $this->assertNotNull($rowB);

        // third seller — slots exhausted → NO intro, NO trial configured → nothing
        $sellerC = Seller::create(['phone' => '989123333303', 'instagram_username' => 'intro_c', 'status' => 'approved']);
        $this->assertNull(SubscriptionService::grantWelcome($sellerC));
        $this->assertNull(SellerSubscription::activeFor($sellerC->id));
    }

    public function test_trial_granted_when_intro_disabled_or_slots_exhausted(): void
    {
        $this->freePlan();

        Setting::set('shops.intro_offer_enabled', false, 'boolean');
        Setting::set('shops.trial_days', 14, 'number');

        $seller = Seller::create(['phone' => '989123333304', 'instagram_username' => 'trial_a', 'status' => 'approved']);

        $row = SubscriptionService::grantWelcome($seller);

        $this->assertNotNull($row);
        $this->assertSame(SellerSubscription::CAMPAIGN_TRIAL, $row->campaign);
        $this->assertSame(14, (int) $row->starts_at->diffInDays($row->ends_at));

        // a seller WITH a running sub is never touched
        $sellerB = Seller::create(['phone' => '989123333305', 'instagram_username' => 'trial_b', 'status' => 'approved']);
        SellerSubscription::create([
            'seller_id' => $sellerB->id,
            'plan_id' => null,
            'starts_at' => now(),
            'ends_at' => now()->addDays(10),
            'price_paid' => 0,
            'source' => SellerSubscription::SOURCE_ADMIN,
            'is_trial' => false,
        ]);

        $this->assertNull(SubscriptionService::grantWelcome($sellerB));
    }

    /* ───────────────── ③ loyalty pricing ───────────────── */

    public function test_loyalty_discount_applies_after_min_renewals(): void
    {
        Setting::set('shops.loyalty_enabled', true, 'boolean');
        Setting::set('shops.loyalty_percent', 10, 'number');
        Setting::set('shops.loyalty_min_renewals', 2, 'number');

        $plan = Plan::query()->create([
            'title' => 'ماهانه', 'duration_days' => 30, 'price' => 100000,
            'is_active' => true, 'sort' => 2,
        ]);

        $seller = Seller::create(['phone' => '989123333306', 'instagram_username' => 'loyal', 'status' => 'approved']);

        // first two purchases: full price (ordinal 1, 2 < min 2... ordinal
        // = past purchases + 1; discount starts when past >= 2)
        [$price1] = SubscriptionService::priceWithLoyalty($seller, $plan);
        $this->assertSame(100000, $price1);

        SellerSubscription::create(['seller_id' => $seller->id, 'plan_id' => $plan->id, 'starts_at' => now()->subDays(60), 'ends_at' => now()->subDays(30), 'price_paid' => 100000, 'source' => SellerSubscription::SOURCE_WALLET, 'is_trial' => false]);
        SellerSubscription::create(['seller_id' => $seller->id, 'plan_id' => $plan->id, 'starts_at' => now()->subDays(30), 'ends_at' => now()->subDays(5), 'price_paid' => 100000, 'source' => SellerSubscription::SOURCE_WALLET, 'is_trial' => false]);

        // third purchase = 10% off
        [$price3, $percent, $ordinal] = SubscriptionService::priceWithLoyalty($seller, $plan);

        $this->assertSame(90000, $price3);
        $this->assertSame(10, $percent);
        $this->assertSame(3, $ordinal);

        // admin grants must NOT count toward loyalty
        $sellerB = Seller::create(['phone' => '989123333307', 'instagram_username' => 'not_loyal', 'status' => 'approved']);
        SellerSubscription::create(['seller_id' => $sellerB->id, 'plan_id' => $plan->id, 'starts_at' => now()->subDays(10), 'ends_at' => now()->subDays(2), 'price_paid' => 0, 'source' => SellerSubscription::SOURCE_ADMIN, 'is_trial' => false]);
        SellerSubscription::create(['seller_id' => $sellerB->id, 'plan_id' => $plan->id, 'starts_at' => now()->subDays(2), 'ends_at' => now(), 'price_paid' => 0, 'source' => SellerSubscription::SOURCE_ADMIN, 'is_trial' => false]);
        SellerSubscription::create(['seller_id' => $sellerB->id, 'plan_id' => $plan->id, 'starts_at' => now(), 'ends_at' => now()->addDays(30), 'price_paid' => 0, 'source' => SellerSubscription::SOURCE_ADMIN, 'is_trial' => false]);

        [$priceAdmin] = SubscriptionService::priceWithLoyalty($sellerB, $plan);
        $this->assertSame(100000, $priceAdmin);
    }

    public function test_wallet_purchase_charges_loyalty_discounted_price(): void
    {
        Setting::set('shops.loyalty_enabled', true, 'boolean');
        Setting::set('shops.loyalty_percent', 50, 'number');
        Setting::set('shops.loyalty_min_renewals', 1, 'number');

        $plan = Plan::query()->create([
            'title' => 'ماهانه', 'duration_days' => 30, 'price' => 100000,
            'is_active' => true, 'sort' => 3,
        ]);

        $seller = Seller::create(['phone' => '989123333308', 'instagram_username' => 'loyal_buy', 'status' => 'approved']);

        // one prior wallet purchase → next one is discounted
        SellerSubscription::create(['seller_id' => $seller->id, 'plan_id' => $plan->id, 'starts_at' => now()->subDays(40), 'ends_at' => now()->subDays(10), 'price_paid' => 100000, 'source' => SellerSubscription::SOURCE_WALLET, 'is_trial' => false]);

        Wallet::query()->create(['seller_id' => $seller->id])->forceFill(['balance' => 60000])->save();

        [$ok, $row, $error] = SubscriptionService::purchaseFromWallet($seller, $plan);

        $this->assertTrue($ok, (string) $error);
        $this->assertSame(50000, (int) $row->price_paid); // 50% off
        $this->assertSame(10000, (int) Wallet::query()->where('seller_id', $seller->id)->value('balance')); // 60000 - 50000
    }

    /* ───────────────── ④ free-tier guards ───────────────── */

    private function grantIntro(Seller $seller): SellerSubscription
    {
        return SellerSubscription::create([
            'seller_id' => $seller->id,
            'plan_id' => $this->freePlan()->id,
            'starts_at' => now(),
            'ends_at' => now()->addDays(90),
            'price_paid' => 0,
            'source' => SellerSubscription::SOURCE_AUTO,
            'campaign' => SellerSubscription::CAMPAIGN_INTRO,
            'is_trial' => false,
        ]);
    }

    public function test_free_tier_detection_and_sms_diversion(): void
    {
        $seller = Seller::create(['phone' => '989123333309', 'instagram_username' => 'free_sms', 'status' => 'approved']);
        $this->grantIntro($seller);

        $this->assertTrue(FreeTier::sellerIsFree($seller));

        // OTP is NEVER diverted
        $this->assertFalse(FreeTier::smsShouldDivert($seller->phone, 'otp_login'));

        Setting::set('shops.free_sms_daily', 1, 'number');

        // first operational SMS fits the cap → not diverted
        $this->assertFalse(FreeTier::smsShouldDivert($seller->phone, 'subscription.reminder'));

        // a REAL send happens (log driver records the audit row)…
        $this->seed(SmsTemplateSeeder::class);
        SmsTemplates::send('subscription.reminder', $seller->phone, ['plan' => 'x', 'days' => '۲', 'date' => 'y'], 'seller');

        // …second one exceeds the cap (cap=1) → diverted to log
        $this->assertTrue(FreeTier::smsShouldDivert($seller->phone, 'seller.inactive'));

        // a PAID seller is never diverted
        $paid = Seller::create(['phone' => '989123333310', 'instagram_username' => 'paid_sms', 'status' => 'approved']);
        SellerSubscription::create(['seller_id' => $paid->id, 'plan_id' => null, 'starts_at' => now(), 'ends_at' => now()->addDays(30), 'price_paid' => 50000, 'source' => SellerSubscription::SOURCE_WALLET, 'is_trial' => false]);

        $this->assertFalse(FreeTier::sellerIsFree($paid));
        $this->assertFalse(FreeTier::smsShouldDivert($paid->phone, 'seller.inactive'));
    }

    public function test_free_tier_storage_cap_refuses_uploads(): void
    {
        Setting::set('shops.free_storage_mb', 1, 'number'); // 1 MB cap

        $shop = $this->createShopFixture()['shop'];

        // a 2 MB «file» exceeds the 1 MB cap for a free-tier seller
        $seller = $shop->seller;
        $this->grantIntro($seller);
        $this->assertTrue(FreeTier::sellerIsFree($seller));
        $this->assertTrue(FreeTier::storageExceedsCap($shop, 2 * 1024 * 1024));

        // a tiny file fits
        $this->assertFalse(FreeTier::storageExceedsCap($shop, 1024));

        // a PAID seller has no cap at all — like the real grant() the intro
        // row is CLOSED the moment the paid plan activates
        SellerSubscription::query()->where('seller_id', $seller->id)->where('campaign', SellerSubscription::CAMPAIGN_INTRO)->update(['ends_at' => now()]);
        SellerSubscription::create(['seller_id' => $seller->id, 'plan_id' => null, 'starts_at' => now(), 'ends_at' => now()->addDays(30), 'price_paid' => 50000, 'source' => SellerSubscription::SOURCE_WALLET, 'is_trial' => false]);
        $this->assertFalse(FreeTier::storageExceedsCap($shop, 99 * 1024 * 1024));
    }

    public function test_shops_settings_persists_growth_fields(): void
    {
        $admin = Admin::query()->create([
            'name' => 'مدیر تست',
            'email' => 'growth-test@example.com',
            'password' => 'secret1234',
        ]);
        $admin->forceFill(['is_super' => true])->save();

        $this->actingAs($admin, 'admin');

        Livewire::test(ShopsSettings::class)
            ->set('introOfferEnabled', true)
            ->set('introDays', '90')
            ->set('introSlots', '75')
            ->set('trialDays', '14')
            ->set('freeSmsDaily', '10')
            ->set('freeStorageMb', '150')
            ->set('loyaltyEnabled', true)
            ->set('loyaltyPercent', '15')
            ->set('loyaltyMinRenewals', '3')
            ->set('nudgeInactiveDays', '5')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue((bool) Setting::get('shops.intro_offer_enabled'));
        $this->assertSame(90, (int) Setting::get('shops.intro_days'));
        $this->assertSame(75, (int) Setting::get('shops.intro_slots'));
        $this->assertSame(14, (int) Setting::get('shops.trial_days'));
        $this->assertSame(10, (int) Setting::get('shops.free_sms_daily'));
        $this->assertSame(150, (int) Setting::get('shops.free_storage_mb'));
        $this->assertTrue((bool) Setting::get('shops.loyalty_enabled'));
        $this->assertSame(15, (int) Setting::get('shops.loyalty_percent'));
        $this->assertSame(3, (int) Setting::get('shops.loyalty_min_renewals'));
        $this->assertSame(5, (int) Setting::get('shops.nudge_inactive_days'));
    }

    public function test_inactive_seller_nudge_command_notifies_once_per_window(): void
    {
        $seller = Seller::create([
            'phone' => '989123333311',
            'instagram_username' => 'sleepy_seller',
            'status' => 'approved',
        ]);
        $seller->forceFill(['last_login_at' => now()->subDays(9), 'created_at' => now()->subDays(20)])->save();

        // no active subscription → skipped entirely
        Artisan::call('sellers:nudge-inactive');
        $this->assertSame(0, SellerNotification::query()->where('type', 'seller.inactive')->count());

        // active subscription → nudged once
        SellerSubscription::create(['seller_id' => $seller->id, 'plan_id' => null, 'starts_at' => now(), 'ends_at' => now()->addDays(30), 'price_paid' => 0, 'source' => SellerSubscription::SOURCE_ADMIN, 'is_trial' => false]);

        Artisan::call('sellers:nudge-inactive');
        Artisan::call('sellers:nudge-inactive'); // same window → deduped

        $this->assertSame(1, SellerNotification::query()->where('type', 'seller.inactive')->count());
    }
}
