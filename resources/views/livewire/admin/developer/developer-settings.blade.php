<div class="ip-fade-up space-y-5">

    {{-- ── flash ── --}}
    @if (session('admin-developer-flash'))
        <div class="flex items-center gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-300" x-data x-init="setTimeout(() => $el.remove(), 4000)">
            <x-icon name="circle-check" class="size-4.5 shrink-0" />
            {{ session('admin-developer-flash') }}
        </div>
    @endif
    @if (session('admin-developer-error'))
        <div class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-300" x-data x-init="setTimeout(() => $el.remove(), 8000)">
            <x-icon name="alert" class="size-4.5 shrink-0" />
            <span class="break-all">{{ session('admin-developer-error') }}</span>
        </div>
    @endif

    <div x-data="{ tab: 'cron' }" class="space-y-5">

        {{-- ── tabs ── --}}
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            {{-- tabs — wrap into a grid on mobile instead of a cut-off horizontal strip --}}
            <div class="flex flex-wrap gap-1 border-b border-slate-100 p-2 sm:gap-0 sm:flex-nowrap sm:overflow-x-auto sm:p-0 sm:px-2 sm:pt-2 dark:border-slate-800" role="tablist" aria-label="تنظیمات برنامه‌نویس">
                <button type="button" role="tab" :aria-selected="tab === 'cron'" x-on:click="tab = 'cron'"
                        class="ap-dev-tab relative whitespace-nowrap" :class="tab === 'cron' ? 'is-active' : ''">
                    <span class="flex items-center gap-1.5">
                        <x-icon name="clock" class="size-4" />
                        کرون جاب
                    </span>
                </button>
                <button type="button" role="tab" :aria-selected="tab === 'maintenance'" x-on:click="tab = 'maintenance'"
                        class="ap-dev-tab relative whitespace-nowrap" :class="tab === 'maintenance' ? 'is-active' : ''">
                    <span class="flex items-center gap-1.5">
                        <x-icon name="alert" class="size-4" />
                        حالت بروزرسانی سایت
                    </span>
                </button>
                <button type="button" role="tab" :aria-selected="tab === 'updater'" x-on:click="tab = 'updater'"
                        class="ap-dev-tab relative whitespace-nowrap" :class="tab === 'updater' ? 'is-active' : ''">
                    <span class="flex items-center gap-1.5">
                        <x-icon name="rotate" class="size-4" />
                        بروزرسانی
                    </span>
                </button>
                <button type="button" role="tab" :aria-selected="tab === 'other'" x-on:click="tab = 'other'"
                        class="ap-dev-tab relative whitespace-nowrap" :class="tab === 'other' ? 'is-active' : ''">
                    <span class="flex items-center gap-1.5">
                        <x-icon name="settings" class="size-4" />
                        تنظیمات دیگر
                        @if ($hasPendingMig)
                            <span class="rounded-md bg-amber-100 px-1.5 py-0.5 text-[10px] font-black text-amber-700 dark:bg-amber-950 dark:text-amber-400">{{ \App\Support\Fmt::fa(count($pendingMig)) }}</span>
                        @endif
                    </span>
                </button>
                <button type="button" role="tab" :aria-selected="tab === 'security'" x-on:click="tab = 'security'"
                        class="ap-dev-tab relative whitespace-nowrap" :class="tab === 'security' ? 'is-active' : ''">
                    <span class="flex items-center gap-1.5">
                        <x-icon name="shield" class="size-4" />
                        امنیت
                    </span>
                </button>
            </div>

            {{-- ═══════════════════ TAB 1: CRON JOB ═══════════════════ --}}
            <div x-show="tab === 'cron'" class="animate-fade-in space-y-4 p-5 sm:p-6" role="tabpanel">

                @if ($cronActive)
                    <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                        <x-icon name="circle-check" class="size-4 shrink-0" />
                        <div>
                            <p class="text-[13px] font-bold">کرون جاب فعال است</p>
                            <p class="text-xs">زمان‌بندی خودکار لاراول روی سرور در حال اجراست. آخرین اجرا: <span class="font-mono" dir="ltr">{{ $cronLastRun ?? '-' }}</span></p>
                        </div>
                    </div>
                @else
                    <div class="flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-rose-800 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                        <x-icon name="alert" class="size-4 shrink-0" />
                        <div>
                            <p class="text-[13px] font-bold">کرون جاب غیرفعال است</p>
                            <p class="text-xs">زمان‌بند لاراول هنوز اجرا نشده است. دستورهای زیر را در Cron Job هاست خود وارد کنید؛ پس از اولین اجرا، این پیام به «فعال» تغییر می‌کند.</p>
                        </div>
                    </div>
                @endif

                <div class="flex items-start gap-2 rounded-xl border border-sky-200 bg-sky-50 p-3.5 text-sky-800 dark:border-sky-500/20 dark:bg-sky-500/10 dark:text-sky-300">
                    <x-icon name="info" class="mt-0.5 size-4 shrink-0" />
                    <div class="text-xs leading-6">
                        <p class="font-bold">اجرای صف از طریق Cron Job، مخصوص هاست اشتراکی</p>
                        <p>اگر هاست شما اجازه اجرای دائمی Queue Worker را نمی‌دهد، این حالت را فعال کنید. Queue به‌جای اجرای مداوم، توسط دو Cron Job مدیریت می‌شود.</p>
                    </div>
                </div>

                <form wire:submit="saveCron" class="space-y-3">
                    <div class="flex items-center justify-between gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-800/60">
                        <span class="text-[13px] font-bold">فعال‌سازی اجرای صف با دو Cron Job (هاست اشتراکی)</span>
                        <label class="inline-flex shrink-0 cursor-pointer items-center">
                            <input type="checkbox" class="peer sr-only" wire:model="sharedHostingCronEnabled" aria-label="فعال‌سازی اجرای صف با دو Cron Job">
                            <span class="relative inline-flex h-6 w-11 items-center rounded-full bg-slate-300 transition-colors duration-300 after:absolute after:start-0.5 after:top-1/2 after:size-5 after:-translate-y-1/2 after:rounded-full after:bg-white after:shadow-md after:transition-all after:duration-300 peer-checked:bg-primary-600 peer-checked:after:start-[calc(100%-1.375rem)] dark:bg-slate-700"></span>
                        </label>
                    </div>

                    <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                        <p class="text-xs font-bold">دستورهایی که باید در پنل Cron Job هاست خود وارد کنید:</p>
                        <p class="mt-1 text-[10px] text-slate-400">⚠️ مقادیر مسیر به‌صورت خودکار از سرور فعلی شناسایی شده‌اند؛ اگر هاست شما متفاوت است، آن‌ها را با مسیرهای صحیح جایگزین کنید.</p>
                        <div class="mt-3 space-y-3">
                            <div>
                                <small class="text-[11px] text-slate-500 dark:text-slate-400">① زمان‌بندی لاراول، هر دقیقه</small>
                                <div class="relative">
                                    <code class="mt-1 block select-all overflow-x-auto rounded-lg bg-slate-100 px-3 py-2 pe-10 font-mono text-[11px] dark:bg-slate-800" dir="ltr">{{ $cronCommands[0] }}</code>
                                    <button type="button" x-data="{ copied: false }" x-on:click="navigator.clipboard.writeText(@js($cronCommands[0])); copied = true; setTimeout(() => copied = false, 1500)"
                                            class="absolute end-2 top-1/2 -translate-y-1/2 rounded-md p-1 text-slate-400 transition hover:bg-slate-200 hover:text-slate-600 dark:hover:bg-slate-700"
                                            :title="copied ? 'کپی شد' : 'کپی دستور'" aria-label="کپی دستور زمان‌بندی">
                                        <span x-show="!copied"><x-icon name="copy" class="size-3.5" /></span>
                                        <span x-show="copied" x-cloak><x-icon name="check" class="size-3.5 text-emerald-500" /></span>
                                    </button>
                                </div>
                            </div>
                            <div>
                                <small class="text-[11px] text-slate-500 dark:text-slate-400">② اجرای صف، یک‌بار خالی‌سازی و توقف</small>
                                <div class="relative">
                                    <code class="mt-1 block select-all overflow-x-auto rounded-lg bg-slate-100 px-3 py-2 pe-10 font-mono text-[11px] dark:bg-slate-800" dir="ltr">{{ $cronCommands[1] }}</code>
                                    <button type="button" x-data="{ copied: false }" x-on:click="navigator.clipboard.writeText(@js($cronCommands[1])); copied = true; setTimeout(() => copied = false, 1500)"
                                            class="absolute end-2 top-1/2 -translate-y-1/2 rounded-md p-1 text-slate-400 transition hover:bg-slate-200 hover:text-slate-600 dark:hover:bg-slate-700"
                                            :title="copied ? 'کپی شد' : 'کپی دستور صف'" aria-label="کپی دستور صف">
                                        <span x-show="!copied"><x-icon name="copy" class="size-3.5" /></span>
                                        <span x-show="copied" x-cloak><x-icon name="check" class="size-3.5 text-emerald-500" /></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-primary-600 px-5 py-2.5 text-sm font-bold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700">
                        <x-icon name="check" class="size-4" />
                        ذخیره تنظیمات صف
                    </button>
                </form>
            </div>

            {{-- ═══════════════════ TAB 2: MAINTENANCE ═══════════════════ --}}
            <div x-show="tab === 'maintenance'" class="animate-fade-in space-y-4 p-5 sm:p-6" role="tabpanel">

                <div class="rounded-xl border border-sky-200 bg-sky-50 p-4 text-sky-800 dark:border-sky-500/20 dark:bg-sky-500/10 dark:text-sky-300">
                    <p class="text-[13px] font-bold">فعال‌سازی حالت بروزرسانی (سایت برای بازدیدکنندگان بسته می‌شود)</p>
                    <p class="mt-1 text-xs leading-6">
                        پس از فعال کردن حالت بروزرسانی، پنل مدیریت و لینک زیر برای شما باز می‌ماند و بقیه‌ی سایت با پیام بروزرسانی نمایش داده می‌شود:
                        <span class="font-mono" dir="ltr">{{ url('/').'?secret='.$maintenanceSecret }}</span>
                    </p>
                </div>

                @if ($maintenanceEnabled)
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                        <span class="flex items-center gap-2 text-[13px] font-bold">
                            <span class="size-2 animate-pulse rounded-full bg-amber-500"></span>
                            حالت بروزرسانی در حال حاضر فعال است
                        </span>
                        <button type="button" wire:click="disableMaintenance" wire:loading.attr="disabled"
                                class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow transition hover:bg-emerald-700 disabled:opacity-50">
                            غیرفعال کردن
                            <span wire:loading wire:target="disableMaintenance" class="inline-block size-3 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                        </button>
                    </div>
                @endif

                <form wire:submit="enableMaintenance" class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold">کد مخفی ورود (Secret) <span class="text-rose-500">*</span></label>
                            <div class="flex gap-2">
                                <input type="text" dir="ltr" wire:model="maintenanceSecret" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 font-mono text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                                <button type="button" wire:click="regenerateSecret" title="ساخت کد جدید"
                                        class="grid size-10 shrink-0 place-items-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800">
                                    <x-icon name="rotate" class="size-4" />
                                </button>
                            </div>
                            @error('maintenanceSecret') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold">عنوان</label>
                            <input type="text" wire:model="maintenanceTitle" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                            @error('maintenanceTitle') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-semibold">توضیحات</label>
                            <textarea rows="4" wire:model="maintenanceDescription" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                        </div>
                    </div>

                    @if (! $maintenanceEnabled)
                        <button type="submit" wire:loading.attr="disabled"
                                class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-rose-700 disabled:opacity-50">
                            <x-icon name="alert" class="size-4" />
                            فعال کردن حالت بروزرسانی
                            <span wire:loading wire:target="enableMaintenance" class="inline-block size-3 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                        </button>
                    @endif
                </form>
            </div>

            {{-- ═══════════════════ TAB 3: UPDATER ═══════════════════ --}}
            <div x-show="tab === 'updater'" class="animate-fade-in space-y-4 p-5 sm:p-6" role="tabpanel">

                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-800/60">
                    <div>
                        <p class="text-[13px] font-bold">نسخه نصب‌شده</p>
                        <p class="mt-0.5 font-mono text-xs text-slate-500 dark:text-slate-400" dir="ltr">v{{ $this->currentVersion() }}</p>
                    </div>
                    <button type="button" wire:click="checkUpdate" wire:loading.attr="disabled"
                            class="inline-flex items-center gap-2 rounded-xl border border-primary-300 px-4 py-2 text-xs font-bold text-primary-700 transition hover:bg-primary-50 disabled:opacity-50 dark:border-primary-800 dark:text-primary-300 dark:hover:bg-primary-950/40">
                        <span wire:loading wire:target="checkUpdate" class="inline-block size-3.5 animate-spin rounded-full border-2 border-primary-500 border-t-transparent"></span>
                        <span wire:loading.remove wire:target="checkUpdate"><x-icon name="rotate" class="size-3.5" /></span>
                        بررسی نسخه جدید
                    </button>
                </div>

                @if (is_array($updateInfo) && isset($updateInfo['error']))
                    <div class="flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                        <x-icon name="alert" class="size-4 shrink-0" />
                        {{ $updateInfo['error'] }}
                    </div>
                @elseif (is_array($updateInfo) && isset($updateInfo['tag']))
                    @if ($updateInfo['newer'])
                        <div class="space-y-2 rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                            <p class="flex items-center gap-2 text-[13px] font-bold">
                                <x-icon name="info" class="size-4" />
                                نسخه جدید «{{ $updateInfo['name'] ?: $updateInfo['tag'] }}» موجود است!
                            </p>
                            <p class="text-xs">نسخه فعلی: <span class="font-mono" dir="ltr">v{{ $this->currentVersion() }}</span> — نسخه جدید: <span class="font-mono" dir="ltr">{{ $updateInfo['tag'] }}</span></p>
                            @if ($updateInfo['notes'])
                                <div class="max-h-52 overflow-y-auto whitespace-pre-line rounded-lg bg-white/60 p-3 text-[11px] leading-6 dark:bg-slate-900/40">{{ $updateInfo['notes'] }}</div>
                            @endif
                            <a href="{{ $updateInfo['url'] }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 rounded-lg bg-amber-600 px-4 py-2 text-xs font-bold text-white shadow transition hover:bg-amber-700">
                                <x-icon name="external-link" class="size-3.5" />
                                مشاهده و دریافت نسخه جدید
                            </a>
                        </div>
                    @else
                        <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                            <x-icon name="circle-check" class="size-4 shrink-0" />
                            <div>
                                <p class="text-[13px] font-bold">به‌روز هستید</p>
                                <p class="text-xs">آخرین نسخه منتشرشده: <span class="font-mono" dir="ltr">{{ $updateInfo['tag'] }}</span></p>
                            </div>
                        </div>
                    @endif
                @endif

                <p class="text-[10px] leading-6 text-slate-400">
                    نتیجه‌ی بررسی تا ۶۰ دقیقه کش می‌شود؛ با دکمه‌ی «بررسی نسخه جدید» هر زمان می‌توانید نتیجه‌ی تازه بگیرید.
                </p>
            </div>

            {{-- ═══════════════════ TAB 4: OTHER («تنظیمات دیگر») ═══════════════════ --}}
            <div x-show="tab === 'other'" class="animate-fade-in space-y-5 p-5 sm:p-6" role="tabpanel">

                {{-- ── محیط برنامه (APP_ENV → .env) ── --}}
                <section class="space-y-3 rounded-2xl border border-slate-200 p-4 dark:border-slate-800">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <label for="app-env-select" class="flex items-center gap-1.5 text-[13px] font-bold">
                                <x-icon name="globe" class="size-4 text-primary-600 dark:text-primary-400" />
                                محیط برنامه
                            </label>
                            <span class="mt-1 block text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                                APP_ENV — این مقدار مستقیماً در فایل <span class="font-mono font-bold" dir="ltr">.env</span> نوشته می‌شود؛ در پروداکشن کش‌ها فعال و خطاها مخفی می‌شوند.
                            </span>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-extrabold {{ $appEnv === 'production'
                            ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                            : ($appEnv === 'local'
                                ? 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'
                                : 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300') }}" dir="ltr">
                            {{ $appEnv }}
                        </span>
                    </div>

                    <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                        <select id="app-env-select" wire:model="appEnv" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-bold outline-none transition focus:border-primary-400 sm:w-56 dark:border-slate-700 dark:bg-slate-800" dir="ltr">
                            <option value="production">production</option>
                            <option value="staging">staging</option>
                            <option value="local">local</option>
                        </select>

                        <button type="button" wire:click="saveAppEnv" wire:loading.attr="disabled" wire:target="saveAppEnv"
                                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-primary-600 px-5 py-2.5 text-[11px] font-extrabold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 active:scale-95 disabled:opacity-60">
                            <span wire:loading wire:target="saveAppEnv" class="inline-block size-3.5 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                            <span wire:loading.remove wire:target="saveAppEnv"><x-icon name="check" class="size-3.5" /></span>
                            ذخیره محیط
                        </button>
                    </div>

                    <p class="flex items-start gap-1.5 text-[11px] font-semibold leading-5 text-amber-700 dark:text-amber-400">
                        <x-icon name="alert" class="me-1 mt-0.5 inline size-3.5 shrink-0" aria-hidden="true" />
                        برای سرعت، سایت فعال باید روی production باشد.
                    </p>
                </section>

                {{-- ── کلیدهای بازار پکیج‌ها (v0.34.1) ──
                     دو کلیدِ ارتباط با سرور مرکزی بازار: «شماره سفارش (توکن
                     آپدیت‌کننده)» و «کلید پروژه» — از پنل وارد می‌شوند تا روی
                     هاست‌هایی که ویرایش .env سخت است هم قابل تنظیم باشند؛
                     مقدار اینجا بر PACKAGES_API_TOKEN / PACKAGES_API_PROJECT_KEY
                     در .env اولویت دارد. --}}
                <section class="space-y-3 rounded-2xl border border-slate-200 p-4 dark:border-slate-800">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="flex items-center gap-1.5 text-[13px] font-bold">
                                <x-icon name="package" class="size-4 text-primary-600 dark:text-primary-400" />
                                کلیدهای بازار پکیج‌ها
                            </h3>
                            <span class="mt-1 block text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                                اعتبارنامهٔ اتصال به سرور مرکزی بازار (update.weblak.ir) — بعد از ذخیره، تب «بازار» با همین کلیدها کار می‌کند.
                            </span>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-extrabold {{ trim($packagesApiToken) !== ''
                            ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                            : 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300' }}">
                            {{ trim($packagesApiToken) !== '' ? 'تنظیم شده' : 'تنظیم نشده' }}
                        </span>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="packages-api-token" class="mb-1.5 block text-xs font-bold">شماره سفارش (توکن آپدیت‌کننده)</label>
                            <input id="packages-api-token" type="text" dir="ltr" wire:model="packagesApiToken"
                                   placeholder="C26EB8084098"
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-mono text-xs shadow-sm outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                            @error('packagesApiToken') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="packages-project-key" class="mb-1.5 block text-xs font-bold">کلید پروژه (اختیاری)</label>
                            <input id="packages-project-key" type="text" dir="ltr" wire:model="packagesProjectKey"
                                   placeholder="project_xxxxxxxx"
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-mono text-xs shadow-sm outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                            <p class="mt-1 text-[10px] leading-4 text-slate-400">
                                فقط کلید سادهٔ پروژه — اگر ندارید خالی بگذارید (سیستم از همان شماره سفارش استفاده می‌کند). کلید عمومی PEM اینجا قرار نمی‌گیرد.
                            </p>
                            @error('packagesProjectKey') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-[11px] leading-5 text-slate-400">
                            مقدار ذخیره‌شده در دیتابیس بر <span class="font-mono" dir="ltr">.env</span> اولویت دارد؛ برای حذف، کادر را خالی کنید و ذخیره بزنید.
                        </p>
                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            {{-- v0.34.2 — تست اتصال واقعی به سرور بازار --}}
                            <button type="button" wire:click="testPackagesConnection" wire:loading.attr="disabled" wire:target="testPackagesConnection"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-extrabold text-slate-600 shadow-sm transition hover:border-primary-300 hover:text-primary-600 disabled:opacity-60 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                <span wire:loading wire:target="testPackagesConnection" class="inline-block size-3.5 animate-spin rounded-full border-2 border-current border-t-transparent"></span>
                                <span wire:loading.remove wire:target="testPackagesConnection"><x-icon name="zap" class="size-3.5" /></span>
                                تست اتصال به بازار
                            </button>
                            <button type="button" wire:click="savePackageKeys" wire:loading.attr="disabled" wire:target="savePackageKeys"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary-600 px-5 py-2.5 text-[11px] font-extrabold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 active:scale-95 disabled:opacity-60">
                                <span wire:loading wire:target="savePackageKeys" class="inline-block size-3.5 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                                <span wire:loading.remove wire:target="savePackageKeys"><x-icon name="check" class="size-3.5" /></span>
                                ذخیره کلیدها
                            </button>
                        </div>
                    </div>

                    {{-- ── نتیجهٔ تست اتصال (v0.34.2) ── --}}
                    @if ($packagesTestResult)
                        <div wire:key="packages-test-result"
                             class="flex items-start gap-2.5 rounded-xl border px-4 py-3 text-xs leading-6 {{ ($packagesTestResult['ok'] ?? false)
                                 ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300'
                                 : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300' }}">
                            <x-icon name="{{ ($packagesTestResult['ok'] ?? false) ? 'circle-check' : 'alert' }}" class="mt-0.5 size-4 shrink-0" />
                            <div class="min-w-0 flex-1 space-y-1">
                                <p class="font-bold">{{ $packagesTestResult['message'] ?? '' }}</p>
                                @if (filled($packagesTestResult['subscription'] ?? null))
                                    <p class="text-[11px] font-semibold opacity-90">
                                        اشتراک: {{ $packagesTestResult['subscription'] }}
                                        @if (filled($packagesTestResult['subscription_expires'] ?? null))
                                            — انقضا: {{ $packagesTestResult['subscription_expires'] }}
                                        @endif
                                    </p>
                                @endif
                                @if (filled($packagesTestResult['detail'] ?? null))
                                    <p class="text-[11px] opacity-80">{{ $packagesTestResult['detail'] }}</p>
                                @endif
                            </div>
                        </div>
                    @endif
                </section>

                {{-- ── development mode ── --}}
                <section class="space-y-2 rounded-2xl border border-slate-200 p-4 dark:border-slate-800">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="flex items-center gap-1.5 text-[13px] font-bold">
                                <x-icon name="code" class="size-4 text-primary-600 dark:text-primary-400" />
                                فعال‌سازی حالت توسعه‌ای
                            </p>
                            <p class="mt-1 text-xs leading-6 text-slate-500 dark:text-slate-400">
                                با فعال کردن این حالت، جزئیات کامل خطاها (Exception واقعی، فایل و خط) به‌جای صفحه‌ی کلی «خطای سرور» نمایش داده می‌شود.
                                <span class="font-bold text-amber-600 dark:text-amber-400">فقط برای رفع اشکال استفاده کنید و پس از آن خاموش‌اش کنید؛ نمایش جزئیات خطا برای امنیت سایت خطرناک است.</span>
                            </p>
                        </div>
                        <label class="inline-flex shrink-0 cursor-pointer items-center">
                            <input type="checkbox" class="peer sr-only" wire:model="devMode" wire:change="toggleDevMode" aria-label="فعال‌سازی حالت توسعه‌ای">
                            <span class="relative inline-flex h-6 w-11 items-center rounded-full bg-slate-300 transition-colors duration-300 after:absolute after:start-0.5 after:top-1/2 after:size-5 after:-translate-y-1/2 after:rounded-full after:bg-white after:shadow-md after:transition-all after:duration-300 peer-checked:bg-amber-500 peer-checked:after:start-[calc(100%-1.375rem)] dark:bg-slate-700"></span>
                        </label>
                    </div>
                    @if ($devMode)
                        <p class="flex items-center gap-2 rounded-lg bg-amber-50 px-3 py-2 text-[11px] font-bold text-amber-700 dark:bg-amber-950/40 dark:text-amber-300">
                            <span class="size-2 animate-pulse rounded-full bg-amber-500"></span>
                            حالت توسعه‌ای فعال است — جزئیات خطاها نمایش داده می‌شود.
                        </p>
                    @endif
                </section>

                {{-- ── cache clearing ── --}}
                <section class="space-y-3 rounded-2xl border border-slate-200 p-4 dark:border-slate-800">
                    <div>
                        <p class="flex items-center gap-1.5 text-[13px] font-bold">
                            <x-icon name="rotate" class="size-4 text-primary-600 dark:text-primary-400" />
                            پاک‌سازی کش‌ها
                        </p>
                        <p class="mt-1 text-xs leading-6 text-slate-500 dark:text-slate-400">
                            اگر بعد از تغییرات، سایت قدیمی را نشان می‌دهد یا تنظیمات جدید اعمال نشده، کش‌های سرور را پاک کنید. این کار امن است و هیچ داده‌ای از دیتابیس حذف نمی‌شود.
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                        <button type="button" wire:click="clearCache('app')" wire:loading.attr="disabled" wire:target="clearCache"
                                class="flex flex-col items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-[11px] font-bold text-slate-600 transition hover:border-primary-300 hover:bg-primary-50 hover:text-primary-700 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300 dark:hover:border-primary-800 dark:hover:bg-primary-950/30">
                            <x-icon name="database" class="size-4" />
                            کش برنامه
                        </button>
                        <button type="button" wire:click="clearCache('config')" wire:loading.attr="disabled" wire:target="clearCache"
                                class="flex flex-col items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-[11px] font-bold text-slate-600 transition hover:border-primary-300 hover:bg-primary-50 hover:text-primary-700 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300 dark:hover:border-primary-800 dark:hover:bg-primary-950/30">
                            <x-icon name="settings" class="size-4" />
                            کش پیکربندی
                        </button>
                        <button type="button" wire:click="clearCache('view')" wire:loading.attr="disabled" wire:target="clearCache"
                                class="flex flex-col items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-[11px] font-bold text-slate-600 transition hover:border-primary-300 hover:bg-primary-50 hover:text-primary-700 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300 dark:hover:border-primary-800 dark:hover:bg-primary-950/30">
                            <x-icon name="eye" class="size-4" />
                            کش نماها
                        </button>
                        <button type="button" wire:click="clearCache('route')" wire:loading.attr="disabled" wire:target="clearCache"
                                class="flex flex-col items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-[11px] font-bold text-slate-600 transition hover:border-primary-300 hover:bg-primary-50 hover:text-primary-700 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300 dark:hover:border-primary-800 dark:hover:bg-primary-950/30">
                            <x-icon name="globe" class="size-4" />
                            کش مسیرها
                        </button>
                    </div>

                    <button type="button" wire:click="clearCache('all')" wire:loading.attr="disabled" wire:target="clearCache"
                            class="inline-flex items-center gap-2 rounded-xl bg-slate-800 px-5 py-2.5 text-xs font-bold text-white shadow transition hover:bg-slate-700 disabled:opacity-50 dark:bg-slate-700 dark:hover:bg-slate-600">
                        <span wire:loading wire:target="clearCache" class="inline-block size-3.5 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                        <span wire:loading.remove wire:target="clearCache"><x-icon name="rotate" class="size-3.5" /></span>
                        پاک‌سازی همه‌ی کش‌ها
                    </button>
                    <span wire:loading wire:target="clearCache" class="ms-1 text-[11px] font-bold text-primary-600 dark:text-primary-400">در حال پاک‌سازی…</span>

                    {{-- ── speed optimize (N9) ── --}}
                    <div class="flex flex-col gap-2 rounded-2xl border border-emerald-200 bg-emerald-50/60 p-3.5 sm:flex-row sm:items-center sm:justify-between dark:border-emerald-900 dark:bg-emerald-950/20">
                        <div>
                            <p class="flex items-center gap-1.5 text-[12.5px] font-extrabold text-emerald-800 dark:text-emerald-300">
                                <x-icon name="trending-up" class="size-4" />
                                بهینه‌سازی سرعت سایت
                            </p>
                            <p class="mt-1 text-[11px] leading-5 text-emerald-700/90 dark:text-emerald-300/80">
                                کش پیکربندی، نماها و رویدادها ساخته می‌شود — بزرگ‌ترین شتاب بارگذاری روی هاست اشتراکی. پس از هر استقرار یا بروزرسانی سایت، یک‌بار این دکمه را بزنید.
                            </p>
                        </div>
                        <button type="button" wire:click="optimize" wire:loading.attr="disabled" wire:target="optimize"
                                class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-extrabold text-white shadow-md shadow-emerald-600/25 transition hover:bg-emerald-700 disabled:opacity-50">
                            <span wire:loading wire:target="optimize" class="inline-block size-3.5 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                            <span wire:loading.remove wire:target="optimize"><x-icon name="check" class="size-3.5" /></span>
                            اجرای بهینه‌سازی
                        </button>
                    </div>
                </section>

                {{-- ── pending migrations (auto-hidden) ── --}}
                @if ($hasPendingMig)
                    <section class="space-y-3 rounded-2xl border border-amber-200 bg-amber-50/40 p-4 dark:border-amber-900 dark:bg-amber-950/20">
                        <div class="flex items-start gap-2">
                            <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                            <div class="text-xs leading-6">
                                <p class="font-bold text-amber-800 dark:text-amber-300">ساخت مایگریشن‌های جدید — {{ \App\Support\Fmt::fa(count($pendingMig)) }} مایگریشن هنوز وارد دیتابیس نشده است</p>
                                <p class="text-amber-700/90 dark:text-amber-300/80">جدول‌ها و فیلدهای زیر پس از اجرا ساخته می‌شوند؛ دکمه‌ی «ساخت جداول» مایگریشن‌ها را اجرا و سیدرهای جدید را هم اعمال می‌کند. تا زمانی که همه‌ی مایگریشن‌ها اجرا شوند، این بخش نمایش داده می‌شود.</p>
                            </div>
                        </div>

                        <div class="space-y-2.5">
                            @foreach ($pendingMig as $mig)
                                <div class="overflow-hidden rounded-xl border border-amber-200 bg-white dark:border-amber-900 dark:bg-slate-900" x-data="{ open: false }">
                                    <button type="button" x-on:click="open = !open" class="flex w-full items-center justify-between gap-3 bg-amber-50 px-4 py-3 text-right transition hover:bg-amber-100 dark:bg-amber-950/30 dark:hover:bg-amber-950/50">
                                        <span class="flex items-center gap-2 text-xs font-bold">
                                            <x-icon name="file-text" class="size-4 text-slate-400" />
                                            {{ $mig['name'] }}
                                        </span>
                                        <span class="flex items-center gap-2 text-[10px] text-slate-400">
                                            @if (count($mig['tables'])) <span class="rounded-md bg-primary-100 px-1.5 py-0.5 font-bold text-primary-700 dark:bg-primary-950 dark:text-primary-300">{{ \App\Support\Fmt::fa(count($mig['tables'])) }} جدول جدید</span> @endif
                                            @if (count($mig['alters'])) <span class="rounded-md bg-sky-100 px-1.5 py-0.5 font-bold text-sky-700 dark:bg-sky-950 dark:text-sky-300">{{ \App\Support\Fmt::fa(count($mig['alters'])) }} تغییر جدول</span> @endif
                                            <x-icon name="chevron-down" class="size-3.5 transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
                                        </span>
                                    </button>
                                    <div x-show="open" x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="-translate-y-1 opacity-0" x-transition:enter-end="translate-y-0 opacity-100" x-cloak class="space-y-3 border-t border-amber-100 px-4 py-3 text-xs dark:border-amber-900">
                                        @foreach ($mig['tables'] as [$table, $columns])
                                            <div>
                                                <p class="flex items-center gap-1.5 font-bold text-primary-700 dark:text-primary-300">
                                                    <x-icon name="database" class="size-3.5" />
                                                    جدول جدید: <span class="font-mono" dir="ltr">{{ $table }}</span>
                                                    <span class="text-[10px] font-normal text-slate-400">({{ \App\Support\Fmt::fa(count($columns)) }} فیلد)</span>
                                                </p>
                                                <p class="mt-1 flex flex-wrap gap-1.5">
                                                    @foreach ($columns as $col)
                                                        <code class="rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] dark:bg-slate-800" dir="ltr">{{ $col }}</code>
                                                    @endforeach
                                                </p>
                                            </div>
                                        @endforeach
                                        @foreach ($mig['alters'] as [$table, $columns])
                                            <div>
                                                <p class="flex items-center gap-1.5 font-bold text-sky-700 dark:text-sky-300">
                                                    <x-icon name="layers" class="size-3.5" />
                                                    افزودن فیلد به جدول: <span class="font-mono" dir="ltr">{{ $table }}</span>
                                                </p>
                                                <p class="mt-1 flex flex-wrap gap-1.5">
                                                    @foreach ($columns as $col)
                                                        <code class="rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] dark:bg-slate-800" dir="ltr">{{ $col }}</code>
                                                    @endforeach
                                                </p>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="flex items-center gap-3">
                            <button type="button" wire:click="runMigrations" wire:loading.attr="disabled"
                                    class="inline-flex items-center gap-2 rounded-xl bg-primary-600 px-5 py-2.5 text-sm font-bold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 disabled:opacity-50">
                                <x-icon name="database" class="size-4" />
                                ساخت جداول (اجرای مایگریشن‌ها)
                                <span wire:loading wire:target="runMigrations" class="inline-block size-3.5 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                            </button>
                            <p class="text-[10px] text-slate-400">پیش از اجرا از دیتابیس خود پشتیبان بگیرید.</p>
                        </div>
                    </section>
                @endif
            </div>

            {{-- ═══════════════════ TAB 5: SECURITY («امنیت») ═══════════════════ --}}
            <div x-show="tab === 'security'" class="animate-fade-in space-y-5 p-5 sm:p-6" role="tabpanel">

                <form wire:submit="saveSecurity" class="space-y-5">

                    {{-- ─────────── ۱) ربات‌گیر (کپچا) ─────────── --}}
                    <section class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800">
                        <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/50">
                            <x-icon name="shield" class="size-4.5 text-emerald-600 dark:text-emerald-400" />
                            <h3 class="text-[13px] font-bold">ربات‌گیر (کپچا)</h3>
                            <span class="ms-auto text-[10px] font-semibold text-slate-400">تشخیص انسان از ربات</span>
                        </div>
                        <div class="space-y-3 p-4">

                            {{-- master key --}}
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-gradient-to-l from-emerald-50/90 via-emerald-50/40 to-transparent p-3.5 dark:border-emerald-500/20 dark:from-emerald-500/10 dark:via-emerald-500/5 dark:to-transparent">
                                <span class="flex min-w-0 items-center gap-3">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-emerald-600/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                                        <x-icon name="shield" class="size-4.5" />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="flex items-center gap-2 text-[13px] font-bold">کلید اصلی کپچا <span class="rounded-md bg-emerald-100 px-1.5 py-0.5 text-[9px] font-black text-emerald-700 dark:bg-emerald-900 dark:text-emerald-300">کلید اصلی</span></span>
                                        <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-400">با خاموش‌کردن این کلید، کپچا در همه‌ی نقاط غیرفعال می‌شود</span>
                                    </span>
                                </span>
                                <label class="inline-flex shrink-0 cursor-pointer items-center">
                                    <input type="checkbox" class="peer sr-only" wire:model.live="captchaEnabled" aria-label="کلید اصلی کپچا">
                                    <span class="relative inline-flex h-6 w-11 items-center rounded-full bg-slate-300 transition-colors duration-300 after:absolute after:start-0.5 after:top-1/2 after:size-5 after:-translate-y-1/2 after:rounded-full after:bg-white after:shadow-md after:transition-all after:duration-300 peer-checked:bg-emerald-600 peer-checked:after:start-[calc(100%-1.375rem)] dark:bg-slate-700"></span>
                                </label>
                            </div>

                            {{-- six enforcement points --}}
                            @foreach (\App\Support\Captcha::CONTEXTS as $contextKey => $contextLabel)
                                <div class="grid grid-cols-1 items-center gap-2 rounded-xl border border-slate-200 p-3 sm:grid-cols-[1fr_auto_auto] sm:gap-3 dark:border-slate-800 @unless($captchaEnabled) opacity-50 @endunless">
                                    <div class="flex items-center justify-between gap-3 sm:justify-start">
                                        <span class="min-w-0 text-xs font-bold">{{ $contextLabel }}</span>
                                        <label class="inline-flex shrink-0 cursor-pointer items-center sm:hidden">
                                            <input type="checkbox" class="peer sr-only" wire:model="captchaContexts.{{ $contextKey }}" @disabled(!$captchaEnabled) aria-label="{{ $contextLabel }}">
                                            <span class="relative inline-flex h-6 w-10 items-center rounded-full bg-slate-300 transition-colors duration-300 after:absolute after:start-0.5 after:top-1/2 after:size-4.5 after:-translate-y-1/2 after:rounded-full after:bg-white after:shadow-md after:transition-all after:duration-300 peer-checked:bg-emerald-600 peer-checked:after:start-[calc(100%-1.3rem)] dark:bg-slate-700"></span>
                                        </label>
                                    </div>
                                    <label class="hidden shrink-0 cursor-pointer items-center sm:inline-flex">
                                        <input type="checkbox" class="peer sr-only" wire:model="captchaContexts.{{ $contextKey }}" @disabled(!$captchaEnabled) aria-label="{{ $contextLabel }}">
                                        <span class="relative inline-flex h-6 w-11 items-center rounded-full bg-slate-300 transition-colors duration-300 after:absolute after:start-0.5 after:top-1/2 after:size-5 after:-translate-y-1/2 after:rounded-full after:bg-white after:shadow-md after:transition-all after:duration-300 peer-checked:bg-emerald-600 peer-checked:after:start-[calc(100%-1.375rem)] dark:bg-slate-700"></span>
                                    </label>
                                    <select wire:model="captchaDrivers.{{ $contextKey }}" @disabled(!$captchaEnabled) aria-label="نوع کپچا — {{ $contextLabel }}"
                                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold shadow-sm focus:border-emerald-500 focus:bg-white focus:outline-none sm:w-44 dark:border-slate-700 dark:bg-slate-800">
                                        @foreach (\App\Support\Captcha::DRIVERS as $driverKey => $driverLabel)
                                            <option value="{{ $driverKey }}">{{ $driverLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    {{-- ─────────── ۲) کلیدهای کپچای ابری و پیچیدگی ریاضی ─────────── --}}
                    <section class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800">
                        <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/50">
                            <x-icon name="lock" class="size-4.5 text-emerald-600 dark:text-emerald-400" />
                            <h3 class="text-[13px] font-bold">کلیدهای کپچای ابری و پیچیدگی ریاضی</h3>
                            <span class="ms-auto text-[10px] font-semibold text-slate-400">hCaptcha · Cloudflare Turnstile · Google reCAPTCHA · کپچای ریاضی</span>
                        </div>
                        <div class="space-y-3 p-4">
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold" dir="ltr">Site Key — hCaptcha</label>
                                    <input type="text" dir="ltr" wire:model="captchaHcaptchaSiteKey" placeholder="10000000-ffff-ffff-ffff-000000000001"
                                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 font-mono text-xs shadow-sm focus:border-emerald-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold" dir="ltr">Secret Key — hCaptcha</label>
                                    <input type="text" dir="ltr" wire:model="captchaHcaptchaSecret" placeholder="0x0000000000000000000000000000000000000000"
                                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 font-mono text-xs shadow-sm focus:border-emerald-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold" dir="ltr">Site Key — Cloudflare Turnstile</label>
                                    <input type="text" dir="ltr" wire:model="captchaTurnstileSiteKey" placeholder="0x4AAAAAAA..."
                                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 font-mono text-xs shadow-sm focus:border-emerald-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold" dir="ltr">Secret Key — Cloudflare Turnstile</label>
                                    <input type="text" dir="ltr" wire:model="captchaTurnstileSecret" placeholder="0x4AAAAAAA..."
                                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 font-mono text-xs shadow-sm focus:border-emerald-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold" dir="ltr">Site Key — Google reCAPTCHA</label>
                                    <input type="text" dir="ltr" wire:model="captchaRecaptchaSiteKey" placeholder="6Lc_aaaaAAAAAF..."
                                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 font-mono text-xs shadow-sm focus:border-emerald-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold" dir="ltr">Secret Key — Google reCAPTCHA</label>
                                    <input type="text" dir="ltr" wire:model="captchaRecaptchaSecret" placeholder="6Lc_aaaaAAAAAF..."
                                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 font-mono text-xs shadow-sm focus:border-emerald-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                                </div>
                            </div>

                            <div class="rounded-xl border border-slate-200 p-3 dark:border-slate-800">
                                <label class="mb-1.5 block text-xs font-bold">پیچیدگی کپچای ریاضی — تعداد عملوند</label>
                                <select wire:model="captchaMathOperands"
                                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold shadow-sm focus:border-emerald-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                                    <option value="2">۲ عملوند — ساده (مثل ۷ + ۴)</option>
                                    <option value="3">۳ عملوند — با پرانتز (مثل (۷ + ۴) × ۵)</option>
                                    <option value="4">۴ عملوند — پیچیده (مثل (۷ + ۴) × ۵ − ۸)</option>
                                </select>
                                <p class="mt-1.5 text-[10px] leading-5 text-slate-400">عبارت به‌صورت SVG با ارقام فارسی و نویز رندر می‌شود؛ پاسخ یک‌بارمصرف با انقضای ۵ دقیقه است و هم ارقام فارسی و هم انگلیسی پذیرفته می‌شود.</p>
                            </div>

                            <div class="grid grid-cols-1 items-center gap-3 rounded-xl border border-slate-200 p-3 sm:grid-cols-[1fr_auto] dark:border-slate-800">
                                <div>
                                    <p class="text-xs font-bold">تلهٔ زمان — حداقل ثانیه‌ی پرکردن فرم (۰ = خاموش)</p>
                                    <p class="mt-1 text-[10px] leading-5 text-slate-400">ارسال سریع‌تر از این مقدار، رفتار ربات تلقی و رد می‌شود (صفر = غیرفعال)</p>
                                </div>
                                <input type="number" min="0" max="30" wire:model="securityTimeTrapSeconds"
                                       class="w-28 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-center text-xs shadow-sm focus:border-emerald-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                            </div>

                            <p class="rounded-xl bg-slate-50 p-3 text-[10px] leading-5 text-slate-400 dark:bg-slate-800/60">کلیدهای این بخش فقط وقتی استفاده می‌شوند که نوع کپچای نقطه‌ی موردنظر روی «hCaptcha / Cloudflare Turnstile / Google reCAPTCHA» گذاشته شده باشد. اگر کلید Secret خالی باشد یا Provider پاسخ ندهد، کپچا به‌طور خودکار به نسخهٔ تصویری/ریاضی خود میزبان سوییچ می‌شود تا هیچ نقطه‌ای بدون محافظ نماند.</p>
                        </div>
                    </section>

                    {{-- ─────────── ۳) هانی‌پات ─────────── --}}
                    <section class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800">
                        <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/50">
                            <x-icon name="eye-off" class="size-4.5 text-emerald-600 dark:text-emerald-400" />
                            <h3 class="text-[13px] font-bold">هانی‌پات</h3>
                        </div>
                        <div class="p-4">
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-3.5 dark:border-slate-800">
                                <span class="min-w-0">
                                    <span class="block text-[13px] font-bold">فعال‌بودن هانی‌پات</span>
                                    <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-400">فیلد مخفی‌ای که فقط ربات‌ها پر می‌کنند؛ پرشدنش به مسدودسازی IP منجر می‌شود</span>
                                </span>
                                <label class="inline-flex shrink-0 cursor-pointer items-center">
                                    <input type="checkbox" class="peer sr-only" wire:model="securityHoneypotEnabled" aria-label="فعال‌بودن هانی‌پات">
                                    <span class="relative inline-flex h-6 w-11 items-center rounded-full bg-slate-300 transition-colors duration-300 after:absolute after:start-0.5 after:top-1/2 after:size-5 after:-translate-y-1/2 after:rounded-full after:bg-white after:shadow-md after:transition-all after:duration-300 peer-checked:bg-emerald-600 peer-checked:after:start-[calc(100%-1.375rem)] dark:bg-slate-700"></span>
                                </label>
                            </div>
                        </div>
                    </section>

                    {{-- ─────────── ۴) تلهٔ ربات و مسدودسازی ─────────── --}}
                    <section class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800">
                        <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/50">
                            <x-icon name="shield-off" class="size-4.5 text-emerald-600 dark:text-emerald-400" />
                            <h3 class="text-[13px] font-bold">تلهٔ ربات و مسدودسازی</h3>
                            <span class="ms-auto text-[10px] font-semibold text-slate-400">ضد اسکنر و ربات مخرب</span>
                        </div>
                        <div class="space-y-3 p-4">

                            {{-- trap master --}}
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-gradient-to-l from-emerald-50/90 via-emerald-50/40 to-transparent p-3.5 dark:border-emerald-500/20 dark:from-emerald-500/10 dark:via-emerald-500/5 dark:to-transparent">
                                <span class="flex min-w-0 items-center gap-3">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-emerald-600/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                                        <x-icon name="shield-off" class="size-4.5" />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="flex items-center gap-2 text-[13px] font-bold">کلید اصلی تلهٔ ربات <span class="rounded-md bg-emerald-100 px-1.5 py-0.5 text-[9px] font-black text-emerald-700 dark:bg-emerald-900 dark:text-emerald-300">کلید اصلی</span></span>
                                        <span class="mt-0.5 block text-[11px] leading-5 text-slate-500 dark:text-slate-400">آدرس‌های تله‌ای مثل <span dir="ltr" class="font-mono">/wp-admin</span> و <span dir="ltr" class="font-mono">/.env</span> که هیچ انسانی بازدید نمی‌کند؛ یک لمس = مسدودی آی‌پی به مدت ۲۴ ساعت. با خاموش‌کردن آن، هیچ آی‌پی‌ای مسدود نمی‌شود و مسدودی‌های موجود هم فوراً بی‌اثر می‌شوند.</span>
                                    </span>
                                </span>
                                <label class="inline-flex shrink-0 cursor-pointer items-center">
                                    <input type="checkbox" class="peer sr-only" wire:model="securityBotTrapEnabled" aria-label="کلید اصلی تلهٔ ربات">
                                    <span class="relative inline-flex h-6 w-11 items-center rounded-full bg-slate-300 transition-colors duration-300 after:absolute after:start-0.5 after:top-1/2 after:size-5 after:-translate-y-1/2 after:rounded-full after:bg-white after:shadow-md after:transition-all after:duration-300 peer-checked:bg-emerald-600 peer-checked:after:start-[calc(100%-1.375rem)] dark:bg-slate-700"></span>
                                </label>
                            </div>

                            {{-- UA blocker --}}
                            <div class="space-y-2 rounded-xl border border-slate-200 p-3.5 dark:border-slate-800">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="min-w-0">
                                        <span class="block text-[13px] font-bold">مسدودکردن User-Agentهای مخرب</span>
                                        <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-400">خزنده‌های SEO و اسکریپت‌های شناخته‌شده با صفحهٔ «ربات مسدود شد» پاسخ می‌گیرند؛ موتورهای جستجوی اصلی مسدود نمی‌شوند.</span>
                                    </span>
                                    <label class="inline-flex shrink-0 cursor-pointer items-center">
                                        <input type="checkbox" class="peer sr-only" wire:model="botBlocking" aria-label="مسدودکردن ربات‌ها">
                                        <span class="relative inline-flex h-6 w-11 items-center rounded-full bg-slate-300 transition-colors duration-300 after:absolute after:start-0.5 after:top-1/2 after:size-5 after:-translate-y-1/2 after:rounded-full after:bg-white after:shadow-md after:transition-all after:duration-300 peer-checked:bg-emerald-600 peer-checked:after:start-[calc(100%-1.375rem)] dark:bg-slate-700"></span>
                                    </label>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold">لیست تکمیلی ربات‌ها (هر خط یک کلمه از User-Agent)</label>
                                    <textarea rows="2" dir="ltr" wire:model="botDenyList" placeholder="mycustombot&#10;weirdscraper"
                                              class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 font-mono text-xs shadow-sm focus:border-emerald-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                                    @error('botDenyList') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            {{-- blocked IPs list --}}
                            <div class="rounded-xl border border-slate-200 p-3.5 dark:border-slate-800">
                                <p class="mb-2 text-[13px] font-bold">آی‌پی‌های مسدودشده</p>
                                @php($blockedIps = $this->blockedIps())
                                @if (count($blockedIps) === 0)
                                    <div class="flex items-center justify-center gap-2 rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-5 text-xs font-semibold text-slate-400 dark:border-slate-700 dark:bg-slate-800/50">
                                        <x-icon name="circle-check" class="size-4" />
                                        هیچ آی‌پی مسدودشده‌ای وجود ندارد — همه‌چیز سالم است.
                                    </div>
                                @else
                                    <ul class="divide-y divide-slate-100 overflow-hidden rounded-xl border border-slate-200 dark:divide-slate-800 dark:border-slate-800">
                                        @foreach ($blockedIps as $blockedIp => $entry)
                                            <li wire:key="blocked-ip-{{ md5($blockedIp) }}" class="flex items-center justify-between gap-3 px-3 py-2.5">
                                                <span class="min-w-0">
                                                    <span dir="ltr" class="block font-mono text-xs font-bold">{{ $blockedIp }}</span>
                                                    <span class="block text-[10px] text-slate-400">{{ $entry['reason'] }} · {{ $entry['at'] }}</span>
                                                </span>
                                                <button type="button" wire:click="unblockIp('{{ $blockedIp }}')" wire:loading.attr="disabled" wire:target="unblockIp"
                                                        class="shrink-0 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-[10px] font-bold text-rose-600 transition hover:bg-rose-100 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300">
                                                    رفع مسدودی
                                                </button>
                                            </li>
                                        @endforeach
                                    </ul>
                                    <p class="mt-2 text-[10px] leading-5 text-slate-400">اگر رکورد را مستقیماً از دیتابیس حذف کنید، تا ۱۰ دقیقه مسدودی ممکن است باقی بماند (لیست در کش است). با دکمهٔ «رفع مسدودی» از همین‌جا، کش هم پاک می‌شود و آزادسازی فوراً اثر می‌کند. مسدودی‌ها هم به‌طور خودکار پس از ۲۴ ساعت می‌بَرند.</p>
                                @endif
                            </div>
                        </div>
                    </section>

                    {{-- ─────────── ۵) فیلتر آی‌پی پنل مدیریت ─────────── --}}
                    <section class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800">
                        <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/50">
                            <x-icon name="filter" class="size-4.5 text-emerald-600 dark:text-emerald-400" />
                            <h3 class="text-[13px] font-bold">فیلتر آی‌پی‌ها</h3>
                            <span class="ms-auto text-[10px] font-semibold text-slate-400">حد پنل مدیریت</span>
                        </div>
                        <div class="space-y-2 p-4">
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-amber-200 bg-gradient-to-l from-amber-50/90 via-amber-50/40 to-transparent p-3.5 dark:border-amber-500/20 dark:from-amber-500/10 dark:via-amber-500/5 dark:to-transparent">
                                <span class="min-w-0">
                                    <span class="flex items-center gap-2 text-[13px] font-bold">فیلتر ورود پنل مدیریت <span class="rounded-md bg-amber-100 px-1.5 py-0.5 text-[9px] font-black text-amber-700 dark:bg-amber-900 dark:text-amber-300">هشدار</span></span>
                                    <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-400">فیلد «لیست مجاز» زیر همان نقش را بازی می‌کند: فقط آی‌پی‌های لیست‌شده می‌توانند پنل مدیریت را باز کنند.</span>
                                </span>
                            </div>
                            <div class="flex gap-2">
                                <textarea rows="3" dir="ltr" wire:model="adminIpWhitelist" placeholder="5.190.24.8&#10;188.121.*.*"
                                          class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 font-mono text-xs shadow-sm focus:border-emerald-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                                <button type="button" wire:click="addMyIp"
                                        class="grid h-fit shrink-0 place-items-center gap-1 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[10px] font-bold text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                    <x-icon name="plus" class="size-3.5" />
                                    افزودن IP من
                                    <span class="font-mono" dir="ltr">{{ $this->currentIp() }}</span>
                                </button>
                            </div>
                            <p class="text-[10px] leading-5 text-slate-400">هر خط یک آی‌پی دقیق یا الگوی با ستاره (مثال: <span dir="ltr" class="font-mono">5.190.*.*</span>). <span class="font-bold text-rose-500">خالی یعنی بدون محدودیت.</span> پنل هرگز خودتان را قفل نمی‌کند: آی‌پی فعلی شما هنگام ذخیره بررسی می‌شود.</p>
                            @error('adminIpWhitelist') <p class="text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </section>

                    {{-- ─────────── ۶) قفل تلاش‌ها ─────────── --}}
                    <section class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800">
                        <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/50">
                            <x-icon name="lock" class="size-4.5 text-emerald-600 dark:text-emerald-400" />
                            <h3 class="text-[13px] font-bold">قفل تلاش‌ها</h3>
                            <span class="ms-auto text-[10px] font-semibold text-slate-400">ضد حمله‌ی brute-force</span>
                        </div>
                        <div class="space-y-3 p-4">

                            <div class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-gradient-to-l from-emerald-50/90 via-emerald-50/40 to-transparent p-3.5 dark:border-emerald-500/20 dark:from-emerald-500/10 dark:via-emerald-500/5 dark:to-transparent">
                                <span class="flex min-w-0 items-center gap-3">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-emerald-600/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                                        <x-icon name="lock" class="size-4.5" />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="flex items-center gap-2 text-[13px] font-bold">کلید اصلی قفل تلاش‌ها <span class="rounded-md bg-emerald-100 px-1.5 py-0.5 text-[9px] font-black text-emerald-700 dark:bg-emerald-900 dark:text-emerald-300">کلید اصلی</span></span>
                                        <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-400">با خاموش‌کردن آن، محدودیت تلاش در همه‌ی نقاط برداشته می‌شود (توصیه نمی‌شود)</span>
                                    </span>
                                </span>
                                <label class="inline-flex shrink-0 cursor-pointer items-center">
                                    <input type="checkbox" class="peer sr-only" wire:model.live="securityLockoutEnabled" aria-label="کلید اصلی قفل تلاش‌ها">
                                    <span class="relative inline-flex h-6 w-11 items-center rounded-full bg-slate-300 transition-colors duration-300 after:absolute after:start-0.5 after:top-1/2 after:size-5 after:-translate-y-1/2 after:rounded-full after:bg-white after:shadow-md after:transition-all after:duration-300 peer-checked:bg-emerald-600 peer-checked:after:start-[calc(100%-1.375rem)] dark:bg-slate-700"></span>
                                </label>
                            </div>

                            <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800">
                                <div class="grid grid-cols-3 gap-2 bg-slate-50 px-3 py-2.5 text-[11px] font-black text-slate-500 dark:bg-slate-800/50 dark:text-slate-400">
                                    <span>نقطه</span>
                                    <span class="text-center">سقف تلاش</span>
                                    <span class="text-center">پنجره (دقیقه)</span>
                                </div>
                                @foreach ([['admin', 'ورود مدیر', 'securityLockoutAdminMax', 'securityLockoutAdminMinutes'], ['customer', 'ورود مشتری', 'securityLockoutCustomerMax', 'securityLockoutCustomerMinutes'], ['comments', 'دیدگاه‌ها و بررسی‌ها', 'securityLockoutCommentsMax', 'securityLockoutCommentsMinutes']] as [$scope, $label, $maxField, $minField])
                                    <div wire:key="lockout-{{ $scope }}" class="grid grid-cols-3 items-center gap-2 border-t border-slate-100 px-3 py-2.5 dark:border-slate-800 @unless($securityLockoutEnabled) opacity-50 @endunless">
                                        <span class="text-xs font-bold">{{ $label }}</span>
                                        <input type="number" min="3" max="20" wire:model="{{ $maxField }}" @disabled(!$securityLockoutEnabled) aria-label="سقف تلاش — {{ $label }}"
                                               class="mx-auto w-20 rounded-xl border border-slate-200 bg-slate-50 px-2 py-2 text-center text-xs shadow-sm focus:border-emerald-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                                        <input type="number" min="1" max="120" wire:model="{{ $minField }}" @disabled(!$securityLockoutEnabled) aria-label="پنجره — {{ $label }}"
                                               class="mx-auto w-20 rounded-xl border border-slate-200 bg-slate-50 px-2 py-2 text-center text-xs shadow-sm focus:border-emerald-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                                    </div>
                                @endforeach
                            </div>

                            {{-- session lifetime (kept from the old security tab) --}}
                            <div class="grid grid-cols-1 items-center gap-3 rounded-xl border border-slate-200 p-3.5 sm:grid-cols-[1fr_auto] dark:border-slate-800">
                                <div>
                                    <p class="flex items-center gap-1.5 text-xs font-bold">
                                        <x-icon name="clock" class="size-4 text-emerald-600 dark:text-emerald-400" />
                                        مدت اعتبار ورود (نشست)
                                    </p>
                                    <p class="mt-1 text-[10px] leading-5 text-slate-400">پس از این مدت بی‌فعالیتی، کاربران به‌صورت خودکار از حساب خارج می‌شوند؛ مدت کوتاه‌تر امن‌تر است.</p>
                                </div>
                                <select wire:model="sessionLifetime"
                                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold shadow-sm focus:border-emerald-500 focus:bg-white focus:outline-none sm:w-40 dark:border-slate-700 dark:bg-slate-800">
                                    <option value="30">۳۰ دقیقه</option>
                                    <option value="60">۱ ساعت</option>
                                    <option value="120">۲ ساعت</option>
                                    <option value="240">۴ ساعت</option>
                                    <option value="480">۸ ساعت</option>
                                    <option value="720">۱۲ ساعت</option>
                                    <option value="1440">۲۴ ساعت</option>
                                </select>
                            </div>
                        </div>
                    </section>

                    {{-- ─────────── ۷) هدرهای امنیتی ─────────── --}}
                    <section class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800">
                        <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/50">
                            <x-icon name="shield" class="size-4.5 text-emerald-600 dark:text-emerald-400" />
                            <h3 class="text-[13px] font-bold">هدرهای امنیتی</h3>
                        </div>
                        <div class="space-y-3 p-4">
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-3.5 dark:border-slate-800">
                                <span class="min-w-0">
                                    <span class="flex items-center gap-2 text-[13px] font-bold">
                                        <x-icon name="globe" class="size-4 text-emerald-600 dark:text-emerald-400" />
                                        اجبار به اتصال امن (HTTPS)
                                    </span>
                                    <span class="mt-0.5 block text-[11px] leading-5 text-slate-500 dark:text-slate-400">همه‌ی بازدیدکنندگان به‌صورت خودکار به آدرس https هدایت می‌شوند — فقط با گواهی SSL نصب‌شده فعال کنید.</span>
                                </span>
                                <label class="inline-flex shrink-0 cursor-pointer items-center">
                                    <input type="checkbox" class="peer sr-only" wire:model="forceHttps" aria-label="اجبار به HTTPS">
                                    <span class="relative inline-flex h-6 w-11 items-center rounded-full bg-slate-300 transition-colors duration-300 after:absolute after:start-0.5 after:top-1/2 after:size-5 after:-translate-y-1/2 after:rounded-full after:bg-white after:shadow-md after:transition-all after:duration-300 peer-checked:bg-emerald-600 peer-checked:after:start-[calc(100%-1.375rem)] dark:bg-slate-700"></span>
                                </label>
                            </div>

                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-3.5 dark:border-slate-800">
                                <span class="min-w-0">
                                    <span class="flex items-center gap-2 text-[13px] font-bold">
                                        <x-icon name="code" class="size-4 text-emerald-600 dark:text-emerald-400" />
                                        هدرهای استاندارد امنیتی
                                    </span>
                                    <span class="mt-0.5 block font-mono text-[11px] leading-5 text-slate-500" dir="ltr">Permissions-Policy، X-Frame-Options، X-Content-Type-Options، Referrer-Policy</span>
                                </span>
                                <label class="inline-flex shrink-0 cursor-pointer items-center">
                                    <input type="checkbox" class="peer sr-only" wire:model="securityHeaders" aria-label="هدرهای استاندارد امنیتی">
                                    <span class="relative inline-flex h-6 w-11 items-center rounded-full bg-slate-300 transition-colors duration-300 after:absolute after:start-0.5 after:top-1/2 after:size-5 after:-translate-y-1/2 after:rounded-full after:bg-white after:shadow-md after:transition-all after:duration-300 peer-checked:bg-emerald-600 peer-checked:after:start-[calc(100%-1.375rem)] dark:bg-slate-700"></span>
                                </label>
                            </div>

                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-3.5 dark:border-slate-800">
                                <span class="min-w-0">
                                    <span class="flex items-center gap-2 text-[13px] font-bold">
                                        <x-icon name="shield" class="size-4 text-emerald-600 dark:text-emerald-400" />
                                        HSTS <span class="font-mono text-[10px] font-normal text-slate-400" dir="ltr">(Strict-Transport-Security)</span>
                                    </span>
                                    <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-400">مرورگر را مجبور می‌کند همیشه HTTPS — فقط روی اتصال امن ارسال می‌شود</span>
                                </span>
                                <label class="inline-flex shrink-0 cursor-pointer items-center">
                                    <input type="checkbox" class="peer sr-only" wire:model="securityHstsEnabled" aria-label="HSTS">
                                    <span class="relative inline-flex h-6 w-11 items-center rounded-full bg-slate-300 transition-colors duration-300 after:absolute after:start-0.5 after:top-1/2 after:size-5 after:-translate-y-1/2 after:rounded-full after:bg-white after:shadow-md after:transition-all after:duration-300 peer-checked:bg-emerald-600 peer-checked:after:start-[calc(100%-1.375rem)] dark:bg-slate-700"></span>
                                </label>
                            </div>
                        </div>
                    </section>

                    {{-- ─────────── ۸) ورود دومرحله‌ای مدیر (2FA) ─────────── --}}
                    <section class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800">
                        <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/50">
                            <x-icon name="smartphone" class="size-4.5 text-emerald-600 dark:text-emerald-400" />
                            <h3 class="text-[13px] font-bold">ورود دومرحله‌ای مدیر (2FA)</h3>
                            <span class="rounded-md bg-emerald-100 px-1.5 py-0.5 text-[9px] font-black text-emerald-700 dark:bg-emerald-900 dark:text-emerald-300">جدید</span>
                        </div>
                        <div class="space-y-3 p-4">

                            <div class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-gradient-to-l from-emerald-50/90 via-emerald-50/40 to-transparent p-3.5 dark:border-emerald-500/20 dark:from-emerald-500/10 dark:via-emerald-500/5 dark:to-transparent">
                                <span class="min-w-0">
                                    <span class="flex items-center gap-2 text-[13px] font-bold">فعال‌سازی ورود دومرحله‌ای</span>
                                    <span class="mt-0.5 block text-[11px] leading-5 text-slate-500 dark:text-slate-400">پس از ورودِ رمز، کد ۶ رقمی یک‌بارمصرف درخواست می‌شود (قفل ۵ تلاش در ۵ دقیقه، ارسال مجدد هر ۱ دقیقه).</span>
                                </span>
                                <label class="inline-flex shrink-0 cursor-pointer items-center">
                                    <input type="checkbox" class="peer sr-only" wire:model.live="adminTwoFactorEnabled" aria-label="فعال‌سازی ورود دومرحله‌ای">
                                    <span class="relative inline-flex h-6 w-11 items-center rounded-full bg-slate-300 transition-colors duration-300 after:absolute after:start-0.5 after:top-1/2 after:size-5 after:-translate-y-1/2 after:rounded-full after:bg-white after:shadow-md after:transition-all after:duration-300 peer-checked:bg-emerald-600 peer-checked:after:start-[calc(100%-1.375rem)] dark:bg-slate-700"></span>
                                </label>
                            </div>

                            <div class="rounded-xl border border-slate-200 p-3.5 dark:border-slate-800 @unless($adminTwoFactorEnabled) opacity-60 @endunless">
                                <p class="mb-2 text-xs font-bold">کانال ارسال کد</p>
                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                    @foreach ([['email', 'ایمیل', 'ایمیل ثبت‌شدهٔ مدیر', 'log-in'], ['sms', 'پیامک', 'شماره تلفن مدیر', 'phone'], ['both', 'هر دو', 'ایمیل + پیامک هم‌زمان', 'layers']] as [$value, $label, $hint, $icon])
                                        <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border p-3 transition {{ $adminTwoFactorChannel === $value
                                            ? 'border-emerald-500 bg-emerald-50 ring-1 ring-emerald-500/30 dark:border-emerald-500/40 dark:bg-emerald-950/30'
                                            : 'border-slate-200 bg-white hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800/60' }}">
                                            <input type="radio" class="sr-only" wire:model="adminTwoFactorChannel" value="{{ $value }}" @disabled(!$adminTwoFactorEnabled)>
                                            <span class="grid size-8 shrink-0 place-items-center rounded-lg {{ $adminTwoFactorChannel === $value
                                                ? 'bg-emerald-600 text-white'
                                                : 'bg-slate-100 text-slate-500 dark:bg-slate-700 dark:text-slate-300' }}">
                                                <x-icon name="{{ $icon }}" class="size-4" />
                                            </span>
                                            <span class="min-w-0">
                                                <span class="block text-xs font-bold">{{ $label }}</span>
                                                <span class="block text-[10px] text-slate-400">{{ $hint }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>

                                <div class="mt-3">
                                    <label class="mb-1.5 block text-xs font-semibold">شماره تلفن مدیر (برای کانال پیامک)</label>
                                    <input type="tel" dir="ltr" wire:model="adminTwoFactorPhone" placeholder="09123456789"
                                           class="w-full max-w-xs rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 font-mono text-xs shadow-sm focus:border-emerald-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                                    @error('adminTwoFactorPhone') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                                </div>

                                <p class="mt-3 flex items-start gap-1.5 text-[10px] leading-5 text-slate-400">
                                    <x-icon name="info" class="mt-0.5 size-3.5 shrink-0" />
                                    پیامک به «شماره تلفن مدیر» همین بخش ارسال می‌شود؛ کانال ایمیل از ایمیل ثبت‌شدهٔ هر مدیر استفاده می‌کند. اگر مقصد کانال انتخابی خالی باشد، کد ارسال نمی‌شود و ورود با پیام واضح متوقف می‌ماند.
                                </p>
                            </div>
                        </div>
                    </section>

                    <div class="flex items-center gap-3">
                        <button type="submit" wire:loading.attr="disabled"
                                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white shadow-md shadow-emerald-600/25 transition hover:bg-emerald-700 disabled:opacity-50">
                            <x-icon name="check" class="size-4" />
                            ذخیره تنظیمات امنیتی
                            <span wire:loading wire:target="saveSecurity" class="inline-block size-3.5 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                        </button>
                        <p class="text-[10px] text-slate-400">تغییرات بلافاصله روی سایت اعمال می‌شوند.</p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
    .ap-dev-tab {
        padding: 0.65rem 0.9rem;
        font-size: 0.78rem;
        font-weight: 700;
        color: #64748b;
        border-bottom: 2px solid transparent;
        transition: color .2s, border-color .2s, background .2s;
    }

    /* mobile: tabs wrap — chip look instead of the underline strip */
    @media (max-width: 639px) {
        .ap-dev-tab {
            flex: 1 1 40%;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            background: #f8fafc;
            text-align: center;
            padding: 0.6rem 0.5rem;
            font-size: 0.72rem;
            line-height: 1.6;
            white-space: normal;
        }
        .dark .ap-dev-tab { border-color: #1e293b; background: #0f172a80; }
        .ap-dev-tab.is-active {
            border-color: color-mix(in srgb, var(--ip-primary, #D62976) 45%, transparent);
            background: color-mix(in srgb, var(--ip-primary, #D62976) 12%, transparent);
        }
    }
    .ap-dev-tab:hover { color: #334155; }
    .dark .ap-dev-tab { color: #94a3b8; }
    .dark .ap-dev-tab:hover { color: #e2e8f0; }
    .ap-dev-tab.is-active {
        color: var(--ip-primary, #D62976);
        border-color: var(--ip-primary, #D62976);
        background: color-mix(in srgb, var(--ip-primary, #D62976) 7%, transparent);
    }
    [x-cloak] { display: none !important; }
</style>
