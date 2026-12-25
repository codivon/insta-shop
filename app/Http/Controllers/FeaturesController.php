<?php

namespace App\Http\Controllers;

use App\Models\FeatureGroup;
use App\Support\Seo;
use Illuminate\Http\Request;

/**
 * Features — «همهٔ امکانات مالونا» public page (/features).
 *
 * The owner wants ONE linkable page that enumerates every capability of
 * the platform — even the small ones — to reference from Instagram bios,
 * posts and support answers («یک صفحهٔ html هم میخوام برای نمایش تمام
 * امکانات، حتی ریز ترین امکانات، و در سایت هم باشد تا با لینک ارجاع دهم»).
 *
 * v0.57.0 — the catalog moved INTO THE DATABASE (feature_groups +
 * feature_items) so the owner manages it from /admin/features
 * («برای قسمت امکانات هم در پنل مدیریت یک بخش ایجاد کن… وضعیت نمایش را
 * تغییر دهیم»). The controller reads active groups with active items and
 * maps them onto the exact shape the view expects; the view keeps the
 * v0.56.0 array as a fallback for a not-yet-migrated database.
 * Chrome shared with the landing like /terms and /faq.
 */
class FeaturesController extends Controller
{
    public function __invoke(Request $request)
    {
        $groups = FeatureGroup::publicGroups();

        $seo = [
            'title' => 'همهٔ امکانات مالونا — '.Seo::siteName(),
            'description' => 'فهرست کامل امکانات مالونا برای فروشندگان و خریداران: ساخت فروشگاه، محصولات و تنوع‌ها، پرداخت و تسویه، استوری و نردبان، گزارش و تحلیل، اپ نصبی، پشتیبانی و مدیریت.',
            'canonical' => route('features'),
            'og_type' => 'article',
        ];

        return view('pages.features', ['seo' => $seo, 'dbGroups' => $groups]);
    }
}
