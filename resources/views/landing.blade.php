<!DOCTYPE html>
<html lang="fa" dir="rtl" data-panel="landing">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ \App\Models\Setting::get('seo.meta_description', 'Mallona — از پیج اینستاگرام تا فروشگاه آنلاین کامل؛ ثبت‌نام با شماره موبایل، پرداخت امن ایرانی، کیف پول و تسویه، ارسال با پست پیشتاز و دو اپ مستقل قابل نصب روی گوشی.') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php($ipAppName = \App\Support\Theme::resolve()['app_name'])
<title>{{ $ipAppName }} — از پیج اینستاگرام تا فروشگاه آنلاین</title>
    <link rel="stylesheet" href="/fonts/vazirmatn.css">
    @include('partials.brand-favicon')
    @include('partials.theme-vars')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>document.documentElement.classList.add('js');</script>
@include('partials.seo-head')
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 transition-colors">

    {{-- ═══════════════════ HEADER ═══════════════════ --}}
    <header class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/80 backdrop-blur-xl dark:border-slate-800/80 dark:bg-slate-950/80">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4 sm:px-6">
            <a href="/" class="flex shrink-0 items-center gap-2.5" aria-label="{{ $ipAppName }}">
                @if (\App\Support\Branding::logoUrl())
                    <img src="{{ \App\Support\Branding::logoUrl() }}" alt="{{ $ipAppName }}" class="size-9 rounded-xl object-contain">
                @else
                    {{-- v0.50.0 — the default brand mark is the Mallona logo
                         (public/images/logo.svg) at 36px; the wordmark next
                         to it stays HTML so the configured app_name is used. --}}
                    <img src="/images/logo.svg" alt="{{ $ipAppName }}" class="size-9" width="36" height="36">
                @endif
                <span class="text-lg font-extrabold tracking-tight">
                    @if ($ipAppName === 'Mallona')
                        Mall<span class="text-primary-600 dark:text-primary-400">o</span>na
                    @elseif (str_starts_with($ipAppName, 'Insta') && mb_strlen($ipAppName) > 5)
                        Insta<span class="text-primary-600 dark:text-primary-400">{{ mb_substr($ipAppName, 5) }}</span>
                    @else
                        <span class="text-primary-600 dark:text-primary-400">{{ $ipAppName }}</span>
                    @endif
                </span>
            </a>

            {{-- nav comes from LandingContent::headerLinks() — mode «auto»
                 derives it from the enabled anchor-sections (auto-hides a
                 section the admin turned off, follows admin order), mode
                 «custom» uses the admin-managed list from the settings --}}
            @php($landingNavLinks = \App\Support\LandingContent::headerLinks())
            <nav class="hidden items-center gap-7 text-sm font-medium text-slate-600 dark:text-slate-300 md:flex" aria-label="منوی اصلی">
                @foreach ($landingNavLinks as $navLink)
                    <a href="{{ $navLink['href'] }}" class="transition hover:text-primary-600 dark:hover:text-primary-400">{{ $navLink['label'] }}</a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2">
                <x-theme-toggle />
                {{-- v0.51.0 — mockup header: «ورود» ghost + gradient CTA pill --}}
                <a href="{{ route('shop.home') }}"
                   class="hidden rounded-xl border border-slate-200 px-4 py-2 text-sm font-bold text-slate-700 transition hover:border-primary-300 hover:text-primary-700 sm:inline-flex dark:border-slate-700 dark:text-slate-200 dark:hover:border-primary-800 dark:hover:text-primary-300">
                    ورود
                </a>
                <a href="{{ \App\Support\LandingContent::section('hero')['cta1_href'] ?? '/seller/login?mode=register' }}"
                   class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-sm font-black text-white shadow-lg shadow-primary-600/25 transition hover:-translate-y-0.5"
                   style="background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D));">
                    <x-icon name="zap" class="size-4" />
                    ساخت فروشگاه رایگان
                </a>

                {{-- mobile menu (no-JS: details/summary) --}}
                <details class="relative md:hidden">
                    <summary class="grid size-10 cursor-pointer list-none place-items-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:text-primary-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 [&::-webkit-details-marker]:hidden" aria-label="باز کردن منو">
                        <x-icon name="menu" class="size-5" />
                    </summary>
                    <div class="absolute left-0 top-12 w-56 rounded-2xl border border-slate-200 bg-white p-2 shadow-2xl dark:border-slate-700 dark:bg-slate-900">
                        @foreach ($landingNavLinks as $navLink)
                            <a href="{{ $navLink['href'] }}" class="block rounded-xl px-3 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50 hover:text-primary-600 dark:text-slate-300 dark:hover:bg-slate-800">{{ $navLink['label'] }}</a>
                        @endforeach
                        <a href="{{ route('shop.home') }}" class="mt-1 block rounded-xl border border-slate-200 px-3 py-2.5 text-center text-sm font-bold text-slate-700 dark:border-slate-700 dark:text-slate-200">ورود</a>
                        <a href="{{ \App\Support\LandingContent::section('hero')['cta1_href'] ?? '/seller/login?mode=register' }}" class="mt-1 block rounded-xl px-3 py-2.5 text-center text-sm font-black text-white" style="background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D));">ساخت فروشگاه رایگان</a>
                    </div>
                </details>
            </div>
        </div>
    </header>

    <main>
        {{-- every main section renders from the admin-managed ORDER —
             each partial is self-contained and reads landing.content.* --}}
        @foreach (\App\Support\LandingContent::orderedEnabled() as $sectionKey)
            @include('landing.sections.'.$sectionKey, ['c' => \App\Support\LandingContent::section($sectionKey)])
        @endforeach
    </main>

    {{-- ═══════════════════ FOOTER (always last — sticky via mt-auto) ═══════════════════ --}}
    @include('landing.sections.footer', ['c' => \App\Support\LandingContent::section('footer')])

    {{-- reveal-on-scroll (progressive enhancement) --}}
    {{-- v0.53.0 — funnel step 2: CTA clicks ride a sendBeacon so the
         navigation never waits for the analytics request --}}
    <script>
    (function () {
        var beacon = @json(route('growth.cta'));
        var fired = false;
        document.querySelectorAll('a[href*="seller/login?mode=register"], a[href*="mode=register"]').forEach(function (a) {
            a.addEventListener('click', function () {
                if (fired) return;
                fired = true;
                try {
                    if (navigator.sendBeacon) { navigator.sendBeacon(beacon); return; }
                } catch (e) { /* fall through */ }
                try { fetch(beacon, { method: 'POST', keepalive: true }); } catch (e) { /* noop */ }
            });
        });
    })();
    </script>
    <script>
    (function () {
        var els = document.querySelectorAll('.ip-reveal');
        if (!('IntersectionObserver' in window)) {
            els.forEach(function (el) { el.classList.add('ip-reveal-in'); });
            return;
        }
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('ip-reveal-in');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });
        els.forEach(function (el) { io.observe(el); });
    })();
    </script>
</body>
</html>
