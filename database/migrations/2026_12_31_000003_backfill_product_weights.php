<?php

use App\Support\WeightBackfill;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * v0.82.0 — «محصولات پیش‌فرض با وزن خالی» (گزارش صاحب سایت).
 *
 * سیدهای قدیمی (DemoProductSeeder ≤ v0.81.x) کالاهای فیزیکی را با
 * weight_grams = NULL می‌ساختند؛ نتیجه: هزینهٔ حمل‌ونقل در checkout
 * برای آن‌ها صفر محاسبه می‌شد و فرم «شما هم بفروشید» که وزن را از کالای
 * ریشه برمی‌دارد، انتشار را با خطای «وزن الزامی است» می‌بُرد.
 *
 * این مایگریشن کالاهای فیزیکیِ بی‌وزن (NULL یا ۰) را با نگاشت واقع‌نمای
 * دسته‌ای (App\Support\WeightBackfill) پُر می‌کند — روی دیتابیس نصب‌شدهٔ
 * هاست، پنل مدیریت دیگر هیچ کالای فیزیکیِ بی‌وزنی نمی‌بیند.
 * کد نصب هم در DemoProductSeeder بازنویسی شد تا دیگر وزن خالی نسازد.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('products') || ! Schema::hasTable('categories')) {
            return;
        }

        WeightBackfill::run();
    }

    public function down(): void
    {
        // برگشت‌پذیر نیست — وزنِ داده‌شده ارزشمند است.
    }
};
