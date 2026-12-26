{{-- ═══════════════════════════════════════════════════════════
  Notify toasts (v0.62.0) — the panel feedback layer.
  Every submit answers back: success / error / warning / info
  as STACKED toasts (owner: «بعد از submit پیغام یا آلرت
  اختصاصی مثل notify»). Sources:
    1. explicit  → $this->dispatch('panel-toast', type: 'success', message: '…')
    2. automatic → the global Livewire commit hook in app.js turns
       every uncaught validation error into an error toast (the
       first message), once per new error signature per component.
  Colors/UX: mobile = bottom-centre above the bottom bar (same
  spot as the old single banner), desktop = bottom-left stack.
═════════════════════════════════════════════════════════════ --}}
<div x-data="{
        items: [],
        seq: 0,
        push(detail) {
            const msg = String(detail?.message ?? '').trim();
            if (msg === '') return;
            const kind = ['success', 'error', 'warning', 'info'].includes(detail?.type) ? detail.type : 'error';
            const id = ++this.seq;
            this.items.push({ id, kind, msg });
            if (this.items.length > 4) this.items.shift(); // never flood the screen
            setTimeout(() => this.drop(id), kind === 'success' ? 3200 : 4800);
        },
        drop(id) { this.items = this.items.filter((t) => t.id !== id); },
    }"
     @panel-toast.window="push($event.detail)"
     class="pointer-events-none fixed inset-x-0 bottom-24 z-[95] flex flex-col items-center gap-2 px-4 sm:inset-x-auto sm:bottom-6 sm:left-6 sm:w-[22rem] sm:items-start"
     role="region" aria-label="پیام‌های سامانه" aria-live="polite">
    <template x-for="t in items" :key="t.id">
        <div class="ip-fade-up pointer-events-auto flex w-full max-w-[22rem] items-start gap-2.5 rounded-2xl border px-4 py-3 shadow-2xl backdrop-blur sm:max-w-none"
             x-bind:class="{
                'border-emerald-300/60 bg-emerald-600/95 text-white dark:border-emerald-700': t.kind === 'success',
                'border-rose-300/60 bg-rose-600/95 text-white dark:border-rose-700': t.kind === 'error',
                'border-amber-300/60 bg-amber-500/95 text-white dark:border-amber-700': t.kind === 'warning',
                'border-slate-300/60 bg-slate-800/95 text-white dark:border-slate-700': t.kind === 'info',
             }"
             role="status">
            <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-white/20"
                  x-bind:aria-hidden="'true'">
                <x-icon name="circle-check" class="size-3" x-show="t.kind === 'success'" x-cloak />
                <x-icon name="circle-x" class="size-3" x-show="t.kind === 'error'" x-cloak />
                <x-icon name="alert" class="size-3" x-show="t.kind === 'warning'" x-cloak />
                <x-icon name="info" class="size-3" x-show="t.kind === 'info'" x-cloak />
            </span>
            <p class="min-w-0 flex-1 text-right text-[11px] font-bold leading-5" x-text="t.msg"></p>
            <button type="button" @click="drop(t.id)"
                    class="shrink-0 rounded-md p-0.5 text-white/70 transition hover:bg-white/15 hover:text-white"
                    aria-label="بستن پیام">
                <x-icon name="x" class="size-3.5" />
            </button>
        </div>
    </template>
</div>
