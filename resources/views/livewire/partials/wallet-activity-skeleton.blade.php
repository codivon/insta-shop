{{-- اسکلت بخش‌های دادهٔ کیف پول — placeholder فرزند Lazy یعنی App\Livewire\Seller\WalletActivity.
     هر نمونه (deposits / stats / chart / bnpl / ledger) اسکلت هم‌اندازهٔ رندر واقعی خودش را
     می‌گیرد تا صفحه هنگام جایگزینی نپرد. بخش‌های شرطی (واریزهای در انتظار پرداخت /
     تسویه‌های اقساطی) که برای اغلب فروشنده‌ها خالی‌اند، placeholder خالی می‌گیرند — هم‌اندازهٔ
     رندر خالی‌شان — تا اسکلت ظاهرشونده-ناپدیدشونده، صفحه را نپراند.

     ⚠️ گاردِ ریشه: هر تگِ ریشه باید یک خط کامنت بین خودش و ‎@if/@elseif/@else داشته باشد.
     Livewire خروجی قالب‌هایش را با کامنت <!--[if BLOCK]><![endif]--> آغاز می‌کند و PHP هم newlineِ
     بعد از بسته‌شدن if را می‌بلعد؛ تگِ ریشه‌ای که بلافاصله بعد از دایرکتیو بنشیند وسطِ خطِ همان
     کامنت رندر می‌شود و Utils::insertAttributesIntoHtmlRoot مقدار wire:id/x-intersect را روی
     اولین فرزند می‌گذارد (نه ریشه) ⇒ پس از هیدریشن، «اسکلت شبح» دور جزیره می‌ماند (باگ E2E 3c).
     الگوی سالم = کامنت بین دایرکتیو و تگ ریشه، مثل ProfileStats. --}}
@if ($section === 'stats')
    {{-- گارد ریشه: کامنتِ بین دایرکتیو و تگ ریشه — توضیح در هدر فایل. --}}
    <div class="mt-3 grid grid-cols-3 gap-2" aria-hidden="true">
        @foreach ([0, 1, 2] as $i)
            <span class="ip-skel h-[5.75rem] rounded-2xl" style="animation-delay: {{ $i * 0.08 }}s"></span>
        @endforeach
    </div>
@elseif ($section === 'chart')
    {{-- گارد ریشه: کامنتِ بین دایرکتیو و تگ ریشه — توضیح در هدر فایل. --}}
    <div aria-hidden="true">
        {{-- خلاصهٔ واریز/برداشت بازه --}}
        <div class="mt-3 grid grid-cols-2 gap-2">
            <span class="ip-skel h-16 rounded-2xl"></span>
            <span class="ip-skel h-16 rounded-2xl" style="animation-delay: .08s"></span>
        </div>
        {{-- بازهٔ شمسی --}}
        <div class="mt-3 grid grid-cols-2 gap-2">
            <span class="ip-skel h-16 rounded-2xl" style="animation-delay: .16s"></span>
            <span class="ip-skel h-16 rounded-2xl" style="animation-delay: .24s"></span>
        </div>
        {{-- میله‌ها --}}
        <div class="mt-4">
            <span class="ip-skel block h-28 rounded-xl"></span>
        </div>
    </div>
@elseif ($section === 'ledger')
    {{-- گارد ریشه: کامنتِ بین دایرکتیو و تگ ریشه — توضیح در هدر فایل. --}}
    <div class="mt-3 space-y-2" aria-hidden="true">
        @foreach (range(1, 4) as $i)
            <span class="ip-skel block h-[4.1rem] rounded-2xl" style="animation-delay: {{ $i * 0.06 }}s"></span>
        @endforeach
    </div>
@else
    {{-- deposits / bnpl — بخش‌های شرطی: خالی وقتی داده‌ای نیست --}}
    <div></div>
@endif
