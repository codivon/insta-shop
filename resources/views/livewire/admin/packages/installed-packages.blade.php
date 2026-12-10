<div class="ip-fade-up space-y-4"
     @if ($modules->contains(fn ($m) => $m->status === 'updating')) wire:poll.15s @endif>

    {{-- ── header ── --}}
    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-900">
        <div>
            <h2 class="flex items-center gap-2 text-base font-black">
                <x-icon name="package" class="size-5 text-primary-600 dark:text-primary-400" />
                پکیج‌های نصب‌شده
            </h2>
            <p class="mt-1 text-xs leading-6 text-slate-500 dark:text-slate-400">
                مدیریت پکیج‌های نصب‌شده — فعال/غیرفعال‌سازی، آپدیت و حذف کامل با تاریخچهٔ نصب.
            </p>
        </div>
        <a href="{{ route('admin.packages') }}" wire:navigate
           class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary-600 px-4 py-2.5 text-sm font-bold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700">
            <x-icon name="package" class="size-4" />
            بازار پکیج‌ها
        </a>
    </div>

    {{-- ── search ── --}}
    @if ($modules->isNotEmpty())
        <div class="relative">
            <x-icon name="search" class="pointer-events-none absolute end-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
            <input type="search" wire:model.live.debounce.400ms="search" placeholder="جستجوی پکیج نصب‌شده…"
                   class="w-full rounded-2xl border border-slate-200 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-primary-500 dark:border-slate-800 dark:bg-slate-900">
        </div>
    @endif

    {{-- ── list ── --}}
    <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        @if ($modules->isEmpty())
            <div class="flex flex-col items-center justify-center gap-3 px-4 py-14 text-center">
                <span class="grid size-14 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                    <x-icon name="package" class="size-7" />
                </span>
                <p class="text-sm font-bold">هنوز هیچ پکیجی نصب نشده است</p>
                <p class="max-w-sm text-xs leading-6 text-slate-400">از «بازار پکیج‌ها» پکیج موردنظر را انتخاب و نصب کنید.</p>
                <a href="{{ route('admin.packages') }}" wire:navigate class="mt-1 text-xs font-bold text-primary-600 underline underline-offset-4">رفتن به بازار</a>
            </div>
        @else
            <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach ($modules as $module)
                    <li wire:key="installed-{{ $module->id }}" class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                            <x-icon name="package" class="size-5 text-slate-400" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-bold">{{ $module->displayName() }}</p>
                                <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[9px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-400" dir="ltr">{{ $module->slug }}</span>
                                <span class="rounded-md bg-sky-100 px-1.5 py-0.5 text-[9px] font-black text-sky-700 dark:bg-sky-950 dark:text-sky-300">نسخه {{ \App\Support\Fmt::fa($module->version) }}</span>
                                @if ($module->status === 'updating')
                                    <span class="inline-flex items-center gap-1 rounded-md bg-sky-100 px-1.5 py-0.5 text-[9px] font-black text-sky-700 dark:bg-sky-950 dark:text-sky-300">
                                        <span class="size-1.5 animate-pulse rounded-full bg-sky-500"></span> در حال نصب/آپدیت…
                                    </span>
                                @elseif ($module->status === 'failed')
                                    <span class="rounded-md bg-rose-100 px-1.5 py-0.5 text-[9px] font-black text-rose-700 dark:bg-rose-950 dark:text-rose-300">ناموفق</span>
                                @endif
                                <span class="rounded-md px-1.5 py-0.5 text-[9px] font-black {{ $module->is_active
                                    ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'
                                    : 'bg-slate-100 text-slate-400 dark:bg-slate-800' }}">
                                    {{ $module->is_active ? 'فعال' : 'غیرفعال' }}
                                </span>
                                <span class="rounded-md bg-violet-100 px-1.5 py-0.5 text-[9px] font-bold text-violet-700 dark:bg-violet-950 dark:text-violet-300">لایسنس: {{ $module->licenseLabel() }}</span>
                            </div>
                            @if ($module->last_error)
                                <p class="mt-1 truncate text-[10px] text-rose-500">{{ $module->last_error }}</p>
                            @endif
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            {{-- active toggle --}}
                            <button type="button" wire:click="toggleActivation('{{ $module->slug }}')"
                                    class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors duration-300 {{ $module->is_active ? 'bg-emerald-600' : 'bg-slate-300 dark:bg-slate-700' }}"
                                    aria-label="{{ $module->is_active ? 'غیرفعال کردن' : 'فعال کردن' }} {{ $module->displayName() }}"
                                    title="{{ $module->is_active ? 'غیرفعال کردن' : 'فعال کردن' }}">
                                <span class="absolute start-0.5 top-1/2 size-5 -translate-y-1/2 rounded-full bg-white shadow-md transition-all duration-300 {{ $module->is_active ? 'start-[calc(100%-1.375rem)]' : '' }}"></span>
                            </button>
                            {{-- logs --}}
                            <button type="button" wire:click="openLogs('{{ $module->slug }}')"
                                    class="grid size-9 place-items-center rounded-xl border border-slate-200 text-slate-500 transition hover:border-primary-300 hover:text-primary-600 dark:border-slate-700 dark:text-slate-400"
                                    aria-label="تاریخچهٔ {{ $module->displayName() }}" title="تاریخچهٔ نصب و آپدیت">
                                <x-icon name="clock" class="size-4" />
                            </button>
                            {{-- uninstall --}}
                            <button type="button" wire:click="uninstall('{{ $module->slug }}')"
                                    wire:confirm="پکیج «{{ $module->displayName() }}» کامل حذف شود؟ جداول داده‌ای آن هم با حذف مواجه می‌شوند — این عمل بازگشت‌پذیر نیست."
                                    class="grid size-9 place-items-center rounded-xl border border-slate-200 text-slate-500 transition hover:border-rose-300 hover:text-rose-600 dark:border-slate-700 dark:text-slate-400"
                                    aria-label="حذف {{ $module->displayName() }}">
                                <x-icon name="trash" class="size-4" />
                            </button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- ── logs modal ── --}}
    @if ($showLogs && $logsSlug !== null)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 backdrop-blur-sm sm:items-center" wire:key="pkg-logs-modal">
            <div class="max-h-[80vh] w-full max-w-xl overflow-y-auto rounded-t-3xl bg-white p-5 shadow-2xl sm:rounded-3xl dark:bg-slate-900">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="flex items-center gap-2 text-base font-black">
                        <x-icon name="clock" class="size-4.5 text-primary-600" />
                        تاریخچهٔ پکیج
                    </h3>
                    <button type="button" wire:click="closeLogs" class="grid size-9 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بستن">
                        <x-icon name="x" class="size-5" />
                    </button>
                </div>

                @if ($logs->isEmpty())
                    <p class="py-8 text-center text-xs text-slate-400">تاریخچه‌ای ثبت نشده است.</p>
                @else
                    <ul class="space-y-2">
                        @foreach ($logs as $log)
                            <li wire:key="log-{{ $log->id }}" class="rounded-xl border border-slate-200 p-3 dark:border-slate-800">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-md px-1.5 py-0.5 text-[9px] font-black {{ match ($log->action) {
                                        'install' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
                                        'update' => 'bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300',
                                        'uninstall' => 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300',
                                        default => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
                                    } }}">{{ match ($log->action) {
                                        'install' => 'نصب', 'update' => 'آپدیت', 'uninstall' => 'حذف',
                                        'activate' => 'فعال‌سازی', 'deactivate' => 'غیرفعال‌سازی', default => $log->action,
                                    } }}</span>
                                    <span class="rounded-md px-1.5 py-0.5 text-[9px] font-black {{ match ($log->status) {
                                        'success' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
                                        'failed' => 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300',
                                        default => 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300',
                                    } }}">{{ match ($log->status) {
                                        'success' => 'موفق', 'failed' => 'ناموفق', default => 'در جریان',
                                    } }}</span>
                                    <span class="text-[10px] text-slate-400">{{ \App\Support\JDate::dateTime($log->created_at) }}</span>
                                    @if (filled($log->to_version))
                                        <span class="text-[10px] text-slate-400">نسخه {{ \App\Support\Fmt::fa($log->to_version) }}</span>
                                    @endif
                                </div>
                                @if (filled($log->message))
                                    <p class="mt-1.5 text-[11px] leading-5 text-slate-600 dark:text-slate-300">{{ $log->message }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    @endif
</div>
