<?php

namespace App\Livewire\Seller;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Shop;
use App\Support\Fmt;
use App\Support\JDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Lazy;
use Livewire\Component;

/**
 * بخش داده‌ای صفحهٔ خانهٔ فروشنده (۳ باکس آمار + نمودار فروش) — فرزند
 * Lazy جدا از خودِ صفحه.
 *
 * The home page renders INSTANTLY (header, greeting «سلام عزیز، امروز
 * چیکار می‌کنیم؟ ☀️», «اولین محصولت را اضافه کن!» prompt, «فروشگاه من»
 * button, راه‌اندازی فروشگاه setup card, دسترسی سریع — all static).
 * Only the data parts stream in after page load, exactly per client
 * request (v0.38.0): «موارد ثابت لحظه‌ای باشند؛ لودینگ فقط برای ۳ باکس
 * اطلاعات و نمودار فروش» — همان الگوی تأییدشدهٔ صفحهٔ پروفایل
 * (ProfilePage + ProfileStats در v0.37.0).
 *
 * Two islands of this ONE component sit on the home page:
 *   part="boxes" → ۳ باکس محصول / منتشرشده / ناموجود (داخل کارت سلام)
 *   part="chart" → نمودار فروش + فیلتر روزانه/ماهانه/سالانه + بازه شمسی
 * Each streams in with its own same-height skeleton (home-stats-skeleton).
 */
#[Lazy]
class HomeStats extends Component
{
    /** Which island this instance renders: stats boxes or the sales chart. */
    public string $part = 'boxes'; // boxes | chart

    /* ── chart controls (only meaningful for part="chart") ── */
    public string $chartMode = 'daily'; // daily | monthly | yearly

    public string $chartFrom = '';

    public string $chartTo = '';

    public function mount(): void
    {
        if ($this->part !== 'chart') {
            return;
        }

        // default window: last 7 days (paid sales chart)
        $this->chartTo = CarbonImmutable::today()->toDateString();
        $this->chartFrom = CarbonImmutable::today()->subDays(6)->toDateString();
    }

    public function setChartMode(string $mode): void
    {
        $this->chartMode = in_array($mode, ['daily', 'monthly', 'yearly'], true) ? $mode : 'daily';
        // a sensible window per mode
        $today = CarbonImmutable::today();

        $this->chartTo = $today->toDateString();

        $this->chartFrom = match ($this->chartMode) {
            'daily' => $today->subDays(6)->toDateString(),
            'monthly' => $today->subMonths(5)->startOfMonth()->toDateString(),
            default => $today->subYears(3)->startOfYear()->toDateString(),
        };
    }

    public function placeholder(array $params = [])
    {
        // Lazy placeholder receives the TAG params array as its first (and
        // only) argument — Livewire wraps/wire passes it positionally, so the
        // per-island skeleton branch reads part from it.
        return view('livewire.partials.home-stats-skeleton', [
            'part' => $params['part'] ?? $this->part,
        ]);
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update (Lazy) — ریدایرکت به ورود، نه TypeError
            // «ensureForSeller(): null given» (همان گارد صفحهٔ پروفایل).
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.home-stats-skeleton', ['part' => $this->part]);
        }

        $shop = Shop::ensureForSeller($seller);

        if ($this->part === 'chart') {
            $chart = $this->salesChart($shop);

            return view('livewire.seller.home-stats', [
                'part' => 'chart',
                'chart' => $chart['series'],
                'chartTotal' => $chart['total'],
                'chartOrders' => $chart['orders'],
                'chartMax' => $chart['max'],
            ]);
        }

        // PERF: سه شمارش ساده در یک SELECT شرطی (۱ کوئری به‌جای ۳) —
        // COUNT(*) و SUM(شرط) دقیقاً همان مقایسه‌های where() را روی همان
        // ردیف‌ها انجام می‌دهند؛ نتیجهٔ یکسان، فقط در یک پاس.
        $aggregate = Product::query()
            ->where('shop_id', $shop->id)
            ->selectRaw(
                "COUNT(*) AS total, COALESCE(SUM(status = 'published'), 0) AS published, COALESCE(SUM(stock = 0), 0) AS out_of_stock"
            )
            ->first();

        $stats = [
            'total' => (int) $aggregate->total,
            'published' => (int) $aggregate->published,
            'outOfStock' => (int) $aggregate->out_of_stock,
        ];

        return view('livewire.seller.home-stats', [
            'part' => 'boxes',
            'stats' => $stats,
        ]);
    }

    /**
     * Paid-sales series for the selected window & granularity.
     * Returns [series (label/value/count/today), total, orders, max].
     * (از صفحهٔ خانه به همین فرزند Lazy منتقل شد — v0.38.0)
     *
     * Memoized 60s per shop+mode+window: every wire:click re-render of the
     * chart island skips the aggregation query entirely.
     */
    private function salesChart(Shop $shop): array
    {
        try {
            $from = CarbonImmutable::parse($this->chartFrom)->startOfDay();
            $to = CarbonImmutable::parse($this->chartTo)->endOfDay();
        } catch (\Throwable) {
            $from = CarbonImmutable::today()->subDays(6)->startOfDay();
            $to = CarbonImmutable::today()->endOfDay();
        }

        if ($from->gt($to)) {
            [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
        }

        // hard caps keep the query + loop light on shared hosting
        $from = match ($this->chartMode) {
            'daily' => $from->max(CarbonImmutable::today()->subDays(91)->startOfDay()),
            'monthly' => $from->max(CarbonImmutable::today()->subYears(3)->startOfDay()),
            default => $from->max(CarbonImmutable::today()->subYears(9)->startOfDay()),
        };

        // window is part of the key — sellers can pick a custom range
        $key = sprintf(
            'ip:home:chart:%d:%s:%s:%s:v1',
            $shop->id,
            $this->chartMode,
            $from->toDateString(),
            $to->toDateString(),
        );

        return Cache::remember($key, 60, fn () => $this->computeSalesChart($shop, $from, $to));
    }

    /** Uncached aggregation — same result shape as the old raw-rows version. */
    private function computeSalesChart(Shop $shop, CarbonImmutable $from, CarbonImmutable $to): array
    {
        /* paid order_items of this shop inside the window, pre-aggregated in SQL
           to ONE row per paid_at day (DATE() works on sqlite AND mysql). The
           Jalali bucket labels are still built in PHP below — only ≤1 row per
           day crosses the wire now, instead of every order item row. */
        $rows = OrderItem::query()
            ->selectRaw(
                'DATE(orders.paid_at) as day, '
                .'SUM(order_items.unit_price * order_items.quantity) as value, '
                .'COUNT(DISTINCT order_items.order_id) as orders'
            )
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.shop_id', $shop->id)
            ->where('orders.status', 'paid')
            ->whereBetween('orders.paid_at', [$from, $to])
            ->groupByRaw('DATE(orders.paid_at)')
            ->get();

        $total = 0;
        $ordersCount = 0;

        /* per-day sums; per-day DISTINCT order ids sum up to the window's
           DISTINCT orders because every item of an order shares its paid_at. */
        $dayTotals = [];

        foreach ($rows as $row) {
            if (! $row->day) {
                continue;
            }

            $value = (int) $row->value;
            $total += $value;
            $ordersCount += (int) $row->orders;
            $dayTotals[$row->day] = $value;
        }

        /* bucketize (unchanged Jalali bucket logic) */
        $buckets = [];

        if ($this->chartMode === 'daily') {
            $cursor = $from->startOfDay();
            $steps = $from->diffInDays($to->endOfDay()) + 1;
            for ($i = 0; $i < min((int) $steps, 92); $i++) {
                $key = $cursor->toDateString();
                $buckets[$key] = [
                    'label' => $cursor->locale('fa')->dayName.' '.Fmt::fa($cursor->day),
                    'sort' => $key,
                    'today' => $key === CarbonImmutable::today()->toDateString(),
                ];
                $cursor = $cursor->addDay();
            }
        } elseif ($this->chartMode === 'monthly') {
            $buckets = JDate::monthBuckets($from, $to, withYear: false);
        } else {
            $buckets = JDate::yearBuckets($from, $to);
        }

        /* map each SQL day-row onto its Jalali bucket (memoized per month/year) */
        $jalaliKeys = [];

        foreach ($dayTotals as $day => $value) {
            $key = match ($this->chartMode) {
                'daily' => $day,
                'monthly' => $jalaliKeys[substr($day, 0, 7)]
                    ??= JDate::monthKey(CarbonImmutable::parse($day)),
                default => $jalaliKeys[substr($day, 0, 4)]
                    ??= JDate::yearKey(CarbonImmutable::parse($day)),
            };

            if (isset($buckets[$key])) {
                $buckets[$key]['value'] = ($buckets[$key]['value'] ?? 0) + $value;
            }
        }

        $series = collect($buckets)
            ->sortBy('sort')
            ->map(fn ($b) => [
                'label' => $b['label'],
                'value' => (int) ($b['value'] ?? 0),
                'today' => $b['today'],
            ])
            ->values();

        /* plain list — this app's cache unserializes with allowed_classes=false
           (config/cache.php serializable_classes=false), so Collections must
           never cross a cache round-trip. The blade foresees plain arrays. */
        return [
            'series' => $series->all(),
            'total' => $total,
            'orders' => $ordersCount,
            'max' => max($series->max('value'), 1),
        ];
    }
}
