<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * v0.34.0 — HTTP client of the packages marketplace server (same contract
 * as the shop-pro reference project: /api/v1/packages* endpoints, Bearer
 * token + X-Project-Key + X-Project-Url headers).
 *
 * Errors are typed so callers can separate «market down» (Unreachable —
 * retryable, caches keep working) from «business refusal» (Rejected —
 * e.g. invalid license, duplicate purchase).
 */
class PackageApiService
{
    protected string $baseUrl;

    protected string $token;

    protected string $projectKey;

    protected int $timeout;

    protected int $connectTimeout;

    public function __construct()
    {
        // empty token/url must not fatal — requests fail later with a clear message
        $this->baseUrl = rtrim((string) config('packages.api.base_url', ''), '/');

        // v0.34.1 — the admin can enter both credentials from تنظیمات
        // برنامه‌نویس (settings table); a DB value wins over the .env
        // fallback, and an explicitly CLEARED DB value falls back again.
        $this->token = self::resolveCredential('packages.api_token', 'packages.api.token');
        $this->projectKey = self::resolveProjectKey($this->token);

        $this->timeout = (int) config('packages.api.timeout', 15);
        $this->connectTimeout = (int) config('packages.api.connect_timeout', 5);
    }

    /** DB setting (panel-editable) wins; falls back to the .env-backed config. */
    protected static function resolveCredential(string $settingKey, string $configKey): string
    {
        $fromDb = null;

        try {
            $fromDb = Setting::get($settingKey);
        } catch (Throwable) {
            // fresh install without the settings table yet → env only
        }

        if (is_string($fromDb) && trim($fromDb) !== '') {
            return trim($fromDb);
        }

        return (string) config($configKey, '');
    }

    /**
     * v0.34.2 — «کلید پروژه» self-healing:
     *
     * the marketplace identifies the project by its «شماره سفارش» (the same
     * access token) — exactly like the reference project maps
     * project_key → SELF_UPDATER_HTTP_PRIVATE_ACCESS_TOKEN. A PEM public
     * key pasted by mistake (e.g. PACKAGE_LICENSE_PUBLIC_KEY from the
     * reference .env) or an empty value falls back to the token so the
     * market never breaks because of a wrong-shaped key.
     */
    protected static function resolveProjectKey(string $token): string
    {
        $key = self::resolveCredential('packages.project_key', 'packages.api.project_key');

        if ($key === '' || str_contains($key, '-----BEGIN')) {
            return $token;
        }

        return $key;
    }

    /** Is the market configured at all? (token + base url present) */
    public function configured(): bool
    {
        return $this->baseUrl !== '' && $this->token !== '';
    }

    /* ═══════════════════════ list / detail ═══════════════════════ */

    /** GET /api/v1/packages — [data => [...], meta => [...]] */
    public function listPackages(array $query = []): array
    {
        return $this->request('GET', '/api/v1/packages', $query);
    }

    /** GET /api/v1/packages/{slug} */
    public function getPackage(string $slug, ?int $timeoutSec = null): array
    {
        return $this->request('GET', '/api/v1/packages/'.$slug, [], false, $timeoutSec);
    }

    /* ═══════════════════════ purchase / license ═══════════════════════ */

    /**
     * POST /api/v1/packages/{slug}/purchase →
     * free: {license_key, download_token?, expires_at?} · paid: {payment_url, transaction_id, amount, gateway}
     */
    public function createPurchase(string $slug, string $callbackUrl, ?int $adminId = null, ?int $pricingPlanId = null): array
    {
        return $this->request('POST', '/api/v1/packages/'.$slug.'/purchase', [
            'callback_url' => $callbackUrl,
            'project_key' => $this->projectKey,
            'admin_id' => $adminId,
            'pricing_plan_id' => $pricingPlanId,
        ]);
    }

    /** POST /api/v1/payments/{transactionId}/verify → {paid, license_key?, download_token?, expires_at?, gateway} */
    public function verifyPayment(string $transactionId): array
    {
        // 4xx here = definite «not paid» answer, not a transport failure
        return $this->request('POST', '/api/v1/payments/'.$transactionId.'/verify', [], true);
    }

    /** POST /api/v1/packages/{slug}/verify-license → {valid, download_token, expires_at, version} */
    public function verifyLicense(string $slug, ?string $licenseKey): array
    {
        return $this->request('POST', '/api/v1/packages/'.$slug.'/verify-license', [
            'license_key' => (string) $licenseKey,
            'project_key' => $this->projectKey,
        ], false, 8, 5);
    }

    /* ═══════════════════════ updates ═══════════════════════ */

    /** GET /api/v1/packages/{slug}/check-update → {has_update, latest_version, current_version, changelog} */
    public function checkUpdate(string $slug, string $currentVersion): array
    {
        return $this->request('GET', '/api/v1/packages/'.$slug.'/check-update', [
            'current_version' => $currentVersion,
        ]);
    }

    /* ═══════════════════════ download ═══════════════════════ */

    public function getDownloadUrl(string $downloadToken): string
    {
        return "{$this->baseUrl}/api/v1/packages/download/{$downloadToken}";
    }

    /* ═══════════════════════ shared request ═══════════════════════ */

    protected function request(string $method, string $endpoint, array $data = [], bool $soft4xx = false, ?int $timeoutSec = null, ?int $connectSec = null): array
    {
        try {
            $http = Http::timeout($timeoutSec ?? $this->timeout)
                ->connectTimeout($connectSec ?? $this->connectTimeout)
                ->withToken(self::headerSafe($this->token))
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-Project-Key' => self::headerSafe($this->projectKey),
                    // v0.34.2 — PACKAGES_PROJECT_URL lets the admin pin the
                    // canonical domain (CDN/proxy setups where request()->root()
                    // is not the registered marketplace domain).
                    'X-Project-Url' => self::headerSafe(
                        (string) (config('packages.api.project_url', '') ?: request()->root())
                    ),
                ]);

            $response = $method === 'GET'
                ? $http->get($this->baseUrl.$endpoint, $data)
                : $http->post($this->baseUrl.$endpoint, $data);

            if (! $response->successful()) {
                $json = $response->json();
                $message = $json['message'] ?? $json['error'] ?? null;

                Log::error('Packages API failed', [
                    'endpoint' => $endpoint,
                    'status' => $response->status(),
                    'body' => mb_substr($response->body(), 0, 300),
                ]);

                // 4xx on verifyPayment = «the payment is definitively not OK»
                if ($soft4xx && $response->status() >= 400 && $response->status() < 500) {
                    return [
                        'paid' => false,
                        'message' => $message ?: 'پرداخت تأیید نشد.',
                    ];
                }

                if ($response->status() >= 500) {
                    throw new PackageApiException($message ?: 'سرور پکیج‌ها موقتاً در دسترس نیست.', true);
                }

                throw new PackageApiException($message ?: 'درخواست به سرور پکیج‌ها رد شد.', false);
            }

            $json = $response->json();

            if ($json === null) {
                throw new PackageApiException('پاسخ سرور پکیج‌ها معتبر نبود — دوباره تلاش کنید.', false);
            }

            return $json;
        } catch (ConnectionException $e) {
            Log::error('Packages API connection error', ['endpoint' => $endpoint, 'error' => $e->getMessage()]);

            throw new PackageApiException('ارتباط با سرور پکیج‌ها برقرار نشد — دوباره تلاش کنید.', true);
        } catch (PackageApiException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::error('Packages API unexpected error', ['endpoint' => $endpoint, 'error' => $e->getMessage()]);

            throw new PackageApiException('خطای نامشخص در ارتباط با سرور پکیج‌ها.', true);
        }
    }

    /** HTTP header values must be single-line printable text (v0.34.2). */
    protected static function headerSafe(string $value): string
    {
        return (string) preg_replace('/[\r\n\x00-\x1F\x7F]/', ' ', trim($value));
    }
}
