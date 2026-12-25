<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Support\Seo;
use Illuminate\Http\Request;

/**
 * FAQ (v0.56.0) — «سوالات متداول» full public page (/faq).
 *
 * The homepage keeps a teaser section (featured rows + «مشاهدهٔ همهٔ
 * سوالات» link); this page lists EVERY active row with a live search
 * filter. Chrome shared with the landing (fonts, theme-vars, seo-head,
 * footer) like /terms so brand settings always apply.
 */
class FaqController extends Controller
{
    public function __invoke(Request $request)
    {
        $faqs = Faq::activeOrdered();

        $seo = [
            'title' => 'سوالات متداول — '.Seo::siteName(),
            'description' => 'پاسخ کامل پرسش‌های پرتکرار دربارهٔ ساخت فروشگاه در مالونا: هزینه و کمیسیون، واریز پول فروش، تسویه، محصولات و تنوع‌ها، استوری و نردبان، گزارش‌ها، اپ نصبی و پشتیبانی.',
            'canonical' => route('faq'),
            'og_type' => 'article',
        ];

        return view('pages.faq', [
            'seo' => $seo,
            'faqs' => $faqs,
        ]);
    }
}
