<div class="space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-base font-extrabold">تنظیمات فروشگاه‌ها</h2>
            <p class="mt-1 text-xs text-slate-400">تایید خودکار فروشندگان، کمیسیون سراسری و کلید نردبان</p>
        </div>
        <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save"
                class="inline-flex items-center gap-2 rounded-xl bg-primary-600 px-5 py-2.5 text-xs font-extrabold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 active:scale-95 disabled:opacity-60">
            <x-icon name="check" class="size-4" />
            ذخیره تنظیمات
        </button>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        {{-- ── تایید خودکار فروشنده ── --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400">
                        <x-icon name="users" class="size-5" />
                    </span>
                    <div>
                        <h3 class="text-sm font-extrabold">تایید خودکار فروشنده</h3>
                        <p class="mt-1 text-[11px] leading-5 text-slate-400">
                            با روشن‌بودن این گزینه، فروشندگان تازه‌ثبت‌نام بدون صف تایید، مستقیماً فعال می‌شوند و فروشگاهشان بلافاصله برای مشتریان دیده می‌شود.
                        </p>
                    </div>
                </div>
                <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                    {{-- wire:model (نه live): ذخیره با دکمهٔ ذخیره؛ live کل صفحه را رندر مجدد می‌کرد (v0.48.0) --}}
                    <input type="checkbox" wire:model="autoApprove" class="peer sr-only">
                    <span class="h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-emerald-500 dark:bg-slate-700"></span>
                    <span class="absolute start-0.5 top-0.5 size-5 rounded-full bg-white shadow transition peer-checked:start-[1.375rem]"></span>
                </label>
            </div>

            <div class="mt-4 flex items-start gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 px-3 py-2.5 text-[10px] font-semibold leading-5 text-slate-500 dark:border-slate-700 dark:bg-slate-800/50 dark:text-slate-400">
                <x-icon name="info" class="mt-0.5 size-3.5 shrink-0 text-primary-500" />
                <span>حالت خاموش (پیش‌فرض): هر فروشنده جدید در صف «در انتظار تأیید» می‌ماند تا مدیر از پنل فروشندگان تأییدش کند.</span>
            </div>
        </div>

        {{-- ── اشتراک رایگان خودکار (v0.25.0) ── --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-violet-100 text-violet-600 dark:bg-violet-950/50 dark:text-violet-400">
                        <x-icon name="sparkles" class="size-5" />
                    </span>
                    <div>
                        <h3 class="text-sm font-extrabold">اشتراک رایگان خودکار</h3>
                        <p class="mt-1 text-[11px] leading-5 text-slate-400">
                            با روشن‌بودن این گزینه، هر فروشنده‌ای که تازه ثبت‌نام می‌کند، به‌طور خودکار «اشتراک رایگان» (اولین پلن فعال با قیمت صفر) را دریافت می‌کند و لازم نیست چیزی بخرد.
                        </p>
                    </div>
                </div>
                <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                    <input type="checkbox" wire:model="autoFreeSubscription" class="peer sr-only">
                    <span class="h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-violet-500 dark:bg-slate-700"></span>
                    <span class="absolute start-0.5 top-0.5 size-5 rounded-full bg-white shadow transition peer-checked:start-[1.375rem]"></span>
                </label>
            </div>

            <div class="mt-4 flex items-start gap-2 rounded-xl border border-dashed border-violet-300 bg-violet-50/70 px-3 py-2.5 text-[10px] font-semibold leading-5 text-violet-600 dark:border-violet-800 dark:bg-violet-950/20 dark:text-violet-300">
                <x-icon name="info" class="mt-0.5 size-3.5 shrink-0" />
                <span>
                    پلن رایگان از «پلن‌های اشتراک» خوانده می‌شود (اولین پلن فعال با قیمت ۰). اگر فروشنده اشتراک فعال داشته باشد، چیزی جایگزین نمی‌شود.
                </span>
            </div>
        </div>

        {{-- ── دورهٔ معرفی و آزمایشی + سقف منابع + وفاداری (v0.53.0) ── --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 lg:col-span-2">
            <div class="flex items-start gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-fuchsia-100 text-fuchsia-600 dark:bg-fuchsia-950/50 dark:text-fuchsia-400">
                    <x-icon name="rocket" class="size-5" />
                </span>
                <div>
                    <h3 class="text-sm font-extrabold">دورهٔ معرفی، آزمایشی و وفاداری</h3>
                    <p class="mt-1 text-[11px] leading-5 text-slate-400">
                        هر فروشندهٔ جدید به‌ترتیب اولویت یکی از این‌ها را می‌گیرد: «دورهٔ معرفی» (تا سهمیه)، بعد «آزمایشی»، بعد «اشتراک رایگان خودکار».
                    </p>
                </div>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                {{-- intro toggle --}}
                <div class="rounded-xl border border-slate-200 p-3.5 dark:border-slate-700 sm:col-span-2">
                    <label class="flex cursor-pointer items-center justify-between gap-3">
                        <span class="text-xs font-extrabold text-slate-700 dark:text-slate-200">دورهٔ معرفی مالونا (۹۰ روز رایگان اولین فروشگاه‌ها)</span>
                        <span class="relative inline-flex shrink-0 items-center">
                            <input type="checkbox" wire:model="introOfferEnabled" class="peer sr-only">
                            <span class="h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-emerald-500 dark:bg-slate-700"></span>
                            <span class="absolute start-0.5 top-0.5 size-5 rounded-full bg-white shadow transition peer-checked:start-[1.375rem]"></span>
                        </span>
                    </label>
                    <div class="mt-3 grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-[10px] font-bold text-slate-400">مدت دوره (روز)</label>
                            <input type="text" inputmode="numeric" wire:model.blur="introDays" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                            @error('introDays') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-[10px] font-bold text-slate-400">سهمیه (تعداد فروشگاه)</label>
                            <input type="text" inputmode="numeric" wire:model.blur="introSlots" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                            @error('introSlots') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-[10px] font-bold text-slate-400">آزمایشی جدیدها بعد از دورهٔ معرفی (روز — صفر = خاموش)</label>
                    <input type="text" inputmode="numeric" wire:model.blur="trialDays" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                    @error('trialDays') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-[10px] font-bold text-slate-400">یادآوری «فعال نبودن» فروشنده (روز — بین ۳ تا ۱۸۰)</label>
                    <input type="text" inputmode="numeric" wire:model.blur="nudgeInactiveDays" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                    @error('nudgeInactiveDays') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                </div>

                {{-- resource caps --}}
                <div class="rounded-xl border border-dashed border-amber-300 bg-amber-50/60 p-3.5 dark:border-amber-800 dark:bg-amber-950/20 sm:col-span-2">
                    <p class="text-xs font-extrabold text-amber-700 dark:text-amber-300">سقف منابع پرهزینهٔ دورهٔ رایگان</p>
                    <p class="mt-1 text-[10px] leading-5 text-amber-600/80 dark:text-amber-400/80">این سقف‌ها فقط برای فروشندگانی اعمال می‌شود که اشتراک فعالشان «رایگان» است (دورهٔ معرفی/آزمایشی یا پلن قیمت صفر) — برای کنترل هزینهٔ پیامک و فضا.</p>
                    <div class="mt-3 grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-[10px] font-bold text-slate-400">سقف پیامک روزانه فروشندهٔ رایگان (تعداد)</label>
                            <input type="text" inputmode="numeric" wire:model.blur="freeSmsDaily" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                            @error('freeSmsDaily') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-[10px] font-bold text-slate-400">سقف فضای ذخیره‌سازی (مگابایت)</label>
                            <input type="text" inputmode="numeric" wire:model.blur="freeStorageMb" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                            @error('freeStorageMb') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- loyalty --}}
                <div class="rounded-xl border border-slate-200 p-3.5 dark:border-slate-700 sm:col-span-2">
                    <label class="flex cursor-pointer items-center justify-between gap-3">
                        <span class="text-xs font-extrabold text-slate-700 dark:text-slate-200">تخفیف وفاداری (برای تمدیدهای بعد از سقف مشخص)</span>
                        <span class="relative inline-flex shrink-0 items-center">
                            <input type="checkbox" wire:model="loyaltyEnabled" class="peer sr-only">
                            <span class="h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-orange-500 dark:bg-slate-700"></span>
                            <span class="absolute start-0.5 top-0.5 size-5 rounded-full bg-white shadow transition peer-checked:start-[1.375rem]"></span>
                        </span>
                    </label>
                    <div class="mt-3 grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-[10px] font-bold text-slate-400">درصد تخفیف تمدید (۱ تا ۹۰)</label>
                            <input type="text" inputmode="numeric" wire:model.blur="loyaltyPercent" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                            @error('loyaltyPercent') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-[10px] font-bold text-slate-400">از چند تمدیدِ واقعی به بعد (شمارهٔ خرید)</label>
                            <input type="text" inputmode="numeric" wire:model.blur="loyaltyMinRenewals" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                            @error('loyaltyMinRenewals') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <p class="mt-2 text-[10px] leading-5 text-slate-400">مثلاً با «۲»: خرید اول و دوم بدون تخفیف، خرید سوم به بعد ٪۱۰ تخفیف می‌گیرد. تمدیدهای واقعی از کیف پول شمرده می‌شوند؛ اعطای دستی مدیر در وفاداری نقشی ندارد.</p>
                </div>
            </div>
        </div>

        {{-- ── کمیسیون سراسری ── --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 lg:col-span-2">
            <div class="flex items-start gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-600 dark:bg-amber-950/50 dark:text-amber-400">
                    <x-icon name="coins" class="size-5" />
                </span>
                <div>
                    <h3 class="text-sm font-extrabold">کمیسیون سراسری</h3>
                    <p class="mt-1 text-[11px] leading-5 text-slate-400">
                        از سهم هر فروشگاه در هر سفارش پرداخت‌شده کسر می‌شود. هزینهٔ ارسال و کد تخفیف هرگز مشمول کمیسیون نیستند.
                    </p>
                </div>
            </div>

            <div class="mt-4 space-y-3">
                <div class="grid grid-cols-2 gap-2" role="radiogroup" aria-label="نوع کمیسیون">
                    <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border p-3 text-xs font-extrabold transition {{ $commissionType === 'percent'
                        ? 'border-primary-500 bg-primary-50/70 ring-1 ring-primary-500/30 dark:border-primary-600 dark:bg-primary-950/30'
                        : 'border-slate-200 hover:border-primary-300 dark:border-slate-700' }}">
                        <input type="radio" value="percent" wire:model.live="commissionType" class="sr-only">
                        درصدی (٪)
                    </label>
                    <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border p-3 text-xs font-extrabold transition {{ $commissionType === 'fixed'
                        ? 'border-primary-500 bg-primary-50/70 ring-1 ring-primary-500/30 dark:border-primary-600 dark:bg-primary-950/30'
                        : 'border-slate-200 hover:border-primary-300 dark:border-slate-700' }}">
                        <input type="radio" value="fixed" wire:model.live="commissionType" class="sr-only">
                        مبلغ ثابت (تومان)
                    </label>
                </div>

                <div>
                    <label class="mb-1.5 block text-[11px] font-bold text-slate-500 dark:text-slate-400">
                        {{ $commissionType === 'percent' ? 'درصد کمیسیون (۰ تا ۱۰۰)' : 'مبلغ کمیسیون هر سفارش هر فروشگاه (تومان)' }}
                    </label>
                    <input type="text" inputmode="numeric" wire:model.blur="commissionValue" placeholder="0"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs font-semibold outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-800">
                    @error('commissionValue') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                </div>

                {{-- ── سقف کمیسیون (v0.46.0) — the commission NEVER exceeds this
                     ceiling regardless of its source (global rate, seller's
                     personal override or the active plan's override) ── --}}
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 dark:border-slate-700 dark:bg-slate-800/50">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h4 class="text-xs font-extrabold text-slate-700 dark:text-slate-200">سقف کمیسیون</h4>
                            <p class="mt-1 text-[10px] leading-5 text-slate-400">
                                هر نرخِ کمیسیون (درصدی، ثابت، اختصاصی فروشنده یا پلن اشتراک) بیش از این سقف باشد، به همین مقدار محدود می‌شود.
                            </p>
                        </div>
                        <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                            <input type="checkbox" wire:model.live="commissionCeilingEnabled" class="peer sr-only">
                            <span class="h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-amber-500 dark:bg-slate-700"></span>
                            <span class="absolute start-0.5 top-0.5 size-5 rounded-full bg-white shadow transition peer-checked:start-[1.375rem]"></span>
                            <span class="sr-only">فعال بودن سقف کمیسیون</span>
                        </label>
                    </div>

                    @if ($commissionCeilingEnabled)
                        <div class="mt-3">
                            <label class="mb-1.5 block text-[11px] font-bold text-slate-500 dark:text-slate-400">
                                مبلغ سقف کمیسیون (تومان)
                            </label>
                            <input type="text" inputmode="numeric" wire:model.blur="commissionCeiling" placeholder="50000"
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold outline-none transition focus:border-amber-400 dark:border-slate-700 dark:bg-slate-800">
                            <p class="mt-1.5 text-[10px] font-medium leading-4 text-slate-400 dark:text-slate-500">
                                حداکثر کمیسیون قابل کسر از هر فروشنده به تومان — مثلاً ۵۰٬۰۰۰ یعنی از هر فروشگاه در هر سفارش بیش از ۵۰ هزار تومان کمیسیون برداشته نمی‌شود.
                            </p>
                            @error('commissionCeiling') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    @else
                        <p class="mt-2 flex items-start gap-2 rounded-lg bg-slate-100/80 px-3 py-2 text-[10px] font-semibold leading-5 text-slate-500 dark:bg-slate-900/60 dark:text-slate-400">
                            <x-icon name="info" class="mt-0.5 size-3.5 shrink-0 text-amber-500" />
                            <span>سقف خاموش است (پیش‌فرض) — کمیسیون به‌صورت کامل طبق نرخ‌های فعلی کسر می‌شود. با روشن‌کردن سقف، مبلغ مجاز را تعیین کنید.</span>
                        </p>
                    @endif
                </div>

                <p class="rounded-xl bg-slate-50 px-3 py-2.5 text-[10px] font-semibold leading-5 text-slate-500 dark:bg-slate-800/50 dark:text-slate-400">
                    پیش‌فرض صفر است. اولویت نهایی: کمیسیون اختصاصی فروشنده ← کمیسیون پلن اشتراک فعال ← همین نرخ سراسری.
                </p>
            </div>
        </div>

        {{-- ── نردبان: فقط کلید روشن/خاموش (v0.24.0) ── --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 lg:col-span-2">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-orange-100 text-orange-600 dark:bg-orange-950/50 dark:text-orange-400">
                        <x-icon name="rocket" class="size-5" />
                    </span>
                    <div>
                        <h3 class="text-sm font-extrabold">نردبان (نمایش در صدر صفحهٔ اول)</h3>
                        <p class="mt-1 text-[11px] leading-5 text-slate-400">
                            با روشن‌بودن این کلید، بخش نردبان در پنل فروشنده ظاهر می‌شود و فروشنده می‌تواند از بین «طرح‌های نردبان» یکی را بخرد (پرداخت از کیف پول). با خاموش‌کردن آن، بخش نردبان در پنل فروشنده کلاً نمایش داده نمی‌شود.
                        </p>
                    </div>
                </div>
                <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                    <input type="checkbox" wire:model="bumpEnabled" class="peer sr-only">
                    <span class="h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-orange-500 dark:bg-slate-700"></span>
                    <span class="absolute start-0.5 top-0.5 size-5 rounded-full bg-white shadow transition peer-checked:start-[1.375rem]"></span>
                </label>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-dashed border-orange-300 bg-orange-50/70 px-3 py-2.5 text-[10px] font-semibold leading-5 text-orange-700 dark:border-orange-800 dark:bg-orange-950/20 dark:text-orange-300">
                <span class="flex items-start gap-2">
                    <x-icon name="info" class="mt-0.5 size-3.5 shrink-0" />
                    <span>قیمت‌ها و مدت‌ها از صفحهٔ «طرح‌های نردبان» خوانده می‌شود — مثلاً «۱۰ روزه، ۱۵۰٬۰۰۰ تومان». آنجا طرح جدید بسازید.</span>
                </span>
                <a href="{{ route('admin.bump.plans') }}"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-orange-600 px-3 py-2 text-[10px] font-extrabold text-white shadow-sm transition hover:bg-orange-700">
                    <x-icon name="rocket" class="size-3.5" />
                    مدیریت طرح‌های نردبان
                </a>
            </div>
        </div>

        {{-- ── دریافت مدارک و مجوزها — احراز هویت فروشنده (v0.84.0 · لحظه‌ای در v0.85.0) ── --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 lg:col-span-2">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-teal-100 text-teal-600 dark:bg-teal-950/50 dark:text-teal-400">
                        <x-icon name="shield-check" class="size-5" />
                    </span>
                    <div>
                        <h3 class="text-sm font-extrabold">دریافت مدارک و مجوزها (احراز هویت فروشنده)</h3>
                        <p class="mt-1 text-[11px] leading-5 text-slate-400">
                            با روشن‌بودن این گزینه، گامِ «تکمیل پروفایل» به‌عنوان قدم اولِ چک‌لیست راه‌اندازی پنل فروشنده اضافه می‌شود و فروشنده باید اطلاعاتی که شما تعیین می‌کنید را وارد یا آپلود کند تا شما از پنل فروشندگان هویتش را تأیید یا رد کنید.
                        </p>
                    </div>
                </div>
                <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                    <input type="checkbox" wire:model.live="verificationEnabled" class="peer sr-only">
                    <span class="h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-teal-500 dark:bg-slate-700"></span>
                    <span class="absolute start-0.5 top-0.5 size-5 rounded-full bg-white shadow transition peer-checked:start-[1.375rem]"></span>
                </label>
            </div>

            @if ($verificationEnabled)
                {{-- ── فیلدهای اطلاعات شخصی — ذخیرهٔ لحظه‌ای ── --}}
                <div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4 class="flex items-center gap-2 text-xs font-extrabold text-slate-800 dark:text-slate-100">
                            <x-icon name="user" class="size-4 text-teal-500" />
                            اطلاعات شخصی
                        </h4>
                        <span class="inline-flex items-center gap-1 rounded-full bg-teal-50 px-2 py-1 text-[9px] font-black text-teal-700 dark:bg-teal-950/40 dark:text-teal-300">
                            <span wire:loading wire:target="verificationPersonal" class="size-2.5 animate-spin rounded-full border border-teal-400 border-t-transparent"></span>
                            ذخیرهٔ خودکار
                        </span>
                    </div>
                    <p class="mt-1 text-[10px] leading-5 text-slate-400">
                        چهار فیلد پایه همیشه در صفحهٔ «اطلاعات شخصی» فروشنده هست؛ فقط تعیین کنید کدام‌ها اجباری باشند — هر کلید همان لحظه ذخیره می‌شود.
                    </p>
                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                        @foreach (\App\Support\SellerIdentity::PERSONAL_FIELDS as $key => $label)
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-3 transition dark:border-slate-700 dark:bg-slate-900" wire:key="pf-{{ $key }}">
                                <div class="flex items-center gap-2.5">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-lg {{ ($verificationPersonal[$key] ?? false) ? 'bg-teal-50 text-teal-600 dark:bg-teal-950/50 dark:text-teal-300' : 'bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500' }}">
                                        <x-icon name="{{ \App\Support\SellerIdentity::PERSONAL_FIELD_ICONS[$key] ?? 'user' }}" class="size-4" />
                                    </span>
                                    <div>
                                        <div class="text-xs font-extrabold text-slate-700 dark:text-slate-200">{{ $label }}</div>
                                        <div class="mt-0.5 text-[9px] font-black {{ ($verificationPersonal[$key] ?? false) ? 'text-teal-600 dark:text-teal-400' : 'text-slate-400 dark:text-slate-500' }}">
                                            {{ ($verificationPersonal[$key] ?? false) ? 'اجباری' : 'اختیاری' }}
                                        </div>
                                    </div>
                                </div>
                                <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                                    <input type="checkbox" wire:model.live="verificationPersonal.{{ $key }}" class="peer sr-only">
                                    <span class="h-5.5 w-10 rounded-full bg-slate-200 transition peer-checked:bg-teal-500 dark:bg-slate-700"></span>
                                    <span class="absolute start-0.5 top-0.5 size-4.5 rounded-full bg-white shadow transition peer-checked:start-[1.375rem]"></span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- ── مدارک و مجوزها ── --}}
                <div class="mt-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4 class="flex items-center gap-2 text-xs font-extrabold text-slate-800 dark:text-slate-100">
                            <x-icon name="file-text" class="size-4 text-teal-500" />
                            مدارک و مجوزها
                        </h4>
                        <button type="button" wire:click="saveDocuments" wire:loading.attr="disabled" wire:target="saveDocuments"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-teal-600 px-3.5 py-2 text-[10px] font-extrabold text-white shadow-sm transition hover:bg-teal-700 active:scale-95 disabled:opacity-60">
                            <span wire:loading wire:target="saveDocuments" class="size-3 animate-spin rounded-full border border-white/40 border-t-white"></span>
                            <span wire:loading.remove wire:target="saveDocuments"><x-icon name="check" class="size-3.5" /></span>
                            ذخیرهٔ مدارک
                        </button>
                    </div>
                    <p class="mt-1 text-[10px] leading-5 text-slate-400">
                        هر چیزی که از فروشنده می‌خواهید وارد یا آپلود کند اینجا اضافه کنید — بر اساس تایپِ هر مورد، در پنل فروشنده اعتبارسنجی می‌شود (موبایل با الگوی ۰۹…، ایمیل معتبر، لینک معتبر، فقط عدد و تصویر تا ۴ مگابایت).
                    </p>

                    <div class="mt-3 space-y-2">
                        @forelse ($verificationDocuments as $index => $doc)
                            @php
                                // v0.95.0 — ردیفِ پیش‌فرضِ «عکس سلفی با کارت ملی»:
                                // تایپش قفل است، حذف ندارد و با بجِ «پیش‌فرض» متمایز می‌شود
                                $isSelfieRow = ($doc['id'] ?? '') === \App\Support\SellerIdentity::SELFIE_FIELD_ID;
                            @endphp
                            <div wire:key="doc-{{ $doc['id'] ?? $index }}" class="rounded-xl border {{ $isSelfieRow ? 'border-violet-200 dark:border-violet-900' : 'border-slate-200 dark:border-slate-700' }} bg-white p-3 dark:bg-slate-900">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-lg {{ $isSelfieRow ? 'bg-violet-100 text-violet-600 dark:bg-violet-950/50 dark:text-violet-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }} sm:order-1">
                                        <x-icon name="{{ \App\Support\SellerIdentity::typeIcon($doc['type'] ?? 'text') }}" class="size-4" />
                                    </span>
                                    <input type="text" wire:model.blur="verificationDocuments.{{ $index }}.label" placeholder="عنوان مورد"
                                           class="h-10 w-full min-w-0 flex-1 rounded-lg border border-slate-200 bg-white px-3 text-xs font-bold outline-none transition focus:border-teal-400 focus:ring-4 focus:ring-teal-500/10 dark:border-slate-700 dark:bg-slate-900 sm:order-2">
                                    <div class="flex items-center gap-2 sm:order-3">
                                        @if ($isSelfieRow)
                                            <span class="shrink-0 rounded-full bg-violet-100 px-2.5 py-1.5 text-[9px] font-black text-violet-700 dark:bg-violet-950/50 dark:text-violet-300">پیش‌فرض</span>
                                        @endif
                                        <select wire:model="verificationDocuments.{{ $index }}.type" @disabled($isSelfieRow)
                                                class="h-10 w-full rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-bold outline-none transition focus:border-teal-400 dark:border-slate-700 dark:bg-slate-900 sm:w-44 {{ $isSelfieRow ? 'cursor-not-allowed opacity-60' : '' }}">
                                            @foreach (\App\Support\SellerIdentity::FIELD_TYPES as $typeKey => $typeLabel)
                                                <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-2 sm:px-1">
                                    <label class="flex cursor-pointer items-center gap-2">
                                        <span class="relative inline-flex items-center">
                                            <input type="checkbox" wire:model="verificationDocuments.{{ $index }}.required" class="peer sr-only">
                                            <span class="h-5 w-9 rounded-full bg-slate-200 transition peer-checked:bg-teal-500 dark:bg-slate-700"></span>
                                            <span class="absolute start-0.5 top-0.5 size-4 rounded-full bg-white shadow transition peer-checked:start-[1.125rem]"></span>
                                        </span>
                                        <span class="text-[10px] font-extrabold {{ ($doc['required'] ?? false) ? 'text-teal-600 dark:text-teal-400' : 'text-slate-500 dark:text-slate-400' }}">اجباری</span>
                                    </label>
                                    <label class="flex cursor-pointer items-center gap-2">
                                        <span class="relative inline-flex items-center">
                                            <input type="checkbox" wire:model="verificationDocuments.{{ $index }}.active" class="peer sr-only">
                                            <span class="h-5 w-9 rounded-full bg-slate-200 transition peer-checked:bg-primary-500 dark:bg-slate-700"></span>
                                            <span class="absolute start-0.5 top-0.5 size-4 rounded-full bg-white shadow transition peer-checked:start-[1.125rem]"></span>
                                        </span>
                                        <span class="text-[10px] font-extrabold {{ ($doc['active'] ?? true) ? 'text-primary-600 dark:text-primary-400' : 'text-slate-500 dark:text-slate-400' }}">فعال</span>
                                    </label>
                                    <button type="button" @if ($isSelfieRow) disabled @else wire:click="removeDocument({{ $index }})" @endif wire:loading.attr="disabled" wire:target="removeDocument"
                                            class="ms-auto grid size-8 place-items-center rounded-lg border border-rose-200 bg-rose-50 text-rose-600 transition hover:bg-rose-100 disabled:cursor-not-allowed disabled:opacity-40 dark:border-rose-900 dark:bg-rose-950/30 dark:text-rose-400"
                                            title="{{ $isSelfieRow ? 'این مورد پیش‌فرض است و حذف نمیشود — با کلید «فعال» مخفی کنید' : 'حذف مورد' }}">
                                        <x-icon name="{{ $isSelfieRow ? 'lock' : 'trash' }}" class="size-3.5" />
                                    </button>
                                </div>
                                @error('verificationDocuments.'.$index.'.label') <p class="mt-1 text-[10px] font-bold text-rose-500 sm:px-1">{{ $message }}</p> @enderror
                                @error('verificationDocuments.'.$index.'.type') <p class="mt-1 text-[10px] font-bold text-rose-500 sm:px-1">{{ $message }}</p> @enderror
                            </div>
                        @empty
                            <div class="rounded-xl border border-dashed border-slate-300 bg-white/70 px-3 py-5 text-center text-[11px] font-semibold leading-5 text-slate-400 dark:border-slate-700 dark:bg-slate-900/60">
                                هنوز موردی اضافه نشده — مثلاً «تصویر کد ملی» با تایپ تصویر، «شماره دوم» با تایپ موبایل یا «اینستاگرام فروشگاه» با تایپ لینک اضافه کنید.
                            </div>
                        @endforelse
                    </div>

                    {{-- افزودن مورد جدید — چیدمانِ موبایل‌محور: عنوان همیشه تمام‌عرض --}}
                    <div class="mt-3 rounded-2xl border border-primary-200 bg-primary-50/60 p-3.5 dark:border-primary-900 dark:bg-primary-950/25">
                        <div class="flex items-center gap-2 text-[11px] font-extrabold text-slate-700 dark:text-slate-200">
                            <x-icon name="plus" class="size-3.5 text-primary-500" />
                            افزودن مورد جدید
                        </div>
                        <div class="mt-2.5 grid gap-2.5">
                            <div>
                                <label class="mb-1 block text-[10px] font-bold text-slate-400">عنوان مورد</label>
                                <input type="text" wire:model="newDocLabel" placeholder="مثلاً تصویر کد ملی یا شماره دوم"
                                       class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-[13px] font-bold outline-none transition focus:border-primary-400 focus:ring-4 focus:ring-primary-500/10 dark:border-slate-700 dark:bg-slate-900">
                                @error('newDocLabel') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                            </div>
                            <div class="flex items-end gap-2.5">
                                <div class="min-w-0 flex-1">
                                    <label class="mb-1 block text-[10px] font-bold text-slate-400">تایپ</label>
                                    <select wire:model="newDocType"
                                            class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-[13px] font-bold outline-none transition focus:border-primary-400 dark:border-slate-700 dark:bg-slate-900">
                                        @foreach (\App\Support\SellerIdentity::FIELD_TYPES as $typeKey => $typeLabel)
                                            <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <label class="flex h-11 shrink-0 cursor-pointer items-center gap-2">
                                    <span class="relative inline-flex items-center">
                                        <input type="checkbox" wire:model="newDocRequired" class="peer sr-only">
                                        <span class="h-5 w-9 rounded-full bg-slate-200 transition peer-checked:bg-teal-500 dark:bg-slate-700"></span>
                                        <span class="absolute start-0.5 top-0.5 size-4 rounded-full bg-white shadow transition peer-checked:start-[1.125rem]"></span>
                                    </span>
                                    <span class="text-[10px] font-extrabold text-slate-600 dark:text-slate-300">اجباری</span>
                                </label>
                                <button type="button" wire:click="addDocument" wire:loading.attr="disabled" wire:target="addDocument"
                                        class="inline-flex h-11 shrink-0 items-center justify-center gap-1.5 rounded-xl bg-primary-600 px-4 text-[11px] font-extrabold text-white shadow-sm transition hover:bg-primary-700 active:scale-95 disabled:opacity-60">
                                    <x-icon name="plus" class="size-3.5" />
                                    افزودن
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- v0.95.0 — متنِ راهنمای «عکس سلفی با کارت ملی»: در پنل فروشنده، بالای فیلدِ
                         سلفی یک بنرِ «راهنمای گرفتن عکس سلفی را حتما بخوانید» می‌آید که با ضربه
                         رویش، مودالِ راهنما (از پایین) با همین متن + تصویرِ نمونه باز می‌شود.
                         متنِ پیش‌فرض ثابتِ کد است؛ اینجا می‌توانید ویرایشش کنید — خالی‌کردن یعنی برگشت به پیش‌فرض. --}}
                    <div class="mt-3 rounded-2xl border border-violet-200 bg-violet-50/50 p-4 dark:border-violet-900 dark:bg-violet-950/20">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h4 class="flex items-center gap-2 text-xs font-extrabold text-slate-800 dark:text-slate-100">
                                <x-icon name="help-circle" class="size-4 text-violet-500" />
                                راهنمای «عکس سلفی با کارت ملی»
                            </h4>
                            <span class="inline-flex items-center gap-1 rounded-full bg-violet-100 px-2 py-1 text-[9px] font-black text-violet-700 dark:bg-violet-950/50 dark:text-violet-300">
                                در مودالِ راهنمای پنل فروشنده نمایش داده می‌شود
                            </span>
                        </div>
                        <textarea wire:model.blur="selfieGuideText" rows="10"
                                  placeholder="متن پیش‌فرض کد — برای ویرایش بنویسید؛ خالی بگذارید تا متن پیش‌فرض استفاده شود"
                                  class="mt-2 w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-[12px] font-semibold leading-6 outline-none transition focus:border-violet-400 focus:ring-4 focus:ring-violet-500/10 dark:border-slate-700 dark:bg-slate-900">{{ old('selfieGuideText', $selfieGuideText) }}</textarea>
                        <div class="mt-2 flex items-center justify-between gap-2">
                            <p class="text-[9px] leading-4 text-slate-400">با دکمهٔ «ذخیرهٔ مدارک» همان بالا ذخیره می‌شود — متنِ خالی یعنی متنِ پیش‌فرض.</p>
                        </div>
                        @error('selfieGuideText') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="mt-3 flex items-start gap-2 rounded-xl border border-dashed border-teal-300 bg-teal-50/70 px-3 py-2.5 text-[10px] font-semibold leading-5 text-teal-700 dark:border-teal-800 dark:bg-teal-950/20 dark:text-teal-300">
                        <x-icon name="info" class="mt-0.5 size-3.5 shrink-0" />
                        <span>
                            وضعیت احراز هر فروشنده در «فروشندگان ← صفحهٔ فروشنده» دیده می‌شود؛ تایید یا رد شما به‌صورت اعلان به فروشنده می‌رسد. پس از تأیید، نشان «هویت فروشنده احراز شده» روی صفحهٔ فروشگاهش برای مشتریان نمایش داده می‌شود.
                        </span>
                    </div>
                </div>
            @else
                <div class="mt-4 flex items-start gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 px-3 py-2.5 text-[10px] font-semibold leading-5 text-slate-500 dark:border-slate-700 dark:bg-slate-800/50 dark:text-slate-400">
                    <x-icon name="info" class="mt-0.5 size-3.5 shrink-0 text-teal-500" />
                    <span>حالت خاموش (پیش‌فرض): صفحهٔ «اطلاعات شخصی» و گام «تکمیل پروفایل» در پنل فروشنده نمایش داده نمی‌شوند. با روشن‌کردن، فیلدهای اطلاعات شخصی و مدارک را همین‌جا تعیین کنید.</span>
                </div>
            @endif
        </div>

        {{-- ── استعلام‌ها — یک کارت، یک سرویس‌دهنده (شاهراه)، دو چک‌باکس (v0.88.0 · لحظه‌ای) ── --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 lg:col-span-2">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-violet-100 text-violet-600 dark:bg-violet-950/50 dark:text-violet-400">
                        <x-icon name="search" class="size-5" />
                    </span>
                    <div>
                        <h3 class="text-sm font-extrabold">استعلام‌ها</h3>
                        <p class="mt-1 text-[11px] leading-5 text-slate-400">
                            سرویس‌دهندهٔ استعلام را انتخاب می‌کنید و کلید API او را وارد می‌کنید؛ بعد سه نوع استعلام را با چک‌باکس روشن یا خاموش می‌کنید: «تطبیق کد ملی و شمارهٔ موبایل» هنگام ذخیرهٔ کد ملی در «اطلاعات شخصی» اجرا می‌شود و پس از تأیید، کد ملی قفل می‌شود؛ «تطبیق کارت بانکی و کد ملی» و «تطبیق کد ملی و شماره شبا» هنگام افزودن هر کارتِ تازه در «کارت‌های بانکی» مالکیت کارت و شبا را بررسی می‌کنند. هر استعلام هزینه دارد و فقط وقتی زده می‌شود که همان چک‌باکس روشن و کلید تنظیم شده باشد.
                        </p>
                    </div>
                </div>
                <label class="relative inline-flex shrink-0 cursor-pointer items-center" title="کلید اصلی استعلام‌ها">
                    <input type="checkbox" wire:model.live="inquiryEnabled" class="peer sr-only">
                    <span class="h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-violet-500 dark:bg-slate-700"></span>
                    <span class="absolute start-0.5 top-0.5 size-5 rounded-full bg-white shadow transition peer-checked:start-[1.375rem]"></span>
                </label>
            </div>

            @if ($inquiryEnabled)
                {{-- ═════════ سرویس‌دهندهٔ استعلام — فیلدهای بر اساس پرووایدر ═════════ --}}
                <div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4 class="flex items-center gap-2 text-xs font-extrabold text-slate-800 dark:text-slate-100">
                            <x-icon name="zap" class="size-4 text-violet-500" />
                            سرویس‌دهندهٔ استعلام
                        </h4>
                        @if (trim($inquiryApiKey) !== '')
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-1 text-[9px] font-black text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                <x-icon name="check-circle-2" class="size-3" />
                                کلید تنظیم شده
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-1 text-[9px] font-black text-amber-700 dark:bg-amber-950/40 dark:text-amber-300">
                                <x-icon name="alert" class="size-3" />
                                کلید API تنظیم نشده
                            </span>
                        @endif
                    </div>

                    <div class="mt-3 grid gap-3">
                        <div>
                            <label class="mb-1.5 block text-[10px] font-bold text-slate-400">پرووایدر استعلام</label>
                            <select wire:model.live="inquiryProvider"
                                    class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-[13px] font-bold outline-none transition focus:border-violet-400 focus:ring-4 focus:ring-violet-500/10 dark:border-slate-700 dark:bg-slate-900">
                                @foreach (\App\Support\IdentityInquiry::providersFor(\App\Support\IdentityInquiry::SERVICE_SHAHKAR) as $providerKey => $provider)
                                    <option value="{{ $providerKey }}">{{ $provider['label'] }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-[9px] leading-4 text-slate-400">{{ \App\Support\IdentityInquiry::PROVIDERS[$inquiryProvider]['hint'] ?? '' }} مستندات: {{ \App\Support\IdentityInquiry::PROVIDERS[$inquiryProvider]['docs'] ?? '' }}</p>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[10px] font-bold text-slate-400">کلید API سرویس‌دهنده (برای هر دو استعلام)</label>
                            <div x-data="{ show: false }" class="relative">
                                <input :type="show ? 'text' : 'password'" dir="ltr" autocomplete="off" wire:model.blur="inquiryApiKey"
                                       placeholder="کلید API را از پنل سرویس‌دهنده بگیرید و اینجا بگذارید"
                                       class="h-11 w-full rounded-xl border border-slate-200 bg-white pe-11 ps-3.5 text-left text-[13px] font-bold outline-none transition focus:border-violet-400 focus:ring-4 focus:ring-violet-500/10 dark:border-slate-700 dark:bg-slate-900">
                                <button type="button" @click="show = !show"
                                        class="absolute end-2 top-1/2 grid size-8 -translate-y-1/2 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800"
                                        :title="show ? 'پنهان کردن کلید' : 'نمایش کلید'" aria-label="نمایش/پنهان کلید API">
                                    <x-icon name="eye" x-show="!show" class="size-4" />
                                    <x-icon name="eye-off" x-show="show" class="size-4" x-cloak />
                                </button>
                            </div>
                            <p class="mt-1 text-[9px] leading-4 text-slate-400">کلید در تنظیمات ذخیره می‌شود و به‌ازای هر استعلامِ موفق هزینهٔ سرویس‌دهنده برداشته می‌شود. کلیدهای بالای کارت با همین دکمه ذخیره می‌شوند؛ چک‌باکس‌های پایین خودشان لحظه‌ای ذخیره می‌شوند.</p>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-2.5">
                        <button type="button" wire:click="saveInquiry" wire:loading.attr="disabled" wire:target="saveInquiry"
                                class="inline-flex items-center gap-2 rounded-xl bg-violet-600 px-5 py-2.5 text-xs font-extrabold text-white shadow-md shadow-violet-600/25 transition hover:bg-violet-700 active:scale-95 disabled:opacity-60">
                            <span wire:loading wire:target="saveInquiry" class="size-3.5 animate-spin rounded-full border border-white/40 border-t-white"></span>
                            <span wire:loading.remove wire:target="saveInquiry"><x-icon name="check" class="size-3.5" /></span>
                            ذخیرهٔ اطلاعات سرویس‌دهنده
                        </button>
                    </div>

                    {{-- ═════════ استعلام‌ها به‌صورت چک‌باکس ═════════ --}}
                    <div class="mt-4 space-y-3">

                        {{-- چک‌باکس ۱ — تطبیق کد ملی و شمارهٔ موبایل (شاهکار) --}}
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                            <label class="flex cursor-pointer items-start gap-3">
                                <input type="checkbox" wire:model.live="inquiryShahkarEnabled"
                                       class="mt-0.5 size-4 shrink-0 cursor-pointer rounded border-slate-300 text-violet-600 outline-none transition focus:ring-4 focus:ring-violet-500/15 dark:border-slate-600 dark:bg-slate-800">
                                <span class="flex flex-wrap items-center gap-2 text-xs font-extrabold text-slate-800 dark:text-slate-100">
                                    <x-icon name="smartphone" class="size-4 text-violet-500" />
                                    تطبیق کد ملی و شمارهٔ موبایل (شاهکار)
                                    <span class="text-[9px] font-bold text-slate-400">— هنگام ذخیرهٔ «اطلاعات شخصی» فروشنده</span>
                                </span>
                            </label>

                            @if ($inquiryShahkarEnabled)
                                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-[10px] font-bold text-slate-400">آدرس API (اختیاری — خالی = پیش‌فرض مستندات)</label>
                                        <input type="url" dir="ltr" wire:model.blur="inquiryEndpoint" placeholder="{{ \App\Support\IdentityInquiry::defaultEndpoint(\App\Support\IdentityInquiry::SERVICE_SHAHKAR, $inquiryProvider) }}"
                                               class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-left text-[13px] font-bold outline-none transition focus:border-violet-400 focus:ring-4 focus:ring-violet-500/10 dark:border-slate-700 dark:bg-slate-900">
                                        @error('inquiryEndpoint') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="flex items-end">
                                        <button type="button" wire:click="testInquiry('shahkar')" wire:loading.attr="disabled" wire:target="testInquiry"
                                                title="یک استعلامِ واقعی و هزینه‌دار با دادهٔ نمونهٔ مستندات می‌زند و پاسخِ خام را گزارش می‌کند"
                                                class="inline-flex items-center gap-2 rounded-xl border border-violet-300 bg-white px-5 py-2.5 text-xs font-extrabold text-violet-700 shadow-sm transition hover:bg-violet-50 active:scale-95 disabled:opacity-60 dark:border-violet-800 dark:bg-slate-900 dark:text-violet-300 dark:hover:bg-violet-950/40">
                                            <span wire:loading wire:target="testInquiry" class="size-3.5 animate-spin rounded-full border border-violet-400 border-t-transparent"></span>
                                            <span wire:loading.remove wire:target="testInquiry"><x-icon name="zap" class="size-3.5" /></span>
                                            آزمایش اتصال استعلام هویتی
                                        </button>
                                    </div>
                                </div>

                                <div class="mt-3 flex items-start gap-2 rounded-xl border border-dashed border-violet-300 bg-violet-50/70 px-3 py-2.5 text-[10px] font-semibold leading-5 text-violet-700 dark:border-violet-800 dark:bg-violet-950/20 dark:text-violet-300">
                                    <x-icon name="info" class="mt-0.5 size-3.5 shrink-0" />
                                    <span>
                                        هر استعلام هزینه دارد و فقط وقتی زده می‌شود که فروشنده کد ملیِ سالمِ قفل‌نشده را ذخیره کند؛ پس از تأیید، کد قفل است و دیگر استعلامی برای همان فروشنده زده نمی‌شود. رفع قفل از «فروشندگان ← صفحهٔ فروشنده». اگر استعلام به هر دلیل (ناهمخوانی یا خطای سرویس‌دهنده) تأیید نشود، «اطلاعات شخصی» ذخیره نمی‌شود تا گامِ «تکمیل پروفایل» اشتباهی کامل نشود.
                                    </span>
                                </div>
                            @else
                                <div class="mt-3 flex items-start gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 px-3 py-2.5 text-[10px] font-semibold leading-5 text-slate-500 dark:border-slate-700 dark:bg-slate-800/50 dark:text-slate-400">
                                    <x-icon name="info" class="mt-0.5 size-3.5 shrink-0 text-violet-500" />
                                    <span>این استعلام خاموش است — هنگام ذخیرهٔ «اطلاعات شخصی» هیچ استعلامی زده نمی‌شود و کد ملی فروشندگان آزادانه قابل ویرایش است.</span>
                                </div>
                            @endif
                        </div>

                        {{-- چک‌باکس ۲ — تطبیق کارت بانکی و کد ملی --}}
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                            <label class="flex cursor-pointer items-start gap-3">
                                <input type="checkbox" wire:model.live="inquiryCardEnabled"
                                       class="mt-0.5 size-4 shrink-0 cursor-pointer rounded border-slate-300 text-emerald-600 outline-none transition focus:ring-4 focus:ring-emerald-500/15 dark:border-slate-600 dark:bg-slate-800">
                                <span class="flex flex-wrap items-center gap-2 text-xs font-extrabold text-slate-800 dark:text-slate-100">
                                    <x-icon name="credit-card" class="size-4 text-emerald-500" />
                                    تطبیق کارت بانکی و کد ملی
                                    <span class="text-[9px] font-bold text-slate-400">— هنگام افزودن کارتِ تازه در «کارت‌های بانکی» فروشنده</span>
                                </span>
                            </label>

                            @if ($inquiryCardEnabled)
                                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-[10px] font-bold text-slate-400">آدرس API (اختیاری — خالی = پیش‌فرض مستندات)</label>
                                        <input type="url" dir="ltr" wire:model.blur="inquiryCardEndpoint" placeholder="{{ \App\Support\IdentityInquiry::defaultEndpoint(\App\Support\IdentityInquiry::SERVICE_CARD, $inquiryProvider) }}"
                                               class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-left text-[13px] font-bold outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900">
                                        @error('inquiryCardEndpoint') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="flex items-end">
                                        <button type="button" wire:click="testInquiry('card')" wire:loading.attr="disabled" wire:target="testInquiry"
                                                title="یک استعلامِ واقعی و هزینه‌دار با دادهٔ نمونهٔ مستندات می‌زند و پاسخِ خام را گزارش می‌کند"
                                                class="inline-flex items-center gap-2 rounded-xl border border-emerald-300 bg-white px-5 py-2.5 text-xs font-extrabold text-emerald-700 shadow-sm transition hover:bg-emerald-50 active:scale-95 disabled:opacity-60 dark:border-emerald-800 dark:bg-slate-900 dark:text-emerald-300 dark:hover:bg-emerald-950/40">
                                            <span wire:loading wire:target="testInquiry" class="size-3.5 animate-spin rounded-full border border-emerald-400 border-t-transparent"></span>
                                            <span wire:loading.remove wire:target="testInquiry"><x-icon name="zap" class="size-3.5" /></span>
                                            آزمایش اتصال استعلام بانکی
                                        </button>
                                    </div>
                                </div>

                                <div class="mt-3 flex items-start gap-2 rounded-xl border border-dashed border-emerald-300 bg-emerald-50/70 px-3 py-2.5 text-[10px] font-semibold leading-5 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/20 dark:text-emerald-300">
                                    <x-icon name="info" class="mt-0.5 size-3.5 shrink-0" />
                                    <span>
                                        با روشن‌ماندن، هنگام افزودن هر کارتِ تازه مالکیت کارت با کد ملی فروشنده استعلام می‌شود: «تطبیق» کارت را با نشانِ «کارت تأییدشده» ثبت می‌کند و «عدمِ تطبیق» اجازهٔ ثبت نمی‌دهد؛ اگر سرویس‌دهنده پاسخ ندهد، کارت بدون نشان ثبت می‌شود و پیامِ صادق می‌بینید. سرویس تطبیق کارت به تاریخ تولدِ ثبت‌شده در «اطلاعات شخصی» هم نیاز دارد. ضمناً تا وقتی «اطلاعات شخصی» فروشنده احراز (استعلامِ موفقِ کد ملی یا تأییدِ مدیر) نشده، افزودن کارت با پیامِ «اول اطلاعات شخصی را تکمیل کنید» بسته است.
                                    </span>
                                </div>
                            @else
                                <div class="mt-3 flex items-start gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 px-3 py-2.5 text-[10px] font-semibold leading-5 text-slate-500 dark:border-slate-700 dark:bg-slate-800/50 dark:text-slate-400">
                                    <x-icon name="info" class="mt-0.5 size-3.5 shrink-0 text-emerald-500" />
                                    <span>این استعلام خاموش است — کارت‌ها بدون استعلامِ مالکیت ثبت می‌شوند (رفتار قدیمی).</span>
                                </div>
                            @endif
                        </div>

                        {{-- چک‌باکس ۳ — تطبیق کد ملی و شماره شبا (v0.89.0) --}}
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                            <label class="flex cursor-pointer items-start gap-3">
                                <input type="checkbox" wire:model.live="inquiryShebaEnabled"
                                       class="mt-0.5 size-4 shrink-0 cursor-pointer rounded border-slate-300 text-sky-600 outline-none transition focus:ring-4 focus:ring-sky-500/15 dark:border-slate-600 dark:bg-slate-800">
                                <span class="flex flex-wrap items-center gap-2 text-xs font-extrabold text-slate-800 dark:text-slate-100">
                                    <x-icon name="hash" class="size-4 text-sky-500" />
                                    تطبیق کد ملی و شماره شبا
                                    <span class="text-[9px] font-bold text-slate-400">— هنگام افزودن کارتِ تازه، مالکیتِ شبا با کد ملی استعلام می‌شود</span>
                                </span>
                            </label>

                            @if ($inquiryShebaEnabled)
                                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-[10px] font-bold text-slate-400">آدرس API (اختیاری — خالی = پیش‌فرض مستندات)</label>
                                        <input type="url" dir="ltr" wire:model.blur="inquiryShebaEndpoint" placeholder="{{ \App\Support\IdentityInquiry::defaultEndpoint(\App\Support\IdentityInquiry::SERVICE_SHEBA, $inquiryProvider) }}"
                                               class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-left text-[13px] font-bold outline-none transition focus:border-sky-400 focus:ring-4 focus:ring-sky-500/10 dark:border-slate-700 dark:bg-slate-900">
                                        @error('inquiryShebaEndpoint') <p class="mt-1 text-[10px] font-bold text-rose-500">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="flex items-end">
                                        <button type="button" wire:click="testInquiry('sheba')" wire:loading.attr="disabled" wire:target="testInquiry"
                                                title="یک استعلامِ واقعی و هزینه‌دار با دادهٔ نمونهٔ مستندات می‌زند و پاسخِ خام را گزارش می‌کند"
                                                class="inline-flex items-center gap-2 rounded-xl border border-sky-300 bg-white px-5 py-2.5 text-xs font-extrabold text-sky-700 shadow-sm transition hover:bg-sky-50 active:scale-95 disabled:opacity-60 dark:border-sky-800 dark:bg-slate-900 dark:text-sky-300 dark:hover:bg-sky-950/40">
                                            <span wire:loading wire:target="testInquiry" class="size-3.5 animate-spin rounded-full border border-sky-400 border-t-transparent"></span>
                                            <span wire:loading.remove wire:target="testInquiry"><x-icon name="zap" class="size-3.5" /></span>
                                            آزمایش اتصال استعلام شبا
                                        </button>
                                    </div>
                                </div>

                                <div class="mt-3 flex items-start gap-2 rounded-xl border border-dashed border-sky-300 bg-sky-50/70 px-3 py-2.5 text-[10px] font-semibold leading-5 text-sky-700 dark:border-sky-800 dark:bg-sky-950/20 dark:text-sky-300">
                                    <x-icon name="info" class="mt-0.5 size-3.5 shrink-0" />
                                    <span>
                                        با روشن‌ماندن، هنگام افزودن هر کارتِ تازه مالکیتِ «شماره شبا» هم با کد ملی فروشنده استعلام می‌شود (سرویس nirweb/sheba-national شاهراه — بدنهٔ IBAN/birth_date/national_code): «تطبیق» شبای کارت را با نشانِ «شبا تأییدشده» ثبت می‌کند و «عدمِ تطبیق» اجازهٔ ثبت نمی‌دهد؛ اگر سرویس‌دهنده پاسخ ندهد، کارت بدون نشان ثبت می‌شود و پیامِ صادق می‌بینید. این سرویس هم به تاریخ تولدِ ثبت‌شده در «اطلاعات شخصی» نیاز دارد.
                                    </span>
                                </div>
                            @else
                                <div class="mt-3 flex items-start gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 px-3 py-2.5 text-[10px] font-semibold leading-5 text-slate-500 dark:border-slate-700 dark:bg-slate-800/50 dark:text-slate-400">
                                    <x-icon name="info" class="mt-0.5 size-3.5 shrink-0 text-sky-500" />
                                    <span>این استعلام خاموش است — شبای کارت‌ها بدون استعلامِ مالکیت ثبت می‌شود.</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @else
                <div class="mt-4 flex items-start gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 px-3 py-2.5 text-[10px] font-semibold leading-5 text-slate-500 dark:border-slate-700 dark:bg-slate-800/50 dark:text-slate-400">
                    <x-icon name="info" class="mt-0.5 size-3.5 shrink-0 text-violet-500" />
                    <span>حالت خاموش (پیش‌فرض): هیچ استعلامی زده نمی‌شود، کد ملی فروشندگان آزادانه قابل ویرایش است و کارت‌ها بدون بررسیِ مالکیت ثبت می‌شوند. با روشن‌کردن، پرووایدر و کلید را وارد کنید و هر استعلام را با چک‌باکس خودش فعال کنید.</span>
                </div>
            @endif
        </div>
    </div>
</div>
