<?php

namespace App\Livewire\Seller;

use App\Models\BankCard;
use App\Models\Carrier;
use App\Models\Product;
use App\Models\PushSubscription;
use App\Models\Shop;
use App\Models\Story;
use App\Support\Bump\BumpService;
use App\Support\Fmt;
use App\Support\JDate;
use App\Support\SellerExport;
use App\Support\SellerIdentity;
use App\Support\SellerOnboarding;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * صفحهٔ خانهٔ فروشنده — پوستهٔ ثابت لحظه‌ای.
 *
 * NOT #[Lazy] anymore (v0.38.0 — همان الگوی تأییدشدهٔ صفحهٔ پروفایل در
 * v0.37.0): header, greeting «سلام عزیز، امروز چیکار می‌کنیم؟ ☀️», the
 * «اولین محصولت را اضافه کن!» prompt, «فروشگاه من» button, راه‌اندازی
 * فروشگاه setup card and دسترسی سریع all render inline with the page
 * HTML — wire:navigate swaps them instantly from the prefetch cache.
 * The ONLY data parts (۳ باکس محصول/منتشرشده/ناموجود + نمودار فروش) are
 * two #[Lazy] islands of the HomeStats child and stream in with their
 * own same-height skeletons. The «بازدید استوری‌ها» card stays static on
 * the page (one light indexed query, limit 10).
 *
 * The greeting headline still needs to know «هنوز محصولی نداری» /
 * «X محصول ناموجود شده» server-side, so render() keeps two cheap COUNT
 * queries — the full stat boxes are computed inside HomeStats.
 */
#[Layout('layouts.seller-slot')]
class Home extends Component
{
    /** Public storefront address of this shop (only when the shop is publicly visible). */
    public function getStorefrontUrlProperty(): ?string
    {
        $seller = auth('seller')->user();

        if (! $seller || $seller->status !== 'approved') {
            return null; // pending shops 404 publicly → hide the button
        }

        $shop = Shop::ensureForSeller($seller);

        // v0.69.0 — a PAUSED shop 404s publicly; the paused banner on the
        // home page explains it — hide the dead «مشاهده فروشگاه من» button.
        if ($shop->status !== 'active') {
            return null;
        }

        $handle = $shop->instagram_username ?: $seller->instagram_username;

        // v0.69.0 — the direct form (دامنه/{handle}) — owner request: the
        // «فروشگاه من» button shows/copies the shortest shareable link.
        return $handle ? route('storefront.root', ['instagram' => $handle]) : null;
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی‌شده — ریدایرکت به ورود به‌جای TypeError
            // «ensureForSeller(): null given» (گزارش تولید؛ گارد حفظ شد حتی
            // با اینکه صفحه دیگر Lazy نیست).
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.seller-page-skeleton');
        }

        $shop = Shop::ensureForSeller($seller);

        // فقط دو شمارشِ سبک برای تیتر کارت سلام («اولین محصولت را اضافه کن!» /
        // «X محصولت ناموجود شده») — ۳ باکس آمار خودشان در فرزند Lazy یعنی
        // HomeStats حساب می‌شوند.
        // PERF: هر دو شمارش در یک SELECT شرطی (۱ کوئری به‌جای ۲) — نتیجهٔ
        // یکسان؛ $base جداگانه برای recentProducts (انتخاب کامل ستون‌ها) می‌ماند.
        $aggregate = Product::query()
            ->where('shop_id', $shop->id)
            ->selectRaw('COUNT(*) AS total, COALESCE(SUM(stock = 0), 0) AS out_of_stock')
            ->first();

        $stats = [
            'total' => (int) $aggregate->total,
            'outOfStock' => (int) $aggregate->out_of_stock,
        ];

        $base = Product::query()->where('shop_id', $shop->id);

        $storyChart = $this->storyChart($shop);

        return view('livewire.seller.home', [
            'shop' => $shop,
            'stats' => $stats,
            'storefrontUrl' => $this->storefrontUrl,
            'activeSubscription' => $seller?->activeSubscription(),
            'bumpEnabled' => BumpService::enabled(),
            'storyChart' => $storyChart['series'],
            'storyChartMax' => $storyChart['max'],
            'storyChartTotal' => $storyChart['total'],
            'recentProducts' => (clone $base)->with('mainImage')->latest()->take(4)->get(),
            'onboarding' => $this->onboarding($shop),
        ])->title('خانه فروشنده');
    }

    /** v0.53.0 — expired banner: products CSV (data-preservation promise). */
    public function exportProductsCsv()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            $this->redirect(route('seller.login'), navigate: true);

            return null;
        }

        return SellerExport::productsResponse(Shop::ensureForSeller($seller));
    }

    /** v0.53.0 — expired banner: orders CSV. */
    public function exportOrdersCsv()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            $this->redirect(route('seller.login'), navigate: true);

            return null;
        }

        return SellerExport::ordersResponse(Shop::ensureForSeller($seller));
    }

    /**
     * Store-setup checklist for the home page: 5 essential steps the seller
     * must complete IN ORDER. Completed steps are dropped from the list;
     * the first unfinished one is the active call-to-action and the rest
     * stay locked. The whole card disappears once everything is done.
     *
     * The 4 exists() probes are memoized for 60s per seller — every
     * wire:click re-render skips them. The memo is FLUSHED by every
     * completion point (product/carrier/card saved, push device
     * registered — App\Support\SellerOnboarding::flush) so a freshly
     * completed step disappears from the checklist on the very next
     * render, not «بعد چند رفرش».
     */
    private function onboarding(Shop $shop): array
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            return $this->computeOnboarding($shop, null);
        }

        return Cache::remember(
            SellerOnboarding::cacheKey($seller->id),
            60,
            fn () => $this->computeOnboarding($shop, $seller),
        );
    }

    /** Uncached onboarding computation (same array shape the blade consumes). */
    private function computeOnboarding(Shop $shop, ?object $seller): array
    {
        $shopId = $shop->id;

        $steps = [
            [
                'key' => 'product',
                'title' => 'افزودن محصول',
                'desc' => 'اولین محصول خود را با عکس و قیمت ثبت کنید.',
                'href' => route('seller.products.create'),
                'icon' => 'package',
                'done' => Product::query()->where('shop_id', $shopId)->exists(),
            ],
            [
                'key' => 'shipping',
                'title' => 'افزودن روش ارسال',
                'desc' => 'روش‌های حمل‌ونقل و هزینه ارسال را تعیین کنید.',
                'href' => route('seller.shipping'),
                'icon' => 'truck',
                'done' => Carrier::query()->where('shop_id', $shopId)->exists(),
            ],
            [
                'key' => 'card',
                'title' => 'افزودن کارت بانکی',
                'desc' => 'کارت بانکی خود را برای تسویه فروش‌ها ثبت کنید.',
                'href' => route('seller.cards'),
                'icon' => 'credit-card',
                'done' => BankCard::query()->where('seller_id', $seller?->id)->exists(),
            ],
            [
                'key' => 'push',
                'title' => 'فعال‌سازی نوتیفیکیشن',
                'desc' => 'برای اطلاع فوری از سفارش‌های جدید، نوتیفیکیشن دستگاه را روشن کنید.',
                'href' => route('seller.notifications'),
                'icon' => 'bell',
                'done' => $seller ? PushSubscription::query()
                    ->where('audience', PushSubscription::AUDIENCE_SELLER)
                    ->where('seller_id', $seller->id)
                    ->exists() : false,
            ],
        ];

        // v0.84.0 — «تکمیل پروفایل»: قدمِ اولِ چک‌لیست، فقط وقتی مدیر
        // «دریافت مدارک و مجوزها» را روشن کرده باشد (درخواست صاحب سایت:
        // «مرحله اول باید قرار بگیره اگه فعال باشه»). تمام‌شدنش یعنی همهٔ
        // مواردِ اجباری پُر شده و در وضعیتِ «ردشده» هم نیست.
        if (SellerIdentity::enabled()) {
            array_unshift($steps, [
                'key' => 'profile',
                'title' => 'تکمیل پروفایل',
                'desc' => 'اطلاعات شخصی و مدارک لازم را برای تأیید فروشندگی وارد کنید.',
                'href' => route('seller.profile.identity'),
                'icon' => 'user',
                'done' => $seller ? SellerIdentity::checklistDone((int) $seller->id) : false,
            ]);
        }

        $doneCount = count(array_filter($steps, fn ($s) => $s['done']));

        $remaining = collect($steps)
            ->filter(fn ($s) => ! $s['done'])
            ->values()
            ->all(); // plain list — cache unserializes with allowed_classes=false

        return [
            'steps' => $steps,
            'remaining' => $remaining,
            'doneCount' => $doneCount,
            'total' => count($steps),
            'allDone' => $doneCount === count($steps),
        ];
    }

    /** Views per story (recent 10) for the story-stats chart on the home page. */
    private function storyChart(Shop $shop): array
    {
        $stories = Story::query()
            ->where('shop_id', $shop->id)
            ->orderByDesc('id')
            ->limit(10)
            ->get(['id', 'caption', 'link_title', 'views', 'created_at']);

        return [
            'series' => $stories->map(fn (Story $story) => [
                'value' => (int) $story->views,
                'label' => $story->caption !== null && $story->caption !== ''
                    ? mb_substr($story->caption, 0, 16)
                    : ($story->link_title !== null && $story->link_title !== '' ? mb_substr($story->link_title, 0, 16) : 'استوری #'.Fmt::toFa($story->id)),
                'date' => JDate::date($story->created_at),
            ]),
            'max' => max(1, (int) $stories->max('views')),
            'total' => (int) $stories->sum('views'),
        ];
    }
}
