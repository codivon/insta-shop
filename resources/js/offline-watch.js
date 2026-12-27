//
// Offline watch (v0.64.0) — the installed PWA / any open tab now CHECKS
// the internet (owner request with a sample screen from another app:
// «اتصال اینترنت قطع است» + auto-continue). The service worker covers the
// failed-navigation case with /offline.html; THIS module covers the
// open-session case: the connection drops mid-page → a slim banner
// explains it, and the moment the internet is really back (a no-store
// ping, not navigator.onLine alone) the banner hides and a panel-toast
// confirms it. Livewire navigations wipe the DOM, so the banner re-arms
// itself on livewire:navigated while offline.
//

const PING_URL = '/offline-ping.txt';
const BANNER_ID = 'mallona-offline-banner';

let verifying = false;

function banner() {
    return document.getElementById(BANNER_ID);
}

function injectBanner() {
    if (banner()) return;

    const el = document.createElement('div');

    el.id = BANNER_ID;
    el.setAttribute('role', 'status');
    el.setAttribute('aria-live', 'polite');

    el.style.cssText = [
        'position:fixed', 'inset-inline:0', 'top:0', 'z-index:100',
        'display:flex', 'align-items:center', 'justify-content:center', 'gap:8px',
        'padding:9px 16px', 'padding-top:calc(9px + env(safe-area-inset-top))',
        'background:rgba(15,23,42,.96)', 'color:#fda4af',
        'border-bottom:1px solid rgba(190,18,60,.35)',
        'font:700 12px/1.6 system-ui,-apple-system,"Segoe UI",Tahoma,sans-serif',
        'text-align:center', 'backdrop-filter:blur(8px)',
    ].join(';');

    const dot = document.createElement('span');

    dot.style.cssText = 'width:8px;height:8px;border-radius:50%;background:#fb7185;flex-shrink:0;animation:ip-offline-pulse 1.4s ease-in-out infinite';
    dot.setAttribute('aria-hidden', 'true');

    el.appendChild(dot);
    el.appendChild(document.createTextNode('اتصال اینترنت قطع است — به‌محض وصل‌شدن دوباره ادامه می‌دهید.'));
    document.body.appendChild(el);
}

function dropBanner() {
    banner()?.remove();
}

/* A REAL internet check — cache:no-store bypasses the HTTP cache and the
   service worker leaves /offline-ping.txt alone, so a success genuinely
   means the server answered over the network. */
async function internetUp() {
    if (verifying) return false;

    verifying = true;

    try {
        const res = await fetch(`${PING_URL}?ts=${Date.now()}`, { cache: 'no-store' });

        return Boolean(res?.ok);
    } catch (e) {
        return false;
    } finally {
        verifying = false;
    }
}

async function recheck() {
    if (! navigator.onLine && ! banner()) {
        // interface gone — banner immediately, verification pointless yet
        injectBanner();

        return;
    }

    if (await internetUp()) {
        if (banner()) {
            dropBanner();

            // the shared notify layer (all 5 layouts) — reconnect feedback
            window.dispatchEvent(new CustomEvent('panel-toast', {
                detail: { type: 'success', message: 'اتصال اینترنت برقرار شد.' },
            }));
        }
    } else {
        injectBanner();
    }
}

window.addEventListener('offline', () => injectBanner());
window.addEventListener('online', recheck);
document.addEventListener('livewire:navigated', () => {
    if (banner() || ! navigator.onLine) injectBanner();
});

setInterval(() => {
    if (banner()) recheck(); // keep verifying while the banner is up
}, 8000);

// first tick: a page opened while already offline
if (! navigator.onLine) injectBanner();
