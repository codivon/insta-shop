<?php

namespace App\Support\Sms\Drivers;

use App\Models\Setting;
use App\Support\Phone;
use App\Support\Sms\Contracts\SmsDriver;
use App\Support\Sms\SmsMessage;
use App\Support\Sms\SmsResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * MelliPayamak — ملی‌پیامک.
 *
 * v0.18.1 ported from the customer's proven implementation: the message
 * goes through BaseServiceNumber (sendByBaseNumber — ordered segments
 * joined with «;») using the pattern BodyId stored in the SMS-template
 * registry (مرکز پیامک).
 *
 * v0.58.0 — PATTERN-ONLY: the free-text SendSMS fallback was removed.
 * «ارسال پیامک بدون پترن امکان‌پذیر نیست» — the panel does not deliver
 * promotional/transactional free text, so a message without a BodyId
 * now fails with a clear Persian error instead of silently hitting a
 * dead endpoint.
 *
 * REST equivalents (no SDK dependency):
 *   - POST https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber
 *     (username, password, text, to, bodyId)
 *
 * Settings: sms.mellipayamak.username, sms.mellipayamak.password
 */
class MelliPayamakDriver implements SmsDriver
{
    public function name(): string
    {
        return 'mellipayamak';
    }

    public function label(): string
    {
        return 'ملی‌پیامک (پترن BaseServiceNumber)';
    }

    public function settingsFields(): array
    {
        return [
            'username' => ['نام کاربری پنل', true],
            'password' => ['رمز عبور پنل', true],
        ];
    }

    public function patternBased(): bool
    {
        return true;
    }

    public function send(SmsMessage $message): SmsResult
    {
        $username = (string) Setting::get('sms.mellipayamak.username', '');
        $password = (string) Setting::get('sms.mellipayamak.password', '');
        $bodyId = (string) $message->template;
        $to = Phone::toLocal($message->to);

        if ($username === '' || $password === '') {
            return SmsResult::failure('تنظیمات ملی‌پیامک ناقص است (نام کاربری و رمز عبور را در تنظیمات پیامک وارد کنید).');
        }

        if ($bodyId === '') {
            return SmsResult::failure('کد پترن (BodyId) برای این پیامک تنظیم نشده است — در «قالب‌های پیامک» فیلد «کد قرار گرفتن در پنل پیامک» را پر کنید؛ ارسال بدون پترن امکان‌پذیر نیست.');
        }

        try {
            // Pattern mode — proven sendByBaseNumber flow: the segment
            // values joined with «;» in template-variable order.
            $segments = array_values($message->data);

            if ($segments === []) {
                return SmsResult::failure('ملی‌پیامک: پترن (BodyId='.$bodyId.') بدون مقدار متغیر رها شده است.');
            }

            $response = Http::timeout(15)->asForm()->post(
                'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber',
                [
                    'username' => $username,
                    'password' => $password,
                    'text' => implode(';', $segments),
                    'to' => $to,
                    'bodyId' => $bodyId,
                ],
            );

            $json = $response->json() ?? [];

            if (! $response->successful() || (($json['RetStatus'] ?? null) != 1 || strtoupper((string) ($json['StrRetStatus'] ?? '')) !== 'OK')) {
                return SmsResult::failure(
                    'ملی‌پیامک: '.($json['Message'] ?? 'خطای ناشناخته (RetStatus='.($json['RetStatus'] ?? '?').')'),
                    $json,
                );
            }

            return SmsResult::success(
                providerMessageId: (string) ($json['Value'] ?? ''),
                raw: $json,
            );
        } catch (ConnectionException $e) {
            return SmsResult::failure('ملی‌پیامک: خطای اتصال — '.$e->getMessage());
        } catch (\Throwable $e) {
            return SmsResult::failure('ملی‌پیامک: '.$e->getMessage());
        }
    }
}
