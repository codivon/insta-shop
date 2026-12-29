
//
// InstaShop — front-end runtime
//

// Jalali datepicker engine (x-jdate-picker)
import './jdate';

// «فروش ویژه» live countdown (special-sale deadline, window.sfCountdown)
import './countdown';

// Touch-swipe product gallery + fullscreen zoom modal (window.productGallery)
import './product-gallery';

// Chrome-style pull-to-refresh on the mobile shells (drag down at the top)
import './pull-refresh';

// Offline watch (v0.64.0) — internet check for open pages: slim banner on
// disconnect + panel-toast on real reconnect (the SW offline screen covers
// failed navigations)
import './offline-watch';

// ── Theme mode toggle (dark / light) ─────────────────────────────────
document.addEventListener('click', (event) => {
    const btn = event.target.closest('[data-theme-toggle]');
    if (!btn) return;

    const root = document.documentElement;
    const isDark = root.classList.toggle('dark');

    try {
        localStorage.setItem('ip-mode', isDark ? 'dark' : 'light');
    } catch (e) { /* private mode */ }

    window.dispatchEvent(new CustomEvent('ip-mode-changed', { detail: { dark: isDark } }));
});

// ── Panel-aware Livewire requests ────────────────────────────────────
// Livewire AJAX goes to the prefix-less /livewire/update endpoint. The
// backend (ResolvePanel middleware) resolves the panel session from this
// header so auth stays inside the panel the user is actually browsing.
document.addEventListener('livewire:init', () => {
    Livewire.hook('request', ({ options }) => {
        options.headers = {
            ...(options.headers || {}),
            'X-Instashop-Panel': document.documentElement.dataset.panel || 'landing',
        };
    });
});

// ── Notify: failed submits ALWAYS talk (v0.62.0) ─────────────────────
// Owner request: «بعد از submit خطاها، اخطارها و پیغام‌های موفق باید
// پیغام اختصاصی مثل notify نشون بدن». Success/warning toasts are
// dispatched explicitly by the components; this global hook covers the
// SILENT case — a submit whose validation failed without an explicit
// panel-toast dispatch. The first error message becomes an error toast.
// Dedupe: once per NEW error signature per component (a lingering error
// bag must not re-toast on every subsequent live-update commit), and
// skipped entirely when the commit already carries its own panel-toast
// dispatch (components using validateWithToast or explicit feedback).
const __toastSeenErrors = new WeakMap();

document.addEventListener('livewire:init', () => {
    Livewire.hook('commit', ({ component, succeed }) => {
        succeed(({ snapshot, effects }) => {
            if ((effects?.dispatches ?? []).some((d) => d?.name === 'panel-toast')) return;

            const messages = Object.values(snapshot?.memo?.errors ?? {})
                .flat()
                .filter((m) => String(m ?? '').trim() !== '');

            if (messages.length === 0) {
                __toastSeenErrors.delete(component);

                return;
            }

            const signature = messages.join('|');
            const seen = __toastSeenErrors.get(component);

            __toastSeenErrors.set(component, signature);

            if (signature !== seen) {
                window.dispatchEvent(new CustomEvent('panel-toast', {
                    detail: { type: 'error', message: String(messages[0]) },
                }));
            }
        });
    });
});

// ── Theme mode persistence across wire:navigate ──────────────────────
// Livewire navigate swaps the <html> attributes from the fetched page,
// which is server-rendered without the .dark class — so the mode reset to
// light on every SPA navigation. Re-apply the stored choice after each
// navigation (and right after the initial load, harmlessly).
const applyStoredThemeMode = () => {
    try {
        const mode = localStorage.getItem('ip-mode');

        document.documentElement.classList.toggle('dark', mode === 'dark');
    } catch (e) { /* private mode */ }
};

applyStoredThemeMode();
document.addEventListener('livewire:navigated', applyStoredThemeMode);

// ── Cart badge live update (everywhere) ──────────────────────────────
// Livewire cart actions dispatch a browser event (on window); EVERY badge
// on the page — storefront header, product-page header, customer tab bar —
// updates without a reload. Listener lives in app.js because wire:navigate
// does not re-execute page-level inline scripts.
window.addEventListener('cart-changed', (event) => {
    const count = Number(event.detail?.count ?? 0);

    document.querySelectorAll('[data-cart-badge]').forEach((badge) => {
        badge.dataset.count = String(count);
        badge.textContent = count.toLocaleString('fa-IR');
        badge.classList.toggle('hidden', count <= 0);

        // tiny pop so the change is felt, not just seen
        badge.classList.remove('cart-pop');
        void badge.offsetWidth; // restart the animation
        badge.classList.add('cart-pop');
    });
});

// ── Global loading feedback (every panel) ────────────────────────────
// The user asked for loading feedback on the PAGE and on the BUTTON they
// clicked, for every clickable thing in every panel, until the content is
// fully loaded. One shared runtime does it all:
//
//   1. #ip-loadbar  — slim indeterminate progress bar on top, visible for
//                     EVERY Livewire request (commits included).
//   2. .ip-busy     — the element that was actually clicked gets a busy
//                     treatment (inline spinner + muted + inert) for the
//                     duration of that request. R2-1: in the SKELETON panels
//                     (seller + customer), NAVIGATION anchors instead get
//                     .ip-busy-silent — same blocking, NO spinner.
//   3. #ip-navveil  — soft full-viewport veil while a wire:navigate page
//                     transition fetches the next document (R2-1 + v0.42
//                     batch 2-b: SKIPPED in the skeleton panels — seller AND
//                     customer — because both paint their static chrome
//                     instantly and lazy data islands stream in behind
//                     same-height skeletons; the circular veil would fight
//                     that. The admin panel keeps the veil).
//
// The DOM nodes are injected once from JS, so no layout file needs edits.
// Snapshot-safe: wire:navigate stores the WHOLE <body> in the history
// snapshot and later restores it with document.body.replaceWith(...) —
// so our injected nodes (and any .ip-on/.ip-busy state baked into the
// snapshot) come back on every back/forward, and stale element references
// die. Every operation therefore re-queries the live DOM and never trusts
// a captured node.
(function () {
    const ensureNodes = () => {
        if (!document.getElementById('ip-loadbar')) {
            const bar = document.createElement('div');
            bar.id = 'ip-loadbar';
            document.body.appendChild(bar);
        }
        if (!document.getElementById('ip-navveil')) {
            const veil = document.createElement('div');
            veil.id = 'ip-navveil';
            veil.setAttribute('aria-hidden', 'true');
            /* R2-1: the .ip-navveil-spin icon is injected lazily in showVeil()
               (only when the veil is actually shown) so skeleton-panel
               sessions — which never show the veil — never render it at all. */
            document.body.appendChild(veil);
        }
    };

    /* the element the user interacted with last (capture phase, before
       Livewire sees the click) */
    let origin = null;

    document.addEventListener('pointerdown', (e) => {
        origin = e.target.closest('button, a, [role="button"], label, summary, [wire\\:click]') || null;
    }, { capture: true });

    /* R2-1 (skeleton panels): NAVIGATION-anchor detection — a link that
       moves the user to another page: an <a> carrying wire:navigate (the
       attribute name may carry modifiers, e.g. wire:navigate.hover on the
       tab bar) or any <a> inside a [data-ip-tabs] bar. These block
       SILENTLY in the skeleton panels — seller AND customer (v0.42 batch
       2-b: customer pages now lazy-load their data islands too, so the
       same treatment applies) — no spinner; wire:click action buttons
       (save/filter…) keep the normal spinner .ip-busy treatment. */
    const isSkeletonPanelAnchor = (el) => {
        if (!el || !['seller', 'customer'].includes(document.documentElement.dataset.panel)) return false;

        const isNavigateLink = Array.from(el.attributes)
            .some((a) => a.name.startsWith('wire:navigate'));
        const isTabLink = !!el.closest('[data-ip-tabs]');

        return el.tagName === 'A' && (isNavigateLink || isTabLink);
    };

    /* hide EVERYTHING, wherever it currently lives — including nodes that
       just came back from a history snapshot with .ip-on baked in */
    const resetOverlays = () => {
        clearTimeout(veilTimer);
        document.getElementById('ip-loadbar')?.classList.remove('ip-on');
        document.getElementById('ip-navveil')?.classList.remove('ip-on');
        document.querySelectorAll('.ip-busy, .ip-busy-silent')
            .forEach((el) => el.classList.remove('ip-busy', 'ip-busy-silent'));
    };

    let veilTimer = null;

    const showVeil = () => {
        /* R2-1 + v0.42 batch 2-b: skeleton panels (seller + customer) — NO
           circular veil on wire:navigate transitions (the tapped link is
           silently blocked in the navigate handler below; both panels paint
           static chrome instantly and let data islands stream in behind
           skeletons). client: «وقتی روی یک لینک کلیک میشه، لودینگ دایره‌ای که
           میچرخه را بردار» + «پنل مشتری هم … موارد ثابت هایی که گفتم اول کار
           باید لود بشه هم در این پنل اعمال کن» */
        if (['seller', 'customer'].includes(document.documentElement.dataset.panel)) {
            return;
        }

        ensureNodes();

        const veil = document.getElementById('ip-navveil');

        // spin icon injected lazily — skeleton-panel sessions never render it
        if (!veil.querySelector('.ip-navveil-spin')) {
            veil.innerHTML = '<div class="ip-navveil-spin"></div>';
        }

        veil.classList.add('ip-on');
        // safety net: if the navigation never completes (the fetch failed
        // while the browser still reports "online"), take the veil back
        // off so the user is never trapped behind a frozen loader.
        clearTimeout(veilTimer);
        veilTimer = setTimeout(resetOverlays, 8000);
    };

    let inflight = 0;

    document.addEventListener('livewire:init', () => {
        // every Livewire request (wire:click, wire:model.live commits, …)
        Livewire.hook('request', ({ respond }) => {
            inflight += 1;
            ensureNodes();
            document.getElementById('ip-loadbar').classList.add('ip-on');
            // the LAST pointerdown before this request wins the busy mark
            if (origin && origin.isConnected) {
                origin.classList.add('ip-busy');
                // R2-1: skeleton-panel nav anchors block silently (no spinner)
                if (isSkeletonPanelAnchor(origin)) {
                    origin.classList.add('ip-busy-silent');
                }
            }
            origin = null;

            respond(() => {
                inflight = Math.max(0, inflight - 1);
                if (inflight === 0) {
                    document.getElementById('ip-loadbar')?.classList.remove('ip-on');
                    document.querySelectorAll('.ip-busy, .ip-busy-silent')
                        .forEach((el) => el.classList.remove('ip-busy', 'ip-busy-silent'));
                }
            });
        });

        // wire:navigate page transitions — R2-1: in the skeleton panels
        // (seller + customer) the tapped navigation link is silently BLOCKED
        // (.ip-busy-silent — inert/muted, no spinner) and the veil is
        // skipped entirely; every other panel (admin) keeps the veil exactly
        // as before.
        document.addEventListener('livewire:navigate', () => {
            if (['seller', 'customer'].includes(document.documentElement.dataset.panel)) {
                if (origin && origin.isConnected && isSkeletonPanelAnchor(origin)) {
                    origin.classList.add('ip-busy', 'ip-busy-silent');

                    // same hang/failure safety net the veil uses
                    clearTimeout(veilTimer);
                    veilTimer = setTimeout(resetOverlays, 8000);
                }

                origin = null; // consumed — lazy commits on the next page start clean

                return; // showVeil() early-returns for skeleton panels anyway
            }

            showVeil();
        });

        document.addEventListener('livewire:navigated', () => {
            inflight = 0;
            resetOverlays();
        });

        // safety: if a request errors out without respond() firing cleanly
        window.addEventListener('offline', () => {
            inflight = 0;
            resetOverlays();
        });
    });

    // Back/forward restores swap <body> out from under us (snapshot may
    // carry baked .ip-on/.ip-busy) and bfcache restores can skip Livewire
    // events entirely — so clear everything on pageshow, ALWAYS.
    window.addEventListener('pageshow', () => {
        inflight = 0;
        resetOverlays();
    });
})();

/* ═══════════════════════════════════════════════════════════════
   Category picker (product forms) — Basalam-style bottom sheet.
   One field opens a sheet with live client-side search over the
   WHOLE admin-managed category tree (JSON rendered once into
   <script type="application/json" x-ref="cat-tree">), expandable
   branches with «N زیرشاخه» badges + dashed connectors, and a
   single-pick (radio) selection confirmed by the «تایید» bar.
   ═══════════════════════════════════════════════════════════════ */
document.addEventListener('alpine:init', () => {
    /* Persian search normalizer: Arabic ي/ك → Persian ی/ک, ZWNJ → space */
    const normFa = (s) => (s || '')
        .replace(/ي/g, 'ی')
        .replace(/ك/g, 'ک')
        .replace(/ۀ/g, 'ه\u200cی')
        .replace(/\u200c/g, ' ')
        .toLowerCase()
        .trim();

    /* ۱۲۳ → Persian digits (badges + counter, no Intl dependency) */
    const faDigits = (n) => String(n).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);

    Alpine.data('ipCatPicker', () => ({
        open: false,
        query: '',
        picked: null,      // preview selection (id) — committed by «تایید»
        expanded: {},      // branch id → true
        tree: [],          // nested [{i, n, c}]
        index: new Map(),  // id → { id, name, path, parentId, children }

        init() {
            try {
                // PERF: the tree lives ONCE in the layout (#ip-cat-tree),
                // outside the Livewire root — it is never re-sent with any
                // component diff. $refs['cat-tree'] stays as a defensive
                // fallback for older/inline renders.
                const node = document.getElementById('ip-cat-tree') || this.$refs['cat-tree'];

                if (! node) {
                    console.warn('ipCatPicker: category tree node (#ip-cat-tree) missing — empty tree');
                    this.tree = [];
                } else {
                    this.tree = JSON.parse(node.textContent || '[]');
                }
            } catch (e) {
                this.tree = [];
            }

            const index = this.index;
            const walk = (nodes, parentId, path, depth) => {
                (nodes || []).forEach((node) => {
                    const nodePath = path ? path + ' › ' + node.n : node.n;

                    index.set(node.i, {
                        id: node.i,
                        name: node.n,
                        path: nodePath,
                        parentId,
                        depth,
                        children: node.c || [],
                    });

                    walk(node.c, node.i, nodePath, depth + 1);
                });
            };

            walk(this.tree, null, '', 0);
        },

        faNum: (n) => faDigits(n),

        toggle(id) {
            this.expanded[id] = !this.expanded[id];
        },

        pick(id) {
            this.picked = id;
        },

        /* open the ancestors of the picked node so it is visible at once */
        expandPathTo(id) {
            let current = this.index.get(id);

            while (current && current.parentId !== null) {
                this.expanded[current.parentId] = true;
                current = this.index.get(current.parentId);
            }
        },

        openPicker() {
            this.query = '';
            this.picked = this.$wire.categoryId > 0 ? this.$wire.categoryId : null;
            this.expanded = {};
            this.expandPathTo(this.picked);
            this.open = true;
        },

        confirmPick() {
            if (this.picked === null) {
                return;
            }

            this.$wire.set('categoryId', this.picked);
            this.open = false;
        },

        get searching() {
            return this.query.trim() !== '';
        },

        /* flat match list (name or full path contains the query) */
        get searchRows() {
            const q = normFa(this.query);

            if (q === '') {
                return [];
            }

            const out = [];

            for (const node of this.index.values()) {
                if (normFa(node.name).includes(q) || normFa(node.path).includes(q)) {
                    out.push({ id: node.id, name: node.name, path: node.path });

                    if (out.length >= 80) {
                        break;
                    }
                }
            }

            return out;
        },

        /* depth-first visible rows of the expanded tree */
        get treeRows() {
            const rows = [];
            const walk = (nodes, depth) => {
                (nodes || []).forEach((node) => {
                    rows.push({
                        id: node.i,
                        name: node.n,
                        depth,
                        childCount: (node.c || []).length,
                    });

                    if (this.expanded[node.i] && (node.c || []).length) {
                        walk(node.c, depth + 1);
                    }
                });
            };

            walk(this.tree, 0);

            return rows;
        },
    }));

    /* ═════════════════════════════════════════════════════════════
       ipCatTreeMulti — MULTI-pick category tree sheet (discount form).
       Basalam-style bottom sheet exactly like ipCatPicker, but the
       circles are checkboxes (multi-select) and the picked ids commit
       into the given Livewire array prop (includeIds / excludeIds) on
       «تایید». Data (whole tree) is read from the layout's
       <script type="application/json" id="ip-cat-tree"> (rendered ONCE,
       outside the Livewire root — never re-sent per action) — picking is
       100% client-side: zero round-trips, instant.
       Usage: <div x-data="ipCatTreeMulti('includeIds')"> … </div>
       ═════════════════════════════════════════════════════════════ */
    Alpine.data('ipCatTreeMulti', (wireProp = 'includeIds') => ({
        wireProp,
        open: false,
        query: '',
        sel: {},          // id → true (preview, committed by «تایید»)
        expanded: {},     // branch id → true
        tree: [],         // nested [{i, n, c}]
        index: new Map(), // id → { id, name, path, parentId, children }

        init() {
            try {
                // PERF: shared with ipCatPicker — the tree is rendered ONCE
                // into the layout (#ip-cat-tree); df-cat-tree stays as a
                // defensive fallback.
                const node = document.getElementById('ip-cat-tree') || document.getElementById('df-cat-tree');

                if (! node) {
                    console.warn('ipCatTreeMulti: category tree node (#ip-cat-tree) missing — empty tree');
                    this.tree = [];
                } else {
                    this.tree = JSON.parse(node.textContent || '[]');
                }
            } catch (e) {
                this.tree = [];
            }

            const index = this.index;
            const walk = (nodes, parentId, path) => {
                (nodes || []).forEach((node) => {
                    const nodePath = path ? path + ' › ' + node.n : node.n;

                    index.set(node.i, {
                        id: node.i,
                        name: node.n,
                        path: nodePath,
                        parentId,
                        children: node.c || [],
                    });

                    walk(node.c, node.i, nodePath);
                });
            };

            walk(this.tree, null, '');
        },

        faNum: (n) => faDigits(n),

        toggle(id) {
            this.sel[id] = !this.sel[id];
        },

        toggleBranch(id) {
            this.expanded[id] = !this.expanded[id];
        },

        openPicker() {
            this.query = '';
            this.expanded = {};
            this.sel = {};
            (this.$wire.get(this.wireProp) || []).forEach((id) => {
                this.sel[id] = true;
            });
            this.open = true;
        },

        cancel() {
            this.open = false;
        },

        confirm() {
            const ids = Object.keys(this.sel).filter((k) => this.sel[k]).map(Number);

            this.$wire.set(this.wireProp, ids);
            this.open = false;
        },

        get selectedCount() {
            return Object.keys(this.sel).filter((k) => this.sel[k]).length;
        },

        get searching() {
            return this.query.trim() !== '';
        },

        /* flat match list (name or full path contains the query) */
        get searchRows() {
            const q = normFa(this.query);

            if (q === '') {
                return [];
            }

            const out = [];

            for (const node of this.index.values()) {
                if (normFa(node.name).includes(q) || normFa(node.path).includes(q)) {
                    out.push({ id: node.id, name: node.name, path: node.path });

                    if (out.length >= 60) {
                        break;
                    }
                }
            }

            return out;
        },

        /* depth-first visible rows of the expanded tree */
        get treeRows() {
            const rows = [];
            const walk = (nodes, depth) => {
                (nodes || []).forEach((node) => {
                    rows.push({
                        id: node.i,
                        name: node.n,
                        depth,
                        childCount: (node.c || []).length,
                    });

                    if (this.expanded[node.i] && (node.c || []).length) {
                        walk(node.c, depth + 1);
                    }
                });
            };

            walk(this.tree, 0);

            return rows;
        },
    }));

    /* ═════════════════════════════════════════════════════════════
       ipProdMulti — MULTI-pick product sheet (discount form).
       Bottom sheet with instant client-side search + sort chips
       (جدیدترین/قدیمی‌ترین/ارزان‌ترین/گران‌ترین) + thumbnail/price/stock
       rows + multi-pick checkboxes, committed into the given Livewire
       array prop on «تایید». Products come from a single
       <script type="application/json" id="df-products"> the page renders
       once — the whole picker runs client-side with ZERO round-trips.
       The list is soft-paginated (۳۰ ردیف در هر بسته): with the sheet's
       scroll container watched via capture-phase scroll events, scrolling
       near the bottom extends the rendered window — لیزی‌لودینگ واقعی
       بدون رفت‌وبرگشت سرور (client request v0.36.0).
       Usage: <div x-data="ipProdMulti('includeIds')"> … </div>
       ═════════════════════════════════════════════════════════════ */
    Alpine.data('ipProdMulti', (wireProp = 'includeIds') => ({
        wireProp,
        open: false,
        query: '',
        sort: 'new', // new | old | cheap | expensive
        sel: {},     // id → true (preview, committed by «تایید»)
        items: [],   // [{i, n, p, s, u}]
        visible: 30, // the soft-pagination window (rows rendered)
        _scroller: null,
        _onScroll: null,

        init() {
            try {
                this.items = JSON.parse(document.getElementById('df-products')?.textContent || '[]');
            } catch (e) {
                this.items = [];
            }

            // هر تغییر جستجو/مرتب‌سازی، پنجرهٔ رندر را از نو شروع می‌کند
            this.$watch('query', () => {
                this.visible = 30;
            });
            this.$watch('sort', () => {
                this.visible = 30;
            });

            // lazy loading: the sheet's ONLY scroll container is the
            // modal-panel body INSIDE this component — capture-phase scroll
            // events catch it; near-bottom extends the rendered window.
            this._onScroll = (e) => {
                const sc = this._scroller;

                if (! sc || e.target !== sc) {
                    return;
                }

                if (sc.scrollTop + sc.clientHeight >= sc.scrollHeight - 220) {
                    this.loadMore();
                }
            };
            document.addEventListener('scroll', this._onScroll, true);
            queueMicrotask(() => {
                this._scroller = this.$el.querySelector('.overflow-y-auto');
            });
        },

        destroy() {
            if (this._onScroll) {
                document.removeEventListener('scroll', this._onScroll, true);
            }
        },

        faNum: (n) => faDigits(n),

        faMoney(n) {
            try {
                return Number(n || 0).toLocaleString('fa-IR');
            } catch (e) {
                return faDigits(n);
            }
        },

        toggle(id) {
            this.sel[id] = !this.sel[id];
        },

        openPicker() {
            this.query = '';
            this.sort = 'new';
            this.visible = 30;
            this.sel = {};
            (this.$wire.get(this.wireProp) || []).forEach((id) => {
                this.sel[id] = true;
            });
            this.open = true;
        },

        cancel() {
            this.open = false;
        },

        confirm() {
            const ids = Object.keys(this.sel).filter((k) => this.sel[k]).map(Number);

            this.$wire.set(this.wireProp, ids);
            this.open = false;
        },

        loadMore() {
            if (this.visible < this.rows.length) {
                this.visible += 30;
            }
        },

        get selectedCount() {
            return Object.keys(this.sel).filter((k) => this.sel[k]).length;
        },

        get rows() {
            const q = normFa(this.query);
            const list = this.items.filter((p) => q === '' || normFa(p.n).includes(q));
            const sorters = {
                new: (a, b) => b.i - a.i,
                old: (a, b) => a.i - b.i,
                cheap: (a, b) => (a.p || 0) - (b.p || 0),
                expensive: (a, b) => (b.p || 0) - (a.p || 0),
            };

            return list.sort(sorters[this.sort] || sorters.new);
        },

        /* the rendered window of the filtered+sorted list — extended by
           loadMore() as the sheet is scrolled toward its bottom */
        get visibleRows() {
            return this.rows.slice(0, this.visible);
        },
    }));

    /* ═════════════════════════════════════════════════════════════
       ipChatThread — ticket chat (admin / seller / customer)

       The page NEVER scrolls: the header and the reply composer are
       pinned and ONLY the message list scrolls. The list rests on the
       newest message — on first paint (incl. after wire:navigate) and
       after every Livewire commit of the ticket component (reply sent,
       ticket closed/reopened, v0.77.0 poll refresh…) — but ONLY while
       the reader is near the bottom: a poll landing while they scrolled
       up to re-read history must not yank them back down. It also
       re-applies the composer auto-grow after each morph (the morph
       strips the inline height and would otherwise collapse a grown
       composer mid-typing on every poll). The textarea only commits on
       real actions (wire:model is deferred), so typing never yanks the
       user back to the bottom.
       Usage: <div x-data="ipChatThread"> … <div x-ref="msgs" …>
       ═════════════════════════════════════════════════════════════ */
    Alpine.data('ipChatThread', () => ({
        lastCount: null,

        init() {
            this.lastCount = this.msgCount();
            this.toBottom();
            // settle again once webfonts finished swapping (heights shift)
            if (document.fonts?.ready) {
                document.fonts.ready.then(() => this.toBottom());
            }

            // re-run after the DOM morph of every commit of THIS component
            // (submit, close, v0.77.0 poll refresh…)
            this.$wire.$hook('commit', ({ succeed }) => {
                succeed(() => this.afterMorph());
            });
        },

        afterMorph() {
            this.$nextTick(() => {
                // the morph re-applies the server's textarea (no inline height),
                // which would collapse a grown composer mid-typing every poll —
                // re-apply the same auto-grow the x-on:input handler does
                const ta = this.$el.querySelector('textarea');

                if (ta) {
                    ta.style.height = 'auto';
                    ta.style.height = Math.min(ta.scrollHeight, 120) + 'px';
                }

                // v0.77.0 — stick to bottom ONLY when the reader is already
                // resting at (or near) the bottom. A poll landing while they
                // scrolled up to re-read history must NOT yank them down;
                // their place is preserved and the new message waits below.
                const el = this.$refs.msgs;
                const nearBottom = el
                    ? (el.scrollHeight - el.scrollTop - el.clientHeight) < 96
                    : true;

                if (nearBottom) {
                    this.toBottom();
                }

                this.lastCount = this.msgCount();
            });
        },

        msgCount() {
            const el = this.$refs.msgs;

            // each message row carries wire:key="msg-{id}"; the empty-state <p> doesn't
            return el ? el.querySelectorAll('[wire\\:key]').length : 0;
        },

        toBottom() {
            this.$nextTick(() => {
                const el = this.$refs.msgs;

                if (el) {
                    el.scrollTop = el.scrollHeight;
                }
            });
        },

        /* auto-grow composer textarea (1 → 5 rows max) */
        grow() {
            const el = this.$el;

            el.style.height = 'auto';
            el.style.height = Math.min(el.scrollHeight, 120) + 'px';
        },
    }));
});

/* ═══════════════════════════════════════════════════════════════
   Instant filter-pick feedback — delegated optimistic toggle.
   Any element carrying [data-ip-pick] (storefront filter chips,
   attribute picks, seller product-list chips, …) flips to its
   "picked" look the moment it is tapped; the Livewire morph that
   follows confirms the real state.

   • data-ip-pick          → simple toggle (multi-select chips);
                             uses the generic .ip-picked look
   • data-ip-pick + data-ip-group="x"
                           → single-select: clears the siblings in
                             the same group first, then highlights
                             this one (category pills, sort tabs, …)
   • data-ip-pick + data-ip-pick-class="bg-white …"
                           → apply THESE Tailwind classes instead of
                             .ip-picked, i.e. exactly the classes the
                             server uses for the selected state — so
                             the optimistic flash is pixel-identical
                             to the settled state (no style jump)
   ═══════════════════════════════════════════════════════════════ */
document.addEventListener('click', (e) => {
    const el = e.target.closest('[data-ip-pick]');
    if (! el) {
        return;
    }

    const custom = (el.getAttribute('data-ip-pick-class') || '')
        .split(/\s+/)
        .filter(Boolean);
    const group = el.getAttribute('data-ip-group');

    if (group) {
        // single-select: the tapped chip wins immediately
        document
            .querySelectorAll('[data-ip-group="' + group + '"]')
            .forEach((sib) => {
                if (custom.length) {
                    sib.classList.remove(...custom);
                }
                sib.classList.remove('ip-picked');
            });

        if (custom.length) {
            el.classList.add(...custom);
        } else {
            el.classList.add('ip-picked');
        }

        return;
    }

    if (custom.length) {
        custom.forEach((c) => el.classList.toggle(c));
    } else {
        el.classList.toggle('ip-picked');
    }
}, true);

/* R2-1: the shared seller nav-skeleton overlay (previously injected from
   layouts/seller.blade.php) and its 140ms show/hide trigger were REMOVED —
   superseded by per-page data-area skeletons (v0.39.0 pattern).
   client: «لودینگ فقط قسمت اطلاعات صفحه». */

/* ═══════════════════════════════════════════════════════════════
   Panel tabbars (seller + customer) — CSS-driven active state for
   the @persisted bar.
   The bottom tab bar is @persist'd across wire:navigate swaps (the
   DOM node is REUSED — true SPA shell: بار اول رندر می‌شود و بعد
   در همهٔ ناوبری‌ها همان گره حفظ می‌شود). The server renders the
   identical initial state (request()->routeIs) so first paint has
   no flash; after each navigation we re-sync the persisted node
   from the URL. client: «منوهای پایین بار اول لود شوند و بقیه
   موارد لحظه‌ای».
   ═══════════════════════════════════════════════════════════════ */
(() => {
    const syncTabbar = () => {
        const bar = document.querySelector('[data-ip-tabs]');

        if (! bar) {
            return;
        }

        const path = window.location.pathname.replace(/\/+$/, '') || '/';

        bar.querySelectorAll('a[data-tab]').forEach((a) => {
            const href = a.getAttribute('href');

            if (! href || href === '#') {
                return;
            }

            let target;

            try {
                target = new URL(href, window.location.origin).pathname.replace(/\/+$/, '') || '/';
            } catch (e) {
                return;
            }

            // home tab: its href is a prefix of EVERY sibling route, so the
            // generic startsWith() match would keep it lit on all of them —
            // it only lights on an exact match with its own base path
            const isHome = (a.dataset.tab || '').endsWith('.home');
            const active = isHome
                ? path === target
                : (path === target || path.startsWith(target + '/'));

            a.classList.toggle('ip-tab-active', active);
            a.setAttribute('aria-current', active ? 'page' : 'false');
        });
    };

    document.addEventListener('livewire:navigated', syncTabbar);
    syncTabbar();
})();

/* ═══════════════════════════════════════════════════════════════
   Idle warm-up of the tab caches of BOTH panels' tab bars (seller
   + customer) — tab taps become INSTANT. wire:navigate keeps
   fetched page HTML in an in-memory cache (~30s). Shortly after
   each page settles we warm that cache for the other tab routes of
   ANY [data-ip-tabs] bar present on the page by driving Livewire's
   OWN hover prefetch pipeline (mouseenter held ≥60ms, then
   mouseleave) — zero internals, zero extra requests at click time.
   Warm-ups run sequentially with a stagger so a slow shared-host
   PHP pool is never starved (the page's own lazy-load commit always
   wins the first 1.5s), and are cancelled the moment a navigation
   starts.
   client: «اپ فروشنده مگه spa نیست؟ پس برای اولین بار همه چی باید
   لود شود و بعد لودینگ فقط برای قسمت اطلاعات باشد».
   ═══════════════════════════════════════════════════════════════ */
(() => {
    let timers = [];

    const clearTimers = () => {
        timers.forEach(clearTimeout);
        timers = [];
    };

    const warmTabs = () => {
        clearTimers();

        if (navigator.connection && navigator.connection.saveData) {
            return; // respect data-saver: no background traffic
        }

        // every tab route of ANY [data-ip-tabs] bar on the page (seller +
        // customer): dedupe so a route is never warmed twice, skip
        // unresolved routes and the tab we are currently ON
        const seen = new Set();
        const links = [...document.querySelectorAll('[data-ip-tabs] a[data-tab][href]')]
            .filter((a) => {
                const href = a.getAttribute('href');

                if (href === '#' || seen.has(href) || a.classList.contains('ip-tab-active')) {
                    return false;
                }

                seen.add(href);

                return true;
            });

        if (! links.length) {
            return;
        }

        // let the current page's lazy-load commit finish first
        timers.push(setTimeout(() => {
            links.forEach((link, i) => {
                timers.push(setTimeout(() => {
                    if (document.visibilityState !== 'visible') {
                        return;
                    }

                    link.dispatchEvent(new MouseEvent('mouseenter'));
                    timers.push(setTimeout(() => link.dispatchEvent(new MouseEvent('mouseleave')), 90));
                }, i * 400));
            });
        }, 1500));
    };

    document.addEventListener('livewire:navigated', warmTabs);
    document.addEventListener('livewire:navigating', clearTimers);
    warmTabs();
})();
