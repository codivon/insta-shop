<div class="ip-lazy-single-root">
    {{-- v0.55.0 multi-root fix — Livewire فقط ریشهٔ اول را track می‌کند؛ در جزایر
         #[Lazy] روی resume، siblingهای سطح‌بالا دور ریخته می‌شدند (داده‌های بعد از
         کارت اول ناپدید می‌شدند). کل ویو در یک ریشهٔ واحد پیچیده شد. --}}
{{-- فهرست نوتیفیکیشن‌های فروشنده — رندر فرزند #[Lazy] یعنی
     App\Livewire\Seller\Notifications\NotificationsList پس از لود صفحه؛
     پوستهٔ صفحه (هدر + نشان نخوانده + «خواندن همه» + کارت فعال‌سازی پوش)
     لحظه‌ای رندر می‌شود — client: «هدر، عنوان ها، متن ها، دکمه ها، فلد ها
     جزو موارد ثابت هستند». مارک‌آپ عیناً از صفحهٔ والد منتقل شده است. --}}

{{-- ── filter chips ── --}}
<div class="mt-4 flex gap-2">
    @foreach ([['all', 'همه'], ['unread', 'خوانده‌نشده']] as [$value, $label])
        <button type="button" wire:click="$set('filter', '{{ $value }}')"
                class="rounded-full px-4 py-2 text-[11px] font-bold transition {{ $filter === $value
                        ? 'bg-primary-600 text-white shadow-md shadow-primary-600/25'
                        : 'border border-slate-200 bg-white text-slate-500 hover:border-primary-300 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400' }}">
            {{ $label }}
        </button>
    @endforeach
    @if ($filter === 'all' && $items->isNotEmpty())
        <button type="button" wire:click="clearRead" wire:confirm="همه اعلان‌های خوانده‌شده حذف شوند؟"
                class="ms-auto rounded-full px-3 py-2 text-[10px] font-bold text-rose-500 transition hover:bg-rose-50 dark:hover:bg-rose-950/40">
            پاک‌سازی خوانده‌شده‌ها
        </button>
    @endif
</div>

{{-- ── list ── --}}
<div class="mt-3 space-y-2 pb-6">
    @forelse ($items as $item)
        <div class="flex gap-3 rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm transition hover:border-primary-200 dark:border-slate-800 dark:bg-slate-900 {{ $item->is_read ? '' : 'border-primary-300 bg-primary-50/30 dark:border-primary-800/60 dark:bg-primary-950/20' }}"
             wire:key="seller-notif-{{ $item->id }}">
            <span class="mt-0.5 grid size-9 shrink-0 place-items-center rounded-xl bg-primary-600/10 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                <x-icon name="{{ $item->icon }}" class="size-4.5" />
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-extrabold leading-5">
                    {{ $item->title }}
                    @unless ($item->is_read)
                        <span class="ms-1 inline-block size-1.5 rounded-full bg-primary-500 align-middle"></span>
                    @endunless
                </p>
                @if ($item->body !== '')
                    <p class="mt-0.5 text-[11px] leading-5 text-slate-500 dark:text-slate-400">{{ $item->body }}</p>
                @endif
                <div class="mt-1.5 flex items-center gap-3">
                    <span class="text-[10px] text-slate-400">{{ \App\Support\JDate::ago($item->created_at) }}</span>
                    @if ($item->link)
                        {{-- open() marks read first, then navigates (client v0.17.15:
                             the old wire:navigate + wire:click anchor raced — the
                             navigation cancelled markRead so items stayed unread) --}}
                        <button type="button" wire:click="openNotification({{ $item->id }})"
                                class="text-[10px] font-bold text-primary-600 hover:underline dark:text-primary-400">مشاهده</button>
                    @endif
                    @unless ($item->is_read)
                        <button type="button" wire:click="markRead({{ $item->id }})"
                                class="text-[10px] font-bold text-slate-400 hover:text-slate-600 dark:hover:text-slate-300">خواندم</button>
                    @endunless
                </div>
            </div>
        </div>
    @empty
        <div class="rounded-2xl border border-dashed border-slate-300 p-10 text-center dark:border-slate-700">
            <span class="mx-auto grid size-16 place-items-center rounded-full bg-slate-100 dark:bg-slate-800">
                <x-icon name="inbox" class="size-8 text-slate-300 dark:text-slate-600" />
            </span>
            <p class="mt-4 text-sm font-extrabold">{{ $filter === 'unread' ? 'اعلان خوانده‌نشده‌ای ندارید' : 'هنوز اعلانی ندارید' }}</p>
            <p class="mt-1 text-[11px] text-slate-400">اعلان‌های سفارش، پرداخت و کیف پول اینجا نمایش داده می‌شوند.</p>
        </div>
    @endforelse

    @if ($items->hasPages())
        <div class="pt-1">
            {{ $items->links() }}
        </div>
    @endif
</div>
</div>
