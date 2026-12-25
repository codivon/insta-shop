<?php

namespace App\Http\Controllers;

use App\Support\JDate;
use App\Support\LandingContent;
use App\Support\Seo;
use Illuminate\Http\Request;

/**
 * Terms (v0.54.0) — «قوانین و مقررات مالونا».
 *
 * One long-form legal page (/terms) with a sticky table of contents and
 * anchor deep-links (#sellers / #buyers / #privacy / #prohibited …) that
 * the landing footer links to. The page chrome (head, fonts, theme vars,
 * seo-head, footer) is shared with the landing so the document always
 * follows the live brand settings.
 *
 * Content facts come from the ACTUAL platform behaviour (not placeholders):
 *   • commission base = goods after discount, never the shipping
 *     (WalletService settlement formula);
 *   • wallet = settlement ledger, withdrawals from 50,000 Toman with admin
 *     approval (WalletService::requestWithdrawal / approveWithdrawal);
 *   • welcome campaigns (دورهٔ معرفی / آزمایشی) are conditional on the
 *     admin toggles (SubscriptionService::grantWelcome);
 *   • expiry hides the shop from listings but NEVER deletes data — the
 *     storefront answers «پایان اشتراک» and CSV export stays available
 *     (Shop::scopePubliclyVisible + seller Home banner);
 *   • free-tier resource caps (SMS/存储) referenced generically as
 *     «سقف‌های اعلام‌شده در پنل» so the legal text never goes stale.
 *
 * Only the OWNER-ONLY fields (legal owner name, registration number,
 * postal address) remain as marked placeholders in §17 — no system data
 * can fill them.
 */
class TermsController extends Controller
{
    /** Jalali month names (same list as JDate::MONTHS, which is private). */
    private const J_MONTHS = [
        1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر', 5 => 'مرداد', 6 => 'شهریور',
        7 => 'مهر', 8 => 'آبان', 9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند',
    ];

    /** Latin → Persian digits (JDate::fa is private, so keep a local map). */
    private const FA_DIGITS = [
        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
    ];

    public function __invoke(Request $request)
    {
        // «آخرین به‌روزرسانی» — Jalali month-name date in Persian digits
        // («۴ دی ۱۴۰۵»); recomputed per render so a redeploy refreshes it.
        $now = now();
        [$jy, $jm, $jd] = JDate::toJalali((int) $now->format('Y'), (int) $now->format('n'), (int) $now->format('j'));
        $updated = strtr($jd.' '.$this::J_MONTHS[$jm].' '.$jy, self::FA_DIGITS);

        // Contact block (§17) rides the SAME footer settings the landing
        // uses — updating «تنظیمات صفحهٔ اصلی ← فوتر» updates this page too.
        $footer = LandingContent::section('footer');

        $seo = [
            'title' => 'قوانین و مقررات — '.Seo::siteName(),
            'description' => 'قوانین و شرایط استفاده از پلتفرم مالونا؛ تعاریف و شرایط عمومی، قوانین فروشندگان، کمیسیون و مبنای محاسبه، کیف پول و تسویه، حقوق خریداران و مرجوعی، حریم خصوصی و کالاهای ممنوع.',
            'canonical' => route('terms'),
            'og_type' => 'article',
        ];

        return view('legal.terms', [
            'seo' => $seo,
            'updatedJalali' => $updated,
            'contactEmail' => (string) ($footer['email'] ?? ''),
            'contactPhone' => (string) ($footer['phone'] ?? ''),
            'contactInstagram' => (string) ($footer['instagram'] ?? ''),
        ]);
    }
}
