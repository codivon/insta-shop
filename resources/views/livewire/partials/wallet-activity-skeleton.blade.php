{{-- اسکلت بخش‌های دادهٔ کیف پول — placeholder فرزند Lazy یعنی App\Livewire\Seller\WalletActivity.
     هر نمونه (deposits / stats / chart / bnpl / ledger) اسکلت هم‌اندازهٔ رندر واقعی خودش را
     می‌گیرد تا صفحه هنگام جایگزینی نپرد. بخش‌های شرطی (واریزهای در انتظار پرداخت /
     تسویه‌های اقساطی) که برای اغلب فروشنده‌ها خالی‌اند، placeholder خالی می‌گیرند — هم‌اندازهٔ
     رندر خالی‌شان — تا اسکلت ظاهرشونده-ناپدیدشونده، صفحه را نپراند.

     ⚠️ گاردِ ریشه: اولین تگِ html باید همیشه یک ریشهٔ بی‌قیدوشرط باشد — هیچ دایرکتیو بلیدی
     قبل از آن نیاید. دو دلیل:
     ① Utils::insertAttributesIntoHtmlRoot باید wire:id/x-intersect را روی همین تگ بگذارد؛
       اگر مارکر بلاکِ شاخه‌بندی (خروجی بلوک‌های شرطی داخل کامپوننت Livewire) قبل از ریشه
       emit شود، اتریبیوت روی اولین فرزند می‌نشیند ⇒ «اسکلت شبح» پس از هیدریشن (باگ E2E 3c).
     ② والد هنگام رندرِ فرزند، نام تگِ اولِ html فرزند را با ‎/<([a-zA-Z0-9\-]*)/‎ برمی‌دارد و
       در memo ذخیره می‌کند؛ رندرِ update همان تگ را اعتبارسنجی می‌کند — تگِ '' یعنی
       «Invalid Livewire child tag name» (کلاس باگ 3-d؛ در مرورگر latent چون جزیره‌ها Lazy اند،
       در تست‌ها Lazy غیرفعال است و همان‌جا می‌ترکد).
     پس: ریشهٔ واحد زیر، شاخه‌بندی فقط داخل آن؛ کلاسِ اختصاصی هر بخش با ternary PHP.

     ⚠️ گاردِ تریگرِ Lazy (باگ 3-d / BUG 1): Livewire روی همین ریشه
     ‎x-intersect="$wire.__lazyLoad('…')"‎ می‌گذارد. در پنجرهٔ ابتدای رندر این عبارت می‌تواند
     قبل از ثبت کامل کامپوننت فرزند (el.__livewire) ارزیابی شود ⇒ ‎$wire‎ به والد برمی‌گردد
     یا no-op می‌شود ⇒ خطای کنسول «Alpine Expression Error» و اسکلتِ مرده تا یک re-intersect
     تصادفی (~۴-۶ ثانیه). x-initِ زیر پشبانِ همین تریگر است: هر ۰٫۵ ثانیه (حداکثر ۱۲ بار ≈ ۶s)
     اگر جزیره در دید باشد، ریشه هنوز placeholder است (ویژگی x-intersect سر جایش است)،
     کامپوننت خودش ثبت شده (self.el === $el) و هنوز lazyLoaded=false است، عینِ همان عبارتِ
     تولیدشده را روی ‎$el خودِ فرزند replay می‌کند. گشتِ خارج از دید bail می‌کند تا Lazy
     روی-اسکرول بی‌معنا نشود (x-intersect وقتی وارد دید شد خودش تریگر می‌کند). پرچم
     ‎__ipLazyPending‎ از دوبارکوست در پنجرهٔ in-flight جلوگیری می‌کند. در حالت سالم
     (x-intersect جواب داده و morph جایگزین کرده) شرط‌ها زودتر bail می‌کنند؛ فراخوانی
     تکراریِ سروری هم idempotent است (SupportLazyLoading::call → isLazyLoadAlreadyLoaded →
     returnEarly) و هیچ خطای کنسولی تولید نمی‌شود. --}}
@php
    $lazyTriggerGuard = '(function wait (left) { if (! $el.isConnected) return; const trigger = $el.getAttribute("x-intersect"); if (! trigger) return; if (! window.Livewire || ! window.Alpine || ! window.Alpine.evaluate) return; const r = $el.getBoundingClientRect(); if (! (r.bottom > 0 && r.top < (window.innerHeight || document.documentElement.clientHeight))) return; const self = $wire.__instance; if (! $el.__ipLazyPending && self && self.el === $el && self.snapshot?.memo?.lazyLoaded === false) { $el.__ipLazyPending = true; window.Alpine.evaluate($el, trigger); } if (left > 0) setTimeout(() => wait(left - 1), 500); })(12)';

    $skelClass = match ($section) {
        'stats' => 'mt-3 grid grid-cols-3 gap-2',
        'ledger' => 'mt-3 space-y-2',
        default => '',
    };
@endphp
<div x-init="{{ $lazyTriggerGuard }}" aria-hidden="true" class="{{ $skelClass }}">
@if ($section === 'stats')
    @foreach ([0, 1, 2] as $i)
        <span class="ip-skel h-[5.75rem] rounded-2xl" style="animation-delay: {{ $i * 0.08 }}s"></span>
    @endforeach
@elseif ($section === 'chart')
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
@elseif ($section === 'ledger')
    @foreach (range(1, 4) as $i)
        <span class="ip-skel block h-[4.1rem] rounded-2xl" style="animation-delay: {{ $i * 0.06 }}s"></span>
    @endforeach
@endif
{{-- deposits / bnpl — بخش‌های شرطی: خالی وقتی داده‌ای نیست --}}
</div>
