<div class="ip-fade-up"
     x-data="{ bulkBusy: false }">
    {{-- ───────── Sticky page header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/90">
        <div class="flex items-center justify-between px-4 py-3">
            <div class="flex items-center gap-2.5">
                <a href="{{ route('seller.shop.edit') }}" wire:navigate
                   class="grid size-10 place-items-center rounded-2xl border border-slate-200 bg-white text-slate-500 transition hover:border-violet-300 hover:text-violet-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"
                   aria-label="بازگشت به ویرایش فروشگاه">
                    <x-icon name="arrow-right" class="size-5" />
                </a>
                <div>
                    <div class="text-sm font-extrabold leading-5">محصولات مستثنی اقساطی</div>
                    <div class="text-[11px] text-slate-400">محصولاتی که نمی‌خواهید اقساطی فروخته شوند</div>
                </div>
            </div>
            <x-seller-notif-bell class="ms-auto" />
            <x-theme-toggle class="size-10 text-slate-500" />
        </div>
    </div>

    @unless ($hasBnplEnabled)
        {{-- ── روش اقساطی فعال نیست — راهنما ── --}}
        <div class="px-4 pt-6">
            <div class="rounded-3xl border border-dashed border-violet-300 bg-violet-50/50 p-8 text-center dark:border-violet-800 dark:bg-violet-950/20">
                <span class="mx-auto grid size-16 place-items-center rounded-2xl bg-violet-100 text-violet-400 dark:bg-violet-950/60 dark:text-violet-500">
                    <x-icon name="calendar-clock" class="size-8" />
                </span>
                <p class="mt-4 text-sm font-extrabold">پرداخت اقساطی هنوز فعال نیست</p>
                <p class="mt-1.5 text-[11px] leading-6 text-slate-500 dark:text-slate-400">
                    این بخش وقتی معنا دارد که حداقل یکی از درگاه‌های پرداخت اقساطی
                    (دیجی‌پی، اسنپ‌پی، ترب‌پی) را از «ویرایش فروشگاه» فعال کرده باشید.
                    بعد از فعال‌سازی، از همین‌جا محصولات مستثنی را انتخاب می‌کنید.
                </p>
                <a href="{{ route('seller.shop.edit') }}" wire:navigate
                   class="mx-auto mt-5 flex w-full max-w-56 items-center justify-center gap-1.5 rounded-2xl bg-violet-600 py-3 text-xs font-extrabold text-white shadow-lg shadow-violet-600/30 transition hover:bg-violet-700 active:scale-95">
                    <x-icon name="store" class="size-4" />
                    فعال‌سازی پرداخت اقساطی
                </a>
            </div>
        </div>
    @else
        <div class="px-4 pt-4">
            {{-- ───────── توضیح + درگاه‌های فعال ───────── --}}
            <div class="rounded-2xl border border-violet-200 bg-gradient-to-l from-violet-50/80 to-fuchsia-50/50 p-4 shadow-sm dark:border-violet-900 dark:from-violet-950/30 dark:to-fuchsia-950/20">
                <div class="flex items-center gap-2">
                    <span class="grid size-8 place-items-center rounded-xl bg-violet-100 text-violet-600 dark:bg-violet-950/60 dark:text-violet-300">
                        <x-icon name="shield-off" class="size-4" />
                    </span>
                    <h3 class="text-xs font-extrabold">استثنا کردن محصولات از خرید اقساطی</h3>
                </div>
                <p class="mt-2 text-[10.5px] font-semibold leading-5 text-violet-700/90 dark:text-violet-300/90">
                    هر محصولی که این‌جا مستثنی کنید در پرداخت اقساطی شرکت نمی‌کند: بج «امکان خرید اقساطی» از صفحهٔ آن محصول حذف می‌شود و اگر مشتری روش اقساطی را انتخاب کند، همین محصول در مودال اعلام و از سبد جدا می‌شود. بقیهٔ محصولات شما عادی و اقساطی فروخته می‌شوند.
                </p>
                <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                    <span class="text-[9.5px] font-bold text-violet-500 dark:text-violet-400">روش‌های فعال شما:</span>
                    @forelse ($enabledGateways as $gwKey => $gwLabel)
                        <span class="inline-flex items-center gap-1 rounded-full bg-white px-2 py-0.5 text-[9.5px] font-extrabold text-violet-700 ring-1 ring-violet-200 dark:bg-slate-900 dark:text-violet-300 dark:ring-violet-800" wire:key="igw-{{ $gwKey }}">
                            {{ $gwLabel }}
                        </span>
                    @empty
                        <span class="text-[9.5px] font-bold text-amber-600 dark:text-amber-400">هیچ روشی فعال نیست</span>
                    @endforelse
                </div>
            </div>

            {{-- stats + filters + product rows — ناحیهٔ داده، فرزند #[Lazy]
                 جدای صفحه: پوستهٔ صفحه (هدر، راهنما، کارت معرفی) لحظه‌ای
                 رندر می‌شود و فقط این بخش با اسکلت هم‌اندازهٔ خودش بعد از
                 لود می‌آید --}}
        </div>

        <livewire:seller.installment-list :shop-id="$shopId" wire:key="installment-list" />
    @endunless
</div>
