<div class="ip-fade-up">
    {{-- ───────── Sticky page header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/90">
        <div class="flex items-center justify-between px-4 py-3">
            <div class="flex items-center gap-2.5">
                <span class="grid size-10 place-items-center overflow-hidden rounded-2xl bg-gradient-to-br from-primary-500 to-primary-700 text-white shadow-lg shadow-primary-600/30">
                    @if ($shop->logo_path)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($shop->logo_path) }}" alt="لوگوی فروشگاه" class="size-full object-cover">
                    @else
                        <x-icon name="store" class="size-5" />
                    @endif
                </span>
                <div>
                    <div class="max-w-[180px] truncate text-sm font-extrabold leading-5">{{ $shop->name }}</div>
                    <div class="flex items-center gap-1 text-[11px] text-slate-400">
                        @if ($shop->instagram_username)
                            <x-icon name="instagram" class="size-3" />
                            <span dir="ltr">{{ '@'.$shop->instagram_username }}</span>
                        @endif
                        @if (auth('seller')->user()->status === 'pending')
                            <span class="mx-0.5">·</span>
                            <span class="font-bold text-amber-500">در انتظار تأیید</span>
                        @elseif (auth('seller')->user()->status === 'approved')
                            <span class="mx-0.5">·</span>
                            <span class="font-bold text-emerald-500">فعال</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-1">
                <x-seller-notif-bell />
                <x-theme-toggle class="size-10 text-slate-500" />
                <form method="POST" action="{{ route('seller.logout') }}">
                    @csrf
                    <button type="submit" class="grid size-10 place-items-center rounded-xl text-slate-500 transition hover:bg-slate-100 hover:text-rose-500 dark:hover:bg-slate-800" aria-label="خروج از حساب">
                        <x-icon name="log-out" class="size-5" />
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="px-4 pt-4 pb-8">
        {{-- ── pending approval banner (v0.86.0) — درخواست صاحب سایت:
             «در صفحه اصلی در بالا بنویس که پروفایلش را تکمیل کند و منتظر
             بماند تایید شود و تا زمان تایید شدنش بتواند مراحل چک لیست
             راه اندازی فروشگاه را انجام دهد» ── --}}
        @if (auth('seller')->user()->status === 'pending')
            <div class="mb-4 overflow-hidden rounded-2xl border border-amber-200 bg-gradient-to-br from-amber-50 via-orange-50/80 to-white shadow-sm dark:border-amber-900 dark:from-amber-950/40 dark:via-amber-950/20 dark:to-slate-900">
                <div class="flex items-start gap-3 p-4">
                    <span class="grid size-10 shrink-0 place-items-center rounded-2xl bg-amber-100 text-amber-600 shadow-sm dark:bg-amber-950/60 dark:text-amber-300">
                        <x-icon name="clock" class="size-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-extrabold text-amber-800 dark:text-amber-200">فروشگاه شما در انتظار تأیید مدیریت است</span>
                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[9px] font-black text-amber-700 dark:bg-amber-900/60 dark:text-amber-300">در انتظار تأیید</span>
                        </div>
                        <div class="mt-1.5 text-[11px] leading-6 text-amber-700/90 dark:text-amber-300/80">
                            <b>۱) پروفایل خود را کامل کنید</b> — اطلاعات شخصی و مدارکی که مدیر گرفته است را بفرستید؛ تأیید شما بر اساس همین پروفایل انجام می‌شود.
                            <b>۲) تا زمان تأیید، مراحل چک‌لیست راه‌اندازی فروشگاه را انجام دهید</b> — پس از تأیید مدیریت، فروشگاه شما برای مشتریان نمایش داده می‌شود.
                        </div>
                        @if (\App\Support\SellerIdentity::enabled())
                            <a href="{{ route('seller.profile.identity') }}" wire:navigate
                               class="mt-3 inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-amber-500 to-orange-500 px-4 py-2.5 text-[11px] font-extrabold text-white shadow-md shadow-amber-500/25 transition hover:brightness-105 active:scale-95">
                                <x-icon name="shield-check" class="size-3.5" />
                                تکمیل پروفایل و ارسال مدارک
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        {{-- ── v0.69.0 — فروشگاه غیرفعال (متوقف): گزارش صاحب سایت «وقتی فروشگاهی
             غیرفعال میشه، باید در صفحهٔ اصلی پنل فروشنده بیاد که غیرفعال شده» ── --}}
        @if ($shop->status === 'paused')
            <div class="mb-4 rounded-2xl border border-rose-300 bg-rose-50 p-4 shadow-sm dark:border-rose-900 dark:bg-rose-950/30" data-testid="shop-paused-banner">
                <p class="flex items-center gap-2 text-xs font-extrabold text-rose-700 dark:text-rose-300">
                    <x-icon name="store" class="size-4" />
                    فروشگاه شما موقتاً متوقف شده است ⛔
                </p>
                <p class="mt-1.5 text-[11px] leading-6 text-rose-600/90 dark:text-rose-400/90">
                    فروشگاه «<b>{{ $shop->name }}</b>» توسط پشتیبانی از دید مشتریان خارج شده و تا اطلاع بعدی در ویترین عمومی نمایش داده نمی‌شود.
                    محصولات و اطلاعات شما کامل محفوظ است؛ برای پیگیری و فعال‌سازی مجدد با پشتیبانی در تماس باشید.
                </p>
            </div>
        @endif

        {{-- ── greeting hero with real stats ──
             کارتِ «راه‌اندازی فروشگاه» که بالای صفحه بود حذف شد (v0.25.0 —
             درخواست کارفرما: «راه اندازی فروشگاه که در بالا قرار دادی رو حذف کن
             … قسمت اشتراک و نردبان را بیار پایین روی راه انداز فروشگاه باشه و
             زیر قسمت فروشگاهت آماده فروشه») — اشتراک و نردبان حالا روی کارتِ
             راه‌اندازیِ همین‌پایین (زیر بخش سلام و آمار) نشسته‌اند. --}}
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-primary-700 via-primary-600 to-primary-500 p-5 text-white shadow-xl shadow-primary-600/25">
            <div class="pointer-events-none absolute inset-0 opacity-20" aria-hidden="true">
                <div class="absolute -top-8 left-6 size-40 rounded-full bg-white/30 blur-2xl"></div>
                <div class="absolute -bottom-12 right-10 size-48 rounded-full bg-white/20 blur-2xl"></div>
            </div>

            <p class="relative text-xs text-primary-100">سلام{{ auth('seller')->user()->full_name ? ' '.auth('seller')->user()->full_name : '' }} عزیز، امروز چیکار می‌کنیم؟ ☀️</p>
            <h2 class="relative mt-1.5 text-lg font-extrabold">
                @if ($stats['total'] === 0)
                    اولین محصولت را اضافه کن!
                @elseif ($stats['outOfStock'] > 0)
                    {{ \App\Support\Fmt::fa($stats['outOfStock']) }} محصولت ناموجود شده
                @else
                    فروشگاهت آماده فروشه!
                @endif
            </h2>

            {{-- mini stats (real data) — ۳ باکس محصول / منتشرشده / ناموجود:
                 فرزند Lazy جدا (HomeStats) مثل الگوی صفحهٔ پروفایل؛ خودِ صفحهٔ
                 خانه لحظه‌ای رندر می‌شود و فقط باکس‌ها با اسکلت هم‌اندازه پس
                 از لود می‌آیند (v0.38.0) --}}
            <livewire:seller.home-stats wire:key="home-stats-boxes" />

            {{-- view my store (public storefront) --}}
            @if ($storefrontUrl)
                <a href="{{ $storefrontUrl }}" target="_blank" rel="noopener noreferrer"
                   class="relative mt-3 flex w-full items-center justify-center gap-2 rounded-2xl bg-white/95 py-2.5 text-xs font-extrabold text-primary-700 shadow-lg shadow-primary-900/20 backdrop-blur transition hover:bg-white active:scale-[.98]">
                    <x-icon name="external-link" class="size-4" />
                    مشاهده فروشگاه من
                    <span class="rounded-full bg-primary-100 px-2 py-0.5 text-[9px] font-bold text-primary-600">صفحه عمومی فروشگاه</span>
                </a>
            @endif
        </div>

        {{-- ── بنر انقضای اشتراک (v0.53.0 — حفظ اطلاعات فروشنده): اطلاعات
             محفوظ است؛ تمدید یا خروجی اطلاعات — هیچ‌چیز حذف نمی‌شود ── --}}
        @if (! $activeSubscription)
            <div class="mt-4 rounded-2xl border border-amber-300 bg-amber-50 p-4 shadow-sm dark:border-amber-800 dark:bg-amber-950/30" data-testid="subscription-expired-banner">
                <p class="flex items-center gap-2 text-xs font-extrabold text-amber-700 dark:text-amber-300">
                    <x-icon name="clock" class="size-4" />
                    اشتراک شما به پایان رسیده است
                </p>
                <p class="mt-1.5 text-[11px] leading-6 text-amber-600/90 dark:text-amber-400/90">
                    نگران نباشید — <b>محصولات و اطلاعات فروشگاه شما کامل محفوظ است</b> و هیچ‌چیز حذف نمی‌شود؛ فقط ویترین تا تمدید بسته است.
                    می‌توانید همین حالا تمدید کنید یا از اطلاعات خود خروجی بگیرید.
                </p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <a href="{{ route('seller.subscription') }}" wire:navigate
                       class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-l from-fuchsia-600 via-primary-600 to-orange-500 px-3.5 py-2 text-[11px] font-extrabold text-white shadow transition hover:-translate-y-0.5">
                        <x-icon name="crown" class="size-3.5" />
                        تمدید اشتراک
                    </a>
                    <button type="button" wire:click="exportProductsCsv"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-amber-400 bg-white px-3.5 py-2 text-[11px] font-extrabold text-amber-700 transition hover:bg-amber-100 dark:bg-slate-900 dark:text-amber-300 dark:hover:bg-amber-900/40">
                        <x-icon name="package" class="size-3.5" />
                        خروجی محصولات
                    </button>
                    <button type="button" wire:click="exportOrdersCsv"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-amber-400 bg-white px-3.5 py-2 text-[11px] font-extrabold text-amber-700 transition hover:bg-amber-100 dark:bg-slate-900 dark:text-amber-300 dark:hover:bg-amber-900/40">
                        <x-icon name="bag" class="size-3.5" />
                        خروجی سفارش‌ها
                    </button>
                </div>
            </div>
        @endif

        {{-- ── راه‌اندازی فروشگاه: مراحل + اشتراک و نردبان — همیشه زیر «فروشگاهت آماده فروشه» ── --}}
        @php
            $sub = $activeSubscription ?? null;
            $subSoon = $sub && $sub->isActive() && $sub->daysLeft() <= 7;
        @endphp
        <div class="mt-4 overflow-hidden rounded-2xl border border-primary-200 bg-white shadow-sm dark:border-primary-900 dark:bg-slate-900" data-testid="onboarding-card">
            <div class="flex items-center justify-between gap-2 border-b border-slate-100 bg-primary-50/60 px-4 py-3 dark:border-slate-800 dark:bg-primary-950/30">
                <h3 class="flex items-center gap-2 text-xs font-extrabold">
                    <span class="grid size-7 place-items-center rounded-xl bg-primary-600 text-white shadow-sm shadow-primary-600/30"><x-icon name="sparkles" class="size-3.5" /></span>
                    راه‌اندازی فروشگاه
                </h3>
                @if ($onboarding['allDone'])
                    <span class="flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400">
                        <x-icon name="circle-check" class="size-3" />
                        آمادهٔ فروش
                    </span>
                @else
                    <span class="rounded-full bg-white px-2.5 py-1 text-[10px] font-black text-primary-600 shadow-sm dark:bg-slate-900 dark:text-primary-400">
                        {{ \App\Support\Fmt::fa($onboarding['doneCount']) }} از {{ \App\Support\Fmt::fa($onboarding['total']) }} انجام شد
                    </span>
                @endif
            </div>

            {{-- progress + steps (تا وقتی همهٔ مراحل تمام نشده‌اند) --}}
            @if (! $onboarding['allDone'])
                <div class="px-4 pt-3">
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                        <div class="h-full rounded-full bg-gradient-to-l from-primary-600 to-primary-400 transition-all duration-500"
                             style="width: {{ (int) round($onboarding['doneCount'] / max($onboarding['total'], 1) * 100) }}%"></div>
                    </div>
                </div>

                <div class="space-y-2 p-4">
                    @foreach ($onboarding['remaining'] as $index => $step)
                        @if ($index === 0)
                            {{-- the active step: the ONLY one the seller should do now --}}
                            <a href="{{ $step['href'] }}" wire:navigate
                               class="flex items-center gap-3 rounded-2xl border border-primary-300 bg-primary-50/70 p-3.5 transition hover:border-primary-400 hover:bg-primary-50 active:scale-[.99] dark:border-primary-800 dark:bg-primary-950/40 dark:hover:bg-primary-950/60">
                                <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-primary-600 text-white shadow-lg shadow-primary-600/30">
                                    <x-icon name="{{ $step['icon'] }}" class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-center gap-1.5 text-xs font-extrabold text-primary-700 dark:text-primary-300">
                                        {{ $step['title'] }}
                                        <span class="rounded-full bg-primary-600 px-1.5 py-0.5 text-[8.5px] font-black text-white">قدم بعدی</span>
                                    </span>
                                    <span class="mt-0.5 block text-[10px] leading-5 text-slate-500 dark:text-slate-400">{{ $step['desc'] }}</span>
                                </span>
                                <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-primary-600 text-white shadow-sm">
                                    <x-icon name="arrow-left" class="size-4" />
                                </span>
                            </a>
                        @else
                            {{-- locked until the previous steps are done --}}
                            <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50/60 p-3.5 opacity-60 dark:border-slate-800 dark:bg-slate-900/60">
                                <span class="grid size-11 shrink-0 place-items-center rounded-2xl border border-slate-200 bg-white text-slate-400 dark:border-slate-700 dark:bg-slate-800">
                                    <x-icon name="{{ $step['icon'] }}" class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-xs font-extrabold text-slate-500 dark:text-slate-400">{{ $step['title'] }}</span>
                                    <span class="mt-0.5 block text-[10px] leading-5 text-slate-400 dark:text-slate-500">{{ $step['desc'] }}</span>
                                </span>
                                <span class="flex shrink-0 items-center gap-1 rounded-full bg-slate-200/80 px-2 py-1 text-[9px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                    <x-icon name="lock" class="size-3" />
                                    به ترتیب
                                </span>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif

            {{-- ── اشتراک و ارتقا (v0.22.0) + نردبان — روی کارت راه‌اندازی، زیر «فروشگاهت آماده فروشه» ── --}}
            <div class="border-t border-slate-100 px-4 pb-5 pt-3.5 dark:border-slate-800">
                <div class="space-y-2.5">
                    @if ($sub && $sub->isActive())
                        <a href="{{ route('seller.subscription') }}" wire:navigate
                           class="flex items-center justify-between rounded-2xl border p-3.5 shadow-sm transition active:scale-[.99] {{ $subSoon ? 'border-amber-300 bg-amber-50 dark:border-amber-800 dark:bg-amber-950/20' : 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900' }}">
                            <span class="flex items-center gap-2.5">
                                <span class="grid size-9 place-items-center rounded-xl bg-gradient-to-br from-amber-400 to-amber-600 text-white shadow-md shadow-amber-500/25">
                                    <x-icon name="crown" class="size-4" />
                                </span>
                                <span>
                                    <span class="block text-xs font-extrabold">{{ $sub->title() }} — {{ \App\Support\Fmt::toFa($sub->daysLeft()) }} روز مانده</span>
                                    <span class="block text-[10px] text-slate-400">{{ $subSoon ? 'زود تموم می‌شه — تمدید کن تا مزایا قطع نشه' : 'اشتراک فعال · مدیریت از صفحهٔ اشتراک و ارتقا' }}</span>
                                </span>
                            </span>
                            <x-icon name="chevron-left" class="size-4 text-slate-400" />
                        </a>
                    @else
                        <a href="{{ route('seller.subscription') }}" wire:navigate
                           class="flex items-center justify-between rounded-2xl border border-dashed border-amber-300 bg-amber-50/60 p-3.5 transition active:scale-[.99] dark:border-amber-800 dark:bg-amber-950/20">
                            <span class="flex items-center gap-2.5">
                                <span class="grid size-9 place-items-center rounded-xl bg-gradient-to-br from-amber-400 to-amber-600 text-white shadow-md shadow-amber-500/25">
                                    <x-icon name="crown" class="size-4" />
                                </span>
                                <span>
                                    <span class="block text-xs font-extrabold text-amber-700 dark:text-amber-300">اشتراک و ارتقا</span>
                                    <span class="block text-[10px] text-slate-500 dark:text-slate-400">پلن‌ها را ببین و کمیسیون کمتری بپرداز</span>
                                </span>
                            </span>
                            <x-icon name="chevron-left" class="size-4 text-slate-400" />
                        </a>
                    @endif

                    {{-- نردبان — فقط وقتی در مدیریت روشن است؛ فاصلهٔ امن از پایین کارت --}}
                    @if ($bumpEnabled)
                        <a href="{{ route('seller.bump') }}" wire:navigate
                           class="mb-1.5 flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm transition active:scale-[.99] dark:border-slate-800 dark:bg-slate-900">
                            <span class="flex items-center gap-2.5">
                                <span class="grid size-9 place-items-center rounded-xl bg-gradient-to-br from-orange-400 to-orange-600 text-white shadow-md shadow-orange-500/25">
                                    <x-icon name="rocket" class="size-4" />
                                </span>
                                <span>
                                    <span class="block text-xs font-extrabold">نردبان</span>
                                    <span class="block text-[10px] text-slate-400">محصول و فروشگاهت را مدتی در صدر صفحهٔ اول نشان بده</span>
                                </span>
                            </span>
                            <x-icon name="chevron-left" class="size-4 text-slate-400" />
                        </a>
                    @endif
                </div>
            </div>
        </div>

        {{-- ── quick actions (real links) — v0.56.0: +تحلیل (seller-side funnel) ── --}}
        <h3 class="mt-6 text-sm font-extrabold">دسترسی سریع</h3>
        <div class="mt-3 grid grid-cols-6 gap-2">
            <a href="{{ route('seller.products.create') }}" wire:navigate class="flex flex-col items-center gap-1.5 rounded-2xl p-2 transition active:scale-95">
                <span class="grid size-12 w-full place-items-center rounded-2xl bg-primary-600 text-white shadow-lg shadow-primary-600/30">
                    <x-icon name="plus" class="size-5" />
                </span>
                <span class="text-center text-[10px] font-semibold leading-3 text-slate-600 dark:text-slate-300">افزودن محصول</span>
            </a>
            <a href="{{ route('seller.shop') }}" wire:navigate class="flex flex-col items-center gap-1.5 rounded-2xl p-2 transition active:scale-95">
                <span class="grid size-12 w-full place-items-center rounded-2xl border border-slate-200 bg-white text-primary-600 dark:border-slate-800 dark:bg-slate-900 dark:text-primary-400">
                    <x-icon name="package" class="size-5" />
                </span>
                <span class="text-center text-[10px] font-semibold leading-3 text-slate-600 dark:text-slate-300">محصولات</span>
            </a>
            <a href="{{ route('seller.shop.attributes') }}" wire:navigate class="flex flex-col items-center gap-1.5 rounded-2xl p-2 transition active:scale-95">
                <span class="grid size-12 w-full place-items-center rounded-2xl border border-fuchsia-200 bg-gradient-to-br from-fuchsia-50 to-orange-50 text-fuchsia-600 dark:border-fuchsia-900 dark:from-fuchsia-950/40 dark:to-orange-950/30 dark:text-fuchsia-400">
                    <x-icon name="layers" class="size-5" />
                </span>
                <span class="text-center text-[10px] font-semibold leading-3 text-slate-600 dark:text-slate-300">ویژگی‌ها</span>
            </a>
            <a href="{{ route('seller.shop.edit') }}" wire:navigate class="flex flex-col items-center gap-1.5 rounded-2xl p-2 transition active:scale-95">
                <span class="grid size-12 w-full place-items-center rounded-2xl border border-slate-200 bg-white text-primary-600 dark:border-slate-800 dark:bg-slate-900 dark:text-primary-400">
                    <x-icon name="store" class="size-5" />
                </span>
                <span class="text-center text-[10px] font-semibold leading-3 text-slate-600 dark:text-slate-300">ویرایش فروشگاه</span>
            </a>
            <a href="{{ route('seller.stories') }}" wire:navigate class="flex flex-col items-center gap-1.5 rounded-2xl p-2 transition active:scale-95">
                <span class="grid size-12 w-full place-items-center rounded-2xl bg-gradient-to-tr from-amber-400 via-rose-500 to-fuchsia-600 text-white shadow-lg shadow-rose-500/30">
                    <x-icon name="zap" class="size-5" />
                </span>
                <span class="text-center text-[10px] font-semibold leading-3 text-slate-600 dark:text-slate-300">استوری</span>
            </a>
            <a href="{{ route('seller.analytics') }}" wire:navigate class="flex flex-col items-center gap-1.5 rounded-2xl p-2 transition active:scale-95">
                <span class="grid size-12 w-full place-items-center rounded-2xl bg-gradient-to-br from-primary-500 to-primary-700 text-white shadow-lg shadow-primary-600/30">
                    <x-icon name="trending-up" class="size-5" />
                </span>
                <span class="text-center text-[10px] font-semibold leading-3 text-slate-600 dark:text-slate-300">تحلیل</span>
            </a>
        </div>

        {{-- ── نمودار فروش با فیلتر روزانه/ماهانه/سالانه + بازه تاریخی شمسی —
             فرزند Lazy جدا (HomeStats part="chart") مثل الگوی صفحهٔ پروفایل؛
             دکمه‌های روزانه/ماهانه/سالانه و تقویم‌های شمسی هم داخل همان
             جزیره‌اند (v0.38.0) --}}
        <livewire:seller.home-stats part="chart" wire:key="home-stats-chart" />

        {{-- ── story views chart (Instagram-style stories) ── --}}
        @if ($storyChart->isNotEmpty())
            <a href="{{ route('seller.reports.story-views') }}" wire:navigate
               class="mt-4 block rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-primary-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-primary-700" data-testid="story-chart-card">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="flex items-center gap-2 text-xs font-extrabold">
                        <span class="grid size-7 place-items-center rounded-xl bg-primary-100 text-primary-600 dark:bg-primary-950 dark:text-primary-400"><x-icon name="zap" class="size-3.5" /></span>
                        بازدید استوری‌ها
                    </h3>
                    <span class="text-[10px] font-bold text-primary-600 dark:text-primary-400">{{ \App\Support\Fmt::fa($storyChartTotal) }} بازدید · ۱۰ استوری اخیر</span>
                </div>

                <div class="mt-4 flex h-28 items-end gap-1.5" role="img" aria-label="نمودار بازدید استوری‌ها">
                    @foreach ($storyChart as $bar)
                        <div class="group flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1" title="{{ $bar['label'] }} — {{ \App\Support\Fmt::fa($bar['value']) }} بازدید ({{ $bar['date'] }})">
                            @if ($bar['value'] > 0)
                                <span class="text-[8px] font-black text-primary-600 dark:text-primary-400">{{ \App\Support\Fmt::fa($bar['value']) }}</span>
                            @endif
                            {{-- max-w keeps a single story from stretching into a full-width block --}}
                            <div class="flex w-full flex-1 items-end justify-center">
                                <div class="w-full max-w-9 rounded-t-md bg-gradient-to-t from-primary-600 to-primary-400 transition-all group-hover:from-primary-700 group-hover:to-primary-500"
                                     style="height: {{ max(4, (int) round($bar['value'] / max($storyChartMax, 1) * 100)) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="mt-2 text-center text-[9px] font-semibold text-slate-400">آمار کامل در صفحهٔ «بازدید استوری‌ها»</p>
            </a>
        @else
            {{-- E2E BUG 3: without stories this spot rendered a silent blank
                 (only Livewire's <!--[if BLOCK]> comments) — an empty-state
                 card is shown instead so the area is never an empty box. --}}
            <a href="{{ route('seller.stories') }}" wire:navigate
               class="mt-4 block rounded-2xl border border-dashed border-slate-300 bg-white p-4 text-center shadow-sm transition hover:border-primary-300 hover:shadow-md dark:border-slate-700 dark:bg-slate-900 dark:hover:border-primary-700" data-testid="story-chart-card">
                <h3 class="flex items-center justify-center gap-2 text-xs font-extrabold text-slate-500 dark:text-slate-300">
                    <span class="grid size-7 place-items-center rounded-xl bg-primary-100 text-primary-600 dark:bg-primary-950 dark:text-primary-400"><x-icon name="zap" class="size-3.5" /></span>
                    بازدید استوری‌ها
                </h3>
                <p class="mt-3 text-[10px] font-semibold leading-5 text-slate-400">هنوز استوری‌ای منتشر نشده است؛ اولین استوری را منتشر کنید تا بازدیدهایش اینجا نمایش داده شود.</p>
                <span class="mt-3 inline-flex items-center gap-1 rounded-xl bg-primary-600 px-3 py-1.5 text-[10px] font-extrabold text-white shadow-sm shadow-primary-600/25 transition hover:bg-primary-700 active:scale-95">
                    <x-icon name="zap" class="size-3.5" />
                    انتشار استوری
                </span>
            </a>
        @endif

        {{-- ── recent products ── --}}
        <div class="mt-6 flex items-center justify-between">
            <h3 class="text-sm font-extrabold">آخرین محصولات</h3>
            @if ($stats['total'] > 0)
                <a href="{{ route('seller.shop') }}" wire:navigate class="flex items-center gap-1 text-[11px] font-bold text-primary-600 hover:text-primary-700 dark:text-primary-400">
                    مشاهده همه
                    <x-icon name="chevron-left" class="size-3.5" />
                </a>
            @endif
        </div>

        @if ($recentProducts->isEmpty())
            <div class="mt-3 flex flex-col items-center gap-3 rounded-2xl border border-dashed border-slate-300 py-10 text-center dark:border-slate-700">
                <span class="grid size-14 place-items-center rounded-2xl bg-primary-50 text-primary-400 dark:bg-primary-950">
                    <x-icon name="package" class="size-7" />
                </span>
                <p class="text-xs font-bold text-slate-500 dark:text-slate-300">هنوز محصولی ثبت نکرده‌اید</p>
                <a href="{{ route('seller.products.create') }}" wire:navigate
                   class="flex items-center gap-1.5 rounded-xl bg-primary-600 px-4 py-2.5 text-xs font-extrabold text-white shadow-lg shadow-primary-600/30 transition hover:bg-primary-700 active:scale-95">
                    <x-icon name="plus" class="size-4" />
                    افزودن اولین محصول
                </a>
            </div>
        @else
            <div class="mt-3 grid grid-cols-2 gap-3">
                @foreach ($recentProducts as $product)
                    <a href="{{ route('seller.products.edit', $product) }}" wire:navigate
                       class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md dark:border-slate-800 dark:bg-slate-900" wire:key="rp-{{ $product->id }}">
                        <div class="relative aspect-[4/3] w-full overflow-hidden bg-slate-100 dark:bg-slate-800">
                            @if ($product->mainImage)
                                <img src="{{ $product->mainImage->url() }}" alt="{{ $product->name }}" loading="lazy" class="size-full object-cover transition duration-300 group-hover:scale-105">
                            @else
                                <span class="grid size-full place-items-center text-slate-300 dark:text-slate-600"><x-icon name="image" class="size-8" /></span>
                            @endif
                            @if ($product->status !== 'published')
                                <span class="absolute right-2 top-2 rounded-full bg-slate-900/70 px-2 py-0.5 text-[9px] font-bold text-white backdrop-blur">پیش‌نویس</span>
                            @elseif ($product->stock === 0)
                                <span class="absolute right-2 top-2 rounded-full bg-rose-500/90 px-2 py-0.5 text-[9px] font-bold text-white backdrop-blur">ناموجود</span>
                            @endif
                        </div>
                        <div class="p-2.5">
                            <div class="truncate text-[11px] font-extrabold">{{ $product->name }}</div>
                            <div class="mt-1 text-[11px] font-black text-primary-600 dark:text-primary-400">{{ \App\Support\Fmt::fa($product->price) }} <span class="text-[9px] font-semibold text-slate-400">تومان</span></div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif

        {{-- ── orders shortcut (real link — Phase 5) ── --}}
        <a href="{{ route('seller.orders') }}" wire:navigate
           class="mt-6 flex items-center gap-2.5 rounded-2xl border border-slate-200 bg-white p-3.5 text-xs leading-6 text-slate-500 shadow-sm transition hover:border-primary-300 active:scale-[0.99] dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-primary-800">
            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-primary-100 text-primary-700 dark:bg-primary-950 dark:text-primary-300">
                <x-icon name="bag" class="size-4" />
            </span>
            <span class="min-w-0 flex-1">
                <b class="text-slate-700 dark:text-slate-200">سفارش‌های فروشگاه</b> — سفارش‌های مشتریان را پیگیری کنید.
            </span>
            <x-icon name="chevron-left" class="size-4 shrink-0 text-slate-400" />
        </a>
    </div>
</div>
