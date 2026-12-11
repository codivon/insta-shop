<?php

namespace App\Livewire\Seller;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Shop;
use App\Support\Fmt;
use App\Support\JDate;
use Carbon\CarbonImmutable;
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

        $base = Product::query()->where('shop_id', $shop->id);

        $stats = [
            'total' => (clone $base)->count(),
            'published' => (clone $base)->where('status', 'published')->count(),
            'outOfStock' => (clone $base)->where('stock', 0)->count(),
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

        /* paid order_items of this shop inside the window */
        $rows = OrderItem::query()
            ->selectRaw('order_items.unit_price, order_items.quantity, orders.paid_at, orders.id as order_id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.shop_id', $shop->id)
            ->where('orders.status', 'paid')
            ->whereBetween('orders.paid_at', [$from, $to])
            ->get();

        $ordersCount = $rows->pluck('order_id')->unique()->count();
        $total = (int) $rows->sum(fn ($r) => (int) $r->unit_price * (int) $r->quantity);

        /* bucketize */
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

        foreach ($rows as $row) {
            if (! $row->paid_at) {
                continue;
            }

            $paid = CarbonImmutable::parse($row->paid_at);

            $key = match ($this->chartMode) {
                'daily' => $paid->toDateString(),
                'monthly' => JDate::monthKey($paid),
                default => JDate::yearKey($paid),
            };

            if (isset($buckets[$key])) {
                $buckets[$key]['value'] = ($buckets[$key]['value'] ?? 0) + (int) $row->unit_price * (int) $row->quantity;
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

        return [
            'series' => $series,
            'total' => $total,
            'orders' => $ordersCount,
            'max' => max($series->max('value'), 1),
        ];
    }
}
