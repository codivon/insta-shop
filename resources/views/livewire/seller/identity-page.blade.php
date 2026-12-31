<div class="ip-fade-up">
    {{-- ───────── Sticky page header ───────── --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 backdrop-blur-lg dark:border-slate-800 dark:bg-slate-900/90">
        <div class="flex items-center justify-between px-4 py-3">
            <div class="flex items-center gap-2.5">
                <span class="grid size-10 place-items-center rounded-2xl bg-gradient-to-br from-teal-500 to-emerald-700 text-white shadow-lg shadow-teal-600/30">
                    <x-icon name="shield-check" class="size-5" />
                </span>
                <div>
                    <div class="text-sm font-extrabold leading-5">اطلاعات شخصی</div>
                    <div class="text-[11px] text-slate-400">احراز هویت فروشنده</div>
                </div>
            </div>
            <x-seller-notif-bell class="ms-auto" />
            <x-theme-toggle class="size-10 text-slate-500" />
        </div>
    </div>

    <div class="px-4 pt-4 pb-8">

        {{-- ───────── status banner ───────── --}}
        @php $readOnly = ! $verification->isEditable(); @endphp
        <div class="rounded-2xl border p-4 @switch($verification->status)
                @case('pending') border-amber-200 bg-amber-50/80 dark:border-amber-900 dark:bg-amber-950/30 @break
                @case('approved') border-emerald-200 bg-emerald-50/80 dark:border-emerald-900 dark:bg-emerald-950/30 @break
                @case('rejected') border-rose-200 bg-rose-50/80 dark:border-rose-900 dark:bg-rose-950/30 @break
                @default border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900
            @endswitch">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="grid size-9 place-items-center rounded-xl @switch($verification->status)
                            @case('pending') bg-amber-100 text-amber-600 dark:bg-amber-950/60 dark:text-amber-300 @break
                            @case('approved') bg-emerald-100 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-300 @break
                            @case('rejected') bg-rose-100 text-rose-600 dark:bg-rose-950/60 dark:text-rose-300 @break
                            @default bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-300
                        @endswitch">
                        <x-icon name="{{ $verification->status === 'approved' ? 'shield-check' : ($verification->status === 'rejected' ? 'circle-x' : 'clock') }}" class="size-4.5" />
                    </span>
                    <div>
                        <div class="text-xs font-extrabold">{{ $verification->statusLabel() }}</div>
                        <div class="mt-0.5 text-[10px] leading-4 text-slate-500 dark:text-slate-400">
                            @if ($verification->status === 'pending')
                                مدارک شما ارسال شده و در نوبت بررسی مدیر سایت است.
                            @elseif ($verification->status === 'approved')
                                هویت شما تأیید شده — نشان «فروشندهٔ تأییدشده» روی فروشگاه شما نمایش داده می‌شود.
                            @elseif ($verification->status === 'rejected')
                                مدارک شما رد شد — پس از اصلاح، دوباره ثبت کنید.
                            @else
                                اطلاعاتی که مدیر سایت تعیین کرده را تکمیل و برای بررسی ثبت کنید.
                            @endif
                        </div>
                    </div>
                </div>
                <span class="shrink-0 rounded-full px-2.5 py-1 text-[9px] font-black {{ $verification->statusClasses() }}">{{ $verification->statusLabel() }}</span>
            </div>

            @if ($verification->status === 'rejected' && $verification->admin_note)
                <div class="mt-3 flex items-start gap-2 rounded-xl border border-rose-200 bg-white/80 px-3 py-2.5 text-[10px] font-semibold leading-5 text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300">
                    <x-icon name="alert" class="mt-0.5 size-3.5 shrink-0" />
                    <span><b>دلیل رد:</b> {{ $verification->admin_note }}</span>
                </div>
            @endif

            @if ($missing !== [] && ! $readOnly)
                <div class="mt-3 flex items-start gap-2 rounded-xl border border-dashed border-amber-300 bg-amber-50/70 px-3 py-2.5 text-[10px] font-semibold leading-5 text-amber-700 dark:border-amber-800 dark:bg-amber-950/20 dark:text-amber-300">
                    <x-icon name="info" class="mt-0.5 size-3.5 shrink-0" />
                    <span>موارد اجباریِ باقی‌مانده: <b>{{ implode('، ', $missing) }}</b></span>
                </div>
            @endif
        </div>

        {{-- ───────── personal info form ───────── --}}
        <form wire:submit="save" class="mt-4 space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-xs font-extrabold">اطلاعات شخصی</h3>

                <div class="mt-3 grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            نام @if ($personalRequired['first_name'])<span class="text-rose-500">*</span>@endif
                        </label>
                        <input type="text" wire:model.blur="firstName" {{ $readOnly ? 'disabled' : '' }}
                               placeholder="مثلاً علی"
                               class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-xs font-bold outline-none transition focus:border-teal-400 disabled:cursor-not-allowed disabled:opacity-70 dark:border-slate-700 dark:bg-slate-800">
                        @error('firstName') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            نام خانوادگی @if ($personalRequired['last_name'])<span class="text-rose-500">*</span>@endif
                        </label>
                        <input type="text" wire:model.blur="lastName" {{ $readOnly ? 'disabled' : '' }}
                               placeholder="مثلاً محمدی"
                               class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-xs font-bold outline-none transition focus:border-teal-400 disabled:cursor-not-allowed disabled:opacity-70 dark:border-slate-700 dark:bg-slate-800">
                        @error('lastName') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            کد ملی @if ($personalRequired['national_code'])<span class="text-rose-500">*</span>@endif
                        </label>
                        <input type="text" inputmode="numeric" dir="ltr" wire:model.blur="nationalCode" {{ $readOnly ? 'disabled' : '' }}
                               placeholder="0012345678"
                               class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-left text-xs font-bold tracking-wider outline-none transition focus:border-teal-400 disabled:cursor-not-allowed disabled:opacity-70 dark:border-slate-700 dark:bg-slate-800">
                        <p class="mt-1 text-[9px] leading-4 text-slate-400">۱۰ رقم، بدون خط تیره — صحت آن خودکار کنترل می‌شود.</p>
                        @error('nationalCode') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            تاریخ تولد @if ($personalRequired['birth_date'])<span class="text-rose-500">*</span>@endif
                        </label>
                        <div class="grid grid-cols-3 gap-2">
                            <select wire:model="birthYear" {{ $readOnly ? 'disabled' : '' }}
                                    class="rounded-xl border border-slate-300 bg-slate-50 px-2 py-2.5 text-[11px] font-bold outline-none disabled:opacity-70 dark:border-slate-700 dark:bg-slate-800">
                                <option value="">سال</option>
                                @foreach ($birthYears as $y => $label)
                                    <option value="{{ $y }}">{{ \App\Support\Fmt::toFa($label) }}</option>
                                @endforeach
                            </select>
                            <select wire:model="birthMonth" {{ $readOnly ? 'disabled' : '' }}
                                    class="rounded-xl border border-slate-300 bg-slate-50 px-2 py-2.5 text-[11px] font-bold outline-none disabled:opacity-70 dark:border-slate-700 dark:bg-slate-800">
                                <option value="">ماه</option>
                                @foreach (\App\Support\JDate::monthNames() as $m => $name)
                                    <option value="{{ $m }}">{{ $name }}</option>
                                @endforeach
                            </select>
                            <select wire:model="birthDay" {{ $readOnly ? 'disabled' : '' }}
                                    class="rounded-xl border border-slate-300 bg-slate-50 px-2 py-2.5 text-[11px] font-bold outline-none disabled:opacity-70 dark:border-slate-700 dark:bg-slate-800">
                                <option value="">روز</option>
                                @for ($d = 1; $d <= 31; $d++)
                                    <option value="{{ $d }}">{{ \App\Support\Fmt::toFa($d) }}</option>
                                @endfor
                            </select>
                        </div>
                        @error('birthDay') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- ───────── documents & licenses (admin-defined) ───────── --}}
            @if ($documentFields !== [])
                <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                    <h3 class="text-xs font-extrabold">مدارک و مجوزها</h3>
                    <p class="mt-1 text-[10px] leading-5 text-slate-400">مدارکی که مدیر سایت از شما می‌خواهد — هر مورد را وارد یا آپلود کنید.</p>

                    <div class="mt-3 space-y-4">
                        @foreach ($documentFields as $field)
                            <div wire:key="docfield-{{ $field['id'] }}">
                                <label class="mb-1 block text-[11px] font-bold text-slate-600 dark:text-slate-300">
                                    {{ $field['label'] }}
                                    @if ($field['required'])<span class="text-rose-500">*</span>@endif
                                    @if (! $field['required'])<span class="text-[9px] font-semibold text-slate-400">(اختیاری)</span>@endif
                                </label>

                                @if ($field['type'] === 'image')
                                    {{-- آپلود مدرک — فایل روی دیسک خصوصی ذخیره می‌شود --}}
                                    @php
                                        $existing = \App\Support\SellerIdentity::answerFor($verification, $field['id']);
                                    @endphp
                                    @if ($existing && $existing->file_path)
                                        <div class="mb-2 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3 py-2 dark:border-emerald-900 dark:bg-emerald-950/30">
                                            <x-icon name="check-circle-2" class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                            <img src="{{ route('seller.profile.identity.file', ['file' => $existing->id]) }}"
                                                 alt="{{ $field['label'] }}"
                                                 class="h-14 w-20 rounded-lg border border-emerald-200 bg-white object-cover dark:border-emerald-900">
                                            <span class="text-[10px] font-bold text-emerald-700 dark:text-emerald-300">فایل ثبت شده — با آپلود فایل جدید، جایگزین می‌شود</span>
                                        </div>
                                    @endif
                                    @if (! $readOnly)
                                        <input type="file" accept="image/png,image/jpeg,image/webp,application/pdf" wire:model="docFiles.{{ $field['id'] }}"
                                               class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3 py-2.5 text-[11px] font-bold text-slate-500 file:me-3 file:rounded-lg file:border-0 file:bg-primary-600 file:px-3 file:py-1.5 file:text-[10px] file:font-extrabold file:text-white dark:border-slate-700 dark:bg-slate-800">
                                        @error('docFiles.'.$field['id']) <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                                        <p class="mt-1 text-[9px] leading-4 text-slate-400">تصویر (JPG/PNG/WebP) یا PDF — حداکثر ۴ مگابایت</p>
                                    @endif
                                @else
                                    <input type="text" {{ $field['type'] === 'number' ? 'inputmode=numeric dir=ltr' : '' }} wire:model.blur="docValues.{{ $field['id'] }}" {{ $readOnly ? 'disabled' : '' }}
                                           placeholder="{{ $field['type'] === 'number' ? 'فقط عدد' : 'پاسخ خود را وارد کنید' }}"
                                           class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-xs font-bold outline-none transition focus:border-teal-400 disabled:cursor-not-allowed disabled:opacity-70 {{ $field['type'] === 'number' ? 'text-left tracking-wider' : '' }} dark:border-slate-700 dark:bg-slate-800">
                                    @error('docValues.'.$field['id']) <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- ───────── actions ───────── --}}
            @if (! $readOnly)
                <div class="flex flex-col gap-2">
                    <button type="submit" wire:loading.attr="disabled" wire:target="save"
                            class="flex w-full items-center justify-center gap-2 rounded-2xl border border-slate-300 bg-white py-3 text-xs font-extrabold text-slate-600 shadow-sm transition hover:bg-slate-50 active:scale-[.98] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                        ذخیره
                    </button>
                    <button type="button" wire:click="submit" wire:loading.attr="disabled" wire:target="submit"
                            class="flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-teal-600 to-emerald-600 py-3.5 text-xs font-extrabold text-white shadow-lg shadow-teal-600/25 transition hover:brightness-105 active:scale-[.98]">
                        <span wire:loading wire:target="submit" class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                        <span wire:loading.remove wire:target="submit">ثبت برای بررسی</span>
                        <span wire:loading wire:target="submit">در حال ارسال...</span>
                    </button>
                    <p class="text-center text-[9px] leading-4 text-slate-400">
                        با ثبت، اطلاعاتتان برای مدیر سایت ارسال می‌شود؛ نتیجه با اعلان به شما اطلاع داده می‌شود.
                    </p>
                </div>
            @else
                <div class="flex items-start gap-2 rounded-2xl border border-dashed border-slate-300 bg-slate-50/70 px-4 py-3 text-[10px] font-semibold leading-5 text-slate-500 dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-400">
                    <x-icon name="info" class="mt-0.5 size-4 shrink-0 text-primary-500" />
                    <span>
                        @if ($verification->status === 'pending')
                            مدارک شما در نوبت بررسی است و فعلاً قابل ویرایش نیست. اگر نیازی به اصلاح دارد، با پشتیبانی تماس بگیرید.
                        @else
                            مدارک شما تأیید شده است. برای تغییر اطلاعات با پشتیبانی تماس بگیرید.
                        @endif
                    </span>
                </div>
            @endif
        </form>
    </div>
</div>
