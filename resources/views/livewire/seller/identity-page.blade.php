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
        <div class="rounded-2xl border p-4 shadow-sm @switch($verification->status)
                @case('pending') border-amber-200 bg-gradient-to-br from-amber-50 to-orange-50/60 dark:border-amber-900 dark:bg-amber-950/30 @break
                @case('approved') border-emerald-200 bg-gradient-to-br from-emerald-50 to-teal-50/60 dark:border-emerald-900 dark:bg-emerald-950/30 @break
                @case('rejected') border-rose-200 bg-gradient-to-br from-rose-50 to-red-50/60 dark:border-rose-900 dark:bg-rose-950/30 @break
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

            {{-- ── نوار پیشرفت موارد اجباری (v0.85.0) ── --}}
            @if ($progress['total'] > 0 && ! $readOnly)
                <div class="mt-3">
                    <div class="flex items-center justify-between text-[9.5px] font-black">
                        <span class="text-slate-500 dark:text-slate-400">تکمیل موارد اجباری</span>
                        <span class="{{ $progress['done'] >= $progress['total'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-600 dark:text-slate-300' }}">
                            {{ \App\Support\Fmt::toFa($progress['done']) }} از {{ \App\Support\Fmt::toFa($progress['total']) }}
                        </span>
                    </div>
                    <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-200/80 dark:bg-slate-800">
                        <div class="h-full rounded-full bg-gradient-to-l from-teal-500 to-emerald-500 transition-all duration-500"
                             style="width: {{ $progress['total'] > 0 ? round(($progress['done'] / $progress['total']) * 100) : 0 }}%"></div>
                    </div>
                </div>
            @endif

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
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="flex items-center gap-2 text-xs font-extrabold">
                    <span class="grid size-7 place-items-center rounded-lg bg-teal-50 text-teal-600 dark:bg-teal-950/50 dark:text-teal-300">
                        <x-icon name="user" class="size-3.5" />
                    </span>
                    اطلاعات شخصی
                </h3>

                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            نام @if ($personalRequired['first_name'])<span class="text-rose-500">*</span>@endif
                        </label>
                        <input type="text" wire:model.blur="firstName" {{ $readOnly ? 'disabled' : '' }}
                               placeholder="مثلاً علی"
                               class="h-11 w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-[13px] font-bold outline-none transition focus:border-teal-400 focus:ring-4 focus:ring-teal-500/10 disabled:cursor-not-allowed disabled:opacity-70 dark:border-slate-700 dark:bg-slate-800">
                        @error('firstName') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            نام خانوادگی @if ($personalRequired['last_name'])<span class="text-rose-500">*</span>@endif
                        </label>
                        <input type="text" wire:model.blur="lastName" {{ $readOnly ? 'disabled' : '' }}
                               placeholder="مثلاً محمدی"
                               class="h-11 w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-[13px] font-bold outline-none transition focus:border-teal-400 focus:ring-4 focus:ring-teal-500/10 disabled:cursor-not-allowed disabled:opacity-70 dark:border-slate-700 dark:bg-slate-800">
                        @error('lastName') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            کد ملی @if ($personalRequired['national_code'])<span class="text-rose-500">*</span>@endif
                        </label>
                        @if ($nationalCodeLocked)
                            {{-- v0.86.0 — قفلِ استعلام شاهکار: کد تأییدشده غیرقابل تغییر؛
                                 «برای تغییرش باید تیکت ارسال کنند» — نمایشِ مدرن و صادق --}}
                            <div class="relative">
                                <input type="text" dir="ltr" value="{{ $verification->national_code }}" disabled
                                       class="h-11 w-full cursor-not-allowed rounded-xl border border-emerald-300 bg-emerald-50/70 text-[13px] font-bold tracking-[0.18em] text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-300 ps-24 pe-11">
                                <x-icon name="lock" class="pointer-events-none absolute start-3.5 top-1/2 size-4 -translate-y-1/2 text-emerald-500" />
                                <span class="absolute end-3 top-1/2 inline-flex -translate-y-1/2 items-center gap-1 rounded-full bg-emerald-100 px-2 py-1 text-[9px] font-black text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300">
                                    <x-icon name="shield-check" class="size-3" />
                                    تأییدشده
                                </span>
                            </div>
                            <div class="mt-2 flex items-start gap-2 rounded-xl border border-emerald-200 bg-emerald-50/80 px-3 py-2.5 dark:border-emerald-900 dark:bg-emerald-950/25">
                                <x-icon name="shield-check" class="mt-0.5 size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <div class="min-w-0 flex-1 text-[10px] font-semibold leading-5 text-emerald-700 dark:text-emerald-300">
                                    کد ملی شما با استعلام شاهکار تأیید شده
                                    @if ($verifiedMobile)
                                        برای شمارهٔ <bdi dir="ltr" class="font-black">{{ $verifiedMobile }}</bdi>
                                    @endif
                                    و دیگر قابل تغییر نیست.
                                    <div class="mt-1.5">
                                        <a href="{{ route('seller.support') }}" wire:navigate
                                           class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-[10px] font-extrabold text-white shadow-sm transition hover:bg-emerald-700 active:scale-95">
                                            <x-icon name="mail" class="size-3" />
                                            برای تغییر کد ملی، تیکت ارسال کنید
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @else
                            <input type="text" inputmode="numeric" dir="ltr" wire:model.blur="nationalCode" {{ $readOnly ? 'disabled' : '' }}
                                   placeholder="0012345678"
                                   class="h-11 w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-[13px] font-bold tracking-[0.18em] outline-none transition focus:border-teal-400 focus:ring-4 focus:ring-teal-500/10 disabled:cursor-not-allowed disabled:opacity-70 dark:border-slate-700 dark:bg-slate-800">
                            <p class="mt-1 text-[9px] leading-4 text-slate-400">۱۰ رقم، بدون خط تیره — صحت آن خودکار کنترل می‌شود؛ ارقام فارسی هم قابل قبول است.@if ($inquiryActive && ! $readOnly) با ذخیره، تطبیق کد ملی و شمارهٔ موبایل شما به‌صورت خودکار استعلام می‌شود؛ پس از تأیید، کد ملی قفل می‌شود.@endif</p>
                            @error('nationalCode') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        @endif
                    </div>

                    {{-- تاریخ تولد — تمام‌عرض تا هر سه انتخابِ سال/ماه/روز جا باز کنند (فیکس v0.85.0) --}}
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            تاریخ تولد @if ($personalRequired['birth_date'])<span class="text-rose-500">*</span>@endif
                            @if (! $personalRequired['birth_date'])<span class="text-[9px] font-semibold text-slate-400">(اختیاری)</span>@endif
                        </label>
                        <div class="grid grid-cols-3 gap-2">
                            <div class="relative">
                                <select wire:model="birthYear" {{ $readOnly ? 'disabled' : '' }}
                                        class="h-11 w-full appearance-none rounded-xl border border-slate-300 bg-slate-50 px-3 text-center text-[13px] font-bold outline-none transition focus:border-teal-400 focus:ring-4 focus:ring-teal-500/10 disabled:cursor-not-allowed disabled:opacity-70 dark:border-slate-700 dark:bg-slate-800">
                                    <option value="">سال</option>
                                    @foreach ($birthYears as $y => $label)
                                        <option value="{{ $y }}">{{ \App\Support\Fmt::toFa($label) }}</option>
                                    @endforeach
                                </select>
                                <x-icon name="chevron-down" class="pointer-events-none absolute start-2.5 top-1/2 size-3.5 -translate-y-1/2 text-slate-400" />
                            </div>
                            <div class="relative">
                                <select wire:model="birthMonth" {{ $readOnly ? 'disabled' : '' }}
                                        class="h-11 w-full appearance-none rounded-xl border border-slate-300 bg-slate-50 px-3 text-center text-[13px] font-bold outline-none transition focus:border-teal-400 focus:ring-4 focus:ring-teal-500/10 disabled:cursor-not-allowed disabled:opacity-70 dark:border-slate-700 dark:bg-slate-800">
                                    <option value="">ماه</option>
                                    @foreach (\App\Support\JDate::monthNames() as $m => $name)
                                        <option value="{{ $m }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                                <x-icon name="chevron-down" class="pointer-events-none absolute start-2.5 top-1/2 size-3.5 -translate-y-1/2 text-slate-400" />
                            </div>
                            <div class="relative">
                                <select wire:model="birthDay" {{ $readOnly ? 'disabled' : '' }}
                                        class="h-11 w-full appearance-none rounded-xl border border-slate-300 bg-slate-50 px-3 text-center text-[13px] font-bold outline-none transition focus:border-teal-400 focus:ring-4 focus:ring-teal-500/10 disabled:cursor-not-allowed disabled:opacity-70 dark:border-slate-700 dark:bg-slate-800">
                                    <option value="">روز</option>
                                    @for ($d = 1; $d <= 31; $d++)
                                        <option value="{{ $d }}">{{ \App\Support\Fmt::toFa($d) }}</option>
                                    @endfor
                                </select>
                                <x-icon name="chevron-down" class="pointer-events-none absolute start-2.5 top-1/2 size-3.5 -translate-y-1/2 text-slate-400" />
                            </div>
                        </div>
                        <p class="mt-1 text-[9px] leading-4 text-slate-400">سال، ماه و روز را جدا انتخاب کنید — روزهای ناموجود در ماه خودکار رد می‌شود.</p>
                        @error('birthDay') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- ───────── documents & licenses (admin-defined) ───────── --}}
            @if ($documentFields !== [])
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <h3 class="flex items-center gap-2 text-xs font-extrabold">
                        <span class="grid size-7 place-items-center rounded-lg bg-violet-50 text-violet-600 dark:bg-violet-950/50 dark:text-violet-300">
                            <x-icon name="file-text" class="size-3.5" />
                        </span>
                        مدارک و مجوزها
                    </h3>
                    <p class="mt-1.5 text-[10px] leading-5 text-slate-400">مدارکی که مدیر سایت از شما می‌خواهد — هر مورد را وارد یا آپلود کنید.</p>

                    <div class="mt-3 space-y-4">
                        @foreach ($documentFields as $field)
                            <div wire:key="docfield-{{ $field['id'] }}" class="rounded-xl border border-slate-100 bg-slate-50/60 p-3 dark:border-slate-800 dark:bg-slate-800/40">
                                <div class="mb-1.5 flex items-center gap-2">
                                    <span class="grid size-6 shrink-0 place-items-center rounded-md bg-white text-slate-500 shadow-sm dark:bg-slate-900 dark:text-slate-400">
                                        <x-icon name="{{ \App\Support\SellerIdentity::typeIcon($field['type']) }}" class="size-3.5" />
                                    </span>
                                    <label class="text-[11px] font-bold text-slate-600 dark:text-slate-300">
                                        {{ $field['label'] }}
                                        @if ($field['required'])<span class="text-rose-500">*</span>
                                        @else<span class="text-[9px] font-semibold text-slate-400">(اختیاری)</span>@endif
                                    </label>
                                </div>

                                @if ($field['type'] === 'image')
                                    {{-- آپلود مدرک — فایل روی دیسک خصوصی ذخیره می‌شود --}}
                                    @php
                                        $existing = \App\Support\SellerIdentity::answerFor($verification, $field['id']);
                                    @endphp
                                    @if ($field['id'] === \App\Support\SellerIdentity::SELFIE_FIELD_ID)
                                        {{-- v0.95.0 — بنرِ راهنمای «عکس سلفی با کارت ملی» —
                                             کلیکِ واضح (آیکونِ سؤال + پالس) و مودالِ از پایین --}}
                                        <button type="button" x-on:click="$dispatch('open-selfie-guide')"
                                                class="group mt-2 flex w-full items-center gap-2.5 rounded-xl border border-amber-300 bg-gradient-to-l from-amber-50 to-orange-50 px-3.5 py-3 text-right shadow-sm transition hover:border-amber-400 active:scale-[.99] dark:border-amber-700/60 dark:from-amber-950/40 dark:to-orange-950/30"
                                                wire:key="selfie-guide-banner">
                                            <span class="relative grid size-8 shrink-0 place-items-center rounded-full bg-amber-500 text-white shadow-lg shadow-amber-500/30">
                                                <x-icon name="help-circle" class="size-4.5" />
                                                <span class="absolute inset-0 animate-ping rounded-full bg-amber-400/50"></span>
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-[11.5px] font-extrabold text-amber-800 dark:text-amber-200">راهنمای گرفتن عکس سلفی را حتما بخوانید</span>
                                                <span class="mt-0.5 block text-[9.5px] font-bold text-amber-600/90 dark:text-amber-300/80">برای دیدن نکات مهم و نمونهٔ درست، ضربه بزنید</span>
                                            </span>
                                            <x-icon name="chevron-left" class="size-4 shrink-0 text-amber-500 transition group-hover:-translate-x-0.5" />
                                        </button>
                                    @endif
                                    @if ($existing && $existing->file_path)
                                        <div class="mb-2 flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3 py-2 dark:border-emerald-900 dark:bg-emerald-950/30">
                                            <img src="{{ route('seller.profile.identity.file', ['file' => $existing->id]) }}"
                                                 alt="{{ $field['label'] }}"
                                                 class="h-14 w-20 rounded-lg border border-emerald-200 bg-white object-cover dark:border-emerald-900">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-1 text-[10px] font-extrabold text-emerald-700 dark:text-emerald-300">
                                                    <x-icon name="check-circle-2" class="size-3.5 shrink-0" />
                                                    فایل ثبت شده
                                                </div>
                                                <div class="mt-0.5 text-[9px] leading-4 text-emerald-600/80 dark:text-emerald-400/80">با آپلود فایل جدید، جایگزین می‌شود</div>
                                            </div>
                                        </div>
                                    @endif
                                    @if (! $readOnly)
                                        <label class="flex items-center gap-3 rounded-xl border border-dashed border-slate-300 bg-white px-3 py-3 transition hover:border-primary-300 dark:border-slate-700 dark:bg-slate-900">
                                            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary-600 dark:bg-primary-950/50 dark:text-primary-300">
                                                <span wire:loading wire:target="docFiles.{{ $field['id'] }}" class="size-4 animate-spin rounded-full border-2 border-primary-300 border-t-primary-600"></span>
                                                <x-icon name="upload" wire:loading.remove wire:target="docFiles.{{ $field['id'] }}" class="size-4" />
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-[11px] font-extrabold text-slate-600 dark:text-slate-300">انتخاب فایل مدرک</span>
                                                <input type="file" accept="image/png,image/jpeg,image/webp,application/pdf" wire:model="docFiles.{{ $field['id'] }}"
                                                       class="mt-1 block w-full cursor-pointer rounded-lg border-0 bg-transparent p-0 text-[10px] font-bold text-slate-500 file:me-0 file:border-0 file:bg-transparent file:p-0 file:font-bold file:text-slate-500 dark:text-slate-400">
                                            </span>
                                        </label>
                                        @error('docFiles.'.$field['id']) <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                                    @endif
                                @elseif ($field['type'] === 'textarea')
                                    <textarea rows="3" wire:model.blur="docValues.{{ $field['id'] }}" {{ $readOnly ? 'disabled' : '' }}
                                              placeholder="پاسخ خود را بنویسید"
                                              class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-[13px] font-semibold leading-6 outline-none transition focus:border-teal-400 focus:ring-4 focus:ring-teal-500/10 disabled:cursor-not-allowed disabled:opacity-70 dark:border-slate-700 dark:bg-slate-900"></textarea>
                                    @if (\App\Support\SellerIdentity::typeHint($field['type']))
                                        <p class="mt-1 text-[9px] leading-4 text-slate-400">{{ \App\Support\SellerIdentity::typeHint($field['type']) }}</p>
                                    @endif
                                    @error('docValues.'.$field['id']) <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                                @else
                                    @php
                                        $ltr = in_array($field['type'], \App\Support\SellerIdentity::LTR_TYPES, true) || $field['type'] === 'number';
                                        $inputType = $field['type'] === 'email' ? 'email' : 'text';
                                        $inputMode = match ($field['type']) {
                                            'number' => 'numeric',
                                            'mobile' => 'tel',
                                            'email' => 'email',
                                            'url' => 'url',
                                            default => null,
                                        };
                                        $placeholder = match ($field['type']) {
                                            'number' => 'فقط عدد',
                                            'mobile' => '09123456789',
                                            'email' => 'name@example.com',
                                            'url' => 'instagram.com/myshop',
                                            default => 'پاسخ خود را وارد کنید',
                                        };
                                    @endphp
                                    <input type="{{ $inputType }}"
                                           @if ($inputMode) inputmode="{{ $inputMode }}" @endif
                                           @if ($ltr) dir="ltr" @endif
                                           wire:model.blur="docValues.{{ $field['id'] }}" {{ $readOnly ? 'disabled' : '' }}
                                           placeholder="{{ $placeholder }}"
                                           class="h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-[13px] font-bold outline-none transition focus:border-teal-400 focus:ring-4 focus:ring-teal-500/10 disabled:cursor-not-allowed disabled:opacity-70 {{ $ltr ? 'text-left tracking-wider' : '' }} dark:border-slate-700 dark:bg-slate-900">
                                    @if (\App\Support\SellerIdentity::typeHint($field['type']))
                                        <p class="mt-1 text-[9px] leading-4 text-slate-400">{{ \App\Support\SellerIdentity::typeHint($field['type']) }}</p>
                                    @endif
                                    @error('docValues.'.$field['id']) <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- ───────── actions — v0.87.0: یک دکمهٔ «ذخیره» (دکمهٔ پیش‌نویس حذف شد) ───────── --}}
            @if (! $readOnly)
                <div class="flex flex-col gap-2">
                    <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save"
                            class="flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-teal-600 to-emerald-600 py-3.5 text-xs font-extrabold text-white shadow-lg shadow-teal-600/25 transition hover:brightness-105 active:scale-[.98] disabled:opacity-60">
                        <span wire:loading wire:target="save" class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                        <span wire:loading.remove wire:target="save"><x-icon name="check" class="size-3.5" /></span>
                        <span wire:loading.remove wire:target="save">ذخیره اطلاعات</span>
                        <span wire:loading wire:target="save">در حال ذخیره...</span>
                    </button>
                    <p class="text-center text-[9px] leading-4 text-slate-400">
                        تا همهٔ موارد اجباری کامل نشوند، ذخیره انجام نمی‌شود. با ذخیره، اطلاعاتتان برای مدیر سایت ارسال می‌شود؛ نتیجه با اعلان به شما اطلاع داده می‌شود.
                    </p>
                </div>
            @else
                <div class="flex items-start gap-2 rounded-2xl border border-dashed border-slate-300 bg-slate-50/70 px-4 py-3 text-[10px] font-semibold leading-5 text-slate-500 dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-400">
                    <x-icon name="info" class="mt-0.5 size-4 shrink-0 text-primary-500" />
                    <span>
                        @if ($verification->status === 'pending')
                            مدارک شما در نوبت بررسی است — تا پیش از تأیید مدیر می‌توانید با ذخیرهٔ دوباره، اطلاعات را به‌روز نگه دارید.
                        @else
                            مدارک شما تأیید شده است. برای تغییر اطلاعات با پشتیبانی تماس بگیرید.
                        @endif
                    </span>
                </div>
            @endif
        </form>
    </div>

    {{-- ═════════ v0.95.0 — مودالِ راهنمای «عکس سلفی با کارت ملی» ═════════
         با ضربه روی بنرِ راهنما از پایین باز می‌شود: تصویرِ نمونهٔ درست +
         متنِ راهنما (متنِ قابل‌ویرایشِ مدیر از تنظیمات — پیش‌فرض همان متنِ
         SellerIdentity::SELFIE_GUIDE_DEFAULT). --}}
    <div x-data="{ open: false }" x-on:open-selfie-guide.window="open = true"
         x-cloak x-show="open"
         class="fixed inset-0 z-[95]"
         role="dialog" aria-modal="true" aria-labelledby="selfie-guide-title">
        <div x-show="open" x-transition.opacity.duration.200ms
             class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm"
             x-on:click="open = false"></div>

        <div x-show="open"
             x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
             x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full"
             class="absolute inset-x-0 bottom-0 mx-auto flex max-w-[430px] flex-col rounded-t-3xl border border-b-0 border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">

            {{-- drag handle + swipe-down to close --}}
            <div class="mx-auto mt-2.5 h-1.5 w-12 shrink-0 rounded-full bg-slate-300 dark:bg-slate-700"
                 x-on:touchstart="window.__selfieGuideSwipe = $event.touches[0].clientY"
                 x-on:touchmove="if (window.__selfieGuideSwipe !== null && $event.touches[0].clientY - window.__selfieGuideSwipe > 70) { window.__selfieGuideSwipe = null; open = false; }"></div>

            <div class="scroll-slim max-h-[86dvh] overflow-y-auto px-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] pt-3">
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-2">
                        <span class="grid size-9 place-items-center rounded-xl bg-amber-100 text-amber-600 dark:bg-amber-500/20 dark:text-amber-400">
                            <x-icon name="help-circle" class="size-4.5" />
                        </span>
                        <h2 id="selfie-guide-title" class="text-[13.5px] font-extrabold">راهنمای گرفتن عکس سلفی با کارت ملی</h2>
                    </div>
                    <button type="button" x-on:click="open = false"
                            class="grid size-9 place-items-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800"
                            aria-label="بستن راهنما">
                        <x-icon name="x" class="size-5" />
                    </button>
                </div>

                {{-- تصویرِ راهنما — نمونهٔ درستِ گرفتن عکس --}}
                <img src="{{ \App\Support\SellerIdentity::SELFIE_GUIDE_IMAGE }}" alt="نمونهٔ درست گرفتن عکس سلفی با کارت ملی"
                     class="mt-3 w-full rounded-2xl border border-slate-200 bg-slate-50 object-cover dark:border-slate-700 dark:bg-slate-800" loading="lazy">

                {{-- متنِ راهنما — قابل‌ویرایش از تنظیماتِ مدیریت --}}
                <div class="mt-3 whitespace-pre-line rounded-2xl border border-slate-100 bg-slate-50 p-4 text-[12px] font-semibold leading-7 text-slate-700 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-200">{{ \App\Support\SellerIdentity::selfieGuideText() }}</div>

                <button type="button" x-on:click="open = false"
                        class="mt-4 w-full rounded-2xl bg-gradient-to-l from-teal-600 to-emerald-600 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-teal-600/25 transition hover:brightness-105 active:scale-[.98]">
                    خواندم، متوجه شدم
                </button>
            </div>
        </div>
    </div>
</div>
