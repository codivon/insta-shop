<div class="ip-fade-up">
    {{-- ───────── Sticky header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-slate-50/95 px-4 py-3 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-950/95">
        <div class="flex items-center gap-2.5">
            <span class="relative grid size-10 place-items-center rounded-2xl bg-primary-100 text-primary-700 dark:bg-primary-950 dark:text-primary-300">
                <x-icon name="bell" class="size-5" />
                @if ($unreadCount > 0)
                    <span class="absolute -top-1 -end-1 grid min-w-[18px] place-items-center rounded-full bg-rose-500 px-1 text-[10px] font-black text-white ring-2 ring-white dark:ring-slate-950">
                        {{ \App\Support\Fmt::fa($unreadCount) }}
                    </span>
                @endif
            </span>
            <div class="min-w-0 flex-1">
                <div class="text-sm font-extrabold leading-5">نوتیفیکیشن‌ها</div>
                <div class="text-[11px] text-slate-400">اعلان‌های فروشگاه شما — سفارش‌ها، کیف پول و محصولات</div>
            </div>
            @if ($hasItems)
                <button type="button" wire:click="markAllRead"
                        class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-[10px] font-bold text-slate-500 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                    خواندن همه
                </button>
            @endif
        </div>
    </div>

    <div class="px-4 pt-4">
        {{-- ── Web Push device card ── --}}
        <div class="rounded-2xl border border-primary-200 bg-gradient-to-br from-primary-50 to-white p-4 shadow-sm dark:border-primary-900/60 dark:from-primary-950/40 dark:to-slate-900">
            <div class="flex items-start gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-600/10 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                    <x-icon name="smartphone" class="size-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-extrabold">نوتیفیکیشن روی گوشی / سیستم</p>
                    <p class="mt-0.5 text-[10.5px] leading-5 text-slate-500 dark:text-slate-400">
                        حتی وقتی مرورگر بسته است، اعلان سفارش جدید، پرداخت و واریز کیف پول را روی گوشی یا دسکتاپ دریافت کنید.
                    </p>
                </div>
            </div>
            <div class="mt-3">
                @if ($pushState === 'subscribed')
                    <span class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-2 text-[11px] font-extrabold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
                        <x-icon name="circle-check" class="size-4" />
                        نوتیفیکیشن دستگاه فعال است ✓
                    </span>
                @elseif ($pushState === 'unsupported')
                    <span class="inline-flex items-center gap-1.5 rounded-xl bg-slate-100 px-3 py-2 text-[11px] font-extrabold text-slate-500 dark:bg-slate-800">
                        مرورگر شما از نوتیفیکیشن پشتیبانی نمی‌کند
                    </span>
                @elseif ($pushState === 'denied')
                    <p class="text-[10.5px] leading-5 text-amber-600 dark:text-amber-400">
                        دسترسی نوتیفیکیشن در مرورگر مسدود شده — از تنظیمات مرورگر برای این سایت اجازه دهید.
                    </p>
                @else
                    <button type="button" x-data @click="window.__ipEnablePush && window.__ipEnablePush()"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-primary-600 px-4 py-2.5 text-[11px] font-extrabold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700">
                        <x-icon name="bell" class="size-4" />
                        فعال‌سازی نوتیفیکیشن دستگاه
                    </button>
                @endif
            </div>
        </div>

        {{-- ── filter chips + feed — data lives in the #[Lazy] child
             NotificationsList (فیلتر، فهرست، صفحه‌بندی، اکشن‌های ردیف) ── --}}
        <livewire:seller.notifications.notifications-list :seller-id="$sellerId" wire:key="notifications-list" />
    </div>
</div>
