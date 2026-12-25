{{-- ═══════════════════════════════════════════════════════════════════
     FAQ (v0.56.0) — «سوالات متداول مالونا»  /faq
     Full public FAQ page: every active row from the DB (admin CRUD:
     admin.faqs) + live search filter. The homepage shows a featured
     teaser section and deep-links here.

     Chrome shared with landing/terms (fonts, theme-vars, seo-head,
     footer) so brand settings always apply. The landing loads NO
     Alpine/Livewire bundle — the search filter is vanilla JS like the
     newsletter form.
     ═══════════════════════════════════════════════════════════════════ --}}
@php
    $ipAppName = \App\Support\Theme::resolve()['app_name'];
    $faqCount = $faqs->count();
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
            <div class="mx-auto max-w-4xl px-4 py-10 text-center sm:px-6 sm:py-12">
                <span class="inline-flex items-center gap-2 rounded-full border border-primary-200 bg-primary-50 px-4 py-1.5 text-xs font-black text-primary-700 dark:border-primary-800 dark:bg-primary-950/50 dark:text-primary-300">
                    <x-icon name="info" class="size-3.5" />
                    سوالات متداول
                </span>
                <h1 class="mt-4 text-2xl font-black tracking-tight sm:text-3xl">هر چیزی که دربارهٔ فروش در {{ $ipAppName }} می‌پرسند</h1>
                <p class="mx-auto mt-4 max-w-2xl text-[13.5px] leading-7 text-slate-600 dark:text-slate-300">
                    از ثبت‌نام و ساخت فروشگاه تا کمیسیون، واریز پول، استوری و نردبان — پاسخ کامل و رک. اگر سوال‌تان اینجا نبود، از پشتیبانی داخل پنل بپرسید.
                </p>

                {{-- live search (vanilla JS — no framework on landing pages) --}}
                <div class="relative mx-auto mt-7 max-w-xl">
                    <span class="pointer-events-none absolute inset-y-0 right-4 grid place-items-center text-slate-400">
                        <x-icon name="search" class="size-4.5" />
                    </span>
                    <input id="faq-search" type="search" autocomplete="off"
                           placeholder="جست‌وجو در سوالات… (مثلاً: کمیسیون، پول، استوری)"
                           aria-label="جست‌وجو در سوالات متداول"
                           class="w-full rounded-2xl border border-slate-300 bg-white py-3.5 pr-12 pl-4 text-sm font-bold shadow-sm outline-none transition placeholder:text-slate-400 focus:border-primary-500 focus:ring-4 focus:ring-primary-500/15 dark:border-slate-700 dark:bg-slate-900 dark:placeholder:text-slate-500">
                </div>
                <p id="faq-counter" class="mt-3 text-[11px] font-bold text-slate-400">{{ \App\Support\Fmt::toFa($faqCount) }} سوال و پاسخ</p>
            </div>
        </div>

        {{-- ═══════════════════ Q&A LIST ═══════════════════ --}}
        <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6">
            <div id="faq-list" class="space-y-3">
                @forelse ($faqs as $faq)
                    <details class="ip-reveal faq-item group rounded-2xl border border-slate-200 bg-white transition open:border-primary-200 open:shadow-lg dark:border-slate-800 dark:bg-slate-900 dark:open:border-primary-800"
                             data-search="{{ mb_strtolower($faq->question.' '.$faq->answer) }}"
                             wire:key="faq-{{ $faq->id }}">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 text-sm font-extrabold text-slate-700 [&::-webkit-details-marker]:hidden dark:text-slate-200">
                            <span class="faq-q">{{ $faq->question }}</span>
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-slate-100 text-slate-400 shadow-sm transition group-open:rotate-180 group-open:text-primary-600 dark:bg-slate-800">
                                <x-icon name="chevron-down" class="size-4" />
                            </span>
                        </summary>
                        <p class="faq-a border-t border-slate-100 px-5 py-4 text-sm leading-8 text-slate-500 dark:border-slate-800 dark:text-slate-400">{{ $faq->answer }}</p>
                    </details>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm font-bold text-slate-400 dark:border-slate-700 dark:bg-slate-900">
                        فعلاً سوالی ثبت نشده است.
                    </div>
                @endforelse
            </div>

            <p id="faq-empty" class="hidden rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm font-bold text-slate-400 dark:border-slate-700 dark:bg-slate-900">
                پاسخی برای عبارت جست‌وجو پیدا نشد؛ کلمهٔ دیگری را امتحان کنید.
            </p>

            {{-- CTA --}}
            <div class="mt-10 overflow-hidden rounded-3xl p-[1.5px]" style="background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D));">
                <div class="rounded-[calc(1.5rem-1px)] bg-white p-7 text-center dark:bg-slate-900">
                    <h2 class="text-lg font-black">سوال‌تان جوابش را نگرفت؟ فروشگاه‌تان را بسازید و بپرسید!</h2>
                    <p class="mx-auto mt-2 max-w-lg text-[13px] leading-7 text-slate-500 dark:text-slate-400">
                        ثبت‌نام کمتر از یک دقیقه است و پشتیبانی داخل پنل، کنارتان است. فروشنده‌های ۳۰ روز اول پاسخ‌گویی فوری دارند.
                    </p>
                    <a href="/seller/login?mode=register"
                       class="mt-5 inline-flex items-center gap-2 rounded-2xl px-7 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-primary-600/30 transition hover:brightness-105 active:scale-[.98]"
                       style="background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D));">
                        <x-icon name="sparkles" class="size-4.5" />
                        ساخت فروشگاه رایگان
                    </a>
                </div>
            </div>
        </div>
    </main>

    {{-- ═══════════════════ FOOTER (shared with landing) ═══════════════════ --}}
    @include('landing.sections.footer', ['c' => \App\Support\LandingContent::section('footer'), 'ipAppName' => $ipAppName])

    <script>
    (function () {
        var input  = document.getElementById('faq-search');
        var list   = document.getElementById('faq-list');
        var empty  = document.getElementById('faq-empty');
        var count  = document.getElementById('faq-counter');
        if (!input || !list) return;

        var fa = function (n) { return String(n).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); };

        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            var visible = 0;
            list.querySelectorAll('.faq-item').forEach(function (item) {
                var hay = item.getAttribute('data-search') || '';
                var hit = q === '' || hay.indexOf(q) !== -1;
                item.classList.toggle('hidden', !hit);
                if (hit) { item.open = q !== ''; }
            });
            empty && empty.classList.toggle('hidden', visible > 0);
            count && (count.textContent = q === '' ? fa({{ $faqCount }}) + ' سوال و پاسخ' : fa(visible) + ' نتیجه پیدا شد');
        });
    })();
    </script>

</body>
</html>
