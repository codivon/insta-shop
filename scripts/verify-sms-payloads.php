<?php

/**
 * Payload assertions — verifies every SMS driver builds the exact request
 * shape of the customer's proven implementations (Http::fake, no real
 * network). Run: php scripts/verify-sms-payloads.php
 *
 * v0.60.0 — MelliPayamak ApiKey migration: the credential moved to
 * sms.mellipayamak.api_key (the REST «password» parameter carries the
 * web-service ApiKey) and the free-text fallback is gone (pattern-only
 * since v0.58.0).
 *
 * v0.61.0 — MelliPayamak transport reverted to FORM-URLENCODED, verbatim
 * from the official SDK (melipayamak/php 2.0.5 SmsRest::execute →
 * http_build_query): the JSON body of v0.60.0 was rejected at transport
 * level on the owner's host with IIS «Bad Request» HTML. A plain-HTML
 * response now gets an actionable Persian hint (check 5d).
 *
 * v0.62.0 — WebOTP: the otp_login body carries the machine line
 * «@mallona.ir #{code}» (Android/iOS auto-read).
 *
 * v0.64.0 — the owner's ملی‌پیامک panel patterns REPEAT the same variable
 * (…↵mallona.ir↵@mallona.ir #{1}) instead of a separate third placeholder,
 * so the segments contract became ONE value per DISTINCT variable in
 * first-occurrence order (code;minutes — checks 0b + 4). The
 * admin.two_factor template mirrors the owner's exact 2FA pattern and the
 * OTP validity is configurable (otp.expiry_minutes, 1–30 — check 10).
 *
 * v0.68.0 — SEGMENT CONTRACT corrected to SLOT-INDEXED (owner report: the
 * SMS DELIVERED with SWAPPED values — «کد ورود شما: 5 / اعتبار: 930118
 * دقیقه» + «متغییر هارو جابه جا فرستادی»): the values array is indexed by
 * the panel's VARIABLE NUMBER — values[n] fills {n} (the docs: each
 * variable «هر کدام یک اندیس از آرایه می‌باشد» + the -5 text enumerating
 * the pattern slots as «{0},{1}…»). The owner's live test pinned it: the
 * v0.67 per-occurrence payload code;minutes;code was ACCEPTED (count =
 * N+1 slots {0}…{N}) but rendered SHIFTED — value[1] (minutes) in {1}
 * (the code slot), value[2] (code) in {2} (the minutes slot), value[0]
 * dropped ({0} absent); the v0.64–v0.66 distinct payload (2 values, no
 * slot 0) was the count-mismatch -5. New payload: filler;v1;…;vN (N+1
 * values) — filler = the LAST distinct value (slot 0 = {0} ⇒ dropped;
 * robust even if a pattern starts at {0}) — for the OTP patterns:
 * minutes;code;minutes. The panel substitutes one value into EVERY
 * occurrence of {n} (the machine line #{1} repeats the code itself).
 * The Value=-5 retry now flips to the plain distinct payload v1;…;vN
 * (slot 0 dropped — check 11). RetStatus=35 stays the panel's GENERIC
 * InvalidData status (rides along with every app-level rejection): the
 * ApiKey guidance appears only where credentials are the actual problem
 * — Value=0 or an undocumented Value — never next to -5/-1/… (check 5c).
 *
 * v0.67.0 — (superseded by v0.68.0 above) the -5 retry safety net and
 * the RetStatus=35 generic-status discovery were introduced here.
 *
 * v0.65.0 — owner report: the panel rendered «اعتبار: Mallona دقیقه»
 * because the production rows still carried {app_name} — a THIRD segment
 * the panel pattern ({1},{2},{1}) does not have. The OTP bodies now
 * mirror the owner's REAL panel patterns verbatim (check 0c) and the
 * migration force-repairs any stale row of the two OTP keys that still
 * carries {app_name} or lost the machine line (check 10e). Two more
 * panel rules: pattern placeholders can not carry FREE TEXT —
 * order.cancelled loses {reason} and points to the panel (check 10c);
 * ticket.replied sends the TICKET NUMBER instead of the subject
 * (check 10d).
 */

use App\Livewire\Admin\Settings\SmsSettings;
use App\Models\Setting;
use App\Models\SmsTemplate;
use App\Services\OtpService;
use App\Support\AdminTwoFactor;
use App\Support\Sms\SmsManager;
use App\Support\Sms\SmsMessage;
use App\Support\Sms\SmsTemplateDefaults;
use App\Support\Sms\SmsTemplates;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$failures = [];
$CAP = null; // captured request
$CURRENT_RESPONSES = []; // pattern => response payload (mutable at request time)
$REGISTERED_PATTERNS = []; // Http::fake() is first-wins per pattern → register once
$RESPONSE_QUEUE = []; // pattern => sequential payloads (each request pops the next)
$SENT_TEXTS = []; // every BaseServiceNumber text payload, in order

function fakePattern(string $pattern, array|string $response): void
{
    global $CAP, $CURRENT_RESPONSES, $REGISTERED_PATTERNS;

    $CURRENT_RESPONSES[$pattern] = $response;

    if (! isset($REGISTERED_PATTERNS[$pattern])) {
        $REGISTERED_PATTERNS[$pattern] = true;

        Http::fake([$pattern => function ($request) use ($pattern) {
            global $CAP, $CURRENT_RESPONSES, $RESPONSE_QUEUE, $SENT_TEXTS;
            $CAP = $request;
            $SENT_TEXTS[] = (string) ($request->data()['text'] ?? '');

            // v0.67.0 — sequential responses (check 11): each matching
            // request pops the next queued payload before falling back to
            // the static one — Http::fake() MERGES stubs and the OLDEST
            // matching stub wins, so the sequence must live inside this
            // single registered handler.
            if (! empty($RESPONSE_QUEUE[$pattern])) {
                return Http::response(array_shift($RESPONSE_QUEUE[$pattern]));
            }

            return Http::response($CURRENT_RESPONSES[$pattern]);
        }]);
    }
}

/** v0.67.0 — queue N responses for the pattern (popped in request order). */
function fakePatternSequence(string $pattern, array $responses): void
{
    global $RESPONSE_QUEUE, $SENT_TEXTS;

    $RESPONSE_QUEUE = [];
    $SENT_TEXTS = [];
    $RESPONSE_QUEUE[$pattern] = $responses;

    fakePattern($pattern, []); // no-op when the stub is already registered
}

function req(): Request
{
    global $CAP;

    return $CAP;
}

function check(string $label, bool $cond, string $detail = ''): void
{
    global $failures;
    echo ($cond ? 'PASS' : 'FAIL').'  '.$label.($cond ? '' : "  → $detail").PHP_EOL;
    if (! $cond) {
        $failures[] = $label;
    }
}

// ── Setup: settings + otp_login template with pattern ──────────────────────
Setting::setMany([
    'sms.kavenegar.api_key' => 'KN-KEY-1',
    'sms.ippanel.username' => 'ipanel-user',
    'sms.ippanel.password' => 'ipanel-pass',
    'sms.ippanel.from' => '+983000505',
    'sms.farazsms.api_key' => 'FZ-API-KEY',
    'sms.farazsms.from' => '+981000505',
    'sms.mellipayamak.username' => 'melli-user',
    'sms.mellipayamak.api_key' => 'MELI-API-KEY',
    'sms.restfulsms.api_key' => 'SMSIR-USER-KEY',
    'sms.restfulsms.secret_key' => 'SMSIR-SECRET',
]);

$tpl = SmsTemplate::query()->where('key', 'otp_login')->firstOrFail();
$tpl->update(['pattern_code' => 'PATTERN-123', 'enabled' => true]);
SmsTemplates::flush('otp_login');

$manager = app(SmsManager::class);

// ── 0. Root-cause regression: make() must keep variables alongside pattern ─
$msg = SmsTemplates::make('otp_login', '989121112233', ['code' => '654321', 'minutes' => 5], 'customer');
check('SmsTemplates::make keeps pattern', $msg->template === 'PATTERN-123', "got {$msg->template}");
check('SmsTemplates::make keeps data (code)', ($msg->data['code'] ?? '') === '654321', 'data lost: '.json_encode($msg->data, JSON_UNESCAPED_UNICODE));
check('SmsTemplates::make keeps data (minutes)', ((string) ($msg->data['minutes'] ?? '')) === '5', 'data lost');

// ── 0b. v0.68.0 — SLOT-INDEXED segments: filler;v1;…;vN (values[n] → {n}) ──
check('otp body has WebOTP machine line', str_contains((string) $tpl->body, '@mallona.ir #{code}'), (string) $tpl->body);
check('otp machine line is the LAST line', str_ends_with(trim((string) $tpl->body), '@mallona.ir #{code}'), (string) $tpl->body);
check('patternSegments = slot-indexed (minutes;code;minutes — filler at {0})',
    $msg->patternSegments === ['5', '654321', '5'],
    json_encode($msg->patternSegments, JSON_UNESCAPED_UNICODE));

// ── 0c. v0.65.0 — the OTP body mirrors the owner's REAL panel pattern ──────
// «کد ورود شما: {1}↵اعتبار: {2} دقیقه↵mallona.ir↵@mallona.ir #{1}» —
// exactly TWO distinct variables; {app_name} must never come back (it
// made ملی‌پیامک shift the values: «اعتبار: Mallona دقیقه»). — check 0c
check('otp body mirrors the owner panel pattern (first line carries the code)',
    str_contains((string) $tpl->body, 'کد ورود شما: {code}'), (string) $tpl->body);
check('otp body has no {app_name}', ! str_contains((string) $tpl->body, '{app_name}'), (string) $tpl->body);
check('otp body has exactly 3 variable occurrences (code repeated in the machine line)',
    SmsTemplates::variableOccurrences((string) $tpl->body) === ['code', 'minutes', 'code'],
    json_encode(SmsTemplates::variableOccurrences((string) $tpl->body), JSON_UNESCAPED_UNICODE));

// no repeated variable → filler;v1;…;vN with slot 0 = last distinct value
$paidTpl = SmsTemplate::query()->where('key', 'order.paid')->first();
$paidHadPattern = $paidTpl?->pattern_code;
$paidTpl?->update(['pattern_code' => 'PAID-PATTERN']);
SmsTemplates::flush('order.paid');
$paid = SmsTemplates::make('order.paid', '989121112233', ['order_number' => '1042', 'trace' => 'TR-889'], 'customer');
check('patternSegments single-occurrence template slot-aligned (filler;v1;v2;v3)',
    $paid->patternSegments === ['Mallona', '1042', 'TR-889', 'Mallona'],
    json_encode($paid->patternSegments, JSON_UNESCAPED_UNICODE));

// ── 1. Kavenegar: verify/lookup with token=code ────────────────────────────
fakePattern('api.kavenegar.com/*', ['return' => ['status' => 200, 'message' => 'تایید شد'], 'entries' => [['messageid' => 777]]]);
$res = $manager->send(SmsTemplates::make('otp_login', '989121112233', ['code' => '654321', 'minutes' => 5], 'customer'), 'kavenegar');
$req = req();
check('kavenegar endpoint', str_contains((string) $req->url(), '/v1/KN-KEY-1/verify/lookup.json'), (string) $req->url());
check('kavenegar token=code', ($req->data()['token'] ?? '') === '654321', json_encode($req->data(), JSON_UNESCAPED_UNICODE));
check('kavenegar template', ($req->data()['template'] ?? '') === 'PATTERN-123', 'missing');
check('kavenegar ok', $res->ok, (string) $res->error);

// ── 2. IPPanel: legacy patterns endpoint with username/password ────────────
fakePattern('ippanel.com/*', ['code' => 'ok', 'data' => ['package_id' => 555]]);
$res = $manager->send(SmsTemplates::make('otp_login', '989121112233', ['code' => '654321', 'minutes' => 5], 'customer'), 'ippanel');
$req = req();
$url = (string) $req->url();
check('ippanel endpoint', str_contains($url, 'https://ippanel.com/patterns/pattern?'), $url);
check('ippanel username in query', str_contains($url, 'username=ipanel-user'), $url);
check('ippanel pattern_code in query', str_contains($url, 'pattern_code=PATTERN-123'), $url);
check('ippanel to json in query', str_contains($url, 'to=%5B%2209121112233%22%5D') || str_contains(urldecode($url), 'to=["09121112233"]'), urldecode($url));
check('ippanel input_data has code', str_contains(urldecode($url), '"code":"654321"'), urldecode($url));
check('ippanel from in query', str_contains(urldecode($url), 'from=+983000505'), urldecode($url));
check('ippanel ok', $res->ok, (string) $res->error);
check('ippanel package id', $res->providerMessageId === '555', $res->providerMessageId ?? '—');

// ── 3. FarazSms (iranpayamak): pattern with Api-Key header ─────────────────
fakePattern('api.iranpayamak.com/*', ['code' => 200, 'data' => ['message_id' => 888]]);
$res = $manager->send(SmsTemplates::make('otp_login', '989121112233', ['code' => '654321', 'minutes' => 5], 'customer'), 'farazsms');
$req = req();
$payload = json_decode((string) $req->body(), true);
check('farazsms endpoint', str_contains((string) $req->url(), 'api.iranpayamak.com/ws/v1/sms/pattern'), (string) $req->url());
check('farazsms Api-Key header', ($req->header('Api-Key')[0] ?? '') === 'FZ-API-KEY', json_encode($req->header('Api-Key')));
check('farazsms code=PATTERN-123', ($payload['code'] ?? '') === 'PATTERN-123', (string) $req->body());
check('farazsms attributes code', ($payload['attributes']['code'] ?? '') === '654321', (string) $req->body());
check('farazsms recipient', ($payload['recipient'] ?? '') === '09121112233', (string) $req->body());
check('farazsms line_number', ($payload['line_number'] ?? '') === '+981000505', (string) $req->body());
check('farazsms number_format=english', ($payload['number_format'] ?? '') === 'english', (string) $req->body());
check('farazsms ok', $res->ok, (string) $res->error);
check('farazsms message id', $res->providerMessageId === '888', $res->providerMessageId ?? '—');

// ── 4. MelliPayamak pattern mode: FORM BaseServiceNumber with ApiKey ───────
fakePattern('rest.payamak-panel.com/*', ['RetStatus' => 1, 'StrRetStatus' => 'OK', 'Value' => '9001']);
$res = $manager->send(SmsTemplates::make('otp_login', '989121112233', ['code' => '654321', 'minutes' => 5], 'customer'), 'mellipayamak');
$req = req();
$melliPayload = $req->data();
check('mellipayamak pattern endpoint', str_contains((string) $req->url(), 'BaseServiceNumber'), (string) $req->url());
check('mellipayamak form content-type (official SDK shape)', str_contains((string) ($req->header('Content-Type')[0] ?? ''), 'application/x-www-form-urlencoded'), (string) json_encode($req->header('Content-Type')));
check('mellipayamak username', ($melliPayload['username'] ?? '') === 'melli-user', (string) $req->body());
check('mellipayamak password = ApiKey', ($melliPayload['password'] ?? '') === 'MELI-API-KEY', (string) $req->body());
check('mellipayamak bodyId', ($melliPayload['bodyId'] ?? '') === 'PATTERN-123', (string) $req->body());
check('mellipayamak segments (slot-indexed: minutes;code;minutes — {0} filler first)', ($melliPayload['text'] ?? '') === '5;654321;5', $melliPayload['text'] ?? '—');
check('mellipayamak to', ($melliPayload['to'] ?? '') === '09121112233', '—');
check('mellipayamak ok', $res->ok, (string) $res->error);
check('mellipayamak audit meta carries the contract', ($res->raw['segment_contract'] ?? '') === 'slot-indexed', json_encode($res->raw, JSON_UNESCAPED_UNICODE));
check('mellipayamak meta never leaks the code', ! str_contains(json_encode($res->raw, JSON_UNESCAPED_UNICODE), '654321'), json_encode($res->raw, JSON_UNESCAPED_UNICODE));

// non-repeated template still sends slot-aligned filler;v1;…;vN
fakePattern('rest.payamak-panel.com/*', ['RetStatus' => 1, 'StrRetStatus' => 'OK', 'Value' => '9001b']);
$manager->send(SmsTemplates::make('order.paid', '989121112233', ['order_number' => '1042', 'trace' => 'TR-889'], 'customer'), 'mellipayamak');
check('mellipayamak single-occurrence segments', (req()->data()['text'] ?? '') === 'Mallona;1042;TR-889;Mallona', (string) req()->data()['text']);
$paidTpl?->update(['pattern_code' => $paidHadPattern]);
SmsTemplates::flush('order.paid');

// ── 5. MelliPayamak free text: pattern-only — fails with BodyId guidance ───
$free = SmsMessage::make('989121112233')->text('پیام تست')->panel('admin');
$res = $manager->send($free, 'mellipayamak');
check('mellipayamak free fails', ! $res->ok, '(unexpected success)');
check('mellipayamak free BodyId guidance', str_contains((string) $res->error, 'BodyId') && str_contains((string) $res->error, 'قالب‌های پیامک'), (string) $res->error);

// ── 5b. MelliPayamak numeric BodyId goes out verbatim (form contract) ──────
fakePattern('rest.payamak-panel.com/*', ['RetStatus' => 1, 'StrRetStatus' => 'OK', 'Value' => '9002']);
$tpl->update(['pattern_code' => '13579']);
SmsTemplates::flush('otp_login');
$res = $manager->send(SmsTemplates::make('otp_login', '989121112233', ['code' => '654321', 'minutes' => 5], 'customer'), 'mellipayamak');
$req = req();
$melliPayload = $req->data();
check('mellipayamak numeric bodyId verbatim', ($melliPayload['bodyId'] ?? null) === '13579', (string) $req->body());
check('mellipayamak numeric ok', $res->ok, (string) $res->error);

// ── 5c. v0.67.0 — RetStatus=35 is the panel's GENERIC InvalidData status:
// it rides along with EVERY app-level rejection. The ApiKey guidance now
// appears ONLY where credentials are the actual problem (Value=0 or an
// undocumented Value) — never next to -5/-1/… which carry their own text.
fakePattern('rest.payamak-panel.com/*', ['Value' => '-5', 'RetStatus' => 35, 'StrRetStatus' => 'InvalidData']);
$res = $manager->send(SmsTemplates::make('otp_login', '989121112233', ['code' => '654321', 'minutes' => 5], 'customer'), 'mellipayamak');
check('mellipayamak Value=-5 specific guidance, NO ApiKey hint', ! $res->ok && str_contains((string) $res->error, 'متغیرهای الگوی پنل') && ! str_contains((string) $res->error, 'ApiKey'), (string) $res->error);
fakePattern('rest.payamak-panel.com/*', ['Value' => '-1', 'RetStatus' => 35, 'StrRetStatus' => 'InvalidData']);
$res = $manager->send(SmsTemplates::make('otp_login', '989121112233', ['code' => '654321', 'minutes' => 5], 'customer'), 'mellipayamak');
check('mellipayamak Value=-1 specific guidance, NO ApiKey hint', ! $res->ok && str_contains((string) $res->error, 'وب‌سرویس خدماتی') && ! str_contains((string) $res->error, 'ApiKey'), (string) $res->error);
fakePattern('rest.payamak-panel.com/*', ['Value' => '0', 'RetStatus' => 35, 'StrRetStatus' => 'InvalidData']);
$res = $manager->send(SmsTemplates::make('otp_login', '989121112233', ['code' => '654321', 'minutes' => 5], 'customer'), 'mellipayamak');
check('mellipayamak Value=0 (bad credentials) → ApiKey guidance', ! $res->ok && str_contains((string) $res->error, 'ApiKey'), (string) $res->error);
fakePattern('rest.payamak-panel.com/*', ['Value' => '777', 'RetStatus' => 35, 'StrRetStatus' => 'InvalidData']);
$res = $manager->send(SmsTemplates::make('otp_login', '989121112233', ['code' => '654321', 'minutes' => 5], 'customer'), 'mellipayamak');
check('mellipayamak undocumented Value + RetStatus=35 → ApiKey guidance', ! $res->ok && str_contains((string) $res->error, 'ApiKey'), (string) $res->error);
fakePattern('rest.payamak-panel.com/*', ['Value' => '-110', 'RetStatus' => 0, 'StrRetStatus' => 'Failed']);
$res = $manager->send(SmsTemplates::make('otp_login', '989121112233', ['code' => '654321', 'minutes' => 5], 'customer'), 'mellipayamak');
check('mellipayamak Value=-110 ApiKey guidance', ! $res->ok && str_contains((string) $res->error, 'ApiKey') && str_contains((string) $res->error, 'رمز ورود پنل'), (string) $res->error);

// ── 5d. MelliPayamak plain-HTML response (owner's «Bad Request» page) ──────
// → explicit transport hint instead of a bare body excerpt.
fakePattern('rest.payamak-panel.com/*', '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01//EN""http://www.w3.org/TR/html4/strict.dtd"> <HTML><HEAD><TITLE>Bad Request</TITLE>');
$res = $manager->send(SmsTemplates::make('otp_login', '989121112233', ['code' => '654321', 'minutes' => 5], 'customer'), 'mellipayamak');
check('mellipayamak HTML response hint', ! $res->ok && str_contains((string) $res->error, 'HTML') && str_contains((string) $res->error, 'فایروال'), (string) $res->error);

// ── 6. sms.ir (RestfulSms): UltraFastSend/direct with UserApiKey+SecretKey ─
fakePattern('restfulsms.com/*', ['IsSuccessful' => true, 'Message' => 'عملیات با موفقیت انجام شد', 'Data' => ['PackId' => 4032]]);
$res = $manager->send(SmsTemplates::make('otp_login', '989121112233', ['code' => '654321', 'minutes' => 5], 'customer'), 'restfulsms');
$req = req();
$payload = json_decode((string) $req->body(), true);
check('smsir endpoint', str_contains(strtolower((string) $req->url()), 'restfulsms.com/api/ultrafastsend/direct'), (string) $req->url());
check('smsir UserApiKey', ($payload['UserApiKey'] ?? '') === 'SMSIR-USER-KEY', (string) $req->body());
check('smsir SecretKey', ($payload['SecretKey'] ?? '') === 'SMSIR-SECRET', '—');
check('smsir mobile local', ($payload['mobile'] ?? '') === '09121112233', (string) $req->body());
check('smsir TemplateId', ($payload['TemplateId'] ?? '') === '13579', '—');
check('smsir ParameterArray code', ($payload['ParameterArray'][0]['Parameter'] ?? '') === 'code' && ($payload['ParameterArray'][0]['ParameterValue'] ?? '') === '654321', (string) $req->body());
check('smsir ok', $res->ok, (string) $res->error);
check('smsir pack id', $res->providerMessageId === '4032', $res->providerMessageId ?? '—');

// ── 7. Failure UX: missing pattern on a pattern-based driver ───────────────
$tpl->update(['pattern_code' => null]);
SmsTemplates::flush('otp_login');
$res = $manager->send(SmsTemplates::make('otp_login', '989121112233', ['code' => '111111', 'minutes' => 5], 'customer'), 'restfulsms');
check('smsir no-template error is actionable', ! $res->ok && str_contains((string) $res->error, 'قالب‌های پیامک'), (string) $res->error);
$tpl->update(['pattern_code' => 'PATTERN-123']);
SmsTemplates::flush('otp_login');

// ── 8. patternBased flags ──────────────────────────────────────────────────
check('log not patternBased', ! $manager->driver('log')->patternBased());
foreach (['kavenegar', 'ippanel', 'farazsms', 'restfulsms', 'mellipayamak'] as $d) {
    check("$d patternBased", $manager->driver($d)->patternBased());
}

// ── 8b. MelliPayamak settings contract (v0.60.0 ApiKey rename + hint) ───────
$melliFields = $manager->driver('mellipayamak')->settingsFields();
check('mellipayamak has api_key field', array_key_exists('api_key', $melliFields), json_encode(array_keys($melliFields), JSON_UNESCAPED_UNICODE));
check('mellipayamak password field removed', ! array_key_exists('password', $melliFields), json_encode(array_keys($melliFields), JSON_UNESCAPED_UNICODE));
check('mellipayamak api_key hint present', count($melliFields['api_key'] ?? []) >= 3 && str_contains((string) $melliFields['api_key'][0].(string) $melliFields['api_key'][2], 'ApiKey'), (string) json_encode($melliFields['api_key'] ?? [], JSON_UNESCAPED_UNICODE));
check('mellipayamak api_key treated as secret', SmsSettings::isSecretField('api_key'), 'api_key must stay write-only');

// ── 9. Labels ──────────────────────────────────────────────────────────────
check('restfulsms label = sms.ir', $manager->driver('restfulsms')->label() === 'sms.ir', $manager->driver('restfulsms')->label());
check('no OTP field on kavenegar', ! array_key_exists('template_otp', $manager->driver('kavenegar')->settingsFields()));
check('no OTP field on ippanel', ! array_key_exists('pattern_otp', $manager->driver('ippanel')->settingsFields()));
check('farazsms registered', $manager->has('farazsms'));

// ── 10. v0.64.0 — admin.two_factor mirrors the owner's panel pattern ─────
// «کد ورود دومرحله‌ای پنل مدیریت: {1}↵اعتبار: {2} دقیقه↵mallona.ir↵@mallona.ir #{1}»
$twoTpl = SmsTemplate::query()->where('key', 'admin.two_factor')->firstOrFail();
$twoHadPattern = $twoTpl->pattern_code;
$twoTpl->update(['pattern_code' => '2FA-BODY', 'enabled' => true]);
SmsTemplates::flush('admin.two_factor');

check('2FA body has WebOTP machine line', str_contains((string) $twoTpl->body, '@mallona.ir #{code}'), (string) $twoTpl->body);
check('2FA machine line is the LAST line', str_ends_with(trim((string) $twoTpl->body), '@mallona.ir #{code}'), (string) $twoTpl->body);
check('2FA body has no {app_name} (brand = mallona.ir line)', ! str_contains((string) $twoTpl->body, '{app_name}'), (string) $twoTpl->body);

fakePattern('rest.payamak-panel.com/*', ['RetStatus' => 1, 'StrRetStatus' => 'OK', 'Value' => '9101']);
$manager->send(SmsTemplates::make('admin.two_factor', '989121112233', ['code' => '771204', 'minutes' => 7], 'admin'), 'mellipayamak');
check('2FA segments (slot-indexed: minutes;code;minutes)', (req()->data()['text'] ?? '') === '7;771204;7', (string) req()->data()['text']);
$twoTpl->update(['pattern_code' => $twoHadPattern]);
SmsTemplates::flush('admin.two_factor');

// ── 10c. v0.65.0 — order.cancelled: the reason is FREE TEXT and the panel
// can not fill a pattern placeholder with it → gone; the customer is
// pointed at their panel, where the order page shows the real «دلیل: …».
$ocTpl = SmsTemplate::query()->where('key', 'order.cancelled')->firstOrFail();
$ocHadPattern = $ocTpl->pattern_code;
$ocTpl->update(['pattern_code' => 'CANCEL-BODY', 'enabled' => true]);
SmsTemplates::flush('order.cancelled');

check('order.cancelled body has no {reason}', ! str_contains((string) $ocTpl->body, '{reason}'), (string) $ocTpl->body);
check('order.cancelled points to the panel', str_contains((string) $ocTpl->body, 'به پنل مراجعه کنید'), (string) $ocTpl->body);

fakePattern('rest.payamak-panel.com/*', ['RetStatus' => 1, 'StrRetStatus' => 'OK', 'Value' => '9201']);
$manager->send(SmsTemplates::make('order.cancelled', '989121112233', ['order_number' => '۱۰۴۲', 'reason' => 'انصراف فروشنده از فروش'], 'customer'), 'mellipayamak');
check('order.cancelled segments (filler;order_number;brand — reason dropped even when passed)',
    (req()->data()['text'] ?? '') === 'Mallona;۱۰۴۲;Mallona', (string) req()->data()['text']);
$ocTpl->update(['pattern_code' => $ocHadPattern]);
SmsTemplates::flush('order.cancelled');

// ── 10d. v0.65.0 — ticket.replied: the subject is FREE TEXT → the TICKET
// NUMBER goes out instead (Persian digits from the caller).
$tkTpl = SmsTemplate::query()->where('key', 'ticket.replied')->firstOrFail();
$tkHadPattern = $tkTpl->pattern_code;
$tkTpl->update(['pattern_code' => 'TICKET-BODY', 'enabled' => true]);
SmsTemplates::flush('ticket.replied');

check('ticket.replied body uses the ticket number', str_contains((string) $tkTpl->body, '{ticket_id}'), (string) $tkTpl->body);
check('ticket.replied body has no {subject}', ! str_contains((string) $tkTpl->body, '{subject}'), (string) $tkTpl->body);

fakePattern('rest.payamak-panel.com/*', ['RetStatus' => 1, 'StrRetStatus' => 'OK', 'Value' => '9301']);
$manager->send(SmsTemplates::make('ticket.replied', '989121112233', ['ticket_id' => '۱۰۴۲'], 'landing'), 'mellipayamak');
check('ticket.replied segments (filler;ticket_id;brand)',
    (req()->data()['text'] ?? '') === 'Mallona;۱۰۴۲;Mallona', (string) req()->data()['text']);
$tkTpl->update(['pattern_code' => $tkHadPattern]);
SmsTemplates::flush('ticket.replied');

// ── 10b. v0.64.0 — OTP validity knob (otp.expiry_minutes, 1–30) ──────────
Setting::setMany(['otp.expiry_minutes' => '7']);
check('expiryMinutes reads the setting', OtpService::expiryMinutes() === 7, (string) OtpService::expiryMinutes());
check('AdminTwoFactor follows the same knob', AdminTwoFactor::codeTtlMinutes() === 7, (string) AdminTwoFactor::codeTtlMinutes());

Setting::setMany(['otp.expiry_minutes' => '99']);
check('expiryMinutes clamps high to 30', OtpService::expiryMinutes() === 30, (string) OtpService::expiryMinutes());

Setting::setMany(['otp.expiry_minutes' => '0']);
check('expiryMinutes clamps low to 1', OtpService::expiryMinutes() === 1, (string) OtpService::expiryMinutes());

Setting::setMany(['otp.expiry_minutes' => '5']);
check('expiryMinutes back to default 5', OtpService::expiryMinutes() === 5, (string) OtpService::expiryMinutes());

// ── 10e. v0.65.0 — regression: the owner's broken production shapes are
// force-repaired by the migration (SmsTemplateDefaults::upgradeStaleRows);
// a sane custom OTP body (machine line kept, no {app_name}) stays untouched.
$defaultsByKey = [];

foreach (SmsTemplateDefaults::all() as $t) {
    $defaultsByKey[$t['key']] = $t;
}

$otpRow = SmsTemplate::query()->where('key', 'otp_login')->firstOrFail();
$otpKeepPattern = $otpRow->pattern_code;
$twoRow = SmsTemplate::query()->where('key', 'admin.two_factor')->firstOrFail();
$twoKeepPattern = $twoRow->pattern_code;

// exactly the shapes the owner quoted from their panel (the «اعتبار:
// Mallona دقیقه» bug) — hand-edited or default, they must be repaired:
$otpRow->update(['body' => "کد ورود شما: {code}\nاعتبار: {minutes} دقیقه\n@mallona.ir #{code}\n{app_name}"]);
$twoRow->update(['body' => "کد ورود دومرحله‌ای پنل مدیریت: {code}\nاعتبار: {minutes} دقیقه\n@mallona.ir #{code}\n{app_name}"]);
SmsTemplateDefaults::upgradeStaleRows();
$otpRow->refresh();
$twoRow->refresh();
check('upgrade force-repairs the broken otp_login shape (no {app_name})',
    ! str_contains((string) $otpRow->body, '{app_name}') && str_ends_with(trim((string) $otpRow->body), '@mallona.ir #{code}'), (string) $otpRow->body);
check('upgrade force-repairs the broken 2FA shape (no {app_name})',
    ! str_contains((string) $twoRow->body, '{app_name}') && str_ends_with(trim((string) $twoRow->body), '@mallona.ir #{code}'), (string) $twoRow->body);
check('upgrade resets the OTP variables row', $otpRow->variables === ['code', 'minutes'], json_encode($otpRow->variables, JSON_UNESCAPED_UNICODE));

// a sane custom body keeps the machine line and drops {app_name} → untouched
$otpRow->update(['body' => "ورود شما: {code}\nاعتبار: {minutes} دقیقه\nmallona.ir\n@mallona.ir #{code}"]);
SmsTemplateDefaults::upgradeStaleRows();
$otpRow->refresh();
check('sane custom OTP body stays untouched', str_starts_with((string) $otpRow->body, 'ورود شما:'), (string) $otpRow->body);

// restore the shipped defaults from the registry (never the mutated row)
$otpRow->update(SmsTemplateDefaults::rowFor($defaultsByKey['otp_login']) + ['pattern_code' => $otpKeepPattern]);
$twoRow->update(SmsTemplateDefaults::rowFor($defaultsByKey['admin.two_factor']) + ['pattern_code' => $twoKeepPattern]);
SmsTemplates::flush('otp_login');
SmsTemplates::flush('admin.two_factor');

// ── 11. v0.68.0 — Value=-5 safety net: ONE retry with the plain distinct
// payload (the {0} filler dropped). The first attempt uses the
// slot-indexed contract; a -5 answer (panel rejected the request BEFORE
// sending — no duplicated SMS possible) flips the retry to distinct.
fakePatternSequence('rest.payamak-panel.com/*', [
    ['Value' => '-5', 'RetStatus' => 35, 'StrRetStatus' => 'InvalidData'],
    ['RetStatus' => 1, 'StrRetStatus' => 'OK', 'Value' => '9901'],
]);

$res = $manager->send(SmsTemplates::make('otp_login', '989121112233', ['code' => '654321', 'minutes' => 5], 'customer'), 'mellipayamak');
check('mellipayamak -5 fallback recovers', $res->ok, (string) $res->error);
check('mellipayamak -5 fallback first attempt = slot-indexed', ($SENT_TEXTS[0] ?? '') === '5;654321;5', json_encode($SENT_TEXTS, JSON_UNESCAPED_UNICODE));
check('mellipayamak -5 fallback second attempt = distinct (filler dropped)', ($SENT_TEXTS[1] ?? '') === '654321;5', json_encode($SENT_TEXTS, JSON_UNESCAPED_UNICODE));
check('mellipayamak -5 fallback meta contract', ($res->raw['segment_contract'] ?? '') === 'distinct-fallback', json_encode($res->raw, JSON_UNESCAPED_UNICODE));

// a single-occurrence template retries with its distinct payload too
// (the slot 0 filler always differs from the distinct list)
fakePattern('rest.payamak-panel.com/*', ['Value' => '-5', 'RetStatus' => 35, 'StrRetStatus' => 'InvalidData']);
global $SENT_TEXTS;
$SENT_TEXTS = [];
$paidTpl2 = SmsTemplate::query()->where('key', 'order.paid')->first();
$paidHadPattern2 = $paidTpl2?->pattern_code;
$paidTpl2?->update(['pattern_code' => 'PAID-FALLBACK']);
SmsTemplates::flush('order.paid');
$res = $manager->send(SmsTemplates::make('order.paid', '989121112233', ['order_number' => '1042', 'trace' => 'TR-889'], 'customer'), 'mellipayamak');
check('mellipayamak -5 single-occurrence template: slot-indexed then distinct, specific error',
    count($SENT_TEXTS) === 2 && ($SENT_TEXTS[0] ?? '') === 'Mallona;1042;TR-889;Mallona' && ($SENT_TEXTS[1] ?? '') === '1042;TR-889;Mallona' && ! $res->ok && str_contains((string) $res->error, 'متغیرهای الگوی پنل'),
    json_encode($SENT_TEXTS, JSON_UNESCAPED_UNICODE).' | '.(string) $res->error);
$paidTpl2?->update(['pattern_code' => $paidHadPattern2]);
SmsTemplates::flush('order.paid');

echo PHP_EOL.(count($failures) === 0 ? 'ALL CHECKS PASSED' : count($failures).' FAILURES: '.implode(', ', $failures)).PHP_EOL;
exit(count($failures) === 0 ? 0 : 1);
