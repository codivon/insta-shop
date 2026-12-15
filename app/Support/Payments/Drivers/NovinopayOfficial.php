<?php

namespace App\Support\Payments\Drivers;

use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;
use Shetabit\Multipay\Drivers\Novinopay\Novinopay as BaseNovinopay;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Throwable;

/**
 * درایور رسمی نوین‌پی — سخت‌سازیِ خطاهای شبکه و پاسخ‌های غیر JSON.
 *
 * تنها تفاوتِ پروژهٔ مبدأ با پکیج vendor همین send() است (فیکس Task 86):
 * vendor خام خطاهای شبکه و صفحه‌های HTML (مثل 404) را به
 * «خطای ناشناخته‌ای رخ داده است.» تبدیل می‌کرد و علت گم می‌شد؛ اینجا
 * پیام دقیق با کد HTTP برمی‌گردد. پکیج vendor دست‌نخورده می‌ماند —
 * این کلاس فقط درگاه «novinopay» در config('payment.map') را جایگزین می‌کند
 * (PaymentService::applyRuntimeConfig).
 */
class NovinopayOfficial extends BaseNovinopay
{
    /**
     * HTTP status code of the last gateway response (for precise error messages).
     */
    protected ?int $lastHttpStatus = null;

    public function __construct(Invoice $invoice, array|object $settings, ?Client $client = null)
    {
        parent::__construct($invoice, $settings);

        // تزریق کلاینت اختیاری (تست‌پذیری آفلاین با MockHandler) + مهلت پیش‌فرض
        // اتصال تا خرید هرگز بی‌نهایت منتظر اتصالِ بانک نماند.
        $this->client = $client ?? new Client([
            'timeout' => 30,
            'connect_timeout' => 15,
        ]);
    }

    /**
     * Send a request to the gateway and hand back its decoded answer.
     *
     * فیکس Task 86: خطاهای شبکه و پاسخ‌های غیر JSON (مثل صفحهٔ 404 HTML) قبلاً
     * به «خطای ناشناخته‌ای رخ داده است.» تبدیل می‌شدند؛ حالا پیام دقیق برمی‌گردد.
     */
    protected function send(string $url, array $data): array
    {
        try {
            $response = $this->client->request('POST', $url, [
                RequestOptions::JSON => $data,
                RequestOptions::HEADERS => [
                    'Accept' => 'application/json',
                ],
                RequestOptions::HTTP_ERRORS => false,
                RequestOptions::TIMEOUT => 30,
            ]);
        } catch (Throwable $e) {
            // خطای شبکه (قطع اتصال، DNS، تایم‌اوت...) — پیام واضح به‌جای استثنای خام Guzzle
            throw new PurchaseFailedException(
                'ارتباط با درگاه نوین‌پی برقرار نشد ('.$e->getMessage().') — اتصال سرور به novinopay.com را بررسی کنید.',
                0
            );
        }

        $this->lastHttpStatus = $response->getStatusCode();
        $raw = (string) $response->getBody();
        $body = json_decode($raw, true);

        if (is_array($body)) {
            return $body;
        }

        // پاسخ غیر JSON (HTML 404/500 و غیره) — پیام دقیق با کد HTTP تا علت گم نشود
        return [
            'message' => "پاسخ درگاه نوین‌پی معتبر نبود (HTTP {$this->lastHttpStatus} بدون JSON) — آدرس API یا دسترسی سرور را بررسی کنید.",
        ];
    }
}
