<?php

namespace Tests\Feature;

use App\Http\Middleware\RefreshDeploymentCache;
use App\Support\ConfigCacheWriter;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Facade;
use RuntimeException;
use Tests\TestCase;

/**
 * v0.92.0 — سه گزارش صاحب سایت بعد از انتشار v0.90/v0.91 روی mallona.ir:
 *
 * 1) «Uncaught SyntaxError: Identifier 'webOtpAbort' has already been
 *    declared» در livewire.js (swapCurrentPageWithNewHtml → replaceWith):
 *    اسکریپت‌های inline بعد از هر wire:navigate دوباره اجرا می‌شوند و
 *    اعلانِ top-level «let webOtpAbort» بار دوم SyntaxError می‌دهد —
 *    همین وسطِ جابه‌جایی بدنه؛ نتیجه: ناوبری می‌خشکد تا رفرش کامل.
 *    رفع: پیچیدن کل اسکریپت در IIFE در دو blade ورود (مشتری/فروشنده).
 *    این آزمون‌ها سنتینلِ ساختاریِ همان رفع‌اند.
 *
 * 2) درخواست‌های favicon به دامنه‌های فیلترشده (?ipwa=…) در هر بار لود:
 *    آن‌ها تصاویرِ پروبِ تشخیص فیلترشکن در pwa-sheets بودند. v0.95.0 —
 *    گزارشِ دوبارهٔ صاحب سایت (facebook/twitter/telegram با
 *    ERR_CONNECTION_REFUSED/TIMEOUT و کندیِ صفحات) کلِ پروب و شیتِ VPN
 *    حذف شد؛ تشخیص فیلترشکن بدون درخواستِ خارجی ممکن نیست، پس هیچ
 *    درخواستی به هیچ دامنهٔ خارجی نمی‌رود. سنتینلِ این آزمون «صفر
 *    دامنهٔ خارجی + بازگشتِ مودالِ نصبِ خودکار» را قفل می‌کند.
 *
 * 3) «کلاً سایت کند شده» — سمت سرور: RefreshDeploymentCache بعد از هر
 *    دیپلوی فقط optimize:clear می‌زد و هیچ‌کس کش‌ها را بازنمی‌ساخت؛ سایت
 *    بدون کشِ config/ها (و ویوها) روی هر درخواست دوباره .env و همهٔ فایل‌های
 *    config را parse می‌کرد. رفع: rebuildCaches بعد از هر دیپلوی +
 *    ConfigCacheWriter (بوتِ تازه + بازگرداندن container/facade/handler).
 */
class V092PerfRebuildAndOtpScriptTest extends TestCase
{
    /** config-cache path the tests bake into — NEVER the real bootstrap/cache. */
    protected string $configTmp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configTmp = sys_get_temp_dir()
            .'/instashop-config-cache-test-'.bin2hex(random_bytes(4)).'.php';
    }

    protected function tearDown(): void
    {
        @unlink($this->configTmp);

        parent::tearDown();
    }

    /* ══════════════════ ConfigCacheWriter ══════════════════ */

    public function test_config_cache_writer_bakes_a_loadable_array_and_restores_the_request(): void
    {
        $containerBefore = Container::getInstance();

        $this->assertTrue(ConfigCacheWriter::write($this->configTmp));
        $this->assertFileExists($this->configTmp);

        $baked = include $this->configTmp;

        $this->assertIsArray($baked);
        $this->assertArrayHasKey('app', $baked);
        $this->assertArrayHasKey('session', $baked);
        $this->assertArrayHasKey('view', $baked);

        // the running request (here: the test) keeps ITS container and ITS
        // facades — the fresh boot's hijack is undone in the finally block.
        $this->assertSame($containerBefore, Container::getInstance());
        $this->assertSame($containerBefore, Facade::getFacadeApplication());
    }

    public function test_deploy_rebuild_runs_view_and_event_cache_and_bakes_config(): void
    {
        Artisan::shouldReceive('call')->with('view:cache')->once()->andReturn(0);
        Artisan::shouldReceive('call')->with('event:cache')->once()->andReturn(0);

        RefreshDeploymentCache::rebuildCaches($this->configTmp);

        $this->assertFileExists($this->configTmp);
    }

    public function test_deploy_rebuild_survives_a_failing_step(): void
    {
        // a failing step must never abort the others — each one fails soft
        // so a cache that cannot be built only costs speed, never availability.
        Artisan::shouldReceive('call')->with('view:cache')->once()->andThrow(
            new RuntimeException('disk full'),
        );
        Artisan::shouldReceive('call')->with('event:cache')->once()->andReturn(0);

        RefreshDeploymentCache::rebuildCaches($this->configTmp);

        $this->assertFileExists($this->configTmp);
    }

    /* ══════════════════ OTP scripts (IIFE sentinel) ══════════════════ */

    public function test_customer_phone_login_script_is_iife_wrapped(): void
    {
        $script = $this->lastScriptOf(
            __DIR__.'/../../resources/views/livewire/customer/auth/phone-login.blade.php',
        );

        $this->assertStringStartsWith('(function () {', $this->withoutLeadingComment($script));
        $this->assertStringEndsWith('})();', rtrim($script));
        $this->assertStringContainsString('let webOtpAbort', $script); // closure-scoped
        $this->assertStringContainsString('window.__otpCd', $script); // stays global on purpose
    }

    public function test_seller_phone_auth_script_is_iife_wrapped(): void
    {
        $script = $this->lastScriptOf(
            __DIR__.'/../../resources/views/livewire/seller/auth/phone-auth.blade.php',
        );

        $this->assertStringStartsWith('(function () {', $this->withoutLeadingComment($script));
        $this->assertStringEndsWith('})();', rtrim($script));
        $this->assertStringContainsString('let webOtpAbort', $script); // closure-scoped
        $this->assertStringContainsString('window.__otpCd', $script); // stays global on purpose
    }

    /* ══════════════════ PWA sheets sentinel (v0.95.0) ══════════════════ */

    public function test_pwa_sheet_probes_no_foreign_host_and_auto_opens_the_install_modal(): void
    {
        $content = file_get_contents(
            __DIR__.'/../../resources/views/partials/pwa-sheets.blade.php',
        );

        // v0.95.0 — «از سایت های خارجی نباید cdn داشته باشیم؛ این سایت ها در
        // ایران فیلتر هستن و باعث میشه صفحه ها دیر لود بشن» — the VPN image
        // probe is GONE, together with every foreign request and the ?ipwa=
        // cache-buster:
        $this->assertStringNotContainsString('facebook.com', $content);
        $this->assertStringNotContainsString('abs.twimg.com', $content);
        $this->assertStringNotContainsString('telegram.org', $content);
        $this->assertStringNotContainsString('gstatic.com', $content);
        $this->assertStringNotContainsString('ipwa=', $content);
        $this->assertStringNotContainsString('VPN_FAMILIES', $content);

        // …and the custom install modal AUTO-OPENS again on Chromium too —
        // owner: «وقتی فروشنده در پنل خودش هست … باید مودال نصب رو نمایش
        // بده، و وقتی هم در صفحه /shop هستیم باید مودال نصب برنامه Mallona
        // رو بده». The event stays UNPREVENTED so the console stays silent.
        $this->assertStringContainsString("addEventListener('beforeinstallprompt'", $content);
        $this->assertStringContainsString("fire('ip-pwa-install', true)", $content);
        $this->assertStringNotContainsString('e.preventDefault', $content);

        // one-time reset of the stale dismissal flags — the owner closed the
        // sheet during the broken v0.93/0.94 era and the sticky flag would
        // have kept the FIXED modal hidden forever
        $this->assertStringContainsString("ls('ip.pwa.gen') !== '2'", $content);
    }

    /* ══════════════════ helpers ══════════════════ */

    /** The last <script>…</script> block of a blade file, trimmed. */
    private function lastScriptOf(string $path): string
    {
        $this->assertFileExists($path);

        $content = file_get_contents($path);
        $start = strripos($content, '<script>');
        $end = strripos($content, '</script>');

        $this->assertNotFalse($start);
        $this->assertNotFalse($end);
        $this->assertGreaterThan($start, $end);

        return trim(substr($content, $start + strlen('<script>'), $end - $start - strlen('<script>')));
    }

    /** Strip a leading block comment so the IIFE opening is visible. */
    private function withoutLeadingComment(string $script): string
    {
        $trimmed = ltrim($script);

        if (str_starts_with($trimmed, '/*')) {
            $end = strpos($trimmed, '*/');

            $this->assertNotFalse($end);

            $trimmed = ltrim(substr($trimmed, $end + 2));
        }

        return $trimmed;
    }
}
