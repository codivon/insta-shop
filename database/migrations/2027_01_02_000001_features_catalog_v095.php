<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * v0.95.0 — «امکاناتِ تازه در صفحهٔ امکانات» — owner: «این امکاناتی که
 * اضافه کردیم، میخوام در صفحه امکانات اضافه بشن، با توضیحات کامل».
 *
 * Adds the v0.85→v0.95 capabilities (لینک خرید سریع، نصب دوگانهٔ اپ‌ها،
 * احراز هویت با استعلام شاهکار + عکس سلفی با کارت ملی، تطبیق کارت بانکی،
 * ربات بله) to the /features catalog. Same semantics as the v0.56.0
 * seeder: keyed on group title + item title so a migrated-then-edited
 * database NEVER gets its rows rewritten or duplicated — running this
 * migration twice is a no-op, and an item the owner renamed is left alone.
 */
return new class extends Migration
{
    /** group title → [ [title, hint], … ] */
    private const NEW_ITEMS = [
        'اپ مشتری (خریداران)' => [
            ['لینک خرید سریع هر محصول', 'صفحهٔ فشردهٔ خرید (/p/…) با تصویر، قیمت و فقط تنوع‌های فروشندهٔ لینک؛ انتخاب تنوع، افزودن به سبد با یک ضربه و رفتن مستقیم به صفحهٔ پرداخت — ساخته‌شده برای بیو و استوری'],
        ],
        'اپ فروشنده و اعلان‌ها' => [
            ['نصب هم‌زمان دو اپ با عنوان‌های جدا', 'اپ مشتری «Mallona» و اپ فروشنده «Mallona | فروشنده» هر دو روی یک گوشی نصب می‌شوند — هرکدام آیکون و عنوان خودش را دارد و مودالِ نصبِ مناسبِ هر نقش جداگانه پیشنهاد می‌شود'],
        ],
        'پشتیبانی، امنیت و اعتماد' => [
            ['احراز هویت فروشنده با استعلام شاهکار', 'تطبیق خودکار کد ملی و شمارهٔ موبایل هنگام ثبت اطلاعات؛ مدارک و مجوزهای لازم را مدیر تعیین می‌کند — از مجوز کسب‌وکار تا «عکس سلفی با کارت ملی» با راهنمای تصویری'],
            ['تطبیق کارت بانکی با استعلام', 'کارتِ دریافتِ تسویه با کد ملی فروشنده استعلام و تطبیق داده می‌شود تا واریزها همیشه به کارت خودِ فروشنده برسد'],
        ],
        'زیرساخت و مدیریت پلتفرم' => [
            ['اعلان‌رسان ربات بله (کانال دومِ پیام‌ها)', 'کلید API ربات + فعال/غیرفعال از تنظیمات مدیریت؛ همهٔ پیام‌های قالبی با همان قالب‌های پیامک — کلیدِ جداگانهٔ هر پیام + امکان ویرایش متن؛ پیش‌فرض هر پیام همان متنِ پیامک است'],
        ],
    ];

    public function up(): void
    {
        foreach (self::NEW_ITEMS as $groupTitle => $items) {
            $group = DB::table('feature_groups')->where('title', $groupTitle)->first();

            if ($group === null) {
                continue; // the owner deleted/renamed the group — never recreate it
            }

            $nextSort = (int) DB::table('feature_items')
                ->where('feature_group_id', $group->id)
                ->max('sort_order');

            foreach ($items as [$title, $hint]) {
                $exists = DB::table('feature_items')
                    ->where('feature_group_id', $group->id)
                    ->where('title', $title)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $nextSort++;

                DB::table('feature_items')->insert([
                    'feature_group_id' => $group->id,
                    'title' => $title,
                    'hint' => $hint,
                    'sort_order' => $nextSort,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach (self::NEW_ITEMS as $groupTitle => $items) {
            $group = DB::table('feature_groups')->where('title', $groupTitle)->first();

            if ($group === null) {
                continue;
            }

            $titles = array_column($items, 0);

            DB::table('feature_items')
                ->where('feature_group_id', $group->id)
                ->whereIn('title', $titles)
                ->delete();
        }
    }
};
