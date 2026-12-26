<?php

namespace App\Support\Sms\Contracts;

use App\Support\Sms\SmsMessage;
use App\Support\Sms\SmsResult;

/**
 * Contract every SMS driver must fulfil.
 *
 * Drivers are resolved by name from the DB-driven settings (group "sms"),
 * so new Iranian providers can be plugged in without touching business code.
 */
interface SmsDriver
{
    /** Machine name used in settings + sms_logs.driver */
    public function name(): string;

    /** Persian label shown in the admin panel */
    public function label(): string;

    /**
     * Settings fields this driver needs: name => [label, required, hint?].
     * The optional third slot renders a small Persian hint under the input
     * in the admin SMS settings (e.g. MeliPayamak's ApiKey guidance).
     */
    public function settingsFields(): array;

    /**
     * True when the provider can ONLY deliver through registered panel
     * patterns/templates (کاوه‌نگار Verify، آی‌پی‌پنل پترن، sms.ir
     * UltraFastSend، فراز/ایران‌پیامک پترن) — a raw free-text message
     * can never go through, so admin test sends use the otp_login
     * template instead.
     */
    public function patternBased(): bool;

    /** Send the message. Must never throw — failures go into SmsResult. */
    public function send(SmsMessage $message): SmsResult;
}
