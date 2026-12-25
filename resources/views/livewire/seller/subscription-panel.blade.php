<div class="ip-sub-panel-flow">
    {{-- v0.55.0 fix — کل ویو یک ریشهٔ واحد شد: پیش‌تر hero/نوار کیف پول/گرید پلن‌ها/سابقه
         چند ریشهٔ سطح‌بالا بودند؛ Livewire در resume لزی فقط ریشهٔ اول را mount
         می‌کرد و بقیهٔ siblingها دور ریخته می‌شدند ⇒ فروشنده صفحهٔ اشتراک را
         بدون نوار کیف پول و بدون گرید پلن‌ها می‌دید و خرید پلن عملاً از دسترس
         خارج شده بود. ریشهٔ واحد این را ریشه‌ای حل می‌کند. --}}
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-bl from-amber-600 via-amber-500 to-amber-400 p-5 text-white shadow-xl shadow-amber-500/25">
    {{-- دادهٔ اشتراک فروشنده — رندر فرزند #[Lazy] یعنی App\Livewire\Seller\SubscriptionPanel
         پس از لود صفحه؛ پوستهٔ صفحه (هدر + مودال تأیید خرید با همهٔ فلد‌ها)
         لحظه‌ای رندر می‌شود — client: «هدر، عنوان ها، متن ها، دکمه ها، فلد ها
         جزو موارد ثابت هستند». مارک‌آپ عیناً از صفحهٔ والد منتقل شده؛ تنها
         تغییر لازم: دکمهٔ خرید هر پلن رویداد ip-sub-open-buy را به والد
         می‌فرستد (مودال تأیید روی والد است).
         نکتهٔ فنی: تگ ریشه باید اولین خروجی ویو باشد — کامنت پیش از تگ ریشه
         regex تزریق اتریبیوت لایووایر را کور می‌کند (همان تلهٔ «اسکلت شبح»
         v0.39.0: skeleton→real morph ناقص می‌ماند و پلن‌ها/کیف پول رندر
         نمی‌شوند)؛ به همین دلیل کامنت‌ها داخل تگ ریشه منتقل شدند. --}}
    <div class="pointer-events-none absolute inset-0 opacity-20" aria-hidden="true">
        <div class="absolute -top-8 left-6 size-36 rounded-full bg-white/30 blur-2xl"></div>
        <div class="absolute -bottom-12 right-10 size-40 rounded-full bg-white/20 blur-2xl"></div>
    </div>

    <div class="relative">
        @if ($active)
            <p class="flex items-center gap-1.5 text-[11px] font-bold text-amber-100">
                <x-icon name="crown" class="size-3.5" />
                {{ $active->title() }} — {{ $active->sourceLabel() }}
            </p>
            <div class="mt-1.5 flex items-baseline gap-1.5">
                <span class="text-2xl font-black tracking-tight">{{ \App\Support\Fmt::toFa($active->daysLeft()) }}</span>
                <span class="text-xs font-bold text-amber-100">روز اعتبار باقی‌مانده</span>
            </div>
            <p class="mt-1 text-[10px] text-amber-100/90">تا {{ \App\Support\JDate::date($active->ends_at) }}</p>
        @else
            <p class="flex items-center gap-1.5 text-[11px] font-bold text-amber-100">
                <x-icon name="info" class="size-3.5" />
                اشتراک فعالی ندارید
            </p>
            <div class="mt-1.5 text-lg font-black">پلن خود را انتخاب کنید</div>
            <p class="mt-1 text-[10px] text-amber-100/90">با یک پلن فعال، مزایا و نرخ ویژه بلافاصله اعمال می‌شود.</p>
        @endif

        {{-- the always-honest resolved rate --}}
        <div class="mt-4 rounded-2xl bg-white/15 px-3 py-2.5 backdrop-blur">
            <div class="flex items-center justify-between text-[11px] font-bold">
                <span class="text-amber-100">نرخ کمیسیون فعلی شما</span>
                <span>{{ $commissionLabel }}</span>
            </div>
            @if (auth('seller')->user()?->hasCommissionOverride())
                <p class="mt-1 text-[9px] text-amber-100/80">این نرخ از «کمیسیون اختصاصی» شما می‌آید — خرید پلنِ دارای نرخ ویژه، آن را به‌روز می‌کند.</p>
            @elseif ($active && $active->commissionOverride() === null && $active->plan)
                <p class="mt-1 text-[9px] text-amber-100/80">پلن فعلی نرخ ویژه‌ای تعیین نکرده؛ نرخ سراسری ملاک است.</p>
            @endif
        </div>
    </div>
</div>

{{-- ───────── wallet balance strip ───────── --}}
<div class="mt-3 flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
    <span class="flex items-center gap-2.5">
        <span class="grid size-9 place-items-center rounded-xl bg-primary-100 text-primary-600 dark:bg-primary-950/50 dark:text-primary-400">
            <x-icon name="wallet" class="size-4.5" />
        </span>
        <span>
            <span class="block text-xs font-extrabold">موجودی کیف پول</span>
            <span class="block text-[10px] text-slate-400">پلن‌ها با اعتبار فروش شما فعال می‌شوند</span>
        </span>
    </span>
    <span class="rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-black text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ \App\Support\Fmt::money($walletBalance) }}</span>
</div>

{{-- ───────── v0.57.0 — سقف منابع پلن شما (پیامک روزانه + فضای ذخیره‌سازی) ───────── --}}
@if ($usage)
    <div class="mt-3 rounded-2xl border border-sky-200 bg-sky-50/60 p-3.5 dark:border-sky-900 dark:bg-sky-950/20">
        <div class="flex items-center gap-2 text-[11px] font-extrabold text-sky-700 dark:text-sky-300">
            <x-icon name="gauge" class="size-4" />
            سقف منابع پلن شما
        </div>
        <div class="mt-2 grid grid-cols-2 gap-2">
            @if ($usage['sms_cap'] > 0)
                <div class="rounded-xl bg-white/80 px-3 py-2 dark:bg-slate-900/60">
                    <div class="text-[10px] font-bold text-slate-400">پیامک امروز</div>
                    <div class="mt-0.5 text-xs font-black text-slate-700 dark:text-slate-200">{{ \App\Support\Fmt::toFa($usage['sms_used']) }} از {{ \App\Support\Fmt::toFa($usage['sms_cap']) }}</div>
                    <div class="mt-1.5 h-1 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                        <div class="h-full rounded-full bg-sky-500" style="width: {{ min(100, round($usage['sms_used'] / max(1, $usage['sms_cap']) * 100)) }}%;"></div>
                    </div>
                </div>
            @endif
            @if ($usage['storage_cap_mb'] > 0)
                <div class="rounded-xl bg-white/80 px-3 py-2 dark:bg-slate-900/60">
                    <div class="text-[10px] font-bold text-slate-400">فضای ذخیره‌سازی</div>
                    <div class="mt-0.5 text-xs font-black text-slate-700 dark:text-slate-200">{{ \App\Support\Fmt::toFa($usage['storage_used_mb']) }} از {{ \App\Support\Fmt::toFa($usage['storage_cap_mb']) }} مگابایت</div>
                    <div class="mt-1.5 h-1 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                        <div class="h-full rounded-full bg-sky-500" style="width: {{ min(100, round($usage['storage_used_mb'] / max(1, $usage['storage_cap_mb']) * 100)) }}%;"></div>
                    </div>
                </div>
            @endif
        </div>
        @if ($usage['sms_cap'] > 0)
            <p class="mt-2 text-[9.5px] leading-5 text-slate-400">پیامک‌های فراتر از سقف روزانه فقط ثبت می‌شوند و ارسال نمی‌گردند؛ کد ورود (OTP) همیشه بدون سقف ارسال می‌شود.</p>
        @endif
    </div>
@endif

{{-- ───────── v0.57.0 — تخفیف وفاداری تمدید ───────── --}}
@if ($loyalty)
    <div class="mt-3 flex items-center gap-2.5 rounded-2xl border border-fuchsia-200 bg-fuchsia-50/60 px-3.5 py-3 dark:border-fuchsia-900 dark:bg-fuchsia-950/20">
        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-fuchsia-100 text-fuchsia-600 dark:bg-fuchsia-950/60 dark:text-fuchsia-300">
            <x-icon name="heart" class="size-4.5" />
        </span>
        <div class="min-w-0 flex-1">
            @if ($loyalty['eligible'])
                <div class="text-[11.5px] font-extrabold text-fuchsia-700 dark:text-fuchsia-300">تمدید بعدی شما ٪{{ \App\Support\Fmt::toFa($loyalty['percent']) }} تخفیف خودکار دارد 🎉</div>
                <div class="mt-0.5 text-[9.5px] text-slate-400">به‌خاطر {{ \App\Support\Fmt::toFa($loyalty['past']) }} تمدید واقعی از کیف پول — وفاداری شما هدیهٔ مالوناست.</div>
            @else
                <div class="text-[11.5px] font-extrabold text-slate-700 dark:text-slate-200">{{ \App\Support\Fmt::toFa($loyalty['remaining']) }} تمدید دیگر تا ٪{{ \App\Support\Fmt::toFa($loyalty['percent']) }} تخفیف خودکار</div>
                <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                    <div class="h-full rounded-full bg-fuchsia-500" style="width: {{ min(100, round($loyalty['past'] / max(1, $loyalty['min_renewals']) * 100)) }}%;"></div>
                </div>
                <div class="mt-1 text-[9.5px] text-slate-400">فقط خرید از کیف پول شمرده می‌شود — {{ \App\Support\Fmt::toFa($loyalty['past']) }} از {{ \App\Support\Fmt::toFa($loyalty['min_renewals']) }} تمدید.</div>
            @endif
        </div>
    </div>
@endif

{{-- ───────── plans grid ───────── --}}
<h2 class="mt-5 mb-2 flex items-center gap-2 text-xs font-extrabold text-slate-500 dark:text-slate-400">
    <x-icon name="sparkles" class="size-4 text-amber-500" />
    پلن‌های اشتراک
</h2>

@forelse ($plans as $plan)
    @php
        $isCurrentActive = $active && $active->isActive() && $active->plan_id === $plan->id;
        $affordable = $walletBalance >= (int) $plan->price;
    @endphp
    <div class="mt-2 rounded-2xl border p-4 shadow-sm transition {{ $isCurrentActive ? 'border-amber-300 bg-amber-50/60 dark:border-amber-800 dark:bg-amber-950/20' : 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900' }}">
        <div class="flex items-start justify-between gap-2">
            <div>
                <div class="flex items-center gap-2 text-sm font-extrabold">
                    {{ $plan->title }}
                    @if ($plan->kind !== 'regular')
                        <span class="rounded-full bg-primary-100 px-2 py-0.5 text-[9px] font-black text-primary-600 dark:bg-primary-950/60 dark:text-primary-300">{{ $plan->kindLabel() }}</span>
                    @endif
                    @if ($isCurrentActive)
                        <span class="rounded-full bg-amber-500 px-2 py-0.5 text-[9px] font-black text-white">پلن فعلی شما</span>
                    @endif
                </div>
                @if ($plan->tagline)
                    <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">{{ $plan->tagline }}</div>
                @endif
            </div>
            <span class="shrink-0 rounded-xl bg-slate-100 px-2.5 py-1 text-[10px] font-black text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ $plan->durationLabel() }}</span>
        </div>

        <div class="mt-3 flex items-baseline gap-1">
            <span class="text-lg font-black text-amber-600 dark:text-amber-400">{{ \App\Support\Fmt::fa($plan->price) }}</span>
            <span class="text-[10px] font-bold text-slate-400">تومان</span>
        </div>

        <ul class="mt-3 space-y-1.5">
            <li class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                <x-icon name="circle-check" class="size-3.5 shrink-0 text-emerald-500" />
                {{ $plan->commissionLabel() }}
            </li>
            @foreach ($plan->capsChips() as $chip)
                <li class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                    <x-icon name="circle-check" class="size-3.5 shrink-0 text-emerald-500" />
                    {{ $chip }}
                </li>
            @endforeach
            @foreach ($plan->features ?? [] as $feature)
                <li class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                    <x-icon name="circle-check" class="size-3.5 shrink-0 text-emerald-500" />
                    {{ $feature }}
                </li>
            @endforeach
        </ul>

        <button type="button" wire:click="requestBuy({{ $plan->id }})"
                @if ($plan->isOneTime() && $ownedPlanIds->contains($plan->id)) disabled @endif
                class="mt-4 flex w-full items-center justify-center gap-2 rounded-2xl py-3 text-xs font-extrabold transition active:scale-[.98] disabled:cursor-not-allowed disabled:opacity-60 {{ $plan->isOneTime() && $ownedPlanIds->contains($plan->id) ? 'bg-slate-100 text-slate-400 dark:bg-slate-800/60' : ($affordable ? 'bg-gradient-to-l from-amber-500 to-amber-600 text-white shadow-lg shadow-amber-500/25 hover:from-amber-600 hover:to-amber-700' : 'bg-slate-200 text-slate-400 dark:bg-slate-800') }}">
            @if ($plan->isOneTime() && $ownedPlanIds->contains($plan->id))
                <x-icon name="lock" class="size-4" />
                خریداری‌شده — این پلن یک‌بارمصرف است
            @elseif ($isCurrentActive)
                <x-icon name="crown" class="size-4" />
                تمدید این پلن
            @elseif ($affordable)
                <x-icon name="crown" class="size-4" />
                خرید از کیف پول — {{ \App\Support\Fmt::money($plan->price) }}
            @else
                <x-icon name="crown" class="size-4" />
                موجودی کافی نیست
            @endif
        </button>
        @if ($plan->isOneTime())
            <p class="mt-2 text-center text-[9px] font-bold text-fuchsia-600 dark:text-fuchsia-400">خرید یک‌بارمصرف — فقط یک بار قابل خرید است، بدون تمدید.</p>
        @endif
    </div>
@empty
    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center text-xs text-slate-400 dark:border-slate-700 dark:bg-slate-900">
        هنوز پلنی تعریف نشده است. برای فعال‌سازی پلن‌ها با پشتیبانی تماس بگیرید.
    </div>
@endforelse

{{-- ───────── history ───────── --}}
@if ($history->isNotEmpty())
    <h2 class="mt-6 mb-2 flex items-center gap-2 text-xs font-extrabold text-slate-500 dark:text-slate-400">
        <x-icon name="clock" class="size-4" />
        سابقهٔ اشتراک‌ها
    </h2>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        @foreach ($history as $row)
            <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-3.5 py-2.5 last:border-0 dark:border-slate-800">
                <span class="flex items-center gap-2">
                    <x-icon name="{{ $row->isActive() ? 'crown' : 'clock' }}" class="size-4 {{ $row->isActive() ? 'text-amber-500' : 'text-slate-400' }}" />
                    <span>
                        <span class="block text-[11px] font-extrabold">{{ $row->title() }}</span>
                        <span class="block text-[9px] text-slate-400">{{ \App\Support\JDate::date($row->starts_at) }} تا {{ \App\Support\JDate::date($row->ends_at) }} · {{ $row->sourceLabel() }}</span>
                    </span>
                </span>
                <span class="rounded-full px-2 py-0.5 text-[9px] font-black {{ $row->isActive() ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                    {{ $row->isActive() ? 'فعال' : 'منقضی' }}
                </span>
            </div>
        @endforeach
    </div>
@endif
</div>

