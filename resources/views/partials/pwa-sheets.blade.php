{{-- ═══════════════════════════════════════════════════════════
  PWA sheets — include ONCE per mobile panel layout (before </body>).

  ① Install bottom-sheet — appears when the browser fires
     beforeinstallprompt (Chrome/Android) or on iOS (manual
     «Add to Home Screen» guide). Includes the «turn your VPN
     ON to install» notice (the domain is filtered in Iran).
  ② VPN-active bottom-sheet — shown at most ONCE per app open.
     DEFINITIVE reachability probe: inside Iran (no VPN) the big
     foreign platforms (Meta / X / Telegram / Google-media) are
     IP+SNI FILTERED, so an image from them can never decode. We
     probe with <img> loads — an HTML block page CANNOT decode, so
     it can never fake a success — spread across DIFFERENT platform
     families. A real tunnel answers for ≥2 families, while an
     ordinary Iranian connection may leak at most one family
     (Google's HTTP/3 QUIC/UDP traffic often slips past SNI filters —
     that leak is exactly what made the old fetch-based probe falsely
     announce «فیلترشکن فعال است» on every google.com/gstatic target;
     one ambiguous family is therefore treated as VPN OFF, silently).
     Fires once per session (sessionStorage): each time the app opens
     the user is told once, never nagged again until the next open.
     «دیگه نمایش نده» → localStorage (per role).

     v0.92.0 COST CONTROL (owner report: the probe images hit FILTERED
     hosts — ERR_CONNECTION_REFUSED / QUIC timeouts in the console on
     EVERY page load, and the site felt slow): previously the probe
     re-ran after every wire:navigate with 8 requests and no memory.
     Now:
     • the verdict is CACHED in localStorage («on» 1h / «off» 6h) —
       repeat page loads inside the TTL fire ZERO probe requests;
     • ONE url per platform family (4 probes instead of 8) — the
       criterion is unchanged (≥2 DIFFERENT families must answer;
       hosts of the same family fail together under the same regime);
     • dismissed («دیگه نمایش نده») users and auth pages never probe;
     • the probe runs once per SPA document (window flag), so a
       wire:navigate re-run of this script never fires a second volley.
     NOTE: the probe images CANNOT be served from local project paths —
     a same-origin image always loads, which would announce
     «VPN روشن است» for every visitor (the whole signal is that a
     FILTERED host fails without a tunnel and loads with one).
     ③ Auto-sheet queue — the auto-opening sheets NEVER stack: each
     claims ONE shared slot (window.__ipAutoSheetOpen). v0.93.0: on
     Chromium the BROWSER'S OWN install banner owns the install (see
     the beforeinstallprompt handler below) so the install sheet only
     auto-opens for the iOS weekly guide; the VPN notice claims when
     its probe resolves and is parked while the slot is busy. EVERY
     close path (بستن, backdrop, swipe, buttons, wire:navigate) frees
     the slot through the sheets' x-effect → __ipwa.releaseSheet(),
     and a parked sheet slides up automatically right after
     (ip-auto-sheet-closed event fires too, for observability).
     Permanent «دیگه نمایش نده» naturally lets the queue continue with
     the next sheet.
     Debug/E2E API: window.__ipwa
═══════════════════════════════════════════════════════════ --}}
@php
    $pwaRole = $role ?? (\App\Support\PanelContext::current()->key() === 'seller' ? 'seller' : 'customer');
    $pwaIsSeller = $pwaRole === 'seller';
    $pwaApp = \App\Support\Theme::resolve()['app_name'];
    $pwaIcon = "/pwa/icons/{$pwaRole}-192.png";
    $pwaInstallTitle = $pwaIsSeller ? 'اپ فروشنده را روی گوشی نصب کنید' : ($pwaApp.' را روی گوشی نصب کنید');
@endphp

{{-- ─────────── ① Install bottom-sheet ─────────── --}}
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
                        ['icon' => 'rocket', 'title' => 'دسترسی سریع به پنل', 'sub' => $pwaIsSeller ? 'بدون باز کردن مرورگر و جست‌وجو' : 'بدون باز کردن مرورگر و جست‌وجو'],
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

{{-- ─────────── ② VPN-active bottom-sheet ─────────── --}}
{{-- wasOpen + x-effect = release the auto-sheet slot on EVERY close path
     (بستن / backdrop / swipe / CTA / programmatic hide / navigation) --}}
<div x-data="{ open: false, dont: false, wasOpen: false }"
     x-on:ip-pwa-vpn.window="if ($event.detail && window.__ipwa && !window.__ipwa.canAutoVpn()) return; open = !!$event.detail"
     x-effect="if (open) { wasOpen = true; window.__ipAutoSheetVisible = 'vpn' } else if (wasOpen) { window.__ipwa && window.__ipwa.releaseSheet('vpn') }"
     x-cloak x-show="open"
     class="fixed inset-0 z-[95]"
     role="dialog" aria-modal="true" aria-labelledby="ip-vpn-title">
    <div x-show="open" x-transition.opacity.duration.200ms
         class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm"
         x-on:click="open = false; if (dont) { window.__ipwa && window.__ipwa.dismissVpn(); }"></div>

    <div x-show="open"
         x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
         x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full"
         class="absolute inset-x-0 bottom-0 mx-auto flex max-w-[430px] flex-col rounded-t-3xl border border-b-0 border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">

        <div class="mx-auto mt-2.5 h-1.5 w-12 rounded-full bg-slate-300 dark:bg-slate-700"
             x-on:touchstart="window.__ipwaSwipe = $event.touches[0].clientY"
             x-on:touchmove="if (window.__ipwaSwipe !== null && $event.touches[0].clientY - window.__ipwaSwipe > 70) { window.__ipwaSwipe = null; open = false; if (dont) { window.__ipwa && window.__ipwa.dismissVpn(); } }"></div>

        <div class="scroll-slim max-h-[86dvh] overflow-y-auto px-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] pt-4">
            <div class="flex items-start justify-between">
                <button type="button" x-on:click="open = false; if (dont) { window.__ipwa && window.__ipwa.dismissVpn(); }"
                        class="grid size-9 place-items-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800"
                        aria-label="بستن">
                    <x-icon name="x" class="size-5" />
                </button>
            </div>

            <div class="-mt-7 flex flex-col items-center text-center">
                <span class="grid size-20 place-items-center rounded-[1.4rem] bg-gradient-to-br from-primary-500 to-primary-700 text-white shadow-xl shadow-primary-600/30">
                    <x-icon name="shield-off" class="size-9" />
                </span>
                <h2 id="ip-vpn-title" class="mt-4 text-lg font-extrabold text-slate-900 dark:text-white">فیلترشکن شما فعال است</h2>
                <p class="mt-1.5 text-[13px] leading-6 text-slate-500 dark:text-slate-400">برای بهره‌بری سریع‌تر، اتصال پایدار و سرعت بهتر، لطفاً فیلترشکن خود را خاموش کنید.</p>
                <span class="mt-3 inline-flex items-center gap-2 rounded-full bg-slate-100 px-4 py-1.5 text-xs font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <span class="size-2 rounded-full bg-emerald-500"></span>
                    اتصال فعال از طریق: فیلترشکن
                </span>
            </div>

            <div class="mt-4 space-y-2 text-right">
                @foreach ([
                    ['icon' => 'zap',    'title' => 'سرعت بارگذاری بالاتر',   'sub' => 'ترافیک مستقیم به سرور داخلی، بدون دورزدن از سرور خارجی'],
                    ['icon' => 'check',  'title' => 'اتصال پایدارتر در پنل‌ها', 'sub' => 'قطع‌وصل کمتر هنگام کار، گفتگو و آپلود مدارک'],
                    ['icon' => 'cpu',    'title' => 'مصرف بهینهٔ اینترنت',     'sub' => 'ترافیک داخلی معمولاً نیم‌بها محاسبه می‌شود'],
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

            <button type="button" x-on:click="open = false; if (dont) { window.__ipwa && window.__ipwa.dismissVpn(); }"
                    class="mt-4 w-full rounded-2xl bg-gradient-to-l from-primary-500 via-primary-600 to-primary-800 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-primary-600/30 transition active:scale-[0.98]">
                متوجه شدم، خاموش می‌کنم
            </button>

            <label class="mt-3 flex cursor-pointer items-center justify-center gap-2 text-xs text-slate-400 select-none">
                <input type="checkbox" x-model="dont" class="size-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500 dark:border-slate-600 dark:bg-slate-800">
                دیگه نمایش نده
            </label>

            <p class="mt-2 text-center text-[11px] leading-5 text-slate-400 dark:text-slate-500">پس از خاموش‌کردن فیلترشکن، صفحه را یک بار رفرش کنید تا اتصال جدید برقرار شود.</p>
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
    var vpnProbeDone = false;
    var vpnState = 'unknown'; // unknown | probing | on | off

    // ── auto-sheet queue: at most ONE auto-opening sheet on screen ──
    // State lives on `window` (not in this closure) on purpose: this
    // partial's inline script re-runs after every wire:navigate, and the
    // queue must survive those re-runs without double-arming. The claim
    // dedupe below makes re-execution a no-op. The install banner always
    // claims first (at prompt/iOS-schedule time), the VPN notice parks
    // behind it and slides up as soon as the banner is dismissed.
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
    function canAutoVpn() { return !onAuthPage() && ls('ip.vpn.dismissed') !== '1'; }

    function maybeQueueVpn() {
        // the VPN check waits for its turn while the install sheet is open —
        // closing that sheet (ip-pwa-closed) re-schedules the probe
        if (!installOpen) runVpnProbe();
    }

    function runVpnProbe() {
        if (vpnProbeDone) return;

        // v0.92.0 — never spend the probe requests when the notice can not
        // even be shown: dismissed users and auth pages skip probing
        // entirely (previously the network cost was paid regardless).
        if (!canAutoVpn()) {
            vpnProbeDone = true;
            return;
        }

        // v0.92.0 — a fresh localStorage verdict («on» 1h / «off» 6h)
        // answers WITHOUT any request; this is what turns the filtered
        // probe hosts from an every-page-load cost into a once-per-TTL one.
        var cached = vpnCached();
        if (cached !== null) {
            vpnProbeDone = true;
            vpnState = cached;
            if (cached === 'on' && !vpnShownThisSession()) {
                markVpnShown();
                autoSheetClaim('vpn', function () { fire('ip-pwa-vpn', true); });
            }
            return;
        }

        // v0.92.0 — once per SPA document: this script re-runs after every
        // wire:navigate; the first run's verdict lands in localStorage, so
        // later re-runs take the cached path above (no second volley).
        if (window.__ipwaVpnProbed) { vpnProbeDone = true; return; }
        window.__ipwaVpnProbed = true;
        vpnProbeDone = true;

        probeVpn().then(function (on) {
            // at most ONE notice per app open (sessionStorage) — every
            // fresh open of the app may show it a single time again,
            // «دیگه نمایش نده» still silences it forever
            if (on && !onAuthPage() && !vpnShownThisSession() && ls('ip.vpn.dismissed') !== '1') {
                markVpnShown();
                // never stack on the install banner: if it holds the
                // auto-sheet slot, this open is parked until it closes
                autoSheetClaim('vpn', function () { fire('ip-pwa-vpn', true); });
            }
        });
    }

    function vpnShownThisSession() {
        try { return sessionStorage.getItem('ip.vpn.shown.' + ROLE) === '1'; } catch (e) { return false; }
    }

    function markVpnShown() {
        try { sessionStorage.setItem('ip.vpn.shown.' + ROLE, '1'); } catch (e) {}
    }

    // ── DEFINITIVE VPN detection (cross-family image probes) ─────────
    // Inside Iran WITHOUT a VPN these platforms are IP+SNI blocked — a
    // real image can never arrive, and an ISP block page is HTML, which
    // an <img> simply cannot decode (the old no-cors fetch() treated any
    // HTTP response — including Google's QUIC leak and block pages — as
    // success and falsely reported «فیلترشکن فعال است»). Probes are
    // grouped by platform FAMILY; a genuine tunnel answers for several
    // families at once, while an ordinary Iranian connection may leak at
    // most one (Google HTTP/3 over UDP often bypasses SNI filtering).
    //   ≥2 families answered  ⇒ definitely tunnelled ⇒ VPN on
    //   0–1 family answered   ⇒ ambiguous / direct ⇒ VPN off (silent)
    var VPN_FAMILIES = {
        // v0.92.0 — ONE probe host per family (4 requests instead of 8).
        // The tunnel criterion is unchanged: ≥2 DIFFERENT platform families
        // answering means tunneled traffic. Redundancy WITHIN a family added
        // little — both hosts of the same family live under the same country
        // block regime, so they fail and succeed together. Dropped: the
        // youtube.com, instagram.com, x.com and t.me duplicates (their
        // console noise was the owner's complaint; the QUIC-hanging ones are
        // the worst offenders because they occupy the browser's sockets the
        // longest).
        google: [
            'https://www.gstatic.com/images/branding/product/1x/googleg_48dp.png',
        ],
        meta: [
            'https://www.facebook.com/favicon.ico',
        ],
        twitter: [
            'https://abs.twimg.com/favicons/twitter.3.ico',
        ],
        telegram: [
            'https://telegram.org/favicon.ico',
        ],
    };

    // ── v0.92.0 — verdict cache (localStorage) ───────────────────────
    // Value shape: "on|<ms>" / "off|<ms>". TTLs: a fresh «on» verdict is
    // re-probed after ONE hour (VPNs get turned off fairly often and the
    // notice must return promptly), a fresh «off» verdict is trusted for
    // SIX hours (turning a VPN ON is rarer and only delays the notice).
    function vpnCached() {
        var raw = ls('ip.vpn.state');
        if (!raw) return null;
        var i = raw.indexOf('|');
        if (i < 1) return null;
        var state = raw.slice(0, i);
        var at = Number(raw.slice(i + 1));
        if ((state !== 'on' && state !== 'off') || !at) return null;
        if (Date.now() - at > (state === 'on' ? 3600e3 : 6 * 3600e3)) return null;
        return state;
    }

    function vpnRemember(state) {
        ls('ip.vpn.state', state + '|' + Date.now());
    }

    function probeVpn() {
        if (vpnState === 'on' || vpnState === 'off') {
            return Promise.resolve(vpnState === 'on');
        }
        vpnState = 'probing';

        return new Promise(function (resolve) {
            var settled = false;

            function finish(on) {
                if (settled) return;
                settled = true;
                vpnState = on ? 'on' : 'off';
                vpnRemember(vpnState); // v0.92.0 — persist the verdict (TTL in vpnCached)
                resolve(on);
            }

            if (navigator.onLine === false) { finish(false); return; }

            var total = 0;
            var done = 0;
            var familiesOk = 0;
            var okCount = 0;

            Object.keys(VPN_FAMILIES).forEach(function (family) {
                total += VPN_FAMILIES[family].length;
            });

            Object.keys(VPN_FAMILIES).forEach(function (family) {
                var familyPassed = false;

                VPN_FAMILIES[family].forEach(function (url) {
                    var imgDone = false;
                    var img = new Image();

                    function settled() {
                        if (imgDone) return;
                        imgDone = true;
                        if (++done === total) {
                            finish(familiesOk >= 2 && okCount >= 2); // v0.92.0 — 1 url/family ⇒ familiesOk == okCount
                        }
                    }

                    // v0.92.0 — 6.5s → 4.5s: the verdict waits for ALL probes,
                    // and QUIC-style blackhole hangs never resolve anyway — a
                    // quicker settle means the notice (or its absence) lands sooner.
                    var timer = setTimeout(settled, 4500);

                    img.onload = function () {
                        clearTimeout(timer);
                        if (!familyPassed) { familyPassed = true; familiesOk++; }
                        okCount++;
                        settled();
                    };
                    img.onerror = function () {
                        clearTimeout(timer);
                        settled();
                    };
                    img.referrerPolicy = 'no-referrer';
                    img.src = url + (url.indexOf('?') === -1 ? '?' : '&') + 'ipwa=' + Date.now();
                });
            });
        });
    }

    // ── public API (also the E2E/debug surface) ─────────────────
    window.__ipwa = {
        role: ROLE,
        isIOS: isIOS,
        standalone: standalone,
        showInstall: function () { fire('ip-pwa-install', true); installShownThisLoad = true; installOpen = true; },
        hideInstall: function () { fire('ip-pwa-install', false); installOpen = false; },
        showVpn: function () { fire('ip-pwa-vpn', true); },
        hideVpn: function () { fire('ip-pwa-vpn', false); },
        releaseSheet: autoSheetRelease, // frees the auto-sheet queue slot (used by the sheets' x-effect)
        installNow: function () {
            // v0.93.0 — the beforeinstallprompt event is NO LONGER
            // prevented (silence in the console, see the handler below),
            // and prompt() on a non-prevented event rejects/throws
            // (InvalidStateError). Every failure — no captured event,
            // rejection, throw — falls back to the manual guide, which
            // works on every platform through the browser menu.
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
        dismissVpn: function () { ls('ip.vpn.dismissed', '1'); },
        // E2E/debug surface of the auto-open gates (the sheets' Alpine
        // listeners consult these before rendering an auto-open event)
        canAutoInstall: canAutoInstall,
        canAutoVpn: canAutoVpn,
        probeVpn: probeVpn,
        families: VPN_FAMILIES,
        state: function () {
            return {
                role: ROLE,
                deferred: !!deferredPrompt,
                standalone: standalone(),
                isIOS: isIOS,
                dismissed: dismissedForever(),
                snoozed: snoozed(),
                bannerDismissed: bannerDismissed(),
                vpnDismissed: ls('ip.vpn.dismissed') === '1',
                vpnShownThisSession: vpnShownThisSession(),
                vpn: vpnState,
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
        setTimeout(runVpnProbe, 1500); // VPN notice gets its turn afterwards
    });

    // wire:navigate swaps in a fresh page where every sheet is closed —
    // if an auto sheet was open on the previous page, free its queue slot
    // so a parked sheet can still take its turn on the new one. (The
    // sheets' x-effect normally does this; the DOM swap bypasses it.)
    document.addEventListener('livewire:navigated', function () {
        if (window.__ipAutoSheetVisible) autoSheetRelease(window.__ipAutoSheetVisible);
    });

    // ── v0.93.0 — «کلا هیچ پیغامی نباید باشه» ─────────────────────
    // The event is intentionally left UNPREVENTED: calling
    // preventDefault() makes Chrome print «Banner not shown:
    // beforeinstallpromptevent.preventDefault() called. The page must
    // call beforeinstallpromptevent.prompt() to show the banner.» in
    // the console of EVERY installable page load — the owner's third
    // console complaint. The browser's OWN install banner (native,
    // zero console noise, paced by Chrome itself) now does the install
    // job on Chromium; this app keeps the custom sheet for the iOS
    // weekly manual guide and manual/debug opens. The captured event is
    // still recorded so installNow() and the debug state stay honest.
    window.addEventListener('beforeinstallprompt', function (e) {
        deferredPrompt = e;
    });

    window.addEventListener('appinstalled', function () {
        ls('ip.pwa.installed.' + ROLE, '1');
        installOpen = false;
        fire('ip-pwa-install', false);
        fire('ip-pwa-vpn', false);
        autoSheetRelease('install'); // also frees a claimed-but-not-yet-shown banner
    });

    // ── iOS: no beforeinstallprompt → manual guide, at most once a week ──
    // E2E v0.41 (bug 1a): this path previously skipped the onAuthPage()
    // guard — the guide still auto-opened over the login OTP form on iOS
    // (and after a dismissal). canAutoInstall() closes both holes.
    if (isIOS && canAutoInstall()) {
        var lastHint = Number(ls('ip.pwa.ios.hint.' + ROLE) || 0);
        var ran = false;
        // hold the auto-sheet slot while the 5s decision window runs so
        // the VPN notice can never jump ahead of the iOS guide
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
                    autoSheetRelease('install'); // snoozed this week — VPN notice gets its turn
                }
            }, 5000);
        });
    }

    // ── VPN reachability probe: right after the app opens (only while
    //    the tab is visible — background tabs throttle timers and would
    //    make the probes look blocked when they are not). Fires the
    //    notice ONCE per app open, shortly after the first paint. ─────
    setTimeout(function () {
        if (document.visibilityState === 'visible') { maybeQueueVpn(); return; }
        var onVisible = function () {
            if (document.visibilityState !== 'visible') return;
            document.removeEventListener('visibilitychange', onVisible);
            maybeQueueVpn();
        };
        document.addEventListener('visibilitychange', onVisible);
    }, 2000);

    // ── service worker (needed for the install prompt) ──────────
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').catch(function () {});
        });
    }
})();
</script>
