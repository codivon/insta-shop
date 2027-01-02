{{-- ═══════════════════════════════════════════════════════════════════
     FEATURES (v0.56.0) — «همهٔ امکانات مالونا»  /features
     ONE linkable page enumerating every platform capability — even the
     tiny ones — grouped by domain (فروشگاه، محصولات، فروش و پرداخت،
     ارسال، بازاریابی، تحلیل، اپ‌ها، مالی، اشتراک، پشتیبانی، مدیریت).
     The owner references it from Instagram/support answers.

     Data-driven like /terms: one group loop, per-item icon + label +
     hint. Chrome shared with landing (fonts, theme-vars, seo-head,
     footer). Landing loads no framework → static markup only.
     ═══════════════════════════════════════════════════════════════════ --}}
@php
    $ipAppName = \App\Support\Theme::resolve()['app_name'];

    /* ── v0.57.0 — the catalog is DB-driven (managed from /admin/features);
         this hardcoded map stays ONLY as the fallback for a database where
         the feature_groups migration has not run (or the owner emptied it).
         Shape is identical to FeatureGroup::publicGroups(). ── */
    $groups = ! empty($dbGroups) ? $dbGroups : [
        [
            'icon' => 'store', 'title' => 'ساخت و مدیریت فروشگاه',
            'desc' => 'هر چیزی که برای راه‌اندازی و شناسنامهٔ برند شما لازم است.',
            'items' => [
                ['ثبت‌نام فروشنده در کمتر از یک دقیقه', 'فقط شمارهٔ موبایل + شناسهٔ اینستاگرام؛ بدون ایمیل و رمز عبور'],
                ['فروشگاه اختصاصی با آدرس اختصاصی', 'آدرس مثل mallona.ir/s/my_shop برای بیو اینستاگرام'],
                ['لوگو، بنر و توضیحات فروشگاه', 'هویت بصری برند خودتان را کامل تنظیم کنید'],
                ['دسته‌بندی‌های شخصی فروشگاه', 'ساخت، ویرایش و مرتب‌سازی دسته‌ها برای فیلتر سریع مشتری'],
                ['ویرایش کامل شناسنامهٔ فروشگاه', 'نام، تماس، شبکه‌های اجتماعی و اطلاعات نمایش‌داده‌شده به مشتری'],
                ['حالت تاریک و روشن', 'همهٔ پنل‌ها و اپ‌ها با یک ضربه در هر دو حالت خوانا هستند'],
                ['طرح‌بندی فروشگاه با محصولات و استوری‌ها', 'مشتری از یک صفحه همهٔ برند شما را می‌بیند'],
                ['نمایش وضعیت اشتراک و اتمام دوره در پنل', 'همیشه می‌دانید تا کِی فعال هستید'],
            ],
        ],
        [
            'icon' => 'package', 'title' => 'محصولات و موجودی',
            'items' => [
                ['افزودن محصول با عکس از گوشی', 'آپلود چند عکس، فشرده‌سازی هوشمند و پیش‌نمایش زنده'],
                ['قیمت، قیمت قبل از تخفیف و موجودی', 'نمایش ٪ تخفیف روی کارت محصول'],
                ['ویژگی‌ها و تنوع‌ها (رنگ، سایز، گارانتی…)', 'هر تنوع قیمت و موجودی مستقل؛ انتخاب مشتری در صفحهٔ محصول'],
                ['محصولات قابل‌دانلود', 'پیوست فایل + لینک دانلود خودکار پس از پرداخت'],
                ['انتشار / پیش‌نویس محصول', 'هر محصول جداگانه منتشر یا موقتاً پنهان می‌شود'],
                ['فروش اقساطی محصولات', 'انتخاب محصولات مشمول اقساط و استثنا کردن بقیه'],
                ['مشخصات و توضیحات کامل', 'توضیح چندخطی + جدول مشخصات برای پاسخ به همهٔ سوال‌های مشتری'],
                ['مدیریت سریع موجودی از فهرست محصولات', 'ویرایش، انتشار و حذف بدون باز کردن فرم'],
                ['دسته‌بندی سراسری مالونا', 'نمایش فروشگاه در دستهٔ مرتبط در صفحهٔ اصلی پلتفرم'],
            ],
        ],
        [
            'icon' => 'cart', 'title' => 'فروش، پرداخت و تسویه',
            'items' => [
                ['سبد خرید و خرید مهمان', 'مشتری بدون ثبت‌نام اجباری تا لحظهٔ پرداخت پیش می‌رود'],
                ['درگاه‌های پرداخت بانکی متعدد', 'زرین‌پال و درگاه‌های فعال دیگر با انتخاب آزاد مشتری'],
                ['تسهیم مستقیم (واریز فوری به حساب شما)', 'سهم فروشنده هنگام پرداخت، مستقیم به حساب ثبت‌شده‌اش واریز می‌شود'],
                ['کیف پول فروشنده', 'دفتر تسویه با مانده، گردش و درخواست برداشت'],
                ['برداشت به کارت بانکی ثبت‌شده', 'حداقل برداشت ۵۰٬۰۰۰ تومان با رزرو مبلغ و اعلام نتیجه'],
                ['چند کارت بانکی + کارت پیش‌فرض', 'مقصد تسویه را خودتان تعیین می‌کنید'],
                ['پرداخت اقساطی (دیجی‌پی، اسنپ‌پی، ترب‌پی)', 'مشتری قسطی می‌خرد، شما تسویهٔ دوره‌ای می‌گیرید'],
                ['کدهای تخفیف فروشگاه', 'درصد یا مبلغ ثابت + سقف، حداقل خرید و انقضا'],
                ['فاکتور و تاریخچهٔ کامل سفارش', 'جزئیات مالی هر سفارش در پنل هر دو طرف'],
                ['استرداد و اصلاح تسویه در لغو سفارش', 'موجودی برمی‌گردد و سهم‌ها به‌صورت سیستمی اصلاح می‌شود'],
            ],
        ],
        [
            'icon' => 'truck', 'title' => 'ارسال و تحویل',
            'items' => [
                ['تعریف روش‌های ارسال فروشگاه', 'پست، پیک، تیپاکس یا هر روش دلخواه'],
                ['هزینهٔ پایه، شهرهای تحت پوشش و زمان انتظار', 'محاسبهٔ خودکار هزینه در صفحهٔ پرداخت'],
                ['سقف وزن هر روش ارسال', 'کنترل مرسولات سنگین و سبک'],
                ['ثبت کد رهگیری مرسوله', 'مشتری رهگیری را در حساب خودش می‌بیند'],
                ['جابه‌جایی وضعیت ارسال تا تحویل', 'در حال پردازش، ارسال شده، تحویل شده'],
                ['انتخاب روز و بازهٔ تحویل توسط مشتری', 'آدرس و زمان دقیق در تسویه‌حساب'],
            ],
        ],
        [
            'icon' => 'zap', 'title' => 'بازاریابی و رشد فروش',
            'items' => [
                ['استوری فروشگاه (سبک اینستاگرام)', 'عکس و ویدیو، لایک و کامنت مشتری، سقف استوری فعال'],
                ['نردبان نمایش در صدر صفحهٔ اول', 'بسته‌های مدت+قیمت برای چند برابر شدن دیده‌شدن'],
                ['حسابگر هزینهٔ مدیریت فروش در لندینگ', 'ابزار جذب: صرفه‌جویی مدیریت دستی را نشان می‌دهد'],
                ['CTAهای آمادهٔ «ساخت فروشگاه»', 'لینک مستقیم به تب ثبت‌نام برای کمپین‌ها'],
                ['خبرنامهٔ ایمیل', 'جمع‌آوری ایمیل علاقه‌مندان از فوتر سایت'],
                ['بنر دعوت به فروشندگی قابل تنظیم', 'متن دلخواه + نمایش/عدم نمایش از تنظیمات'],
                ['صفحهٔ امکانات و سوالات متداول عمومی', 'لینک‌دهی از بیو، استوری و پاسخ به مشتری‌های ترد'],
            ],
        ],
        [
            'icon' => 'chart', 'title' => 'گزارش و تحلیل فروشگاه',
            'items' => [
                ['بازدید فروشگاه در ۷ و ۳۰ روز گذشته', 'شمارندهٔ بازدید یکتای روزانهٔ فروشگاه'],
                ['بازدید تک‌تک محصولات', 'نمودار روند + رتبه‌بندی پربازدیدترین‌ها'],
                ['نمودار فروش با بازهٔ دلخواه', 'روزانه، هفتگی، ماهانه، سالانه و بازهٔ تاریخ شمسی'],
                ['تحلیل و رشد فروشگاه (قیف خودتان)', 'بازدید فروشگاه ← بازدید محصول ← سفارش، با نرخ تبدیل و مقایسهٔ دوره‌ها'],
                ['بازدید استوری‌ها', 'چه کسانی، کدام استوری، چند بار'],
                ['خروجی CSV فروش و بازدید', 'گزارش‌ها را در اکسل تحلیل کنید'],
                ['خروجی کامل اطلاعات فروشگاه', 'محصولات و سفارش‌ها در CSV — دادهٔ شما همیشه دست خودتان است'],
                ['راهنمای تفسیر هوشمند', 'بگویید مشکل کجاست: دیده‌شدن کم است یا تبدیل به خرید نمی‌شود'],
            ],
        ],
        [
            'icon' => 'layers', 'title' => 'اپ مشتری (خریداران)',
            'items' => [
                ['اپ نصبی بدون استور (PWA)', 'افزودن به صفحهٔ اصلی با آیکون اختصاصی'],
                ['لینک خرید سریع هر محصول', 'صفحهٔ فشردهٔ خرید (p/…) با تصویر، قیمت و فقط تنوع‌های فروشندهٔ لینک؛ انتخاب تنوع، افزودن به سبد با یک ضربه و رفتن مستقیم به صفحهٔ پرداخت — ساخته‌شده برای بیو و استوری'],
                ['خانهٔ فروشگاه با اسلایدر و بنر', 'ویترین حرفه‌ای برای هر فروشگاه'],
                ['دسته‌بندی و جست‌وجوی محصولات', 'پیدا کردن سریع بین همهٔ فروشگاه‌ها'],
                ['علاقه‌مندی‌ها', 'ذخیرهٔ محصولات محبوب برای بعد'],
                ['پیگیری سفارش و وضعیت ارسال', 'از پرداخت تا تحویل، همه‌چیز در حساب مشتری'],
                ['نشان‌ها و آدرس‌های ذخیره‌شده', 'پرداخت بعدی فقط با چند ضربه'],
                ['واکنش به استوری و کامنت', 'تعامل واقعی با برند شما'],
            ],
        ],
        [
            'icon' => 'bell', 'title' => 'اپ فروشنده و اعلان‌ها',
            'items' => [
                ['پنل فروشندهٔ کامل روی گوشی', 'همهٔ مدیریت فروش از مرورگر گوشی، بدون کامپیوتر'],
                ['نصب هم‌زمان دو اپ با عنوان‌های جدا', 'اپ مشتری «Mallona» و اپ فروشنده «Mallona | فروشنده» هر دو روی یک گوشی نصب می‌شوند — هرکدام آیکون و عنوان خودش را دارد و مودالِ نصبِ مناسبِ هر نقش جداگانه پیشنهاد می‌شود'],
                ['پوش نوتیفیکیشن سفارش جدید', 'حتی وقتی پنل باز نیست'],
                ['اعلان پیامکی رویدادها', 'سفارش جدید، پیام و رویدادهای مهم'],
                ['تاب‌بار ثابت و ناوبری سریع', 'جابه‌جایی یک‌ضربه‌ای بین بخش‌ها'],
                ['صفحهٔ نوتیفیکیشن اختصاصی', 'تاریخچهٔ همهٔ اعلان‌ها در یک‌جا'],
            ],
        ],
        [
            'icon' => 'crown', 'title' => 'اشتراک و پلن‌ها',
            'items' => [
                ['پلن‌های اشتراک ماهانه تا سالانه', 'قیمت، مدت و امکانات شفاف پیش از خرید'],
                ['نرخ کمیسیون مشخص روی هر پلن', 'بدون هزینهٔ پنهان'],
                ['دورهٔ معرفی فروشندگان اول', 'اشتراک رایگان خودکار برای فروشگاه‌های اول'],
                ['دورهٔ آزمایشی', 'چند روز رایگان برای تست کامل پنل'],
                ['تخفیف وفاداری تمدید', 'تمدید چندباره با کیف پول، تخفیف خودکار می‌گیرد'],
                ['پرداخت اشتراک از کیف پول یا درگاه', 'هر دو مسیر'],
                ['حفظ داده‌ها پس از پایان اشتراک', 'حذف از فهرست‌ها فقط موقت است؛ با تمدید همه‌چیز برمی‌گردد'],
            ],
        ],
        [
            'icon' => 'shield', 'title' => 'پشتیبانی، امنیت و اعتماد',
            'items' => [
                ['تیکت و گفتگوی پشتیبانی داخل پنل', 'فروشنده و مشتری هر دو مسیر پاسخ دارند'],
                ['احراز هویت فروشنده با استعلام شاهکار', 'تطبیق خودکار کد ملی و شمارهٔ موبایل هنگام ثبت اطلاعات؛ مدارک و مجوزهای لازم را مدیر تعیین می‌کند — از مجوز کسبوکار تا «عکس سلفی با کارت ملی» با راهنمای تصویری'],
                ['تطبیق کارت بانکی با استعلام', 'کارتِ دریافتِ تسویه با کد ملی فروشنده استعلام و تطبیق داده می‌شود تا واریزها همیشه به کارت خودِ فروشنده برسد'],
                ['اولویت پاسخ‌گویی به فروشندگان جدید', '۳۰ روز اول با بج ویژه'],
                ['ورود با کد OTP', 'بدون رمز عبور؛ کد تأیید پیامکی'],
                ['کپچا و محافظ فرم‌ها', 'ضد اسپم و ربات'],
                ['نمادهای اعتماد قابل تنظیم', 'مجوزها و کدهای تأیید HTML در فوتر'],
                ['قوانین و مقررات کامل عمومی', '۱۷ بخش شفاف حقوقی + ثبت شکایت'],
                ['خبرنامه و اطلاع‌رسانی شفاف تغییرات', 'تغییر نرخ و شرایط پیش از اجرا اعلام می‌شود'],
            ],
        ],
        [
            'icon' => 'sliders', 'title' => 'زیرساخت و مدیریت پلتفرم',
            'items' => [
                ['پنل مدیریت کامل', 'داشبورد، فروشگاه‌ها، محصولات، سفارش‌ها، کاربران'],
                ['رشد و قیف جذب فروشنده', 'لندینگ ← کلیک ← ثبت‌نام ← فروشگاه ← محصول ← سفارش + نگهداشت ۳۰روزه'],
                ['مدیریت مالی، کمیسیون و تسویه‌ها', 'درآمد، برداشت‌ها، تسویه اقساطی'],
                ['تنظیمات پیامک و قالب‌های پیام', 'پرووایدر قابل تعویض + قالب‌های ادیت‌شدنی'],
                ['اعلان‌رسان ربات بله (کانال دومِ پیام‌ها)', 'کلید API ربات + فعال/غیرفعال از تنظیمات مدیریت؛ همهٔ پیام‌های قالبی با همان قالب‌های پیامک — کلیدِ جداگانهٔ هر پیام + امکان ویرایش متن؛ پیش‌فرض هر پیام همان متنِ پیامک است'],
                ['تنظیمات سئو و سایت‌مپ خودکار', 'متا، آنالیتیکس، خزنده‌های AI، robots و sitemap'],
                ['مدیریت قوانین و سوالات متداول', 'ویرایش هر بخش از پنل، بدون کد'],
                ['نقش‌ها و دسترسی مدیران', 'سطح‌بندی دقیق اختیارات'],
                ['لاگ فعالیت‌ها و تراکنش‌های بانکی', 'همهٔ رخدادها قابل پیگیری'],
                ['پشتیبان‌گیری خودکار و بازگردانی', 'پشتیبان کامل دیتابیس + ایمیل'],
                ['حالت نگهداری، نصب‌کنندهٔ خودکار و کش هوشمند', 'استقرار و عملیات امن'],
            ],
        ],
    ];

    $totalItems = collect($groups)->sum(fn ($g) => count($g['items']));
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl" data-panel="landing">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $seo['title'] }}</title>
    <meta name="description" content="{{ $seo['description'] }}">
    <link rel="canonical" href="{{ $seo['canonical'] }}">
    @include('partials.seo-head', ['seo' => $seo])
    <link rel="stylesheet" href="/fonts/vazirmatn.css">
    @include('partials.brand-favicon')
    @include('partials.theme-vars')
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-dvh flex-col bg-slate-100 text-slate-900 dark:bg-slate-950 dark:text-slate-100">

    <main class="flex-1">
        {{-- ═══════════════════ HERO ═══════════════════ --}}
        <div class="border-b border-slate-200/70 bg-white dark:border-slate-800/80 dark:bg-slate-950">
            <div class="mx-auto max-w-5xl px-4 py-10 text-center sm:px-6 sm:py-12">
                <span class="inline-flex items-center gap-2 rounded-full border border-primary-200 bg-primary-50 px-4 py-1.5 text-xs font-black text-primary-700 dark:border-primary-800 dark:bg-primary-950/50 dark:text-primary-300">
                    <x-icon name="layout-grid" class="size-3.5" />
                    فهرست کامل امکانات
                </span>
                <h1 class="mt-4 text-2xl font-black tracking-tight sm:text-3xl">همهٔ امکانات {{ $ipAppName }}، حتی ریزترین‌ها</h1>
                <p class="mx-auto mt-4 max-w-2xl text-[13.5px] leading-7 text-slate-600 dark:text-slate-300">
                    از یک نگاه ببینید مالونا دقیقاً چه چیزهایی برای فروشندگان، خریداران و مدیر سایت فراهم می‌کند — {{ \App\Support\Fmt::toFa($totalItems) }} امکان در {{ \App\Support\Fmt::toFa(count($groups)) }} حوزه.
                </p>
                <div class="mt-6 flex flex-wrap items-center justify-center gap-2">
                    @foreach ($groups as $gi => $g)
                        <a href="#fgroup-{{ $gi }}" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-3.5 py-1.5 text-[11px] font-bold text-slate-600 transition hover:border-primary-300 hover:text-primary-700 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-primary-800">
                            <x-icon name="{{ $g['icon'] }}" class="size-3.5" />
                            {{ $g['title'] }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- ═══════════════════ GROUPS ═══════════════════ --}}
        <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
            <div class="grid gap-5 md:grid-cols-2">
                @foreach ($groups as $gi => $g)
                    <section id="fgroup-{{ $gi }}" class="scroll-mt-8 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <header class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4 dark:border-slate-800 dark:bg-slate-900/60">
                            <span class="grid size-11 shrink-0 place-items-center rounded-2xl text-white shadow-md shadow-primary-600/20" style="background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D));">
                                <x-icon name="{{ $g['icon'] }}" class="size-5" />
                            </span>
                            <div>
                                <h2 class="text-[15px] font-black">{{ $g['title'] }}</h2>
                                @if (! empty($g['desc']))
                                    <p class="mt-0.5 text-[11.5px] text-slate-400">{{ $g['desc'] }}</p>
                                @endif
                            </div>
                            <span class="mr-auto rounded-full bg-primary-50 px-2.5 py-1 text-[10px] font-black text-primary-600 dark:bg-primary-950/60 dark:text-primary-300">{{ \App\Support\Fmt::toFa(count($g['items'])) }} امکان</span>
                        </header>
                        <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($g['items'] as $item)
                                <li class="flex items-start gap-3 px-5 py-3.5">
                                    <span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400">
                                        <x-icon name="check" class="size-3.5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[13.5px] font-extrabold leading-6">{{ $item[0] }}</p>
                                        <p class="mt-0.5 text-[11.5px] leading-6 text-slate-500 dark:text-slate-400">{{ $item[1] }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>

            {{-- CTA --}}
            <div class="mt-10 overflow-hidden rounded-3xl p-[1.5px]" style="background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D));">
                <div class="rounded-[calc(1.5rem-1px)] bg-white p-7 text-center dark:bg-slate-900">
                    <h2 class="text-lg font-black">آماده‌اید فروشگاه اینستاگرامی‌تان را بسازید؟</h2>
                    <p class="mx-auto mt-2 max-w-lg text-[13px] leading-7 text-slate-500 dark:text-slate-400">
                        ثبت‌نام کمتر از یک دقیقه است؛ همهٔ این امکانات بلافاصله در اختیار شماست.
                    </p>
                    <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                        <a href="/seller/login?mode=register"
                           class="inline-flex items-center gap-2 rounded-2xl px-7 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-primary-600/30 transition hover:brightness-105 active:scale-[.98]"
                           style="background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D));">
                            <x-icon name="sparkles" class="size-4.5" />
                            ساخت فروشگاه رایگان
                        </a>
                        <a href="{{ route('faq') }}"
                           class="inline-flex items-center gap-2 rounded-2xl border border-slate-300 bg-white px-6 py-3.5 text-sm font-extrabold text-slate-700 transition hover:border-primary-300 hover:text-primary-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                            <x-icon name="info" class="size-4" />
                            سوالات متداول
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    {{-- ═══════════════════ FOOTER (shared with landing) ═══════════════════ --}}
    @include('landing.sections.footer', ['c' => \App\Support\LandingContent::section('footer'), 'ipAppName' => $ipAppName])

</body>
</html>
