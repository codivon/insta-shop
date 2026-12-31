<div class="ip-fade-up">
    {{-- ───────── Sticky page header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/90">
        <div class="flex items-center justify-between px-4 py-3">
            <div class="flex items-center gap-2.5">
                <span class="grid size-10 place-items-center rounded-2xl bg-gradient-to-br from-primary-500 to-primary-700 text-white shadow-lg shadow-primary-600/30">
                    <x-icon name="store" class="size-5" />
                </span>
                <div>
                    <div class="text-sm font-extrabold leading-5">فروشگاه من</div>
                    <div class="text-[11px] text-slate-400">مدیریت محصولات و دسته‌بندی‌ها</div>
                </div>
            </div>
            <div class="flex items-center gap-1">
                <x-seller-notif-bell />
                <x-theme-toggle class="size-10 text-slate-500" />
                @if ($storefrontUrl)
                    <a href="{{ $storefrontUrl }}" target="_blank" rel="noopener noreferrer"
                       class="grid size-10 place-items-center rounded-xl text-slate-500 transition hover:bg-slate-100 hover:text-primary-600 dark:hover:bg-slate-800"
                       aria-label="مشاهده فروشگاه عمومی" title="مشاهده فروشگاه عمومی">
                        <x-icon name="external-link" class="size-5" />
                    </a>
                @endif
                <a href="{{ route('seller.shop.edit') }}" wire:navigate
                   class="grid size-10 place-items-center rounded-xl text-slate-500 transition hover:bg-slate-100 hover:text-primary-600 dark:hover:bg-slate-800"
                   aria-label="ویرایش فروشگاه">
                    <x-icon name="settings" class="size-5" />
                </a>
            </div>
        </div>
    </div>

    <div class="px-4 pt-4">

        {{-- ───────── Shop summary card ───────── --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="relative z-0 h-24 overflow-hidden bg-gradient-to-l from-primary-700 via-primary-600 to-primary-500">
                @if ($shop->banner_path)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($shop->banner_path) }}" alt="بنر فروشگاه"
                         class="absolute inset-0 size-full object-cover">
                @else
                    <div class="absolute inset-0 opacity-20" aria-hidden="true">
                        <div class="absolute -top-6 left-6 size-28 rounded-full bg-white/30 blur-2xl"></div>
                        <div class="absolute -bottom-10 right-8 size-32 rounded-full bg-white/20 blur-2xl"></div>
                    </div>
                @endif
            </div>

            <div class="px-4 pb-4">
                <div class="relative z-10 -mt-7 flex items-end justify-between">
                    <div class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-2xl border-4 border-white bg-white shadow-lg dark:border-slate-900 dark:bg-slate-800">
                        @if ($shop->logo_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($shop->logo_path) }}" alt="لوگوی فروشگاه" class="size-full object-cover">
                        @else
                            <span class="text-lg font-black text-primary-600 dark:text-primary-400">{{ mb_substr($shop->name, 0, 1) }}</span>
                        @endif
                    </div>
                    <div class="mb-1 flex items-center gap-1.5">
                        @if ($storefrontUrl)
                            <a href="{{ $storefrontUrl }}" target="_blank" rel="noopener noreferrer"
                               class="flex items-center gap-1.5 rounded-xl bg-primary-600 px-3 py-2 text-[11px] font-extrabold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 active:scale-95">
                                <x-icon name="external-link" class="size-3.5" />
                                مشاهده فروشگاه
                            </a>
                        @endif
                        <a href="{{ route('seller.shop.edit') }}" wire:navigate
                           class="flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-bold text-slate-600 shadow-sm transition hover:border-primary-300 hover:text-primary-600 active:scale-95 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:text-primary-400">
                            <x-icon name="edit" class="size-3.5" />
                            ویرایش
                        </a>
                    </div>
                </div>

                <h3 class="mt-2 text-sm font-extrabold">{{ $shop->name }}</h3>

                <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[10px] font-bold">
                    @if ($shop->instagram_username)
                        <span class="flex items-center gap-1 rounded-full bg-slate-100 px-2 py-1 text-slate-500 dark:bg-slate-800 dark:text-slate-300" dir="ltr">
                            <x-icon name="instagram" class="size-3" />
                            {{ '@'.$shop->instagram_username }}
                        </span>
                    @endif
                    <span class="rounded-full px-2 py-1 {{ $shop->seller->status === 'approved'
                        ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'
                        : 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300' }}">
                        {{ $shop->seller->status === 'approved' ? 'فروشگاه تأییدشده' : 'در انتظار تأیید مدیر' }}
                    </span>
                    @if ($shop->status === 'paused')
                        <span class="rounded-full bg-rose-100 px-2 py-1 text-rose-700 dark:bg-rose-950 dark:text-rose-300">مکث‌شده (نمایش عمومی خاموش)</span>
                    @endif
                </div>

                {{-- mini stats — ۴ باکس آمار، فرزند Lazy جدا: کارت فروشگاه
                     (بنر/لوگو/نام/دکمه‌ها) لحظه‌ای رندر می‌شود و فقط این چهار
                     باکس با اسکلت خودش بعد از لود می‌آید (split R2-3) --}}
                <livewire:seller.shop-stats :shop-id="$shop->id" wire:key="shop-stats" />
            </div>
        </div>

        {{-- ───────── Variation attributes entry ───────── --}}
        <a href="{{ route('seller.shop.attributes') }}" wire:navigate
           class="mt-2 flex items-center justify-between rounded-2xl border border-dashed border-fuchsia-300 bg-gradient-to-l from-fuchsia-50/70 to-orange-50/50 px-4 py-2.5 text-xs font-bold text-fuchsia-700 transition hover:border-fuchsia-400 active:scale-[.99] dark:border-fuchsia-800 dark:from-fuchsia-950/30 dark:to-orange-950/20 dark:text-fuchsia-300">
            <span class="flex items-center gap-2">
                <x-icon name="layers" class="size-4" />
                ویژگی‌ها و تنوع‌ها (رنگ، سایز، گارانتی و ...)
            </span>
            <x-icon name="chevron-left" class="size-3.5 opacity-60" />
        </a>

        {{-- ───────── Discount codes entry ───────── --}}
        <a href="{{ route('seller.discounts') }}" wire:navigate
           class="mt-2 flex items-center justify-between rounded-2xl border border-dashed border-rose-300 bg-gradient-to-l from-rose-50/70 to-fuchsia-50/50 px-4 py-2.5 text-xs font-bold text-rose-700 transition hover:border-rose-400 active:scale-[.99] dark:border-rose-800 dark:from-rose-950/30 dark:to-fuchsia-950/20 dark:text-rose-300">
            <span class="flex items-center gap-2">
                <x-icon name="tag" class="size-4" />
                کدهای تخفیف فروشگاه
            </span>
            <span class="flex items-center gap-1 text-[11px] font-semibold opacity-80">
                ساخت کد و جذب مشتری
                <x-icon name="chevron-left" class="size-3.5" />
            </span>
        </a>

        {{-- ───────── Storefront filtering entry (72) ───────── --}}
        <a href="{{ route('seller.filters') }}" wire:navigate
           class="mt-2 flex items-center justify-between rounded-2xl border border-dashed border-sky-300 bg-gradient-to-l from-sky-50/70 to-cyan-50/50 px-4 py-2.5 text-xs font-bold text-sky-700 transition hover:border-sky-400 active:scale-[.99] dark:border-sky-800 dark:from-sky-950/30 dark:to-cyan-950/20 dark:text-sky-300">
            <span class="flex items-center gap-2">
                <x-icon name="filter" class="size-4" />
                فیلترینگ فروشگاه (فیلترهای صفحهٔ فروشگاه)
            </span>
            <x-icon name="chevron-left" class="size-3.5 opacity-60" />
        </a>

        {{-- ───────── Filters (پوستهٔ ثابت — فقط جستجو) ───────── --}}
        <div class="sticky top-[65px] z-10 -mx-4 mt-3 bg-slate-50/95 px-4 py-3 backdrop-blur dark:bg-slate-950/95">
            {{-- search — ثابت (client: «فیلد جستجو و دکمه‌هایش جزو موارد ثابت»)؛
                 state روی همین والد می‌ماند و به‌صورت prop به فرزند ShopProducts
                 می‌رسد. چیپ‌های دسته و فیلترهای وضعیت/موجودی/فروش ویژه که فقط
                 لیست را می‌رانند داخل فرزند هستند --}}
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute right-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                <input type="search" wire:model.live.debounce.400ms="search" placeholder="جستجو در محصولات..."
                       class="w-full rounded-2xl border border-slate-200 bg-white py-2.5 pl-4 pr-10 text-xs font-semibold outline-none transition placeholder:text-slate-400 focus:border-primary-400 focus:ring-2 focus:ring-primary-500/20 dark:border-slate-700 dark:bg-slate-900">
                @if ($search)
                    <button type="button" wire:click="$set('search', '')" aria-label="پاک کردن جستجو"
                            class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                        <x-icon name="x" class="size-4" />
                    </button>
                @endif
            </div>

            {{-- v0.53.0 — خروجی اطلاعات محصولات (CSV) --}}
            <button type="button" wire:click="exportProductsCsv"
                    class="mt-2 inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-extrabold text-slate-600 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                <x-icon name="file-text" class="size-3.5" />
                خروجی محصولات (CSV)
            </button>
        </div>

        {{-- ───────── کاتالوگ مشترک (v0.78.0) — جلوگیری از محصول تکراری
             v0.79.0 — توضیح روان‌تر + چند پیکسل نفس‌کشیدن پایین کارت ───────── --}}
        <a href="{{ route('seller.catalog') }}" wire:navigate
           class="mt-3 mb-3 flex items-center gap-3 rounded-2xl border border-primary-200 bg-gradient-to-l from-primary-50/80 to-transparent p-3.5 pb-4 shadow-sm transition hover:border-primary-300 active:scale-[.99] dark:border-primary-900 dark:from-primary-950/30">
            <span class="grid size-10 shrink-0 place-items-center rounded-2xl bg-primary-600 text-white shadow-md shadow-primary-600/25">
                <x-icon name="search" class="size-4.5" />
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-[11.5px] font-extrabold text-slate-700 dark:text-slate-200">کاتالوگ محصولات</span>
                <span class="mt-0.5 block text-[9.5px] leading-5 text-slate-500 dark:text-slate-400">اول این کالا را در فروشگاه‌های دیگر جست‌وجو کنید؛ اگر از قبل ثبت شده، با «شما هم بفروشید» به همان کالا بپیوندید و فقط قیمت و تنوع‌های خودتان را اضافه کنید — تا محصول تکراری ساخته نشود.</span>
            </span>
            <x-icon name="chevron-left" class="size-4 shrink-0 text-slate-400" />
        </a>

        {{-- ───────── Products — فرزند Lazy جدا: چیپ‌های دسته‌بندی +
             فیلترهای وضعیت/موجودی/فروش ویژه (فقط لیست را می‌رانند) +
             کارت‌های محصول، اکشن‌های هر ردیف، اسکرول بی‌نهایت و مودال
             نردبان با اسکلت هم‌اندازهٔ خودش بعد از لود جاری می‌شوند.
             جستجو روی همین والد است (فیلد ثابت) و به‌صورت prop به فرزند
             می‌رسد (فرزند روی تغییر prop دوباره رندر می‌کند) ───────── --}}
        <livewire:seller.shop-products :search="$search" wire:key="shop-products" />

        <div class="h-24"></div>
    </div>

    {{-- ───────── Floating "Add product" FAB ───────── --}}
    <div class="pointer-events-none fixed inset-x-0 bottom-[5.5rem] z-40 mx-auto w-full max-w-[430px] px-5">
        <div class="flex justify-end">
            <a href="{{ route('seller.products.create') }}" wire:navigate
               class="pointer-events-auto flex items-center gap-2 rounded-2xl bg-primary-600 px-4 py-3 text-xs font-extrabold text-white shadow-xl shadow-primary-600/40 transition hover:bg-primary-700 active:scale-95"
               aria-label="افزودن محصول">
                <x-icon name="plus" class="size-4.5" />
                افزودن محصول
            </a>
        </div>
    </div>
</div>
