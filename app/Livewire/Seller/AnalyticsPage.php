<?php

namespace App\Livewire\Seller;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductView;
use App\Models\ShopVisit;
use App\Support\Fmt;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Seller — «تحلیل و رشد فروشگاه» (v0.56.0). The owner asked for the
 * admin-side growth/funnel capability INSIDE the seller panel too, so
 * sellers can self-analyze («این امکانات باید در پنل خود فروشنده هم
 * باشد، تا بتواند خودش آنالیز کند»).
 *
 * THE SELLER'S OWN 4-STEP FUNNEL over a chosen window (7/30/90 days):
 *   بازدید فروشگاه ← بازدید محصولات ← سفارش ثبت‌شده ← سفارش پرداخت‌شده
 * with step percentages (the leaky step is obvious), previous-period
 * comparison arrows, revenue/ABV KPIs, top-viewed products and
 * rule-based «نکات رشد» hints. Data comes from shop_visits,
 * product_views and order_items (60 s cached per window — flipping
 * windows is cheap; only the switched one may take time).
 *
 * NOT #[Lazy]: the whole page is one single-root static-ish card set
 * (no interactive children) following the GuidePage approved pattern —
 * the queries are cached and light.
 */
#[Layout('layouts.seller-slot')]
#[Title('تحلیل و رشد فروشگاه')]
class AnalyticsPage extends Component
{
    /** 7 | 30 | 90 — funnel window in days. */
    public string $window = '30';

    public function updatedWindow(): void
    {
        $this->resetErrorBag();
    }

    public function render()
    {
        $seller = auth('seller')->user();
        $shopId = (int) ($seller?->shop?->id ?? 0);

        $days = (int) $this->window;
        $from = CarbonImmutable::today()->subDays($days - 1)->startOfDay();
        $to = CarbonImmutable::today()->endOfDay();
        $prevFrom = $from->subDays($days);
        $prevTo = $from->subSecond();

        $cur = $this->metrics($shopId, $from, $to, $days);
        $prev = $this->metrics($shopId, $prevFrom, $prevTo, $days);

        // ── funnel assembly (counts + step % + bar width) ──
        $steps = [
            ['key' => 'visits', 'icon' => 'eye', 'label' => 'بازدید فروشگاه', 'hint' => 'چند نفر وارد فروشگاه شما شدند (بازدید یکتای روزانه)'],
            ['key' => 'pviews', 'icon' => 'package', 'label' => 'بازدید محصولات', 'hint' => 'چند بار محصولات شما باز و بررسی شدند'],
            ['key' => 'orders', 'icon' => 'bag', 'label' => 'سفارش ثبت‌شده', 'hint' => 'چند سفارش روی فروشگاه شما ثبت شد'],
            ['key' => 'paid', 'icon' => 'check', 'label' => 'سفارش پرداخت‌شده', 'hint' => 'چند سفارش به پرداخت موفق رسید'],
        ];

        $funnel = [];
        $prevCount = null;

        foreach ($steps as $i => $step) {
            $count = (int) ($cur[$step['key']] ?? 0);
            $stepPct = $prevCount !== null && $prevCount > 0 ? (int) round($count * 100 / $prevCount) : null;

            $funnel[] = $step + [
                'count' => $count,
                'stepPct' => $stepPct,
                'barPct' => $i === 0 ? 100 : max(2, $cur['visits'] > 0 ? (int) round($count * 100 / $cur['visits']) : 2),
            ];

            $prevCount = $count;
        }

        // ── conversion + KPIs ──
        $conversion = $cur['visits'] > 0 ? round($cur['paid'] * 100 / $cur['visits'], 1) : null;
        $abv = $cur['paid'] > 0 ? (int) round($cur['revenue'] / $cur['paid']) : null;

        $comparison = collect(['visits', 'pviews', 'orders', 'paid', 'revenue'])
            ->map(fn ($key) => [
                'key' => $key,
                'label' => ['visits' => 'بازدید فروشگاه', 'pviews' => 'بازدید محصول', 'orders' => 'سفارش', 'paid' => 'سفارش موفق', 'revenue' => 'فروش (تومان)'][$key],
                'current' => (int) $cur[$key],
                'previous' => (int) $prev[$key],
                'delta' => (int) $prev[$key] - (int) $cur[$key], // negative = growth (RTL arrow down = better)
            ]);

        // ── top viewed products in window ──
        $topProducts = ProductView::query()
            ->where('shop_id', $shopId)
            ->where('day', '>=', $from->toDateString())
            ->selectRaw('product_id, SUM(views) as v')
            ->groupBy('product_id')
            ->orderByDesc('v')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'name' => (string) (Product::query()->find($row->product_id)?->name ?? 'محصول حذف‌شده'),
                'views' => (int) $row->v,
            ]);

        // ── rule-based growth hints (same philosophy as admin funnel) ──
        $hints = $this->hints($cur);

        return view('livewire.seller.analytics-page', [
            'days' => $days,
            'windowLabel' => Fmt::fa($days).' روز اخیر',
            'funnel' => $funnel,
            'conversion' => $conversion,
            'abv' => $abv,
            'buyers' => $cur['buyers'],
            'revenue' => $cur['revenue'],
            'comparison' => $comparison,
            'topProducts' => $topProducts,
            'hints' => $hints,
        ])->title('تحلیل و رشد فروشگاه');
    }

    /** One metric bundle per period, 60 s cached per (shop, window-key). */
    private function metrics(int $shopId, CarbonImmutable $from, CarbonImmutable $to, int $days): array
    {
        return Cache::remember(
            'ip:analytics:v1:'.$shopId.':'.$days.':'.$from->toDateString(),
            60,
            fn () => $this->computeMetrics($shopId, $from, $to),
        );
    }

    private function computeMetrics(int $shopId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $empty = ['visits' => 0, 'pviews' => 0, 'orders' => 0, 'paid' => 0, 'revenue' => 0, 'buyers' => 0];

        if ($shopId === 0) {
            return $empty;
        }

        $visits = (int) ShopVisit::query()
            ->where('shop_id', $shopId)
            ->where('day', '>=', $from->toDateString())
            ->where('day', '<=', $to->toDateString())
            ->sum('count');

        $pviews = (int) ProductView::query()
            ->where('shop_id', $shopId)
            ->where('day', '>=', $from->toDateString())
            ->where('day', '<=', $to->toDateString())
            ->sum('views');

        $orderAgg = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.shop_id', $shopId)
            ->whereBetween('orders.created_at', [$from, $to])
            ->selectRaw('COUNT(DISTINCT orders.id) as orders')
            ->value('orders');

        $paidAgg = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.shop_id', $shopId)
            ->where('orders.status', 'paid')
            ->whereBetween('orders.paid_at', [$from, $to])
            ->selectRaw('COUNT(DISTINCT orders.id) as paid, COALESCE(SUM(order_items.unit_price * order_items.quantity), 0) as revenue')
            ->first();

        $buyers = Order::query()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$from, $to])
            ->whereHas('items', fn ($q) => $q->where('shop_id', $shopId))
            ->distinct('customer_id')
            ->count('customer_id');

        return [
            'visits' => $visits,
            'pviews' => $pviews,
            'orders' => (int) $orderAgg,
            'paid' => (int) ($paidAgg->paid ?? 0),
            'revenue' => (int) ($paidAgg->revenue ?? 0),
            'buyers' => (int) $buyers,
        ];
    }

    /** Rule-based tips — explain WHERE the funnel leaks and what to do. */
    private function hints(array $cur): array
    {
        $hints = [];

        $visits = (int) $cur['visits'];
        $pviews = (int) $cur['pviews'];
        $paid = (int) $cur['paid'];

        if ($visits === 0 && $pviews === 0) {
            $hints[] = ['icon' => 'zap', 'tone' => 'amber', 'text' => 'هنوز بازدیدی ثبت نشده. لینک فروشگاه را در بیو اینستاگرام بگذارید و هر پست/استوری، مشتری را به همین آدرس هدایت کنید؛ «نردبان» هم شما را در صدر صفحهٔ اول مالونا نمایش می‌دهد.'];

            return $hints;
        }

        if ($visits > 0 && $pviews < $visits * 0.5) {
            $hints[] = ['icon' => 'package', 'tone' => 'amber', 'text' => 'خیلی‌ها فروشگاه را باز می‌کنند اما محصولات را نمی‌بینند. عکس اول و عنوان محصولات را جذاب‌تر کنید و برای محصولات مهم استوری بگذارید.'];
        }

        if ($pviews > 0 && $paid === 0) {
            $hints[] = ['icon' => 'coins', 'tone' => 'rose', 'text' => 'محصولات دیده می‌شوند ولی تبدیل به خرید نمی‌شوند؛ قیمت، تخفیف، توضیحات و موجودی را بازبینی کنید و با کد تخفیف محدود، خرید را ترغیب کنید.'];
        }

        if ($paid > 0) {
            $hints[] = ['icon' => 'check', 'tone' => 'emerald', 'text' => 'فروش در این بازه موفق بوده. همان‌چه کار کرد را ادامه دهید و با نردبان و استوری، دیده‌شدن را بیشتر کنید.'];
        }

        if ($paid > 0 && $visits >= 20) {
            $pct = round($paid * 100 / $visits, 1);
            $hints[] = ['icon' => 'chart', 'tone' => 'sky', 'text' => 'نرخ تبدیل بازدید به خرید شما '.$pct.'٪ است؛ میانگین سبد و مشتری‌های برگشته را در گزارش‌ها دنبال کنید.'];
        }

        return $hints;
    }
}
