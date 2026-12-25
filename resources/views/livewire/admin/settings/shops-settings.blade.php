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
    </div>
</div>
