<?php

namespace App\Livewire\Admin\Settings;

use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\Setting;
use App\Models\SmsLog;
use App\Services\OtpService;
use App\Support\ActivityLogger;
use App\Support\AdminTwoFactor;
use App\Support\Fmt;
use App\Support\Phone;
use App\Support\Sms\SmsManager;
use App\Support\Sms\SmsMessage;
use App\Support\Sms\SmsTemplates;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Admin — SMS settings: choose provider, fill its credentials (stored in
 * the settings table) and fire a test message. Recent sms_logs below.
 */
#[Layout('layouts.admin-slot')]
class SmsSettings extends Component
{
    use GuardsPermissions;
    use NotifiesOnValidation;

    protected static string $permission = 'admin.settings.sms';

    public string $driver = 'log';

    /** @var array<string, string> keyed "driver.field" */
    public array $fields = [];

    public string $testPhone = '';

    public string $testText = '';

    public ?string $logsRefreshedAt = null;

    /** v0.64.0 — OTP validity in minutes (owner: «این اعتبار رو بتونیم تعیین کنیم»). */
    public string $otpTtl = '';

    /** v0.67.0 — tiered resend cooldowns (owner: «این زمان هارو هم بتونیم در پترن کد otp تنظیم کنیم، هم دو مرحله هم معمولی»). */
    public string $otpResendFirst = '';

    public string $otpResend = '';

    public string $twoFaResendFirst = '';

    public string $twoFaResend = '';

    public function mount(): void
    {
        $this->driver = (string) Setting::get('sms.driver', 'log');

        // v0.64.0 — the OTP validity knob lives next to the SMS provider
        // settings: the number the admin picks here is the number inside
        // the SMS text AND the real expires_at of every issued code.
        $this->otpTtl = (string) OtpService::expiryMinutes();

        // v0.67.0 — the tiered resend cooldowns live next to the OTP knob:
        // first resend 120s / later resends 300s by default, per panel and
        // purpose (ورود مشتری/فروشنده + کد دومرحله‌ای مدیر).
        $this->otpResendFirst = (string) OtpService::firstResendSeconds();
        $this->otpResend = (string) OtpService::resendSeconds();
        $this->twoFaResendFirst = (string) AdminTwoFactor::firstResendSeconds();
        $this->twoFaResend = (string) AdminTwoFactor::resendSeconds();

        // Pre-fill every driver's fields from settings (nested: fields[driver][field]).
        // SECURITY (v0.21.0): SECRET fields (api keys / passwords / tokens) are
        // NOT hydrated back — Livewire publishes public props into the client
        // snapshot on every render, which exposed real provider credentials to
        // the browser. Secret inputs are write-only: empty = keep stored value.
        foreach ($this->driverList() as $d) {
            foreach (array_keys($d['fields']) as $field) {
                if (self::isSecretField($field)) {
                    continue;
                }

                $this->fields[$d['name']][$field] = (string) Setting::get("sms.{$d['name']}.{$field}", '');
            }
        }
    }

    /** Credential fields whose stored value must never reach the browser. */
    public static function isSecretField(string $field): bool
    {
        return (bool) preg_match('/password|passwd|token|secret|key/i', $field);
    }

    /** All registered drivers as plain arrays for the blade view. */
    public function driverList(): Collection
    {
        return collect(app(SmsManager::class)->drivers())
            ->map(fn ($driver) => [
                'name' => $driver->name(),
                'label' => $driver->label(),
                'fields' => $driver->settingsFields(),
                'is_active' => $driver->name() === Setting::get('sms.driver', 'log'),
            ]);
    }

    public function save(): void
    {
        $drivers = $this->driverList();

        if (! $drivers->pluck('name')->contains($this->driver)) {
            $this->addError('driver', 'پروایدر نامعتبر است.');

            return;
        }

        $pairs = ['sms.driver' => $this->driver];

        $activeFields = $drivers->firstWhere('name', $this->driver)['fields'] ?? [];

        foreach (array_keys($activeFields) as $field) {
            $value = trim((string) ($this->fields[$this->driver][$field] ?? ''));

            // write-only secrets: an empty input keeps the stored credential
            if (self::isSecretField($field) && $value === '') {
                continue;
            }

            $pairs["sms.{$this->driver}.{$field}"] = $value;
        }

        // v0.64.0 — OTP validity: empty input keeps the stored value; a
        // filled input must be 1–30 (the read side clamps too, but the
        // admin gets a visible Persian error instead of a silent clamp).
        $ttlInput = trim($this->otpTtl);

        if ($ttlInput !== '') {
            if (! ctype_digit($ttlInput) || (int) $ttlInput < OtpService::MIN_MINUTES || (int) $ttlInput > OtpService::MAX_MINUTES) {
                $this->addError('otpTtl', 'اعتبار کد ورود باید عددی بین ۱ تا ۳۰ دقیقه باشد.');

                return;
            }

            $pairs['otp.expiry_minutes'] = $ttlInput;
        }

        // v0.67.0 — tiered resend cooldowns: empty input keeps the stored
        // value; a filled input must be numeric inside its safe range (the
        // read side clamps too, but the admin gets a visible Persian error
        // instead of a silent clamp). Mirrors the otpTtl contract.
        foreach ([
            'otpResendFirst' => ['otp.resend_first_seconds', OtpService::MIN_FIRST_RESEND, OtpService::MAX_FIRST_RESEND, 'فاصلهٔ اولین ارسال مجدد کد ورود باید عددی بین ۱۰ تا ۶۰۰ ثانیه باشد.'],
            'otpResend' => ['otp.resend_seconds', OtpService::MIN_RESEND, OtpService::MAX_RESEND, 'فاصلهٔ ارسال‌های مجدد بعدی کد ورود باید عددی بین ۳۰ تا ۱۸۰۰ ثانیه باشد.'],
            'twoFaResendFirst' => ['twofactor.resend_first_seconds', OtpService::MIN_FIRST_RESEND, OtpService::MAX_FIRST_RESEND, 'فاصلهٔ اولین ارسال مجدد کد دومرحله‌ای باید عددی بین ۱۰ تا ۶۰۰ ثانیه باشد.'],
            'twoFaResend' => ['twofactor.resend_seconds', OtpService::MIN_RESEND, OtpService::MAX_RESEND, 'فاصلهٔ ارسال‌های مجدد بعدی کد دومرحله‌ای باید عددی بین ۳۰ تا ۱۸۰۰ ثانیه باشد.'],
        ] as $prop => [$key, $min, $max, $message]) {
            $input = trim($this->{$prop});

            if ($input === '') {
                continue; // empty = keep
            }

            if (! ctype_digit($input) || (int) $input < $min || (int) $input > $max) {
                $this->addError($prop, $message);

                return;
            }

            $pairs[$key] = $input;
        }

        $snapshot = ActivityLogger::settingsSnapshot(array_keys($pairs));

        Setting::setMany($pairs);

        ActivityLogger::logSettingsChanged(
            'تنظیمات پیامک ویرایش شد (پروایدر فعال: '.($drivers->firstWhere('name', $this->driver)['label'] ?? $this->driver).')',
            $snapshot,
            $pairs,
        );

        $this->dispatch('panel-toast', type: 'success', message: 'تنظیمات پیامک ذخیره شد؛ پروایدر فعال اکنون «'.($drivers->firstWhere('name', $this->driver)['label'] ?? $this->driver).'» است، اعتبار کد ورود '.Fmt::fa(OtpService::expiryMinutes()).' دقیقه و فاصلهٔ ارسال مجدد آن '.Fmt::fa(OtpService::firstResendSeconds()).' و '.Fmt::fa(OtpService::resendSeconds()).' ثانیه شد.');
    }

    public function sendTest(): void
    {
        $this->validateWithToast(fn () => $this->validate([
            'testPhone' => ['required'],
            'testText' => ['required', 'min:2', 'max:200'],
        ], [
            'testPhone.required' => 'شماره موبایل تست را وارد کنید.',
            'testText.required' => 'متن پیام تست را وارد کنید.',
        ]));

        $normalized = Phone::normalize($this->testPhone);

        if (! $normalized || ! Phone::isValid($normalized)) {
            $this->addError('testPhone', 'شماره موبایل معتبر نیست. نمونه: 09123456789');

            return;
        }

        $manager = app(SmsManager::class);
        $label = $this->driverList()->firstWhere('name', $this->driver)['label'] ?? $this->driver;

        // v0.58.0 — EVERY real provider is pattern-only now (کاوه‌نگار،
        // آی‌پی‌پنل، فراز، sms.ir، ملی‌پیامک): «ارسال پیامک بدون پترن
        // امکان‌پذیر نیست». A raw free-text test would always fail, so the
        // real otp_login template is sent (with a throwaway code) — the
        // test exercises the exact production path: credentials + pattern
        // code + variables. Only the test «log» driver accepts free text.
        $isPattern = $this->driver !== 'log' && $manager->has($this->driver) && $manager->driver($this->driver)->patternBased();

        if ($isPattern) {
            $message = SmsTemplates::make(
                'otp_login',
                $normalized,
                ['code' => (string) random_int(100000, 999999), 'minutes' => OtpService::expiryMinutes()],
                'admin',
            );
        } else {
            $message = SmsMessage::make($normalized)
                ->text($this->testText)
                ->panel('admin');
        }

        // Send through the currently SELECTED driver (not necessarily the
        // saved active one) so the admin can test before saving.
        $result = $manager->send($message, $this->driver);

        if ($result->ok) {
            $this->dispatch('panel-toast', type: 'success', message: $isPattern
                ? 'پیام تست پترنی (قالب ورود OTP) با موفقیت از طریق «'.$label.'» ارسال شد.'
                : 'پیام تست با موفقیت از طریق «'.$label.'» ارسال شد.');
            $this->reset('testText');
        } else {
            $this->dispatch('panel-toast', type: 'error', message: 'ارسال تست ناموفق بود: '.($result->error ?: 'خطای ناشناخته'));
        }
    }

    /**
     * Manual logs refresh: the action call itself triggers a new render,
     * and the computed $logs property re-queries the table on that render.
     */
    public function refreshLogs(): void
    {
        $this->logsRefreshedAt = now()->timezone(config('app.timezone'))->format('H:i:s');
    }

    public function getLogsProperty(): Collection
    {
        return SmsLog::query()->latest('id')->limit(12)->get();
    }

    /** Whether a stored value exists for a (secret) field — drives the «ذخیره شده» hint. */
    public function getStoredSecretsProperty(): array
    {
        $stored = [];

        foreach ($this->driverList() as $d) {
            foreach (array_keys($d['fields']) as $field) {
                if (self::isSecretField($field)
                    && trim((string) Setting::get("sms.{$d['name']}.{$field}", '')) !== '') {
                    $stored["{$d['name']}.{$field}"] = true;
                }
            }
        }

        return $stored;
    }

    public function render()
    {
        return view('livewire.admin.settings.sms-settings', [
            'drivers' => $this->driverList(),
            'logs' => $this->logs,
        ])->title('تنظیمات پیامک')
            ->layout('layouts.admin-slot', ['breadcrumb' => 'مدیریت کل — تنظیمات پیامک']);
    }
}
