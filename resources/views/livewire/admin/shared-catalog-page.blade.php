<div class="ip-fade-up space-y-4">

    {{-- ── راهنمای صفحه ── --}}
    <div class="flex items-start gap-3 rounded-2xl border border-primary-200 bg-primary-50/60 p-4 dark:border-primary-900 dark:bg-primary-950/20">
        <x-icon name="info" class="mt-0.5 size-5 shrink-0 text-primary-500" />
        <div class="text-[11.5px] leading-6 text-slate-600 dark:text-slate-300">
            <p class="font-extrabold text-slate-800 dark:text-slate-100">کاتالوگ مشترک — کنترل گروه‌های محصول و تنوع فروشندگان</p>
            <p class="mt-1">هر کالای تکراری که با «شما هم بفروشید» به یک کالای ریشه پیوسته، یک گروه می‌سازد. از اینجا ساختار گروه‌ها را کنترل می‌کنید: تنوع هر فروشنده را فعال/غیرفعال یا حذف کنید، عضو را از گروه جدا کنید یا دو کالای تکراریِ قدیمی را با «ادغام» زیر یک ریشه بیاورید. پیوستن گروه‌ها به سفارش‌ها و تسهیم تغییری نمی‌کند — هر فروشنده همیشه فروشندهٔ تنوع خودش است.</p>
        </div>
    </div>

    {{-- ── stats ── --}}
    <div class="grid grid-cols-3 gap-3">
        @foreach ([
            ['label' => 'گروه‌های کاتالوگ', 'value' => \App\Support\Fmt::fa($stats['groups']), 'icon' => 'layers', 'tone' => 'from-primary-500 to-indigo-600'],
            ['label' => 'فروشندگان پیوسته', 'value' => \App\Support\Fmt::fa($stats['members']), 'icon' => 'users', 'tone' => 'from-emerald-500 to-teal-600'],
            ['label' => 'تنوع‌های فروشندگان پیوسته', 'value' => \App\Support\Fmt::fa($stats['variants']), 'icon' => 'package', 'tone' => 'from-amber-500 to-orange-600'],
        ] as $stat)
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between">
                    <span class="text-[10.5px] font-bold text-slate-400">{{ $stat['label'] }}</span>
                    <span class="grid size-8 place-items-center rounded-lg bg-gradient-to-bl {{ $stat['tone'] }} text-white shadow-sm">
                        <x-icon name="{{ $stat['icon'] }}" class="size-4" />
                    </span>
                </div>
                <div class="mt-2 text-lg font-black">{{ $stat['value'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- ── toolbar ── --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="relative">
            <x-icon name="search" class="absolute right-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
            <input type="search" wire:model.live.debounce.350ms="search" placeholder="نام کالا یا فروشگاه… (به عضو بخورد، گروهش باز می‌شود)"
                   class="w-full rounded-2xl border border-slate-200 bg-slate-50 py-2.5 pl-4 pr-10 text-sm shadow-sm transition focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800"
                   aria-label="جست‌وجوی گروه کاتالوگ">
        </div>
        <p class="mt-2 text-[10.5px] text-slate-400">جست‌وجو نرمال‌شده است: «سوني» و «سونی»، «۱۲۸» و «128» یکی هستند. برای ادغام دو کالای تکراریِ مستقل، نامشان را جست‌وجو کنید — حتی اگر هنوز گروه نشده باشند.</p>
    </div>

    {{-- ── group cards ── --}}
    @forelse ($cards as $card)
        @php $root = $card['root']; @endphp
        <div id="group-{{ $root->id }}" wire:key="grp-{{ $root->id }}"
             class="rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900 {{ $focus === $root->id ? 'ring-2 ring-primary-400 dark:ring-primary-600' : '' }}"
             @if ($focus === $root->id) x-init="$nextTick(() => $el.scrollIntoView({ behavior: 'smooth', block: 'start' }))" @endif>

            {{-- سربرگ ریشه --}}
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4 dark:border-slate-800">
                <span class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                    @if ($root->mainImage)
                        <img src="{{ $root->mainImage->url() }}" alt="{{ $root->name }}" class="size-full object-cover" loading="lazy">
                    @else
                        <x-icon name="package" class="size-5" />
                    @endif
                </span>
                <div class="min-w-40 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-sm font-black text-slate-800 dark:text-slate-100">{{ $root->name }}</span>
                        <span class="rounded-full bg-primary-50 px-2 py-0.5 text-[10px] font-extrabold text-primary-600 dark:bg-primary-950/40 dark:text-primary-400">ریشهٔ گروه</span>
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $root->status === 'published'
                            ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400'
                            : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                            {{ $root->status === 'published' ? 'منتشرشده' : 'پیش‌نویس' }}
                        </span>
                    </div>
                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[10.5px] text-slate-500 dark:text-slate-400">
                        <span class="inline-flex items-center gap-1"><x-icon name="store" class="size-3" /> فروشگاه: {{ $root->shop?->name ?? '—' }}</span>
                        @if ($root->category)
                            <span class="inline-flex items-center gap-1"><x-icon name="layers" class="size-3" /> {{ $root->category->name }}</span>
                        @endif
                        <span class="inline-flex items-center gap-1"><x-icon name="users" class="size-3" /> {{ \App\Support\Fmt::fa($card['memberCount']) }} فروشنده پیوسته</span>
                    </div>
                </div>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('admin.products.edit', $root) }}" wire:navigate
                       class="grid size-8 place-items-center rounded-lg bg-primary-50 text-primary-600 transition hover:bg-primary-100 dark:bg-primary-950/40 dark:text-primary-400"
                       title="ویرایش کالای ریشه" aria-label="ویرایش کالای ریشه">
                        <x-icon name="edit" class="size-3.5" />
                    </a>
                    <a href="{{ $root->publicUrl() }}" target="_blank" rel="noopener"
                       class="grid size-8 place-items-center rounded-lg bg-slate-100 text-slate-500 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300"
                       title="نمایش عمومی" aria-label="نمایش عمومی">
                        <x-icon name="external-link" class="size-3.5" />
                    </a>
                    <button type="button" wire:click="openMergePicker({{ $root->id }})" wire:key="mo-{{ $root->id }}"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-amber-50 px-3 py-2 text-[10.5px] font-extrabold text-amber-600 transition hover:bg-amber-100 dark:bg-amber-950/30 dark:text-amber-400 {{ $mergeFor === $root->id ? 'hidden' : '' }}"
                            aria-label="ادغام گروه دیگر با این گروه">
                        <x-icon name="copy" class="size-3.5" /> ادغام گروه دیگر
                    </button>
                </div>
            </div>

            {{-- اعضا --}}
            <div class="p-4">
                <p class="mb-2 text-[11px] font-extrabold text-slate-500 dark:text-slate-400">فروشندگان پیوسته به این کالا</p>
                @if ($card['members']->isEmpty())
                    <div class="rounded-xl border border-dashed border-slate-200 p-3 text-center text-[11px] text-slate-400 dark:border-slate-700">
                        هنوز فروشنده‌ای به این کالا پیوسته است.
                        @if (trim($search) !== '')
                            <span class="mt-0.5 block">برای ساخت گروه، «ادغام گروه دیگر» را باز کنید و کالای تکراری را پیدا کنید.</span>
                        @endif
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-right">
                            <thead>
                                <tr class="border-b border-slate-100 text-[10.5px] text-slate-400 dark:border-slate-800">
                                    <th class="px-3 py-2 font-semibold">فروشگاه</th>
                                    <th class="px-3 py-2 font-semibold">وضعیت انتشار</th>
                                    <th class="px-3 py-2 font-semibold">تنوع‌ها</th>
                                    <th class="px-3 py-2 font-semibold">تاریخ پیوستن</th>
                                    <th class="px-3 py-2 font-semibold">عملیات</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($card['members'] as $member)
                                    <tr wire:key="mb-{{ $member->id }}" class="transition hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                        <td class="px-3 py-2.5 text-xs font-bold text-slate-700 dark:text-slate-200">{{ $member->shop?->name ?? '—' }}</td>
                                        <td class="px-3 py-2.5">
                                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $member->status === 'published'
                                                ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400'
                                                : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                                                {{ $member->status === 'published' ? 'منتشرشده' : 'پیش‌نویس' }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2.5 text-xs font-semibold text-slate-600 dark:text-slate-300">{{ \App\Support\Fmt::fa($card['variantCounts'][$member->id] ?? 0) }}</td>
                                        <td class="px-3 py-2.5 text-[10.5px] text-slate-400">{{ \App\Support\JDate::date($member->created_at) }}</td>
                                        <td class="px-3 py-2.5">
                                            <div class="flex items-center gap-1.5">
                                                <button type="button" wire:click="toggleMemberPublish({{ $member->id }})"
                                                        class="grid size-7 place-items-center rounded-lg bg-slate-100 text-slate-500 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300"
                                                        title="{{ $member->status === 'published' ? 'توقف انتشار' : 'انتشار' }}"
                                                        aria-label="{{ $member->status === 'published' ? 'توقف انتشار عضو' : 'انتشار عضو' }}">
                                                    <x-icon name="{{ $member->status === 'published' ? 'eye-off' : 'eye' }}" class="size-3.5" />
                                                </button>
                                                <a href="{{ route('admin.products.edit', $member) }}" wire:navigate
                                                   class="grid size-7 place-items-center rounded-lg bg-primary-50 text-primary-600 transition hover:bg-primary-100 dark:bg-primary-950/40 dark:text-primary-400"
                                                   title="ویرایش محصول عضو" aria-label="ویرایش محصول عضو">
                                                    <x-icon name="edit" class="size-3.5" />
                                                </a>
                                                <button type="button" wire:click="detachMember({{ $member->id }})"
                                                        wire:confirm="«{{ $member->shop?->name }}» از این گروه جدا شود؟ کالا به‌عنوان محصول مستقلِ همان فروشگاه باقی می‌ماند."
                                                        class="grid size-7 place-items-center rounded-lg bg-rose-50 text-rose-600 transition hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-400"
                                                        title="خروج از گروه" aria-label="خروج عضو از گروه">
                                                    <x-icon name="log-out" class="size-3.5" />
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                {{-- تنوع‌های همهٔ فروشندگان گروه — کنترل ادمین --}}
                <p class="mb-2 mt-4 text-[11px] font-extrabold text-slate-500 dark:text-slate-400">تنوع‌های همهٔ فروشندگان این کالا — کنترل کامل</p>
                <div class="space-y-3">
                    @foreach ($card['products'] as $productRow)
                        @php $p = $productRow['product']; @endphp
                        <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-3 dark:border-slate-800 dark:bg-slate-800/40" wire:key="pv-wrap-{{ $p->id }}">
                            <div class="mb-2 flex flex-wrap items-center gap-2">
                                <span class="text-[11px] font-extrabold text-slate-700 dark:text-slate-200">{{ $p->shop?->name ?? '—' }}</span>
                                <span class="rounded-full px-2 py-0.5 text-[9.5px] font-extrabold {{ $productRow['isRoot']
                                    ? 'bg-primary-50 text-primary-600 dark:bg-primary-950/40 dark:text-primary-400'
                                    : 'bg-sky-50 text-sky-600 dark:bg-sky-950/40 dark:text-sky-400' }}">
                                    {{ $productRow['isRoot'] ? 'فروشندهٔ اصلی' : 'پیوسته' }}
                                </span>
                                <span class="text-[10px] text-slate-400">{{ \App\Support\Fmt::fa($productRow['variants']->count()) }} تنوع</span>
                            </div>
                            @if ($productRow['variants']->isEmpty())
                                <p class="text-[10.5px] text-slate-400">تنوعی ثبت نشده است (کالا بدون تنوع یا محصول پیش‌نویس).</p>
                            @else
                                <div class="overflow-x-auto">
                                    <table class="w-full text-right">
                                        <thead>
                                            <tr class="border-b border-slate-200 text-[10.5px] text-slate-400 dark:border-slate-700">
                                                <th class="px-3 py-1.5 font-semibold">تنوع</th>
                                                <th class="px-3 py-1.5 font-semibold">قیمت</th>
                                                <th class="px-3 py-1.5 font-semibold">موجودی</th>
                                                <th class="px-3 py-1.5 font-semibold">وضعیت</th>
                                                <th class="px-3 py-1.5 font-semibold">عملیات</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                                            @foreach ($productRow['variants'] as $variant)
                                                <tr wire:key="v-{{ $variant->id }}" class="transition hover:bg-white dark:hover:bg-slate-800/60">
                                                    <td class="px-3 py-2 text-[11px] font-bold text-slate-700 dark:text-slate-200">{{ $variant->label() }}</td>
                                                    <td class="px-3 py-2 text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                                                        {{ \App\Support\Fmt::money($variant->finalPrice()) }}
                                                        @if ($variant->isDiscountActive())
                                                            <span class="mr-1 text-[9.5px] text-rose-500">{{ \App\Support\Fmt::fa($variant->discount_percent) }}٪ تخفیف</span>
                                                        @endif
                                                    </td>
                                                    <td class="px-3 py-2 text-[11px] font-semibold {{ $variant->stock > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}">{{ \App\Support\Fmt::fa($variant->stock) }}</td>
                                                    <td class="px-3 py-2">
                                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $variant->status === 'active'
                                                            ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400'
                                                            : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                                                            {{ $variant->status === 'active' ? 'فعال' : 'غیرفعال' }}
                                                        </span>
                                                    </td>
                                                    <td class="px-3 py-2">
                                                        <div class="flex items-center gap-1.5">
                                                            <button type="button" wire:click="toggleVariant({{ $variant->id }})"
                                                                    class="grid size-7 place-items-center rounded-lg bg-slate-100 text-slate-500 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300"
                                                                    title="{{ $variant->status === 'active' ? 'غیرفعال‌کردن تنوع' : 'فعال‌کردن تنوع' }}"
                                                                    aria-label="{{ $variant->status === 'active' ? 'غیرفعال‌کردن تنوع' : 'فعال‌کردن تنوع' }}">
                                                                <x-icon name="{{ $variant->status === 'active' ? 'eye-off' : 'eye' }}" class="size-3.5" />
                                                            </button>
                                                            <button type="button" wire:click="deleteVariant({{ $variant->id }})"
                                                                    wire:confirm="تنوع «{{ $variant->label() }}» فروشگاه {{ $p->shop?->name }} حذف شود؟ قابل بازگشت نیست."
                                                                    class="grid size-7 place-items-center rounded-lg bg-rose-50 text-rose-600 transition hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-400"
                                                                    title="حذف تنوع" aria-label="حذف تنوع">
                                                                <x-icon name="trash" class="size-3.5" />
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                {{-- انتخابگر ادغام --}}
                @if ($mergeFor === $root->id)
                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50/70 p-3 dark:border-amber-900 dark:bg-amber-950/20" wire:key="merge-{{ $root->id }}">
                        <div class="mb-2 flex items-center justify-between">
                            <p class="text-[11px] font-extrabold text-amber-700 dark:text-amber-400">ادغام گروه دیگر با «{{ $root->name }}» — کالای ریشهٔ مبدأ و همهٔ اعضایش به این گروه منتقل می‌شوند.</p>
                            <button type="button" wire:click="closeMergePicker" class="grid size-7 place-items-center rounded-lg text-slate-400 transition hover:bg-white dark:hover:bg-slate-800" aria-label="بستن انتخابگر">
                                <x-icon name="x" class="size-3.5" />
                            </button>
                        </div>
                        <input type="search" wire:model.live.debounce.350ms="mergeQuery" placeholder="نام کالای تکراری…"
                               class="w-full rounded-xl border border-amber-200 bg-white py-2 px-3 text-xs shadow-sm focus:border-amber-400 focus:outline-none dark:border-amber-900 dark:bg-slate-900"
                               aria-label="جست‌وجوی گروه مبدأ برای ادغام">
                        @if ($mergeFor !== 0 && trim($mergeQuery) !== '')
                            <div class="mt-2 space-y-1.5">
                                @forelse ($mergeResults as $result)
                                    <div class="flex items-center justify-between rounded-lg bg-white p-2.5 shadow-sm dark:bg-slate-900" wire:key="mr-{{ $result['id'] }}">
                                        <div class="min-w-0">
                                            <p class="truncate text-[11px] font-bold text-slate-700 dark:text-slate-200">{{ $result['name'] }}</p>
                                            <p class="text-[10px] text-slate-400">فروشگاه: {{ $result['shop'] }} · {{ \App\Support\Fmt::fa($result['members']) }} عضو پیوسته</p>
                                        </div>
                                        <button type="button" wire:click="mergeRoot({{ $result['id'] }})"
                                                wire:confirm="کالای «{{ $result['name'] }}» و همهٔ اعضایش زیر «{{ $root->name }}» ادغام شوند؟"
                                                class="shrink-0 rounded-lg bg-amber-500 px-3 py-1.5 text-[10.5px] font-extrabold text-white shadow-sm transition hover:bg-amber-600">
                                            ادغام
                                        </button>
                                    </div>
                                @empty
                                    <p class="rounded-lg bg-white p-2.5 text-[10.5px] text-slate-400 dark:bg-slate-900">کالای ریشهٔ دیگری با این نام پیدا نشد.</p>
                                @endforelse
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div class="rounded-2xl border border-dashed border-slate-200 bg-white p-10 text-center dark:border-slate-700 dark:bg-slate-900">
            <x-icon name="layers" class="mx-auto size-10 text-slate-300 dark:text-slate-600" />
            <p class="mt-3 text-sm font-extrabold text-slate-500 dark:text-slate-300">هنوز گروهی ساخته نشده است.</p>
            <p class="mt-1 text-[11px] leading-6 text-slate-400">وقتی فروشندگان با «شما هم بفروشید» به کالای یکدیگر بپیوندند، گروه‌ها اینجا نمایش داده می‌شوند. برای ادغام دو کالای تکراریِ موجود، نامشان را در جست‌وجوی بالا بزنید.</p>
        </div>
    @endforelse

    {{-- بارگذاری بیشتر --}}
    @if ($hasMore && count($cards) > 0)
        <div class="text-center">
            <button type="button" wire:click="loadMore"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-slate-100 px-5 py-2.5 text-xs font-extrabold text-slate-600 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300">
                نمایش گروه‌های بیشتر
            </button>
        </div>
    @endif
</div>
