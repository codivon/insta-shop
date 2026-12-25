<?php

namespace App\Http\Controllers;

use App\Support\Seo;
use Illuminate\Http\Request;

/**
 * Features (v0.56.0) — «همهٔ امکانات مالونا» public page (/features).
 *
 * The owner wants ONE linkable page that enumerates every capability of
 * the platform — even the small ones — to reference from Instagram bios,
 * posts and support answers («یک صفحهٔ html هم میخوام برای نمایش تمام
 * امکانات، حتی ریز ترین امکانات، و در سایت هم باشد تا با لینک ارجاع دهم»).
 *
 * Content lives in resources/views/pages/features.blade.php as a data
 * array (grouped, icon + label + hint); this controller only supplies
 * the SEO head. Chrome shared with the landing like /terms and /faq.
 */
class FeaturesController extends Controller
{
    public function __invoke(Request $request)
    {
        $seo = [
            'title' => 'همهٔ امکانات مالونا — '.Seo::siteName(),
            'description' => 'فهرست کامل امکانات مالونا برای فروشندگان و خریداران: ساخت فروشگاه، محصولات و تنوع‌ها، پرداخت و تسویه، استوری و نردبان، گزارش و تحلیل، اپ نصبی، پشتیبانی و مدیریت.',
            'canonical' => route('features'),
            'og_type' => 'article',
        ];

        return view('pages.features', ['seo' => $seo]);
    }
}
