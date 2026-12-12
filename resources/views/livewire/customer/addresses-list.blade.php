{{-- فهرست آدرس‌های مشتری — رندر فرزند #[Lazy] یعنی
     App\Livewire\Customer\AddressesList پس از لود صفحه؛ پوستهٔ صفحه (هدر،
     کارت معرفی + دکمهٔ «آدرس جدید»، مودال ساخت/ویرایش با فرم کامل استان/شهر،
     تأیید حذف، توست) لحظه‌ای رندر می‌شود — client: «موارد ثابت هایی که گفتم
     اول کار باید لود بشه». مارک‌آپ عیناً از صفحهٔ والد منتقل شده است؛ دکمه‌های
     کارت رویداد به والد می‌فرستند (اکشن‌ها و مودال‌ها در والد هستند). --}}
<div>
    @if ($addresses->isEmpty())
        <div class="mt-4 rounded-2xl border border-dashed border-slate-300 p-10 text-center dark:border-slate-700">
            <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-slate-100 dark:bg-slate-800">
                <x-icon name="map-pin" class="size-7 text-slate-300 dark:text-slate-600" />
            </span>
            <p class="mt-3 text-xs font-extrabold">هنوز آدرسی ثبت نکرده‌اید</p>
            <p class="mt-1 text-[10px] text-slate-400">با دکمه «آدرس جدید» اولین نشانی تحویل را بسازید.</p>
        </div>
    @else
        <div class="mt-4 space-y-3">
            @foreach ($addresses as $address)
                <div class="rounded-2xl border p-3.5 shadow-sm transition {{ $address->is_default
                    ? 'border-primary-300 bg-primary-50/40 dark:border-primary-800 dark:bg-primary-950/20'
                    : 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900' }}"
                    wire:key="addr-{{ $address->id }}">

                    <div class="flex items-start gap-2.5">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $address->is_default
                            ? 'bg-primary-100 text-primary-600 dark:bg-primary-950/60 dark:text-primary-400'
                            : 'bg-slate-100 text-slate-400 dark:bg-slate-800' }}">
                            <x-icon name="{{ $address->title === 'محل کار' ? 'store' : 'home' }}" class="size-4.5" />
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="truncate text-xs font-extrabold">{{ $address->title ?: 'بدون عنوان' }}</span>
                                @if ($address->is_default)
                                    <span class="rounded-full bg-primary-100 px-2 py-0.5 text-[9px] font-extrabold text-primary-700 dark:bg-primary-950/60 dark:text-primary-300">پیش‌فرض</span>
                                @endif
                            </div>

                            <p class="mt-1 text-[11px] font-bold leading-5 text-slate-600 dark:text-slate-300">{{ $address->fullLabel() }}</p>

                            <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[9.5px] text-slate-400">
                                @if ($address->recipient_name)
                                    <span class="flex items-center gap-1"><x-icon name="user" class="size-3" /> {{ $address->recipient_name }}</span>
                                @endif
                                @if ($address->phone)
                                    <span class="flex items-center gap-1" dir="ltr"><x-icon name="phone" class="size-3" /> {{ \App\Support\Fmt::toFa($address->phone) }}</span>
                                @endif
                                @if ($address->postal_code)
                                    <span class="flex items-center gap-1" dir="ltr"><x-icon name="file-text" class="size-3" /> {{ \App\Support\Fmt::toFa($address->postal_code) }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- actions — رویداد به والد؛ اکشن‌ها و مودال‌ها در والد هستند --}}
                    <div class="mt-3 flex items-center gap-2 border-t border-slate-100 pt-2.5 dark:border-slate-800">
                        @if (! $address->is_default)
                            <button type="button" wire:click="setDefault({{ $address->id }})"
                                    class="flex items-center gap-1 rounded-xl bg-slate-100 px-3 py-2 text-[10px] font-extrabold text-slate-600 transition hover:bg-primary-100 hover:text-primary-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-primary-950/60 dark:hover:text-primary-300">
                                <x-icon name="check" class="size-3.5" />
                                پیش‌فرض کن
                            </button>
                        @endif
                        <button type="button" wire:click="requestEdit({{ $address->id }})"
                                class="flex items-center gap-1 rounded-xl bg-slate-100 px-3 py-2 text-[10px] font-extrabold text-slate-600 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                            <x-icon name="edit" class="size-3.5" />
                            ویرایش
                        </button>
                        <button type="button" wire:click="requestDelete({{ $address->id }})"
                                class="mr-auto flex items-center gap-1 rounded-xl bg-rose-50 px-3 py-2 text-[10px] font-extrabold text-rose-600 transition hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-400 dark:hover:bg-rose-950/70">
                            <x-icon name="trash" class="size-3.5" />
                            حذف
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
