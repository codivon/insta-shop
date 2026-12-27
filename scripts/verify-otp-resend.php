<?php

/*
 * Mallona v0.66.0 — tiered OTP resend cooldown verification.
 *
 * Owner rule: «تایم ارسال مجدد اول 120 ثانیه و ارسال مجدد دوم 300 و بقیه
 * 5 دقیقه باشه» — the first resend waits 120s after the initial code, the
 * second resend waits 300s, every resend after that waits 5 minutes (300s).
 * A fresh chain (no code inside the last 15 minutes) starts over at 120s.
 *
 * Proven on a REAL sqlite database with throwaway 099900000xx phones:
 *  ① send #1 (initial)          → next_resend_in = 120
 *  ② immediate resend           → rejected, retry_after ∈ (110..120]
 *  ③ send #2 (first resend)     → next_resend_in = 300
 *  ④ immediate resend           → rejected, retry_after ∈ (290..300]
 *  ⑤ send #3 (second resend)    → next_resend_in = 300 (بقیه ۵ دقیقه)
 *  ⑥ send #4 (third resend)     → next_resend_in = 300
 *  ⑦ chain-window freshness     → codes older than 15 min start a new chain
 *  ⑧ the resend path never validates the (empty) code box — no
 *    «کد تأیید را وارد کنید» on ارسال مجدد (Livewire rules stay step-aware)
 *
 * Run:  php scripts/verify-otp-resend.php   (safe on a dev database only —
 * throwaway phones 099900001xx, rows removed at the end).
 */

use App\Livewire\Customer\Auth\PhoneLogin;
use App\Livewire\Seller\Auth\PhoneAuth;
use App\Models\OtpCode;
use App\Services\OtpService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\RateLimiter;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$pass = 0;
$fail = 0;

function check(string $label, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? '  PASS ' : '  FAIL ').$label.($detail !== '' && ! $ok ? " — {$detail}" : '').PHP_EOL;
}

/** The log-driver dev code of the latest OTP row (send() returns it in local). */
function lastRow(string $phone, string $panel, string $purpose): OtpCode
{
    return OtpCode::where('phone', $phone)->where('panel', $panel)->where('purpose', $purpose)
        ->latest()->first();
}

/** Simulate the clock: backdate EVERY code row so the cooldown has elapsed
 *  while the chain (relative order) stays intact. */
function ageRows(string $phone, int $seconds): void
{
    OtpCode::where('phone', $phone)
        ->update(['created_at' => now()->subSeconds($seconds)]);
}

$service = app(OtpService::class);

/* ── throwaway fixtures ── */
$phone = '09990000111';
$panel = 'customer';
$purpose = 'login';

RateLimiter::clear('otp-ip:'.sha1((string) request()->ip()));
RateLimiter::clear('otp-phone:'.sha1($phone.'|'.$panel));

OtpCode::where('phone', $phone)->delete();

echo PHP_EOL.'Mallona v0.66.0 — tiered OTP resend cooldown'.PHP_EOL;

/* ── ① initial send → next wait = 120 ── */
$r1 = $service->send($phone, $panel, $purpose);
check('① initial send ok', (bool) $r1['ok'], $r1['error'] ?? '');
check('① next_resend_in = 120 (ارسال مجدد اول)', ($r1['next_resend_in'] ?? null) === 120, 'got '.var_export($r1['next_resend_in'] ?? null, true));
check('① cooldownRemaining ≈ 120', ($c = $service->cooldownRemaining($phone, $panel, $purpose)) > 110 && $c <= 120, 'got '.$c);

/* ── ② immediate resend rejected with the remaining cooldown ── */
$r2 = $service->send($phone, $panel, $purpose);
check('② immediate resend rejected', ! $r2['ok']);
check('② retry_after carries the remaining cooldown', ($r2['retry_after'] ?? 0) > 100 && ($r2['retry_after'] ?? 0) <= 120, 'got '.var_export($r2['retry_after'], true));

/* ── ③ send #2 (first resend, 120s waited) → next wait = 300 ── */
ageRows($phone, 121);
$r3 = $service->send($phone, $panel, $purpose);
check('③ first resend ok', (bool) $r3['ok'], $r3['error'] ?? '');
check('③ next_resend_in = 300 (ارسال مجدد دوم)', ($r3['next_resend_in'] ?? null) === 300, 'got '.var_export($r3['next_resend_in'] ?? null, true));
check('③ cooldownRemaining ≈ 300', ($c = $service->cooldownRemaining($phone, $panel, $purpose)) > 290 && $c <= 300, 'got '.$c);

/* ── ④ immediate resend rejected with ≈300 ── */
$r4 = $service->send($phone, $panel, $purpose);
check('④ immediate resend rejected', ! $r4['ok']);
check('④ retry_after ≈ 300', ($r4['retry_after'] ?? 0) > 290 && ($r4['retry_after'] ?? 0) <= 300, 'got '.var_export($r4['retry_after'], true));

/* ── ⑤ send #3 (second resend, 300s waited) → next wait = 300 ── */
ageRows($phone, 301);
$r5 = $service->send($phone, $panel, $purpose);
check('⑤ second resend ok', (bool) $r5['ok'], $r5['error'] ?? '');
check('⑤ next_resend_in = 300 (بقیه ۵ دقیقه)', ($r5['next_resend_in'] ?? null) === 300, 'got '.var_export($r5['next_resend_in'] ?? null, true));

/* ── ⑥ send #4 (third resend, 300s waited) → still 300 ── */
ageRows($phone, 301);
$r6 = $service->send($phone, $panel, $purpose);
check('⑥ third resend ok', (bool) $r6['ok'], $r6['error'] ?? '');
check('⑥ next_resend_in = 300 (بقیه ۵ دقیقه)', ($r6['next_resend_in'] ?? null) === 300, 'got '.var_export($r6['next_resend_in'] ?? null, true));

/* ── ⑦ chain window freshness: backdate every code beyond 15 min ── */
OtpCode::where('phone', $phone)->update(['created_at' => now()->subMinutes(20)]);
check('⑦ stale chain → cooldown 0 (fresh session)', $service->cooldownRemaining($phone, $panel, $purpose) === 0, 'got '.$service->cooldownRemaining($phone, $panel, $purpose));
$r7 = $service->send($phone, $panel, $purpose);
check('⑦ fresh chain first send ok', (bool) $r7['ok'], $r7['error'] ?? '');
check('⑦ fresh chain next_resend_in = 120 again', ($r7['next_resend_in'] ?? null) === 120, 'got '.var_export($r7['next_resend_in'] ?? null, true));

/* ── ⑧ the resend action never runs the code-box validation ── */
$component = new PhoneLogin;
$component->phone = $phone;
$component->step = 'code';
$component->code = ''; // the exact reported scenario: empty box + ارسال مجدد
$component->resendOtp();
$bag = $component->getErrorBag();
check('⑧ resend with empty code box → NO «کد تأیید را وارد کنید»', ! $bag->has('code'), $bag->has('code') ? $bag->first('code') : '');
check('⑧ resend re-armed the countdown (resendIn = 120)', $component->resendIn === 120, 'got '.var_export($component->resendIn, true));

$sellerComponent = new PhoneAuth;
$sellerComponent->phone = '09990000122';
$sellerComponent->step = 'code';
$sellerComponent->code = '';
$sellerComponent->mode = 'login';
$sellerComponent->resendOtp(); // unknown phone → send fails softly, still no validation error
check('⑧ seller resend with empty code box → NO validation error', ! $sellerComponent->getErrorBag()->has('code'), '');

/* ── ⑨ tiered constants & purpose isolation ── */
check('⑨ FIRST_RESEND_SECONDS = 120', OtpService::FIRST_RESEND_SECONDS === 120);
check('⑨ RESEND_SECONDS = 300 (۵ دقیقه)', OtpService::RESEND_SECONDS === 300);
check('⑨ purpose isolation (register ≠ login chain)', $service->cooldownRemaining($phone, $panel, 'register') === 0, 'got '.$service->cooldownRemaining($phone, $panel, 'register'));

/* ── cleanup: remove every throwaway row ── */
OtpCode::where('phone', 'like', '09990000%')->delete();

echo PHP_EOL.($fail === 0
    ? "ALL CHECKS PASSED ({$pass} checks)"
    : "FAILED: {$fail} of ".($pass + $fail)).PHP_EOL;

exit($fail === 0 ? 0 : 1);
