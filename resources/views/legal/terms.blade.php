{{-- ═══════════════════════════════════════════════════════════════════
     TERMS (v0.54.0; DB-backed v0.56.0) — «قوانین و مقررات مالونا»  /terms
     One long-form legal document with a sticky TOC + anchor deep-links
     (#sellers / #buyers / #privacy / #prohibited …) used by the landing
     footer («قوانین و مقررات» group).

     v0.56.0: ALL 17 sections now render from the DB (term_sections) and
     are editable from the admin panel (admin.terms). The controller
     pre-parses each section's line-based body into items:
       ['t' => 'paragraph', 'sub' => ['dashed', …]]   (t may be '')
     §17 (slug «contact») keeps its special layout: live footer-setting
     contact cards + owner placeholders (settings terms.owner_*) + the
     closing confirmation line stored in its body.

     Chrome is SHARED with the landing page (fonts, theme-vars, seo-head,
     footer partial) so the document always follows the live brand
     settings. ═════════════════════════════════════════════════════════ --}}
@php
    /* ONE init block at the very top — Blade's raw-block matcher breaks
       when an inline php one-liner directive coexists with a full php
       block (landing/sections/footer documents the same trap). Never
       spell those directives literally inside Blade comments. */
    $ipAppName = \App\Support\Theme::resolve()['app_name'];
    $faNums = ['۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '۱۰', '۱۱', '۱۲'];
    $ownerFields = [
        ['label' => 'نام مالک یا شرکت بهره‌بردار', 'value' => $owner['name'] ?? ''],
        ['label' => 'شناسهٔ ملی / شمارهٔ ثبت', 'value' => $owner['national_id'] ?? ''],
        ['label' => 'نشانی کامل و معتبر', 'value' => $owner['address'] ?? ''],
    ];
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl" data-panel="landing">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $seo['title'] }}</title>
    <meta name="description" content="{{ $seo['description'] }}">
    <link rel="canonical" href="{{ $seo['canonical'] }}">
    @include('partials.seo-head', ['seo' => $seo])
    <link rel="stylesheet" href="/fonts/vazirmatn.css">
    @include('partials.brand-favicon')
    @include('partials.theme-vars')
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-dvh flex-col bg-slate-100 text-slate-900 dark:bg-slate-950 dark:text-slate-100">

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

                {{-- quick jump cards (stable anchors) --}}
                <div class="mx-auto mt-8 grid max-w-4xl grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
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

                {{-- sticky TOC (desktop) — built from the DB sections --}}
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

                            @if ($sec['isContact'])
                                {{-- ۱۷. راه‌های ارتباط رسمی — live footer-setting cards + owner placeholders --}}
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

                                {{-- owner-only fields — admin-editable (terms.owner_*); empty = pending placeholder --}}
                                <div class="mt-4 rounded-xl border border-amber-300/70 bg-amber-50 p-4 dark:border-amber-800/60 dark:bg-amber-950/30">
                                    <p class="flex items-center gap-2 text-[12px] font-black text-amber-700 dark:text-amber-300">
                                        <x-icon name="alert" class="size-4" />
                                        اطلاعات مالک پلتفرم:
                                    </p>
                                    <ul class="mt-3 space-y-2 text-[13px] font-bold leading-6 text-amber-800 dark:text-amber-200/90">
                                        @foreach ($ownerFields as $of)
                                            <li class="flex items-center justify-between gap-3 rounded-lg bg-white/60 px-3 py-2 dark:bg-black/20">
                                                <span>{{ $of['label'] }}</span>
                                                @if (trim($of['value']) !== '')
                                                    <span class="text-[12px] font-black text-amber-900 dark:text-amber-100">{{ $of['value'] }}</span>
                                                @else
                                                    <span class="text-[11px] font-medium text-amber-600 dark:text-amber-400">در انتظار تکمیل</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>

                                @if (trim($sec['closing']) !== '')
                                    <p class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4 text-[13px] font-bold leading-7 text-slate-600 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300">
                                        {{ $sec['closing'] }}
                                    </p>
                                @endif
                            @else
                                <ol class="mt-4 space-y-3">
                                    @foreach ($sec['items'] as $item)
                                        <li class="flex gap-3">
                                            @if (trim($item['t']) !== '')
                                                <span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-md bg-slate-100 text-[11px] font-black text-slate-500 dark:bg-slate-800 dark:text-slate-400">{{ $faNums[$loop->index] ?? \App\Support\Fmt::toFa($loop->index + 1) }}</span>
                                            @endif
                                            <div class="min-w-0 flex-1">
                                                @if (trim($item['t']) !== '')
                                                    <p class="text-[13.5px] leading-7 text-slate-700 dark:text-slate-200">{!! $item['t'] !!}</p>
                                                @endif
                                                @if (! empty($item['sub']))
                                                    <ul @class(['mt-2 space-y-1.5 border-r-2 border-slate-100 pr-3 dark:border-slate-800', 'mt-0' => trim($item['t']) === ''])>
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
                                    @endforeach
                                </ol>
                            @endif
                        </section>
                    @endforeach
                </article>
            </div>
        </div>
    </main>

    {{-- ═══════════════════ FOOTER (shared with landing) ═══════════════════ --}}
    @include('landing.sections.footer', ['c' => \App\Support\LandingContent::section('footer'), 'ipAppName' => $ipAppName])

</body>
</html>
