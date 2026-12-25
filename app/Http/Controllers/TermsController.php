<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\TermSection;
use App\Support\JDate;
use App\Support\LandingContent;
use App\Support\Seo;
use Illuminate\Http\Request;

/**
 * Terms (v0.54.0, DB-backed in v0.56.0) — «قوانین و مقررات مالونا».
 *
 * One long-form legal page (/terms) with a sticky table of contents and
 * anchor deep-links (#sellers / #buyers / #privacy / #prohibited …) that
 * the landing footer links to. The page chrome (head, fonts, theme vars,
 * seo-head, footer) is shared with the landing so the document always
 * follows the live brand settings.
 *
 * v0.56.0: the 17 sections moved INTO the database (term_sections) and
 * every one of them is editable from the admin panel («مدیریت قوانین»,
 * admin.terms) — the owner asked for full control («هر بخش را خودم
 * میخواهم ویرایش کنم»). This controller just reads the ordered active
 * rows and pre-parses the line-based bodies; §17 (slug «contact») keeps
 * its special card layout with live footer settings + owner placeholders
 * (settings terms.owner_*, editable in the same manager).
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
        // «آخرین به‌روزرسانی» — Jalali date of the LATEST section edit, so
        // the stamp follows the admin's live edits (not a deploy date).
        $stamp = TermSection::updatedStamp() ?? now();
        [$jy, $jm, $jd] = JDate::toJalali(
            (int) $stamp->format('Y'),
            (int) $stamp->format('n'),
            (int) $stamp->format('j'),
        );
        $updated = strtr($jd.' '.$this::J_MONTHS[$jm].' '.$jy, self::FA_DIGITS);

        // Parsed sections (body lines → items) for the single render loop.
        $sections = TermSection::activeOrdered()
            ->map(fn (TermSection $s) => [
                'id' => $s->slug,
                'icon' => $s->icon,
                'title' => $s->title,
                'lead' => $s->lead,
                'items' => $s->items(),
                'isContact' => $s->slug === 'contact',
                'closing' => $s->slug === 'contact' ? trim($s->body) : '',
            ])
            ->values();

        // Contact block (§17) rides the SAME footer settings the landing
        // uses — updating «تنظیمات صفحهٔ اصلی ← فوتر» updates this page too.
        $footer = LandingContent::section('footer');

        // Owner-only fields (§17 amber block) — editable in the terms
        // manager; empty value keeps the «در انتظار تکمیل» placeholder.
        $owner = [
            'name' => trim((string) Setting::get('terms.owner_name', '')),
            'national_id' => trim((string) Setting::get('terms.owner_national_id', '')),
            'address' => trim((string) Setting::get('terms.owner_address', '')),
        ];

        $seo = [
            'title' => 'قوانین و مقررات — '.Seo::siteName(),
            'description' => 'قوانین و شرایط استفاده از پلتفرم مالونا؛ تعاریف و شرایط عمومی، قوانین فروشندگان، کمیسیون و مبنای محاسبه، کیف پول و تسویه، حقوق خریداران و مرجوعی، حریم خصوصی و کالاهای ممنوع.',
            'canonical' => route('terms'),
            'og_type' => 'article',
        ];

        return view('legal.terms', [
            'seo' => $seo,
            'updatedJalali' => $updated,
            'sections' => $sections,
            'owner' => $owner,
            'contactEmail' => (string) ($footer['email'] ?? ''),
            'contactPhone' => (string) ($footer['phone'] ?? ''),
            'contactInstagram' => (string) ($footer['instagram'] ?? ''),
        ]);
    }
}
