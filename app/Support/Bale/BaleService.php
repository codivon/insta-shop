<?php

namespace App\Support\Bale;

use App\Models\Setting;
use App\Support\Sms\SmsMessage;
use App\Support\Sms\SmsTemplates;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * v0.94.0 — «ربات بله» — the Bale messenger bot as the SECOND notification
 * channel beside SMS (owner request: «ارسال پیام از ربات بله… مثل صفحه
 * پیامک و قالب‌های پیامک… پیام‌ها دقیقاً همون چیزی که در قالب‌های پیامک
 * داریم»).
 *
 * Bale's Bot API mirrors Telegram's: POST https://tapi.bale.ai/bot{token}/
 * sendMessage with {chat_id, text}. The token + target chat id + master
 * switch live in the settings table (bale.token / bale.chat_id /
 * bale.enabled) and are edited from the admin panel page «ربات بله».
 *
 * THE RELAY: SmsManager::send() calls BaleService::relay() for every
 * template-keyed SMS — the SAME events, the SAME variables, the SAME
 * defaults («پیش‌فرض همون چیزی هست») — unless the admin turned the whole
 * channel (bale.enabled) or a single template (sms_templates.bale_enabled)
 * off. A custom bale_body overrides the text; NULL keeps the SMS body
 * verbatim. Relay failures NEVER touch the SMS result — they are logged
 * and the last outcome is cached for the admin page's status line.
 */
class BaleService
{
    /** Bale Bot API endpoint (Telegram-compatible). */
    public const API_BASE = 'https://tapi.bale.ai/bot';

    /** Cache keys for the admin page's «آخرین وضعیت ارسال» line. */
    protected const LAST_CACHE_KEY = 'instashop.bale.last-send';

    protected const LAST_CACHE_TTL = 86400;

    /** @var array<string, mixed>|null memo of the settings for this process */
    protected static ?array $memo = null;

    /* ───────────────────────── settings ───────────────────────── */

    protected static function settings(): array
    {
        if (static::$memo === null) {
            static::$memo = [
                'enabled' => Setting::get('bale.enabled', '0') === '1',
                'token' => (string) Setting::get('bale.token', ''),
                'chat_id' => (string) Setting::get('bale.chat_id', ''),
            ];
        }

        return static::$memo;
    }

    /** Forget the per-process memo (after the admin saves new values). */
    public static function forgetSettings(): void
    {
        static::$memo = null;
    }

    public static function enabled(): bool
    {
        return static::settings()['enabled'];
    }

    public static function token(): string
    {
        return static::settings()['token'];
    }

    public static function chatId(): string
    {
        return static::settings()['chat_id'];
    }

    /** The whole channel can fire: master switch ON + token + chat id present. */
    public static function configured(): bool
    {
        return static::enabled()
            && trim(static::token()) !== ''
            && trim(static::chatId()) !== '';
    }

    /** Whether a token is stored at all (drives the admin «ذخیره شده» hint). */
    public static function hasToken(): bool
    {
        return trim((string) Setting::get('bale.token', '')) !== '';
    }

    /* ───────────────────────── sending ───────────────────────── */

    /**
     * Send a raw text to the configured chat. Never throws — the caller's
     * business flow (an SMS-driven order event) must not break because a
     * messenger webhook hiccuped; failures land in the log + last-status.
     */
    public static function send(string $text): array
    {
        $token = trim(static::token());
        $chatId = trim(static::chatId());

        if ($token === '' || $chatId === '') {
            return static::remember(false, 'توکن یا شناسهٔ گفتگو تنظیم نشده است.');
        }

        try {
            $response = Http::asJson()
                ->timeout(8)
                ->connectTimeout(5)
                ->post(static::API_BASE.$token.'/sendMessage', [
                    'chat_id' => $chatId,
                    'text' => $text,
                ]);

            if ($response->successful()) {
                return static::remember(true, null, mb_substr($text, 0, 120));
            }

            $error = $response->json('description') ?? ('HTTP '.$response->status());

            return static::remember(false, (string) $error);
        } catch (\Throwable $e) {
            return static::remember(false, mb_substr($e->getMessage(), 0, 300));
        }
    }

    /* ───────────────────────── the relay ───────────────────────── */

    /**
     * The single choke point called from SmsManager::send() for every
     * template-keyed SMS send. Skips silently when the channel is off,
     * the template row does not exist, or the template's Bale switch is
     * off — otherwise delivers the SAME text the SMS carries (or the
     * admin's bale_body override) to the configured chat.
     */
    public static function relay(SmsMessage $message): void
    {
        if (! static::configured()) {
            return;
        }

        $key = (string) ($message->templateKey ?? '');

        if ($key === '') {
            return; // raw texts (no template) are not relayed
        }

        $template = SmsTemplates::find($key);

        if ($template === null || ! $template->bale_enabled) {
            return;
        }

        // The text: the admin's Bale override when one exists, otherwise
        // exactly what the SMS carries. An empty SMS body (disabled SMS
        // template) falls back to rendering the registry body so the Bale
        // channel stays independent of the SMS channel's own toggle.
        // body() can throw for a suppressed message (no view rendered) —
        // a failed mirror must never bubble into the SMS flow.
        try {
            $body = (string) $message->body();
        } catch (\Throwable) {
            $body = '';
        }

        if ((string) ($template->bale_body ?? '') !== '') {
            $body = static::renderBaleBody($template->bale_body, $message->data);
        } elseif ($body === '') {
            $body = SmsTemplates::render($template, array_merge(
                ['app_name' => (string) Setting::get('theme.app_name', 'Mallona')],
                $message->data,
            ));
        }

        if (trim($body) === '') {
            return;
        }

        $result = static::send($body);

        if (! $result['ok']) {
            Log::warning('bale-relay-failed', [
                'template' => $key,
                'error' => $result['error'],
            ]);
        }
    }

    /**
     * Render the admin's Bale text: swap {variables} with the message
     * data; unknown ones stay; {app_name} always resolves (same contract
     * as SmsTemplates::render).
     */
    protected static function renderBaleBody(string $body, array $data): string
    {
        $pairs = [];

        preg_match_all('/\{([a-zA-Z0-9_.]+)\}/', $body, $matches);

        foreach (array_unique($matches[1] ?? []) as $var) {
            if (isset($data[$var])) {
                $pairs['{'.$var.'}'] = (string) $data[$var];
            } elseif ($var === 'app_name') {
                $pairs['{app_name}'] = (string) Setting::get('theme.app_name', 'Mallona');
            }
        }

        return strtr($body, $pairs);
    }

    /* ────────────────────── admin helpers ────────────────────── */

    /**
     * Test send from the admin page — returns an [ok, error] pair the
     * component turns into a toast. Bypasses nothing: it exercises the
     * exact production path (token + chat id + sendMessage).
     */
    public static function testSend(string $text): array
    {
        $result = static::send($text);

        return ['ok' => $result['ok'], 'error' => $result['error']];
    }

    /**
     * «دریافت خودکار شناسهٔ گفتگو» — reads the bot's getUpdates and
     * returns the chat id of the most recent chat that messaged the bot
     * (the admin must have sent the bot a message first). Returns an
     * [ok, error/chat_id/title] array.
     */
    public static function discoverChatId(): array
    {
        $token = trim(static::token());

        if ($token === '') {
            return ['ok' => false, 'error' => 'اول توکن ربات را ذخیره کنید.'];
        }

        try {
            $response = Http::timeout(8)->connectTimeout(5)
                ->get(static::API_BASE.$token.'/getUpdates', ['limit' => 10]);

            if (! $response->successful()) {
                return ['ok' => false, 'error' => (string) ($response->json('description') ?? 'HTTP '.$response->status())];
            }

            $updates = $response->json('result') ?? [];

            foreach (array_reverse($updates) as $update) {
                $chat = $update['message']['chat']
                    ?? $update['edited_message']['chat']
                    ?? $update['channel_post']['chat']
                    ?? null;

                if (isset($chat['id'])) {
                    return [
                        'ok' => true,
                        'chat_id' => (string) $chat['id'],
                        'title' => (string) ($chat['first_name'] ?? $chat['title'] ?? $chat['username'] ?? ''),
                    ];
                }
            }

            return ['ok' => false, 'error' => 'هیچ گفتگویی پیدا نشد — اول در بله به ربات خود یک پیام بدهید و دوباره تلاش کنید.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => mb_substr($e->getMessage(), 0, 300)];
        }
    }

    /** Last relay/test outcome for the admin page's status line. */
    public static function lastSend(): ?array
    {
        $cached = cache()->get(self::LAST_CACHE_KEY);

        return is_array($cached) ? $cached : null;
    }

    protected static function remember(bool $ok, ?string $error, ?string $text = null): array
    {
        try {
            cache()->put(self::LAST_CACHE_KEY, [
                'ok' => $ok,
                'error' => $error,
                'text' => $text,
                'at' => now()->timestamp,
            ], self::LAST_CACHE_TTL);
        } catch (\Throwable $e) {
            // cache backend trouble must never break a send
        }

        if (! $ok && $error !== null) {
            Log::warning('bale-send-failed', ['error' => $error]);
        }

        return ['ok' => $ok, 'error' => $error];
    }
}
