<div class="ip-fade-up space-y-5"
     x-data="{
         editOpen: $wire.editOpen,
         testOpen: $wire.testOpen,
         insertVar(el, name) {
             const v = '{'+name+'}';
             const s = el.selectionStart ?? el.value.length;
             const e = el.selectionEnd ?? el.value.length;
             el.value = el.value.slice(0, s) + v + el.value.slice(e);
             el.dispatchEvent(new Event('input'));
             el.focus();
             el.setSelectionRange(s + v.length, s + v.length);
         }
     }"
     x-on:keydown.escape.window="editOpen = false; testOpen = false; $wire.closeEdit(); $wire.closeTest()"
     x-on:baletpl-close-edit.window="editOpen = false"
     x-on:baletpl-close-test.window="testOpen = false">

    {{-- ── header ── --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-start gap-3">
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-primary-500 to-primary-700 text-white shadow-lg shadow-primary-600/30">
                <x-icon name="send" class="size-5" />
            </span>
            <div>
                <h1 class="text-base font-black">ربات بله</h1>
                <p class="mt-1 max-w-2xl text-[11px] leading-6 text-slate-500 dark:text-slate-400">
                    پیام‌های خودکار سیستم روی پیام‌رسان بله — دقیقاً همان رویدادها و متن‌هایی که در «قالب‌های پیامک» دارید؛ هر پیام کلید فعال/غیرفعال و متن ویرایش‌پذیر خودش را این‌جا دارد و تا وقتی متن را عوض نکنید، پیش‌فرض همان متن پیامک است. با ساخت یک ربات از @BotFather در بله و فعال‌کردن این قابلیت، همهٔ اعلان‌ها هم‌زمان با پیامک در گفتگوی شما هم می‌آیند.
                </p>
            </div>
        </div>
    </div>

    {{-- ═══════════════ ① connection card ═══════════════ --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-col gap-3 border-b border-dashed border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between dark:border-slate-700">
            <div class="flex items-center gap-3">
                <button type="button" wire:click="toggleEnabled" wire:loading.attr="disabled" wire:target="toggleEnabled"
                        role="switch" aria-checked="{{ $enabled ? 'true' : 'false' }}" aria-label="فعال بودن ربات بله"
                        class="flex h-6.5 w-12 shrink-0 items-center rounded-full px-1 transition {{ $enabled ? 'justify-end bg-emerald-500' : 'justify-start bg-slate-300 dark:bg-slate-700' }}">
                    <span class="inline-block size-5 rounded-full bg-white shadow"></span>
                </button>
                <div>
                    <div class="text-sm font-extrabold">{{ $enabled ? 'قابلیت ربات بله فعال است' : 'قابلیت ربات بله خاموش است' }}</div>
                    <div class="mt-0.5 text-[11px] text-slate-400">با روشن‌کردن این کلید، همهٔ پیام‌های فعالِ فهرست پایین در بله هم ارسال می‌شوند.</div>
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 self-start rounded-full px-3 py-1.5 text-[10.5px] font-black {{ $configured
                ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-300'
                : 'bg-amber-50 text-amber-600 dark:bg-amber-950/40 dark:text-amber-300' }}">
                <x-icon name="{{ $configured ? 'circle-check' : 'alert' }}" class="size-3.5" />
                {{ $configured ? 'اتصال کامل است' : 'اتصال ناقص — کلید، توکن یا شناسهٔ گفتگو تنظیم نشده' }}
            </span>
        </div>

        <div class="grid gap-4 p-5 lg:grid-cols-2">
            {{-- bot token — write-only secret --}}
            <div class="rounded-2xl border border-dashed border-primary-300 bg-primary-50/50 p-4 dark:border-primary-800 dark:bg-primary-950/30">
                <label class="block">
                    <span class="flex items-center justify-between text-[11px] font-extrabold text-primary-700 dark:text-primary-300">
                        کلید API ربات (توکن)
                        @if ($hasToken)
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[9px] font-black text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                <x-icon name="circle-check" class="size-3" />
                                ذخیره شده
                            </span>
                        @endif
                    </span>
                    <input type="password" wire:model="token" dir="ltr" placeholder="{{ $hasToken ? 'برای تغییر توکن، توکن تازه را وارد کنید' : '123456789:AAAAAAAAAAAA...' }}" autocomplete="new-password"
                           class="mt-2.5 w-full rounded-xl border border-primary-200 bg-white px-3 py-2.5 text-xs shadow-sm focus:border-primary-500 focus:outline-none dark:border-primary-800 dark:bg-slate-900">
                    @error('token') <span class="mt-1 block text-[10px] text-rose-500">{{ $message }}</span> @enderror
                </label>
                <p class="mt-2 text-[10px] leading-5 text-slate-500 dark:text-slate-400">
                    در بله با <span class="font-bold" dir="ltr">@BotFather</span> گفتگو کنید، یک ربات بسازید و توکن را این‌جا بگذارید. توکن برای امنیت پس از ذخیره نمایش داده نمی‌شود.
                </p>
            </div>

            {{-- chat id --}}
            <div class="rounded-2xl border border-dashed border-primary-300 bg-primary-50/50 p-4 dark:border-primary-800 dark:bg-primary-950/30">
                <label class="block">
                    <span class="text-[11px] font-extrabold text-primary-700 dark:text-primary-300">شناسهٔ گفتگو (Chat ID)</span>
                    <div class="mt-2.5 flex gap-2">
                        <input type="text" wire:model="chatId" dir="ltr" placeholder="123456789 یا -987654321 برای گروه"
                               class="w-full rounded-xl border border-primary-200 bg-white px-3 py-2.5 text-xs shadow-sm focus:border-primary-500 focus:outline-none dark:border-primary-800 dark:bg-slate-900">
                        <button type="button" wire:click="discoverChatId" wire:loading.attr="disabled" wire:target="discoverChatId"
                                class="shrink-0 whitespace-nowrap rounded-xl border border-primary-300 bg-white px-3 py-2.5 text-[11px] font-bold text-primary-600 transition hover:bg-primary-50 disabled:opacity-50 dark:border-primary-800 dark:bg-slate-900 dark:text-primary-300 dark:hover:bg-slate-800">
                            دریافت خودکار
                        </button>
                    </div>
                    @error('chatId') <span class="mt-1 block text-[10px] text-rose-500">{{ $message }}</span> @enderror
                </label>
                <p class="mt-2 text-[10px] leading-5 text-slate-500 dark:text-slate-400">
                    اول به ربات خودتان یک پیام بدهید و سپس «دریافت خودکار» را بزنید. پیام‌ها به همین گفتگو می‌آیند؛ برای گروه، ربات را در گروه اضافه کنید و همان‌جا «دریافت خودکار» را بزنید.
                </p>
            </div>
        </div>

        <div class="flex flex-col gap-3 border-t border-dashed border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between dark:border-slate-700">
            <div class="flex flex-1 items-center gap-2">
                <input type="text" wire:model="testText" placeholder="متن پیام آزمایشی… (نمونه: سلام، این یک پیام آزمایشی ربات بله است)"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
                <button type="button" wire:click="sendTest" wire:loading.attr="disabled" wire:target="sendTest"
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-primary-600 px-4 py-2.5 text-[11px] font-bold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 disabled:opacity-50">
                    <x-icon name="send" class="size-3.5" />
                    ارسال آزمایشی
                </button>
            </div>
            <button type="button" wire:click="saveConnection" wire:loading.attr="disabled" wire:target="saveConnection"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-gradient-to-l from-primary-500 to-primary-700 px-5 py-2.5 text-xs font-extrabold text-white shadow-lg shadow-primary-600/30 transition hover:from-primary-600 hover:to-primary-800 disabled:opacity-50">
                <span wire:loading wire:target="saveConnection" class="inline-block size-3.5 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                ذخیرهٔ اتصال
            </button>
        </div>

        {{-- last send status line --}}
        @if ($last !== null)
            @php $lastMeta = $last['ok']
                ? ['آخرین ارسال موفق', 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-300', 'circle-check']
                : ['آخرین ارسال ناموفق', 'bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:text-rose-300', 'alert']; @endphp
            <div class="flex flex-wrap items-center gap-2 border-t border-dashed border-slate-200 px-5 py-3 text-[10.5px] dark:border-slate-700">
                <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 font-black {{ $lastMeta[1] }}">
                    <x-icon name="{{ $lastMeta[2] }}" class="size-3" />
                    {{ $lastMeta[0] }}
                </span>
                <span class="text-slate-400">{{ \App\Support\JDate::dateTime(now()->setTimestamp($last['at'])) }}</span>
                @if ($last['text'])
                    <span class="truncate text-slate-400">— «{{ $last['text'] }}»</span>
                @endif
                @if (! $last['ok'] && $last['error'])
                    <span class="truncate font-bold text-rose-500" title="{{ $last['error'] }}">خطا: {{ $last['error'] }}</span>
                @endif
            </div>
        @endif
    </div>

    {{-- ═══════════════ ② messages grid ═══════════════ --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="flex items-center gap-2 text-sm font-extrabold">
                <x-icon name="megaphone" class="size-4 text-primary-500" />
                پیام‌های بله
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-black text-slate-500 dark:bg-slate-800 dark:text-slate-300">{{ \App\Support\Fmt::fa($templates->count()) }} پیام</span>
            </h2>
            <div class="relative sm:w-64">
                <x-icon name="search" class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                <input type="search" wire:model.live.debounce.400ms="search" placeholder="جستجوی پیام..."
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pe-3 ps-9 text-xs shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800">
            </div>
        </div>

        <div class="mt-4 grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
            @forelse ($templates as $tpl)
                <div class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md dark:border-slate-800 dark:bg-slate-900" wire:key="baletpl-{{ $tpl->id }}" wire:loading.class="opacity-70" wire:target="toggleTemplate({{ $tpl->id }})">
                    {{-- top row --}}
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2">
                            <button type="button" wire:click="toggleTemplate({{ $tpl->id }})" wire:loading.attr="disabled" wire:target="toggleTemplate({{ $tpl->id }})"
                                    role="switch" aria-checked="{{ $tpl->bale_enabled ? 'true' : 'false' }}" aria-label="{{ $tpl->bale_enabled ? 'غیرفعال کردن' : 'فعال کردن' }} {{ $tpl->title }} در بله"
                                    class="flex h-6 w-11 shrink-0 items-center rounded-full px-0.5 transition {{ $tpl->bale_enabled ? 'justify-end bg-emerald-500' : 'justify-start bg-slate-300 dark:bg-slate-700' }}">
                                <span class="inline-block size-5 rounded-full bg-white shadow"></span>
                            </button>
                            <h3 class="truncate text-sm font-extrabold">{{ $tpl->title }}</h3>
                        </div>
                        <span class="shrink-0 rounded-lg px-2 py-1 text-[9px] font-bold {{ $tpl->enabled
                            ? 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'
                            : 'bg-rose-50 text-rose-500 dark:bg-rose-950/40 dark:text-rose-300' }}"
                            title="{{ $tpl->enabled ? 'پیامک این رویداد فعال است' : 'پیامک این رویداد غیرفعال است — پیام بله مستقل است' }}">پیامک: {{ $tpl->enabled ? 'فعال' : 'خاموش' }}</span>
                    </div>

                    {{-- body preview --}}
                    <div class="mt-3 flex-1">
                        <p class="whitespace-pre-line rounded-2xl bg-slate-50 p-3.5 text-[11.5px] leading-6 text-slate-600 line-clamp-4 dark:bg-slate-800/60 dark:text-slate-300" dir="auto">
                            {{ (string) ($tpl->bale_body ?? $tpl->body) }}
                        </p>
                    </div>

                    {{-- state chips --}}
                    <div class="mt-3 flex flex-wrap items-center gap-1.5">
                        @if ((string) ($tpl->bale_body ?? '') !== '')
                            <span class="inline-flex items-center gap-1 rounded-md border border-primary-200 bg-primary-50 px-1.5 py-0.5 text-[9px] font-bold text-primary-600 dark:border-primary-900 dark:bg-primary-950/40 dark:text-primary-300">
                                <x-icon name="edit" class="size-3" />
                                متن اختصاصی بله
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[9px] font-bold text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">
                                <x-icon name="file-text" class="size-3" />
                                پیش‌فرض: متن پیامک
                            </span>
                        @endif
                        @foreach ($tpl->variables ?? [] as $var)
                            <code class="rounded-md border border-primary-200 bg-primary-50 px-1.5 py-0.5 text-[9px] font-bold text-primary-600 dark:border-primary-900 dark:bg-primary-950/40 dark:text-primary-300" dir="ltr">{ {{ $var }} }</code>
                        @endforeach
                    </div>

                    {{-- footer --}}
                    <div class="mt-4 flex items-center justify-between gap-2 border-t border-dashed border-slate-200 pt-3.5 dark:border-slate-700">
                        <span class="text-[10px] text-slate-400">آخرین ویرایش: {{ \App\Support\JDate::dateTime($tpl->updated_at) }}</span>
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="openEdit({{ $tpl->id }})" x-on:click="editOpen = true"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2 text-[11px] font-bold text-slate-500 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                                <x-icon name="edit" class="size-3.5" />
                                ویرایش
                            </button>
                            <button type="button" wire:click="openTest('{{ $tpl->key }}')" x-on:click="testOpen = true"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-primary-600 px-3.5 py-2 text-[11px] font-bold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700">
                                <x-icon name="send" class="size-3.5" />
                                تست
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 p-12 text-center md:col-span-2 2xl:col-span-3 dark:border-slate-700">
                    <x-icon name="megaphone" class="mx-auto size-10 text-slate-300" />
                    <p class="mt-3 text-xs font-bold text-slate-400">پیامی مطابق جستجو یافت نشد.</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- ═══════════════════ EDIT MODAL ═══════════════════ --}}
    <x-modal-panel open="$wire.editOpen" max-width="lg" labelledby="baletpl-edit-title"
                   close-js="__ipOpen = false; $wire.closeEdit()">

        <x-slot:header>
            <div class="flex items-center justify-between px-5 py-4">
                <h3 id="baletpl-edit-title" class="text-sm font-extrabold">ویرایش پیام بله — {{ $editTitle }}</h3>
                <button type="button" x-on:click="__ipOpen = false; $wire.closeEdit()"
                        class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بستن">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
        </x-slot:header>

        <div class="space-y-5 px-5 py-5">
                {{-- status + chips row --}}
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" wire:click="$toggle('editEnabled')" wire:loading.attr="disabled" wire:target="editEnabled"
                            role="switch" aria-checked="{{ $editEnabled ? 'true' : 'false' }}" aria-label="فعال بودن پیام در بله"
                            class="flex h-6.5 w-12 shrink-0 items-center rounded-full px-1 transition {{ $editEnabled ? 'justify-end bg-emerald-500' : 'justify-start bg-slate-300 dark:bg-slate-700' }}">
                        <span class="inline-block size-5 rounded-full bg-white shadow"></span>
                    </button>
                    <span class="text-xs font-extrabold {{ $editEnabled ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">{{ $editEnabled ? 'فعال در بله' : 'غیرفعال در بله' }}</span>
                    <code class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-400" dir="ltr">{{ $editKey }}</code>
                </div>

                {{-- body --}}
                <div>
                    <label class="mb-1.5 flex items-center justify-between">
                        <span class="text-[11px] font-bold text-slate-600 dark:text-slate-300">متن پیام در بله</span>
                        <span class="text-[10px] font-bold text-slate-400">{{ \App\Support\Fmt::fa(mb_strlen($editBody)) }} کاراکتر</span>
                    </label>
                    <textarea wire:model.live.debounce.300ms="editBody" rows="5" x-ref="bodyInput"
                              placeholder="خالی بگذارید تا دقیقاً متن پیامک استفاده شود"
                              class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs leading-6 shadow-sm focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                    @error('editBody') <span class="mt-1 block text-[10px] text-rose-500">{{ $message }}</span> @enderror

                    {{-- variables --}}
                    @php $editVars = $this->editVariables(); @endphp
                    @if (count($editVars) > 0)
                        <p class="mt-3 text-[11px] font-extrabold text-slate-600 dark:text-slate-300">متغیرهای قابل استفاده <span class="font-normal text-slate-400">(کلیک = درج در متن)</span></p>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($editVars as $var)
                                <button type="button" x-on:click="insertVar($refs.bodyInput, '{{ $var }}')"
                                        class="rounded-lg border border-primary-200 bg-primary-50 px-2.5 py-1 text-[10px] font-bold text-primary-600 transition hover:bg-primary-100 dark:border-primary-900 dark:bg-primary-950/40 dark:text-primary-300" dir="ltr">
                                    { {{ $var }} }
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- live preview --}}
                <div class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-800/60">
                    <p class="text-[11px] font-extrabold text-primary-600 dark:text-primary-300">پیش‌نمایش زنده (با داده نمونه):</p>
                    <p class="mt-2 whitespace-pre-line text-[11.5px] leading-6 text-slate-600 dark:text-slate-300" dir="auto">{{ $this->editPreview() }}</p>
                </div>

                <p class="rounded-2xl border border-dashed border-slate-300 p-3.5 text-[10.5px] leading-5 text-slate-500 dark:border-slate-700 dark:text-slate-400">
                    متن را خالی ذخیره کنید تا پیام دوباره از متن پیامک استفاده کند (پیش‌فرض). پیام بله مستقل از پیامک است: کلید پیامک هر رویداد در «قالب‌های پیامک» جدا از کلید همین فهرست است.
                </p>
            </div>

        <x-slot:footer>
            <div class="flex gap-2 px-5 py-4">
                <button type="button" wire:click="openTest('{{ $editKey }}', true)"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">
                    <x-icon name="send" class="size-3.5" />
                    ارسال آزمایشی
                </button>
                <button type="button" wire:click="saveTemplate" wire:loading.attr="disabled"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-primary-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 disabled:opacity-50">
                    <span wire:loading wire:target="saveTemplate" class="inline-block size-3.5 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                    ذخیره پیام
                </button>
            </div>
        </x-slot:footer>
    </x-modal-panel>

    {{-- ═══════════════════ TEST MODAL ═══════════════════ --}}
    <x-modal-panel open="$wire.testOpen" max-width="md" z-class="z-[80]" labelledby="baletpl-test-title"
                   close-js="__ipOpen = false; $wire.closeTest()">

        <x-slot:header>
            <div class="flex items-center justify-between px-5 py-4">
                <h3 id="baletpl-test-title" class="text-sm font-extrabold">تست پیام بله</h3>
                <button type="button" x-on:click="__ipOpen = false; $wire.closeTest()"
                        class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="بستن">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
        </x-slot:header>

        <div class="space-y-4 px-5 py-5">
                <div class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-800/60">
                    <p class="text-[11px] font-extrabold text-primary-600 dark:text-primary-300">این متن به گفتگوی تنظیم‌شده ارسال می‌شود (قابل ویرایش):</p>
                    <textarea wire:model="testText" rows="5" dir="auto"
                              class="mt-2.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-[11.5px] leading-6 shadow-sm focus:border-primary-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900"></textarea>
                    @error('testText') <span class="mt-1 block text-[10px] text-rose-500">{{ $message }}</span> @enderror
                </div>
                <p class="text-[10.5px] leading-5 text-slate-400">ارسال آزمایشی واقعی است و از توکن و شناسهٔ گفتگوی همین صفحه استفاده می‌کند.</p>
            </div>

        <x-slot:footer>
            <div class="px-5 py-4">
                <button type="button" wire:click="sendTemplateTest" wire:loading.attr="disabled"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-primary-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 disabled:opacity-50">
                    <span wire:loading wire:target="sendTemplateTest" class="inline-block size-3.5 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                    ارسال به بله
                </button>
            </div>
        </x-slot:footer>
    </x-modal-panel>
</div>
