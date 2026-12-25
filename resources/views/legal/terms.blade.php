{{-- ═══════════════════════════════════════════════════════════════════
     TERMS (v0.54.0) — «قوانین و مقررات مالونا»  /terms
     One long-form legal document with a sticky TOC + anchor deep-links
     (#sellers / #buyers / #privacy / #prohibited …) used by the landing
     footer («قوانین و مقررات» group).

     Chrome is SHARED with the landing page (fonts, theme-vars, seo-head,
     footer partial) so the document always follows the live brand
     settings. Content facts mirror the REAL platform behaviour:
     commission base (goods after discount, never shipping — WalletService),
     wallet as settlement ledger + 50,000T withdrawal floor,
     conditional welcome campaigns (grantWelcome), expiry data-preservation
     (scopePubliclyVisible + CSV export), free-tier caps referenced as
     «سقف‌های اعلام‌شده در پنل» so numbers never go stale.

     Owner-only fields (legal owner, registration no., address) stay as
     amber-marked placeholders in §17 — no system data can fill them.
     ═══════════════════════════════════════════════════════════════════ --}}
@php
    /* ONE init block at the very top — Blade's raw-block matcher breaks
       when an inline php one-liner directive coexists with a full php
       block (landing/sections/footer documents the same trap). Never
       spell those directives literally inside Blade comments. */
    $ipAppName = \App\Support\Theme::resolve()['app_name'];
    $faNums = ['۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '۱۰', '۱۱', '۱۲'];
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl" data-panel="landing">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $seo['title'] }}</title>
    <link rel="stylesheet" href="/fonts/vazirmatn.css">
    @include('partials.brand-favicon')
    @include('partials.theme-vars')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>document.documentElement.classList.add('js');</script>
    @include('partials.seo-head')
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 transition-colors">

    {{-- ═══════════════════ HEADER (landing chrome) ═══════════════════ --}}
    <header class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/80 backdrop-blur-xl dark:border-slate-800/80 dark:bg-slate-950/80">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4 sm:px-6">
            <a href="/" class="flex shrink-0 items-center gap-2.5" aria-label="{{ $ipAppName }}">
                @if (\App\Support\Branding::logoUrl())
                    <img src="{{ \App\Support\Branding::logoUrl() }}" alt="{{ $ipAppName }}" class="size-9 rounded-xl object-contain">
                @else
                    <img src="/images/logo.svg" alt="{{ $ipAppName }}" class="size-9" width="36" height="36">
                @endif
                <span class="text-lg font-extrabold tracking-tight">
                    @if ($ipAppName === 'Mallona')
                        Mall<span class="text-primary-600 dark:text-primary-400">o</span>na
                    @elseif (str_starts_with($ipAppName, 'Insta') && mb_strlen($ipAppName) > 5)
                        Insta<span class="text-primary-600 dark:text-primary-400">{{ mb_substr($ipAppName, 5) }}</span>
                    @else
                        <span class="text-primary-600 dark:text-primary-400">{{ $ipAppName }}</span>
                    @endif
                </span>
            </a>

            <nav class="hidden items-center gap-7 text-sm font-medium text-slate-600 dark:text-slate-300 md:flex" aria-label="منوی اصلی">
                <a href="/" class="transition hover:text-primary-600 dark:hover:text-primary-400">صفحهٔ اصلی</a>
                <a href="{{ route('shop.home') }}" class="transition hover:text-primary-600 dark:hover:text-primary-400">فروشگاه‌ها</a>
                <a href="#general" class="transition hover:text-primary-600 dark:hover:text-primary-400">شرایط استفاده</a>
                <a href="#privacy" class="transition hover:text-primary-600 dark:hover:text-primary-400">حریم خصوصی</a>
            </nav>

            <div class="flex items-center gap-2">
                <x-theme-toggle />
                <a href="{{ \App\Support\LandingContent::section('hero')['cta1_href'] ?? '/seller/login?mode=register' }}"
                   class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-sm font-black text-white shadow-lg shadow-primary-600/25 transition hover:-translate-y-0.5"
                   style="background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D));">
                    <x-icon name="zap" class="size-4" />
                    ساخت فروشگاه رایگان
                </a>
            </div>
        </div>
    </header>

    @php
        /*
         * The document body as data — one render loop keeps 17 sections
         * typographically identical. Item shapes:
         *   'text'                 → numbered paragraph (may contain <b>)
         *   ['t' => ..., 'sub' => [...]] → numbered paragraph + dashed sub-list
         * Persian numerals are prewritten (no CSS counter dependency);
         * $ipAppName + $faNums are initialised in the ONE top block above.
         */
        $sections = [
            [
                'id' => 'definitions', 'icon' => 'info', 'title' => '۱. تعاریف',
                'lead' => 'در این مقررات، اصطلاحات زیر به معانی مشخص‌شده استفاده می‌شوند:',
                'items' => [
                    '<b>مالونا:</b> پلتفرم و خدمات نرم‌افزاری ارائه‌شده با نام و نشان Mallona (وب‌سایت، اپ فروشنده، اپ مشتری و پنل‌های مرتبط).',
                    '<b>کاربر:</b> هر شخصی که از سایت، پنل یا خدمات مالونا استفاده می‌کند.',
                    '<b>فروشنده:</b> شخص حقیقی یا حقوقی که با ایجاد حساب فروشندگی، فروشگاه خود را در مالونا راه‌اندازی می‌کند.',
                    '<b>خریدار:</b> شخصی که از طریق یکی از فروشگاه‌های ایجادشده در مالونا اقدام به خرید می‌کند.',
                    '<b>فروشگاه:</b> صفحه یا فضای اختصاصی فروشنده برای معرفی و فروش محصولات یا خدمات.',
                    '<b>سفارش موفق:</b> سفارشی که پرداخت آن توسط درگاه یا سامانهٔ پرداخت تأیید شده باشد.',
                    '<b>کمیسیون:</b> مبلغ یا درصدی که مطابق نرخ اعلام‌شده در پنل فروشنده، بابت سفارش‌های مشمول به مالونا تعلق می‌گیرد.',
                    '<b>اشتراک:</b> مجوز استفاده از امکانات مشخص مالونا برای مدت معین و در قبال پرداخت مبلغ پلن مربوط.',
                    '<b>کیف پول:</b> دفترِ تسویهٔ فروشنده در پنل که ماندهٔ قابل تسویه و سوابق مالی را نشان می‌دهد؛ کیف پول حساب بانکی نیست.',
                    '<b>تسهیم:</b> حالتی از پرداخت که در آن سهم فروشنده، هنگام پرداختِ خریدار به‌صورت مستقیم از درگاه به حساب بانکی ثبت‌شدهٔ خودش واریز می‌شود.',
                    '<b>دورهٔ معرفی / آزمایشی:</b> طرح‌های خوش‌آمدگویی مالونا که در صورت فعال بودن، به فروشندگان جدید اشتراک رایگان محدود می‌دهند.',
                ],
            ],
            [
                'id' => 'general', 'icon' => 'file-text', 'title' => '۲. شرایط عمومی استفاده',
                'items' => [
                    'کاربران موظف‌اند هنگام ثبت‌نام، اطلاعات صحیح، معتبر و قابل پیگیری ارائه کنند.',
                    'هر کاربر مسئول حفظ شمارهٔ موبایل، رمزها، کدهای ورود (کد تأیید) و اطلاعات دسترسی حساب خود است.',
                    'واگذاری حساب کاربری یا دسترسی مدیریتی به اشخاص دیگر بدون رعایت ضوابط امنیتی ممنوع است.',
                    'استفاده از خدمات مالونا باید مطابق قوانین جاری کشور و این مقررات باشد.',
                    'ایجاد حساب برای فعالیت تجاری، دریافت وجوه و پذیرش تعهدات مالی مستلزم داشتن اهلیت قانونی است؛ در صورت لزوم، نمایندهٔ قانونی یا شخص حقوقی واجد صلاحیت باید طرف قرارداد باشد.',
                    'کاربر موظف است هرگونه دسترسی غیرمجاز، سوءاستفاده یا فعالیت مشکوک در حساب خود را در اسرع وقت به پشتیبانی اطلاع دهد.',
                    'مالونا می‌تواند برای حفظ امنیت و جلوگیری از تقلب، درخواست تأیید هویت یا مدارک تکمیلی کند.',
                ],
            ],
            [
                'id' => 'sellers', 'icon' => 'store', 'title' => '۳. قوانین ویژهٔ فروشندگان',
                'lead' => 'با ثبت فروشگاه در مالونا، فروشنده متعهد می‌شود:',
                'items' => [
                    'اطلاعات هویتی، مشخصات تماس و اطلاعات بانکی مقصد تسویه (کارت یا شبا) را صحیح وارد و به‌روز نگه دارد.',
                    'مالک یا دارای مجوز قانونی استفاده از محصولات، تصاویر، نام تجاری و محتوای منتشرشده در فروشگاه باشد.',
                    'توضیحات، تصاویر، ویژگی‌ها، قیمت، موجودی و شرایط فروش محصولات را درست و به‌روز نگه دارد.',
                    'محصولات موجود در فروشگاه را مطابق قوانین و مقررات کشور عرضه کند.',
                    'قیمت نهایی، هزینهٔ ارسال و سایر هزینه‌های قابل پرداخت را پیش از ثبت سفارش برای خریدار شفاف کند؛ روش‌های ارسال و پرداخت فروشگاه نیز باید دقیق اعلام شود.',
                    'پس از تأیید سفارش، در زمان اعلام‌شده به تعهدات خود عمل کند.',
                    'سفارش‌ها را به‌درستی بسته‌بندی و از روش ارسال اعلام‌شده استفاده کند.',
                    'در صورت ناموجود شدن محصول، تغییر قیمت یا عدم امکان ارسال، خریدار را سریعاً مطلع کند.',
                    'درخواست‌های پشتیبانی، شکایت‌ها و مسائل مربوط به محصولات و سفارش‌های خود را پیگیری کند.',
                    'اطلاعات شخصی خریداران را فقط برای انجام سفارش، ارائهٔ خدمات پس از فروش و سایر اهداف قانونی و اعلام‌شده استفاده کند.',
                    'در صورت نیاز قانونی به مجوز صنفی، تخصصی یا سایر مجوزها، مسئولیت دریافت و تمدید آن‌ها بر عهدهٔ فروشنده است.',
                    'از ایجاد سفارش ساختگی، پرداخت صوری، دستکاری آمار فروش، ثبت خریدهای غیرواقعی یا هرگونه اقدام برای دور زدن کمیسیون خودداری کند.',
                ],
            ],
            [
                'id' => 'prohibited', 'icon' => 'circle-slash', 'title' => '۴. کالاها و فعالیت‌های ممنوع',
                'items' => [
                    [
                        't' => 'انتشار، تبلیغ یا فروش موارد زیر در فروشگاه‌های مالونا ممنوع است:',
                        'sub' => [
                            'کالاها و خدمات غیرقانونی یا فاقد مجوزهای ضروری؛',
                            'کالاهای تقلبی، جعلی، سرقتی یا ناقض حقوق مالکیت فکری؛',
                            'مواد مخدر، روان‌گردان‌ها و مواد خطرناک غیرمجاز؛',
                            'سلاح، مهمات و ابزارهای ممنوع یا نیازمند مجوز، بدون ارائهٔ مجوز لازم برای عرضه؛',
                            'محتوای مستهجن یا خدمات مغایر قوانین؛',
                            'کالاها یا خدمات مرتبط با قمار و شرط‌بندی غیرمجاز؛',
                            'اطلاعات، مدارک، حساب‌ها یا دسترسی‌های متعلق به دیگران بدون اجازه؛',
                            'کالاها و خدماتی که عرضه یا تبلیغ آن‌ها طبق قوانین کشور ممنوع باشد.',
                        ],
                    ],
                    'مالونا می‌تواند در صورت مشاهدهٔ تخلف، محصول یا محتوای مربوط را بررسی و در صورت لزوم موقتاً غیرفعال کند. در موارد جدی، فروشگاه تا زمان بررسی یا رفع تخلف تعلیق خواهد شد.',
                ],
            ],
            [
                'id' => 'content', 'icon' => 'copy', 'title' => '۵. مالکیت محتوا و حقوق فکری',
                'items' => [
                    'مالکیت محتوایی که فروشنده در فروشگاه خود بارگذاری می‌کند، متعلق به فروشنده یا صاحب قانونی آن است.',
                    'فروشنده با انتشار محتوا در مالونا، به پلتفرم اجازه می‌دهد در حد لازم برای نمایش فروشگاه، ارائهٔ خدمات، میزبانی، پشتیبان‌گیری و معرفی فروشگاه در بسترهای رسمی مالونا از آن استفاده کند.',
                    'استفادهٔ تبلیغاتی خارج از حدود فوق، در صورت نیاز، باید با رعایت حقوق صاحب محتوا و اخذ مجوز لازم انجام شود.',
                    'نرم‌افزار، طراحی، نام، نشان تجاری، ساختار فنی و سایر دارایی‌های اختصاصی مالونا متعلق به مالونا یا صاحبان قانونی آن است.',
                    'کپی‌برداری، مهندسی معکوس، استخراج غیرمجاز اطلاعات یا استفاده از زیرساخت مالونا برای ایجاد اختلال ممنوع است.',
                ],
            ],
            [
                'id' => 'subscription', 'icon' => 'crown', 'title' => '۶. اشتراک‌ها و هزینهٔ استفاده از خدمات',
                'items' => [
                    'برخی امکانات مالونا رایگان است و برخی مشمول خرید اشتراک؛ نوع پلن، مدت اعتبار، قیمت و امکانات هر پلن پیش از خرید در صفحهٔ «اشتراک و ارتقا» پنل فروشنده نمایش داده می‌شود.',
                    'نرخ کمیسیون هر پلن (طبق نرخ سراسری یا نرخ اختصاصی همان پلن) روی کارت پلن و پیش از خرید نمایش داده می‌شود.',
                    'در صورت فعال بودن طرح‌های خوش‌آمدگویی (دورهٔ معرفی مالونا برای اولین فروشگاه‌ها یا دورهٔ آزمایشی)، اشتراک رایگان به‌صورت خودکار و از تاریخ ثبت‌نام فروشگاه فعال می‌شود؛ سهمیهٔ این طرح‌ها محدود است و شرایط و محدودیت‌های آن پیش از ثبت‌نام اعلام می‌شود.',
                    'در دورهٔ رایگان، امکانات اصلی فروش فعال است؛ اما مصرف منابع پرهزینه — پیامک‌های اطلاع‌رسانی و فضای ذخیره‌سازی — تابع سقف‌های اعلام‌شده در پنل است. پیامک‌های تأیید و ورود (کد OTP) مشمول این سقف‌ها نیستند.',
                    'پایان دورهٔ رایگان به‌معنای ایجاد بدهی خودکار یا برداشت وجه از حساب فروشنده نیست. ادامهٔ استفاده از امکانات پولی مستلزم انتخاب و پرداخت اشتراک مربوط است.',
                    'اشتراک‌های پولی از زمان تأیید پرداخت و برای مدت درج‌شده در پلن فعال می‌شوند.',
                    'تمدید اشتراک خودکار نیست؛ تمدید فقط با اقدام و پرداخت خودِ فروشنده در پنل انجام می‌شود.',
                    'پس از پایان اشتراک، فروشگاه از فهرست‌های عمومی مالونا (صفحهٔ اصلی و جست‌وجو) حذف می‌شود و در بازدید مستقیم، صفحهٔ اطلاع پایان اشتراک نمایش داده می‌شود؛ اما داده‌های فروشنده حذف نمی‌شوند: سوابق مالی، اطلاعات سفارش‌های قبلی و محصولات حفظ می‌شوند و گرفتن خروجی از آن‌ها از پنل ممکن است.',
                    'شرایط بازپرداخت وجه اشتراک با توجه به وضعیت ارائهٔ خدمت، میزان استفاده و حقوق قانونی مصرف‌کننده بررسی می‌شود؛ این مقررات موجب سلب حقوق قانونی مصرف‌کننده نمی‌شود.',
                ],
            ],
            [
                'id' => 'commission', 'icon' => 'percent', 'title' => '۷. کمیسیون و کارمزد تراکنش‌ها',
                'items' => [
                    'مالونا بابت سفارش‌های موفق کمیسیون دریافت می‌کند.',
                    'نرخ کمیسیون هر فروشنده یا هر پلن (درصد یا مبلغ ثابت هر سفارش) پیش از شروع یا ادامهٔ استفاده، در پنل فروشنده و پیش از پذیرش شرایط مربوط نمایش داده می‌شود.',
                    'مبنای محاسبهٔ کمیسیون، مبلغ کالاهای فروخته‌شده پس از اعمال تخفیف و بدون احتساب هزینهٔ ارسال است.',
                    'کمیسیون فقط نسبت به سفارش‌های پرداخت‌شدهٔ موفق محاسبه می‌شود؛ هزینهٔ ارسال، کارمزد درگاه پرداخت، هزینهٔ خدمات اقساطی و سایر هزینه‌های خدماتی از کمیسیون مالونا جدا و خارج از مبنای محاسبهٔ آن است.',
                    'در صورت فعال بودن «سقف کمیسیون» در تنظیمات، مبلغ کمیسیون هر سفارش از سقف اعلام‌شده در پنل بیشتر نخواهد شد.',
                    'سفارش لغوشده یا مبلغی که به‌طور کامل به خریدار بازگردانده شده است، مشمول کمیسیون نهایی نخواهد بود و تسویهٔ سهم مربوط اصلاح می‌شود.',
                    'هرگونه تغییر در نرخ کمیسیون پیش از اجرا اطلاع‌رسانی می‌شود و فقط به سفارش‌های بعدی اعمال می‌گردد؛ نرخ پذیرفته‌شده در مدت اعتبار اشتراک فعال فروشنده ثابت می‌ماند، مگر آنکه فروشنده صریحاً شرایط جدید را بپذیرد.',
                    'مالونا هیچ هزینه یا کمیسیون اعلام‌نشده‌ای را به‌صورت غافلگیرکننده از وجه فروشنده کسر نمی‌کند.',
                ],
            ],
            [
                'id' => 'payments', 'icon' => 'wallet', 'title' => '۸. پرداخت، کیف پول و تسویهٔ حساب',
                'items' => [
                    'پرداخت خریداران از طریق درگاه‌ها یا روش‌های پرداخت فعال و مورد تأیید مالونا انجام می‌شود؛ وضعیت پرداخت و اطلاعات مالی سفارش در پنل‌های مربوط نمایش داده می‌شود.',
                    'بسته به تنظیمات درگاه، تسویهٔ وجه فروشنده از یکی از دو مسیر زیر انجام می‌شود: «کیف پول» یا «تسهیم مستقیم».',
                    'در مسیر کیف پول، پس از پرداخت موفق، سهم فروشنده برابر «مبلغ کالاها پس از تخفیف، به‌اضافهٔ هزینهٔ ارسال، منهای کمیسیون» به کیف پول پنل اضافه می‌شود. کیف پول یک دفتر تسویه است و حساب بانکی نیست؛ وجه تا لحظهٔ برداشت، مطابق ساختار فنی و قراردادهای پرداخت در حساب درگاه مالونا نگهداری می‌شود.',
                    'در مسیر تسهیم، سهم فروشنده هنگام پرداخت مستقیماً از درگاه به شبای ثبت‌شدهٔ فروشنده واریز می‌شود و مابقی (کمیسیون و هزینهٔ ارسال) در حساب پلتفرم می‌ماند.',
                    'برداشت از کیف پول با ثبت کارت بانکی یا شبا در پنل و ثبت درخواست برداشت انجام می‌شود؛ حداقل مبلغ برداشت ۵۰٬۰۰۰ تومان است. مبلغ درخواست‌شده از لحظهٔ ثبت رزرو می‌شود و پس از بررسی و تأیید پشتیبانی — معمولاً حداکثر ظرف ۳ روز کاری — به مقصد اعلام‌شده واریز می‌گردد. در صورت رد درخواست (برای مثال به‌دلیل نادرستی اطلاعات حساب)، مبلغ به کیف پول بازمی‌گردد و دلیل رد به فروشنده اعلام می‌شود.',
                    'در صورت بروز مغایرت پرداخت، تراکنش مشکوک، دستور مرجع صالح یا اختلاف مستند مربوط به یک سفارش، پردازش تسویهٔ همان سفارش تا تعیین تکلیف، مطابق قوانین و ضوابط ارائه‌دهندهٔ پرداخت می‌تواند محدود یا متوقف شود؛ علت قابل‌اعلام به فروشنده اطلاع داده می‌شود و موضوع در زمان متعارف پیگیری می‌گردد.',
                    'وجه فروشنده جز در حدود مطالبات قطعی، توافق معتبر یا حکم و دستور قانونی، به‌عنوان جریمه یا درآمد مالونا ضبط نمی‌شود.',
                ],
            ],
            [
                'id' => 'buyers', 'icon' => 'cart', 'title' => '۹. قوانین خرید از فروشگاه‌ها',
                'items' => [
                    'هر فروشگاه مسئول معرفی صحیح محصولات، قیمت‌ها، موجودی، ارسال، ضمانت و خدمات پس از فروش خود است.',
                    'پیش از پرداخت، خریدار می‌تواند مشخصات فروشنده، مشخصات کالا یا خدمت، قیمت نهایی، هزینهٔ ارسال، روش پرداخت و شرایط تحویل را مشاهده کند.',
                    'مرور محصولات و سبد خرید برای کاربران مهمان باز است؛ برای ثبت نهایی سفارش، شمارهٔ موبایل برای پیگیری سفارش دریافت می‌شود.',
                    'پیام تأیید پرداخت به معنای ثبت موفق پرداخت است؛ زمان تحویل و اجرای سفارش مطابق تعهدات فروشنده خواهد بود.',
                    'خریدار موظف است اطلاعات تماس و نشانی تحویل را صحیح وارد کند.',
                    'در صورت عدم موجودی یا عدم امکان انجام تعهد از طرف فروشنده، فروشنده موظف به اطلاع‌رسانی و بازگرداندن وجه مطابق قوانین مربوط است.',
                    'مسئولیت پاسخ‌گویی دربارهٔ اصالت، کیفیت، سلامت، مجوز، ضمانت و ویژگی‌های محصول بر عهدهٔ فروشندهٔ عرضه‌کننده است؛ این بند مسئولیت‌های قانونی خود مالونا را از بین نمی‌برد.',
                    'حقوق قانونی خریدار، از جمله حق انصراف در موارد مشمول قانون، محفوظ است.',
                ],
            ],
            [
                'id' => 'returns', 'icon' => 'rotate', 'title' => '۱۰. مرجوعی، لغو سفارش و بازپرداخت',
                'items' => [
                    'فروشنده موظف است شرایط مرجوعی، تعویض، ضمانت و خدمات پس از فروش را پیش از خرید به‌روشنی اعلام کند.',
                    'شرایط اعلامی فروشنده نباید حقوق قانونی خریدار را محدود یا حذف کند.',
                    'حق انصراف قانونی در معاملات از راه دور، در موارد مشمول و با رعایت استثناهای مقرر، اجرا می‌شود.',
                    'درخواست مرجوعی یا لغو سفارش ابتدا از طریق اطلاعات تماس فروشگاه یا مسیر پشتیبانی اعلام‌شده ثبت می‌شود و فروشنده موظف است درخواست را بررسی و نتیجه را با ذکر دلیل به خریدار اطلاع دهد.',
                    'لغو سهم یک فروشگاه از سفارش پرداخت‌شده به‌صورت سیستمی ثبت می‌شود: کالا به موجودی برمی‌گردد، سهم فروشنده از کیف پول اصلاح و مبلغ بازپرداخت به خریدار ثبت می‌گردد.',
                    'در صورت تأیید استرداد وجه، بازپرداخت باید از مسیر پرداخت معتبر و در مهلت قانونی و عملیاتی اعلام‌شده انجام شود.',
                    'اگر خریدار و فروشنده دربارهٔ سفارش اختلاف داشته باشند، مالونا می‌تواند برای بررسی سوابق ثبت سفارش و پرداخت، مدارک و مستندات لازم را درخواست کند و در حد امکانات برای پیگیری اختلاف همکاری می‌کند؛ مرجع نهایی رسیدگی به اختلافات، مراجع قانونی صالح هستند.',
                ],
            ],
            [
                'id' => 'privacy', 'icon' => 'lock', 'title' => '۱۱. حریم خصوصی و اطلاعات کاربران',
                'items' => [
                    'مالونا برای ایجاد حساب، ارائهٔ خدمات، مدیریت سفارش‌ها، امنیت، پشتیبانی و تسویه ممکن است اطلاعاتی مانند شمارهٔ موبایل (ورود با کد تأیید)، نام، نشانی ارسال، اطلاعات فروشگاه، اطلاعات بانکی مقصد تسویه، سوابق سفارش و تراکنش، محتوای منتشرشده و اطلاعات فنی موردنیاز را جمع‌آوری کند.',
                    'اطلاعات باید فقط برای اهداف مشخص و متناسب با نیاز خدمات جمع‌آوری و استفاده شوند.',
                    'اطلاعات خریدار فقط در حد ضرورت انجام سفارش و خدمات مرتبط، در اختیار فروشنده یا ارائه‌دهندگان خدمت مرتبط مانند درگاه پرداخت، پیامک و ارسال قرار می‌گیرد.',
                    'فروشندگان موظف‌اند از اطلاعات خریداران محافظت کنند و آن را برای تبلیغات ناخواسته، افشا یا استفادهٔ نامرتبط به کار نبرند.',
                    'مالونا تدابیر متعارف فنی و مدیریتی را برای حفاظت از اطلاعات کاربران به کار می‌گیرد (از جمله رمزنگاری ارتباطات و کنترل دسترسی)؛ با این حال، هیچ سامانه‌ای در برابر تمام خطرات امنیتی مصونیت مطلق ندارد.',
                    'کاربران می‌توانند درخواست اصلاح اطلاعات نادرست، دسترسی به اطلاعات مربوط به خود یا حذف اطلاعات را از طریق پشتیبانی ثبت کنند. اجرای درخواست با رعایت تعهدات قانونی، مالی و نگهداری سوابق انجام می‌شود.',
                    'اطلاعات کاربران بدون مجوز قانونی یا رضایت معتبر، در اختیار اشخاص غیرمرتبط قرار نمی‌گیرد.',
                    'استفاده از اطلاعات برای ارسال پیام‌های تبلیغاتی باید مطابق قوانین و ترجیحات اعلام‌شدهٔ کاربر باشد؛ امکان لغو دریافت پیام‌های تبلیغاتی (مانند خروج از خبرنامه) فراهم است.',
                ],
            ],
            [
                'id' => 'availability', 'icon' => 'wifi', 'title' => '۱۲. اختلالات و محدودیت‌های خدمات',
                'items' => [
                    'مالونا تلاش می‌کند خدمات را به‌صورت پایدار و امن ارائه کند.',
                    'ممکن است به‌دلیل نگهداری، به‌روزرسانی، مشکلات زیرساخت، اختلال شبکه یا عوامل خارج از کنترل، دسترسی به برخی امکانات موقتاً محدود شود.',
                    'در صورت امکان، قطعی‌های برنامه‌ریزی‌شده از قبل اطلاع‌رسانی می‌شوند.',
                    'مالونا در صورت بروز مشکل فنی، اقدامات متعارف برای رفع اختلال و بازیابی اطلاعات را انجام می‌دهد.',
                    'مالونا تضمین نمی‌کند که خدمات در تمام زمان‌ها بدون هیچ اختلالی در دسترس باشند؛ با این حال، این بند مسئولیت‌های قانونی یا تعهدات صریح مالونا را ساقط نمی‌کند.',
                ],
            ],
            [
                'id' => 'suspension', 'icon' => 'shield-off', 'title' => '۱۳. تعلیق یا مسدودسازی حساب',
                'items' => [
                    [
                        't' => 'مالونا می‌تواند در موارد زیر، با توجه به شدت موضوع، دسترسی فروشگاه یا حساب را محدود یا تعلیق کند:',
                        'sub' => [
                            'ارائهٔ اطلاعات هویتی نادرست یا مدارک جعلی؛',
                            'عرضهٔ کالای ممنوع یا غیرقانونی؛',
                            'دریافت شکایت‌های مستند و جدی دربارهٔ تخلف؛',
                            'تقلب در پرداخت یا سفارش‌سازی صوری؛',
                            'تلاش برای دسترسی غیرمجاز یا ایجاد اختلال در سامانه؛',
                            'نقض حقوق مالکیت فکری اشخاص؛',
                            'عدم همکاری در بررسی تخلف یا ارائهٔ مدارک موردنیاز؛',
                            'دستور مرجع قانونی یا الزامات ارائه‌دهندهٔ پرداخت.',
                        ],
                    ],
                    'در صورت امکان، دلیل اقدام و روش ثبت اعتراض به کاربر اطلاع داده می‌شود. فروشنده می‌تواند درخواست بازبینی تصمیم را از طریق پشتیبانی ثبت کند.',
                    'تعلیق حساب به‌معنای از بین رفتن خودکار سوابق مالی، حقوق خریداران یا مطالبات قطعی فروشنده نیست.',
                ],
            ],
            [
                'id' => 'responsibilities', 'icon' => 'layers', 'title' => '۱۴. مسئولیت‌های مالونا و فروشنده',
                'items' => [
                    'مالونا زیرساخت نرم‌افزاری ساخت و مدیریت فروشگاه را فراهم می‌کند.',
                    'فروشنده مسئول اطلاعات کالا، قیمت‌گذاری، موجودی، مجوزها، ارسال، کیفیت و تعهدات مستقیم خود در برابر خریدار است.',
                    'خریدار معاملهٔ مربوط به محصول را با فروشندهٔ همان فروشگاه انجام می‌دهد؛ مگر اینکه در صفحهٔ سفارش مشخص شده باشد مالونا خود طرف معامله یا ارائه‌دهندهٔ آن خدمت است.',
                    'مالونا مسئول اختلال‌های خارج از کنترل متعارف خود نیست؛ اما مسئولیت‌هایی را که طبق قانون یا قرارداد بر عهده دارد می‌پذیرد.',
                    'هیچ‌یک از بندهای این مقررات نباید به‌عنوان سلب حقوق قانونی خریدار، فروشنده یا مسئولیت‌های غیرقابل اسقاط مالونا تفسیر شود.',
                ],
            ],
            [
                'id' => 'complaints', 'icon' => 'headset', 'title' => '۱۵. ثبت شکایت و رسیدگی',
                'items' => [
                    'کاربران می‌توانند شکایت یا گزارش تخلف را از طریق راه‌های ارتباطی رسمی مالونا (ایمیل پشتیبانی و برای فروشندگان، تیکت پشتیبانی پنل) ارسال کنند.',
                    'درخواست باید تا حد امکان شامل شمارهٔ سفارش، تاریخ، توضیح مشکل و مستندات مرتبط باشد.',
                    'مالونا تلاش می‌کند حداکثر ظرف ۳ روز کاری، دریافت درخواست را تأیید و زمان یا مسیر پیگیری را اعلام کند.',
                    'در اختلاف‌های مربوط به کیفیت، اصالت یا تحویل کالا، فروشنده مسئول پاسخ‌گویی اولیه است.',
                    'در اختلاف‌های مربوط به پرداخت، کمیسیون، پنل، امنیت یا عملکرد نرم‌افزار، مالونا موضوع را بررسی می‌کند.',
                    'حق مراجعهٔ کاربران به مراجع قانونی و نظارتی صالح محفوظ است.',
                ],
            ],
            [
                'id' => 'changes', 'icon' => 'calendar', 'title' => '۱۶. تغییر قوانین',
                'items' => [
                    'مالونا ممکن است برای بهبود خدمات، تغییرات فنی یا رعایت قوانین، این مقررات را اصلاح کند.',
                    'نسخهٔ جدید همراه با تاریخ به‌روزرسانی در همین صفحه منتشر می‌شود. تغییرات مؤثر بر هزینه‌ها، کمیسیون، حقوق مالی یا تعهدات کاربران پیش از اجرا اطلاع‌رسانی می‌شود. ادامهٔ استفاده از خدمات پس از اعلام و فراهم شدن امکان مشاهدهٔ شرایط جدید، مطابق قوانین قابل اعمال بررسی خواهد شد.',
                ],
            ],
        ];
    @endphp

    <main class="flex-1">
        {{-- ═══════════════════ HERO BAND ═══════════════════ --}}
        <div class="border-b border-slate-200/70 bg-white dark:border-slate-800/80 dark:bg-slate-950">
            <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-12">
                <div class="mx-auto max-w-3xl text-center">
                    <span class="inline-flex items-center gap-2 rounded-full border border-primary-200 bg-primary-50 px-4 py-1.5 text-xs font-black text-primary-700 dark:border-primary-800 dark:bg-primary-950/50 dark:text-primary-300">
                        <x-icon name="file-text" class="size-3.5" />
                        مقررات رسمی پلتفرم
                    </span>
                    <h1 class="mt-4 text-2xl font-black tracking-tight sm:text-3xl">قوانین و مقررات {{ $ipAppName }}</h1>
                    <p class="mt-4 text-[13.5px] leading-7 text-slate-600 dark:text-slate-300">
                        مالونا بستری برای ساخت و مدیریت فروشگاه اینترنتی است؛ از پیج اینستاگرام تا فروشگاه کامل با پرداخت امن و تسویهٔ شفاف.
                        هدف این مقررات، ایجاد محیطی شفاف، امن و قابل اعتماد برای فروشندگان و خریداران است. استفاده از وب‌سایت، پنل فروشندگان، اپلیکیشن‌ها
                        و سایر خدمات مالونا به معنای مطالعه و پذیرش این شرایط است.
                    </p>
                    <p class="mt-5 inline-flex flex-wrap items-center justify-center gap-2 rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-bold text-slate-500 dark:bg-slate-900 dark:text-slate-400">
                        <x-icon name="calendar" class="size-3.5" />
                        آخرین به‌روزرسانی: <span class="text-slate-700 dark:text-slate-200">{{ $updatedJalali }}</span>
                    </p>
                </div>

                {{-- quick-jump cards — mirrors the footer's 5 legal links --}}
                <div class="mx-auto mt-8 grid max-w-4xl gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ([
                        ['href' => '#general', 'icon' => 'file-text', 'title' => 'شرایط استفاده', 'desc' => 'شرایط عمومی استفاده از سایت و خدمات'],
                        ['href' => '#sellers', 'icon' => 'store', 'title' => 'قوانین فروشندگان', 'desc' => 'تعهدات، اشتراک، کمیسیون و تسویه'],
                        ['href' => '#buyers', 'icon' => 'cart', 'title' => 'حقوق خریداران', 'desc' => 'سفارش، ارسال، مرجوعی و بازپرداخت'],
                        ['href' => '#privacy', 'icon' => 'lock', 'title' => 'حریم خصوصی', 'desc' => 'داده‌هایی که جمع‌آوری می‌کنیم و حفاظت'],
                        ['href' => '#prohibited', 'icon' => 'circle-slash', 'title' => 'کالاهای ممنوع', 'desc' => 'موارد غیرمجاز و نحوهٔ برخورد'],
                    ] as $qc)
                        <a href="{{ $qc['href'] }}" class="group flex items-start gap-3 rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-primary-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-primary-800">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary-600 transition group-hover:scale-105 dark:bg-primary-950/60 dark:text-primary-300">
                                <x-icon name="{{ $qc['icon'] }}" class="size-5" />
                            </span>
                            <span>
                                <span class="block text-sm font-black">{{ $qc['title'] }}</span>
                                <span class="mt-1 block text-[11.5px] leading-5 text-slate-500 dark:text-slate-400">{{ $qc['desc'] }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- ═══════════════════ BODY: TOC + SECTIONS ═══════════════════ --}}
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
            <div class="lg:grid lg:grid-cols-[250px_1fr] lg:gap-8">

                {{-- sticky TOC (desktop) --}}
                <aside class="hidden lg:block" aria-label="فهرست مطالب">
                    <nav class="sticky top-24 rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                        <p class="mb-3 flex items-center gap-2 text-xs font-black text-slate-400">
                            <x-icon name="list" class="size-4" />
                            فهرست مطالب
                        </p>
                        <ol class="space-y-1">
                            @foreach ($sections as $sec)
                                <li>
                                    <a href="#{{ $sec['id'] }}"
                                       class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-[12.5px] font-bold text-slate-600 transition hover:bg-primary-50 hover:text-primary-700 dark:text-slate-300 dark:hover:bg-primary-950/40 dark:hover:text-primary-300">
                                        <span class="text-[10px] font-black text-slate-300 dark:text-slate-600">{{ \App\Support\Fmt::toFa($loop->iteration) }}.</span>
                                        {{ \Illuminate\Support\Str::of($sec['title'])->after('. ') }}
                                    </a>
                                </li>
                            @endforeach
                            <li>
                                <a href="#contact" class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-[12.5px] font-bold text-slate-600 transition hover:bg-primary-50 hover:text-primary-700 dark:text-slate-300 dark:hover:bg-primary-950/40 dark:hover:text-primary-300">
                                    <span class="text-[10px] font-black text-slate-300 dark:text-slate-600">۱۷.</span>
                                    راه‌های ارتباط رسمی
                                </a>
                            </li>
                        </ol>
                    </nav>
                </aside>

                {{-- mobile TOC (no-JS details) --}}
                <details class="mb-6 rounded-2xl border border-slate-200 bg-white p-0 lg:hidden dark:border-slate-800 dark:bg-slate-900">
                    <summary class="flex cursor-pointer list-none items-center justify-between px-4 py-3.5 text-sm font-black [&::-webkit-details-marker]:hidden">
                        <span class="flex items-center gap-2">
                            <x-icon name="list" class="size-4 text-primary-600 dark:text-primary-300" />
                            فهرست مطالب
                        </span>
                        <x-icon name="chevron-down" class="size-4 text-slate-400" />
                    </summary>
                    <ol class="grid gap-1 border-t border-slate-100 p-3 sm:grid-cols-2 dark:border-slate-800">
                        @foreach ($sections as $sec)
                            <li>
                                <a href="#{{ $sec['id'] }}" class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-[12.5px] font-bold text-slate-600 transition hover:bg-primary-50 dark:text-slate-300 dark:hover:bg-primary-950/40">
                                    <span class="text-[10px] font-black text-slate-300 dark:text-slate-600">{{ \App\Support\Fmt::toFa($loop->iteration) }}.</span>
                                    {{ \Illuminate\Support\Str::of($sec['title'])->after('. ') }}
                                </a>
                            </li>
                        @endforeach
                        <li>
                            <a href="#contact" class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-[12.5px] font-bold text-slate-600 transition hover:bg-primary-50 dark:text-slate-300 dark:hover:bg-primary-950/40">
                                <span class="text-[10px] font-black text-slate-300 dark:text-slate-600">۱۷.</span>
                                راه‌های ارتباط رسمی
                            </a>
                        </li>
                    </ol>
                </details>

                {{-- the document --}}
                <article class="min-w-0 space-y-6">

                    @foreach ($sections as $sec)
                        <section id="{{ $sec['id'] }}" class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-5 sm:p-7 dark:border-slate-800 dark:bg-slate-900" aria-labelledby="h-{{ $sec['id'] }}">
                            <h2 id="h-{{ $sec['id'] }}" class="flex items-center gap-3 text-base font-black sm:text-lg">
                                <span class="grid size-9 shrink-0 place-items-center rounded-xl text-white shadow-md shadow-primary-600/20" style="background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D));">
                                    <x-icon name="{{ $sec['icon'] }}" class="size-4.5" />
                                </span>
                                {{ $sec['title'] }}
                            </h2>

                            @if (! empty($sec['lead']))
                                <p class="mt-4 text-[13px] font-bold leading-7 text-slate-500 dark:text-slate-400">{{ $sec['lead'] }}</p>
                            @endif

                            <ol class="mt-4 space-y-3">
                                @foreach ($sec['items'] as $item)
                                    @if (is_array($item))
                                    <li class="flex gap-3">
                                        <span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-md bg-slate-100 text-[11px] font-black text-slate-500 dark:bg-slate-800 dark:text-slate-400">{{ $faNums[$loop->index] }}</span>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-[13.5px] leading-7 text-slate-700 dark:text-slate-200">{!! $item['t'] !!}</p>
                                            @if (! empty($item['sub']))
                                                <ul class="mt-2 space-y-1.5 border-r-2 border-slate-100 pr-3 dark:border-slate-800">
                                                    @foreach ($item['sub'] as $sub)
                                                        <li class="relative pr-4 text-[13px] leading-7 text-slate-600 dark:text-slate-300">
                                                            <span class="absolute right-0 top-3 size-1.5 rounded-full bg-primary-400"></span>
                                                            {{ $sub }}
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </div>
                                    </li>
                                    @else
                                    <li class="flex gap-3">
                                        <span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-md bg-slate-100 text-[11px] font-black text-slate-500 dark:bg-slate-800 dark:text-slate-400">{{ $faNums[$loop->index] }}</span>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-[13.5px] leading-7 text-slate-700 dark:text-slate-200">{!! $item !!}</p>
                                        </div>
                                    </li>
                                    @endif
                                @endforeach
                            </ol>
                        </section>
                    @endforeach

                    {{-- ۱۷. راه‌های ارتباط رسمی — semi-manual: live footer settings + owner placeholders --}}
                    <section id="contact" class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-5 sm:p-7 dark:border-slate-800 dark:bg-slate-900" aria-labelledby="h-contact">
                        <h2 id="h-contact" class="flex items-center gap-3 text-base font-black sm:text-lg">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xl text-white shadow-md shadow-primary-600/20" style="background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D));">
                                <x-icon name="mail" class="size-4.5" />
                            </span>
                            ۱۷. راه‌های ارتباط رسمی
                        </h2>

                        <dl class="mt-5 grid gap-2.5 sm:grid-cols-2">
                            <div class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3 dark:bg-slate-800/60">
                                <x-icon name="globe" class="size-4 shrink-0 text-primary-600 dark:text-primary-300" />
                                <div class="min-w-0">
                                    <dt class="text-[11px] font-bold text-slate-400">وب‌سایت</dt>
                                    <dd class="truncate text-[13px] font-bold" dir="ltr">https://mallona.ir</dd>
                                </div>
                            </div>
                            @if (trim($contactEmail) !== '')
                                <div class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3 dark:bg-slate-800/60">
                                    <x-icon name="mail" class="size-4 shrink-0 text-primary-600 dark:text-primary-300" />
                                    <div class="min-w-0">
                                        <dt class="text-[11px] font-bold text-slate-400">ایمیل پشتیبانی</dt>
                                        <dd class="truncate text-[13px] font-bold" dir="ltr"><a href="mailto:{{ $contactEmail }}" class="hover:text-primary-600">{{ $contactEmail }}</a></dd>
                                    </div>
                                </div>
                            @endif
                            @if (trim($contactPhone) !== '')
                                <div class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3 dark:bg-slate-800/60">
                                    <x-icon name="phone" class="size-4 shrink-0 text-primary-600 dark:text-primary-300" />
                                    <div class="min-w-0">
                                        <dt class="text-[11px] font-bold text-slate-400">شماره تماس</dt>
                                        <dd class="truncate text-[13px] font-bold" dir="ltr"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $contactPhone) }}" class="hover:text-primary-600">{{ $contactPhone }}</a></dd>
                                    </div>
                                </div>
                            @endif
                            @if (trim($contactInstagram) !== '')
                                <div class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3 dark:bg-slate-800/60">
                                    <x-icon name="instagram" class="size-4 shrink-0 text-primary-600 dark:text-primary-300" />
                                    <div class="min-w-0">
                                        <dt class="text-[11px] font-bold text-slate-400">اینستاگرام</dt>
                                        <dd class="truncate text-[13px] font-bold" dir="ltr"><a href="{{ $contactInstagram }}" target="_blank" rel="noopener noreferrer" class="hover:text-primary-600">{{ preg_replace('#^https?://(www\.)?#', '', $contactInstagram) }}</a></dd>
                                    </div>
                                </div>
                            @endif
                        </dl>

                        {{-- owner-only fields — intentionally marked placeholders --}}
                        <div class="mt-4 rounded-xl border border-amber-300/70 bg-amber-50 p-4 dark:border-amber-800/60 dark:bg-amber-950/30">
                            <p class="flex items-center gap-2 text-[12px] font-black text-amber-700 dark:text-amber-300">
                                <x-icon name="alert" class="size-4" />
                                موارد زیر پیش از انتشار نهایی باید توسط مالک تکمیل شود:
                            </p>
                            <ul class="mt-3 space-y-2 text-[13px] font-bold leading-6 text-amber-800 dark:text-amber-200/90">
                                <li class="flex items-center justify-between gap-3 rounded-lg bg-white/60 px-3 py-2 dark:bg-black/20">
                                    <span>نام مالک یا شرکت بهره‌بردار</span>
                                    <span class="text-[11px] font-medium text-amber-600 dark:text-amber-400">در انتظار تکمیل</span>
                                </li>
                                <li class="flex items-center justify-between gap-3 rounded-lg bg-white/60 px-3 py-2 dark:bg-black/20">
                                    <span>شناسهٔ ملی / شمارهٔ ثبت</span>
                                    <span class="text-[11px] font-medium text-amber-600 dark:text-amber-400">در انتظار تکمیل</span>
                                </li>
                                <li class="flex items-center justify-between gap-3 rounded-lg bg-white/60 px-3 py-2 dark:bg-black/20">
                                    <span>نشانی کامل و معتبر</span>
                                    <span class="text-[11px] font-medium text-amber-600 dark:text-amber-400">در انتظار تکمیل</span>
                                </li>
                            </ul>
                        </div>

                        <p class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4 text-[13px] font-bold leading-7 text-slate-600 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300">
                            با ثبت‌نام و استفاده از خدمات مالونا، کاربر تأیید می‌کند که امکان مطالعهٔ این مقررات را داشته و شرایط مربوط به نوع استفادهٔ خود را پذیرفته است.
                        </p>
                    </section>
                </article>
            </div>
        </div>
    </main>

    {{-- ═══════════════════ FOOTER (shared with landing) ═══════════════════ --}}
    @include('landing.sections.footer', ['c' => \App\Support\LandingContent::section('footer'), 'ipAppName' => $ipAppName])

</body>
</html>
