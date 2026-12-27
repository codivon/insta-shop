<?php

namespace App\Support\Sms;

use App\Models\Setting;
use App\Models\SmsTemplate;
use App\Support\SchemaReady;

/**
 * Central SMS-template registry («مرکز پیامک»).
 *
 * Resolves a template from the DB (cached), renders its body by swapping
 * {variables}, attaches the provider pattern code for pattern-based
 * providers (کاوه‌نگار Verify/Lookup، آی‌پی‌پنل/فراز pattern، sms.ir
 * UltraFast، ملی‌پیامک BaseServiceNumber) and falls back to the legacy
 * sms/ blade views when the table has not been seeded yet.
 *
 *   $msg  = SmsTemplates::make('otp_login', $phone, ['code' => '123456', 'minutes' => 5], 'seller');
 *   $res  = app(SmsManager::class)->send($msg);
 *   // or one-liner:
 *   $res  = SmsTemplates::send('otp_login', $phone, ['code' => '123456', 'minutes' => 5]);
 */
class SmsTemplates
{
    /** Cache lifetime for template rows. */
    protected const TTL_SECONDS = 300;

    /** Group registry: slug => [label, icon] (sidebar/filter chips). */
    public const GROUPS = [
        'orders' => ['سفارش‌ها', 'bag'],
        'sellers' => ['فروشندگان و فروشگاه‌ها', 'store'],
        'wallet' => ['کیف پول و مالی', 'wallet'],
        'support' => ['پشتیبانی', 'headset'],
        'subscription' => ['اشتراک و نردبان', 'crown'],
        'auth' => ['ورود و احراز', 'message'],
    ];

    /**
     * v0.67.0 — the template body's {variable}s as EVERY OCCURRENCE, in
     * order of appearance. This is the positional contract for
     * ملی‌پیامک BaseServiceNumber: the official docs define the values as
     * «متغیرهای موجود در متن … که هر کدام یک اندیس از آرایه می‌باشد» — one
     * array slot PER OCCURRENCE, and the panel substitutes the same value
     * into every repeat of that variable. The owner's panel patterns
     * repeat the code variable (their «کد ورود» pattern is
     * «کد ورود شما: {1}↵اعتبار: {2} دقیقه↵mallona.ir↵@mallona.ir #{1}» —
     * {1} twice), so the correct payload is THREE values
     * (code;minutes;code). Sending one value per DISTINCT variable (the
     * v0.64–v0.66 contract) was rejected by the panel with Value=-5
     * («متغیرها با توجه به متن پیشفرض بدرستی ارسال نشده است») — the
     * empirical proof that the panel counts occurrences, not distinct
     * variables. Templates without repeats behave exactly like before
     * (occurrence order == distinct order); providers with named
     * placeholders (کاوه‌نگار token، آی‌پی‌پنل variable، sms.ir
     * UltraFast، ملی‌پیامک BaseServiceNumber) keep the distinct
     * $patternData map.
     *
     * @return list<string>
     */
    public static function variableOccurrences(string $body): array
    {
        preg_match_all('/\{([a-zA-Z0-9_.]+)\}/', $body, $matches);

        return $matches[1] ?? [];
    }

    /** Legacy view fallback for keys that predate the templates table. */
    protected const VIEW_FALLBACKS = ['otp_login' => 'otp'];

    /* ─────────────────────────── lookup ─────────────────────────── */

    public static function find(string $key): ?SmsTemplate
    {
        if (! SchemaReady::check('sms_templates')) {
            return null;
        }

        // Cache the RAW attribute strings (never the Eloquent object nor
        // pre-cast values — re-casting already-cast arrays throws).
        $data = cache()->remember(
            'instashop.sms-template.v2.'.$key,
            self::TTL_SECONDS,
            fn () => SmsTemplate::query()->where('key', $key)->first()?->getRawOriginal(),
        );

        if (! is_array($data) || $data === []) {
            return null;
        }

        return (new SmsTemplate)->setRawAttributes($data, true);
    }

    public static function flush(string $key): void
    {
        cache()->forget('instashop.sms-template.v2.'.$key);
    }

    /* ─────────────────────────── rendering ─────────────────────── */

    /**
     * Swap {placeholders} — unknown ones stay untouched.
     *
     * v0.58.0 — {app_name} is auto-resolved from theme.app_name (Mallona)
     * even when a caller forgets to pass it, so the site name ALWAYS
     * closes every text (owner requirement: brand at the end of the SMS).
     */
    public static function render(?SmsTemplate $template, array $data): string
    {
        if ($template === null) {
            return '';
        }

        $pairs = [];

        foreach ($template->variables ?? [] as $var) {
            if (isset($data[$var])) {
                $pairs['{'.$var.'}'] = (string) $data[$var];

                continue;
            }

            if ($var === 'app_name') {
                $pairs['{app_name}'] = (string) Setting::get('theme.app_name', 'Mallona');

                continue;
            }

            $pairs['{'.$var.'}'] = '{'.$var.'}';
        }

        return strtr($template->body, $pairs);
    }

    /** Stored sample values (merged with app_name default) for previews. */
    public static function sampleData(?SmsTemplate $template): array
    {
        return array_merge(
            ['app_name' => (string) Setting::get('theme.app_name', 'Mallona')],
            $template->sample_data ?? [],
        );
    }

    /** Live-preview text with sample data. */
    public static function preview(string $key, array $override = []): string
    {
        $template = self::find($key);

        if ($template === null) {
            return '';
        }

        return self::render($template, array_merge(self::sampleData($template), $override));
    }

    /* ─────────────────────────── messages ─────────────────────── */

    /**
     * Build an SmsMessage from a stored template: text body for body-text
     * drivers + pattern code for pattern-driven drivers (set through
     * ->template(); drivers prefer it over the raw body).
     */
    public static function make(string $key, string $to, array $data = [], ?string $panel = null): SmsMessage
    {
        $template = self::find($key);

        $message = SmsMessage::make($to)->panel($panel ?? 'landing');

        // Audit anchor: which template produced this message.
        $message->templateKey = $key;

        // v0.58.0 — a DISABLED template stops the send completely (the
        // «غیرفعال» toggle in قالب‌های پیامک means OFF for pattern
        // providers too). The audit row is still written by SmsManager
        // with status=skipped so the admin sees why nothing arrived.
        if ($template !== null && ! $template->enabled) {
            $message->text('');
            $message->suppressed = true;

            return $message;
        }

        if ($template !== null) {
            $message->text(self::render($template, $data));

            // v0.18.1 FIX: always carry the variable map along with the
            // pattern code — SmsMessage::template() RESETS ->data when the
            // second arg is omitted, so pattern-based providers
            // (کاوه‌نگار token، آی‌پی‌پنل variable، sms.ir ParameterArray،
            // ملی‌پیامک segments) previously received EMPTY values even
            // with everything configured — the «با تنظیم هم کار نمی‌کند» bug.
            //
            // v0.59.0 — the pattern values are now BUILT from the template's
            // declared variable order (same source the body render uses),
            // so:
            //   1. positional providers (ملی‌پیامک «;» segments، کاوه‌نگار
            //      positional token fallback) get a deterministic order that
            //      matches the variables row of the template card;
            //   2. {app_name} is ALWAYS inside the pattern values (resolved
            //      from theme.app_name) — the brand at the end of the text
            //      requirement applies to pattern sends too, not just the
            //      preview body.
            if ((string) $template->pattern_code !== '') {
                $patternData = [];

                foreach ($template->variables ?? [] as $var) {
                    if (array_key_exists($var, $data)) {
                        $patternData[$var] = (string) $data[$var];
                    } elseif ($var === 'app_name') {
                        $patternData[$var] = (string) Setting::get('theme.app_name', 'Mallona');
                    } else {
                        $patternData[$var] = '{'.$var.'}';
                    }
                }

                $message->template($template->pattern_code, $patternData);

                // v0.64.0 — WebOTP (خواندن خودکار کد روی گوشی): the OTP body
                // repeats {code} inside the machine line «@mallona.ir
                // #{code}». The owner's ملی‌پیامک panel patterns repeat the
                // SAME variable (…↵mallona.ir↵@mallona.ir #{1}).
                // v0.67.0 — the «;» segments carry ONE VALUE PER OCCURRENCE
                // in order of appearance (code;minutes;code): the panel's
                // validator counts occurrences — the distinct-variable
                // payload of v0.64–v0.66 was rejected with Value=-5
                // («متغیرها با توجه به متن پیشفرض بدرستی ارسال نشده است»)
                // and the panel itself substitutes the same value into
                // every repeat of that variable. Templates without repeats
                // behave exactly like before (occurrence order ==
                // distinct order).
                $segments = [];

                foreach (self::variableOccurrences((string) $template->body) as $var) {
                    if (array_key_exists($var, $data)) {
                        $segments[] = (string) $data[$var];
                    } elseif ($var === 'app_name') {
                        $segments[] = (string) Setting::get('theme.app_name', 'Mallona');
                    } else {
                        $segments[] = '{'.$var.'}';
                    }
                }

                $message->patternSegments = $segments;
            }

            return $message;
        }

        $view = self::VIEW_FALLBACKS[$key] ?? $key;

        if (view()->exists('sms.'.$view)) {
            $message->template($view, $data);
        }

        return $message;
    }

    /** Send through the active driver + audit row, in one call. */
    public static function send(string $key, string $to, array $data = [], string $panel = 'landing', ?string $driver = null): SmsResult
    {
        return app(SmsManager::class)->send(self::make($key, $to, $data, $panel), $driver);
    }
}
