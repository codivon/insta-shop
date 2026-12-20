{{-- ═══════════════════════════════════════════════════════════
  Seller layout — mobile-app shell (phone width on desktop),
  RTL, sticky header + bottom tab bar + safe-area support.
═════════════════════════════════════════════════════════════ --}}
<!DOCTYPE html>
<html lang="fa" dir="rtl" data-panel="seller">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#D62976">
    <title>@yield('title', 'اپ فروشنده') | {{ \App\Support\Theme::resolve()['app_name'] }}</title>
    <link rel="stylesheet" href="/fonts/vazirmatn.css">
    @include('partials.brand-favicon')
    @include('partials.theme-vars')
    @include('partials.pwa-head', ['role' => 'seller'])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="ip-fit-dvh flex flex-col bg-slate-200 text-slate-900 dark:bg-slate-950 dark:text-slate-100 transition-colors">

    {{-- PWA boot splash — professional app-opening cover (only for real app opens) --}}
    @include('partials.pwa-boot', ['role' => 'seller'])

    {{-- App shell: exactly viewport height on every device → the header and
         tab bar stay pinned and ONLY <main> scrolls (also on real phones).
         v0.48.1 — hardened to the SAME double anchoring the customer shell
         already ships: .ip-app-shell (unlayered 100vh → 100dvh height +
         overflow:clip, wins the cascade over the h-dvh utility and keeps a
         vh fallback for phones without the dvh unit) + max-lg:min-h-dvh as
         the last line of defense: even if a broken morph / stale-tab repair
         rebuilds this subtree without app.css, the shell can never shrink
         under the viewport on phones — the bottom tab bar can never end up
         BELOW the page after a manual refresh (client bug report). --}}
    <div class="ip-app-shell max-lg:min-h-dvh relative mx-auto flex h-dvh w-full max-w-[430px] flex-col overflow-hidden bg-slate-50 shadow-2xl dark:bg-slate-950 lg:my-6 lg:h-[calc(100vh-3rem)] lg:min-h-0 lg:rounded-[2.5rem] lg:border lg:border-slate-300 dark:lg:border-slate-800">

        {{-- ───────── App header (pinned top) ─────────
              R2-1: the shared nav-skeleton overlay that lived here was
              removed — superseded by per-page data-area skeletons
              (v0.39.0 pattern). --}}
        <header class="relative z-30 shrink-0 border-b border-slate-200/80 bg-white/90 pt-[env(safe-area-inset-top)] backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/90">
            @yield('header')
        </header>

        {{-- ───────── Scrollable content (the only scroll container) ─────────
              Focused pages (focus=true, e.g. the ticket chat) own an INNER
              scroller instead — <main> becomes a flex column and the page
              pins its own bottom composer. ───────── --}}
        @php $focus = $focus ?? false; @endphp
        <main class="min-h-0 flex-1 overscroll-contain {{ $focus ? 'flex flex-col overflow-hidden' : 'flex flex-col scroll-slim overflow-y-auto' }} {{ (($hideTabbar ?? false) || $focus) ? '' : 'max-lg:pb-[calc(80px_+_env(safe-area-inset-bottom))]' }} {{ (($hideTabbar ?? false) && ! $focus) ? 'pb-4' : '' }}">
            @yield('content')

            {{-- ───────── مجوزها + دو خط اعتماد (فوتر اپ فروشنده) ─────────
                 v0.48.1 — the seller app pages never had the licenses footer;
                 they now mirror the customer app footer (trust badges + the
                 two storefront trust lines, CTA linked to the platform home).
                 mt-auto pins it to the bottom on short pages. Hidden on
                 focused pages where <main> must not scroll. ───────── --}}
            @unless ($focus)
                <footer class="mt-auto shrink-0 border-t border-slate-200/70 px-4 pt-4 pb-4 dark:border-slate-800">
                    @include('partials.trust-badges')

                    <div class="mt-4 flex flex-col items-center gap-2 text-center text-[11px] leading-6 text-slate-400 dark:text-slate-500">
                        <span class="flex items-center gap-1.5">
                            <x-icon name="shield" class="size-3.5" />
                            خرید امن با پرداخت آنلاین و ضمانت ارسال
                        </span>
                        <a href="/" class="inline-flex items-center gap-1.5 font-extrabold text-primary-600 transition hover:text-primary-700 dark:text-primary-400">
                            <x-icon name="store" class="size-3.5" />
                            فروشگاه اینستاگرامی خودت را بساز
                        </a>
                    </div>
                </footer>
            @endunless
        </main>

        {{-- ───────── Bottom tab bar (pinned bottom · hidden on focused full-screen pages) ───────── --}}
        @php
            // Notifications live in the HEADER bell (x-seller-notif-bell),
            // not the tab bar — keeps the bar at a clean 5 tabs.
            $sellerTabs = [
                ['route' => 'seller.home',        'icon' => 'home',   'label' => 'خانه'],
                ['route' => 'seller.shop',        'icon' => 'store',  'label' => 'فروشگاه من'],
                ['route' => 'seller.orders',      'icon' => 'bag',    'label' => 'سفارش‌ها'],
                ['route' => 'seller.wallet',      'icon' => 'wallet', 'label' => 'کیف پول'],
                ['route' => 'seller.profile',     'icon' => 'user',   'label' => 'پروفایل'],
            ];
        @endphp
        @unless ($hideTabbar ?? false)
        {{-- @persist: this DOM node is REUSED across wire:navigate swaps (true
             SPA shell — «موارد ثابت بار اول لود میشوند و بعد لحظه‌ای هستند»).
             The active highlight therefore can NOT come from the server after
             navigation: it is synced client-side from the URL via
             .ip-tab-active (app.css) + syncTabbar() (app.js); the server
             renders the identical initial state so first paint has no flash. --}}
        @persist('seller-tabbar')
        {{-- DOUBLE ANCHORING (the tab bar can never float mid-page or drop
             below it on a manual refresh): • sticky bottom-0 → while the
             shell is healthy the bar is the last flex child, glued to the
             shell bottom = viewport bottom. • max-lg:fixed bottom-0 on
             phones → the bar is VIEWPORT-anchored (centered like the
             shell): even if a broken morph, a stale-tab repair or any DOM
             rearrangement moves the node elsewhere in the document, CSS
             still paints it at the bottom of the screen. <main> carries a
             matching max-lg safe-area padding so nothing hides behind the
             bar. (Same pattern the customer tab bar already ships.) --}}
        <nav data-ip-tabs
             class="sticky bottom-0 z-30 shrink-0 border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/95 max-lg:fixed max-lg:inset-x-0 max-lg:bottom-0 max-lg:z-40 max-lg:mx-auto max-lg:w-full max-lg:max-w-[430px] max-lg:rounded-t-none"
             aria-label="تب‌های اصلی فروشنده">
            <div class="grid grid-cols-5">
                @foreach ($sellerTabs as $tab)
                    @php
                        $active = request()->routeIs($tab['route'], $tab['route'].'.*');
                        // routes that don't exist yet fall back gracefully
                        $href = \Illuminate\Support\Facades\Route::has($tab['route']) ? route($tab['route']) : '#';
                    @endphp
                    <a href="{{ $href }}" data-tab="{{ $tab['route'] }}"
                       @if ($href !== '#') wire:navigate.hover @endif
                       aria-current="{{ $active ? 'page' : 'false' }}"
                       class="relative flex flex-col items-center gap-1 py-2.5 text-[9.5px] font-semibold transition text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 {{ $active ? 'ip-tab-active' : '' }}">
                        <span class="ip-tab-pill grid h-8 w-14 place-items-center rounded-full transition">
                            <x-icon name="{{ $tab['icon'] }}" class="size-5" />
                        </span>
                        {{ $tab['label'] }}
                    </a>
                @endforeach
            </div>
        </nav>
        @endpersist
        @endunless
    </div>

    {{-- PERF: whole category tree for the client-side pickers (product +
         discount forms) — rendered ONCE here, OUTSIDE the Livewire root,
         so it never rides along in any wire:click diff. The pickers read
         it via document.getElementById('ip-cat-tree'). --}}
    @if (request()->routeIs('seller.products.create')
        || request()->routeIs('seller.products.edit')
        || request()->routeIs('seller.discounts.create')
        || request()->routeIs('seller.discounts.edit'))
        <script type="application/json" id="ip-cat-tree">{!! str_replace('<', '\u003c', \App\Support\CategoryTree::json()) !!}</script>
    @endif

    @include('partials.panel-toast')

    {{-- Web-Push registration helper for the seller notifications page —
         lives in the LAYOUT because Livewire components may only have one
         root element. Devices are stored scoped to THIS seller. --}}
    @once
        <script>
            (function () {
                function urlB64ToUint8Array(base64String) {
                    const padding = '='.repeat((4 - base64String.length % 4) % 4);
                    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
                    const raw = atob(base64);
                    const output = new Uint8Array(raw.length);
                    for (let i = 0; i < output.length; ++i) output[i] = raw.charCodeAt(i);
                    return output;
                }

                window.__ipVapidKey = @js(\App\Support\WebPusher::publicKey());
                window.__ipPushRoute = @js(route('seller.notifications.subscribe'));

                function csrf() {
                    return document.querySelector('meta[name="csrf-token"]')?.content
                        || window.livewireScriptConfig?.csrf
                        || '';
                }

                /* Save the subscription on the server (idempotent upsert) and
                   flip the page to the green «فعال است» state. */
                async function upsertSubscription(sub) {
                    const json = sub.toJSON();

                    const res = await fetch(window.__ipPushRoute, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrf(),
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            endpoint: json.endpoint,
                            keys: json.keys,
                            device_label: navigator.userAgent.slice(0, 100),
                        }),
                    });

                    if (!res.ok) throw new Error('push upsert failed: ' + res.status);

                    window.dispatchEvent(new CustomEvent('ip-push-subscribed'));
                }

                window.__ipEnablePush = async function () {
                    try {
                        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !window.Notification) {
                            return;
                        }

                        const perm = await Notification.requestPermission();
                        if (perm !== 'granted') {
                            if (perm === 'denied') {
                                window.dispatchEvent(new CustomEvent('ip-push-state', { detail: { state: 'denied' } }));
                            }
                            return;
                        }

                        const reg = await navigator.serviceWorker.register('/sw.js');
                        await navigator.serviceWorker.ready;

                        let sub = await reg.pushManager.getSubscription();
                        if (!sub) {
                            sub = await reg.pushManager.subscribe({
                                userVisibleOnly: true,
                                applicationServerKey: urlB64ToUint8Array(window.__ipVapidKey || ''),
                            });
                        }

                        await upsertSubscription(sub);
                    } catch (e) {
                        console.warn('push subscribe failed', e);
                    }
                };

                /* Restore the push state on every page load / wire:navigate —
                   the notifications page is a fresh Livewire component each
                   time (always «default»), but the BROWSER remembers the
                   subscription, so ask it and sync the row back to the
                   server. Without this the green «نوتیفیکیشن دستگاه فعال
                   است» chip vanished on every refresh. */
                window.__ipSyncPush = async function () {
                    if (Date.now() - (window.__ipLastPushSync || 0) < 1500) return;
                    window.__ipLastPushSync = Date.now();

                    try {
                        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !window.Notification) {
                            window.dispatchEvent(new CustomEvent('ip-push-state', { detail: { state: 'unsupported' } }));
                            return;
                        }

                        if (Notification.permission === 'denied') {
                            window.dispatchEvent(new CustomEvent('ip-push-state', { detail: { state: 'denied' } }));
                            return;
                        }

                        if (Notification.permission !== 'granted') return;

                        let reg = await navigator.serviceWorker.getRegistration();
                        if (!reg) reg = await navigator.serviceWorker.register('/sw.js');
                        if (!reg) return;

                        const sub = await reg.pushManager.getSubscription();
                        if (!sub) return; /* this device never subscribed — keep the enable button */

                        await upsertSubscription(sub);
                    } catch (e) {
                        /* restore is best-effort — never break the panel */
                    }
                };

                /* livewire:navigated also fires on the FIRST load, so one
                   hook covers both full reloads and SPA navigations. */
                if (!window.__ipPushSyncHooked) {
                    window.__ipPushSyncHooked = true;
                    document.addEventListener('livewire:navigated', () => window.__ipSyncPush && window.__ipSyncPush());
                }
                window.__ipSyncPush();
            })();
        </script>
    @endonce

    @include('partials.pwa-sheets', ['role' => 'seller'])


    @stack('scripts')
</body>
</html>
