<?php

namespace App\Support\Sms;

use App\Models\Setting;
use App\Models\SmsLog;
use App\Support\Bale\BaleService;
use App\Support\FreeTier;
use App\Support\Sms\Contracts\SmsDriver;
use App\Support\Sms\Drivers\FarazIPPanelDriver;
use App\Support\Sms\Drivers\FarazSmsDriver;
use App\Support\Sms\Drivers\KavenegarDriver;
use App\Support\Sms\Drivers\LogDriver;
use App\Support\Sms\Drivers\MelliPayamakDriver;
use App\Support\Sms\Drivers\RestfulSmsDriver;

/**
 * Central SMS gateway: resolves the active driver from DB settings
 * (group "sms" — editable from the admin panel) and writes an audit
 * row into sms_logs for every send attempt.
 */
class SmsManager
{
    /** @var array<string, SmsDriver> */
    protected array $drivers = [];

    public function __construct()
    {
        foreach ([
            new LogDriver,
            new KavenegarDriver,
            new FarazIPPanelDriver,
            new FarazSmsDriver,
            new MelliPayamakDriver,
            new RestfulSmsDriver,
        ] as $driver) {
            $this->drivers[$driver->name()] = $driver;
        }
    }

    /** All registered drivers (for the admin settings UI). */
    public function drivers(): array
    {
        return $this->drivers;
    }

    public function has(string $name): bool
    {
        return isset($this->drivers[$name]);
    }

    /** Active driver name from settings (fallback: log). */
    public function activeDriverName(): string
    {
        $name = (string) Setting::get('sms.driver', 'log');

        return $this->has($name) ? $name : 'log';
    }

    public function driver(?string $name = null): SmsDriver
    {
        $name ??= $this->activeDriverName();

        return $this->drivers[$this->has($name) ? $name : 'log'];
    }

    /** Send through the active driver + persist an sms_logs audit row. */
    public function send(SmsMessage $message, ?string $driverName = null): SmsResult
    {
        // v0.94.0 — «ربات بله»: every template-keyed send is MIRRORED to
        // the Bale bot (owner's second notification channel — same
        // templates, same variables). The mirror is independent of the
        // SMS result and must also run when the SMS template itself is
        // disabled (the two channels have separate switches) — hence
        // this hook BEFORE the suppressed early-return. Only the admin's
        // explicit behind-the-scenes driver (log) skips the mirror;
        // the free-tier divert below is a cost measure, not a test.
        $explicitLogDriver = $driverName === 'log';

        if ($message->templateKey !== null && ! $explicitLogDriver) {
            try {
                BaleService::relay($message);
            } catch (\Throwable $e) {
                // a messenger hiccup must never break an SMS-driven flow
            }
        }

        // v0.58.0 — a DISABLED template stops the send entirely: no driver
        // call, no cost. The audit row keeps the event visible («چرا پیامک
        // نرسید؟») with a dedicated skipped status instead of a fake failure.
        if ($message->suppressed) {
            SmsLog::create([
                'panel' => $message->panel,
                'driver' => $this->activeDriverName(),
                'phone' => $message->to,
                'template' => $message->templateKey ?? $message->template,
                'message' => '',
                'status' => 'skipped',
                'error' => 'قالب پیامک غیرفعال است — ارسال متوقف شد.',
            ]);

            return SmsResult::failure('قالب پیامک غیرفعال است — ارسال انجام نشد. برای فعال‌سازی به «قالب‌های پیامک» بروید.');
        }

        // v0.53.0 — free-tier SMS cap: SMS to a free-tier seller's phone
        // beyond the daily cap is diverted to the LOG driver (audit stays,
        // cost disappears). OTP verification is never capped. The admin's
        // explicit driver choice is honoured (test/debug sends).
        if ($driverName === null
            && FreeTier::smsShouldDivert((string) $message->to, (string) ($message->templateKey ?? ''))) {
            $driverName = 'log';
        }

        $driver = $this->driver($driverName);

        try {
            $result = $driver->send($message);
        } catch (\Throwable $e) {
            $result = SmsResult::failure($e->getMessage());
        }

        /*
         * SECURITY: when a REAL provider delivers a one-time code (OTP login
         * or the admin 2FA code), the audit row must not contain the live
         * code — a database/log leak would otherwise expose usable
         * passwords. The test/log driver (local dev) keeps the full body so
         * codes stay visible where they are sent.
         */
        $body = $message->body();

        if ($driver->name() !== 'log'
            && in_array($message->templateKey, ['otp_login', 'admin.two_factor'], true)) {
            $body = (string) preg_replace('/\b\d{6}\b/', '●●●●●●', $body);
        }

        SmsLog::create([
            'panel' => $message->panel,
            'driver' => $driver->name(),
            'phone' => $message->to,
            'template' => $message->templateKey ?? $message->template,
            'message' => $body,
            'status' => $result->ok ? 'sent' : 'failed',
            'error' => $result->error,
            'provider_message_id' => $result->providerMessageId,
            'meta' => $result->raw ?: null,
        ]);

        return $result;
    }

    /** Convenience: send a raw text message. */
    public function sendText(string $phone, string $text, string $panel = 'landing'): SmsResult
    {
        return $this->send(SmsMessage::make($phone)->text($text)->panel($panel));
    }
}
