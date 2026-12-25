<?php

use App\Models\Faq;
use App\Models\Setting;
use App\Support\LandingContent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * FAQ DB-backed (v0.56.0) — «سوالات متداول» gets a full public page
 * (/faq) + dedicated admin CRUD, on top of the homepage teaser section
 * (درخواست صاحب سایت: «بخشی آن در صفحه اصلی هست و نمایش کاملش یک صفحه
 * جدا براش اضافه کن. و این امکان هم بزا در مدیریت که بتونم اضافه یا
 * ویرایش یا حذف کنم»).
 *
 * Seed strategy (first-run only, never overwrites admin edits):
 *   1. if the landing editor already holds EDITED faq items
 *      (landing.content.faq in settings) — those become the rows;
 *   2. otherwise the landing defaults become the rows;
 *   3. PLUS the extended seller-oriented Q&A set (Instagram-story
 *      material) — new items only, deduped by exact question text.
 *
 * is_featured=true rows feed the homepage section (up to 8); every
 * active row shows on /faq. The payout answer reflects the REAL current
 * behaviour the owner confirmed: direct split settlement (تسهیم) is
 * active — money lands in the seller's registered account right after
 * the buyer pays.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question', 500);
            $table->text('answer');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(true);
            $table->timestamps();
        });

        foreach ($this->seed() as $i => $row) {
            Faq::query()->firstOrCreate(
                ['question' => $row['question']],
                [
                    'answer' => $row['answer'],
                    'sort_order' => $i + 1,
                    'is_active' => true,
                    'is_featured' => $row['featured'] ?? true,
                ],
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
    }

    /** Base = edited landing items if present, else landing defaults. */
    private function seed(): array
    {
        $payoutAnswer = 'پس از پرداخت مشتری، سهم شما بلافاصله از طریق درگاه به حساب بانکی که در پنل فروشنده ثبت کرده‌اید واریز می‌شود (تسهیم مستقیم). جزئیات هر سفارش در بخش سفارش‌ها و گزارش‌ها ثبت می‌شود تا همیشه بدانید چه مبلغی و کِی به حساب‌تان رسیده است.';

        $defaults = LandingContent::section('faq')['items'] ?? [];

        // Admin-edited items win over code defaults (v0.54.0 rewrote the
        // pricing answer in PRODUCTION via the editor — keep it).
        try {
            $stored = Setting::get('landing.content.faq');
            $edited = $stored['items'] ?? null;
        } catch (Throwable) {
            $edited = null;
        }

        $base = is_array($edited) && $edited !== [] ? $edited : $defaults;

        $rows = [];

        foreach ($base as $item) {
            $q = trim((string) ($item['q'] ?? ''));
            $a = trim((string) ($item['a'] ?? ''));

            if ($q === '' || $a === '') {
                continue;
            }

            // the payout question gets the confirmed split-settlement answer
            if (str_contains($q, 'پول فروش')) {
                $a = $payoutAnswer;
            }

            $rows[] = ['question' => $q, 'answer' => $a, 'featured' => true];
        }

        // ── extended Q&A (full page + Instagram-story material) ──
        $extras = [
            ['q' => 'برای ساخت فروشگاه در مالونا چند وقت وقت لازم است؟', 'a' => 'کمتر از یک دقیقه! با شمارهٔ موبایل و شناسهٔ اینستاگرام ثبت‌نام می‌کنید، فروشگاهتان ساخته می‌شود و بعد در چند دقیقه اولین محصولتان را با عکس از گوشی اضافه می‌کنید.'],
            ['q' => 'فروشگاه من چه آدرسی دارد؟', 'a' => 'هر فروشگاه یک آدرس اختصاصی دارد مثل mallona.ir/s/my_shop؛ همین یک لینک را در بیو اینستاگرام می‌گذارید و همهٔ پست‌ها و استوری‌ها، مشتری را به فروشگاه کامل شما می‌رسانند.'],
            ['q' => 'می‌توانم محصولم را با رنگ و سایز مختلف بفروشم؟', 'a' => 'بله؛ در بخش «ویژگی‌ها و تنوع‌ها» رنگ، سایز یا گارانتی می‌سازید و هر تنوع قیمت و موجودی جداگانه دارد. مشتری در صفحهٔ محصول رنگ و سایز را انتخاب می‌کند و درست همان گزینه به سبدش اضافه می‌شود.'],
            ['q' => 'کالای دانلودی و غیرفیزیکی هم می‌شود فروخت؟', 'a' => 'بله؛ محصولات قابل‌دانلود (مثل فایل، کد، دورهٔ آموزشی) را با پیوست فایل ثبت می‌کنید و بعد از پرداخت، لینک دانلود به‌صورت خودکار برای مشتری فعال می‌شود.'],
            ['q' => 'فروش اقساطی چیست و چطور فعال می‌شود؟', 'a' => 'درگاه‌های اقساطی (دیجی‌پی، اسنپ‌پی و ترب‌پی) را می‌توانید فعال کنید تا مشتری کالا را قسطی بخرد و شما وجه را به‌صورت ماهانه در کیف پولتان دریافت کنید؛ مدیریت کالاهای اقساطی هم بخش جداگانه‌ای در پنل دارد.'],
            ['q' => 'استوری فروشگاه چیست و چه فایده‌ای دارد؟', 'a' => 'مثل استوری اینستاگرام، عکس و ویدیو در فروشگاهتان منتشر می‌کنید؛ مشتری‌ها آن را دایره‌ای بالای فروشگاه می‌بینند، واکنش می‌گذارند و پیام می‌دهند — ابزار عالی برای معرفی محصول جدید و کمپین فروش.'],
            ['q' => '«نردبان» چیست؟', 'a' => 'نردبان یعنی نمایش محصولتان در صدر صفحهٔ اول مالونا برای مدت مشخص. مثل آگهی نردبانی دیوار، دیده‌شدن را چند برابر می‌کند؛ بسته‌های مدت و قیمت در بخش «نردبان» پنل آماده است.'],
            ['q' => 'چطور بفهمم چند نفر فروشگاهم را دیده‌اند؟', 'a' => 'در «گزارش‌ها» و «تحلیل فروشگاه»، تعداد بازدید فروشگاه در ۷ و ۳۰ روز گذشته، بازدید تک‌تک محصولات، نمودار روند و پربازدیدترین‌ها را می‌بینید و بر اساس آن تصمیم می‌گیرید.'],
            ['q' => 'سفارش جدید را چطور فوری بفهمم؟', 'a' => 'در بخش «نوتیفیکیشن‌ها» دکمهٔ فعال‌سازی اعلان دستگاه را بزنید؛ از آن به بعد حتی وقتی پنل باز نیست، سفارش جدید را روی گوشیتان پوش می‌گیرید. اعلان پیامکی هم برای سفارش جدید فعال است.'],
            ['q' => 'اگر اشتراکم تمام شود اطلاعات من پاک می‌شود؟', 'a' => 'نه. با پایان اشتراک فقط فروشگاهتان موقتاً از فهرست‌های عمومی حذف می‌شود؛ محصولات، سفارش‌ها و سوابق مالی محفوظ می‌مانند و می‌توانید ازشان خروجی بگیرید. با تمدید اشتراک، همه‌چیز دقیقاً سر جایش برمی‌گردد.'],
            ['q' => 'هزینهٔ ارسال را چه کسی تعیین می‌کند؟', 'a' => 'خودتان! در بخش «حمل‌ونقل» روش‌های ارسال (پست، پیک، تیپاکس و…) با هزینهٔ پایه، شهرهای تحت پوشش و زمان انتظار را تعریف می‌کنید و مشتری در پرداخت همان‌ها را می‌بیند.'],
            ['q' => 'می‌توانم برای مشتری‌ها کد تخفیف بسازم؟', 'a' => 'بله؛ در بخش «کدهای تخفیف» کد با درصد یا مبلغ ثابت، سقف تخفیف، حداقل خرید و تاریخ انقضا می‌سازید و در کمپین‌ها و استوری‌هایتان تبلیغش می‌کنید.'],
            ['q' => 'پشتیبانی چطور جواب می‌دهد؟', 'a' => 'از بخش «پشتیبانی» در پروفایل، تیکت بزنید؛ گفتگوی مستقیم با تیم مالونا داخل پنل باز می‌شود و پاسخ را همان‌جا می‌گیرید. فروشنده‌های تازه‌وارد (۳۰ روز اول) اولویت پاسخ‌گویی دارند.'],
            ['q' => 'اپ مالونا را چطور روی گوشی نصب کنم؟', 'a' => 'اپ فروشنده و اپ مشتری نیازی به استور ندارند؛ از مرورگر گزینهٔ «افزودن به صفحهٔ اصلی» را بزنید تا مثل یک اپ واقعی، با آیکون اختصاصی، روی گوشی بنشیند.'],
            ['q' => 'امنیت پرداخت و اطلاعات مشتری‌ها چطور است؟', 'a' => 'پرداخت‌ها از درگاه‌های بانکی معتبر انجام می‌شود و ارتباط سایت رمزنگاری‌شده است. اطلاعات مشتری فقط برای انجام همان سفارش به فروشنده می‌رسد و استفادهٔ نامرتبط یا ارسال تبلیغات با آن ممنوع است.'],
            ['q' => 'چه کالاهایی را نمی‌توانم بفروشم؟', 'a' => 'کالای غیرقانونی، تقلبی، قاچاق، مواد ممنوع و هر چیز مغایر قوانین کشور در مالونا ممنوع است؛ فهرست کامل در صفحهٔ «قوانین و مقررات» (بخش کالاهای ممنوع) آمده است.'],
        ];

        foreach ($extras as $x) {
            $q = trim($x['q']);

            // dedupe: skip a question the owner already edited into landing
            if (collect($rows)->contains(fn ($r) => trim($r['question']) === $q)) {
                continue;
            }

            $rows[] = ['question' => $q, 'answer' => $x['a'], 'featured' => false];
        }

        return $rows;
    }
};
