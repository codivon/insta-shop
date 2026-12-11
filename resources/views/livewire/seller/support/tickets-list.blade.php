{{-- فهرست تیکت‌های پشتیبانی فروشنده — رندر فرزند #[Lazy] یعنی
     App\Livewire\Seller\Support\TicketsList پس از لود صفحه؛ پوستهٔ صفحه
     (هدر، دکمهٔ «تیکت جدید»، مودال تیکت جدید با همهٔ فلد‌ها) لحظه‌ای رندر
     می‌شود — client: «هدر، عنوان ها، متن ها، دکمه ها، فلد ها جزو موارد
     ثابت هستند». مارک‌آپ عیناً از صفحهٔ والد منتقل شده است. --}}
<div class="mt-4 space-y-2 transition" wire:loading.class="opacity-50 pointer-events-none" wire:target="loadMore">
    @forelse ($tickets as $ticket)
        <a href="{{ route('seller.support.show', $ticket) }}" wire:navigate wire:key="ticket-{{ $ticket->id }}"
           class="block rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm transition hover:border-rose-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-rose-800">
            <div class="flex items-start justify-between gap-2.5">
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="truncate text-[11.5px] font-extrabold">{{ $ticket->subject }}</span>
                        <span class="shrink-0 rounded-full px-1.5 py-0.5 text-[8.5px] font-black {{ $ticket->statusClasses() }}">{{ $ticket->statusLabel() }}</span>
                    </div>
                    <div class="mt-1 text-[9.5px] font-semibold text-slate-400">
                        {{ $ticket->categoryLabel() }} · {{ \App\Support\Fmt::fa($ticket->messages_count) }} پیام · آخرین فعالیت: {{ \App\Support\JDate::date($ticket->last_reply_at ?? $ticket->created_at) }}
                    </div>
                </div>
                <x-icon name="chevron-left" class="mt-1 size-3.5 shrink-0 text-slate-300 dark:text-slate-600" />
            </div>
        </a>
    @empty
        <div class="mt-2 flex flex-col items-center gap-3 rounded-2xl border border-dashed border-slate-300 py-12 text-center dark:border-slate-700">
            <span class="grid size-16 place-items-center rounded-2xl bg-rose-50 text-rose-400 dark:bg-rose-950">
                <x-icon name="headset" class="size-8" />
            </span>
            <p class="text-sm font-extrabold">هنوز تیکتی ندارید</p>
            <p class="max-w-[280px] text-xs leading-6 text-slate-400">
                برای هر سؤال یا مشکلی درباره سفارش‌ها، پرداخت یا فروشگاه، دکمه «تیکت جدید» را بزنید.
            </p>
        </div>
    @endforelse

    {{-- lazy-load sentinel --}}
    @if ($hasMore)
        <div
            x-data="{}"
            x-init="new IntersectionObserver((entries) => { if (entries[0].isIntersecting) $wire.call('loadMore') }, { rootMargin: '260px' }).observe($el)"
            class="flex justify-center py-2"
            wire:loading.delay.class="opacity-0" wire:loading.delay.remove.class="opacity-100" wire:target="loadMore"
            aria-hidden="true">
            <span class="inline-block size-6 animate-spin rounded-full border-2 border-rose-500 border-t-transparent"></span>
        </div>
    @endif
</div>
