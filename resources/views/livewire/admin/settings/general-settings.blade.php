<div class="ip-fade-up space-y-5">


    {{-- ── ONE unified section ── --}}
    <form wire:submit="save" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 dark:border-slate-800 dark:bg-slate-900">

        <div class="flex items-center gap-2.5">
            <span class="grid size-9 place-items-center rounded-xl bg-primary-600/10 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                <x-icon name="settings" class="size-4.5" />
            </span>
            <div>
                <h2 class="text-sm font-extrabold">تنظیمات عمومی سایت</h2>
                <p class="mt-0.5 text-[11px] text-slate-400">عنوان، لوگو، فاوآیکون، سئو و اطلاعات تماس — همه در یک‌جا</p>
            </div>
        </div>

        <div class="mt-5 space-y-5">

            {{-- site title --}}
            <label class="block">
                <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">عنوان سایت <span class="text-rose-500">*</span></span>
                <input type="text" wire:model="appName"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm shadow-sm transition focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800"
                       placeholder="مثلاً: فروشگاه اینستاگرامی من">
                @error('appName') <span class="mt-1 block text-[10px] text-rose-500">{{ $message }}</span> @enderror
            </label>

            {{-- logo + favicon --}}
            <div class="grid gap-4 lg:grid-cols-2">

                {{-- logo upload --}}
                <div class="rounded-2xl border border-dashed border-slate-300 p-4 dark:border-slate-700">
                    <div class="flex items-start gap-4">
                        <div class="grid size-20 shrink-0 place-items-center overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                            @if (is_object($logo))
                                <img src="{{ $logo->temporaryUrl() }}" alt="پیش‌نمایش لوگوی جدید" class="size-full object-contain">
                            @elseif (\App\Support\Branding::logoUrl())
                                <img src="{{ \App\Support\Branding::logoUrl() }}" alt="لوگوی سایت" class="size-full object-contain">
                            @else
                                <x-icon name="image" class="size-8 text-slate-300" />
                            @endif
                        </div>
                        <div class="flex-1">
                            <span class="block text-xs font-bold">لوگوی سایت</span>
                            <span class="mt-0.5 block text-[10px] leading-5 text-slate-400">PNG، JPG، WEBP یا SVG — حداکثر ۲ مگابایت. مربع با پس‌زمینه شفاف بهترین نمایش را دارد.</span>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-primary-300 px-3 py-2 text-[11px] font-bold text-primary-700 transition hover:bg-primary-50 dark:border-primary-800 dark:text-primary-300 dark:hover:bg-primary-950/40">
                                    <x-icon name="upload" class="size-3.5" />
                                    انتخاب لوگو
                                    <input type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="hidden">
                                </label>
                                @if (\App\Support\Branding::logoUrl() || is_object($logo))
                                    <button type="button" wire:click="removeLogo" wire:loading.attr="disabled"
                                            class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 px-3 py-2 text-[11px] font-bold text-rose-600 transition hover:bg-rose-50 dark:border-rose-900 dark:hover:bg-rose-950/40">
                                        <x-icon name="trash" class="size-3.5" />
                                        حذف
                                    </button>
                                @endif
                            </div>
                            <x-upload-progress target="logo" label="در حال آپلود لوگو" />
                            @error('logo') <span class="mt-1 block text-[10px] text-rose-500">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                {{-- favicon upload --}}
                <div class="rounded-2xl border border-dashed border-slate-300 p-4 dark:border-slate-700">
                    <div class="flex items-start gap-4">
                        <div class="grid size-20 shrink-0 place-items-center overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                            @if (is_object($favicon))
                                <img src="{{ $favicon->temporaryUrl() }}" alt="پیش‌نمایش فاوآیکون جدید" class="size-full object-contain">
                            @elseif (\App\Support\Branding::faviconUrl())
                                <img src="{{ \App\Support\Branding::faviconUrl() }}" alt="فاوآیکون سایت" class="size-full object-contain">
                            @else
                                <x-icon name="globe" class="size-8 text-slate-300" />
                            @endif
                        </div>
                        <div class="flex-1">
                            <span class="block text-xs font-bold">فاوآیکون (آیکون تب مرورگر)</span>
                            <span class="mt-0.5 block text-[10px] leading-5 text-slate-400">PNG، ICO یا SVG — مربعی ۵۱۲×۵۱۲ توصیه می‌شود. حداکثر ۱ مگابایت.</span>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-primary-300 px-3 py-2 text-[11px] font-bold text-primary-700 transition hover:bg-primary-50 dark:border-primary-800 dark:text-primary-300 dark:hover:bg-primary-950/40">
                                    <x-icon name="upload" class="size-3.5" />
                                    انتخاب فاوآیکون
                                    <input type="file" wire:model="favicon" accept="image/png,image/jpeg,image/webp,image/svg+xml,image/x-icon" class="hidden">
                                </label>
                                @if (\App\Support\Branding::faviconUrl() || is_object($favicon))
                                    <button type="button" wire:click="removeFavicon" wire:loading.attr="disabled"
                                            class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 px-3 py-2 text-[11px] font-bold text-rose-600 transition hover:bg-rose-50 dark:border-rose-900 dark:hover:bg-rose-950/40">
                                        <x-icon name="trash" class="size-3.5" />
                                        حذف
                                    </button>
                                @endif
                            </div>
                            <x-upload-progress target="favicon" label="در حال آپلود فاوآیکون" />
                            @error('favicon') <span class="mt-1 block text-[10px] text-rose-500">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- v0.51.0 — brand asset downloads (logo/favicon packs) --}}
            <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                <div class="flex items-center gap-2">
                    <span class="grid size-9 place-items-center rounded-xl bg-primary-600/10 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                        <x-icon name="download" class="size-4.5" />
                    </span>
                    <div>
                        <span class="block text-xs font-bold">دانلود فایل‌های برند</span>
                        <span class="mt-0.5 block text-[10px] leading-5 text-slate-400">برای استفاده در اینستاگرام، مرورگر و سایر سرویس‌ها — آخرین نسخهٔ لوگو و آیکون‌های رسمی سایت.</span>
                    </div>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6">
                    @foreach ([
                        ['label' => 'لوگو (SVG)', 'href' => '/images/logo.svg'],
                        ['label' => 'فاوآیکون SVG', 'href' => '/favicon.svg'],
                        ['label' => 'فاوآیکون ICO', 'href' => '/favicon.ico'],
                        ['label' => 'iOS 180px', 'href' => '/apple-touch-icon.png'],
                        ['label' => 'آیکون 512px', 'href' => '/icon-512.png'],
                        ['label' => 'آیکون 192px', 'href' => '/icon-192.png'],
                    ] as $asset)
                        <a href="{{ $asset['href'] }}" download
                           class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-[11px] font-bold text-slate-600 transition hover:border-primary-300 hover:text-primary-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-primary-800 dark:hover:text-primary-300">
                            <x-icon name="download" class="size-3.5" />
                            {{ $asset['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- meta description --}}
            <label class="block">
                <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">توضیحات متا (SEO)</span>
                <textarea rows="3" wire:model="metaDescription"
                          class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs shadow-sm transition focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800"
                          placeholder="معرفی کوتاه سایت برای موتورهای جست‌وجو"></textarea>
                @error('metaDescription') <span class="mt-1 block text-[10px] text-rose-500">{{ $message }}</span> @enderror
            </label>

            {{-- contact --}}
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">شماره تماس فروشگاه</span>
                    <input type="text" dir="ltr" wire:model="storePhone"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs shadow-sm transition focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800"
                           placeholder="02112345678">
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">آیدی اینستاگرام فروشگاه</span>
                    <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 shadow-sm transition focus-within:border-primary-500 focus-within:bg-white dark:border-slate-700 dark:bg-slate-800">
                        <x-icon name="instagram" class="size-4 shrink-0 text-slate-400" />
                        <input type="text" dir="ltr" wire:model="storeInstagram"
                               class="w-full bg-transparent py-2.5 text-xs focus:outline-none"
                               placeholder="myshop">
                    </div>
                    @error('storeInstagram') <span class="mt-1 block text-[10px] text-rose-500">{{ $message }}</span> @enderror
                </label>
            </div>

            {{-- ── بنر «فروشنده شو» (v0.49.0) — the /shop recruit banner ── --}}
            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 dark:border-slate-700 dark:bg-slate-800/50">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h4 class="text-xs font-extrabold text-slate-700 dark:text-slate-200">بنر دعوت به فروشندگی (صفحهٔ فروشگاه)</h4>
                        <p class="mt-1 text-[10px] leading-5 text-slate-400">
                            یک نوار دعوت در بالای صفحهٔ فروشگاه اپ مشتری نمایش داده می‌شود که بازدیدکننده را به ساخت فروشگاه اینستاگرامی تشویق می‌کند و با کلیک، به صفحهٔ ثبت‌نام فروشنده می‌رود.
                        </p>
                    </div>
                    <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                        <input type="checkbox" wire:model.live="sellerCtaEnabled" class="peer sr-only">
                        <span class="h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-primary-600 dark:bg-slate-700"></span>
                        <span class="absolute start-0.5 top-0.5 size-5 rounded-full bg-white shadow transition peer-checked:start-[1.375rem]"></span>
                        <span class="sr-only">نمایش بنر دعوت به فروشندگی</span>
                    </label>
                </div>

                @if ($sellerCtaEnabled)
                    <div class="mt-3">
                        <label class="mb-1.5 block text-[11px] font-bold text-slate-500 dark:text-slate-400">متن بنر</label>
                        <input type="text" wire:model="sellerCtaText" maxlength="120"
                               placeholder="فروشنده شو — فروشگاه اینستاگرامی خودت را بساز"
                               class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                        {{-- live mini-preview — the admin sees exactly how the strip
                             will look on /shop (same gradient/icon, 1:1) --}}
                        <div class="mt-2 flex items-center justify-between rounded-2xl bg-gradient-to-l from-fuchsia-600 via-primary-600 to-orange-500 px-3.5 py-2.5 text-white shadow-lg shadow-primary-500/25">
                            <span class="text-[11px] font-extrabold">{{ $sellerCtaText !== '' ? $sellerCtaText : 'متن بنر در این‌جا نمایش داده می‌شود…' }}</span>
                            <x-icon name="chevron-left" class="size-4 shrink-0 opacity-90" />
                        </div>
                        <p class="mt-1.5 text-[10px] font-medium leading-4 text-slate-400 dark:text-slate-500">
                            هدف کلیک: صفحهٔ ثبت‌نام فروشنده (/seller/login?mode=register) — بنر برای فروشندگای واردشده نمایش داده نمی‌شود.
                        </p>
                        @error('sellerCtaText') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </div>
                @else
                    <p class="mt-2 flex items-start gap-2 rounded-lg bg-slate-100/80 px-3 py-2 text-[10px] font-semibold leading-5 text-slate-500 dark:bg-slate-900/60 dark:text-slate-400">
                        <x-icon name="info" class="mt-0.5 size-3.5 shrink-0 text-primary-500" />
                        <span>بنر مخفی است (پیش‌فرض) — با روشن‌کردن کلید، متن را وارد کنید تا در صفحهٔ فروشگاه نمایش داده شود.</span>
                    </p>
                @endif
            </div>

            {{-- ── قاعدهٔ انتخاب پیش‌فرض فروشنده (v0.80.0) — صفحهٔ محصول ── --}}
            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 dark:border-slate-700 dark:bg-slate-800/50">
                <h4 class="text-xs font-extrabold text-slate-700 dark:text-slate-200">قاعدهٔ انتخاب پیش‌فرض فروشنده در صفحهٔ محصول</h4>
                <p class="mt-1 text-[10px] leading-5 text-slate-400">
                    وقتی یک کالا (یا یک ترکیبِ تنوع مثل «رنگ مشکی + گارانتی شرکتی») چند فروشنده دارد، این قاعده تعیین می‌کند کدام پیشنهاد به‌صورت پیش‌فرض روی کادر قیمت نمایش داده شود. همهٔ فروشندگانِ همان تنوع در بخش «فروشندگان این تنوع» (زیر کادر قیمت) لیست می‌شوند و مشتری می‌تواند پیشنهاد فروشندهٔ دیگری را انتخاب کند.
                </p>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <label class="block">
                        <span class="mb-1.5 block text-[11px] font-bold text-slate-500 dark:text-slate-400">مبنای انتخاب پیش‌فرض</span>
                        <select wire:model="defaultOfferRule"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-bold outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                            @foreach (\App\Support\OfferRules::RULES as $ruleKey => $ruleLabel)
                                <option value="{{ $ruleKey }}">{{ $ruleLabel }}</option>
                            @endforeach
                        </select>
                        @error('defaultOfferRule') <span class="mt-1 block text-[10px] text-rose-500">{{ $message }}</span> @enderror
                    </label>
                    <div class="flex items-end">
                        <p class="flex w-full items-start gap-2 rounded-lg bg-slate-100/80 px-3 py-2 text-[10px] font-semibold leading-5 text-slate-500 dark:bg-slate-900/60 dark:text-slate-400">
                            <x-icon name="info" class="mt-0.5 size-3.5 shrink-0 text-primary-500" />
                            <span>در همهٔ قواعد، پیشنهادِ «موجود» بر «ناموجود» ترجیح دارد؛ فروشگاه منتخب و امتیاز فروشنده از صفحهٔ فروشگاه در پنل مدیریت تنظیم می‌شود.</span>
                        </p>
                    </div>
                </div>
            </div>

            {{-- save --}}
            <div class="flex justify-end border-t border-slate-100 pt-4 dark:border-slate-800">
                <button type="submit" wire:loading.attr="disabled"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary-600 px-6 py-3 text-sm font-bold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 disabled:opacity-50">
                    <span wire:loading wire:target="save" class="inline-block size-4 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                    <span wire:loading.remove wire:target="save"><x-icon name="check" class="size-4" /></span>
                    ذخیره تنظیمات عمومی
                </button>
            </div>
        </div>
    </form>
</div>
