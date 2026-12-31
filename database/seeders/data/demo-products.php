<?php

/**
 * Demo catalog for the sample store (v0.17.9) — consumed by
 * DemoProductSeeder (and its image-search pipeline).
 *
 * Real-world style rows modeled after Basalam/Digikala listings:
 * Persian names, Toman prices with «compare_at_price» variety,
 * Digikala-style specification groups and 2-4 sentence descriptions.
 *
 * Every product pins:
 *   sub     → platform sub-category resolved by (parent root name, name)
 *   slug    → stable ASCII slug (idempotent re-runs + easy removal)
 *   img     → base filename of the pre-fetched gallery in
 *             data/demo/products/{img}-1.jpg, {img}-2.jpg
 *   query   → the web image-search phrase used to fetch those files
 *
 * «special» rows get is_special + special_ends_at = now + special_days
 * so the customer-home flash-sale («فروش ویژه») section lights up.
 */
return [
    [
        'root' => 'کالای دیجیتال',
        'products' => [
            [
                'sub' => 'گوشی موبایل', 'slug' => 'apple-iphone-15-pro-max-256',
                'name' => 'گوشی موبایل اپل مدل iPhone 15 Pro Max A2849 ظرفیت ۲۵۶ گیگابایت و رم ۸ گیگابایت',
                'img' => 'iphone-15-pro-max', 'query' => 'Apple iPhone 15 Pro Max natural titanium smartphone product photo',
                'price' => 89500000, 'compare' => 94900000, 'stock' => 5, 'special' => true, 'special_days' => 3, 'views' => 2140,
                'weight_grams' => 420, 'unit' => 'دستگاه',
                'desc' => 'آیفون ۱۵ پرو مکس پرچمدار اپل با بدنه تیتانیومی سبک و نمایشگر ۶.۷ اینچی Super Retina XDR است. تراشه A17 Pro با معماری ۳ نانومتری، بازی‌های سنگین و رندر ویدیویی را روان اجرا می‌کند. دوربین اصلی ۴۸ مگاپیکسل با لنز تله‌فوتو ۵ برابر، جزئیات بی‌نظیری حتی در نور کم ثبت می‌کند. پورت USB-C و دکمه Action تجربه کاربری را متفاوت‌تر کرده‌اند.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'برند', 'value' => 'اپل (Apple)'],
                        ['title' => 'اندازه نمایشگر', 'value' => '۶.۷ اینچ'],
                        ['title' => 'حافظه داخلی', 'value' => '۲۵۶ گیگابایت'],
                        ['title' => 'مقدار رم', 'value' => '۸ گیگابایت'],
                    ]],
                    ['name' => 'مشخصات دوربین', 'items' => [
                        ['title' => 'دوربین اصلی', 'value' => '۴۸ مگاپیکسل'],
                        ['title' => 'دوربین سلفی', 'value' => '۱۲ مگاپیکسل'],
                        ['title' => 'ضبط ویدیو', 'value' => '4K با نرخ ۶۰ فریم'],
                    ]],
                ],
            ],
            [
                'sub' => 'گوشی موبایل', 'slug' => 'samsung-galaxy-s24-ultra-512',
                'name' => 'گوشی موبایل سامسونگ مدل Galaxy S24 Ultra SM-S928B ظرفیت ۵۱۲ گیگابایت و رم ۱۲ گیگابایت',
                'img' => 'galaxy-s24-ultra', 'query' => 'Samsung Galaxy S24 Ultra titanium gray smartphone product photo',
                'price' => 72800000, 'compare' => null, 'stock' => 9, 'special' => false, 'views' => 1870,
                'weight_grams' => 460, 'unit' => 'دستگاه',
                'desc' => 'گلکسی S24 اولترا پرچمدار سامسونگ با قلم S Pen داخلی و نمایشگر ۶.۸ اینچی Dynamic AMOLED 2X است. هوش مصنوعی Galaxy AI ترجمه هم‌زمان تماس‌ها و ویرایش هوشمند عکس را ممکن می‌کند. باتری ۵۰۰۰ میلی‌آمپرساعتی با شارژ سریع ۴۵ وات، یک روز کامل استفاده سنگین را جوابگو است. بدنه تیتانیومی با گوریلا گلس Armor از ضربه در امان می‌ماند.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'برند', 'value' => 'سامسونگ (Samsung)'],
                        ['title' => 'اندازه نمایشگر', 'value' => '۶.۸ اینچ'],
                        ['title' => 'حافظه داخلی', 'value' => '۵۱۲ گیگابایت'],
                        ['title' => 'مقدار رم', 'value' => '۱۲ گیگابایت'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'باتری', 'value' => '۵۰۰۰ میلی‌آمپرساعت'],
                        ['title' => 'قلم', 'value' => 'S Pen داخلی'],
                        ['title' => 'تکنولوژی هوشمند', 'value' => 'Galaxy AI'],
                    ]],
                ],
            ],
            [
                'sub' => 'لپ تاپ و لوازم جانبی', 'slug' => 'asus-vivobook-15-x1504',
                'name' => 'لپ تاپ ۱۵.۶ اینچی ایسوس مدل VivoBook 15 X1504VA - i7 1355U/16GB/512SSD',
                'img' => 'asus-vivobook-15', 'query' => 'ASUS VivoBook 15 laptop product photo on white background',
                'price' => 38400000, 'compare' => 41500000, 'stock' => 4, 'special' => false, 'views' => 940,
                'weight_grams' => 2100, 'unit' => 'دستگاه',
                'desc' => 'لپ‌تاپ VivoBook 15 گزینه‌ای مناسب برای کارهای روزمره، دانشجویی و اداری است. پردازنده Core i7 نسل ۱۳ همراه با ۱۶ گیگابایت رم، چند برنامه سنگین را هم‌زمان بدون کندی اجرا می‌کند. نمایشگر ۱۵.۶ اینچی Full HD با حاشیه‌های باریک، تصویری واضح و بزرگ ارائه می‌دهد. وزن ۱.۷ کیلوگرمی آن حمل‌ونقل روزانه را راحت می‌کند.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'برند', 'value' => 'ایسوس (ASUS)'],
                        ['title' => 'پردازنده', 'value' => 'Intel Core i7-1355U'],
                        ['title' => 'حافظه رم', 'value' => '۱۶ گیگابایت DDR4'],
                        ['title' => 'حافظه داخلی', 'value' => '۵۱۲ گیگابایت SSD'],
                    ]],
                    ['name' => 'نمایشگر و بدنه', 'items' => [
                        ['title' => 'اندازه نمایشگر', 'value' => '۱۵.۶ اینچ Full HD'],
                        ['title' => 'وزن', 'value' => '۱.۷ کیلوگرم'],
                        ['title' => 'سیستم عامل', 'value' => 'بدون سیستم عامل'],
                    ]],
                ],
            ],
            [
                'sub' => 'هدفون، هدست و هندزفری', 'slug' => 'apple-airpods-pro-2-usb-c',
                'name' => 'هدفون بی‌سیم اپل مدل AirPods Pro نسل دوم با کیس شارژ USB-C',
                'img' => 'airpods-pro-2', 'query' => 'Apple AirPods Pro 2nd generation USB-C product photo',
                'price' => 11300000, 'compare' => 12900000, 'stock' => 15, 'special' => true, 'special_days' => 5, 'views' => 1520,
                'weight_grams' => 200, 'unit' => 'دستگاه',
                'desc' => 'ایرپاد پرو نسل دوم با تراشه H2، نویز کنسلینگ فعال قدرتمندتری نسبت به نسل قبل ارائه می‌دهد. حالت شفافیت صدا (Adaptive Audio) اجازه می‌دهد صدای محیط را هنگام نیاز بشنوید. کیس شارژ USB-C تا ۳۰ ساعت پخش موسیقی را تأمین می‌کند. مقاومت IP54 در برابر عرق و باران، مناسب ورزش است.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'برند', 'value' => 'اپل (Apple)'],
                        ['title' => 'نوع اتصال', 'value' => 'بلوتوث ۵.۳'],
                        ['title' => 'حذف نویز', 'value' => 'ANC فعال'],
                    ]],
                    ['name' => 'باتری و شارژ', 'items' => [
                        ['title' => 'پخش صدا با کیس', 'value' => 'تا ۳۰ ساعت'],
                        ['title' => 'نوع کیس شارژ', 'value' => 'USB-C'],
                        ['title' => 'مقاومت', 'value' => 'IP54'],
                    ]],
                ],
            ],
        ],
    ],
    [
        'root' => 'خانه و آشپزخانه',
        'products' => [
            [
                'sub' => 'ظروف سرو و پذیرایی', 'slug' => 'granite-pot-set-9-artaa',
                'name' => 'سرویس قابلمه ۹ پارچه گرانیتی مدل آرتا پوشش نچسب سه لایه',
                'img' => 'granite-cookware-set-9', 'query' => 'granite nonstick cookware pot set kitchen product photo',
                'price' => 4850000, 'compare' => 5600000, 'stock' => 12, 'special' => false, 'views' => 760,
                'weight_grams' => 7800, 'unit' => 'دستگاه',
                'desc' => 'سرویس قابلمه آرتا با پوشش گرانیتی سه لایه، پخت بدون چسبندگی و شستشوی آسان را به ارمغان می‌آورد. بدنه آلومینیوم ریختگی گرید A، گرما را یکنواخت پخش می‌کند و از سوختن غذا جلوگیری می‌کند. ست شامل سه قابلمه، یک تابه و درب‌های شیشه‌ای مقاوم است. دسته‌های باکالایت ضد حرارت، جابجایی ایمن روی اجاق را ممکن می‌کنند.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'تعداد پارچه', 'value' => '۹ پارچه'],
                        ['title' => 'جنس بدنه', 'value' => 'آلومینیوم ریختگی'],
                        ['title' => 'پوشش داخلی', 'value' => 'گرانیتی نچسب'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'درب', 'value' => 'شیشه نشکن با بافت استیل'],
                        ['title' => 'مناسب برای', 'value' => 'اجاق گاز، برقی و القایی'],
                    ]],
                ],
            ],
            [
                'sub' => 'فرش و گلیم', 'slug' => 'machine-rug-500-abrang-3x2',
                'name' => 'فرش ماشینی ۵۰۰ شانه طرح آبرنگ ابعاد ۳×۲ متر رنگ سرمه‌ای',
                'img' => 'machine-rug-500', 'query' => 'machine made persian area rug blue modern design',
                'price' => 8900000, 'compare' => null, 'stock' => 6, 'special' => false, 'views' => 620,
                'weight_grams' => 36000, 'unit' => 'دستگاه',
                'desc' => 'فرش ماشینی ۵۰۰ شانه با طرح مدرن آبرنگ، جلوه‌ای لوکس به فضای نشیمن می‌بخشد. الیاف اکریلیک گرید A پرزدهی بسیار کمی دارند و رنگ ثابت ضد آفتاب هستند. تراکم بالا (متراکم) باعث ایستایی پرز و افزایش عمر فرش می‌شود. شستشوی خانگی با شامپوی فرش بدون آسیب‌دیدگی انجام می‌شود.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'شانه', 'value' => '۵۰۰'],
                        ['title' => 'تراکم', 'value' => 'متراکم'],
                        ['title' => 'ابعاد', 'value' => '۳۰۰×۲۰۰ سانتی‌متر'],
                    ]],
                    ['name' => 'جنس و طرح', 'items' => [
                        ['title' => 'الیاف', 'value' => 'اکریلیک گرید A'],
                        ['title' => 'رنگ زمینه', 'value' => 'سرمه‌ای'],
                        ['title' => 'طرح', 'value' => 'آبرنگ مدرن'],
                    ]],
                ],
            ],
            [
                'sub' => 'دکوراسیون منزل', 'slug' => 'wooden-table-lamp-sayeh',
                'name' => 'آباژور چوبی رومیزی مدرن مدل سایه با لامپ LED کم‌مصرف',
                'img' => 'wooden-lamp', 'query' => 'modern wooden table lamp warm light bedroom product photo',
                'price' => 1250000, 'compare' => 1490000, 'stock' => 20, 'special' => false, 'views' => 410,
                'weight_grams' => 2400, 'unit' => 'دستگاه',
                'desc' => 'آباژور سایه با پایه چوب راش طبیعی و کاسه پارچه‌ای کرم‌رنگ، نور گرم و ملایمی برای اتاق خواب و میز کار فراهم می‌کند. لامپ LED کم‌مصرف E14 همراه محصول ارسال می‌شود. کلید لمسی روی پایه با دو سطح روشنایی کار می‌کند. طراحی مینیمال آن با هر سبک دکوراسیونی هماهنگ است.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'جنس پایه', 'value' => 'چوب راش طبیعی'],
                        ['title' => 'ارتفاع', 'value' => '۴۵ سانتی‌متر'],
                        ['title' => 'لامپ همراه', 'value' => 'LED E14 کم‌مصرف'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'کلید', 'value' => 'لمسی دو سطح'],
                        ['title' => 'ولتاژ', 'value' => '۲۲۰ ولت'],
                    ]],
                ],
            ],
        ],
    ],
    [
        'root' => 'لوازم خانگی برقی',
        'products' => [
            [
                'sub' => 'خردکن و غذاساز', 'slug' => 'philips-food-processor-hr7320',
                'name' => 'غذاساز فیلیپس مدل HR7320/01 با ۲۰ کاربرد و کاسه ۲.۱ لیتری',
                'img' => 'philips-food-processor', 'query' => 'Philips food processor kitchen appliance product photo',
                'price' => 6450000, 'compare' => 7150000, 'stock' => 8, 'special' => true, 'special_days' => 4, 'views' => 1130,
                'weight_grams' => 4100, 'unit' => 'دستگاه',
                'desc' => 'غذاساز فیلیپس HR7320 با موتور ۸۰۰ واتی و ۲۰ کاربرد مختلف، تمام کارهای آشپزخانه از خرد کردن تا خمیرگیری را انجام می‌دهد. کاسه شیشه‌ای ۲.۱ لیتری مقاوم و ضد لک است. تیغه‌های استیل ضدزنگ برای خرد کردن، حلقه‌ای کردن و رنده کردن همراه محصول است. عملکرد پالس برای کنترل دقیق بافت غذا طراحی شده است.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'برند', 'value' => 'فیلیپس (Philips)'],
                        ['title' => 'توان موتور', 'value' => '۸۰۰ وات'],
                        ['title' => 'ظرفیت کاسه', 'value' => '۲.۱ لیتر'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'تعداد کاربرد', 'value' => '۲۰ کاربرد'],
                        ['title' => 'جنس کاسه', 'value' => 'شیشه مقاوم'],
                        ['title' => 'گارانتی', 'value' => '۱۸ ماه فیلیپس ایران'],
                    ]],
                ],
            ],
            [
                'sub' => 'صوتی و تصویری', 'slug' => 'samsung-smart-tv-55-cu7000',
                'name' => 'تلویزیون هوشمند ۵۵ اینچی سامسونگ مدل CU7000 کیفیت 4K HDR+',
                'img' => 'samsung-tv-55', 'query' => 'Samsung 55 inch 4K smart TV product photo living room',
                'price' => 32900000, 'compare' => null, 'stock' => 3, 'special' => false, 'views' => 1380,
                'weight_grams' => 17500, 'unit' => 'دستگاه',
                'desc' => 'تلویزیون CU7000 سامسونگ با پنل Crystal 4K تصویری شفاف با بیش از یک میلیارد رنگ ارائه می‌دهد. سیستم عامل Tizen دسترسی مستقیم به نتفلیکس، آپارات و فیلیمو دارد. پردازنده Crystal با ارتقای هوشمند تصویر، محتوای FHD را به کیفیت نزدیک 4K می‌رساند. طراحی AirSlim بدون قاب ضخیم، جلوه‌ای مدرن به دیوار می‌دهد.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'برند', 'value' => 'سامسونگ (Samsung)'],
                        ['title' => 'اندازه صفحه', 'value' => '۵۵ اینچ'],
                        ['title' => 'کیفیت تصویر', 'value' => '4K UHD'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'سیستم عامل', 'value' => 'Tizen Smart TV'],
                        ['title' => 'HDR', 'value' => 'HDR10+'],
                        ['title' => 'بلندگوها', 'value' => '۲۰ وات Dolby Atmos'],
                    ]],
                ],
            ],
            [
                'sub' => 'یخچال و فریزر', 'slug' => 'emersun-twin-fridge-tc520',
                'name' => 'یخچال فریزر دوقلو امرسان مدل TC-520 سفید رنگ گارانتی شرکتی',
                'img' => 'emersun-fridge', 'query' => 'white twin chest refrigerator freezer combo product photo',
                'price' => 28500000, 'compare' => 29800000, 'stock' => 5, 'special' => false, 'views' => 540,
                'weight_grams' => 78000, 'unit' => 'دستگاه',
                'desc' => 'یخچال دوقلو امرسان با فریزر مستقل ۱۰۰ لیتری و یخچال ۳۲۰ لیتری، انتخابی اقتصادی برای خانواده‌های پرجمعیت است. کمپرسور کم‌مصرف با کلاس انرژی A عمل می‌کند و صدای بسیار کمی دارد. قفسه‌های شیشه‌ای تقویت‌شده تحمل وزن بالا را دارند. گارانتی ۵ ساله کمپرسور به همراه ۱۸ ماه گارانتی کل دستگاه ارائه می‌شود.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'برند', 'value' => 'امرسان'],
                        ['title' => 'حجم کل', 'value' => '۴۲۰ لیتر'],
                        ['title' => 'رنگ', 'value' => 'سفید'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'کلاس انرژی', 'value' => 'A کم‌مصرف'],
                        ['title' => 'گارانتی کمپرسور', 'value' => '۵ سال'],
                    ]],
                ],
            ],
        ],
    ],
    [
        'root' => 'مد و پوشاک',
        'products' => [
            [
                'sub' => 'کیف و کفش', 'slug' => 'nike-air-zoom-sneakers',
                'name' => 'کتانی ورزشی مردانه نایکی مدل Air Zoom Pegasus مشکی رنگ اورجینال',
                'img' => 'nike-air-zoom', 'query' => 'Nike Air Zoom Pegasus running sneakers black product photo',
                'price' => 3890000, 'compare' => 4450000, 'stock' => 25, 'special' => false, 'views' => 1290,
                'weight_grams' => 950, 'unit' => 'عدد',
                'desc' => 'کتانی Air Zoom Pegasus با فناوری فوم React، راحتی و برگشت‌پذیری بی‌نظیری در دویدن ارائه می‌دهد. رویه مشبک تنفس‌پذیر از تعریق پا جلوگیری می‌کند. زیره لاستیکی مقاوم با آج چرخشی، چسبندگی بالایی روی سطوح مختلف دارد. مناسب دویدن روزانه، باشگاه و استفاده شهری است.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'برند', 'value' => 'نایکی (Nike)'],
                        ['title' => 'جنس رویه', 'value' => 'مش تنفسی'],
                        ['title' => 'جنس زیره', 'value' => 'لاستیک مقاوم'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'کاربرد', 'value' => 'دویدن و روزمره'],
                        ['title' => 'رنگ', 'value' => 'مشکی'],
                    ]],
                ],
            ],
            [
                'sub' => 'لباس و پوشاک زنانه', 'slug' => 'linen-manteau-bahar',
                'name' => 'مانتو جلوباز زنانه پارچه لینن مدل بهار مناسب تابستان',
                'img' => 'linen-manteau', 'query' => 'women beige linen long trench coat summer fashion product',
                'price' => 1680000, 'compare' => null, 'stock' => 30, 'special' => false, 'views' => 830,
                'weight_grams' => 550, 'unit' => 'عدد',
                'desc' => 'مانتو بهار از پارچه لینن خنک و سبک دوخته شده و انتخابی عالی برای روزهای گرم سال است. طرح جلوباز با کمربند جدا شونده، امکان ست کردن با شلوار و دامن را می‌دهد. دوخت تمیز و دکمه‌های مخفی ظاهری شیک و رسمی به آن بخشیده‌اند. در چهار سایز و دو رنگ موجود است.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'جنس پارچه', 'value' => 'لینن نخ ویسکوز'],
                        ['title' => 'قد مدل', 'value' => '۱۱۰ سانتی‌متر'],
                        ['title' => 'رنگ', 'value' => 'کرم و سبز روشن'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'سایزبندی', 'value' => '۳۶ تا ۴۸'],
                        ['title' => 'شستشو', 'value' => 'ماشین لباسشویی ۳۰ درجه'],
                    ]],
                ],
            ],
            [
                'sub' => 'اکسسوری و زیورآلات زنانه و مردانه', 'slug' => 'casio-mtp-1303-watch',
                'name' => 'ساعت مچی عقربه‌ای مردانه کاسیو مدل MTP-1303 بند استیل',
                'img' => 'casio-mtp-watch', 'query' => 'Casio analog wrist watch stainless steel product photo',
                'price' => 2450000, 'compare' => 2790000, 'stock' => 14, 'special' => false, 'views' => 690,
                'weight_grams' => 320, 'unit' => 'عدد',
                'desc' => 'ساعت کاسیو MTP-1303 با موتور کوارتز ژاپنی، دقتی در حد چند ثانیه در ماه دارد. بند و قاب استیل ضدزنگ با آبکاری مقاوم در برابر خط و لک عمل می‌کند. صفحه‌بندی ساده و خوانا با عقربه‌های فسفری، در تاریکی هم قابل مشاهده است. ضد آب تا ۵۰ متر برای استفاده روزمره مناسب است.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'برند', 'value' => 'کاسیو (Casio)'],
                        ['title' => 'نوع موتور', 'value' => 'کوارتز ژاپنی'],
                        ['title' => 'جنس بند', 'value' => 'استیل ضدزنگ'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'ضد آب', 'value' => 'تا ۵ ATM'],
                        ['title' => 'گارانتی', 'value' => '۲۴ ماهه'],
                    ]],
                ],
            ],
        ],
    ],
    [
        'root' => 'آرایشی و بهداشتی',
        'products' => [
            [
                'sub' => 'لوازم آرایشی', 'slug' => 'maybelline-superstay-matte-ink',
                'name' => 'رژ لب مات میبلین مدل Super Stay Matte Ink رنگ 80 Ruler ماندگاری ۱۶ ساعت',
                'img' => 'maybelline-lipstick', 'query' => 'Maybelline Super Stay Matte Ink liquid lipstick product photo',
                'price' => 690000, 'compare' => null, 'stock' => 40, 'special' => false, 'views' => 980,
                'weight_grams' => 60, 'unit' => 'عدد',
                'desc' => 'رژ لب مات میبلین با فرمول ماندگار تا ۱۶ ساعت، بدون نیاز به ترمیم روی لب می‌نشیند. برس مخصوص دراپر با نوک تیز، خطوط دقیق و یکدست ایجاد می‌کند. فرمول غیر خشک‌کننده لب را نمی‌شکند و حس سنگینی نمی‌دهد. رنگ 80 Ruler یک قرمز آجری گرم برای استفاده روزمره و مهمانی است.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'برند', 'value' => 'میبلین (Maybelline)'],
                        ['title' => 'نوع', 'value' => 'مایع مات'],
                        ['title' => 'ماندگاری', 'value' => 'تا ۱۶ ساعت'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'حجم', 'value' => '۵ میلی‌لیتر'],
                        ['title' => 'کشور سازنده', 'value' => 'آمریکا'],
                    ]],
                ],
            ],
            [
                'sub' => 'عطر و ادکلن', 'slug' => 'dior-sauvage-edp-100',
                'name' => 'ادکلن مردانه دیور مدل Sauvage Eau de Parfum حجم ۱۰۰ میلی‌لیتر',
                'img' => 'dior-sauvage', 'query' => 'Dior Sauvage Eau de Parfum perfume bottle product photo',
                'price' => 8900000, 'compare' => 9600000, 'stock' => 10, 'special' => true, 'special_days' => 6, 'views' => 1740,
                'weight_grams' => 350, 'unit' => 'عدد',
                'desc' => 'ادکلن Sauvage دیور با نت آغازین برگاموت و فلفل سیشوان، آغاز پرانرژی و جذابی دارد. نت میانی اسطوخودوس و شمعدانی، قلبی گرم و مردانه می‌سازد. پایداری رایحه روی پوست بیش از ۱۰ ساعت است و اسپری آن پخش مناسبی دارد. انتخابی کلاسیک برای استفاده روزانه و مهمانی‌های شبانه.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'برند', 'value' => 'دیور (Dior)'],
                        ['title' => 'غلظت', 'value' => 'Eau de Parfum'],
                        ['title' => 'حجم', 'value' => '۱۰۰ میلی‌لیتر'],
                    ]],
                    ['name' => 'رایحه', 'items' => [
                        ['title' => 'نت آغازین', 'value' => 'برگاموت، فلفل سیشوان'],
                        ['title' => 'نت پایانی', 'value' => 'عنبر، وانیل'],
                        ['title' => 'فصل پیشنهادی', 'value' => 'همه فصول'],
                    ]],
                ],
            ],
            [
                'sub' => 'لوازم مراقب پوست', 'slug' => 'dermatica-sunscreen-spf50',
                'name' => 'کرم ضد آفتاب درماتیکا SPF50 رنگی حجم ۶۰ میلی‌لیتر مناسب پوست چرب',
                'img' => 'sunscreen-spf50', 'query' => 'sunscreen cream tube SPF 50 skincare product photo',
                'price' => 520000, 'compare' => 590000, 'stock' => 50, 'special' => false, 'views' => 1150,
                'weight_grams' => 120, 'unit' => 'عدد',
                'desc' => 'ضد آفتاب رنگی درماتیکا با فاکتور محافظتی ۵۰، پوست را در برابر UVA و UVB محافظت می‌کند. فرمول بدون چربی مخصوص پوست‌های چرب و مختلط است و باعث جوش نمی‌شود. رنگی طبیعی آن جای کرم پودر را می‌گیرد و یکدست‌کننده ملایمی است. جذب سریع بدون رد سفید روی پوست.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'برند', 'value' => 'درماتیکا'],
                        ['title' => 'فاکتور محافظت', 'value' => 'SPF 50'],
                        ['title' => 'حجم', 'value' => '۶۰ میلی‌لیتر'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'نوع', 'value' => 'رنگی بدون چربی'],
                        ['title' => 'مناسب برای', 'value' => 'پوست چرب و مختلط'],
                    ]],
                ],
            ],
        ],
    ],
    [
        'root' => 'مواد غذایی و سوپر مارکت',
        'products' => [
            [
                'sub' => 'آجیل و خشکبار', 'slug' => 'akbari-pistachio-500g',
                'name' => 'پسته اکبری درجه یک ۵۰۰ گرمی تازه بو داده نمکی خوش‌دانه',
                'img' => 'akbari-pistachio', 'query' => 'roasted salted pistachio nuts in bowl product photo',
                'price' => 1850000, 'compare' => null, 'stock' => 35, 'special' => false, 'views' => 860,
                'weight_grams' => 500, 'unit' => 'گرم',
                'desc' => 'پسته اکبری اصل رفسنجان با دانه‌های کشیده و درشت، محبوب‌ترین نوع پسته ایرانی است. تازه بو داده با نمک دریایی و بدون روغن افزودنی بسته‌بندی می‌شود. بسته‌بندی وکیوم دو لایه تازگی و تردی را تا شش ماه حفظ می‌کند. محصول مستقیم از باغ‌های رفسنجان بدون واسطه ارسال می‌شود.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'نوع پسته', 'value' => 'اکبری'],
                        ['title' => 'وزن', 'value' => '۵۰۰ گرم'],
                        ['title' => 'طعم', 'value' => 'بو داده نمکی'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'مبدأ', 'value' => 'رفسنجان'],
                        ['title' => 'بسته‌بندی', 'value' => 'وکیوم دو لایه'],
                    ]],
                ],
            ],
            [
                'sub' => 'محصولات صبحانه', 'slug' => 'sabalan-natural-honey-1kg',
                'name' => 'عسل طبیعی سبلان ۱ کیلوگرمی با سفت شدن تضمینی',
                'img' => 'sabalan-honey', 'query' => 'natural honey glass jar with dipper product photo',
                'price' => 980000, 'compare' => 1150000, 'stock' => 22, 'special' => false, 'views' => 720,
                'weight_grams' => 1000, 'unit' => 'گرم',
                'desc' => 'عسل طبیعی سبلان از کندوهای دامنه‌های سبلان برداشت و بدون شکر و افزودنی بسته‌بندی شده است. طعم غلیظ و عطری بی‌نظیر دارد و به‌سرعت سفت می‌شود. آزمایشگاه تأیید کرده که فروکتوز بالای ۴۱ درصد دارد. مناسب صبحانه، شیرینی‌پزی و مصرف روزانه برای تقویت انرژی.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'نوع', 'value' => 'عسل طبیعی چند گیاه'],
                        ['title' => 'وزن', 'value' => '۱ کیلوگرم'],
                        ['title' => 'جنس ظرف', 'value' => 'شیشه‌ای درب فلزی'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'مبدأ', 'value' => 'دامنه‌های سبلان'],
                        ['title' => 'تست آزمایشگاه', 'value' => 'فروکتوز بالای ۴۱٪'],
                    ]],
                ],
            ],
            [
                'sub' => 'نوشیدنی های گرم', 'slug' => 'lahijan-black-tea-500g',
                'name' => 'چای سیاه عطری لاهیجان ۵۰۰ گرمی درجه یک عطر بهاره',
                'img' => 'lahijan-tea', 'query' => 'black tea leaves package iranian product photo',
                'price' => 420000, 'compare' => null, 'stock' => 60, 'special' => false, 'views' => 530,
                'weight_grams' => 500, 'unit' => 'گرم',
                'desc' => 'چای عطری لاهیجان از بهترین برگ‌های بهاره شمال ایران تهیه شده و رنگ و عطر ماندگاری دارد. دم‌کشیده آن رنگی عنابی و شفاف با عطری طبیعی تولید می‌کند. بدون رنگ و اسانس مصنوعی است و تلخی متعادلی دارد. بسته‌بندی چهار لایه خواص و عطر چای را حفظ می‌کند.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'نوع چای', 'value' => 'سیاه عطری'],
                        ['title' => 'وزن', 'value' => '۵۰۰ گرم'],
                        ['title' => 'مبدأ', 'value' => 'لاهیجان گیلان'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'فصل برداشت', 'value' => 'بهاره'],
                        ['title' => 'بسته‌بندی', 'value' => 'چهار لایه'],
                    ]],
                ],
            ],
        ],
    ],
    [
        'root' => 'ابزارآلات و تجهیزات',
        'products' => [
            [
                'sub' => 'ابزار برقی و شارژی', 'slug' => 'bosch-gsr-120-li-drill',
                'name' => 'دریل پیچ‌گوشتی شارژی بوش مدل GSR 120-LI با دو باتری ۱۲ ولت',
                'img' => 'bosch-gsr-drill', 'query' => 'Bosch GSR cordless drill driver tool product photo',
                'price' => 5890000, 'compare' => 6400000, 'stock' => 7, 'special' => false, 'views' => 890,
                'weight_grams' => 1600, 'unit' => 'دستگاه',
                'desc' => 'دریل شارژی بوش GSR 120-LI با گشتاور ۳۰ نیوتن‌متر، پیچ‌کاری و سوراخ‌کاری سبک را به راحتی انجام می‌دهد. دو باتری لیتیومی ۲ آمپرساعت به همراه شارژر سریع در جعبه قرار دارد. کلید گشتاور ۲۰ مرحله‌ای و ترمز موتور، کار دقیق را ممکن می‌کند. ارگونومی بدنه با دستگیره نرم، خستگی دست را کم می‌کند.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'برند', 'value' => 'بوش (Bosch)'],
                        ['title' => 'ولتاژ', 'value' => '۱۲ ولت'],
                        ['title' => 'گشتاور', 'value' => '۳۰ نیوتن‌متر'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'باتری', 'value' => 'دو عدد ۲ آمپرساعت لیتیومی'],
                        ['title' => 'نوع سه‌نظام', 'value' => 'کلیدless ۱۰ میلی‌متری'],
                    ]],
                ],
            ],
            [
                'sub' => 'ابزار غیر برقی', 'slug' => 'ronix-tool-kit-108',
                'name' => 'جعبه ابزار خانگی ۱۰۸ پارچه رونیکس مدل RK-4002 با کیف مقاوم',
                'img' => 'ronix-tool-kit', 'query' => 'home tool kit set with case wrenches pliers product photo',
                'price' => 3450000, 'compare' => null, 'stock' => 11, 'special' => false, 'views' => 470,
                'weight_grams' => 6200, 'unit' => 'دستگاه',
                'desc' => 'جعبه ابزار رونیکس با ۱۰۸ قلم ابزار حرفه‌ای، تمام نیازهای تعمیراتی خانه و خودرو را پوشش می‌دهد. آچارهای ترکیبی از کروم وانادیوم آبدیده ساخته شده و در برابر ساییدگی مقاوم‌اند. کیف پارچه‌ای مقاوم با جای مشخص برای هر ابزار، نظم و حمل‌ونقل را آسان می‌کند. مناسب هدیه برای خانه‌تکانی و اسباب‌کشی.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'برند', 'value' => 'رونیکس'],
                        ['title' => 'تعداد اقلام', 'value' => '۱۰۸ پارچه'],
                        ['title' => 'جنس آچارها', 'value' => 'کروم وانادیوم'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'نوع جعبه', 'value' => 'کیف پارچه‌ای مقاوم'],
                        ['title' => 'کاربرد', 'value' => 'خانگی و خودرو'],
                    ]],
                ],
            ],
            [
                'sub' => 'ابزار دقیق و اندازه‌گیری', 'slug' => 'bosch-glm-40-laser-meter',
                'name' => 'متر لیزری بوش مدل GLM 40 برداشت ۴۰ متری با دقت ۱.۵ میلی‌متر',
                'img' => 'bosch-glm-laser', 'query' => 'Bosch GLM laser distance meter measuring tool product photo',
                'price' => 2980000, 'compare' => 3250000, 'stock' => 9, 'special' => false, 'views' => 610,
                'weight_grams' => 480, 'unit' => 'دستگاه',
                'desc' => 'متر لیزری GLM 40 بوش فاصله تا ۴۰ متر را با دقت ۱.۵ میلی‌متر اندازه می‌گیرد. قابلیت محاسبه مساحت و حجم، کار نقشه‌برداری و دکوراسیون را سریع می‌کند. صفحه نمایش روشن با نور پس‌زمینه در محیط تاریک هم خوانا است. حافظه داخلی ۱۰ اندازه‌گیری آخر را ذخیره می‌کند.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'برند', 'value' => 'بوش (Bosch)'],
                        ['title' => 'برد اندازه‌گیری', 'value' => '۰.۱۵ تا ۴۰ متر'],
                        ['title' => 'دقت', 'value' => '±۱.۵ میلی‌متر'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'قابلیت‌ها', 'value' => 'مساحت، حجم، محاسبه پیوسته'],
                        ['title' => 'منبع تغذیه', 'value' => 'باتری قلمی AAA'],
                    ]],
                ],
            ],
        ],
    ],
    [
        'root' => 'فرهنگی هنری',
        'products' => [
            [
                'sub' => 'صنایع دستی', 'slug' => 'copper-engraved-plate-eslimi',
                'name' => 'بشقاب مسی قلم‌زنی شده دست‌ساز طرح اسلیمی قطر ۳۰ سانتی‌متر',
                'img' => 'copper-plate-ghalamzani', 'query' => 'handmade engraved copper decorative plate persian craft',
                'price' => 2350000, 'compare' => null, 'stock' => 4, 'special' => false, 'views' => 380,
                'weight_grams' => 850, 'unit' => 'عدد',
                'desc' => 'بشقاب مسی قلم‌زنی اثر هنرمندان اصفهان با نقش اسلیمی و ختایی تمام‌دست حکاکی شده است. مسی خالص با ضخامت مناسب، جلوه‌ای اصیل و ماندگار دارد. این بشقاب به همراه پایه رومیزی عرضه می‌شود و برای دکوراسیون پذیرایی یا هدیه سازمانی ایده‌آل است. درخشش فلز با پولیش دوره‌ای حفظ می‌شود.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'جنس', 'value' => 'مس خالص ورق سرد'],
                        ['title' => 'قطر', 'value' => '۳۰ سانتی‌متر'],
                        ['title' => 'نقش', 'value' => 'اسلیمی و ختایی'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'محل ساخت', 'value' => 'اصفهان'],
                        ['title' => 'همراه محصول', 'value' => 'پایه رومیزی'],
                    ]],
                ],
            ],
            [
                'sub' => 'لوازم التحریر', 'slug' => 'kilometrico-pen-10pack',
                'name' => 'خودکار فشاری کیلومتریک بسته ۱۰ عددی نوک ۰.۷ میلی‌متر آبی',
                'img' => 'kilometrico-pens', 'query' => 'ballpoint pens pack blue office stationery product photo',
                'price' => 185000, 'compare' => 215000, 'stock' => 120, 'special' => false, 'views' => 340,
                'weight_grams' => 180, 'unit' => 'عدد',
                'desc' => 'خودکار کیلومتریک با جوهر روان استاندارد، نوشتن طولانی را بدون خط‌افتادگی ادامه می‌دهد. نوک ۰.۷ میلی‌متری خطی یکنواخت و خوانا روی کاغذ می‌گذارد. بدنه شش‌ضلعی مقاوم با گریپ نرم، فشار دست را هنگام نوشتن‌های طولانی کم می‌کند. اقتصادی‌ترین انتخاب اداری و دانشجویی با بسته ۱۰ عددی.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'برند', 'value' => 'کیلومتریک'],
                        ['title' => 'تعداد', 'value' => '۱۰ عدد'],
                        ['title' => 'رنگ جوهر', 'value' => 'آبی'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'ضخامت نوک', 'value' => '۰.۷ میلی‌متر'],
                        ['title' => 'نوع', 'value' => 'فشاری'],
                    ]],
                ],
            ],
            [
                'sub' => 'ابزار کار هنری و دستی', 'slug' => 'vangogh-oil-color-24',
                'name' => 'ست رنگ روغن ۲۴ رنگ ون گوگ حجم ۱۰ میلی‌لیتر با محافظ نقاشی',
                'img' => 'oil-paint-set', 'query' => 'oil paint tubes set 24 colors artist product photo',
                'price' => 890000, 'compare' => 1050000, 'stock' => 18, 'special' => false, 'views' => 450,
                'weight_grams' => 900, 'unit' => 'دستگاه',
                'desc' => 'ست رنگ روغن ون گوگ با ۲۴ رنگ پرکاربرد، کیفیت آتلیه‌ای را برای هنرمندان تازه‌کار و حرفه‌ای به ارمغان می‌آورد. پیگمنت‌های متراکم پس از خشک شدن رنگ ثابت و بدون ترک دارند. تیوب‌های ۱۰ میلی‌لیتری آلومینیومی، رنگ را از خشک شدن محافظت می‌کنند. مناسب بوم، چوب و کاغذ مخصوص نقاشی روغن.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'برند', 'value' => 'ون گوگ (Van Gogh)'],
                        ['title' => 'تعداد رنگ', 'value' => '۲۴ رنگ'],
                        ['title' => 'حجم تیوب', 'value' => '۱۰ میلی‌لیتر'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'پیگمنت', 'value' => 'متراکم آتلیه‌ای'],
                        ['title' => 'سطح کاربرد', 'value' => 'بوم، چوب، کاغذ روغن'],
                    ]],
                ],
            ],
        ],
    ],
    [
        'root' => 'خودرو و موتورسیکلت',
        'products' => [
            [
                'sub' => 'لوازم جانبی خودرو', 'slug' => 'android-car-player-9inch',
                'name' => 'ضبط خودرو اندروید ۹ اینچی رم ۴ گیگ با GPS و دوربین دنده عقب',
                'img' => 'car-android-player', 'query' => 'android car stereo double din touch screen product photo',
                'price' => 7800000, 'compare' => null, 'stock' => 6, 'special' => false, 'views' => 1120,
                'weight_grams' => 1450, 'unit' => 'دستگاه',
                'desc' => 'ضبط اندروید ۹ اینچی با نمایشگر لمسی خازنی HD، مرکز چندرسانه‌ای خودرو را متحول می‌کند. اندروید ۱۲ با رم ۴ گیگ اجرای روان ناوبری، پخش موسیقی و پارکینگ را ممکن می‌کند. دوربین دنده عقب HD همراه محصول ارسال می‌شود. سازگار با فرمان‌های لمسی اکثر خودروهای ایرانی و وارداتی.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'اندازه نمایشگر', 'value' => '۹ اینچ لمسی خازنی'],
                        ['title' => 'سیستم عامل', 'value' => 'اندروید ۱۲'],
                        ['title' => 'رم', 'value' => '۴ گیگابایت'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'امکانات', 'value' => 'GPS، WiFi، بلوتوث'],
                        ['title' => 'همراه محصول', 'value' => 'دوربین دنده عقب'],
                    ]],
                ],
            ],
            [
                'sub' => 'لوازم مصرفی خودرو', 'slug' => 'behran-rokhsh-engine-oil-4l',
                'name' => 'روغن موتور بهران مدل رخش ۲۰W-50 حجم ۴ لیتری',
                'img' => 'behran-oil', 'query' => 'engine oil 4 liter motor oil bottle product photo',
                'price' => 680000, 'compare' => null, 'stock' => 80, 'special' => false, 'views' => 760,
                'weight_grams' => 3800, 'unit' => 'دستگاه',
                'desc' => 'روغن موتور رخش بهران با پایه معدنی و افزودن‌های پیشرفته، موتورهای بنزینی با کارکرد بالا را در برابر سایش محافظت می‌کند. گرانروی 20W-50 برای اقلیم گرم ایران ایده‌آل است و در دمای بالا پایداری خوبی دارد. مناسب پژو، سمند، پراید و اکثر خودروهای ایرانی. تولید شرکت نفت بهران با استاندارد ملی ایران.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'برند', 'value' => 'بهران'],
                        ['title' => 'گرانروی', 'value' => '20W-50'],
                        ['title' => 'حجم', 'value' => '۴ لیتر'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'پایه روغن', 'value' => 'معدنی'],
                        ['title' => 'مناسب برای', 'value' => 'موتور بنزینی کارکرد بالا'],
                    ]],
                ],
            ],
            [
                'sub' => 'تجهیزات موتور سیکلت', 'slug' => 'agv-motorcycle-helmet',
                'name' => 'کلاه کاسکت موتور تمام صورت مدل AGV کربن با ویزور دودی',
                'img' => 'agv-helmet', 'query' => 'AGV full face motorcycle helmet carbon product photo',
                'price' => 4650000, 'compare' => 5300000, 'stock' => 8, 'special' => false, 'views' => 990,
                'weight_grams' => 1400, 'unit' => 'عدد',
                'desc' => 'کاسکت تمام‌صورت AGV با پوسته کربن سبک و مقاوم، ایمنی در سطح استاندارد ECE ارائه می‌دهد. ویزور دودی ضدخش با پوشش UV، دید واضحی در روزهای آفتابی فراهم می‌کند. فوم داخلی قابل جدا شدن و شستشو، بهداشت کلاه را حفظ می‌کند. سیستم تهویه چند کاناله جریان هوای خنک را در سرعت بالا تضمین می‌کند.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'برند', 'value' => 'AGV ایتالیا'],
                        ['title' => 'جنس پوسته', 'value' => 'کربن کامپوزیت'],
                        ['title' => 'نوع', 'value' => 'تمام‌صورت'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'استاندارد', 'value' => 'ECE 22.06'],
                        ['title' => 'سایزبندی', 'value' => 'M تا XXL'],
                    ]],
                ],
            ],
        ],
    ],
    [
        'root' => 'کتاب',
        'products' => [
            [
                'sub' => 'کتاب روانشناسی و موفقیت', 'slug' => 'ghodrat-e-adat-book',
                'name' => 'کتاب قدرت عادت اثر چارلز داهیگ انتشارات نگاه',
                'img' => 'habit-book', 'query' => 'The Power of Habit book cover psychology self help',
                'price' => 285000, 'compare' => 320000, 'stock' => 45, 'special' => false, 'views' => 1310,
                'weight_grams' => 520, 'unit' => 'جلد',
                'desc' => 'کتاب «قدرت عادت» چارلز داهیگ با تکیه بر پژوهش‌های علمی نشان می‌دهد چگونه عادت‌ها شکل می‌گیرند و چطور می‌توان آن‌ها را بازطراحی کرد. حلقه عادت (نشانه، روتین، پاداش) کلید تغییر رفتار است. مثال‌های واقعی از شرکت‌ها و افراد موفق، درس‌ها را ملموس می‌کند. ترجمه روان بهزاد رؤیایی از انتشارات نگاه.',
                'specs' => [
                    ['name' => 'مشخصات کتاب', 'items' => [
                        ['title' => 'نویسنده', 'value' => 'چارلز داهیگ'],
                        ['title' => 'مترجم', 'value' => 'بهزاد رؤیایی'],
                        ['title' => 'انتشارات', 'value' => 'نگاه'],
                    ]],
                    ['name' => 'مشخصات فیزیکی', 'items' => [
                        ['title' => 'تعداد صفحات', 'value' => '۴۱۶ صفحه'],
                        ['title' => 'نوع جلد', 'value' => 'شومیز'],
                        ['title' => 'قطع', 'value' => 'رقعی'],
                    ]],
                ],
            ],
            [
                'sub' => 'ادبیات', 'slug' => 'soo-shoon-novel',
                'name' => 'رمان سووشون اثر سیمین دانشور چاپ هفتادم نشر خوارزمی',
                'img' => 'sooshoon-book', 'query' => 'persian literature novel book cover vintage',
                'price' => 195000, 'compare' => null, 'stock' => 32, 'special' => false, 'views' => 870,
                'weight_grams' => 480, 'unit' => 'جلد',
                'desc' => '«سووشون» نخستین رمان زنانه ادبیات داستانی ایران و اثر جاودانه سیمین دانشور است. داستان زری، زنی در شیرازِ سال‌های اشغال متفقین، روایت مقاومت و انتخاب است. زبانی شاعرانه و تصویری، یکی از زیباترین متن‌های نثر فارسی را ساخته است. چاپ هفتادم با صفحات با کیفیت و صحافی محکم.',
                'specs' => [
                    ['name' => 'مشخصات کتاب', 'items' => [
                        ['title' => 'نویسنده', 'value' => 'سیمین دانشور'],
                        ['title' => 'انتشارات', 'value' => 'خوارزمی'],
                        ['title' => 'ژانر', 'value' => 'رمان تاریخی'],
                    ]],
                    ['name' => 'مشخصات فیزیکی', 'items' => [
                        ['title' => 'تعداد صفحات', 'value' => '۳۱۲ صفحه'],
                        ['title' => 'نوع جلد', 'value' => 'شومیز'],
                    ]],
                ],
            ],
            [
                'sub' => 'کتاب کودک و نوجوان', 'slug' => 'shahzade-koochooloo-book',
                'name' => 'کتاب شازده کوچولو اثر آنتوان دو سنت‌اگزوپری تصویرگری رنگی',
                'img' => 'little-prince-book', 'query' => 'The Little Prince book illustrated cover',
                'price' => 165000, 'compare' => 190000, 'stock' => 55, 'special' => false, 'views' => 1090,
                'weight_grams' => 350, 'unit' => 'جلد',
                'desc' => '«شازده کوچولو» پرفروش‌ترین رمان تاریخ ترجمه‌شده به بیش از ۵۰۰ زبان است. این نسخه با تصویرگری اصلی نویسنده و ترجمه احمد شاملو (شازده کوچولوی شاملو) منتشر شده است. داستان ملاقات خلبان معطل‌مانده با شاهزاده‌ای از سیارک B-612، سفری فلسفی به دنیای بزرگسالان است. مناسب کودکان و بزرگسالان در هر سن.',
                'specs' => [
                    ['name' => 'مشخصات کتاب', 'items' => [
                        ['title' => 'نویسنده', 'value' => 'آنتوان دو سنت‌اگزوپری'],
                        ['title' => 'مترجم', 'value' => 'احمد شاملو'],
                        ['title' => 'تصویرگری', 'value' => 'رنگی اصل نویسنده'],
                    ]],
                    ['name' => 'مشخصات فیزیکی', 'items' => [
                        ['title' => 'تعداد صفحات', 'value' => '۱۱۲ صفحه'],
                        ['title' => 'نوع جلد', 'value' => 'سخت (گالینگور)'],
                    ]],
                ],
            ],
        ],
    ],
    [
        'root' => 'سلامت و پزشکی',
        'products' => [
            [
                'sub' => 'مکمل ورزشی و بدنسازی', 'slug' => 'whey-protein-2kg',
                'name' => 'پودر پروتئین وی ۲ کیلوگرمی طعم شکلاتی ۶۶ وعده‌ای',
                'img' => 'whey-protein', 'query' => 'whey protein powder chocolate container fitness product photo',
                'price' => 4850000, 'compare' => 5400000, 'stock' => 10, 'special' => true, 'special_days' => 7, 'views' => 1420,
                'weight_grams' => 2300, 'unit' => 'عدد',
                'desc' => 'پودر پروتئین وی با ۲۴ گرم پروتئین خالص در هر وعده، بازسازی عضلات بعد از تمرین را تسریع می‌کند. حاوی BCAA و گلوتامین برای کاهش آسیب عضلانی و افزایش استقامت است. طعم شکلاتی با قابلیت حل سریع در شیر و آب، بدون گلوله شدن. هر بسته ۲ کیلوگرمی تا ۶۶ وعده پاسخگو است.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'وزن', 'value' => '۲ کیلوگرم'],
                        ['title' => 'پروتئین هر وعده', 'value' => '۲۴ گرم'],
                        ['title' => 'طعم', 'value' => 'شکلاتی'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'تعداد وعده', 'value' => '۶۶ وعده'],
                        ['title' => 'موارد افزودنی', 'value' => 'BCAA و گلوتامین'],
                    ]],
                ],
            ],
            [
                'sub' => 'تجهیزات سلامتی', 'slug' => 'smart-digital-scale',
                'name' => 'ترازوی دیجیتال هوشمند اندازه‌گیری ۱۳ شاخص بدن با اپلیکیشن',
                'img' => 'smart-scale', 'query' => 'smart digital body scale glass bluetooth product photo',
                'price' => 1290000, 'compare' => null, 'stock' => 16, 'special' => false, 'views' => 640,
                'weight_grams' => 1400, 'unit' => 'عدد',
                'desc' => 'ترازوی هوشمند با سنسورهای Bioelectrical، ۱۳ شاخص بدن شامل چربی، عضله، آب و متابولیسم را اندازه‌گیری می‌کند. اتصال بلوتوث به اپلیکیشن موبایل، روند تغییرات را به صورت نمودار ثبت می‌کند. صفحه شیشهی toughened با نمایشگر LED مخفی، ظاهری مینیمال دارد. ظرفیت تحمل تا ۱۸۰ کیلوگرم با دقت ۵۰ گرمی.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'نوع', 'value' => 'ترازوی هوشمند بدن'],
                        ['title' => 'حداکثر ظرفیت', 'value' => '۱۸۰ کیلوگرم'],
                        ['title' => 'دقت', 'value' => '۵۰ گرم'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'شاخص‌ها', 'value' => '۱۳ شاخص بدنی'],
                        ['title' => 'اتصال', 'value' => 'بلوتوث + اپلیکیشن'],
                    ]],
                ],
            ],
            [
                'sub' => 'عطاری و گیاهان دارویی', 'slug' => 'natural-castor-oil-100ml',
                'name' => 'روغن کرچک طبیعی پرس سرد ۱۰۰ میلی‌لیتری مخصوص مو و پوست',
                'img' => 'castor-oil', 'query' => 'castor oil natural bottle skincare hair product photo',
                'price' => 95000, 'compare' => null, 'stock' => 90, 'special' => false, 'views' => 480,
                'weight_grams' => 150, 'unit' => 'عدد',
                'desc' => 'روغن کرچک پرس سرد بدون افزودنی و پارافین، غنی از اسید ریسینولئیک برای تقویت ریشه مو است. ماساژ هفتگی پوست سر با این روغن، ضخامت و براقیت مو را افزایش می‌دهد. برای ابرو و مژه نیز قابل استفاده است. در بطری شیشه‌ای تیره با قطره‌چکان دقت‌دار عرضه می‌شود.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'نوع', 'value' => 'روغن کرچک پرس سرد'],
                        ['title' => 'حجم', 'value' => '۱۰۰ میلی‌لیتر'],
                        ['title' => 'خالص', 'value' => '۱۰۰٪ بدون افزودنی'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'کاربرد', 'value' => 'مو، ابرو و مژه'],
                        ['title' => 'بسته‌بندی', 'value' => 'شیشه تیره با قطره‌چکان'],
                    ]],
                ],
            ],
        ],
    ],
    [
        'root' => 'کودک و نوزاد و اسباب بازی',
        'products' => [
            [
                'sub' => 'اسباب بازی و سرگرمی', 'slug' => 'lego-classic-480-bricks',
                'name' => 'لگو کلاسیک جعبه اسباب بازی خلاق ۴۸۰ قطعه اصل دانمارک',
                'img' => 'lego-classic', 'query' => 'LEGO classic creative bricks box colorful product photo',
                'price' => 2890000, 'compare' => null, 'stock' => 12, 'special' => false, 'views' => 1250,
                'weight_grams' => 850, 'unit' => 'عدد',
                'desc' => 'جعبه خلاق لگو کلاسیک با ۴۸۰ قطعه رنگی در ۳۵ رنگ مختلف، خلاقیت کودک را بی‌پایان می‌کند. قطعات اصل دانمارک با دقت ۰.۰۰۲ میلی‌متری ساخته می‌شوند و هزاران بار جا زدن را تحمل می‌کنند. دفترچه ایده با ۸ ساخت پیشنهادی همراه جعبه است. مناسب کودکان ۴ سال به بالا و سازگار با همه ست‌های لگو.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'برند', 'value' => 'لگو (LEGO)'],
                        ['title' => 'تعداد قطعات', 'value' => '۴۸۰ قطعه'],
                        ['title' => 'رنج سنی', 'value' => '۴ سال به بالا'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'محل ساخت', 'value' => 'دانمارک'],
                        ['title' => 'سازگاری', 'value' => 'همه ست‌های لگو'],
                    ]],
                ],
            ],
            [
                'sub' => 'لوازم کودک و نوزاد', 'slug' => 'baby-stroller-reversible',
                'name' => 'کالسکه نوزاد دو طرفه مدل سریر با چرخ EVA و فرمان قابل تنظیم',
                'img' => 'baby-stroller', 'query' => 'modern baby stroller pram product photo studio',
                'price' => 8500000, 'compare' => 9400000, 'stock' => 5, 'special' => false, 'views' => 720,
                'weight_grams' => 11500, 'unit' => 'عدد',
                'desc' => 'کالسکه سریر با سیستم دوطرفه، مادر یا پدر را در دید نوزاد قرار می‌دهد. چرخ‌های EVA ضدضربه با سیستم تعلیق، حرکت را حتی روی پله و چمن نرم می‌کنند. پشتی چهار حالته تا حالت کاملاً خوابیده برای نوزاد چند ماهه مناسب است. سبک تاشو با یک دست، در صندوق خودرو جا می‌شود.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'نوع', 'value' => 'کالسکه دوطرفه'],
                        ['title' => 'حداکثر وزن کودک', 'value' => '۱۵ کیلوگرم'],
                        ['title' => 'جنس چرخ', 'value' => 'EVA ضدضربه'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'حالات پشتی', 'value' => '۴ حالت تا خوابیده'],
                        ['title' => 'تاشو', 'value' => 'یک‌دستی'],
                    ]],
                ],
            ],
            [
                'sub' => 'اسباب بازی و سرگرمی', 'slug' => 'nature-jigsaw-puzzle-500',
                'name' => 'پازل ۵۰۰ قطعه منظره طبیعت جنگل مه‌آلود با فریم چوبی هدیه',
                'img' => 'nature-puzzle', 'query' => 'jigsaw puzzle 500 pieces nature landscape product photo',
                'price' => 320000, 'compare' => 380000, 'stock' => 28, 'special' => false, 'views' => 390,
                'weight_grams' => 700, 'unit' => 'عدد',
                'desc' => 'پازل ۵۰۰ قطعه‌ای با تصویر جنگل مه‌آلود، سرگرمی دلپذیری برای خانواده و بزرگسالان است. قطعات مقوای سه لایه با پوشش ضد بازتاب، در نور هم چسبندگی و وضوح دارند. ابعاد نهایی ۵۰×۳۵ سانتی‌متر برای قاب کردن آماده است. فریم چوبی ساده به همراه پازل هدیه داده می‌شود.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'تعداد قطعات', 'value' => '۵۰۰ قطعه'],
                        ['title' => 'ابعاد نهایی', 'value' => '۵۰×۳۵ سانتی‌متر'],
                        ['title' => 'تصویر', 'value' => 'جنگل مه‌آلود'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'همراه محصول', 'value' => 'فریم چوبی هدیه'],
                        ['title' => 'رنج سنی', 'value' => '۹ سال به بالا'],
                    ]],
                ],
            ],
        ],
    ],
    [
        'root' => 'ورزش و سفر',
        'products' => [
            [
                'sub' => 'لوازم ورزشی', 'slug' => 'dumbbell-set-home-gym',
                'name' => 'ست دمبل و هالتر خانگی ۲۰ کیلوگرمی با روکش وینیل',
                'img' => 'home-dumbbells', 'query' => 'dumbbell set home gym vinyl coated fitness product photo',
                'price' => 1850000, 'compare' => null, 'stock' => 14, 'special' => false, 'views' => 980,
                'weight_grams' => 21000, 'unit' => 'دستگاه',
                'desc' => 'ست دمبل ۲۰ کیلوگرمی با صفحات روکش وینیل، برای تمرین قدرتی خانگی طراحی شده است. روکش وینیل از کف و مبلمان در برابر ضربه محافظت می‌کند و صدای برخورد را کم می‌کند. میله هالتر کروم با آج ضد لغزش، تعویض سریع صفحات را ممکن می‌کند. مناسب تمرینات ترکیبی، هوازی و قدرتی برای همه سطوح.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'وزن کل ست', 'value' => '۲۰ کیلوگرم'],
                        ['title' => 'روکش صفحات', 'value' => 'وینیل'],
                        ['title' => 'جنس میله', 'value' => 'فولاد کروم'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'کاربرد', 'value' => 'تمرین قدرتی خانگی'],
                        ['title' => 'محفظه نگهداری', 'value' => 'جعبه پلاستیکی'],
                    ]],
                ],
            ],
            [
                'sub' => 'چمدان مسافرتی', 'slug' => 'abs-travel-suitcase-large',
                'name' => 'چمدان مسافرتی ABS سایز بزرگ ۴ چرخ مدل پرواز رنگ طوسی',
                'img' => 'abs-suitcase', 'query' => 'large hard shell travel suitcase trolley 4 wheels product photo',
                'price' => 4350000, 'compare' => 4950000, 'stock' => 9, 'special' => false, 'views' => 810,
                'weight_grams' => 4200, 'unit' => 'دستگاه',
                'desc' => 'چمدان پرواز با پوسته ABS مقاوم و فنری، برخورد و فشار فرودگاه را به خوبی تحمل می‌کند. چهار چرخ ۳۶۰ درجه‌ای تک‌کار، حرکت صاف در هر جهتی را فراهم می‌کند. قفل TSA گمرکی بدون شکستن قفل بازرسی می‌شود. درهای دوطرفه با زیپ محافظ ضد آب و چمدان داخلی سبک داخلی هدیه است.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'سایز', 'value' => 'بزرگ (۷۵ سانتی‌متر)'],
                        ['title' => 'جنس پوسته', 'value' => 'ABS مقاوم'],
                        ['title' => 'چرخ‌ها', 'value' => '۴ چرخ ۳۶۰ درجه'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'قفل', 'value' => 'TSA گمرکی'],
                        ['title' => 'وزن خالی', 'value' => '۴.۲ کیلوگرم'],
                    ]],
                ],
            ],
            [
                'sub' => 'تجهیزات کمپینگ', 'slug' => 'family-camping-tent-4',
                'name' => 'چادر مسافرتی ۴ نفره دوجداره ضد آب با دکمه فوری بازشو',
                'img' => 'camping-tent', 'query' => 'family camping tent 4 person outdoor waterproof product photo',
                'price' => 5900000, 'compare' => null, 'stock' => 7, 'special' => false, 'views' => 670,
                'weight_grams' => 5200, 'unit' => 'دستگاه',
                'desc' => 'چادر دوجداره ۴ نفره با سیستم بازشوی فوری، در کمتر از ۵ دقیقه آماده اقامت است. پارچه پلی‌استر ۱۹۰T با پوشش PU ضد آب تا ۳۰۰۰ میلی‌متر، باران شدید را مهار می‌کند. تهویه سقفی و پنجره‌های توری از بخار و حشره جلوگیری می‌کنند. بسته‌بندی کم‌حجم با کوله حمل مخصوص عرضه می‌شود.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'ظرفیت', 'value' => '۴ نفر'],
                        ['title' => 'لایه', 'value' => 'دوجداره'],
                        ['title' => 'ضد آب', 'value' => 'پوشش PU ۳۰۰۰ میلی‌متر'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'زمان باز شدن', 'value' => 'کمتر از ۵ دقیقه'],
                        ['title' => 'همراه محصول', 'value' => 'کوله حمل و میخ و بند'],
                    ]],
                ],
            ],
        ],
    ],
    [
        'root' => 'طلا و جواهرات',
        'products' => [
            [
                'sub' => 'زیورآلات طلا', 'slug' => 'gold-necklace-18k-women',
                'name' => 'گردنبند زنانه طلای ۱۸ عیار طرح قطره با زنجیر ایتالیایی',
                'img' => 'gold-necklace', 'query' => '18k gold necklace women pendant elegant jewelry product photo',
                'price' => 45000000, 'compare' => null, 'stock' => 2, 'special' => false, 'views' => 1480,
                'weight_grams' => 30, 'unit' => 'عدد',
                'desc' => 'گردنبند قطره‌ای از طلای ۱۸ عیار با آبکاری رودیوم مقاوم در برابر تیره شدن ساخته شده است. وزن تقریبی ۲.۸۵ گرم با زنجیر ایتالیایی ۴۵ سانتی‌متری عرضه می‌شود. طراحی مینیمال قطره، برای استفاده روزمره و مجالس رسمی مناسب است. به همراه جعبه مخملی و فاکتور رسمی با مهر عیارسنجی ارسال می‌شود.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'عیار', 'value' => '۱۸ عیار (۷۵۰)'],
                        ['title' => 'وزن', 'value' => 'حدود ۲.۸۵ گرم'],
                        ['title' => 'طول زنجیر', 'value' => '۴۵ سانتی‌متر'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'همراه محصول', 'value' => 'جعبه مخملی و فاکتور رسمی'],
                        ['title' => 'مناسب برای', 'value' => 'روزمره و مجالس'],
                    ]],
                ],
            ],
            [
                'sub' => 'سکه طلا', 'slug' => 'bahar-azadi-full-coin',
                'name' => 'سکه تمام بهار آزادی طرح جدید امامی سال ۱۴۰۴ پلمپ بانک مرکزی',
                'img' => 'gold-coin', 'query' => 'iranian gold coin bahar azadi product photo',
                'price' => 68000000, 'compare' => 71500000, 'stock' => 3, 'special' => false, 'views' => 1980,
                'weight_grams' => 40, 'unit' => 'عدد',
                'desc' => 'سکه تمام بهار آزادی طرح امامی با پلمپ نهایت بانک مرکزی، مطمئن‌ترین روش پس‌انداز طلایی است. سال ضرب ۱۴۰۴ با کیفیت ضرب عالی و پلمپ سالم عرضه می‌شود. به همراه بسته‌بندی پلمپ اورجینال و قابل ارجاع به بازار سکه تحویل داده می‌شود. ارسال با بیمه کامل حمل انجام می‌گیرد.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'نوع سکه', 'value' => 'تمام بهار آزادی'],
                        ['title' => 'طرح', 'value' => 'امامی'],
                        ['title' => 'سال ضرب', 'value' => '۱۴۰۴'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'پلمپ', 'value' => 'نهایت بانک مرکزی'],
                        ['title' => 'ارسال', 'value' => 'بیمه کامل حمل'],
                    ]],
                ],
            ],
            [
                'sub' => 'شمش طلا', 'slug' => 'gold-bar-1gram-999',
                'name' => 'شمش طلای ۱ گرمی عیار ۹۹۹.۹ با کیس ارجینال بین‌المللی',
                'img' => 'gold-bar', 'query' => '1 gram gold bullion bar 999.9 product photo',
                'price' => 8900000, 'compare' => null, 'stock' => 10, 'special' => false, 'views' => 1240,
                'weight_grams' => 25, 'unit' => 'عدد',
                'desc' => 'شمش طلای ۱ گرمی با خلوص ۹۹۹.۹ (۲۴ عیار) به همراه کیس ارجینال و شماره سریال یکتا عرضه می‌شود. ابعاد کوچک شمش، سرمایه‌گذاری طلایی با ورود کم را ممکن می‌کند. آنالیز تضمین خلوص به همراه شمش ارائه می‌شود. مناسب هدیه مناسبتی و شروع سبد سرمایه‌گذاری طلا.',
                'specs' => [
                    ['name' => 'مشخصات کلی', 'items' => [
                        ['title' => 'وزن', 'value' => '۱ گرم'],
                        ['title' => 'خلوص', 'value' => '۹۹۹.۹ (۲۴ عیار)'],
                        ['title' => 'همراه محصول', 'value' => 'کیس ارجینال و آنالیز'],
                    ]],
                    ['name' => 'سایر ویژگی‌ها', 'items' => [
                        ['title' => 'شماره سریال', 'value' => 'یکتا و قابل رهگیری'],
                        ['title' => 'مناسب برای', 'value' => 'سرمایه‌گذاری و هدیه'],
                    ]],
                ],
            ],
        ],
    ],
];
