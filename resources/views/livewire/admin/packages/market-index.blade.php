<div class="ip-fade-up space-y-4"
     @if (count($pendingSlugs) > 0) wire:poll.15s="loadPackages" @endif>

    {{-- ── payment result modal (gateway callback redirect) ── --}}
    @if ($paymentResult && ! $detailOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm"
             wire:key="payment-result-modal" x-data x-init="setTimeout(() => $wire.set('paymentResult', null), 15000)">
            <div class="w-full max-w-md rounded-3xl bg-white p-6 text-center shadow-2xl dark:bg-slate-900">
                <span class="mx-auto grid size-14 place-items-center rounded-2xl {{ $paymentResult['status'] === 'success'
                    ? 'bg-emerald-100 text-emerald-600 dark:bg-emerald-950 dark:text-emerald-300'
                    : ($paymentResult['status'] === 'error' ? 'bg-amber-100 text-amber-600 dark:bg-amber-950 dark:text-amber-300' : 'bg-rose-100 text-rose-600 dark:bg-rose-950 dark:text-rose-300') }}">
                    <x-icon name="{{ $paymentResult['status'] === 'success' ? 'circle-check' : ($paymentResult['status'] === 'error' ? 'alert' : 'x') }}" class="size-7" />
                </span>
                <h3 class="mt-4 text-base font-black">{{ $paymentResult['title'] ?? '' }}</h3>
                <p class="mt-2 text-xs leading-6 text-slate-500 dark:text-slate-400">{{ $paymentResult['message'] ?? '' }}</p>
                @if (filled($paymentResult['package_name'] ?? null))
                    <p class="mt-3 inline-flex items-center gap-1.5 rounded-xl bg-slate-100 px-3 py-1.5 text-[11px] font-bold dark:bg-slate-800">
                        <x-icon name="package" class="size-3.5" />
                        {{ $paymentResult['package_name'] }}
                        @if (filled($paymentResult['amount'] ?? null) && (int) $paymentResult['amount'] > 0)
                            <span class="text-slate-400">— {{ \App\Support\Fmt::fa(number_format((int) $paymentResult['amount'])) }} تومان</span>
                        @endif
                    </p>
                @endif
                <button type="button" wire:click="$set('paymentResult', null)"
                        class="mt-5 w-full rounded-xl bg-primary-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-primary-700">
                    متوجه شدم
                </button>
            </div>
        </div>
    @endif

    {{-- ── header ── --}}
    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-900">
        <div>
            <h2 class="flex items-center gap-2 text-base font-black">
                <x-icon name="package" class="size-5 text-primary-600 dark:text-primary-400" />
                بازار پکیج‌ها
                @if ($offlineMode)
                    <span class="rounded-md bg-amber-100 px-1.5 py-0.5 text-[9px] font-black text-amber-700 dark:bg-amber-950 dark:text-amber-300">حالت آفلاین — نسخهٔ ذخیره‌شده</span>
                @endif
            </h2>
            <p class="mt-1 text-xs leading-6 text-slate-500 dark:text-slate-400">
                نصب و مدیریت پکیج‌ها از سرور مرکزی — پکیج‌های رایگان با یک کلیک، پکیج‌های پولی با پرداخت آنلاین نصب می‌شوند.
            </p>
        </div>
        <button type="button" wire:click="checkUpdates"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-600 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-700 dark:text-slate-300">
            <x-icon name="zap" class="size-4" />
            بررسی به‌روزرسانی‌ها
        </button>
    </div>

    {{-- ── config / api error notice ── --}}
    @if ($apiError)
        <div class="flex items-start gap-2.5 rounded-2xl border {{ $offlineMode ? 'border-amber-200 bg-amber-50 dark:border-amber-900/60 dark:bg-amber-950/40' : 'border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-900' }} px-4 py-3 text-xs leading-6 {{ $offlineMode ? 'text-amber-700 dark:text-amber-300' : 'text-slate-500 dark:text-slate-400' }}">
            <x-icon name="info" class="size-4.5 shrink-0" />
            <span class="min-w-0 flex-1">{{ $apiError }}</span>
            <button type="button" wire:click="loadPackages" class="shrink-0 font-bold text-primary-600 underline underline-offset-4">تلاش دوباره</button>
        </div>
    @endif

    {{-- ── filters ── --}}
    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 lg:flex-row lg:items-center dark:border-slate-800 dark:bg-slate-900">
        <div class="relative lg:w-72">
            <x-icon name="search" class="pointer-events-none absolute end-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
            <input type="search" wire:model.live.debounce.400ms="search" placeholder="جستجوی پکیج…"
                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm shadow-sm focus:border-primary-500 focus:bg-white dark:border-slate-700 dark:bg-slate-800">
        </div>
        <div class="grid flex-1 grid-cols-2 gap-2 sm:grid-cols-3">
            <select wire:model.live="category" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800" aria-label="دسته‌بندی">
                <option value="">همهٔ دسته‌ها</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
            <select wire:model.live="sort" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800" aria-label="ترتیب">
                <option value="">جدیدترین</option>
                <option value="popular" @selected($sort === 'popular')>محبوب‌ترین</option>
                <option value="price_asc" @selected($sort === 'price_asc')>ارزان‌ترین</option>
                <option value="price_desc" @selected($sort === 'price_desc')>گران‌ترین</option>
            </select>
            <div class="grid grid-cols-3 gap-1 rounded-xl border border-slate-200 bg-slate-50 p-1 dark:border-slate-700 dark:bg-slate-800">
                @foreach (['' => 'همه', 'free' => 'رایگان', 'paid' => 'پولی'] as $key => $label)
                    <button type="button" wire:click="$set('priceFilter', '{{ $key }}')"
                            class="rounded-lg px-2 py-1.5 text-[11px] font-bold transition {{ $priceFilter === $key ? 'bg-primary-600 text-white shadow' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ── packages grid ── --}}
    @if ($packages === [])
        <div class="flex flex-col items-center justify-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-14 text-center dark:border-slate-800 dark:bg-slate-900">
            <span class="grid size-14 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                <x-icon name="package" class="size-7" />
            </span>
            <p class="text-sm font-bold">پکیجی برای نمایش نیست</p>
            <p class="max-w-sm text-xs leading-6 text-slate-400">
                @if ($apiError)
                    اتصال به سرور پکیج‌ها برقرار نشد — پس از رفع مشکل، دوباره تلاش کنید.
                @else
                    هنوز پکیجی در بازار ثبت نشده است.
                @endif
            </p>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($packages as $pkg)
                @php
                    $slug = (string) ($pkg['slug'] ?? '');
                    $status = $installedMap[$slug] ?? null;
                    $isFree = (bool) ($pkg['is_free'] ?? ((int) ($pkg['price'] ?? 0) === 0));
                    $price = (int) ($pkg['price'] ?? 0);
                    $version = (string) ($pkg['latest_version']['version'] ?? $pkg['latest_version'] ?? '');
                    $thumb = (string) ($pkg['thumbnail'] ?? $pkg['thumbnail_url'] ?? '');
                    $pkgInstalled = $status === 'installed';
                    $pkgPending = $status === 'updating' || in_array($slug, $pendingSlugs, true);
                    $cachedVersion = \App\Models\PackageCache::query()->where('slug', $slug)->value('latest_version');
                    $installedVersion = $pkgInstalled ? (string) (\App\Models\InstalledModule::query()->where('slug', $slug)->value('version') ?? '') : '';
                    $hasUpdate = $pkgInstalled && filled($cachedVersion) && version_compare((string) $cachedVersion, $installedVersion, '>');
                @endphp
                <div wire:key="pkg-{{ $slug }}" class="group flex flex-col rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-start gap-3">
                        <span class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-xl border border-slate-100 bg-slate-50 dark:border-slate-800 dark:bg-slate-800">
                            @if ($thumb !== '')
                                <img src="{{ $thumb }}" alt="{{ $pkg['name'] ?? $slug }}" class="size-full object-cover" loading="lazy">
                            @else
                                <x-icon name="package" class="size-6 text-slate-400" />
                            @endif
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-black">{{ $pkg['name'] ?? $slug }}</p>
                            <p class="mt-0.5 truncate text-[10px] text-slate-400">
                                @if (filled($pkg['author'] ?? null)) {{ $pkg['author'] }} · @endif
                                @if (filled($pkg['category'] ?? null)) {{ $pkg['category'] }} · @endif
                                @if (filled($version)) نسخه {{ \App\Support\Fmt::fa($version) }} @endif
                            </p>
                        </div>
                    </div>

                    <p class="mt-3 line-clamp-2 min-h-[2.5rem] text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                        {{ \Illuminate\Support\Str::limit(strip_tags((string) ($pkg['description'] ?? '')), 110) }}
                    </p>

                    <div class="mt-3 flex flex-wrap items-center gap-1.5">
                        @if ($pkgPending)
                            <span class="inline-flex items-center gap-1 rounded-md bg-sky-100 px-1.5 py-0.5 text-[9px] font-black text-sky-700 dark:bg-sky-950 dark:text-sky-300">
                                <span class="size-2 animate-pulse rounded-full bg-sky-500"></span> در حال نصب…
                            </span>
                        @elseif ($pkgInstalled)
                            <span class="rounded-md bg-emerald-100 px-1.5 py-0.5 text-[9px] font-black text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">نصب‌شده</span>
                            @if ($hasUpdate)
                                <span class="rounded-md bg-amber-100 px-1.5 py-0.5 text-[9px] font-black text-amber-700 dark:bg-amber-950 dark:text-amber-300">آپدیت جدید</span>
                            @endif
                        @elseif (in_array($slug, $purchasedSlugs, true))
                            <span class="rounded-md bg-violet-100 px-1.5 py-0.5 text-[9px] font-black text-violet-700 dark:bg-violet-950 dark:text-violet-300">خریداری‌شده</span>
                        @endif
                        <span class="ms-auto {{ $isFree ? 'rounded-md bg-emerald-50 px-2 py-0.5 text-[10px] font-black text-emerald-600 dark:bg-emerald-950 dark:text-emerald-300' : 'text-[11px] font-black text-primary-600 dark:text-primary-400' }}">
                            {{ $isFree ? 'رایگان' : \App\Support\Fmt::fa(number_format($price)).' تومان' }}
                        </span>
                    </div>

                    <button type="button" wire:click="openDetail('{{ $slug }}')"
                            class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-primary-600 hover:text-white dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-primary-600">
                        {{ $pkgInstalled ? 'مشاهدهٔ جزئیات' : 'جزئیات و نصب' }}
                        <x-icon name="arrow-left" class="size-3.5" />
                    </button>
                </div>
            @endforeach
        </div>

        {{-- ── pagination ── --}}
        @php($lastPage = (int) ($paginationMeta['last_page'] ?? 1))
        @if ($lastPage > 1)
            <div class="flex items-center justify-center gap-2">
                <button type="button" wire:click="$set('page', max(1, $page - 1))" @disabled($page <= 1)
                        class="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600 transition hover:border-primary-300 disabled:opacity-40 dark:border-slate-700 dark:text-slate-300">
                    قبلی
                </button>
                <span class="rounded-xl bg-slate-100 px-3 py-2 text-xs font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    صفحه {{ \App\Support\Fmt::fa($page) }} از {{ \App\Support\Fmt::fa($lastPage) }}
                </span>
                <button type="button" wire:click="$set('page', min($lastPage, $page + 1))" @disabled($page >= $lastPage)
                        class="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600 transition hover:border-primary-300 disabled:opacity-40 dark:border-slate-700 dark:text-slate-300">
                    بعدی
                </button>
            </div>
        @endif
    @endif

    {{-- ── detail / install modal ── --}}
    @if ($detailOpen)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 backdrop-blur-sm sm:items-center" wire:key="pkg-detail-modal">
            <div class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-t-3xl bg-white p-5 shadow-2xl sm:rounded-3xl dark:bg-slate-900">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-base font-black">{{ $detail['name'] ?? '' }}</h3>
                    <button type="button" wire:click="closeDetail" class="grid size-9 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بستن">
                        <x-icon name="x" class="size-5" />
                    </button>
                </div>

                @if ($detailLoading)
                    <div class="flex items-center justify-center gap-3 py-14 text-sm text-slate-400">
                        <span class="size-6 animate-spin rounded-full border-2 border-primary-600 border-t-transparent"></span>
                        در حال دریافت اطلاعات پکیج…
                    </div>
                @elseif ($detail !== null)
                    @php($dSlug = (string) ($detail['slug'] ?? ''))
                    @php($dFree = (bool) ($detail['is_free'] ?? ((int) ($detail['price'] ?? 0) === 0)))

                    {{-- meta row --}}
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-md bg-slate-100 px-2 py-1 text-[10px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                            نسخه {{ \App\Support\Fmt::fa((string) ($detail['latest_version']['version'] ?? '')) }}
                        </span>
                        @if (filled($detail['author'] ?? null))
                            <span class="rounded-md bg-slate-100 px-2 py-1 text-[10px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-400">{{ $detail['author'] }}</span>
                        @endif
                        @if (filled($detail['category'] ?? null))
                            <span class="rounded-md bg-slate-100 px-2 py-1 text-[10px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-400">{{ $detail['category'] }}</span>
                        @endif
                        <span class="ms-auto text-xs font-black {{ $dFree ? 'text-emerald-600 dark:text-emerald-400' : 'text-primary-600 dark:text-primary-400' }}">
                            {{ $dFree ? 'رایگان' : \App\Support\Fmt::fa(number_format((int) ($detail['price'] ?? 0))).' تومان' }}
                        </span>
                    </div>

                    @if (filled($detail['description'] ?? null))
                        <p class="mt-4 max-h-40 overflow-y-auto rounded-xl border border-slate-100 bg-slate-50 p-3 text-xs leading-6 text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                            {{ strip_tags((string) $detail['description']) }}
                        </p>
                    @endif

                    {{-- license / subscription state --}}
                    @if ($detailMode === 'license' || $detailMode === 'subscription')
                        <div class="mt-4 flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs leading-6 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                            <x-icon name="shield" class="size-4.5 shrink-0" />
                            <span>
                                @if ($detailMode === 'license')
                                    این پکیج را قبلاً خریداری کرده‌اید
                                    @if (filled($detailLicense['expires_at_jalali'] ?? null))
                                        (اعتبار تا {{ $detailLicense['expires_at_jalali'] }})
                                    @endif
                                    — بدون پرداخت نصب می‌شود.
                                @else
                                    اشتراک فعال شما این پکیج را پوشش می‌دهد
                                    @if (filled($detailLicense['plan_name'] ?? null)) (پلن {{ $detailLicense['plan_name'] }}) @endif
                                    @if (filled($detailLicense['expires_at_jalali'] ?? null))
                                        — معتبر تا {{ $detailLicense['expires_at_jalali'] }}
                                    @endif
                                    .
                                @endif
                            </span>
                        </div>
                    @endif

                    @if ($detailWarning)
                        <div class="mt-4 flex items-start gap-2.5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-6 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                            <x-icon name="alert" class="size-4.5 shrink-0" />
                            {{ $detailWarning }}
                        </div>
                    @endif

                    {{-- pricing plans --}}
                    @php($plans = collect($detail['active_pricing_plans'] ?? []))
                    @if ($plans->isNotEmpty() && $detailMode === 'paid')
                        <div class="mt-4">
                            <p class="mb-2 text-xs font-bold">انتخاب پلن</p>
                            <div class="space-y-2">
                                @foreach ($plans as $plan)
                                    @php($planPrice = (int) ($plan['discount_price'] ?? $plan['price'] ?? 0))
                                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border p-3 transition {{ $selectedPlanId === (int) $plan['id']
                                        ? 'border-primary-500 bg-primary-50 dark:bg-primary-950/40'
                                        : 'border-slate-200 hover:border-slate-300 dark:border-slate-700' }}">
                                        <span class="flex min-w-0 items-center gap-2.5">
                                            <input type="radio" class="sr-only" wire:model.live="selectedPlanId" value="{{ $plan['id'] }}">
                                            <span class="grid size-8 shrink-0 place-items-center rounded-lg {{ $selectedPlanId === (int) $plan['id'] ? 'bg-primary-600 text-white' : 'bg-slate-100 text-slate-500 dark:bg-slate-800' }}">
                                                <x-icon name="{{ $planPrice === 0 ? 'sparkles' : 'coins' }}" class="size-4" />
                                            </span>
                                            <span class="min-w-0">
                                                <span class="block truncate text-xs font-bold">{{ $plan['title'] ?? 'پلن '.\App\Support\Fmt::fa($plan['id']) }}</span>
                                                @if (filled($plan['duration_months'] ?? null))
                                                    <span class="mt-0.5 block text-[10px] text-slate-400">{{ \App\Support\Fmt::fa($plan['duration_months']) }} ماه اعتبار</span>
                                                @endif
                                            </span>
                                        </span>
                                        <span class="shrink-0 text-[11px] font-black {{ $planPrice === 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-700 dark:text-slate-200' }}">
                                            {{ $planPrice === 0 ? 'رایگان' : \App\Support\Fmt::fa(number_format($planPrice)).' تومان' }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- install error (inside the modal — never a lost toast) --}}
                    @if ($lastInstallError)
                        <div class="mt-4 flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs leading-6 text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300">
                            <x-icon name="alert" class="size-4.5 shrink-0" />
                            {{ $lastInstallError }}
                        </div>
                    @endif

                    {{-- actions --}}
                    <div class="mt-5 space-y-2">
                        @if (($installedMap[$dSlug] ?? null) === 'installed' && ! ($detail['cached'] ?? false))
                            <a href="{{ route('admin.packages.installed') }}" wire:navigate
                               class="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-300 px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                                <x-icon name="check" class="size-4" /> نصب‌شده — مدیریت پکیج
                            </a>
                        @elseif (in_array($dSlug, $purchasedSlugs, true))
                            <button type="button" wire:click="installPurchased('{{ $dSlug }}')" wire:loading.attr="disabled"
                                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-primary-600 px-4 py-3 text-sm font-bold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 disabled:opacity-50">
                                <x-icon name="download" class="size-4" /> بررسی و نصب (خریداری‌شده)
                            </button>
                        @else
                            <button type="button" wire:click="startInstall('{{ $dSlug }}')" wire:loading.attr="disabled"
                                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-primary-600 px-4 py-3 text-sm font-bold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 disabled:opacity-50">
                                <x-icon name="download" class="size-4" />
                                {{ $detailMode === 'paid' && ! $dFree ? 'خرید و نصب' : 'نصب پکیج' }}
                                <span wire:loading wire:target="startInstall" class="inline-block size-3.5 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                            </button>
                        @endif
                        <button type="button" wire:click="closeDetail"
                                class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                            انصراف
                        </button>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
