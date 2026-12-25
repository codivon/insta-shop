<div class="ip-lazy-single-root">
    {{-- v0.55.0 multi-root fix — Livewire فقط ریشهٔ اول را track می‌کند؛ در جزایر
         #[Lazy] روی resume، siblingهای سطح‌بالا دور ریخته می‌شدند (داده‌های بعد از
         کارت اول ناپدید می‌شدند). کل ویو در یک ریشهٔ واحد پیچیده شد. --}}
{{-- فهرست روش‌های ارسال — رندر فرزند #[Lazy] یعنی App\Livewire\Seller\ShippingList
     پس از لود صفحه؛ پوستهٔ صفحه (هدر، دکمهٔ «جدید» و کل مودال فرم با همهٔ فلد‌ها)
     لحظه‌ای رندر می‌شود — client: «هدر، عنوان ها، متن ها، دکمه ها، فلد ها جزو
     موارد ثابت هستند». مارک‌آپ ردیف‌ها عیناً از صفحهٔ والد منتقل شده؛ تنها
     تغییر لازم: «ویرایش» حالا رویداد ip-shipping-edit را به والد می‌فرستد
     (فرم مودال روی والد است). --}}
@if ($carriers->isEmpty())
    {{-- ⚠️ گاردِ ریشه (توضیح کامل در partials/home-stats-skeleton): تگ ریشه نباید
         بلافاصله بعد از دایرکتیو بنشیند؛ کامنتِ بین دایرکتیو و تگ ریشه لازم است
         تا اتریبیوت‌های فرزند Lazy (wire:id/wire:snapshot) روی تگ درست بنشینند. --}}
    <div class="mt-4 rounded-2xl border border-dashed border-slate-300 p-10 text-center dark:border-slate-700">
        <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-slate-100 dark:bg-slate-800">
            <x-icon name="truck" class="size-7 text-slate-300 dark:text-slate-600" />
        </span>
        <p class="mt-3 text-xs font-extrabold">هنوز روش ارسالی ثبت نکرده‌اید</p>
        <p class="mt-1 text-[10px] text-slate-400">با دکمه «جدید» اولین روش ارسال فروشگاه را بسازید.</p>
    </div>
@else
    {{-- گارد ریشه — شاخهٔ @else؛ توضیح در شاخهٔ @if همین فایل. --}}
    <div class="mt-4 space-y-3">
        @foreach ($carriers as $carrier)
            <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900" wire:key="carrier-{{ $carrier->id }}">
                <div class="flex items-start gap-3">
                    {{-- thumb --}}
                    <span class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-xl bg-slate-100 dark:bg-slate-800">
                        @if ($carrier->image_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($carrier->image_path) }}" alt="{{ $carrier->title }}" class="size-full object-cover">
                        @else
                            <x-icon name="truck" class="size-5 text-slate-400" />
                        @endif
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <div class="truncate text-xs font-extrabold">{{ $carrier->title }}</div>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[8.5px] font-black {{ $carrier->is_active
                                ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                                {{ $carrier->is_active ? 'فعال' : 'غیرفعال' }}
                            </span>
                        </div>

                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[9.5px] font-bold text-slate-500 dark:text-slate-400">
                            <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 dark:bg-slate-800">
                                <x-icon name="map-pin" class="size-2.5" />
                                {{ $carrier->coverageLabel() }}
                            </span>
                            @if ($carrier->waiting_time)
                                <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 dark:bg-slate-800">
                                    <x-icon name="clock" class="size-2.5" />
                                    {{ $carrier->waiting_time }}
                                </span>
                            @endif
                            <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 dark:bg-slate-800">
                                <x-icon name="calendar" class="size-2.5" />
                                {{ $carrier->deliveryRangeLabel() }}
                            </span>
                            @if ($carrier->delivery_time_type === \App\Models\Carrier::TIME_USER_SELECT)
                                <span class="inline-flex items-center gap-1 rounded-full bg-violet-50 px-2 py-0.5 text-violet-600 dark:bg-violet-950/40 dark:text-violet-300">
                                    <x-icon name="clock" class="size-2.5" />
                                    {{ $carrier->userSelectLabel() }}
                                </span>
                            @endif
                            @if ($carrier->carriage_forward)
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300">پس کرایه</span>
                            @elseif ($carrier->tariffs->isNotEmpty())
                                <span class="inline-flex items-center gap-1 rounded-full bg-primary-50 px-2 py-0.5 text-primary-600 dark:bg-primary-950/40 dark:text-primary-300">
                                    <x-icon name="coins" class="size-2.5" />
                                    {{ $carrier->tariffSummaryLabel() }}
                                </span>
                            @elseif ($carrier->base_price > 0)
                                <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                    <x-icon name="coins" class="size-2.5" />
                                    قیمت پایه {{ \App\Support\Fmt::money($carrier->base_price) }} (بدون تعرفه)
                                </span>
                            @endif
                            @if (! $carrier->carriage_forward && $carrier->tariffs->isEmpty())
                                <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2 py-0.5 text-rose-600 dark:bg-rose-950/40 dark:text-rose-400">
                                    <x-icon name="alert" class="size-2.5" />
                                    بدون تعرفه کار نمی‌کنه
                                </span>
                            @endif
                            @if ($carrier->free_shipping_price > 0 || $carrier->free_shipping_weight > 0)
                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400">ارسال رایگان شرطی</span>
                            @endif
                        </div>
                    </div>

                    {{-- actions --}}
                    <div class="flex shrink-0 items-center gap-1">
                        <button type="button" wire:click="toggleCarrier({{ $carrier->id }})"
                                class="grid size-9 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-primary-600 dark:hover:bg-slate-800"
                                aria-label="{{ $carrier->is_active ? 'غیرفعال کردن' : 'فعال کردن' }}">
                            <x-icon name="{{ $carrier->is_active ? 'eye' : 'eye-off' }}" class="size-4" />
                        </button>
                        <button type="button" wire:click="edit({{ $carrier->id }})"
                                class="grid size-9 place-items-center rounded-xl text-slate-400 transition hover:bg-primary-50 hover:text-primary-600 dark:hover:bg-primary-950/40"
                                aria-label="ویرایش">
                            <x-icon name="edit" class="size-4" />
                        </button>
                        <button type="button" wire:click="deleteCarrier({{ $carrier->id }})" wire:confirm="این روش ارسال حذف شود؟"
                                class="grid size-9 place-items-center rounded-xl text-slate-400 transition hover:bg-rose-50 hover:text-rose-500 dark:hover:bg-rose-950/40"
                                aria-label="حذف">
                            <x-icon name="trash" class="size-4" />
                        </button>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
</div>
