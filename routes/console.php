<?php

use App\Models\Order;
use App\Models\OtpCode;
use App\Models\Setting;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Cron-job heartbeat
|--------------------------------------------------------------------------
|
| Every `php artisan schedule:run` (typically wired to a cPanel Cron Job
| every minute) stamps developer.cron_last_run in the settings table.
| The Developer panel reads this stamp: if it is younger than ~2 minutes
| the cron is reported as ACTIVE, otherwise the panel shows setup
| instructions. Cheap, honest and works on shared hosting.
|
*/
Schedule::call(function () {
    try {
        Setting::set('developer.cron_last_run', now()->format('Y-m-d H:i:s'));
    } catch (Throwable $e) {
        logger()->warning('cron heartbeat failed: '.$e->getMessage());
    }
})
    ->everyMinute()
    ->name('instashop-cron-heartbeat')
    ->withoutOverlapping();

/*
|--------------------------------------------------------------------------
| Queue worker tick (shared hosting friendly)
|--------------------------------------------------------------------------
|
| Drains the `database` queue and exits — backup / restore jobs are
| pushed there so web requests never time out. The Backups page also
| tries to start a worker instantly (best effort); this tick guarantees
| the job runs within a minute even when that is impossible (php-fpm).
|
*/
Schedule::command('queue:work database --stop-when-empty --max-time=240 --sleep=1 --tries=1')
    ->everyMinute()
    ->name('instashop-queue-worker')
    ->withoutOverlapping(10);

/*
|--------------------------------------------------------------------------
| Automatic backups (تنظیمات → پشتیبان‌گیری خودکار)
|--------------------------------------------------------------------------
|
| `backups:auto` checks (every 10 min) whether the admin-configured
| schedule is due — روزانه / هفتگی / ماهانه / بازهٔ دلخواه + ساعت اجرا —
| and when it is, dumps the full database, notifies the admins and
| optionally emails the archive (split into parts when large).
| `backups:cleanup` deletes auto backups older than the retention window.
|
*/
Schedule::command('backups:auto')
    ->everyTenMinutes()
    ->name('instashop-backups-auto')
    ->withoutOverlapping(10);

Schedule::command('backups:cleanup')
    ->dailyAt('03:30')
    ->name('instashop-backups-cleanup')
    ->withoutOverlapping(30);

/*
|--------------------------------------------------------------------------
| Subscription expiry reminders (v0.22.0 — اشتراک فروشندگان)
|--------------------------------------------------------------------------
|
| `subscriptions:remind` notifies each seller ONCE (reminded_at stamp)
| when their active subscription ends within the next 3 days —
| «۳ روز تا پایان اشتراک». Renewal nudge without any spam.
|
*/
Schedule::command('subscriptions:remind')
    ->dailyAt('10:00')
    ->name('instashop-subscriptions-remind')
    ->withoutOverlapping(30);

/*
|--------------------------------------------------------------------------
| Inactive-seller nudge (v0.53.0 — یادآوری هوشمند)
|--------------------------------------------------------------------------
|
| «اگر فروشنده چند روز فعالیت نکرد پیام راهنما بفرست» — sellers with an
| active subscription who haven't logged in for N days get one bell + SMS
| (deduped every N days). Scheduled daily at 11:00 like the reminder.
|
*/
Schedule::command('sellers:nudge-inactive')
    ->dailyAt('11:00')
    ->name('instashop-sellers-nudge')
    ->withoutOverlapping(30);

/*
|--------------------------------------------------------------------------
| BNPL monthly settlements (v0.30.0 — درگاه‌های اقساطی)
|--------------------------------------------------------------------------
|
| `bnpl:settle` deposits every PENDING bnpl_settlements row whose due
| date has arrived into the seller wallet — the periodic rhythm of the
| installment gateways (دیجی‌پی / اسنپ‌پی / ترب‌پی settle their merchants
| on a contract schedule). The due date was frozen at payment time as
| the next occurrence of the gateway's configured settlement day pushed
| by its frequency (هر ماه / هر ۲ ماه / هر ۳ ماه). v0.31.0: ONLY
| auto-mode gateways ride this cron — «دستی» gateways wait for the
| admin's manual/bulk deposit from the «تسویه اقساطی» section.
|
*/
Schedule::command('bnpl:settle')
    ->dailyAt('06:00')
    ->name('instashop-bnpl-settle')
    ->withoutOverlapping(30);

/*
|--------------------------------------------------------------------------
| OTP codes prune (FIX A13 — بهداشت جدول کدهای یک‌بارمصرف)
|--------------------------------------------------------------------------
|
| otp_codes only ever GREW: expired / consumed codes were never deleted,
| so the phone+panel+purpose lookups walked an ever-fatter table. A daily
| sweep deletes rows whose expiry (or consumption) is older than 1 day —
| every code lives 5 minutes, so nothing usable is ever touched.
|
*/
Schedule::call(function () {
    try {
        OtpCode::query()
            ->where(fn ($q) => $q
                ->where('expires_at', '<', now()->subDay())
                ->orWhere('consumed_at', '<', now()->subDay()))
            ->delete();
    } catch (Throwable $e) {
        logger()->warning('otp codes prune failed: '.$e->getMessage());
    }
})
    ->dailyAt('01:30')
    ->name('instashop-otp-codes-prune')
    ->withoutOverlapping(30);

/*
|--------------------------------------------------------------------------
| Stale pending orders → failed (سفارش‌های رهاشده — v0.42.0)
|--------------------------------------------------------------------------
|
| A checkout abandoned at the gateway kept its order «pending» forever:
| the discount it claimed stayed burned, the «ادامه پرداخت» zombie path
| stayed alive, and — since the stock reservation now rides the payment
| hand-off — the shelf stayed one unit short. A daily sweep markFailed()s
| every pending order older than 24h; markFailed runs inside its own row
| lock and releases the stock reservation + the discount quota in the
| same transaction, so nothing is lost.
|
*/
Schedule::call(function () {
    try {
        Order::query()
            ->where('status', 'pending')
            ->where('created_at', '<', now()->subDay())
            ->orderBy('id')
            ->chunkById(200, function ($orders) {
                foreach ($orders as $order) {
                    $order->markFailed();
                }
            });
    } catch (Throwable $e) {
        logger()->warning('stale pending orders sweep failed: '.$e->getMessage());
    }
})
    ->dailyAt('02:30')
    ->name('instashop-stale-pending-orders')
    ->withoutOverlapping(30);
