<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Landing page (») content + layout registry.
 *
 * EVERY visible piece of the intro page (هدر → بخش‌ها → فوتر) now comes
 * from here instead of being hardcoded in the blade, so the admin can
 * edit texts/lists AND reorder / hide whole sections from the settings
 * panel (تنظیمات ← صفحهٔ اصلی).
 *
 * Storage (all JSON, via the cached Setting model — group «landing»):
 *   landing.layout                  => ['order' => [key,…], 'enabled' => [key => bool]]
 *   landing.content.{section}       => one merged-over-defaults content array
 *
 * Merge rule: stored values REPLACE the matching top-level keys of the
 * defaults (lists are replaced wholesale, never concatenated) so removing
 * an item in the panel really removes it on the page.
 */
class LandingContent
{
    /** Cache-busting key used by tests/CI only. */
    public const CACHE_GROUP = 'landing';

    /**
     * Section registry — the movable main-page sections in their DEFAULT
     * order. «footer» is deliberately NOT here: it is always the last
     * element of the page (sticky-footer contract) but fully editable.
     *
     * anchor  => optional in-page anchor; anchor sections surface in the
     *            header/footer navigation (auto-hidden when disabled).
     */
    public static function sections(): array
    {
        return [
            'hero' => [
                'label' => 'هدر و معرفی (Hero)',
                'icon' => 'sparkles',
                'description' => 'بج، تیتر، توضیح، دکمه‌ها و تیک‌های اعتماد',
            ],
            'categories' => [
                'label' => 'دسته‌بندی فروشگاه‌ها',
                'icon' => 'layout-grid',
                'description' => 'کارت‌های نمونهٔ فروشگاه با تصویر و دکمهٔ ورود',
            ],
            'stats' => [
                'label' => 'نوار آمار',
                'icon' => 'chart',
                'description' => 'عدد + برچسب (درگاه‌ها، اپ‌ها و …)',
                'default_enabled' => false,
            ],
            'infra' => [
                'label' => 'زیرساخت‌های متصل (مارکی)',
                'icon' => 'zap',
                'description' => 'نوار متحرک درگاه‌ها و سرویس‌ها',
                'default_enabled' => false,
            ],
            'features' => [
                'label' => 'امکانات',
                'icon' => 'layout-grid',
                'description' => 'کارت‌های چرا + فهرست جزئیات',
                'anchor' => 'features',
            ],
            'panels' => [
                'label' => 'پنل‌ها',
                'icon' => 'layers',
                'description' => 'کارت‌های مدیریت / فروشنده / مشتری',
                'anchor' => 'panels',
                'default_enabled' => false,
            ],
            'how' => [
                'label' => 'شروع فروش (۴ قدم)',
                'icon' => 'rocket',
                'description' => 'گام‌های راه‌اندازی فروشگاه',
                'anchor' => 'how',
            ],
            'calculator' => [
                'label' => 'حسابگر هزینهٔ مدیریت فروش',
                'icon' => 'chart',
                'description' => 'ابزار تعاملی: سفارش‌ها و ساعت مدیریت را بده، صرفه‌جویی را ببین (ابزار جذب از گوگل)',
                'anchor' => 'calculator',
            ],
            'faq' => [
                'label' => 'پرسش‌های پرتکرار',
                'icon' => 'info',
                'description' => 'سوال و جواب‌های آکاردئونی',
                'anchor' => 'faq',
            ],
            'testimonials' => [
                'label' => 'نظرات فروشندگان',
                'icon' => 'star',
                'description' => 'کارت‌های تجربهٔ واقعی فروشندگان با ستاره',
            ],
            'cta' => [
                'label' => 'کارت دعوت پایانی (CTA)',
                'icon' => 'flame',
                'description' => 'کارت گرادیانی آخر صفحه',
            ],
        ];
    }

    /** Ordered + filtered section keys for rendering. */
    public static function orderedEnabled(): array
    {
        $layout = self::layout();
        $defaults = array_keys(self::sections());

        $order = array_values(array_filter(
            $layout['order'],
            fn ($key) => in_array($key, $defaults, true),
        ));

        // Sections registered later (e.g. after an update) append at the end.
        foreach ($defaults as $key) {
            if (! in_array($key, $order, true)) {
                $order[] = $key;
            }
        }

        return array_values(array_filter(
            $order,
            fn ($key) => ($layout['enabled'][$key] ?? true) === true,
        ));
    }

    /** Current layout (order + enabled map) with defaults applied. */
    public static function layout(): array
    {
        $stored = Setting::get('landing.layout');

        $defaults = array_keys(self::sections());

        // v0.51.0 — sections registered with default_enabled=false only show
        // up when the admin explicitly enables them (mockup-driven landing:
        // stats/infra/panels are OFF by default, admin can switch them on).
        $defaultEnabled = [];
        foreach (self::sections() as $key => $meta) {
            $defaultEnabled[$key] = $meta['default_enabled'] ?? true;
        }

        $order = [];
        $enabled = [];

        if (is_array($stored)) {
            $order = is_array($stored['order'] ?? null)
                ? array_values(array_filter($stored['order'], fn ($key) => in_array($key, $defaults, true)))
                : [];
            $enabled = is_array($stored['enabled'] ?? null) ? $stored['enabled'] : [];
        }

        // Sections registered later (e.g. after an update) append at the end.
        foreach ($defaults as $key) {
            if (! in_array($key, $order, true)) {
                $order[] = $key;
            }
        }

        // Default every section to its registry default unless explicitly set.
        $enabledMap = [];
        foreach ($defaults as $key) {
            $enabledMap[$key] = ($enabled[$key] ?? $defaultEnabled[$key]) === true;
        }

        return ['order' => $order, 'enabled' => $enabledMap];
    }

    /**
     * Content of one section: stored JSON merged over the defaults
     * (top-level replace — lists replaced wholesale).
     */
    public static function section(string $key): array
    {
        $defaults = self::defaults()[$key] ?? [];
        $stored = Setting::get("landing.content.{$key}");

        if (! is_array($stored)) {
            return $defaults;
        }

        return self::merge($defaults, $stored);
    }

    /** Header/footer navigation links derived from the anchor sections. */
    public static function navLinks(): array
    {
        $links = [];

        foreach (self::orderedEnabled() as $key) {
            $meta = self::sections()[$key];

            if (! empty($meta['anchor'])) {
                $links[] = ['href' => '#'.$meta['anchor'], 'label' => $meta['label']];
            }
        }

        return $links;
    }

    /**
     * Header navigation links of the landing page.
     *
     * mode «custom» (stored under landing.content.header) wins only when
     * at least one row carries BOTH a label and an href — rows are
     * trimmed, fully/mostly empty ones dropped, the list re-indexed.
     * Every other case (mode «auto», empty or unusable custom list)
     * falls back to the anchor-derived navLinks() so the header never
     * ends up empty by accident.
     */
    public static function headerLinks(): array
    {
        $header = self::section('header');

        if (($header['mode'] ?? 'auto') !== 'custom' || empty($header['links'])) {
            return self::navLinks();
        }

        $links = [];

        foreach ($header['links'] as $link) {
            $label = trim((string) ($link['label'] ?? ''));
            $href = trim((string) ($link['href'] ?? ''));

            if ($label !== '' && $href !== '') {
                $links[] = ['label' => $label, 'href' => $href];
            }
        }

        return $links === [] ? self::navLinks() : array_values($links);
    }

    /** Deep merge: scalar + list keys replaced, nested maps merged. */
    private static function merge(array $defaults, array $stored): array
    {
        foreach ($stored as $key => $value) {
            if (is_array($value) && is_array($defaults[$key] ?? null)
                && ! array_is_list($value) && ! array_is_list($defaults[$key])) {
                $defaults[$key] = self::merge($defaults[$key], $value);
            } else {
                $defaults[$key] = $value;
            }
        }

        return $defaults;
    }

    /**
     * Current Jalali year in Persian digits — used by the footer
     * copyright line placeholder «{year}».
     */
    public static function jYear(): string
    {
        $gy = (int) date('Y');
        $gm = (int) date('n');
        $gd = (int) date('j');

        $gDaysInMonths = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $jy = 0;
        if ($gy > 1600) {
            $jy = 979;
            $gy -= 1600;
        } else {
            $gy -= 621;
        }

        $gy2 = $gm > 2 ? $gy + 1 : $gy;
        $days = 365 * $gy
            + intdiv($gy2 + 3, 4)
            - intdiv($gy2 + 99, 100)
            + intdiv($gy2 + 399, 400)
            - 80 + $gd + $gDaysInMonths[$gm - 1];

        $jy += 33 * intdiv($days, 12053);
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;

        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }

        return strtr((string) $jy, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
    }

    /**
     * Default content — mirrors the previous hardcoded landing page
     * EXACTLY, so a fresh install renders pixel-identical.
     */
    public static function defaults(): array
    {
        return [
            // «header» is not a rendered section — it only feeds the nav
            // via headerLinks() (auto from anchor sections, or this list).
            'header' => [
                'mode' => 'auto',
                'links' => [],
            ],

            'hero' => [
                'badge' => 'همراه همیشگی کسب‌وکارهای آنلاین',
                'title_pre' => 'پیچت رو به یک',
                'title_highlight' => 'فروشگاه حرفه‌ای',
                'title_post' => 'تبدیل کن!',
                'lead' => 'فروش بیشتر، مدیریت آسان‌تر، تجربه‌ای بهتر؛ فروشگاهت رو بساز، لینکش رو توی بیو بذار و فقط به فروش فکر کن.',
                // «ساخت فروشگاه» must land DIRECTLY on the register tab of
                // the seller auth page (v0.52.0) — plain /seller would bounce
                // guests off the panel.auth middleware to the LOGIN tab.
                'cta1_label' => 'ساخت فروشگاه رایگان',
                'cta1_href' => '/seller/login?mode=register',
                'cta2_label' => 'مشاهده فروشگاه‌ها',
                'cta2_href' => '/shop',
                'ticks' => [
                    'امنیت بالا',
                    'مدیریت با گوشی',
                    'شروع رایگان',
                ],
                'chip1_title' => 'پرداخت موفق',
                'chip1_sub' => '۲ دقیقه پیش',
                'chip2_title' => 'سفارش جدید ثبت شد',
                'chip2_sub' => 'همین حالا',
                'chip3_title' => 'قابل نصب روی گوشی',
            ],

            'categories' => [
                'title' => 'به ما اعتماد کردند فروشندگان',
                'lead' => 'از دکوری و پوشاک تا آرایشی و کالای دیجیتال — هر فروشگاهی جای خودش رو اینجا داره.',
                'items' => [
                    ['img' => '/images/landing/category-decor.jpg', 'title' => 'فروشگاه دکوری', 'href' => '/shop'],
                    ['img' => '/images/landing/category-fashion.jpg', 'title' => 'فروشگاه پوشاک', 'href' => '/shop'],
                    ['img' => '/images/landing/category-beauty.jpg', 'title' => 'فروشگاه لوازم آرایشی', 'href' => '/shop'],
                    ['img' => '/images/landing/category-digital.jpg', 'title' => 'فروشگاه دیجیتال', 'href' => '/shop'],
                ],
            ],

            'stats' => [
                'items' => [
                    ['n' => '۵', 'l' => 'درگاه پرداخت ایرانی'],
                    ['n' => '۵', 'l' => 'پیامک‌رسان آماده اتصال'],
                    ['n' => '۱۱', 'l' => 'پالت رنگی قابل انتخاب'],
                    ['n' => '۲', 'l' => 'اپ مستقل قابل نصب'],
                ],
            ],

            'infra' => [
                'title' => 'زیرساخت‌های آماده اتصال — از پنل مدیریت، در چند دقیقه',
                'speed' => 32,
                'items' => [
                    'زرین‌پال', 'زیبال', 'سداد (ملی)', 'به‌پرداخت (ملت)', 'پارسیان و ۸ درگاه دیگر',
                    'کاوه‌نگار', 'فراز اس‌ام‌اس', 'ملی‌پیامک', 'پست پیشتاز', 'تیپاکس',
                    'پرداخت امن', 'نصب PWA', 'اعلان پوش',
                ],
            ],

            'features' => [
                'eyebrow' => 'چرا ما؟',
                'title' => 'چرا Mallona؟',
                'lead' => 'چون همهٔ آنچه برای فروش آنلاین مطمئن و کامل نیاز داری، همین‌جاست.',
                'cards' => [
                    ['icon' => 'store', 'title' => 'فروشگاه اختصاصی', 'desc' => 'با آدرس دلخواه و لینک مخصوص بیو اینستاگرامت'],
                    ['icon' => 'package', 'title' => 'مدیریت آسان', 'desc' => 'مدیریت محصولات و سفارش‌ها از گوشی، بدون پیچیدگی'],
                    ['icon' => 'rocket', 'title' => 'رشد کسب‌وکار', 'desc' => 'در کمترین زمان فروشت را چند برابر کن', 'featured' => true],
                    ['icon' => 'shield-check', 'title' => 'پرداخت امن', 'desc' => 'درگاه‌های معتبر ایرانی و تسویه سریع به کارت خودت'],
                    ['icon' => 'headset', 'title' => 'پشتیبانی حرفه‌ای', 'desc' => 'تیم پاسخگو کنارت است — از ثبت‌نام تا اولین فروش'],
                ],
                'small_title' => 'و جزئیاتی که تجربه را کامل می‌کنند',
                'small' => [
                    ['icon' => 'megaphone', 't' => 'پیامک چندپروایدره'],
                    ['icon' => 'bell', 't' => 'اعلان پوش روی گوشی'],
                    ['icon' => 'wallet', 't' => 'کیف پول و تسویهٔ شفاف'],
                    ['icon' => 'chart', 't' => 'گزارش فروش و بازدید'],
                    ['icon' => 'filter', 't' => 'دسته‌بندی، ویژگی و فیلتر'],
                    ['icon' => 'heart', 't' => 'علاقه‌مندی و سبد خرید'],
                    ['icon' => 'smartphone', 't' => 'دو اپ مستقل نصب‌شدنی'],
                    ['icon' => 'image-plus', 't' => 'آپلود چندتصویری محصول'],
                    ['icon' => 'truck', 't' => 'ارسال پیشتاز و تیپاکس'],
                    ['icon' => 'tag', 't' => 'کد تخفیف و جشنوارهٔ فروش'],
                    ['icon' => 'lock', 't' => 'امنیت و نقش‌های دسترسی'],
                    ['icon' => 'database', 't' => 'پشتیبان‌گیری از دیتابیس'],
                ],
            ],

            // v0.51.0 — the panels section stays OFF by default (mockup-driven
            // landing) but its editable content is still here so the admin
            // editor never reads missing keys; toggling it ON re-shows it.
            'panels' => [
                'eyebrow' => 'سه پنل',
                'title' => 'یک اکوسیستم کامل برای همه',
                'lead' => 'هر پنل برای کاربر خودش طراحی شده و با نشست کاملاً مستقل کار می‌کند.',
                'cards' => [
                    [
                        'icon' => 'shield',
                        'title' => 'پنل مدیریت',
                        'badge' => '',
                        'link_label' => 'ورود مدیر',
                        'link_href' => '/admin',
                        'items' => [
                            'داشبورد آماری و مدیریت کاربران',
                            'تنظیم پیامک، درگاه و رنگ‌بندی',
                            'تسویه‌ها، پشتیبان‌گیری و دسترسی‌ها',
                        ],
                    ],
                    [
                        'icon' => 'bag',
                        'title' => 'اپ فروشنده',
                        'badge' => 'محبوب‌ترین',
                        'link_label' => 'ورود فروشنده',
                        'link_href' => '/seller',
                        'items' => [
                            'محصول، دسته‌بندی و ویژگی از گوشی',
                            'سفارش‌ها، کیف پول و کارت بانکی',
                            'گزارش فروش و بازدید محصولات',
                        ],
                    ],
                    [
                        'icon' => 'cart',
                        'title' => 'اپ مشتری',
                        'badge' => '',
                        'link_label' => 'ورود مشتری',
                        'link_href' => '/shop',
                        'items' => [
                            'خرید مهمان، بدون ثبت‌نام اجباری',
                            'انتخاب روز تحویل و پرداخت امن',
                            'پیگیری سفارش تا لحظه تحویل',
                        ],
                    ],
                ],
            ],

            'how' => [
                'eyebrow' => 'شروع فروش',
                'title' => 'شروع کار فقط در ۴ قدم ساده!',
                'lead' => 'ساده، سریع و بدون دردسر!',
                'steps' => [
                    ['icon' => 'user', 'title' => 'ثبت‌نام فروشنده', 'desc' => 'با شماره موبایل و شناسه اینستاگرام'],
                    ['icon' => 'store', 'title' => 'ساخت فروشگاه', 'desc' => 'و افزودن محصولات با چند عکس از گوشی'],
                    ['icon' => 'external-link', 'title' => 'قرار دادن لینک فروشگاه', 'desc' => 'در بایو اینستاگرامت'],
                    ['icon' => 'coins', 'title' => 'مدیریت سفارش‌ها', 'desc' => 'و درآمدها از پنل فروشنده'],
                ],
            ],

            'calculator' => [
                'badge' => 'حسابگر هوشمند',
                'title' => 'مدیریت فروش اینستاگرامی، چند وقت و هزینه از شما می‌گیرد؟',
                'lead' => 'تعداد سفارش‌های ماهانه و زمانی که برای هر سفارش صرف می‌کنید را وارد کنید — ببینید مدیریت دستی چقدر از وقت و درآمدتان را می‌خورد و با Mallona چقدر صرفه‌جویی می‌کنید.',
                'orders_label' => 'تعداد سفارش در ماه',
                'minutes_label' => 'دقیقهٔ مدیریت برای هر سفارش (ثبت، بسته‌بندی، پاسخ‌گویی)',
                'hourly_label' => 'ارزش هر ساعت وقت شما (تومان)',
                'orders_default' => '100',
                'minutes_default' => '20',
                'hourly_default' => '120000',
                'hours_label' => 'ساعت مدیریت در ماه',
                'cost_label' => 'هزینهٔ زمانی مدیریت',
                'plan_label' => 'اشتراک Mallona (پلن پایه)',
                'save_label' => 'صرفه‌جویی شما با Mallona',
                'note' => 'محاسبهٔ تقریبی بر اساس میانگین کار فروشندگان اینستاگرامی؛ اشتراک بر پایهٔ ارزان‌ترین پلن فعال است.',
                'cta1_label' => 'ساخت فروشگاه رایگان',
                'cta1_href' => '/seller/login?mode=register',
                'cta2_label' => 'مشاهدهٔ پلن‌ها',
                'cta2_href' => '/shop',
            ],

            'faq' => [
                'eyebrow' => 'پرسش‌های پرتکرار',
                'title' => 'سوالات پرتکرار',
                'items' => [
                    ['q' => 'برای شروع فروش به دانش فنی نیاز دارم؟', 'a' => 'نه. همه‌چیز از پنل گوشی انجام می‌شود: ساخت فروشگاه، افزودن محصول با عکس، تعیین قیمت و موجودی. هیچ نصب یا کدنویسی‌ای در کار نیست.'],
                    ['q' => 'هزینهٔ شروع و استفاده چقدر است؟', 'a' => 'ساخت فروشگاه و شروع کار رایگان است؛ در صورت فعال بودن طرح‌های خوش‌آمدگویی مالونا (دورهٔ معرفی یا آزمایشی)، پلن رایگان به‌صورت خودکار برای فروشگاه شما فعال می‌شود. برای ادامهٔ کار، پلن‌های اشتراک ماهانه تا سالانه در صفحهٔ «اشتراک و ارتقا» با قیمت و شرایط شفاف ارائه می‌شوند و کمیسیون فروش موفق هم مطابق نرخ اعلام‌شده در پنل محاسبه می‌شود.'],
                    ['q' => 'پول فروش‌ها چطور به دستم می‌رسد؟', 'a' => 'با تسهیم مستقیم، بلافاصله بعد از پرداخت مشتری، سهم شما مستقیم به حسابی که در پنل فروشنده ثبت کرده‌اید واریز می‌شود و جزئیات هر سفارش در پنل ثبت می‌ماند. در مسیر کیف پولی هم می‌توانید با درخواست برداشت، وجه را به کارت بانکی خودتان منتقل کنید.'],
                    ['q' => 'چطور مشتری از اینستاگرام به فروشگاهم می‌آید؟', 'a' => 'لینک فروشگاه را در بیو اینستاگرامت می‌گذاری؛ هر پست و استوری که می‌گذاری، مشتری را با یک لمس به فروشگاه کاملِ تو می‌برد — نه دایرکت، نه پاسخ به کامنت.'],
                    ['q' => 'اپ‌ها چطور روی گوشی نصب می‌شوند؟', 'a' => 'اپ فروشنده و اپ مشتری هر دو از مرورگر و بدون استور نصب می‌شوند (PWA) و مثل اپ بومی روی صفحهٔ گوشی می‌نشینند؛ با اعلان پوش برای سفارش‌های جدید.'],
                    ['q' => 'مشتری بدون ثبت‌نام می‌تواند خرید کند؟', 'a' => 'بله؛ مرور محصولات، سبد خرید و حتی ادامه تا پیش از پرداخت برای مهمان باز است. فقط برای ثبت نهایی سفارش، شماره موبایل برای پیگیری سفارش گرفته می‌شود.'],
                ],
            ],

            'testimonials' => [
                'title' => 'نظرات فروشندگان',
                'lead' => 'فروشندگانی که با مالونا فروش‌هایشان را متحول کردند',
                'items' => [
                    ['name' => 'سارا محمدی', 'shop' => 'فروشنده لوازم آرایشی', 'text' => 'با Mallona فروشگاهم رو راه انداختم و الان فروشم خیلی بهتر شده! مدیریت از گوشی فوق‌العاده راحته.'],
                    ['name' => 'امیر رضایی', 'shop' => 'فروشنده کالای دیجیتال', 'text' => 'لینک فروشگاه رو گذاشتم توی بیو و همون روز اول سفارش داشتم؛ پرداخت و تسویه هم همه‌چیزش ساده و شفافه.'],
                    ['name' => 'نگین احمدی', 'shop' => 'فروشگاه دکوری', 'text' => 'مدیریت سفارش‌ها از گوشی عالیه؛ دیگه وقت‌م سر پنل‌های شلوغ تلف نمی‌شه و فقط روی محصولاتم تمرکز می‌کنم.'],
                ],
            ],

            'cta' => [
                'badge' => 'همین حالا شروع کن',
                'title' => 'آماده‌ای فروشگاهت رو به سطح بعدی ببری؟',
                'lead' => 'فروشگاهت را بساز، اولین محصول را منتشر کن و لینک را در بیو بگذار — بقیه‌اش با ما.',
                'btn1_label' => 'همین حالا شروع کن',
                'btn1_href' => '/seller/login?mode=register',
                'btn2_label' => 'دیدن فروشگاه',
                'btn2_href' => '/shop',
            ],

            'footer' => [
                'about' => 'فروشگاه آنلاین، حرفه‌ای و آسان؛ از پیج اینستاگرام تا فروشگاه کامل با اپ فروشنده و مشتری، پرداخت امن و تسویهٔ شفاف.',
                'groups' => [
                    [
                        'title' => 'لینک‌های مفید',
                        'links' => [
                            ['label' => 'امکانات', 'href' => '#features'],
                            ['label' => 'شروع فروش', 'href' => '#how'],
                            ['label' => 'پرسش‌های پرتکرار', 'href' => '#faq'],
                            ['label' => 'ساخت فروشگاه رایگان', 'href' => '/seller/login?mode=register'],
                        ],
                    ],
                    [
                        'title' => 'پنل‌ها',
                        'links' => [
                            ['label' => 'اپ فروشنده', 'href' => '/seller'],
                            ['label' => 'اپ مشتری', 'href' => '/shop'],
                            ['label' => 'پنل مدیریت', 'href' => '/admin'],
                        ],
                    ],
                    [
                        // v0.54.0 — legal links pointing at /terms anchors; the
                        // 5-link structure the legal review requires in the footer.
                        'title' => 'قوانین و مقررات',
                        'links' => [
                            ['label' => 'قوانین و شرایط استفاده', 'href' => '/terms#general'],
                            ['label' => 'قوانین فروشندگان', 'href' => '/terms#sellers'],
                            ['label' => 'قوانین خرید و مرجوعی', 'href' => '/terms#buyers'],
                            ['label' => 'کالاهای ممنوع', 'href' => '/terms#prohibited'],
                            ['label' => 'حریم خصوصی', 'href' => '/terms#privacy'],
                        ],
                    ],
                ],
                'email' => 'support@mallona.ir',
                'phone' => '021-12345678',
                'instagram' => 'https://instagram.com/mallona.ir',
                'telegram' => '',
                'youtube' => '',
                'whatsapp' => '',
                'newsletter' => true,
                'copyright' => '© {year} {app} — تمام حقوق محفوظ است.',
                'credit' => 'ساخته‌شده برای فروشندگان اینستاگرام ایران',
            ],
        ];
    }
}
