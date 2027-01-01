<div class="ip-fade-up space-y-4">

    {{-- ── header ── --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.users.sellers') }}" wire:navigate
               class="grid size-10 place-items-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:border-primary-400 hover:text-primary-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"
               aria-label="بازگشت به فروشندگان">
                <x-icon name="chevron-right" class="size-4.5" />
            </a>
            <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-lg font-black text-white shadow-lg shadow-emerald-600/25">
                {{ mb_substr($seller->full_name ?: ($seller->instagram_username ?: '۹'), 0, 1) }}
            </span>
            <div class="min-w-0">
                <h1 class="truncate text-base font-black leading-6">{{ $seller->full_name ?: '@'.$seller->instagram_username }}</h1>
                <div class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[11px] text-slate-400">
                    <span dir="ltr">{{ \App\Support\Fmt::toFa($seller->phone) }}</span>
                    @if ($seller->instagram_username)
                        <span class="flex items-center gap-1" dir="ltr"><x-icon name="instagram" class="size-3" /> {{ $seller->instagram_username }}</span>
                    @endif
                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $seller->statusClasses() }}">{{ $seller->statusLabel() }}</span>
                </div>
            </div>
        </div>
    </div>

        @if ($shop)
            <a href="{{ route('admin.shops.show', $shop->id) }}" wire:navigate
               class="inline-flex items-center gap-1.5 self-start rounded-full border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-bold text-slate-500 transition hover:border-primary-400 hover:text-primary-600 sm:self-auto dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                <x-icon name="store" class="size-3.5" />
                {{ $shop->name }}
                <span class="text-[9px] font-black text-primary-500">صفحهٔ فروشگاه</span>
            </a>
        @else
            <span class="inline-flex items-center gap-1.5 self-start rounded-full border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-bold text-slate-500 sm:self-auto dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                <x-icon name="store" class="size-3.5" />
                بدون فروشگاه
            </span>
        @endif

    {{-- ── tabs ── --}}
    <div class="scrollbar-hide -mx-1 flex gap-1.5 overflow-x-auto px-1" role="tablist" aria-label="بخش‌های صفحه فروشنده">
        @foreach ([
            'overview'  => ['نمای کلی', 'chart'],
            'products'  => ['محصولات', 'package'],
            'orders'    => ['سفارش‌ها', 'bag'],
            'discounts' => ['کدهای تخفیف', 'tag'],
            'wallet'    => ['کیف پول', 'wallet'],
            'catalog'   => ['دسته، ارسال، فیلتر و کارت', 'layers'],
        ] as $key => [$label, $icon])
            <button type="button" wire:click="$set('tab', '{{ $key }}')" role="tab"
                    :aria-selected="$wire.tab === '{{ $key }}'" wire:key="tab-{{ $key }}"
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-xl px-3.5 py-2 text-[11.5px] font-extrabold transition {{ $tab === $key
                        ? 'bg-primary-600 text-white shadow-md shadow-primary-600/25'
                        : 'bg-slate-100 text-slate-500 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}">
                <x-icon name="{{ $icon }}" class="size-3.5" />
                {{ $label }}
            </button>
        @endforeach
    </div>

    {{-- ══════════════ overview ══════════════ --}}
    @if ($tab === 'overview')
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['label' => 'محصولات', 'value' => \App\Support\Fmt::fa($stats['products']), 'sub' => \App\Support\Fmt::fa($stats['published']).' منتشرشده', 'icon' => 'package', 'tone' => 'from-sky-500 to-cyan-600'],
                ['label' => 'سفارش پرداخت‌شده', 'value' => \App\Support\Fmt::fa($stats['orders']), 'sub' => \App\Support\Fmt::money($stats['goods_total']).' فروش کالا', 'icon' => 'bag', 'tone' => 'from-emerald-500 to-teal-600'],
                ['label' => 'موجودی کیف پول', 'value' => \App\Support\Fmt::money($stats['wallet_balance']), 'sub' => 'قابل برداشت', 'icon' => 'wallet', 'tone' => 'from-amber-500 to-orange-600'],
                ['label' => 'کدهای تخفیف', 'value' => \App\Support\Fmt::fa($stats['discounts']), 'sub' => \App\Support\Fmt::fa($stats['views']).' بازدید محصولات', 'icon' => 'tag', 'tone' => 'from-rose-500 to-pink-600'],
            ] as $card)
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between">
                        <span class="text-[10.5px] font-bold text-slate-400">{{ $card['label'] }}</span>
                        <span class="grid size-8 place-items-center rounded-lg bg-gradient-to-bl {{ $card['tone'] }} text-white shadow-sm">
                            <x-icon name="{{ $card['icon'] }}" class="size-4" />
                        </span>
                    </div>
                    <div class="mt-2 text-lg font-black">{{ $card['value'] }}</div>
                    <div class="text-[10px] text-slate-400">{{ $card['sub'] }}</div>
                </div>
            @endforeach
        </div>

        {{-- ── v0.84.0 — احراز هویت فروشنده: اطلاعات شخصی + مدارک + تایید/رد ── --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5 dark:border-slate-800 dark:bg-slate-900" data-testid="verification-card">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="flex items-center gap-2 text-xs font-extrabold">
                    <x-icon name="shield-check" class="size-4 text-teal-500" />
                    احراز هویت فروشنده
                    @if (! $verificationView['enabled'])
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[9px] font-bold text-slate-400 dark:bg-slate-800">قابلیت خاموش است</span>
                    @endif
                </h3>
                @if ($verification)
                    <div class="flex items-center gap-2">
                        <span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $verification->statusClasses() }}">{{ $verification->statusLabel() }}</span>
                        @if ($verification->reviewed_at)
                            <span class="text-[9px] text-slate-400">بازبینی: {{ \App\Support\JDate::date($verification->reviewed_at) }}</span>
                        @endif
                    </div>
                @endif
            </div>

            {{-- v0.87.0 — وضعیت استعلام کد ملی و شمارهٔ موبایل (درخواست صاحب سایت) --}}
            @if ($verificationView['enabled'])
                @if ($verification && $verification->isNationalCodeLocked())
                    <p class="mt-3 flex items-start gap-2 rounded-xl border border-emerald-200 bg-emerald-50/80 px-3 py-2 text-[10.5px] font-bold leading-5 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/20 dark:text-emerald-300">
                        <x-icon name="shield-check" class="mt-0.5 size-3.5 shrink-0" />
                        <span>
                            کد ملی و شمارهٔ موبایل احراز شده است — تطبیق با استعلام شاهکار تأیید شد.
                            @if ($verification->verifiedMobile())
                                موبایل: <bdi dir="ltr">{{ \App\Support\Fmt::toFa($verification->verifiedMobile()) }}</bdi> ·
                            @endif
                            @if ($verification->national_code_verified_at)
                                تاریخ: {{ \App\Support\JDate::date($verification->national_code_verified_at) }}
                            @endif
                        </span>
                    </p>
                @else
                    <p class="mt-3 flex items-start gap-2 rounded-xl border border-dashed border-amber-300 bg-amber-50/70 px-3 py-2 text-[10.5px] font-bold leading-5 text-amber-700 dark:border-amber-800 dark:bg-amber-950/20 dark:text-amber-300">
                        <x-icon name="alert" class="mt-0.5 size-3.5 shrink-0" />
                        <span>هنوز احراز کدملی و شماره موبایل انجام نشده است — پس از ذخیرهٔ «اطلاعات شخصی» و تطبیقِ موفق با سرویس استعلام، وضعیت همین‌جا تأیید می‌شود.</span>
                    </p>
                @endif
            @endif

            @if (! $verification)
                <p class="mt-3 text-[11px] leading-6 text-slate-400">
                    @if ($verificationView['enabled'])
                        این فروشنده هنوز صفحهٔ «اطلاعات شخصی» را باز نکرده یا چیزی ثبت نکرده است. پس از تکمیل و ثبت از سمت فروشنده، همین‌جا اطلاعات و مدارک او را می‌بینید.
                    @else
                        قابلیت «دریافت مدارک و مجوزها» در تنظیمات فروشگاه‌ها خاموش است — برای فعال‌سازی و تعیین فیلدها به «تنظیمات ← تنظیمات فروشگاه‌ها» بروید.
                    @endif
                </p>
            @else
                                @if ($verificationView['missing'] !== [] && $verification->status !== \App\Models\SellerVerification::STATUS_APPROVED)
                    <p class="mt-3 flex items-start gap-2 rounded-xl border border-dashed border-amber-300 bg-amber-50/70 px-3 py-2 text-[10px] font-semibold leading-5 text-amber-700 dark:border-amber-800 dark:bg-amber-950/20 dark:text-amber-300">
                        <x-icon name="alert" class="mt-0.5 size-3.5 shrink-0" />
                        <span>موارد اجباریِ هنوز ناقص: <b>{{ implode('، ', $verificationView['missing']) }}</b></span>
                    </p>
                @endif

                {{-- اطلاعات شخصی --}}
                <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($verificationView['personal'] as $item)
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 dark:border-slate-700 dark:bg-slate-800/50">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[9.5px] font-bold text-slate-400">{{ $item['label'] }}</span>
                                @if ($item['required'])
                                    <span class="text-[8.5px] font-black text-rose-400">اجباری</span>
                                @endif
                            </div>
                            <div class="mt-1 text-xs font-extrabold {{ $item['value'] ? '' : 'text-slate-300 dark:text-slate-600' }}">
                                {{ $item['value'] ?? '—' }}
                            </div>
                            {{-- v0.86.0 — قفلِ استعلام شاهکار روی کد ملی --}}
                            @if ($item['key'] === 'national_code' && $verification->isNationalCodeLocked())
                                <div class="mt-1.5 flex items-center gap-1 rounded-lg bg-emerald-50 px-2 py-1 text-[8.5px] font-black text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                    <x-icon name="lock" class="size-3 shrink-0" />
                                    تأییدشده با استعلام
                                    @if ($verification->verifiedMobile())
                                        · <bdi dir="ltr">{{ $verification->verifiedMobile() }}</bdi>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                {{-- مدارک و مجوزها --}}
                @if ($verificationView['docs'] !== [])
                    <div class="mt-4 space-y-2">
                        @foreach ($verificationView['docs'] as $doc)
                            <div class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white px-3 py-2.5 dark:border-slate-700 dark:bg-slate-900" wire:key="vdoc-{{ $doc['id'] }}">
                                <span class="grid size-8 shrink-0 place-items-center rounded-lg {{ $doc['type'] === 'image' ? 'bg-violet-100 text-violet-600 dark:bg-violet-950/50 dark:text-violet-400' : 'bg-sky-100 text-sky-600 dark:bg-sky-950/50 dark:text-sky-400' }}">
                                    <x-icon name="{{ \App\Support\SellerIdentity::typeIcon($doc['type']) }}" class="size-4" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5 text-[11px] font-extrabold">
                                        {{ $doc['label'] }}
                                        @if ($doc['required'])
                                            <span class="text-[8.5px] font-black text-rose-400">اجباری</span>
                                        @endif
                                        @if (! $doc['active'])
                                            <span class="rounded-full bg-slate-100 px-1.5 py-0.5 text-[8.5px] font-bold text-slate-400 dark:bg-slate-800">غیرفعال</span>
                                        @endif
                                    </div>
                                    <div class="mt-0.5 text-[10px] font-semibold text-slate-500 dark:text-slate-400">
                                        @if ($doc['answer'] === null)
                                            <span class="text-slate-400">پاسخی ثبت نشده</span>
                                        @elseif ($doc['type'] === 'image')
                                            {{ $doc['answer']->file_path ? 'فایل آپلودشده ↓' : 'بدون فایل' }}
                                        @elseif ($doc['type'] === 'url' && trim((string) $doc['answer']->value) !== '')
                                            <a href="{{ \App\Support\SellerIdentity::urlWithScheme($doc['answer']->value) }}" target="_blank" rel="noopener"
                                               class="inline-flex max-w-full items-center gap-1 font-bold text-primary-600 underline decoration-primary-300 underline-offset-2 dark:text-primary-400" dir="ltr">
                                                <span class="truncate">{{ \Illuminate\Support\Str::limit($doc['answer']->value, 44) }}</span>
                                                <x-icon name="external-link" class="size-3 shrink-0" />
                                            </a>
                                        @elseif ($doc['type'] === 'email' && trim((string) $doc['answer']->value) !== '')
                                            <span dir="ltr">{{ $doc['answer']->displayValue() }}</span>
                                        @elseif ($doc['type'] === 'textarea' && trim((string) $doc['answer']->value) !== '')
                                            <span class="line-clamp-3 block whitespace-pre-line leading-5">{{ $doc['answer']->displayValue() }}</span>
                                        @elseif ($doc['type'] === 'mobile' && trim((string) $doc['answer']->value) !== '')
                                            <span dir="ltr">{{ $doc['answer']->displayValue() }}</span>
                                        @else
                                            {{ $doc['answer']->value !== null && $doc['answer']->value !== '' ? $doc['answer']->displayValue() : 'خالی' }}
                                        @endif
                                    </div>
                                </div>
                                @if ($doc['missing'])
                                    <span class="rounded-full bg-rose-50 px-2 py-1 text-[9px] font-black text-rose-500 dark:bg-rose-950/40 dark:text-rose-400">نفرستاده</span>
                                @endif
                                @if ($doc['answer'] && $doc['type'] === 'image' && $doc['answer']->file_path)
                                    <a href="{{ route('admin.users.sellers.verification-file', ['file' => $doc['answer']->id]) }}" target="_blank" rel="noopener"
                                       class="shrink-0" title="نمایش فایل در اندازهٔ کامل">
                                        <img src="{{ route('admin.users.sellers.verification-file', ['file' => $doc['answer']->id]) }}"
                                             alt="{{ $doc['label'] }}"
                                             class="h-16 w-24 rounded-lg border border-slate-200 object-cover dark:border-slate-700">
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- اکشن‌ها --}}
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    {{-- v0.89.0 — ویرایش اطلاعات شخصی توسط مدیر (خواستهٔ «مدیر باید بتواند ویرایش کند») --}}
                    <button type="button" wire:click="openIdentityEdit"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-primary-200 bg-primary-50 px-4 py-2.5 text-[11px] font-extrabold text-primary-700 transition hover:bg-primary-100 dark:border-primary-900 dark:bg-primary-950/30 dark:text-primary-300">
                        <x-icon name="edit" class="size-3.5" />
                        ویرایش اطلاعات شخصی
                    </button>
                    @if ($verification->status !== \App\Models\SellerVerification::STATUS_APPROVED)
                        <button type="button" wire:click="approveVerification" wire:loading.attr="disabled" wire:target="approveVerification"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2.5 text-[11px] font-extrabold text-white shadow-sm transition hover:bg-emerald-700 disabled:opacity-60">
                            <x-icon name="shield-check" class="size-3.5" />
                            تأیید احراز هویت
                        </button>
                    @endif
                    @if ($verification->status !== \App\Models\SellerVerification::STATUS_REJECTED)
                        <button type="button" wire:click="openRejectVerification"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-[11px] font-extrabold text-rose-600 transition hover:bg-rose-100 dark:border-rose-900 dark:bg-rose-950/30 dark:text-rose-400">
                            <x-icon name="circle-x" class="size-3.5" />
                            رد {{ $verification->status === \App\Models\SellerVerification::STATUS_APPROVED ? '(لغو تأیید)' : 'با دلیل' }}
                        </button>
                    @endif
                    {{-- v0.86.0 — رفع قفل کد ملی (بعد از تیکت تغییر کد ملی) --}}
                    @if ($verification->isNationalCodeLocked())
                        <button type="button" wire:click="unlockNationalCode" wire:loading.attr="disabled" wire:target="unlockNationalCode"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-[11px] font-extrabold text-amber-700 transition hover:bg-amber-100 disabled:opacity-60 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-300"
                                title="بعد از تیکتِ تغییر کد ملی، قفل را باز کنید تا فروشنده بتواند کد را ویرایش کند؛ ذخیرهٔ بعدی دوباره استعلام و قفل می‌شود">
                            <span wire:loading wire:target="unlockNationalCode" class="size-3.5 animate-spin rounded-full border border-amber-400 border-t-transparent"></span>
                            <x-icon name="lock" wire:loading.remove wire:target="unlockNationalCode" class="size-3.5" />
                            رفع قفل کد ملی
                        </button>
                    @endif
                </div>
            @endif
        </div>

        {{-- 14-day chart --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <h3 class="flex items-center gap-2 text-xs font-extrabold">
                    <x-icon name="trending-up" class="size-4 text-primary-500" />
                    فروش ۱۴ روز اخیر (سفارش‌های پرداخت‌شده)
                </h3>
                <span class="text-[10px] font-bold text-slate-400">مجموع: {{ \App\Support\Fmt::money($chart->sum('total')) }}</span>
            </div>

            @php $maxTotal = max($chart->max('total'), 1); @endphp
            <div class="mt-4 flex h-40 items-end gap-1.5" dir="ltr">
                @foreach ($chart as $bar)
                    <div class="group flex flex-1 flex-col items-center gap-1">
                        <div class="w-full rounded-t-md bg-gradient-to-t from-primary-600 to-primary-400 transition-all group-hover:from-primary-700"
                             style="height: {{ max(4, round($bar['total'] / $maxTotal * 130)) }}px"
                             title="{{ $bar['label'] }} — {{ \App\Support\Fmt::money($bar['total']) }}"></div>
                        <span class="text-[8.5px] font-bold text-slate-400">{{ $bar['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- commission + shop info --}}
        <div class="grid gap-3 sm:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="flex items-center gap-2 text-xs font-extrabold"><x-icon name="coins" class="size-4 text-amber-500" /> کمیسیون</h3>
                @if ($seller->hasCommissionOverride())
                    <p class="mt-2 text-xs font-bold">{{ $seller->commission_type === 'fixed' ? 'مبلغ ثابت: '.\App\Support\Fmt::money($seller->commission_value) : \App\Support\Fmt::toFa($seller->commission_value).'٪ از فروش کالا' }}</p>
                @else
                    <p class="mt-2 text-xs font-bold text-slate-400">پیش‌فرض سراسری ({{ \App\Models\Setting::get('shops.commission_type', 'percent') === 'fixed' ? 'ثابت '.\App\Support\Fmt::money((int) \App\Models\Setting::get('shops.commission_value', 0)) : \App\Support\Fmt::toFa((int) \App\Models\Setting::get('shops.commission_value', 0)).'٪' }})</p>
                @endif
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="flex items-center gap-2 text-xs font-extrabold"><x-icon name="store" class="size-4 text-primary-500" /> فروشگاه</h3>
                <p class="mt-2 text-xs font-bold">{{ $shop?->name ?? '—' }}</p>
                <p class="mt-0.5 text-[10px] text-slate-400">
                    {{ \App\Support\Fmt::fa($stats['categories']) }} دسته · {{ \App\Support\Fmt::fa($stats['carriers']) }} روش ارسال · {{ \App\Support\Fmt::fa($stats['filters']) }} فیلتر
                </p>
            </div>
        </div>
    @endif

    {{-- ══════════════ products ══════════════ --}}
    @if ($tab === 'products')
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <label class="relative flex-1">
                    <x-icon name="search" class="absolute right-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                    <input type="search" wire:model.live.debounce.350ms="productSearch" placeholder="جستجوی محصول…"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-4 pr-10 text-sm outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                </label>
                <div class="flex gap-1.5">
                    @foreach (['all' => 'همه', 'published' => 'منتشرشده', 'draft' => 'پیش‌نویس'] as $key => $label)
                        <button type="button" wire:click="$set('productStatus', '{{ $key }}')"
                                class="rounded-xl px-3 py-2 text-[11px] font-bold transition {{ $productStatus === $key
                                    ? 'bg-primary-600 text-white shadow-md shadow-primary-600/25'
                                    : 'bg-slate-100 text-slate-500 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="mt-4 space-y-2">
                @forelse ($products as $product)
                        <div class="flex items-center gap-3 rounded-xl border border-slate-100 p-2.5 transition hover:border-primary-200 dark:border-slate-800" wire:key="p-{{ $product->id }}">
                        <span class="grid size-11 shrink-0 place-items-center overflow-hidden rounded-lg bg-slate-100 dark:bg-slate-800">
                            @if ($product->mainImage)
                                <img src="{{ $product->mainImage->url() }}" alt="{{ $product->name }}" class="size-full object-cover" loading="lazy">
                            @else
                                <x-icon name="package" class="size-4.5 text-slate-300" />
                            @endif
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-xs font-bold">{{ $product->name }}</div>
                            <div class="mt-0.5 flex items-center gap-2 text-[10px] text-slate-400">
                                @if ($product->category)
                                    <span>{{ $product->category->name }}</span>
                                @endif
                                <span>موجودی {{ \App\Support\Fmt::fa($product->stock) }}</span>
                                <span>{{ \App\Support\Fmt::fa($product->views) }} بازدید</span>
                            </div>
                        </div>
                        <div class="shrink-0 text-xs font-extrabold text-primary-600 dark:text-primary-400">{{ \App\Support\Fmt::money($product->price) }}</div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[9.5px] font-bold {{ $product->status === 'published'
                            ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                            : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                            {{ $product->status === 'published' ? 'منتشرشده' : 'پیش‌نویس' }}
                        </span>

                        {{-- v0.89.0 — امکاناتِ کاملِ مدیر: ویرایش / انتشار / حذف --}}
                        <div class="flex shrink-0 items-center gap-1">
                            <a href="{{ route('admin.products.edit', $product->id) }}"
                               class="grid size-8 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-700 dark:text-slate-300"
                               title="ویرایش کامل محصول (فرم مدیر)">
                                <x-icon name="edit" class="size-3.5" />
                            </a>
                            <button type="button" wire:click="toggleProductPublish({{ $product->id }})" wire:loading.attr="disabled" wire:target="toggleProductPublish({{ $product->id }})"
                                    class="grid size-8 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-emerald-300 hover:text-emerald-600 dark:border-slate-700 dark:text-slate-300"
                                    title="{{ $product->status === 'published' ? 'پنهان‌کردن (پیش‌نویس)' : 'انتشار محصول' }}">
                                <x-icon name="{{ $product->status === 'published' ? 'eye-off' : 'eye' }}" class="size-3.5" />
                            </button>
                            <button type="button" wire:click="deleteProduct({{ $product->id }})" wire:confirm="کالای «{{ $product->name }}» برای همیشه حذف می‌شود؛ اگر فروشندگان دیگری به آن پیوسته باشند، مالکیت کاتالوگ به اولین‌شان منتقل می‌شود. ادامه می‌دهید؟" wire:loading.attr="disabled" wire:target="deleteProduct({{ $product->id }})"
                                    class="grid size-8 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-rose-300 hover:text-rose-600 dark:border-slate-700 dark:text-slate-300"
                                    title="حذف محصول">
                                <x-icon name="trash" class="size-3.5" />
                            </button>
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-xs text-slate-400">محصولی یافت نشد.</p>
                @endforelse
            </div>

            @if ($hasMore)
                <div class="mt-3 text-center">
                    <button type="button" wire:click="loadMore" class="rounded-xl border border-slate-200 px-4 py-2 text-[11px] font-bold text-slate-500 transition hover:border-primary-400 hover:text-primary-600 dark:border-slate-700 dark:text-slate-300">
                        نمایش بیشتر
                    </button>
                </div>
            @endif
        </div>
    @endif

    {{-- ══════════════ orders ══════════════ --}}
    @if ($tab === 'orders')
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-wrap gap-1.5">
                @foreach (array_merge(['all' => 'همه'], collect(\App\Models\Order::STATUSES)->mapWithKeys(fn ($s) => [$s => ['pending' => 'در انتظار', 'paid' => 'پرداخت‌شده', 'failed' => 'ناموفق', 'canceled' => 'لغوشده'][$s]])->all()) as $key => $label)
                    <button type="button" wire:click="$set('orderStatus', '{{ $key }}')"
                            class="rounded-xl px-3 py-2 text-[11px] font-bold transition {{ $orderStatus === $key
                                ? 'bg-primary-600 text-white shadow-md shadow-primary-600/25'
                                : 'bg-slate-100 text-slate-500 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[560px] text-right text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-[10.5px] text-slate-400 dark:border-slate-800">
                            <th class="px-3 py-2.5 font-semibold">سفارش</th>
                            <th class="px-3 py-2.5 font-semibold">مشتری</th>
                            <th class="px-3 py-2.5 font-semibold">مبلغ کل</th>
                            <th class="px-3 py-2.5 font-semibold">تاریخ</th>
                            <th class="px-3 py-2.5 font-semibold">وضعیت</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-800/60">
                        @forelse ($orders as $order)
                            <tr wire:key="o-{{ $order->id }}" class="transition hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                <td class="px-3 py-3 text-xs font-extrabold">#{{ \App\Support\Fmt::toFa(str_pad((string) $order->id, 5, '0', STR_PAD_LEFT)) }}</td>
                                <td class="px-3 py-3 text-[11px]">{{ $order->customer?->full_name ?: \App\Support\Fmt::toFa($order->customer?->phone ?? '—') }}</td>
                                <td class="px-3 py-3 text-xs font-bold">{{ \App\Support\Fmt::money($order->total_amount) }}</td>
                                <td class="px-3 py-3 text-[10px] text-slate-400">{{ \App\Support\JDate::date($order->created_at) }}</td>
                                <td class="px-3 py-3">
                                    @php
                                        $tone = match ($order->status) {
                                            'paid' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300',
                                            'pending' => 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
                                            'failed', 'canceled' => 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
                                        };
                                        $lbl = ['pending' => 'در انتظار', 'paid' => 'پرداخت‌شده', 'failed' => 'ناموفق', 'canceled' => 'لغوشده'][$order->status];
                                    @endphp
                                    <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold {{ $tone }}">{{ $lbl }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-8 text-center text-xs text-slate-400">سفارشی یافت نشد.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- ══════════════ discounts ══════════════ --}}
    @if ($tab === 'discounts')
        <div class="grid gap-3 sm:grid-cols-2">
            @forelse ($discounts as $discount)
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900" wire:key="d-{{ $discount->id }}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="rounded-lg bg-slate-900 px-2.5 py-1 font-mono text-[11px] font-extrabold text-white dark:bg-white dark:text-slate-900" dir="ltr">{{ $discount->code }}</span>
                        <div class="flex items-center gap-1.5">
                            <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold {{ $discount->published
                                ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                                {{ $discount->published ? 'فعال' : 'پنهان' }}
                            </span>
                            {{-- v0.89.0 — امکاناتِ مدیر: فعال/پنهان + حذف --}}
                            <button type="button" wire:click="toggleDiscount({{ $discount->id }})" wire:loading.attr="disabled" wire:target="toggleDiscount({{ $discount->id }})"
                                    class="grid size-7 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-emerald-300 hover:text-emerald-600 dark:border-slate-700 dark:text-slate-300"
                                    title="{{ $discount->published ? 'پنهان‌کردن کد' : 'فعال‌کردن کد' }}">
                                <x-icon name="{{ $discount->published ? 'eye-off' : 'eye' }}" class="size-3.5" />
                            </button>
                            <button type="button" wire:click="deleteDiscount({{ $discount->id }})" wire:confirm="کد تخفیف «{{ $discount->code }}» حذف شود؟" wire:loading.attr="disabled" wire:target="deleteDiscount({{ $discount->id }})"
                                    class="grid size-7 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-rose-300 hover:text-rose-600 dark:border-slate-700 dark:text-slate-300"
                                    title="حذف کد تخفیف">
                                <x-icon name="trash" class="size-3.5" />
                            </button>
                        </div>
                    </div>
                    <p class="mt-2 truncate text-xs font-bold">{{ $discount->title }}</p>
                    <div class="mt-1 flex flex-wrap gap-x-3 gap-y-0.5 text-[10px] text-slate-400">
                        <span>{{ $discount->type === 'percent' ? \App\Support\Fmt::toFa($discount->percent).'٪' : \App\Support\Fmt::money($discount->price) }}</span>
                        <span>مصرف {{ \App\Support\Fmt::fa($discount->used_count) }}</span>
                        @if ($discount->ends_at)
                            <span>تا {{ \App\Support\JDate::date($discount->ends_at) }}</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="sm:col-span-2 rounded-2xl border border-dashed border-slate-300 p-8 text-center text-xs text-slate-400 dark:border-slate-700">
                    کد تخفیفی ثبت نشده است.
                </div>
            @endforelse
        </div>
    @endif

    {{-- ══════════════ wallet ══════════════ --}}
    @if ($tab === 'wallet')
        <div class="grid gap-3 lg:grid-cols-3">
            <div class="rounded-2xl bg-gradient-to-br from-primary-600 to-primary-800 p-5 text-white shadow-lg shadow-primary-600/25 lg:col-span-1">
                <p class="text-[11px] font-bold text-white/70">موجودی فعلی کیف پول</p>
                <p class="mt-2 text-2xl font-black">{{ \App\Support\Fmt::money($wallet?->balance ?? 0) }}</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm lg:col-span-2 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="flex items-center gap-2 text-xs font-extrabold"><x-icon name="list" class="size-4 text-primary-500" /> گردش حساب (۲۰ مورد اخیر)</h3>
                <div class="scroll-slim mt-3 max-h-96 space-y-2 overflow-y-auto">
                    @forelse ($transactions as $tx)
                        <div class="flex items-center gap-3 rounded-xl border border-slate-100 p-2.5 dark:border-slate-800" wire:key="tx-{{ $tx->id }}">
                            <span class="grid size-8 shrink-0 place-items-center rounded-lg {{ $tx->isDeposit()
                                ? 'bg-emerald-100 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400'
                                : 'bg-rose-100 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400' }}">
                                <x-icon name="{{ $tx->isDeposit() ? 'arrow-down-left' : 'arrow-up-right' }}" class="size-4" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-[11px] font-bold">{{ $tx->description ?: $tx->typeLabel() }}</div>
                                <div class="text-[9.5px] text-slate-400">{{ \App\Support\JDate::date($tx->created_at) }} · {{ $tx->statusLabel() }}
                                    @if ($tx->commission > 0)
                                        · کمیسیون {{ \App\Support\Fmt::money($tx->commission) }}
                                    @endif
                                </div>
                            </div>
                            <span class="shrink-0 text-xs font-extrabold {{ $tx->isDeposit() ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                {{ $tx->amountLabel() }}
                            </span>
                        </div>
                    @empty
                        <p class="py-8 text-center text-xs text-slate-400">تراکنشی ثبت نشده است.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════════ catalog (categories / carriers / filters / cards) ══════════════ --}}
    @if ($tab === 'catalog')
        <div class="grid gap-3 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="flex items-center gap-2 text-xs font-extrabold"><x-icon name="layers" class="size-4 text-primary-500" /> دسته‌بندی‌های فروشگاه</h3>
                <div class="mt-3 flex flex-wrap gap-1.5">
                    @forelse ($categories as $category)
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10.5px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ $category->name }}</span>
                    @empty
                        <p class="text-[11px] text-slate-400">دسته‌ای ثبت نشده.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="flex items-center gap-2 text-xs font-extrabold"><x-icon name="credit-card" class="size-4 text-emerald-500" /> کارت‌های بانکی <span class="text-[9px] font-bold text-slate-400">— ویرایش/حذف کامل (v0.89.0)</span></h3>
                <div class="mt-3 space-y-2">
                    @forelse ($bankCards as $card)
                        <div class="rounded-xl border border-slate-100 p-2.5 dark:border-slate-800" wire:key="bc-{{ $card->id }}">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="truncate text-[11px] font-bold">{{ $card->bankName() }} — {{ $card->full_name }}</div>
                                    <div class="text-[10px] text-slate-400" dir="ltr">{{ $card->maskedCard() }} · {{ $card->formattedSheba() }}</div>
                                </div>
                                <div class="flex shrink-0 flex-wrap items-center gap-1.5">
                                    {{-- v0.87.0 — وضعیت استعلام مالکیت کارت --}}
                                    @if ($card->isVerified())
                                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[9px] font-bold text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-300" title="مالکیت کارت با استعلام کد ملی تأیید شده است">کارت تأییدشده</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[9px] font-bold text-slate-400 dark:bg-slate-800 dark:text-slate-400" title="هنوز استعلام مالکیت کارت انجام نشده است">احراز نشده</span>
                                    @endif
                                    {{-- v0.89.0 — وضعیت استعلام مالکیت شبا --}}
                                    @if ($card->isShebaVerified())
                                        <span class="rounded-full bg-sky-50 px-2 py-0.5 text-[9px] font-bold text-sky-600 dark:bg-sky-950/40 dark:text-sky-300" title="مالکیت شبا با استعلام کد ملی تأیید شده است">شبا تأییدشده</span>
                                    @endif
                                    @if ($card->is_default)
                                        <span class="rounded-full bg-primary-50 px-2 py-0.5 text-[9px] font-bold text-primary-600 dark:bg-primary-950/40 dark:text-primary-300">پیش‌فرض</span>
                                    @endif
                                </div>
                            </div>
                            {{-- v0.89.0 — امکاناتِ کاملِ مدیر روی کارت --}}
                            <div class="mt-2 flex items-center gap-1.5">
                                <button type="button" wire:click="openCardEdit({{ $card->id }})"
                                        class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-[9.5px] font-bold text-slate-500 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-700 dark:text-slate-300">
                                    <x-icon name="edit" class="size-3" /> ویرایش
                                </button>
                                @unless ($card->is_default)
                                    <button type="button" wire:click="makeCardDefault({{ $card->id }})" wire:loading.attr="disabled" wire:target="makeCardDefault({{ $card->id }})"
                                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-[9.5px] font-bold text-slate-500 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-700 dark:text-slate-300">
                                        <x-icon name="star" class="size-3" /> پیش‌فرض برداشت
                                    </button>
                                @endunless
                                <button type="button" wire:click="confirmDeleteCard({{ $card->id }})"
                                        class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-[9.5px] font-bold text-slate-500 transition hover:border-rose-300 hover:text-rose-600 dark:border-slate-700 dark:text-slate-300">
                                    <x-icon name="trash" class="size-3" /> حذف
                                </button>
                            </div>
                        </div>
                    @empty
                        <p class="text-[11px] text-slate-400">کارتی ثبت نشده.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="flex items-center gap-2 text-xs font-extrabold"><x-icon name="truck" class="size-4 text-sky-500" /> حمل و نقل <span class="text-[9px] font-bold text-slate-400">— مدیریتِ کامل (v0.89.0)</span></h3>
                    <button type="button" wire:click="openCarrierCreate"
                            class="inline-flex items-center gap-1 rounded-lg bg-sky-600 px-3 py-1.5 text-[9.5px] font-extrabold text-white shadow-sm transition hover:bg-sky-700">
                        <x-icon name="plus" class="size-3" /> روش ارسال جدید
                    </button>
                </div>
                <div class="mt-3 space-y-2">
                    @forelse ($carriers as $carrier)
                        <div class="rounded-xl border border-slate-100 p-2.5 dark:border-slate-800" wire:key="c-{{ $carrier->id }}">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex min-w-0 items-center gap-2">
                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-[9px] font-black {{ $carrier->is_active
                                        ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                        : 'bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-400' }}">
                                        {{ $carrier->is_active ? 'فعال' : 'غیرفعال' }}
                                    </span>
                                    <span class="truncate text-[11px] font-extrabold">{{ $carrier->title }}</span>
                                    <span class="shrink-0 text-[9.5px] font-bold {{ $carrier->tariffs->isNotEmpty() ? 'text-emerald-500' : 'text-rose-500' }}">
                                        {{ $carrier->tariffSummaryLabel() }}
                                    </span>
                                </div>
                                <div class="flex shrink-0 items-center gap-1">
                                    <button type="button" wire:click="openCarrierEdit({{ $carrier->id }})"
                                            class="grid size-7 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-700 dark:text-slate-300" title="ویرایش">
                                        <x-icon name="edit" class="size-3" />
                                    </button>
                                    <button type="button" wire:click="toggleCarrier({{ $carrier->id }})" wire:loading.attr="disabled" wire:target="toggleCarrier({{ $carrier->id }})"
                                            class="grid size-7 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-emerald-300 hover:text-emerald-600 dark:border-slate-700 dark:text-slate-300" title="{{ $carrier->is_active ? 'غیرفعال‌کردن' : 'فعال‌کردن' }}">
                                        <x-icon name="{{ $carrier->is_active ? 'pause' : 'play' }}" class="size-3" />
                                    </button>
                                    <button type="button" wire:click="deleteCarrier({{ $carrier->id }})" wire:confirm="روش ارسال «{{ $carrier->title }}» با همهٔ تعرفه‌هایش حذف شود؟" wire:loading.attr="disabled" wire:target="deleteCarrier({{ $carrier->id }})"
                                            class="grid size-7 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-rose-300 hover:text-rose-600 dark:border-slate-700 dark:text-slate-300" title="حذف">
                                        <x-icon name="trash" class="size-3" />
                                    </button>
                                </div>
                            </div>
                            <div class="mt-1 flex flex-wrap gap-1">
                                @foreach ($carrier->tariffs as $tariff)
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[9px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                        {{ $tariff->zoneLabel() }} · {{ $tariff->weightLabel() }} · {{ \App\Support\Fmt::money($tariff->cost) }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="text-[11px] text-slate-400">روش ارسالی ثبت نشده.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="flex items-center gap-2 text-xs font-extrabold"><x-icon name="filter" class="size-4 text-sky-500" /> فیلترهای فروشگاه</h3>
                <div class="mt-3 space-y-2">
                    @forelse ($filters as $filter)
                        <div class="rounded-xl border border-slate-100 p-2.5 dark:border-slate-800" wire:key="f-{{ $filter->id }}">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-extrabold">{{ $filter->title }}</span>
                                <span class="text-[9.5px] font-bold {{ $filter->published ? 'text-emerald-500' : 'text-slate-400' }}">{{ $filter->published ? 'نمایش' : 'پنهان' }}</span>
                            </div>
                            <div class="mt-1 flex flex-wrap gap-1">
                                @foreach ($filter->items as $item)
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[9px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-400">{{ $item->spec_name }}</span>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="text-[11px] text-slate-400">فیلتری ثبت نشده.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    {{-- ── v0.84.0 — مودال رد احراز هویت با دلیل ── --}}
    <x-modal-panel open="$wire.showRejectModal" max-width="md" labelledby="reject-verification-title"
                   close-js="__ipOpen = false; $wire.closeRejectVerification()">
        <form wire:submit.prevent="rejectVerification" class="p-5">
            <h2 id="reject-verification-title" class="flex items-center gap-2 text-sm font-extrabold">
                <span class="grid size-9 place-items-center rounded-xl bg-rose-100 text-rose-600 dark:bg-rose-950/50 dark:text-rose-400">
                    <x-icon name="circle-x" class="size-4.5" />
                </span>
                رد احراز هویت فروشنده
            </h2>
            <p class="mt-2 text-[11px] leading-6 text-slate-400">
                دلیل رد را بنویسید — این متن به‌صورت اعلان به فروشنده می‌رسد و در صفحهٔ «اطلاعات شخصی» او نمایش داده می‌شود تا بتواند اصلاح و دوباره ثبت کند.
            </p>
            <div class="mt-3">
                <label class="mb-1 block text-[11px] font-bold text-slate-500 dark:text-slate-400">دلیل رد</label>
                <textarea wire:model="rejectNote" rows="3" placeholder="مثلاً: تصویر کارت ملی واضح نیست — از روی نسخهٔ اصلی عکس بگیرید."
                          class="w-full resize-none rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs font-semibold outline-none transition focus:border-rose-400 dark:border-slate-700 dark:bg-slate-800"></textarea>
                @error('rejectNote') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
            </div>
            <div class="mt-4 flex items-center justify-end gap-2">
                <button type="button" wire:click="closeRejectVerification"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-extrabold text-slate-500 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                    انصراف
                </button>
                <button type="submit" wire:loading.attr="disabled" wire:target="rejectVerification"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2.5 text-[11px] font-extrabold text-white shadow-sm transition hover:bg-rose-700 disabled:opacity-60">
                    <span wire:loading wire:target="rejectVerification" class="size-3.5 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                    رد و اطلاع‌رسانی به فروشنده
                </button>
            </div>
        </form>
    </x-modal-panel>

    {{-- ══════════════ v0.89.0 — مودال ویرایش کارت بانکی ══════════════ --}}
    <div>
    <x-modal-panel open="$wire.cardModalOpen" max-width="sm" labelledby="card-edit-title" in-frame
                   close-js="$wire.closeCardModal()">
        <x-slot:header>
            <div class="flex items-center justify-between px-5 py-4">
                <h3 id="card-edit-title" class="flex items-center gap-2 text-sm font-extrabold">
                    <span class="grid size-8 place-items-center rounded-xl bg-emerald-600/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                        <x-icon name="credit-card" class="size-4" />
                    </span>
                    ویرایش کارت بانکی
                </h3>
                <button type="button" wire:click="closeCardModal"
                        class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بستن">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
        </x-slot:header>

        <form wire:submit="saveCard" class="space-y-4 px-5 py-5">
            <label class="block">
                <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">نام و نام خانوادگی صاحب کارت <span class="text-rose-500">*</span></span>
                <input type="text" wire:model="cardName" maxlength="60"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs outline-none transition focus:border-emerald-400 dark:border-slate-700 dark:bg-slate-800">
                @error('cardName') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
            </label>

            <label class="block">
                <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">شماره کارت ۱۶ رقمی <span class="text-rose-500">*</span></span>
                <input type="text" inputmode="numeric" dir="ltr" wire:model="cardNumber" maxlength="19" autocomplete="off"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-left font-mono text-xs font-extrabold tracking-[0.14em] outline-none transition focus:border-emerald-400 dark:border-slate-700 dark:bg-slate-800">
                @error('cardNumber') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
            </label>

            <label class="block">
                <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">شماره شبا (۲۴ رقم بعد از IR) <span class="text-rose-500">*</span></span>
                <div dir="ltr" class="flex items-stretch overflow-hidden rounded-xl border border-slate-200 bg-slate-50 focus-within:border-emerald-400 dark:border-slate-700 dark:bg-slate-800">
                    <span class="grid shrink-0 place-items-center border-r border-slate-200 bg-slate-100 px-3 font-mono text-xs font-black text-slate-500 dark:border-slate-600 dark:bg-slate-700/70 dark:text-slate-300">IR</span>
                    <input type="text" inputmode="numeric" wire:model="shebaDigits" maxlength="24" autocomplete="off"
                           class="w-full min-w-0 border-0 bg-transparent px-3 py-2.5 text-left font-mono text-xs font-extrabold tracking-[0.1em] outline-none">
                </div>
                @error('shebaDigits') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
            </label>

            <p class="flex items-start gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 px-3 py-2.5 text-[10px] font-semibold leading-5 text-slate-500 dark:border-slate-700 dark:bg-slate-800/50 dark:text-slate-400">
                <x-icon name="info" class="mt-0.5 size-3.5 shrink-0" />
                اگر شماره کارت یا شبا را عوض کنید، مُهرِ «تأییدشده با استعلام» آن مقدار صادقانه پاک می‌شود (مقدارِ تازه هنوز استعلام نشده است) — فروشنده با افزودن دوباره کارت استعلام می‌گیرد.
            </p>

            <div class="flex items-center justify-end gap-2">
                <button type="button" wire:click="closeCardModal"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-extrabold text-slate-500 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                    انصراف
                </button>
                <button type="submit" wire:loading.attr="disabled" wire:target="saveCard"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2.5 text-[11px] font-extrabold text-white shadow-sm transition hover:bg-emerald-700 disabled:opacity-60">
                    ذخیرهٔ کارت
                </button>
            </div>
        </form>
    </x-modal-panel>
</div>

{{-- ══════════════ v0.89.0 — تأیید حذف کارت بانکی ══════════════ --}}
<div x-data="{ open: false }">
    <x-modal-panel open="$wire.cardConfirmDeleteId !== null" max-width="xs" in-frame close-js="$wire.set('cardConfirmDeleteId', null)">
        <div class="px-5 py-5 text-center">
            <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-rose-100 text-rose-600 dark:bg-rose-950/50 dark:text-rose-400">
                <x-icon name="trash" class="size-5" />
            </span>
            <h3 class="mt-3 text-sm font-extrabold">حذف کارت بانکی</h3>
            <p class="mt-1.5 text-[11px] leading-5 text-slate-500 dark:text-slate-400">این کارت برای همیشه حذف می‌شود و برداشت‌های بعدی به کارتِ پیش‌فرضِ دیگر می‌رود. مطمئنید؟</p>
            <div class="mt-4 grid grid-cols-2 gap-2">
                <button type="button" wire:click="$set('cardConfirmDeleteId', null)"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-extrabold text-slate-500 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                    انصراف
                </button>
                <button type="button" wire:click="deleteCard" wire:loading.attr="disabled" wire:target="deleteCard"
                        class="rounded-xl bg-rose-600 px-4 py-2.5 text-[11px] font-extrabold text-white shadow-sm transition hover:bg-rose-700 disabled:opacity-60">
                    حذف قطعی
                </button>
            </div>
        </div>
    </x-modal-panel>
</div>

{{-- ══════════════ v0.89.0 — مودال ویرایش اطلاعات شخصی ══════════════ --}}
<div>
    <x-modal-panel open="$wire.identityModalOpen" max-width="sm" labelledby="identity-edit-title" in-frame
                   close-js="$wire.closeIdentityModal()">
        <x-slot:header>
            <div class="flex items-center justify-between px-5 py-4">
                <h3 id="identity-edit-title" class="flex items-center gap-2 text-sm font-extrabold">
                    <span class="grid size-8 place-items-center rounded-xl bg-primary-600/10 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                        <x-icon name="shield-check" class="size-4" />
                    </span>
                    ویرایش اطلاعات شخصی
                </h3>
                <button type="button" wire:click="closeIdentityModal"
                        class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بستن">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
        </x-slot:header>

        <form wire:submit="saveIdentity" class="space-y-4 px-5 py-5">
            <div class="grid grid-cols-2 gap-3">
                <label class="block">
                    <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">نام</span>
                    <input type="text" wire:model="identityFirstName" maxlength="80"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                    @error('identityFirstName') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">نام خانوادگی</span>
                    <input type="text" wire:model="identityLastName" maxlength="80"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                    @error('identityLastName') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                </label>
            </div>

            <label class="block">
                <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">کد ملی (۱۰ رقم)</span>
                <input type="text" inputmode="numeric" dir="ltr" wire:model="identityNationalCode" maxlength="10" autocomplete="off"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-left font-mono text-xs font-extrabold outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                @error('identityNationalCode') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
            </label>

            <label class="block">
                <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">تاریخ تولد (جلالی — مثل ۱۳۷۰/۰۵/۲۰؛ خالی = بدون تاریخ)</span>
                <input type="text" inputmode="numeric" dir="ltr" wire:model="identityBirthDate" maxlength="10" placeholder="1370/05/20" autocomplete="off"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-left font-mono text-xs font-extrabold outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                @error('identityBirthDate') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
            </label>

            @if ($verification?->isNationalCodeLocked())
                <p class="flex items-start gap-2 rounded-xl border border-dashed border-amber-300 bg-amber-50/70 px-3 py-2.5 text-[10px] font-semibold leading-5 text-amber-700 dark:border-amber-800 dark:bg-amber-950/20 dark:text-amber-300">
                    <x-icon name="lock" class="mt-0.5 size-3.5 shrink-0" />
                    کد ملی این فروشنده با استعلام شاهکار تأیید و قفل شده است؛ اگر کد را عوض کنید، مُهرِ استعلام پاک می‌شود و فروشنده باید در ذخیرهٔ بعدیِ خودش دوباره استعلام بگیرد.
                </p>
            @endif

            <div class="flex items-center justify-end gap-2">
                <button type="button" wire:click="closeIdentityModal"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-extrabold text-slate-500 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                    انصراف
                </button>
                <button type="submit" wire:loading.attr="disabled" wire:target="saveIdentity"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-primary-600 px-4 py-2.5 text-[11px] font-extrabold text-white shadow-sm transition hover:bg-primary-700 disabled:opacity-60">
                    ذخیرهٔ اطلاعات
                </button>
            </div>
        </form>
    </x-modal-panel>
</div>

{{-- ══════════════ v0.89.0 — مودال کاملِ حمل و نقل (حمل و نقل = همهٔ امکاناتِ پنل فروشنده) ══════════════ --}}
<div x-data="{ tab: 'base' }">
    <x-modal-panel open="$wire.carrierModalOpen" max-width="2xl" labelledby="carrier-modal-title" in-frame
                   close-js="$wire.closeCarrierModal()">
        <x-slot:header>
            <div class="flex items-center justify-between px-5 py-4">
                <h3 id="carrier-modal-title" class="flex items-center gap-2 text-sm font-extrabold">
                    <span class="grid size-8 place-items-center rounded-xl bg-sky-600/10 text-sky-600 dark:bg-sky-500/15 dark:text-sky-400">
                        <x-icon name="truck" class="size-4" />
                    </span>
                    {{ $carrierEditId ? 'ویرایش روش ارسال' : 'روش ارسال جدید' }}
                </h3>
                <button type="button" wire:click="closeCarrierModal"
                        class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بستن">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
        </x-slot:header>

        <form wire:submit="saveCarrier" class="px-5 py-5">
            {{-- تب‌ها --}}
            <div class="mb-4 flex gap-1.5 rounded-xl bg-slate-100 p-1 dark:bg-slate-800">
                @foreach (['base' => 'اطلاعات کلی', 'zones' => 'مناطق و هزینه‌ها', 'ranges' => 'بازهٔ زمانی ارسال'] as $key => $label)
                    <button type="button" @click="tab = '{{ $key }}'"
                            :class="tab === '{{ $key }}' ? 'bg-white shadow-sm text-sky-700 dark:bg-slate-900 dark:text-sky-300' : 'text-slate-500 dark:text-slate-400'"
                            class="flex-1 rounded-lg px-3 py-2 text-[11px] font-extrabold transition">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            {{-- ═══ تب ۱ — اطلاعات کلی ═══ --}}
            <div x-show="tab === 'base'" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">عنوان روش ارسال <span class="text-rose-500">*</span></span>
                        <input type="text" wire:model="carrierTitle" placeholder="مثلاً: پست پیشتاز" maxlength="120"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs outline-none transition focus:border-sky-400 dark:border-slate-700 dark:bg-slate-800">
                        @error('carrierTitle') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">زمان انتظار (توضیح کوتاه)</span>
                        <input type="text" wire:model="carrierWaitingTime" placeholder="مثلاً: ۲ تا ۴ روز کاری" maxlength="120"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs outline-none transition focus:border-sky-400 dark:border-slate-700 dark:bg-slate-800">
                        @error('carrierWaitingTime') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </label>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">حداکثر وزن بسته (گرم)</span>
                        <input type="text" inputmode="numeric" wire:model="carrierMaxPackageWeight"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs outline-none transition focus:border-sky-400 dark:border-slate-700 dark:bg-slate-800">
                        @error('carrierMaxPackageWeight') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">حداقل وزن بسته (گرم)</span>
                        <input type="text" inputmode="numeric" wire:model="carrierMinPackageWeight"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs outline-none transition focus:border-sky-400 dark:border-slate-700 dark:bg-slate-800">
                        @error('carrierMinPackageWeight') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </label>
                </div>
                <label class="block">
                    <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">توضیحات</span>
                    <textarea wire:model="carrierDescription" rows="3" maxlength="2000"
                              class="w-full resize-none rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs outline-none transition focus:border-sky-400 dark:border-slate-700 dark:bg-slate-800"></textarea>
                    @error('carrierDescription') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                </label>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">تصویر روش ارسال</span>
                        <input type="file" wire:model="carrierImage" accept="image/png,image/jpeg,image/webp"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-[11px] file:mr-2 file:rounded-lg file:border-0 file:bg-sky-600 file:px-3 file:py-1.5 file:text-[10px] file:font-bold file:text-white dark:border-slate-700 dark:bg-slate-800">
                        @error('carrierImage') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </label>
                    @if ($carrierEditId)
                        <label class="flex items-center gap-2 self-end pb-1 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            <input type="checkbox" wire:model="carrierRemoveImage" class="size-4 rounded border-slate-300 text-rose-600">
                            حذف تصویرِ ذخیره‌شده
                        </label>
                    @endif
                </div>
                <label class="flex items-center gap-2 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                    <input type="checkbox" wire:model="carrierIsActive" class="size-4 rounded border-slate-300 text-sky-600">
                    روش ارسال فعال است (برای مشتریان نمایش داده می‌شود)
                </label>
            </div>

            {{-- ═══ تب ۲ — مناطق و هزینه‌ها ═══ --}}
            <div x-show="tab === 'zones'" x-cloak class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">استان مبدأ <span class="text-rose-500">*</span></span>
                        <select wire:model.live="carrierProvinceId"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs outline-none transition focus:border-sky-400 dark:border-slate-700 dark:bg-slate-800">
                            <option value="0">— انتخاب استان —</option>
                            @foreach ($carrierProvinces as $province)
                                <option value="{{ $province->id }}">{{ $province->name }}</option>
                            @endforeach
                        </select>
                        @error('carrierProvinceId') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">شهر مبدأ</span>
                        <select wire:model="carrierCityId"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs outline-none transition focus:border-sky-400 dark:border-slate-700 dark:bg-slate-800">
                            <option value="0">— انتخاب شهر —</option>
                            @foreach ($carrierOriginCities as $city)
                                <option value="{{ $city->id }}">{{ $city->name }}</option>
                            @endforeach
                        </select>
                        @error('carrierCityId') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </label>
                </div>

                <label class="flex items-center gap-2 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                    <input type="checkbox" wire:model="carrierCarrigeForward" class="size-4 rounded border-slate-300 text-sky-600">
                    پرداخت هزینهٔ ارسال به‌عهدهٔ گیرنده (کرایه در مقصد)
                </label>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">هزینهٔ پایهٔ ارسال (تومان)</span>
                        <input type="text" inputmode="numeric" wire:model="carrierBasePrice"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs outline-none transition focus:border-sky-400 dark:border-slate-700 dark:bg-slate-800">
                        @error('carrierBasePrice') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">هزینهٔ اضافه (تومان)</span>
                        <input type="text" inputmode="numeric" wire:model="carrierExtraCost"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs outline-none transition focus:border-sky-400 dark:border-slate-700 dark:bg-slate-800">
                        @error('carrierExtraCost') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">وزن ارسال رایگان (گرم)</span>
                        <input type="text" inputmode="numeric" wire:model="carrierFreeShippingWeight"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs outline-none transition focus:border-sky-400 dark:border-slate-700 dark:bg-slate-800">
                        @error('carrierFreeShippingWeight') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">هزینهٔ ارسال رایگان بعد از وزن (تومان)</span>
                        <input type="text" inputmode="numeric" wire:model="carrierFreeShippingPrice"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs outline-none transition focus:border-sky-400 dark:border-slate-700 dark:bg-slate-800">
                        @error('carrierFreeShippingPrice') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </label>
                </div>

                <div>
                    <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">محدودهٔ تحت پوشش</span>
                    <div class="flex gap-1.5">
                        @foreach (['all' => 'همهٔ شهرها', 'select_city' => 'انتخاب شهر'] as $key => $label)
                            <button type="button" wire:click="$set('carrierCoveredCities', '{{ $key }}')"
                                    class="rounded-xl px-3 py-2 text-[10.5px] font-bold transition {{ $carrierCoveredCities === $key
                                        ? 'bg-sky-600 text-white shadow-sm' : 'bg-slate-100 text-slate-500 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300' }}">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                @if ($carrierCoveredCities === \App\Models\Carrier::COVERED_SELECT_CITY)
                    <div class="rounded-2xl border border-slate-200 p-3.5 dark:border-slate-700">
                        <div class="flex flex-wrap items-center gap-2">
                            <select wire:model.live="carrierZoneProvinceId"
                                    class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-[11px] outline-none dark:border-slate-700 dark:bg-slate-800">
                                <option value="0">— فیلتر استان —</option>
                                @foreach ($carrierProvinces as $province)
                                    <option value="{{ $province->id }}">{{ $province->name }}</option>
                                @endforeach
                            </select>
                            <span class="text-[10px] text-slate-400">{{ \App\Support\Fmt::fa(count($carrierCoveredCityIds)) }} شهر انتخاب شده</span>
                        </div>
                        @if ($carrierZoneProvinceId > 0)
                            <div class="mt-2.5 grid max-h-40 grid-cols-2 gap-1.5 overflow-y-auto scroll-slim sm:grid-cols-3">
                                @foreach ($carrierZoneCities as $city)
                                    <label class="flex items-center gap-1.5 rounded-lg bg-slate-50 px-2 py-1.5 text-[10.5px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                        <input type="checkbox" wire:model.live="carrierCoveredCityIds" value="{{ $city->id }}" class="size-3.5 rounded border-slate-300 text-sky-600">
                                        {{ $city->name }}
                                    </label>
                                @endforeach
                            </div>
                        @endif
                        @if ($carrierCoveredNames->isNotEmpty())
                            <div class="mt-2.5 flex flex-wrap gap-1">
                                @foreach ($carrierCoveredNames as $city)
                                    <span class="rounded-full bg-sky-50 px-2 py-0.5 text-[9px] font-bold text-sky-600 dark:bg-sky-950/40 dark:text-sky-300">{{ $city->name }}</span>
                                @endforeach
                            </div>
                        @endif
                        @error('carrierCoveredCityIds') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </div>
                @endif

                {{-- تعرفه‌های وزنی --}}
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold text-slate-600 dark:text-slate-300">تعرفه‌های وزنی (پله‌های هزینه بر اساس وزن)</span>
                        <button type="button" wire:click="addCarrierTariffRow" class="inline-flex items-center gap-1 rounded-lg border border-sky-300 px-2.5 py-1.5 text-[10px] font-extrabold text-sky-600 transition hover:bg-sky-50 dark:border-sky-800 dark:text-sky-300">
                            <x-icon name="plus" class="size-3" /> افزودن پله
                        </button>
                    </div>
                    @if (count($carrierTariffs) > 0)
                        <div class="mt-2 space-y-2">
                            @foreach ($carrierTariffs as $index => $tariff)
                                <div class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 p-2.5 dark:border-slate-700" wire:key="tariff-{{ $index }}">
                                    <select wire:model="carrierTariffs.{{ $index }}.zone_type"
                                            class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1.5 text-[10.5px] font-bold outline-none dark:border-slate-700 dark:bg-slate-800">
                                        @foreach (\App\Models\CarrierTariff::ZONES as $zoneKey => $zoneLabel)
                                            <option value="{{ $zoneKey }}">{{ $zoneLabel }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" inputmode="numeric" wire:model="carrierTariffs.{{ $index }}.max_weight" placeholder="حداکثر وزن (گرم)"
                                           class="w-40 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-[10.5px] outline-none dark:border-slate-700 dark:bg-slate-800">
                                    <input type="text" inputmode="numeric" wire:model="carrierTariffs.{{ $index }}.cost" placeholder="هزینه (تومان)"
                                           class="w-36 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-[10.5px] outline-none dark:border-slate-700 dark:bg-slate-800">
                                    <button type="button" wire:click="removeCarrierTariffRow({{ $index }})" class="grid size-7 place-items-center rounded-lg border border-slate-200 text-slate-400 transition hover:border-rose-300 hover:text-rose-500 dark:border-slate-700">
                                        <x-icon name="x" class="size-3" />
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-2 text-[10px] text-slate-400">بدون پلهٔ تعرفه، هزینهٔ پایه برای همهٔ وزن‌ها اعمال می‌شود.</p>
                    @endif
                    @error('carrierTariffs.*.max_weight') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    @error('carrierTariffs.*.cost') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- ═══ تب ۳ — بازهٔ زمانی ارسال ═══ --}}
            <div x-show="tab === 'ranges'" x-cloak class="space-y-4">
                <div>
                    <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">نوع بازهٔ زمانی</span>
                    <div class="flex gap-1.5">
                        @foreach (['default' => 'بازهٔ ثابت (متن پیش‌فرض)', 'user_select' => 'انتخاب توسط مشتری'] as $key => $label)
                            <button type="button" wire:click="$set('carrierDeliveryTimeType', '{{ $key }}')"
                                    class="rounded-xl px-3 py-2 text-[10.5px] font-bold transition {{ $carrierDeliveryTimeType === $key
                                        ? 'bg-sky-600 text-white shadow-sm' : 'bg-slate-100 text-slate-500 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300' }}">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <label class="block">
                    <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">شروع بازه (روز بعد از ثبت سفارش)</span>
                    <select wire:model="carrierStartDaysAfterOrder"
                            class="w-40 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs outline-none dark:border-slate-700 dark:bg-slate-800">
                        @for ($d = 1; $d <= 11; $d++)
                            <option value="{{ $d }}">{{ \App\Support\Fmt::fa($d) }} روز بعد</option>
                        @endfor
                    </select>
                    @error('carrierStartDaysAfterOrder') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                </label>

                @if ($carrierDeliveryTimeType === \App\Models\Carrier::TIME_DEFAULT)
                    <label class="block">
                        <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">متن بازهٔ پیش‌فرض <span class="text-rose-500">*</span></span>
                        <input type="text" wire:model="carrierDefaultDeliveryRange" placeholder="مثلاً: یکشنبه ۱۲ اسفند" maxlength="150"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs outline-none transition focus:border-sky-400 dark:border-slate-700 dark:bg-slate-800">
                        @error('carrierDefaultDeliveryRange') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </label>
                @else
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">طول بازهٔ انتخابی مشتری</span>
                            <select wire:model="carrierUserSelectRanges"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs outline-none dark:border-slate-700 dark:bg-slate-800">
                                @foreach ([7 => '۷ روزه', 10 => '۱۰ روزه', 15 => '۱۵ روزه', 20 => '۲۰ روزه'] as $days => $label)
                                    <option value="{{ $days }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('carrierUserSelectRanges') <p class="mt-1.5 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </label>
                        <div class="space-y-2 self-end pb-1">
                            <label class="flex items-center gap-2 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                                <input type="checkbox" wire:model="carrierDisableFridays" class="size-4 rounded border-slate-300 text-sky-600">
                                جمعه‌ها از روزهای انتخابی حذف شود
                            </label>
                            <label class="flex items-center gap-2 text-[11px] font-bold {{ $holidaysUnavailable ? 'text-slate-400' : 'text-slate-600 dark:text-slate-300' }}">
                                <input type="checkbox" wire:model="carrierDisableHolidays" @disabled($holidaysUnavailable) class="size-4 rounded border-slate-300 text-sky-600">
                                تعطیلات رسمی حذف شود
                                @if ($holidaysUnavailable)
                                    <span class="text-[9px] text-rose-400">(فایل تعطیلاتِ {{ \App\Support\Fmt::fa($holidaysFileMissingYear) }} موجود نیست)</span>
                                @endif
                            </label>
                        </div>
                    </div>
                @endif
            </div>

            @if ($errors->any())
                <div class="mt-4 flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-[10.5px] font-bold text-rose-600 dark:border-rose-900 dark:bg-rose-950/30 dark:text-rose-300">
                    <x-icon name="alert" class="mt-0.5 size-3.5 shrink-0" />
                    {{ $errors->first() }} — تبِ مربوط به خطا را باز کنید.
                </div>
            @endif

            <div class="mt-5 flex items-center justify-end gap-2">
                <button type="button" wire:click="closeCarrierModal"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-extrabold text-slate-500 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                    انصراف
                </button>
                <button type="submit" wire:loading.attr="disabled" wire:target="saveCarrier"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-5 py-2.5 text-[11px] font-extrabold text-white shadow-sm transition hover:bg-sky-700 disabled:opacity-60">
                    {{ $carrierEditId ? 'ذخیرهٔ تغییرات' : 'ایجاد روش ارسال' }}
                </button>
            </div>
        </form>
    </x-modal-panel>
</div></div>
