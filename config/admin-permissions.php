<?php

/*
|--------------------------------------------------------------------------
| Admin permission registry
|--------------------------------------------------------------------------
|
| Every admin PANEL PAGE is a permission. The permission slug is exactly
| the route name of the page, so the enforcement middleware can resolve
| the required permission straight from the matched route.
|
| When you add a new admin page: register its route name here too — the
| middleware FAILS CLOSED, meaning an unregistered admin route is only
| reachable by super admins.
|
| NOTE: Developer pages (admin.developer.*) are deliberately NOT
| registered here — they are exclusive to the super admin (سازنده) and
| can never be granted through roles.
|
*/

return [

    'groups' => [

        'overview' => [
            'label' => 'نمای کلی',
            'permissions' => [
                'admin.dashboard' => 'داشبورد',
                'admin.growth' => 'رشد و قیف جذب فروشنده (قیف + نگهداشت)',
                'admin.activity' => 'فعالیت‌های اخیر (گزارش کامل رویدادها)',
                'admin.notifications' => 'نوتیفیکیشن‌ها',
                'admin.notifications.subscribe' => 'ثبت دستگاه پوش نوتیفیکیشن',
                'admin.notifications.unsubscribe' => 'حذف دستگاه پوش نوتیفیکیشن',
                'admin.profile' => 'پروفایل مدیر (ویرایش اطلاعات و رمز عبور)',
            ],
        ],

        'catalog' => [
            'label' => 'مدیریت فروشگاه و سفارش‌ها',
            'permissions' => [
                'admin.orders' => 'سفارش‌ها',
                'admin.orders.show' => 'جزئیات سفارش',
                'admin.shops' => 'فروشگاه‌ها',
                'admin.categories' => 'دسته‌بندی‌های سراسری (درخت دسته‌ها)',
                'admin.products' => 'محصولات',
                'admin.catalog' => 'کاتالوگ مشترک (گروه‌های محصول تکراری — ادغام/جداسازی گروه‌ها و کنترل تنوع فروشندگان)',
                'admin.discounts' => 'کدهای تخفیف',
                'admin.stories' => 'استوری‌ها (تأیید و مدیریت استوری فروشگاه‌ها)',
                'admin.banners' => 'بنرها و اسلایدر صفحهٔ اصلی',
                'admin.slider' => 'اسلایدر هیرو صفحهٔ اصلی (مدیریت اسلایدها)',
                'admin.income' => 'درآمد و کمیسیون‌ها',
                'admin.payment.logs' => 'تراکنش‌های بانکی (رخدادهای پرداخت)',
                'admin.bnpl.settlements' => 'تسویه اقساطی (دیجی‌پی/اسنپ‌پی/ترب‌پی — واریز ماهانه به کیف پول فروشندگان)',
                'admin.bnpl.settings' => 'تنظیمات پرداخت اقساطی (فعال‌سازی درگاه‌ها، تعداد اقساط، دورهٔ تسویهٔ هر ۱/۲/۳ ماه، روزِ واریز، حالت خودکار/دستی و پنجرهٔ مبلغ)',
                'admin.plans' => 'پلن‌های اشتراک (ساخت و مدیریت پلن‌های فروش)',
                'admin.bump.plans' => 'طرح‌های نردبان (بسته‌های مدت+قیمت نمایش در صدر صفحهٔ اول)',
                'admin.subscriptions' => 'اشتراک فروشندگان (اعطای، تمدید، لغو)',
                'admin.finance' => 'گزارش مالی',
                'admin.settlements' => 'تسویه‌ها',
                'admin.withdrawals' => 'مدیریت برداشت‌ها',
                'admin.locations' => 'استان‌ها و شهرها',
            ],
        ],

        'users' => [
            'label' => 'کاربران',
            'permissions' => [
                'admin.users.sellers' => 'فروشندگان',
                'admin.users.customers' => 'مشتریان',
            ],
        ],

        // v0.56.0 — public content: the /terms legal document and the FAQ
        // rows are DB-driven and editable from dedicated panel pages.
        // v0.57.0 — the /features catalog joined (groups + items CRUD).
        'content' => [
            'label' => 'محتوای عمومی سایت',
            'permissions' => [
                'admin.terms' => 'مدیریت قوانین و مقررات (ویرایش هر بخش صفحهٔ /terms + اطلاعات مالک)',
                'admin.faqs' => 'مدیریت سوالات متداول (اضافه/ویرایش/حذف/جابه‌جایی + نمایش در صفحهٔ اصلی)',
                'admin.features' => 'مدیریت صفحهٔ امکانات (گروه‌ها و امکان‌های صفحهٔ /features + وضعیت نمایش)',
            ],
        ],

        'support' => [
            'label' => 'پشتیبانی',
            'permissions' => [
                'admin.tickets' => 'تیکت پشتیبانی (لیست تیکت‌ها)',
                'admin.tickets.show' => 'جزئیات و پاسخ تیکت',
            ],
        ],

        'system' => [
            'label' => 'سیستم',
            'permissions' => [
                'admin.backups' => 'پشتیبان‌گیری (صفحهٔ مدیریت پشتیبان‌ها — دانلود/آپلود/بازگردانی فقط سازنده)',
                // SECURITY: admin.backups.download / admin.backups.upload are
                // deliberately NOT registered — a full-DB restore zip is the
                // same trust level as the developer pages (a crafted DB would
                // grant a super-admin row → total takeover). They stay
                // super-admin ONLY via the fail-closed middleware.
            ],
        ],

        // The settings HUB is one sidebar page; each section inside it is
        // its own permission so roles can grant only some sections.
        'settings' => [
            'label' => 'تنظیمات سیستم',
            'permissions' => [
                'admin.settings' => 'مرکز تنظیمات (دسترسی به صفحه تنظیمات)',
                'admin.settings.general' => 'تنظیمات عمومی (عنوان، لوگو، فاوآیکون)',
                'admin.settings.landing' => 'صفحهٔ اصلی (متن‌ها، ترتیب و نمایش بخش‌های لندینگ)',
                'admin.settings.appearance' => 'ظاهر و رنگ‌بندی',
                'admin.settings.sms' => 'پیامک و پرووایدر',
                'admin.settings.sms.templates' => 'قالب‌های پیامک',
                'admin.settings.bale' => 'ربات بله (کلید فعال، توکن API و پیام‌های بله)',
                'admin.settings.payment' => 'درگاه پرداخت',
                'admin.settings.shops' => 'تنظیمات فروشگاه‌ها (تایید خودکار، کمیسیون)',
                'admin.settings.stories' => 'تنظیمات استوری (سقف استوری فعال، حالت تایید)',
                'admin.settings.notifications' => 'نوتیفیکیشن‌ها (پوش و رویدادها)',
                'admin.settings.seo' => 'تنظیمات سئو (متای صفحات، تأیید مالکیت، آنالیتیکس، خزنده‌های AI، سایت‌مپ)',
                'admin.settings.verifications' => 'مجوزها (نمادهای اعتماد تصویری و کدهای تأیید HTML)',
                'admin.settings.backups' => 'پشتیبان‌گیری خودکار + ایمیل و SMTP',
            ],
        ],

        'market' => [
            'label' => 'بازار پکیج‌ها',
            'permissions' => [
                'admin.packages' => 'بازار پکیج‌ها (فهرست، خرید و نصب پکیج‌ها از سرور مرکزی)',
                'admin.packages.installed' => 'پکیج‌های نصب‌شده (فعال/غیرفعال‌سازی، آپدیت، حذف، تاریخچهٔ نصب)',
            ],
        ],

        'managers' => [
            'label' => 'مدیران و نقش‌ها',
            'permissions' => [
                'admin.admins' => 'لیست مدیران',
                'admin.access.roles' => 'نقش‌ها و دسترسی‌ها',
            ],
        ],
    ],
];
