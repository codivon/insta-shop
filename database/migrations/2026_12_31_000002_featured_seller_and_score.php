<?php

use App\Support\Database\Concerns\DefensiveMigration;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * منبع دادهٔ دو قاعدهٔ جدید «انتخاب پیش‌فرض فروشنده» در صفحهٔ محصول (v0.80.0):
 *
 *   - shops.is_featured  → «فروشندهٔ منتخب» (قاعدهٔ featured_seller) — مدیر
 *     فروشگاه‌های منتخب را علامت می‌زند؛ در صفحهٔ محصول، پیشنهادِ فروشگاهِ
 *     منتخب به‌عنوان پیش‌فرض نمایش داده می‌شود.
 *   - shops.admin_score  → «امتیاز فروشنده» (قاعدهٔ top_rated) — امتیاز ۰ تا ۵
 *     از دید مدیر پلتفرم؛ بیشترین امتیاز = پیشنهاد پیش‌فرض.
 *
 * هر دو ستون اختیاری‌اند: هیچ‌کدام پر نباشد، قاعدهٔ مرتبط عملاً مثل
 * «ارزان‌ترین» fallback می‌کند (مشتری هیچ‌وقت با صفحهٔ خالی روبه‌رو نمی‌شود).
 */
return new class extends Migration
{
    use DefensiveMigration;

    public function up(): void
    {
        self::columnIfMissing('shops', 'is_featured',
            fn (Blueprint $table) => $table->boolean('is_featured')->default(false)->after('status'));

        self::columnIfMissing('shops', 'admin_score',
            fn (Blueprint $table) => $table->unsignedTinyInteger('admin_score')->nullable()->after('is_featured'));
    }

    public function down(): void
    {
        Schema::table('shops', function (Blueprint $table): void {
            if (Schema::hasColumn('shops', 'admin_score')) {
                $table->dropColumn('admin_score');
            }

            if (Schema::hasColumn('shops', 'is_featured')) {
                $table->dropColumn('is_featured');
            }
        });
    }
};
