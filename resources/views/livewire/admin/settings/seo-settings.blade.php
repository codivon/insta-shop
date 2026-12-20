<div class="ip-fade-up space-y-4">

    {{-- ── flash ── --}}
    @if (session('admin-seo-flash'))
        <div class="flex items-center gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-300" x-data x-init="setTimeout(() => $el.remove(), 4000)">
            <x-icon name="circle-check" class="size-4.5 shrink-0" />
            {{ session('admin-seo-flash') }}
        </div>
    @endif

    <form wire:submit="save" class="space-y-4" x-data="{ desc: { home: {{ mb_strlen($homeDescription) }}, shop: {{ mb_strlen($shopDescription) }}, product: {{ mb_strlen($productDescription) }}, cats: {{ mb_strlen($categoriesDescription) }} } }">

        {{-- ─────────── ۱) متای صفحات ─────────── --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800">
            <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/50">
                <x-icon name="home" class="size-4.5 text-primary-600 dark:text-primary-400" />
                <h3 class="text-[13px] font-bold">سئوی اختصاصی صفحات فروشگاه</h3>
                <span class="ms-auto text-[10px] font-semibold text-slate-400">عنوان و توضیح هر صفحه — خالی بگذارید تا پیش‌فرض استفاده شود</span>
            </div>
            <div class="space-y-4 p-4">

                {{-- home --}}
                <div class="rounded-xl border border-slate-200 p-3.5 dark:border-slate-800">
                    <p class="mb-3 flex items-center gap-1.5 text-xs font-black">
                        <x-icon name="store" class="size-4 text-primary-600 dark:text-primary-400" />
                        صفحهٔ اصلی فروشگاه
                    </p>
                    <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold">عنوان (Title)</label>
                            <input type="text" wire:model="homeTitle" placeholder="{{ \App\Support\Theme::resolve()['app_name'] }} — فروشگاه اینترنتی"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                            @error('homeTitle') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 flex items-center justify-between text-xs font-semibold">
                                توضیح (Description)
                                <span class="text-[10px] font-normal text-slate-400"><span x-text="desc.home"></span>/۱۵۰ کاراکتر</span>
                            </label>
                            <textarea rows="3" wire:model="homeDescription" x-on:input="desc.home = $el.value.length" placeholder="خرید آنلاین با بهترین قیمت از فروشگاه‌های معتبر…"
                                      class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                            @error('homeDescription') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- storefront template --}}
                <div class="rounded-xl border border-slate-200 p-3.5 dark:border-slate-800">
                    <p class="mb-3 flex items-center gap-1.5 text-xs font-black">
                        <x-icon name="store" class="size-4 text-primary-600 dark:text-primary-400" />
                        قالب صفحهٔ فروشگاه‌ها (پروفایل فروشنده)
                    </p>
                    <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold">عنوان (Title)</label>
                            <input type="text" wire:model="shopTitle"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                            @error('shopTitle') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 flex items-center justify-between text-xs font-semibold">
                                توضیح (Description)
                                <span class="text-[10px] font-normal text-slate-400"><span x-text="desc.shop"></span>/۱۵۰ کاراکتر</span>
                            </label>
                            <textarea rows="3" wire:model="shopDescription" x-on:input="desc.shop = $el.value.length"
                                      class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                            @error('shopDescription') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- product template --}}
                <div class="rounded-xl border border-slate-200 p-3.5 dark:border-slate-800">
                    <p class="mb-3 flex items-center gap-1.5 text-xs font-black">
                        <x-icon name="package" class="size-4 text-primary-600 dark:text-primary-400" />
                        قالب صفحهٔ محصولات
                    </p>
                    <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold">عنوان (Title)</label>
                            <input type="text" wire:model="productTitle"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                            @error('productTitle') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 flex items-center justify-between text-xs font-semibold">
                                توضیح (Description)
                                <span class="text-[10px] font-normal text-slate-400"><span x-text="desc.product"></span>/۱۵۰ کاراکتر</span>
                            </label>
                            <textarea rows="3" wire:model="productDescription" x-on:input="desc.product = $el.value.length"
                                      class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                            @error('productDescription') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- categories --}}
                <div class="rounded-xl border border-slate-200 p-3.5 dark:border-slate-800">
                    <p class="mb-3 flex items-center gap-1.5 text-xs font-black">
                        <x-icon name="layout-grid" class="size-4 text-primary-600 dark:text-primary-400" />
                        صفحهٔ دسته‌بندی‌ها
                    </p>
                    <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold">عنوان (Title)</label>
                            <input type="text" wire:model="categoriesTitle"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                            @error('categoriesTitle') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 flex items-center justify-between text-xs font-semibold">
                                توضیح (Description)
                                <span class="text-[10px] font-normal text-slate-400"><span x-text="desc.cats"></span>/۱۵۰ کاراکتر</span>
                            </label>
                            <textarea rows="3" wire:model="categoriesDescription" x-on:input="desc.cats = $el.value.length"
                                      class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                            @error('categoriesDescription') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <p class="rounded-xl bg-slate-50 p-3 text-[10px] leading-5 text-slate-400 dark:bg-slate-800/60">
                    در قالب‌ها از این متغیرها استفاده کنید:
                    <span class="font-mono font-bold" dir="ltr">{shop}</span> نام فروشگاه،
                    <span class="font-mono font-bold" dir="ltr">{product}</span> نام محصول،
                    <span class="font-mono font-bold" dir="ltr">{price}</span> قیمت،
                    <span class="font-mono font-bold" dir="ltr">{app}</span> نام سایت.
                    اگر عنوان/توضیح اختصاصی یک محصول در فرم محصول ثبت شده باشد، بر این قالب اولویت دارد.
                </p>
            </div>
        </section>

        {{-- ─────────── ۲) تأیید مالکیت ─────────── --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800">
            <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/50">
                <x-icon name="shield" class="size-4.5 text-primary-600 dark:text-primary-400" />
                <h3 class="text-[13px] font-bold">تأیید مالکیت (ابزارهای وبمسترن)</h3>
                <span class="ms-auto text-[10px] font-semibold text-slate-400">فقط مقدار content هر تگ را وارد کنید — متا به‌طور خودکار در head همهٔ صفحات قرار می‌گیرد.</span>
            </div>
            <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-3">
                <div>
                    <label class="mb-1.5 block text-xs font-bold" dir="ltr">Google Search Console</label>
                    <input type="text" dir="ltr" wire:model="webmasterGoogle"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 font-mono text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                    <p class="mt-1.5 text-[10px] text-slate-400">مقدار content از تگ <span dir="ltr" class="font-mono">google-site-verification</span></p>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-bold" dir="ltr">Bing Webmaster</label>
                    <input type="text" dir="ltr" wire:model="webmasterBing"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 font-mono text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                    <p class="mt-1.5 text-[10px] text-slate-400">مقدار content از تگ <span dir="ltr" class="font-mono">msvalidate.01</span></p>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-bold" dir="ltr">Yandex Webmaster</label>
                    <input type="text" dir="ltr" wire:model="webmasterYandex"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 font-mono text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                    <p class="mt-1.5 text-[10px] text-slate-400">مقدار content از تگ <span dir="ltr" class="font-mono">yandex-verification</span></p>
                </div>
            </div>
        </section>

        {{-- ─────────── ۳) Google Analytics ─────────── --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800">
            <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/50">
                <x-icon name="chart" class="size-4.5 text-primary-600 dark:text-primary-400" />
                <h3 class="text-[13px] font-bold">Google Analytics</h3>
            </div>
            <div class="space-y-3 p-4">
                <div class="max-w-md">
                    <label class="mb-1.5 block text-xs font-bold">شناسهٔ اندازه‌گیری (GA4 یا GTM)</label>
                    <input type="text" dir="ltr" wire:model="analyticsId" placeholder="GTM-WH4EWRKS"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 font-mono text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                    @error('analyticsId') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    <p class="mt-1.5 text-[10px] leading-5 text-slate-400">یا فقط شناسهٔ <span dir="ltr" class="font-mono">G-XXXXXXXXXX</span> برای GA4 و <span dir="ltr" class="font-mono">GTM-XXXXXXX</span> برای Tag Manager — با یا بدون تگ <span dir="ltr" class="font-mono">&lt;script&gt;</span>؛ از پنل گوگل کپی کنید و همین‌جا بچسبانید.</p>
                </div>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-3 text-[11px] font-semibold leading-6 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                    تگ GA/GTM بلافاصله پس از ذخیره روی همهٔ صفحات عمومی سایت (لندینگ، فروشگاه‌ها، محصولات) فعال می‌شود.
                </div>
            </div>
        </section>

        {{-- ─────────── ۴) خزنده‌های هوش مصنوعی ─────────── --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800">
            <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/50">
                <x-icon name="cpu" class="size-4.5 text-primary-600 dark:text-primary-400" />
                <h3 class="text-[13px] font-bold">خزنده‌های هوش مصنوعی (AI)</h3>
                <span class="ms-auto text-[10px] font-semibold text-slate-400">برای این‌که بگذارید در پاسخ‌های هوش مصنوعی (مثل ChatGPT، Perplexity، Claude) دیده شوید — مجاز/غیرمجاز هر ربات در robots.txt اعمال می‌شود</span>
            </div>
            <div class="p-4">
                <div class="mb-3 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 text-[11px] leading-6 font-semibold text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                    خزنده‌های AI محتوای سایت را می‌خوانند و در پاسخ‌هایشان نمایش می‌دهند؛ مجاز بودن آنها یعنی بیشتر دیده‌شدن برند شما در پاسخ‌های ابزارهای AI. این فایل همان لحظه در robots.txt اعمال می‌شود.
                </div>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                    @foreach ($aiBots as $bot => $allowed)
                        <label wire:key="ai-bot-{{ $loop->index }}" class="flex items-center justify-between gap-2 rounded-xl border border-slate-200 p-3 transition dark:border-slate-800 {{ $allowed ? 'bg-white' : 'bg-slate-50 dark:bg-slate-800/60' }}">
                            <span class="min-w-0">
                                <span class="block font-mono text-xs font-bold" dir="ltr">{{ $bot }}</span>
                                <span class="block text-[10px] text-slate-400">{{ $allowed ? 'مجاز' : 'مسدود' }}</span>
                            </span>
                            <label class="inline-flex shrink-0 cursor-pointer items-center">
                                {{-- wire:model (نه live): ذخیره با دکمهٔ ذخیره؛ live کل صفحه را رندر مجدد می‌کرد (v0.48.0) --}}
                                <input type="checkbox" class="peer sr-only" wire:model="aiBots.{{ $bot }}" aria-label="{{ $bot }}">
                                <span class="relative inline-flex h-6 w-11 items-center rounded-full bg-slate-300 transition-colors duration-300 after:absolute after:start-0.5 after:top-1/2 after:size-5 after:-translate-y-1/2 after:rounded-full after:bg-white after:shadow-md after:transition-all after:duration-300 peer-checked:bg-emerald-600 peer-checked:after:start-[calc(100%-1.375rem)] dark:bg-slate-700"></span>
                            </label>
                        </label>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ─────────── ۵) سایت‌مپ و llms.txt ─────────── --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800">
            <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/50">
                <x-icon name="file-text" class="size-4.5 text-primary-600 dark:text-primary-400" />
                <h3 class="text-[13px] font-bold">سایت‌مپ و llms.txt</h3>
                <span class="ms-auto text-[10px] font-semibold text-slate-400">تغییر فقط پس از ذخیره اعمال می‌شود (کش ۳۰ دقیقه‌ای)</span>
            </div>
            <div class="space-y-3 p-4">
                <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-3.5 dark:border-slate-800">
                        <span class="min-w-0">
                            <span class="flex items-center gap-2 text-[13px] font-bold">سایت‌مپ (sitemap.xml)</span>
                            <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-400">همهٔ صفحات اصلی + فروشگاه‌ها و محصولات منتشرشده با تاریخ آخرین بروزرسانی.</span>
                            <a href="{{ url('/sitemap.xml') }}" target="_blank" rel="noopener" class="mt-1 inline-flex items-center gap-1 text-[10px] font-bold text-primary-600 dark:text-primary-400">sitemap.xml <x-icon name="external-link" class="size-3" /></a>
                        </span>
                        <label class="inline-flex shrink-0 cursor-pointer items-center">
                            <input type="checkbox" class="peer sr-only" wire:model="sitemapEnabled" aria-label="سایت‌مپ">
                            <span class="relative inline-flex h-6 w-11 items-center rounded-full bg-slate-300 transition-colors duration-300 after:absolute after:start-0.5 after:top-1/2 after:size-5 after:-translate-y-1/2 after:rounded-full after:bg-white after:shadow-md after:transition-all after:duration-300 peer-checked:bg-emerald-600 peer-checked:after:start-[calc(100%-1.375rem)] dark:bg-slate-700"></span>
                        </label>
                    </div>

                    <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-3.5 dark:border-slate-800">
                        <span class="min-w-0">
                            <span class="flex items-center gap-2 text-[13px] font-bold">llms.txt (پرای AI)</span>
                            <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-400">خلاصهٔ ساخت + فهرست کامل پیوندها برای مدل‌های هوش مصنوعی.</span>
                            <a href="{{ url('/llms.txt') }}" target="_blank" rel="noopener" class="mt-1 inline-flex items-center gap-1 text-[10px] font-bold text-primary-600 dark:text-primary-400">llms.txt <x-icon name="external-link" class="size-3" /></a>
                        </span>
                        <label class="inline-flex shrink-0 cursor-pointer items-center">
                            <input type="checkbox" class="peer sr-only" wire:model="llmsEnabled" aria-label="llms.txt">
                            <span class="relative inline-flex h-6 w-11 items-center rounded-full bg-slate-300 transition-colors duration-300 after:absolute after:start-0.5 after:top-1/2 after:size-5 after:-translate-y-1/2 after:rounded-full after:bg-white after:shadow-md after:transition-all after:duration-300 peer-checked:bg-emerald-600 peer-checked:after:start-[calc(100%-1.375rem)] dark:bg-slate-700"></span>
                        </label>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 p-3.5 dark:border-slate-800 @unless($llmsEnabled) opacity-60 @endunless">
                    <label class="mb-1.5 block text-xs font-bold">متن سفارشی llms.txt (اختیاری)</label>
                    <textarea rows="5" wire:model="llmsCustom" placeholder="# نام سایت&#10;&#10;> توضیح کوتاه سایت…&#10;&#10;## بخش‌ها&#10;- [محصولات](آدرس)…"
                              class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 font-mono text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                    <p class="mt-1.5 text-[10px] text-slate-400">خالی = ساخت خودکار (سایت‌مپ، فروشگاه‌ها، توضیح سایت). اگر خودتان بنویسید، فورمت استاندارد llms.txt رعایت کنید.</p>
                    @error('llmsCustom') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-3.5 dark:border-slate-800">
                    <span class="min-w-0">
                        <span class="text-[13px] font-bold">داده‌های ساختیافته (JSON-LD)</span>
                        <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-400">اسکیمای WebSite/Organization در صفحات اصلی + Product و Breadcrumb در صفحهٔ محصول و فروشگاه — مهم‌ترین ابزار برای نتایج غنی گوگل.</span>
                    </span>
                    <label class="inline-flex shrink-0 cursor-pointer items-center">
                        <input type="checkbox" class="peer sr-only" wire:model="schemaEnabled" aria-label="داده‌های ساختیافته">
                        <span class="relative inline-flex h-6 w-11 items-center rounded-full bg-slate-300 transition-colors duration-300 after:absolute after:start-0.5 after:top-1/2 after:size-5 after:-translate-y-1/2 after:rounded-full after:bg-white after:shadow-md after:transition-all after:duration-300 peer-checked:bg-emerald-600 peer-checked:after:start-[calc(100%-1.375rem)] dark:bg-slate-700"></span>
                    </label>
                </div>

                <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-3.5 dark:border-slate-800">
                    <span class="min-w-0">
                        <span class="text-[13px] font-bold">noindex صفحات داخلی</span>
                        <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-400">سبد خرید، پرداخت، سفارش‌ها، پروفایل و ورود از نتایج گوگل خارج می‌مانند (توصیه‌شده).</span>
                    </span>
                    <label class="inline-flex shrink-0 cursor-pointer items-center">
                        <input type="checkbox" class="peer sr-only" wire:model="noindexInternal" aria-label="noindex صفحات داخلی">
                        <span class="relative inline-flex h-6 w-11 items-center rounded-full bg-slate-300 transition-colors duration-300 after:absolute after:start-0.5 after:top-1/2 after:size-5 after:-translate-y-1/2 after:rounded-full after:bg-white after:shadow-md after:transition-all after:duration-300 peer-checked:bg-emerald-600 peer-checked:after:start-[calc(100%-1.375rem)] dark:bg-slate-700"></span>
                    </label>
                </div>

                {{-- og image --}}
                <div class="rounded-xl border border-slate-200 p-3.5 dark:border-slate-800">
                    <p class="text-[13px] font-bold">تصویر اشتراک‌گذاری (og:image)</p>
                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">تصویری که در تلگرام، واتس‌اپ و شبکه‌های اجتماعی کنار لینک سایت نمایش داده می‌شود (پیشنهاد: 1200×630).</p>
                    <div class="mt-2 flex items-center gap-3">
                        <input type="file" accept="image/png,image/jpeg,image/webp" wire:model="ogImage"
                               class="w-full max-w-sm rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-xs shadow-sm file:me-3 file:rounded-lg file:border-0 file:bg-primary-600 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-white dark:border-slate-700 dark:bg-slate-950">
                        @if (\App\Support\Seo::ogImage())
                            <img src="{{ \App\Support\Seo::ogImage() }}" alt="og:image فعلی" class="h-14 rounded-xl border border-slate-200 object-cover dark:border-slate-700">
                        @endif
                    </div>
                    @error('ogImage') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        {{-- ─────────── ۶) سئوی محصولات و دسته‌ها (میان‌بر) ─────────── --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800">
            <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/50">
                <x-icon name="sparkles" class="size-4.5 text-primary-600 dark:text-primary-400" />
                <h3 class="text-[13px] font-bold">سئو خودکار محصولات و دسته‌ها و قالب‌ها</h3>
                <span class="ms-auto text-[10px] font-semibold text-slate-400">عنوان و توضیح متای اختصاصی هر محصول در فرم ویرایش خود آن محصول/دسته/قالب در پنل قرار می‌گیرد.</span>
            </div>
            <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-3">
                <a href="{{ route('admin.products') }}" class="flex items-center gap-3 rounded-xl border border-slate-200 p-3.5 transition hover:border-primary-300 hover:bg-primary-50/40 dark:border-slate-800 dark:hover:bg-primary-950/20">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-300">
                        <x-icon name="package" class="size-5" />
                    </span>
                    <span class="min-w-0">
                        <span class="block text-xs font-bold">محصولات</span>
                        <span class="block text-[10px] text-slate-400">سئوی خودکار + فیلد اختصاصی در فرم مدیریت</span>
                    </span>
                </a>
                <a href="{{ route('admin.shops') }}" class="flex items-center gap-3 rounded-xl border border-slate-200 p-3.5 transition hover:border-primary-300 hover:bg-primary-50/40 dark:border-slate-800 dark:hover:bg-primary-950/20">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-950/40 dark:text-sky-300">
                        <x-icon name="store" class="size-5" />
                    </span>
                    <span class="min-w-0">
                        <span class="block text-xs font-bold">فروشگاه‌ها</span>
                        <span class="block text-[10px] text-slate-400">از قالب بالا + صفحهٔ اختصاصی هر فروشنده</span>
                    </span>
                </a>
                <a href="{{ route('admin.categories') }}" class="flex items-center gap-3 rounded-xl border border-slate-200 p-3.5 transition hover:border-primary-300 hover:bg-primary-50/40 dark:border-slate-800 dark:hover:bg-primary-950/20">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-violet-50 text-violet-600 dark:bg-violet-950/40 dark:text-violet-300">
                        <x-icon name="layout-grid" class="size-5" />
                    </span>
                    <span class="min-w-0">
                        <span class="block text-xs font-bold">دسته‌بندی‌ها</span>
                        <span class="block text-[10px] text-slate-400">از فیلد «دسته‌بندی‌ها» بالای همین صفحه</span>
                    </span>
                </a>
            </div>
        </section>

        <div class="flex items-center gap-3">
            <button type="submit" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 rounded-xl bg-primary-600 px-5 py-2.5 text-sm font-bold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 disabled:opacity-50">
                <x-icon name="check" class="size-4" />
                ذخیره تنظیمات سئو
                <span wire:loading wire:target="save" class="inline-block size-3.5 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
            </button>
            <p class="text-[10px] text-slate-400">تغییرات متا و robots.txt بلافاصله روی سایت اعمال می‌شوند.</p>
        </div>
    </form>
</div>
