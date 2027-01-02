{{-- ═══════════════════════════════════════════════════════════
  PWA sheets — include ONCE per mobile panel layout (before </body>).

  ① Install bottom-sheet — v0.95.0 (owner: «مودال نصب برنامه را
     نمایش نمیدهد … باید مودال نصب رو نمایش بده») — the custom
     sheet AUTO-OPENS again on every platform, per role:
       • seller panel  → «اپ فروشنده را روی گوشی نصب کنید» (Mallona | فروشنده)
       • customer (/shop, product, …) → «Mallona را روی گوشی نصب کنید»
     v0.93.0 had handed the Chromium install to the browser's own
     banner (to silence one console message) — the owner's custom
     modal never appeared on Android, which is exactly what he
     reported. The event stays UNPREVENTED (preventDefault() is what
     makes Chrome print «Banner not shown…»), so Chrome may still
     slide its small native bar in; our sheet is the primary,
     styled surface and closes on appinstalled.

  ② VPN detection is GONE — v0.95.0 (owner: «از سایت های خارجی
     نباید cdn داشته باشیم، این سایت ها در ایران فیلتر هستن، و باعث
     میشه صفحه ها دیر لود بشن»). The old reachability probe fired
     image requests at facebook / twitter / telegram / gstatic
     (ERR_CONNECTION_REFUSED / timeouts in the console, sockets
     held hostage on every page load). Detecting a VPN without
     touching a foreign host is impossible, so the whole VPN sheet
     + probe is removed — the only VPN mention left is the static
     amber notice inside the install sheet (no network cost).

  ③ Auto-sheet queue — the auto-opening sheets never stack: each
     claims ONE shared slot (window.__ipAutoSheetOpen). EVERY close
     path (بستن, backdrop, swipe, buttons, wire:navigate) frees the
     slot through the sheets' x-effect → __ipwa.releaseSheet().
     Debug/E2E API: window.__ipwa
════════════════════════════════════════════════════════════ --}}
@php
    $pwaRole = $role ?? (\App\Support\PanelContext::current()->key() === 'seller' ? 'seller' : 'customer');
    $pwaIsSeller = $pwaRole === 'seller';
    $pwaApp = \App\Support\Theme::resolve()['app_name'];
    $pwaIcon = "/pwa/icons/{$pwaRole}-192.png";
    $pwaInstallTitle = $pwaIsSeller ? 'اپ فروشنده را روی گوشی نصب کنید' : ($pwaApp.' را روی گوشی نصب کنید');
@endphp

{{-- ─────────── Install bottom-sheet ─────────── --}}
{{-- wasOpen + x-effect = release the auto-sheet slot on EVERY close path
     (بستن / backdrop / swipe / CTA / programmatic hide / navigation) --}}
{{-- E2E v0.41 (bug 1a): the $event.detail && guard below is defense-in-depth
     — even a stray auto-open event can never render this sheet on auth pages
     or after a sticky dismissal. detail=false (closing) always passes. --}}
<div x-data="{ open: false, ios: false, dont: false, wasOpen: false }"
     x-on:ip-pwa-install.window="if ($event.detail && window.__ipwa && !window.__ipwa.canAutoInstall()) return; open = !!$event.detail; ios = false"
     x-on:ip-pwa-install-ios.window="if ($event.detail && window.__ipwa && !window.__ipwa.canAutoInstall()) return; open = !!$event.detail; ios = true"
     x-effect="if (open) { wasOpen = true; window.__ipAutoSheetVisible = 'install' } else if (wasOpen) { window.__ipwa && window.__ipwa.releaseSheet('install') }"
     x-cloak x-show="open"
     class="fixed inset-0 z-[95]"
     role="dialog" aria-modal="true" aria-labelledby="ip-pwa-install-title">
    <div x-show="open" x-transition.opacity.duration.200ms
         class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm"
         x-on:click="open = false; if (dont) { window.__ipwa && window.__ipwa.dismissForever(); } window.dispatchEvent(new CustomEvent('ip-pwa-closed'))"></div>

    <div x-show="open"
         x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
         x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full"
         class="absolute inset-x-0 bottom-0 mx-auto flex max-w-[430px] flex-col rounded-t-3xl border border-b-0 border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">

        {{-- drag handle (also swipe-down to close) --}}
        <div class="mx-auto mt-2.5 h-1.5 w-12 rounded-full bg-slate-300 dark:bg-slate-700"
             x-on:touchstart="window.__ipwaSwipe = $event.touches[0].clientY"
             x-on:touchmove="if (window.__ipwaSwipe !== null && $event.touches[0].clientY - window.__ipwaSwipe > 70) { window.__ipwaSwipe = null; open = false; if (dont) { window.__ipwa && window.__ipwa.dismissForever(); } window.dispatchEvent(new CustomEvent('ip-pwa-closed')); }"></div>

        <div class="scroll-slim max-h-[86dvh] overflow-y-auto px-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] pt-4">
            <div class="flex items-start justify-between">
                <button type="button" x-on:click="open = false; if (dont) { window.__ipwa && window.__ipwa.dismissForever(); } window.dispatchEvent(new CustomEvent('ip-pwa-closed'))"
                        class="grid size-9 place-items-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800"
                        aria-label="بستن">
                    <x-icon name="x" class="size-5" />
                </button>
            </div>

            <div class="-mt-7 flex flex-col items-center text-center">
                <img src="{{ $pwaIcon }}" alt="آیکون {{ $pwaIsSeller ? 'اپ فروشنده' : $pwaApp }}" class="size-20 rounded-[1.4rem] border border-slate-200 bg-white object-cover shadow-xl shadow-slate-300/40 dark:border-slate-700 dark:bg-slate-800 dark:shadow-black/40" width="80" height="80">
                <h2 id="ip-pwa-install-title" class="mt-4 text-lg font-extrabold text-slate-900 dark:text-white" x-text="ios ? 'راهنمای نصب روی آیفون' : {{ json_encode($pwaInstallTitle) }}">
                    {{ $pwaInstallTitle }}
                </h2>
                <p class="mt-1.5 text-[13px] leading-6 text-slate-500 dark:text-slate-400" x-text="ios ? 'در سافاری سه قدم ساده تا داشتن اپ روی صفحهٔ اصلی گوشی:' : {{ json_encode('اپلیکیشن '.($pwaIsSeller ? 'فروشنده' : $pwaApp).' سریع‌تر از مرورگر باز می‌شود و همیشه در دسترس شماست.') }}">
                    اپلیکیشن {{ $pwaIsSeller ? 'فروشنده' : $pwaApp }} سریع‌تر از مرورگر باز می‌شود و همیشه در دسترس شماست.
                </p>
            </div>

            {{-- iOS manual guide (Safari has no install prompt) --}}
            <div x-show="ios">
                <ol class="mt-4 space-y-2.5 text-right">
                    @foreach ([
                        'روی نوار پایین، دکمهٔ اشتراک‌گذاری (مربع با فلش رو به بالا) را بزنید.',
                        'از فهرست، گزینهٔ Add to Home Screen را انتخاب کنید.',
                        'نام را تأیید و Add را بزنید — اپ به صفحهٔ اصلی اضافه می‌شود.',
                    ] as $i => $step)
                        <li class="flex items-start gap-3 rounded-2xl border border-slate-100 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-800/60">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-gradient-to-br from-primary-500 via-primary-600 to-primary-800 text-xs font-extrabold text-white">{{ $i + 1 }}</span>
                            <span class="text-[13px] leading-6 text-slate-700 dark:text-slate-300">{{ $step }}</span>
                        </li>
                    @endforeach
                </ol>
                <button type="button" x-on:click="open = false; if (dont) { window.__ipwa && window.__ipwa.dismissForever(); } window.dispatchEvent(new CustomEvent('ip-pwa-closed'))"
                        class="mt-4 w-full rounded-2xl bg-gradient-to-l from-primary-500 via-primary-600 to-primary-800 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-primary-600/30 transition active:scale-[0.98]">
                    متوجه شدم
                </button>
            </div>

            {{-- Chrome/Android: native install prompt path --}}
            <div x-show="!ios">
                {{-- VPN notice — the domain is filtered inside Iran --}}
                <div class="mt-4 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-3.5 text-right dark:border-amber-500/30 dark:bg-amber-500/10">
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-600 dark:bg-amber-500/20 dark:text-amber-400">
                        <x-icon name="zap" class="size-4.5" />
                    </span>
                    <div>
                        <div class="pointer-events-none text-[13px] font-extrabold text-amber-800 dark:text-amber-300">برای نصب، فیلترشکن را روشن کنید</div>
                        <div class="mt-0.5 text-xs leading-5 text-amber-700/90 dark:text-amber-400/90">این آدرس در ایران فیلتر شده است؛ تا زمانی که فیلترشکن روشن نباشد دکمهٔ نصب کار نمی‌کند.</div>
                    </div>
                </div>

                <div class="mt-3 space-y-2 text-right">
                    @foreach ([
                        ['icon' => 'rocket', 'title' => 'دسترسی سریع به پنل', 'sub' => 'بدون باز کردن مرورگر و جست‌وجو'],
                        ['icon' => 'wifi',   'title' => 'حتی وقتی اینترنت قطع است', 'sub' => 'صفحه‌های بازشدهٔ اخیر در دسترس می‌مانند'],
                        ['icon' => 'bell',   'title' => 'پیگیری لحظه‌ای سفارش‌ها', 'sub' => $pwaIsSeller ? 'اعلان سفارش جدید و وضعیت فروشگاه همیشه همراه شما' : 'اعلان‌ها و وضعیت سفارش همیشه همراه شما'],
                    ] as $b)
                        <div class="flex items-center gap-3 rounded-2xl border border-slate-100 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-800/60">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-primary-100 text-primary-600 dark:bg-primary-950 dark:text-primary-400">
                                <x-icon name="{{ $b['icon'] }}" class="size-4.5" />
                            </span>
                            <div>
                                <div class="pointer-events-none text-[13px] font-extrabold text-slate-800 dark:text-slate-200">{{ $b['title'] }}</div>
                                <div class="mt-0.5 text-xs leading-5 text-slate-500 dark:text-slate-400">{{ $b['sub'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <button type="button" x-on:click="if (dont) { window.__ipwa && window.__ipwa.dismissForever(); } window.__ipwa && window.__ipwa.installNow()"
                        class="mt-4 flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-primary-500 via-primary-600 to-primary-800 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-primary-600/30 transition active:scale-[0.98]">
                    <x-icon name="download" class="size-4.5" />
                    نصب اپلیکیشن
                </button>
            </div>

            <label class="mt-3 flex cursor-pointer items-center justify-center gap-2 text-xs text-slate-400 select-none">
                <input type="checkbox" x-model="dont" class="size-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500 dark:border-slate-600 dark:bg-slate-800">
                دیگه نمایش نده
            </label>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    var ROLE = '{{ $pwaRole }}';
    var DAY = 864e5;

    function ls(key, val) {
        try {
            if (arguments.length === 2) { localStorage.setItem(key, val); return; }
            return localStorage.getItem(key);
        } catch (e) { return null; }
    }

    function fire(name, detail) { window.dispatchEvent(new CustomEvent(name, { detail: detail })); }

    function standalone() {
        return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    }

    var isIOS = /iphone|ipad|ipod/i.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

    var deferredPrompt = null;
    var installShownThisLoad = false;
    var installOpen = false;

    // ── v0.95.0 — one-time reset of the sticky dismissal flags ──────────
    // The old auto-open was broken on Android (v0.93/0.94) and the owner
    // closed whatever he saw — the «بستن = dismissal forever» flags from
    // that era would keep the FIXED modal hidden for him forever. One
    // generation bump clears those stale flags once, for everyone.
    try {
        if (ls('ip.pwa.gen') !== '2') {
            ['ip.pwa.dismissed.' + ROLE, 'ip.pwa.snooze.' + ROLE, 'ip.pwa.ios.hint.' + ROLE, 'ip-pwa-banner-dismissed']
                .forEach(function (k) { try { localStorage.removeItem(k); } catch (e) {} });
            ls('ip.pwa.gen', '2');
        }
    } catch (e) {}

    // ── auto-sheet queue: at most ONE auto-opening sheet on screen ──
    // State lives on `window` (not in this closure) on purpose: this
    // partial's inline script re-runs after every wire:navigate, and the
    // queue must survive those re-runs without double-arming. The claim
    // dedupe below makes re-execution a no-op.
    if (!window.__ipAutoSheetWaiters) window.__ipAutoSheetWaiters = [];
    if (!window.__ipAutoSheetClaimed) window.__ipAutoSheetClaimed = {};

    function autoSheetClaim(name, fire) {
        if (window.__ipAutoSheetClaimed[name]) return; // once, even across wire:navigate re-runs
        window.__ipAutoSheetClaimed[name] = true;

        var run = function () {
            window.__ipAutoSheetOpen = name;
            fire();
        };

        if (window.__ipAutoSheetOpen) { window.__ipAutoSheetWaiters.push(run); return; }
        run();
    }

    function autoSheetRelease(name) {
        if (window.__ipAutoSheetOpen !== name) return;
        if (window.__ipAutoSheetVisible === name) window.__ipAutoSheetVisible = null;

        var next = window.__ipAutoSheetWaiters.shift();
        // «reserved» keeps the slot untouchable during the hand-off so a
        // third auto-open can never sneak in between close and next-open
        window.__ipAutoSheetOpen = next ? 'reserved' : false;

        window.dispatchEvent(new CustomEvent('ip-auto-sheet-closed', { detail: { closed: name, next: !!next } }));

        if (next) setTimeout(next, 400); // let the 200ms leave transition finish first
    }

    // ── eligibility helpers ─────────────────────────────────
    function dismissedForever() { return ls('ip.pwa.dismissed.' + ROLE) === '1'; }
    function snoozed() {
        var until = Number(ls('ip.pwa.snooze.' + ROLE) || 0);
        return until && Date.now() < until;
    }
    // E2E v0.41 (bug 1b): closing the banner by ANY path is a sticky
    // dismissal — «ip-pwa-banner-dismissed» (timestamp) survives navigations
    // AND full reloads, so the banner never auto-opens again on later pages.
    // The per-role keys above stay honoured (forever flag + 3-day snooze);
    // this role-agnostic flag is the belt to their braces.
    function bannerDismissed() {
        var v = ls('ip-pwa-banner-dismissed');
        return v === '1' || (!!v && Number(v) > 0);
    }
    // Auth pages (ورود فروشنده / مشتری / مدیر): the OTP form is the whole
    // job of the page — an auto-opening install sheet covers the form and
    // misdirects taps (E2E v0.39.0). The install sheet never auto-opens
    // there; it still works from any other page and on manual open.
    function onAuthPage() { return /\/login\/?$/.test(location.pathname); }
    // Every condition under which the install banner may AUTO-open (bug 1a:
    // auth pages are always out — the OTP form is the whole job there).
    function canAutoInstall() {
        return !standalone() && !dismissedForever() && !bannerDismissed() && !snoozed() && !onAuthPage();
    }

    // ── public API (also the E2E/debug surface) ─────────────────
    window.__ipwa = {
        role: ROLE,
        isIOS: isIOS,
        standalone: standalone,
        showInstall: function () { fire('ip-pwa-install', true); installShownThisLoad = true; installOpen = true; },
        hideInstall: function () { fire('ip-pwa-install', false); installOpen = false; },
        releaseSheet: autoSheetRelease, // frees the auto-sheet queue slot (used by the sheets' x-effect)
        installNow: function () {
            // v0.93.0 — the beforeinstallprompt event is NOT prevented
            // (silence in the console), so prompt() works on the captured
            // event. Every failure — no captured event, rejection, throw —
            // falls back to the manual guide, which works on every platform
            // through the browser menu.
            var manual = function () {
                fire('ip-pwa-install-ios', true);
                installShownThisLoad = true;
                installOpen = true;
            };

            if (!deferredPrompt) { manual(); return; }

            try {
                deferredPrompt.prompt().then(function (choice) {
                    if (choice && choice.outcome === 'accepted') {
                        ls('ip.pwa.installed.' + ROLE, '1');
                    }
                    deferredPrompt = null;
                    fire('ip-pwa-install', false);
                }).catch(manual);
            } catch (e) { manual(); }
        },
        dismissForever: function () { ls('ip.pwa.dismissed.' + ROLE, '1'); },
        // E2E/debug surface of the auto-open gates (the sheets' Alpine
        // listeners consult these before rendering an auto-open event)
        canAutoInstall: canAutoInstall,
        state: function () {
            return {
                role: ROLE,
                deferred: !!deferredPrompt,
                standalone: standalone(),
                isIOS: isIOS,
                dismissed: dismissedForever(),
                snoozed: snoozed(),
                bannerDismissed: bannerDismissed(),
                autoSheet: window.__ipAutoSheetOpen || false,
                autoSheetVisible: window.__ipAutoSheetVisible || null,
            };
        },
    };

    // closing the sheet by X / backdrop = «maybe later» (3-day snooze)
    window.addEventListener('ip-pwa-closed', function () {
        // E2E v0.41 (bug 1b): ANY close (بستن / backdrop / swipe / متوجه شدم)
        // permanently stops the auto-open — the banner may never re-appear on
        // a later navigation. «دیگه نمایش نده» keeps its stronger per-role
        // forever flag; the 3-day snooze is still written alongside for keys
        // already deployed in the wild.
        ls('ip-pwa-banner-dismissed', String(Date.now()));
        if (!dismissedForever()) ls('ip.pwa.snooze.' + ROLE, String(Date.now() + 3 * DAY));
        installOpen = false;
    });

    // wire:navigate swaps in a fresh page where every sheet is closed —
    // if an auto sheet was open on the previous page, free its queue slot
    // so a parked sheet can still take its turn on the new one. (The
    // sheets' x-effect normally does this; the DOM swap bypasses it.)
    document.addEventListener('livewire:navigated', function () {
        if (window.__ipAutoSheetVisible) autoSheetRelease(window.__ipAutoSheetVisible);
    });

    // ── Chromium/Android: auto-open the OWNER'S install modal ──────
    // v0.95.0 — owner: «وقتی فروشنده در پنل خودش هست، و نرم افزار رو نصب
    // نکرده، باید مودال نصب رو نمایش بده، و وقتی هم در صفحه /shop هستیم
    // باید مودال نصب برنامه Mallona رو بده». The event is left UNPREVENTED
    // (preventDefault() is what logs «Banner not shown…» — the owner's
    // «کلا هیچ پیغامی نباید باشه»); Chrome's small native bar may still
    // appear, but our styled sheet is the primary surface and closes the
    // moment the install actually happens (appinstalled below).
    window.addEventListener('beforeinstallprompt', function (e) {
        deferredPrompt = e;

        if (isIOS || !canAutoInstall() || installShownThisLoad) return;

        autoSheetClaim('install', function () {
            setTimeout(function () {
                if (window.__ipAutoSheetOpen !== 'install') return; // queue was reset meanwhile
                if (!canAutoInstall() || standalone()) { autoSheetRelease('install'); return; }
                if (installShownThisLoad || installOpen) { autoSheetRelease('install'); return; }
                installShownThisLoad = true;
                installOpen = true;
                fire('ip-pwa-install', true);
            }, 2500); // let the page settle first — the sheet must never fight the first paint
        });
    });

    window.addEventListener('appinstalled', function () {
        ls('ip.pwa.installed.' + ROLE, '1');
        installOpen = false;
        fire('ip-pwa-install', false);
        autoSheetRelease('install'); // also frees a claimed-but-not-yet-shown banner
    });

    // ── iOS: no beforeinstallprompt → manual guide, at most once a week ──
    // E2E v0.41 (bug 1a): this path previously skipped the onAuthPage()
    // guard — the guide still auto-opened over the login OTP form on iOS
    // (and after a dismissal). canAutoInstall() closes both holes.
    if (isIOS && canAutoInstall()) {
        var lastHint = Number(ls('ip.pwa.ios.hint.' + ROLE) || 0);
        var ran = false;
        // hold the auto-sheet slot while the 5s decision window runs
        autoSheetClaim('install', function () {
            setTimeout(function () {
                if (window.__ipAutoSheetOpen !== 'install') return; // queue was reset meanwhile
                if (!canAutoInstall()) { autoSheetRelease('install'); return; } // navigated onto an auth page / dismissed meanwhile
                if (ran || deferredPrompt || installShownThisLoad) { autoSheetRelease('install'); return; }
                ran = true;
                if (Date.now() - lastHint > 7 * DAY) {
                    ls('ip.pwa.ios.hint.' + ROLE, String(Date.now()));
                    fire('ip-pwa-install-ios', true);
                } else {
                    autoSheetRelease('install'); // snoozed this week
                }
            }, 5000);
        });
    }

    // ── service worker (needed for the install prompt) ──────────
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').catch(function () {});
        });
    }
})();
</script>
