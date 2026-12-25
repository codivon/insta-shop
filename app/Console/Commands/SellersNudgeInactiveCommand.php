<?php

namespace App\Console\Commands;

use App\Models\Seller;
use App\Models\Setting;
use App\Support\Fmt;
use App\Support\SellerNotifier;
use App\Support\Sms\SmsTemplates;
use Illuminate\Console\Command;

/**
 * v0.53.0 — «sellers:nudge-inactive» — the SMART RE-engagement nudge.
 *
 * «اگر فروشنده چند روز فعالیت نکرد پیام راهنما بفرست» — an ACTIVE-subscription
 * seller who hasn't logged into the panel for N days (default 7, admin-set
 * in تنظیمات فروشگاه‌ها) gets ONE bell notification + ONE SMS with quick
 * help links. The dedupe window equals the nudge window, so an ignored
 * nudge repeats only every N days (never spam).
 *
 * «فعالیت» = panel login (sellers.last_login_at, stamped on every seller
 * OTP login). Sellers on an expired subscription are skipped — they get
 * subscription reminders instead. Scheduled daily at 11:00.
 */
class SellersNudgeInactiveCommand extends Command
{
    protected $signature = 'sellers:nudge-inactive';

    protected $description = 'پیام راهنما به فروشندگانی که چند روز وارد پنل نشده‌اند (یادآوری هوشمند فعالیت)';

    public function handle(): int
    {
        $windowDays = max(3, (int) Setting::get('shops.nudge_inactive_days', 7));
        $since = now()->subDays($windowDays);

        $sellers = Seller::query()
            ->where('status', 'approved')
            ->whereHas('subscriptions', fn ($q) => $q->where('ends_at', '>', now()))
            ->where(fn ($q) => $q->whereNull('last_login_at')->orWhere('last_login_at', '<', $since))
            ->whereDoesntHave('notifications', fn ($q) => $q
                ->where('type', 'seller.inactive')
                ->where('created_at', '>=', $since))
            ->where('created_at', '<', $since) // fresh signups get onboarding, not nudges
            ->limit(200)
            ->get();

        $sent = 0;

        foreach ($sellers as $seller) {
            SellerNotifier::notify(
                $seller,
                'seller.inactive',
                'فروشگاه شما منتظرتان است 🛍️',
                'چند روز است وارد پنل نشده‌اید — از وضعیت سفارش‌ها و بازدید محصولات باخبر شوید و فروشگاه را داغ نگه دارید.',
                route('seller.home'),
                'store',
            );

            if ($seller->phone) {
                try {
                    // v0.58.0 — {app_url} dropped: the brand ({app_name})
                    // closes the text (see SmsTemplateDefaults).
                    SmsTemplates::send('seller.inactive', $seller->phone, [
                        'days' => Fmt::fa($windowDays),
                        'instagram' => '@'.(string) $seller->instagram_username,
                    ], 'seller');
                } catch (\Throwable) {
                    // SMS is best-effort — bell notification already sent
                }
            }

            $sent++;
        }

        $this->info("nudged: {$sent} (window: {$windowDays}d)");

        return self::SUCCESS;
    }
}
