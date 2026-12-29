<?php

/*
 * ==========================================================================
 *  صحهٔ نهایی تسهیم — probe واقعیِ «دست‌دادن بانکی» (handshake)
 * ==========================================================================
 *
 *  محاسبات سمت سرور (کمیسیون، سهم فروشنده، سهم پلتفرم) در v0.73.0 با
 *  ماتریس کامل ۷ سناریو اثبات شد. تنها حلقهٔ باقی‌مانده، درخواستِ واقعیِ
 *  تسهیم به درگاه با «اعتبارنامهٔ واقعی صاحب سایت» است. این اسکریپت همان
 *  مسیر پرداخت واقعی (PaymentService::startPurchase) را با یک فاکتور
 *  آزمایشی کوچک اجرا می‌کند:
 *
 *      php scripts/probe-split-handshake.php payping [مبلغ به تومان]
 *      php scripts/probe-split-handshake.php asanpardakht [مبلغ به تومان]
 *
 *  خروجی موفق = paymentCode/RefID واقعی از درگاه + لینک صفحهٔ بانک.
 *  پول واقعی جابه‌جا نمی‌شود مگر اینکه خودتان آن تراکنش را با کارت بپردازید
 *  (تراکنشِ نپرداخته به‌طور خودکار منقضی می‌شود — امن است).
 *
 *  مقصد تسهیم: اولین فروشندهٔ دارای موبایلِ معتبر (پی‌پینگ) یا شبای ثبت‌شده
 *  در «کارت‌های بانکی» پنلش (آسان‌پرداخت) — همان قواعد SplitPlan.
 *  سهم نمونه: ۶۰٪ فروشنده / ۴۰٪ پلتفرم (در تراکنش واقعی، کمیسیون ادمین و
 *  سهم‌های واقعیِ سفارش اعمال می‌شود).
 *
 *  ریشهٔ اعتبارنامه‌ها: «تنظیمات ← درگاه پرداخت» در پنل ادمین (جدول settings
 *  با کلیدهای payment.payping.merchantId و payment.asanpardakht.username /
 *  password / merchantConfigID) یا fallback به .env. همین مسیرِ خواندنِ
 *  پرداختِ واقعی است — یعنی اگر probe سبز شد، پرداخت واقعی هم همین را می‌خواند.
 * ==========================================================================
 */

use App\Models\BankCard;
use App\Models\Seller;
use App\Models\Setting;
use App\Support\Payments\PaymentService;
use App\Support\Phone;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Str;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Invoice;
use Shetabit\Payment\Facade\Payment;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$gateway = strtolower(trim($argv[1] ?? ''));
$amount = max(5000, (int) ($argv[2] ?? 20000)); // تومان — کوچک و امن

if (! in_array($gateway, ['payping', 'asanpardakht'], true)) {
    exit("استفاده: php scripts/probe-split-handshake.php <payping|asanpardakht> [مبلغ تومان — پیش‌فرض ۲۰٬۰۰۰]\n");
}

echo "── صحهٔ تسهیم با درگاه {$gateway} ── مبلغ {$amount} تومان ──\n";

/* ── ۱) اعتبارنامه‌ها — همان مسیرِ پرداخت واقعی ─────────────────────── */

$credentials = [];
foreach (PaymentService::credentialFieldsFor($gateway) as $field => $label) {
    $fromPanel = trim((string) Setting::get("payment.{$gateway}.{$field}", ''));
    $fromEnv = trim((string) data_get(config('payment.drivers.'.$gateway, []), $field, ''));
    $value = $fromPanel !== '' ? $fromPanel : $fromEnv;

    if ($value === '') {
        echo "  ✗ اعتبارنامهٔ «{$label}» (payment.{$gateway}.{$field}) خالی است — از «تنظیمات ← درگاه پرداخت» پنل ادمین پرش کنید.\n";
        $credentials[$field] = '';

        continue;
    }

    // mask — کل مقدار هرگز در خروجی نمی‌آید
    $masked = str_repeat('*', max(4, strlen($value) - 4)).substr($value, -4);
    echo "  ✓ {$label}: {$masked}".($fromPanel !== '' ? ' (پنل ادمین)' : ' (.env)')."\n";

    $credentials[$field] = $value;
}

if (in_array('', $credentials, true)) {
    echo "\nنتیجه: هندشیک بدون اعتبارنامهٔ کامل ممکن نیست — پس از ثبت مدارک در پنل، دوباره اجرا کنید.\n";
    exit(1);
}

/* ── ۲) مقصد تسهیم واقعی (همان قواعد SplitPlan) ─────────────────────── */

$destination = null;
$destinationSeller = null;

if ($gateway === 'payping') {
    foreach (Seller::query()->where('status', 'approved')->orderBy('id')->get() as $seller) {
        $local = Phone::toLocal(trim((string) $seller->phone));

        if (preg_match('/^09\d{9}$/', $local) === 1) {
            $destination = $local;
            $destinationSeller = $seller;
            break;
        }
    }

    $hint = 'هویتِ ثبت‌شده در پی‌پینگ (موبایل فروشنده — فروشنده باید با همین موبایل در پی‌پینگ عضو باشد)';
} else {
    foreach (Seller::query()->where('status', 'approved')->orderBy('id')->get() as $seller) {
        $card = BankCard::query()
            ->where('seller_id', $seller->id)
            ->where('sheba', '!=', '')
            ->whereNotNull('sheba')
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();

        if ($card) {
            $destination = trim((string) $card->sheba);
            $destinationSeller = $seller;
            break;
        }
    }

    $hint = 'شبای «کارت بانکی پیش‌فرض» فروشنده — شبای فروشندگان باید پیشاپیش در پنل آسان‌پرداخت ثبت/تأیید شده باشد';
}

if (! $destination) {
    echo "  ✗ هیچ مقصد تسهیمی پیدا نشد ({$hint}).\n";
    exit(1);
}

echo "  ✓ مقصد تسهیم: {$destination}".($destinationSeller ? ' (فروشنده: '.$destinationSeller->full_name.')' : '')."\n";

/* ── ۳) سهم‌ها — ۶۰٪ فروشنده / ۴۰٪ پلتفرم (پلتفرم implicit می‌ماند) ── */

$sellerShare = (int) floor($amount * 0.6);

/* ── ۴) فاکتور تسهیمی — همان جزئیاتی که PaymentService می‌سازد ─────── */

// تستِ محلی: نشانیِ سرور mock (پروبِ آینه) — روی هاست واقعی set نمی‌شود و
// قراردادِ آدرس رسمی دست‌نخورده می‌ماند.
if (getenv('PROBE_PAYPING_SHARED_URL') !== false && $gateway === 'payping') {
    config()->set('payment.drivers.payping.apiSharedPurchaseUrl', getenv('PROBE_PAYPING_SHARED_URL'));
    echo '  · آدرس shared بازنویسی شد (تست محلی): '.getenv('PROBE_PAYPING_SHARED_URL')."\n";
}

$invoice = new Invoice;
$invoice->amount($amount);
$invoice->uuid('probe-'.Str::uuid());

if ($gateway === 'payping') {
    $invoice->detail('mobile', $destination);
    $invoice->detail('name', 'تست تسهیم مالونا');
    $invoice->detail('description', 'صحهٔ اتصال پرداخت اشتراکی');
    $invoice->detail('splitItems', [
        [
            'amount' => $sellerShare,
            'userIdentity' => $destination,
            'description' => 'سهم فروشنده در تست تسهیم',
        ],
    ]);
    echo "  ✓ splitItems: سهم فروشنده {$sellerShare} تومان از {$amount} تومان (باقی = کمیسیون+سهم پلتفرم در حساب خود درگاه)\n";
} else {
    $invoice->detail('mobile', $destinationSeller?->phone ?? '');
    $invoice->detail('description', 'صحهٔ اتصال تسهیم آسان‌پرداخت');
    $invoice->detail('splitServices', [
        [
            'serviceName' => $destination,
            'amount' => $sellerShare, // تومان — درایور خودش به ریال تبدیل می‌کند
            'iban' => $destination,
        ],
    ]);
    echo "  ✓ splitServices: سهم فروشنده {$sellerShare} تومان (".($sellerShare * 10)." ریال) — شبا: {$destination}\n";
}

/* ── ۵) هندشیک واقعی — همان مسیر purchase پرداخت واقعی ─────────────── */

PaymentService::applyRuntimeConfig($gateway, split: true);

$transactionId = null;

try {
    $manager = Payment::via($gateway)->callbackUrl(url('/shop/payment/callback'));

    $manager->purchase($invoice, function (Driver $driver, string|int|null $ref) use (&$transactionId) {
        $transactionId = $ref;
    });
} catch (Throwable $e) {
    echo "\n  ✗ هندشیک ناموفق: ".get_class($e)."\n    ".$e->getMessage()."\n";

    $msg = $e->getMessage();

    if ($gateway === 'asanpardakht' && preg_match('/483|iban/i', $msg)) {
        echo "    راهنما: شبای فروشنده باید در پنل آسان‌پرداخت برای تسویهٔ چندحسابی ثبت و تأیید شده باشد (خطای 483 unregistered iban).\n";
    }

    if ($gateway === 'asanpardakht' && preg_match('/578/i', $msg)) {
        echo "    راهنما: ترمینال شما سرویس «تسهیم» ندارد — در پنل آسان‌پرداخت فعالش کنید (خطای 578 default sharing).\n";
    }

    if ($gateway === 'payping' && preg_match('/عدم دسترسی|401/i', $msg)) {
        echo "    راهنما: «کد اختصاصی پی‌پینگ» (توکن API) نامعتبر است یا IP سرور در پنل پی‌پینگ مجاز نشده.\n";
    }

    exit(1);
}

echo "\n  ✓✓ هندشیک موفق — درگاه یک تراکنش تسهیمیِ واقعی ساخت:\n";
echo "     شناسهٔ تراکنش درگاه: {$transactionId}\n";

if ($gateway === 'payping') {
    echo "     صفحهٔ پرداخت: https://api.payping.ir/v3/pay/start/{$transactionId}\n";
} else {
    echo "     (توکن RefID آمادهٔ هدایت به درگاه است: فرم POST به apiPaymentUrl با فیلد RefID)\n";
}

echo "\n  قدم بعدی (اختیاری): اگر همین تراکنش را با کارت واقعی بپردازید و بازگشتِ callback را تا صفحهٔ\n".
     "  «پرداخت موفق» دنبال کنید، چرخهٔ کامل تسهیم (verify + تسویهٔ بانکی به مقصد فروشنده) هم صحه می‌خورد.\n".
     "  تراکنشِ نپرداخته به‌طور خودکار منقضی می‌شود — هیچ پولی جابه‌جا نشده است.\n";
