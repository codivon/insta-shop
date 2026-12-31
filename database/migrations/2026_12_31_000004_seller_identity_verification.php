<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * v0.84.0 — «احراز هویت فروشنده» (درخواست صاحب سایت):
 *
 * «خریدار به اعتبار سایت من از فروشنده خرید می‌کند پس باید از یک راهی
 * فروشنده را تایید کنم» — مدیر از «تنظیمات فروشگاه‌ها» فعال می‌کند که
 * چه اطلاعاتی از فروشنده بخواهد (نام/نام خانوادگی/کد ملی/تاریخ تولد +
 * فیلدهای مدارک و مجوزها با تایپ متن/عدد/تصویر و اجباری‌بودن) و بعد از
 * ارسالِ فروشنده، مدارک را تایید یا رد می‌کند.
 *
 *  - seller_verifications: one row per seller (unique seller_id) with the
 *    personal fields + the review lifecycle:
 *      draft    → فروشنده در حال تکمیل (یا هنوز ثبت نکرده)
 *      pending  → برای بررسی ارسال شده
 *      approved → تایید مدیر (نشان «فروشندهٔ تأییدشده» در فروشگاه عمومی)
 *      rejected → رد شده با دلیل (admin_note) — فروشنده ویرایش و دوباره ثبت می‌کند
 *
 *  - seller_verification_files: one row per admin-defined document field
 *    that the seller answered. text/number → value; image → file_path on
 *    the PRIVATE `local` disk (اسکن کارت ملی/مجوز هرگز وب‌دسترس نیست —
 *    فقط با مسیر استریم گاردشدهٔ ادمین/همان فروشنده دیده می‌شود).
 *    label/type از تنظیماتِ لحظهٔ ارسال داخل ردیف کپی می‌شوند تا تغییر
 *    بعدیِ فیلدهای پنل، سابقهٔ چیزی که فروشنده فرستاده را خراب نکند.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->unique()->constrained('sellers')->cascadeOnDelete();
            $table->string('first_name', 80)->nullable();
            $table->string('last_name', 80)->nullable();
            $table->string('national_code', 10)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('status', 12)->default('draft'); // draft|pending|approved|rejected
            $table->string('admin_note', 500)->nullable();  // دلیل رد — فقط برای فروشنده
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('seller_verification_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_verification_id')->constrained('seller_verifications')->cascadeOnDelete();
            $table->string('field_id', 40);           // شناسهٔ فیلد تعریف‌شده در پنل مدیریت
            $table->string('label', 120);             // کپی لیبل در لحظهٔ ثبت
            $table->string('type', 12)->default('text'); // text|number|image
            $table->string('value', 500)->nullable();   // پاسخ متن/عدد
            $table->string('file_path', 300)->nullable(); // اسکن روی دیسک خصوصی local
            $table->unique(['seller_verification_id', 'field_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_verification_files');
        Schema::dropIfExists('seller_verifications');
    }
};
