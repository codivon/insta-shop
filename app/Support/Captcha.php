<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;

/**
 * v0.33.0 — Unified robot-check service (ربات‌گیر) for EVERY protected
 * surface of the app, driven by Developer Settings → امنیت.
 *
 *  Six enforcement points (contexts):
 *    admin_login · register (seller shop signup) · seller_login ·
 *    customer_login · comments (story دیدگاه) · forgot_password (reserved)
 *
 *  Drivers per context:
 *    image      — noisy PNG (GD), answer only in the session (OCR-proof)
 *    math       — advanced SVG math challenge with Persian digits + noise;
 *                 the expression is drawn (never DOM text), the answer is
 *                 one-time with a 5-minute expiry, Persian & Latin digits
 *                 are both accepted
 *    hcaptcha · turnstile · recaptcha — cloud widgets verified
 *                 SERVER-SIDE against the provider's siteverify endpoint
 *
 *  Every challenge ALSO carries the two invisible guards:
 *    honeypot   — a hidden field bots autofill; filling it = block IP
 *    time trap  — a form submitted faster than X seconds is bot-typical
 *
 *  Fail-safe philosophy (inherited from the old admin login): when a cloud
 *  driver has no keys or GD is missing, we silently degrade DOWN the chain
 *  (cloud → image → math) but NEVER degrade to "no check at all" on a
 *  production install — an operator fixes their keys, an attacker does not
 *  wait for them.
 */
class Captcha
{
    /** All enforcement points, in form order. */
    public const CONTEXTS = [
        'admin_login' => 'فرم ورود پنل مدیریت',
        'register' => 'فرم ایجاد حساب جدید فروشگاه',
        'seller_login' => 'فرم ورود پنل فروشندگان (seller)',
        'customer_login' => 'قدم اول ورود مشتری (موبایل)',
        'comments' => 'دیدگاه‌ها و بررسی‌ها',
        'forgot_password' => 'فرم بازیابی رمز عبور',
    ];

    public const DRIVERS = [
        'image' => 'تصویری حرف‌عددی',
        'math' => 'ریاضی پیشرفته',
        'hcaptcha' => 'hCaptcha',
        'turnstile' => 'Cloudflare Turnstile',
        'recaptcha' => 'Google reCAPTCHA',
    ];

    /** Cloud widgets + their server-verification endpoints. */
    protected const CLOUD_ENDPOINTS = [
        'hcaptcha' => 'https://api.hcaptcha.com/siteverify',
        'turnstile' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
        'recaptcha' => 'https://www.google.com/recaptcha/api/siteverify',
    ];

    /* ═══════════════════════════ settings ═══════════════════════════ */

    /** Master switch AND the per-context switch must both be on. */
    public static function enabled(string $context): bool
    {
        if (! SchemaReady::check('settings')) {
            return false;
        }

        try {
            if (! (bool) Setting::get('security.captcha.enabled', false)) {
                return false;
            }

            return (bool) Setting::get('security.captcha.'.$context, false);
        } catch (\Throwable) {
            return false;
        }
    }

    /** Whether ANY context (or the master) is currently on — layout hint. */
    public static function masterEnabled(): bool
    {
        try {
            if (! SchemaReady::check('settings')) {
                return false;
            }

            return (bool) Setting::get('security.captcha.enabled', false);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Effective driver for a context. Cloud drivers without their secret
     * pair configured fall back to the local chain so a half-configured
     * admin panel can never silently remove the protection.
     */
    public static function driver(string $context): string
    {
        $driver = (string) Setting::get('security.captcha.driver.'.$context, 'image');

        if (isset(self::CLOUD_ENDPOINTS[$driver]) && ! self::cloudReady($driver)) {
            $driver = ImageCaptcha::available() ? 'image' : 'math';
        }

        if ($driver === 'image' && ! ImageCaptcha::available()) {
            $driver = 'math';
        }

        return in_array($driver, ['image', 'math', 'hcaptcha', 'turnstile', 'recaptcha'], true)
            ? $driver
            : 'image';
    }

    /** Cloud provider has BOTH keys configured (site + secret). */
    public static function cloudReady(string $driver): bool
    {
        $site = trim((string) Setting::get('security.captcha.'.$driver.'_site_key', ''));
        $secret = trim((string) Setting::get('security.captcha.'.$driver.'_secret', ''));

        return $site !== '' && $secret !== '';
    }

    /** Public site key of a cloud driver ('' when not configured). */
    public static function cloudSiteKey(string $driver): string
    {
        return trim((string) Setting::get('security.captcha.'.$driver.'_site_key', ''));
    }

    /* ═══════════════════════ challenge lifecycle ═══════════════════════ */

    /** Issue a fresh local challenge (image/math) into the session. */
    public static function issue(string $context): void
    {
        $driver = self::driver($context);

        if ($driver === 'image') {
            ImageCaptcha::issue($context);

            return;
        }

        if ($driver === 'math') {
            [$question, $answer] = self::mathQuestion();
            $seed = random_int(1, PHP_INT_MAX);

            session([
                'captcha.'.$context.'.question' => $question,
                'captcha.'.$context.'.answer' => (string) $answer,
                'captcha.'.$context.'.seed' => $seed,
                'captcha.'.$context.'.at' => now()->timestamp,
            ]);
        }
    }

    /**
     * Data the blade partial needs to render the widget of this context.
     * Cloud drivers return the site key; locals return the rendered media.
     *
     * @return array{driver: string, image: string, svg: string, provider: string, site_key: string}
     */
    public static function field(string $context): array
    {
        $driver = self::driver($context);

        return [
            'driver' => $driver,
            'image' => $driver === 'image' ? ImageCaptcha::dataUri($context) : '',
            'svg' => $driver === 'math' ? self::mathSvg((string) session('captcha.'.$context.'.question', ''), (int) session('captcha.'.$context.'.seed', 0)) : '',
            'provider' => isset(self::CLOUD_ENDPOINTS[$driver]) ? $driver : '',
            'site_key' => isset(self::CLOUD_ENDPOINTS[$driver]) ? self::cloudSiteKey($driver) : '',
        ];
    }

    /**
     * Verify a local (image/math) answer. One-time: the challenge is
     * consumed on the FIRST verify call (pass or fail), and a stale
     * challenge (older than 5 minutes) is always rejected.
     */
    public static function verify(string $context, string $answer): bool
    {
        $driver = self::driver($context);

        if ($driver === 'image') {
            $ok = ImageCaptcha::verify($answer, $context);
            ImageCaptcha::forget($context);

            return $ok;
        }

        $expected = (string) session('captcha.'.$context.'.answer', '');
        $issuedAt = (int) session('captcha.'.$context.'.at', 0);

        session()->forget([
            'captcha.'.$context.'.answer',
            'captcha.'.$context.'.question',
        ]);

        if ($expected === '' || $issuedAt <= 0) {
            return false;
        }

        if ((now()->timestamp - $issuedAt) > 300) { // ۵ دقیقه انقضا
            return false;
        }

        return hash_equals($expected, (string) self::numeric(self::normalizeDigits($answer)));
    }

    /**
     * Server-side verification of a cloud widget token.
     * FAIL-CLOSED on any transport error — an unreachable provider is a
     * hosting problem, not a permission slip for bots.
     */
    public static function verifyCloud(string $driver, ?string $token): bool
    {
        if (! isset(self::CLOUD_ENDPOINTS[$driver])) {
            return false;
        }

        $secret = trim((string) Setting::get('security.captcha.'.$driver.'_secret', ''));

        if ($secret === '' || trim((string) $token) === '') {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(8)->post(self::CLOUD_ENDPOINTS[$driver], [
                'secret' => $secret,
                'response' => $token,
                'remoteip' => (string) request()->ip(),
            ]);

            return (bool) ($response->json('success') ?? false);
        } catch (\Throwable) {
            return false;
        }
    }

    public static function forget(string $context): void
    {
        ImageCaptcha::forget($context);
        session()->forget([
            'captcha.'.$context.'.answer',
            'captcha.'.$context.'.question',
            'captcha.'.$context.'.seed',
            'captcha.'.$context.'.at',
        ]);
    }

    /* ═══════════════════════ invisible guards ═══════════════════════ */

    /** Honeypot on? (no UX cost — default ON) */
    public static function honeypotEnabled(): bool
    {
        try {
            if (! SchemaReady::check('settings')) {
                return false;
            }

            return (bool) Setting::get('security.honeypot_enabled', true);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * The honeypot field must arrive EMPTY. A filled field = bot — the IP
     * goes straight into the bot-trap block list.
     */
    public static function honeypotPassed(string $value): bool
    {
        if (! self::honeypotEnabled()) {
            return true;
        }

        if (trim($value) !== '') {
            BotTrap::hit('هانی‌پات پر شد');

            return false;
        }

        return true;
    }

    /** Record the moment a protected form was rendered (time trap). */
    public static function stampForm(string $context): void
    {
        session(['captcha.'.$context.'.stamped' => now()->timestamp]);
    }

    /** Time trap on? */
    public static function timeTrapSeconds(): int
    {
        try {
            if (! SchemaReady::check('settings')) {
                return 0;
            }

            return max(0, min(30, (int) Setting::get('security.time_trap_seconds', 0)));
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * A submission faster than the configured minimum is bot-typical and is
     * rejected. Zero (or no stamp — e.g. cached page) = disabled.
     */
    public static function timeTrapPassed(string $context): bool
    {
        $minimum = self::timeTrapSeconds();

        if ($minimum === 0) {
            return true;
        }

        $stamped = (int) session('captcha.'.$context.'.stamped', 0);

        if ($stamped === 0) {
            return true; // no stamp yet (first render pending) — don't lock out
        }

        return (now()->timestamp - $stamped) >= $minimum;
    }

    /* ═══════════════════════ lockout (brute-force) ═══════════════════════ */

    /** Scopes of the قفل تلاش‌ها table. */
    public const LOCKOUT_SCOPES = [
        'admin' => 'ورود مدیر',
        'customer' => 'ورود مشتری',
        'comments' => 'دیدگاه‌ها و بررسی‌ها',
    ];

    /**
     * [enabled, max attempts, window minutes] of a lockout scope.
     * Legacy keys (security.login_max_attempts / …_lockout_minutes) keep
     * working as the admin-scope fallback.
     */
    public static function lockout(string $scope): array
    {
        try {
            if (! SchemaReady::check('settings')) {
                return [true, 5, 10];
            }

            if (! (bool) Setting::get('security.lockout.enabled', true)) {
                return [false, 0, 0];
            }

            $max = (int) Setting::get('security.lockout.'.$scope.'.max', 5);
            $minutes = (int) Setting::get('security.lockout.'.$scope.'.minutes', 10);

            if ($scope === 'admin') {
                $max = (int) Setting::get('security.lockout.admin.max',
                    (int) Setting::get('security.login_max_attempts', 5));
                $minutes = (int) Setting::get('security.lockout.admin.minutes',
                    (int) Setting::get('security.login_lockout_minutes', 10));
            }

            return [true, max(3, $max), max(1, $minutes)];
        } catch (\Throwable) {
            return [true, 5, 10];
        }
    }

    /* ═══════════════════════ math challenge internals ═══════════════════════ */

    /**
     * Advanced math question — complexity from captchaMathOperands:
     *   2 → ۷ + ۴ · 3 → (۷ + ۴) × ۵ · 4 → (۷ + ۴) × ۵ − ۸
     *
     * @return array{0: string, 1: int} [display expression, numeric answer]
     */
    protected static function mathQuestion(): array
    {
        try {
            $operands = (int) Setting::get('security.captcha.math_operands', 2);
        } catch (\Throwable) {
            $operands = 2;
        }

        $operands = in_array($operands, [2, 3, 4], true) ? $operands : 2;

        $a = random_int(2, 9);
        $b = random_int(1, 9);

        if ($operands === 2) {
            return match (random_int(0, 2)) {
                0 => ["{$a} + {$b}", $a + $b],
                1 => [$a >= $b ? "{$a} − {$b}" : "{$b} − {$a}", abs($a - $b)],
                default => ["{$a} × {$b}", $a * $b],
            };
        }

        $c = random_int(2, 5);

        if ($operands === 3) {
            return ["({$a} + {$b}) × {$c}", ($a + $b) * $c];
        }

        $d = random_int(1, 9);
        $value = ($a + $b) * $c;

        if ($d >= $value) {
            $d = 1;
        }

        return ["({$a} + {$b}) × {$c} − {$d}", $value - $d];
    }

    /** Latin digits → Persian digits (operators/parens survive — unlike Fmt::fa). */
    public static function faDigits(string $value): string
    {
        return strtr($value, [
            '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
            '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        ]);
    }

    /**
     * Render the math expression as an SVG with Persian digits, per-glyph
     * rotation and a little noise — the answer is never DOM text. The seed
     * keeps the SVG stable across Livewire re-renders of one challenge.
     */
    public static function mathSvg(string $expression, int $seed = 0): string
    {
        if ($expression === '') {
            return '';
        }

        $glyphs = mb_str_split(self::faDigits($expression));

        mt_srand($seed > 0 ? $seed : random_int(1, PHP_INT_MAX));

        try {
            $width = 220;
            $height = 64;
            $elements = [];

            // faint noise dots
            for ($i = 0; $i < 26; $i++) {
                $x = random_int(4, $width - 4);
                $y = random_int(6, $height - 6);
                $r = random_int(1, 2) / 1.4;
                $shade = random_int(140, 190);
                $elements[] = sprintf(
                    '<circle cx="%d" cy="%d" r="%.1f" fill="rgb(%d,%d,%d)" opacity="0.5"/>',
                    $x, $y, $r, $shade, $shade, $shade + random_int(0, 15),
                );
            }

            // interference lines
            for ($i = 0; $i < 3; $i++) {
                $shade = random_int(120, 170);
                $elements[] = sprintf(
                    '<line x1="%d" y1="%d" x2="%d" y2="%d" stroke="rgb(%d,%d,%d)" stroke-width="%d" opacity="0.45"/>',
                    random_int(0, 50), random_int(6, $height - 6),
                    random_int($width - 60, $width), random_int(6, $height - 6),
                    $shade, $shade, $shade, random_int(1, 2),
                );
            }

            // the glyphs — Persian digits, each tilted its own way
            $count = count($glyphs);
            $slot = ($width - 40) / max(1, $count);

            foreach ($glyphs as $i => $glyph) {
                if (trim($glyph) === '') {
                    continue;
                }

                $x = (int) (20 + $slot * $i + $slot / 2);
                $y = $height / 2 + random_int(-4, 4) + 7;
                $angle = random_int(-24, 24);
                $size = random_int(22, 26);
                $shade = random_int(45, 90);

                $elements[] = sprintf(
                    '<text x="%d" y="%.0f" font-size="%d" font-weight="700" fill="rgb(%d,%d,%d)" text-anchor="middle" transform="rotate(%d %d %.0f)" font-family="Vazirmatn, Tahoma, sans-serif">%s</text>',
                    $x, $y, $size, $shade, $shade, $shade + 10, $angle, $x, $y,
                    htmlspecialchars($glyph, ENT_QUOTES, 'UTF-8'),
                );
            }

            $svg = sprintf(
                '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d" role="img" aria-label="مسئلهٔ ریاضی"><rect width="%d" height="%d" rx="10" fill="rgb(246,248,251)"/>%s</svg>',
                $width, $height, $width, $height, $width, $height, implode('', $elements),
            );

            return $svg;
        } finally {
            mt_srand(); // restore entropy
        }
    }

    /* ═══════════════════════ digit helpers ═══════════════════════ */

    /** Persian/Arabic digits → Latin. */
    public static function normalizeDigits(string $input): string
    {
        return strtr(trim($input), [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
    }

    protected static function numeric(string $input): int
    {
        preg_match('/-?\d+/', $input, $m);

        return (int) ($m[0] ?? 0);
    }
}
