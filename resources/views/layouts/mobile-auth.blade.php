{{-- ═══════════════════════════════════════════════════════════
  Mobile-auth layout — shared by seller & customer login pages.
  Phone-width app frame (like the panel shells), centered card,
  animated gradient backdrop, no bottom tab bar.
═══════════════════════════════════════════════════════════ --}}
@php
    $panel = \App\Support\PanelContext::current();
    $panelKey = $panel->key(); // seller | customer
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl" data-panel="{{ $panelKey }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#7C3AED">
    <title>@yield('title', 'ورود') | {{ \App\Support\Theme::resolve()['app_name'] }}</title>
    <link rel="stylesheet" href="/fonts/vazirmatn.css">
    @include('partials.brand-favicon')
    @include('partials.theme-vars')
    @include('partials.pwa-head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="ip-fit-dvh flex flex-col bg-slate-200 text-slate-900 dark:bg-slate-950 dark:text-slate-100 transition-colors">

    {{-- ───────── animated gradient backdrop ───────── --}}
    <div class="fixed inset-0 -z-10 overflow-hidden" aria-hidden="true">
        <div class="absolute -top-24 right-[12%] size-[22rem] rounded-full bg-gradient-to-br from-fuchsia-400/50 to-pink-400/40 blur-3xl motion-safe:animate-[ip-float_7s_ease-in-out_infinite] dark:from-fuchsia-600/25 dark:to-pink-600/20"></div>
        <div class="absolute -bottom-28 left-[8%] size-[20rem] rounded-full bg-gradient-to-tr from-orange-300/45 to-amber-300/35 blur-3xl motion-safe:animate-[ip-float_9s_ease-in-out_infinite] dark:from-orange-600/20 dark:to-amber-600/15"></div>
        <div class="absolute left-1/2 top-1/3 size-[16rem] -translate-x-1/2 rounded-full bg-primary-300/25 blur-3xl dark:bg-primary-700/15"></div>
    </div>

    <div class="relative mx-auto flex ip-fit-dvh w-full max-w-[430px] flex-col bg-slate-50 shadow-2xl dark:bg-slate-950 lg:my-6 lg:min-h-[calc(100vh-3rem)] lg:rounded-[2.5rem] lg:overflow-hidden lg:border lg:border-slate-300 dark:lg:border-slate-800">

        {{-- ───────── Top bar ───────── --}}
        <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 pt-[env(safe-area-inset-top)] backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/90">
            <div class="flex items-center justify-between px-4 py-3">
                <a href="{{ route('landing') }}" class="group flex items-center gap-2.5" aria-label="بازگشت به صفحه اصلی">
                    {{-- v0.50.0 — the Mallona brand mark (40px cap) instead of the
                         generic gradient badge; panel label under the brand name. --}}
                    <img src="/images/logo.svg" alt="" class="size-10 transition group-hover:scale-105 group-active:scale-95" width="40" height="40">
                    <div>
                        <div class="text-sm font-extrabold leading-5">{{ \App\Support\Theme::resolve()['app_name'] }}</div>
                        <div class="text-[11px] text-slate-400">{{ $panel->label() }}</div>
                    </div>
                </a>
                <x-theme-toggle class="size-10 text-slate-500" />
            </div>
        </header>

        {{-- ───────── Content ───────── --}}
        <main class="scroll-slim flex flex-1 flex-col px-5 pb-[env(safe-area-inset-bottom)] pt-6">
            {{ $slot }}
        </main>

        {{-- ───────── Footer ───────── --}}
        <footer class="mt-auto px-5 pb-4 pt-2 text-center text-[11px] leading-5 text-slate-400">
            ورود و ثبت‌نام شما به معنای پذیرش
            <a href="{{ route('terms') }}" target="_blank" rel="noopener"
               class="font-bold text-primary-600 underline decoration-primary-300 underline-offset-2 transition hover:text-primary-700 dark:text-primary-400 dark:decoration-primary-600">قوانین {{ \App\Support\Theme::resolve()['app_name'] }}</a>
            است
        </footer>
    </div>

    @include('partials.panel-toast')
    @include('partials.pwa-sheets')


    @stack('scripts')
</body>
</html>
