<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Models\ActivityLog;
use App\Models\Banner;
use App\Models\Order;
use App\Models\SellerSubscription;
use App\Models\Story;
use App\Models\StoryView;
use App\Support\Fmt;
use App\Support\SchemaReady;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Admin dashboard — real system-wide statistics.
 * Replaces the Phase-1 placeholder ("roadmap") page.
 */
#[Layout('layouts.admin-slot')]
class Dashboard extends Component
{
    use GuardsPermissions;

    protected static string $permission = 'admin.dashboard';

    // ── Computed stats ───────────────────────────────────────────────
    // Every aggregate below goes through ONE batched cache entry with a 60s
    // TTL — the dashboard re-runs these GROUP BY queries on every render and
    // on slow shared hosting they were the biggest page-load cost (N9).
    private const STATS_TTL = 60;

    // v4: ONE BATCHED cache key. v3 cached each stat under its own key —
    // with CACHE_STORE=database (shared-hosting default) a warm dashboard
    // still cost ~13 `select * from cache` round trips per render (measured
    // 21 queries total on MariaDB, 13 of them cache reads). All stats now
    // live in a single JSON blob: one cache read when warm, one write when
    // cold. Same JSON-ONLY discipline as v2 (config/cache.php ships
    // «serializable_classes => false», so objects must never enter cache —
    // every payload below is a plain array).
    private ?array $statsMemo = null;

    private function stats(): array
    {
        if ($this->statsMemo !== null) {
            return $this->statsMemo;
        }

        $cacheKey = 'admin.dash.v4.all';

        try {
            $hit = Cache::get($cacheKey);

            if (is_string($hit)) {
                try {
                    $decoded = json_decode($hit, true, 512, JSON_THROW_ON_ERROR);
                } catch (\JsonException) {
                    $decoded = null; // corrupted payload → recompute below
                }

                if (is_array($decoded) && array_key_exists('sellers', $decoded)) {
                    return $this->statsMemo = $decoded;
                }
            }

            $fresh = $this->computeStats();

            Cache::put($cacheKey, json_encode($fresh, JSON_UNESCAPED_UNICODE), self::STATS_TTL);

            return $this->statsMemo = $fresh;
        } catch (\Throwable) {
            return $this->statsMemo = $this->computeStats(); // cache store unavailable
        }
    }

    /** Cold path: every dashboard aggregate, re-aligned into one array. */
    private function computeStats(): array
    {
        $hist = $this->statusHistograms();

        return [
            'sellers' => $this->histogramCell($hist['sellers'] ?? [], ['pending', 'approved']),
            'customers' => $this->histogramCell($hist['customers'] ?? [], ['blocked']),
            'shops' => $this->histogramCell($hist['shops'] ?? [], ['active']),
            'products' => $this->histogramCell($hist['products'] ?? [], ['published', 'draft']),
            'orderStats' => $this->computeOrderStats($hist['orders'] ?? []),
            'chart' => $this->computeChart(),
            'storyChart' => $this->computeStoryChart(),
            'storyStats' => $this->computeStoryStats(),
            'revenue' => $this->computeRevenue(),
            'revenueChart' => $this->computeRevenueChart(),
            'banners' => (int) Banner::query()->where('is_active', true)->count(),
        ];
    }

    /** One cell of the combined status histogram (per table). */
    private function histogramCell(array $byStatus, array $needed): array
    {
        $cell = ['total' => array_sum(array_map(fn ($v) => (int) ($v['total'] ?? 0), $byStatus))];

        foreach ($needed as $status) {
            $cell[$status] = (int) ($byStatus[$status]['total'] ?? 0);
        }

        return $cell;
    }

    /** All five «status → count» histograms in ONE UNION ALL query.
     *  Plain DB::table (stdClass rows) — no model hydration, and the same
     *  column shape on every branch keeps MySQL, MariaDB and SQLite happy.
     *  The orders branch also carries per-status amount sums so the
     *  «paid amount» KPI needs no extra query. */
    private function statusHistograms(): array
    {
        $union = DB::table('sellers')
            ->selectRaw("'sellers' as k, status, count(*) as total, 0 as amount")
            ->groupBy('status')
            ->unionAll(DB::table('customers')
                ->selectRaw("'customers' as k, status, count(*) as total, 0 as amount")
                ->groupBy('status'))
            ->unionAll(DB::table('shops')
                ->selectRaw("'shops' as k, status, count(*) as total, 0 as amount")
                ->groupBy('status'))
            ->unionAll(DB::table('products')
                ->selectRaw("'products' as k, status, count(*) as total, 0 as amount")
                ->groupBy('status'))
            ->unionAll(DB::table('orders')
                ->selectRaw("'orders' as k, status, count(*) as total, coalesce(sum(total_amount),0) as amount")
                ->groupBy('status'));

        $out = [];

        foreach ($union->get() as $row) {
            $out[$row->k][$row->status] = ['total' => (int) $row->total, 'amount' => (int) $row->amount];
        }

        return $out;
    }

    private function computeOrderStats(array $orders): array
    {
        // Per-status totals (and the paid amount) already come from the
        // five-table UNION histogram — only «today» needs its own query.
        $today = DB::table('orders')
            ->whereDate('created_at', Carbon::today())
            ->selectRaw('count(*) as total, coalesce(sum(case when status = ? then total_amount else 0 end),0) as paid_amount', ['paid'])
            ->first();

        return [
            'total' => array_sum(array_map(fn ($v) => $v['total'], $orders)),
            'paid' => (int) ($orders['paid']['total'] ?? 0),
            'pending' => (int) ($orders['pending']['total'] ?? 0),
            'paidAmount' => (int) ($orders['paid']['amount'] ?? 0),
            'todayCount' => (int) ($today->total ?? 0),
            'todayPaid' => (int) ($today->paid_amount ?? 0),
        ];
    }

    /** Orders per day for the last 7 days (count + paid amount).
     *  PLAIN ARRAY (JSON-cache friendly) — the computed property wraps it
     *  in a Collection so the view keeps its ->sum()/->max() API. */
    private function computeChart(): array
    {
        $from = Carbon::today()->subDays(6);

        $rows = Order::query()
            ->whereBetween('created_at', [$from->copy()->startOfDay(), Carbon::today()->endOfDay()])
            ->selectRaw("date(created_at) as day, count(*) as orders,
                coalesce(sum(case when status = 'paid' then total_amount else 0 end),0) as amount")
            ->groupBy('day')
            ->get()
            ->keyBy(fn ($row) => (string) $row->day);

        $out = [];

        for ($i = 0; $i < 7; $i++) {
            $day = $from->copy()->addDays($i);
            $key = $day->toDateString();
            $row = $rows[$key] ?? null;
            $dayName = $day->locale('fa')->dayName;

            $out[] = [
                'label' => $dayName,
                // Single letter («چ») for narrow mobile columns — full
                // weekday names can't shrink below ~45px each and were
                // blowing the chart outside its card on phones.
                'short' => mb_substr($dayName, 0, 1),
                'orders' => (int) ($row->orders ?? 0),
                'amount' => (int) ($row->amount ?? 0),
                'today' => $i === 6,
            ];
        }

        return $out;
    }

    /** Story views per day for the last 14 days (from story_views records). */
    private function computeStoryChart(): array
    {
        if (! SchemaReady::check('story_views')) {
            return [];
        }

        $from = Carbon::today()->subDays(13);

        $rows = StoryView::query()
            ->whereBetween('created_at', [$from->copy()->startOfDay(), Carbon::today()->endOfDay()])
            ->selectRaw('date(created_at) as day, count(*) as views')
            ->groupBy('day')
            ->get()
            ->keyBy(fn ($row) => (string) $row->day);

        $out = [];

        for ($i = 0; $i < 14; $i++) {
            $day = $from->copy()->addDays($i);
            $key = $day->toDateString();
            $row = $rows[$key] ?? null;
            $dayName = $day->locale('fa')->dayName;

            $out[] = [
                'label' => $dayName,
                // Mobile-friendly single letter — see orders chart above.
                'short' => mb_substr($dayName, 0, 1),
                'views' => (int) ($row->views ?? 0),
                'today' => $i === 13,
            ];
        }

        return $out;
    }

    private function computeStoryStats(): array
    {
        if (! SchemaReady::check('stories')) {
            return ['running' => 0, 'views' => 0];
        }

        return [
            'running' => Story::query()->where('status', Story::STATUS_APPROVED)->running()->count(),
            'views' => (int) Story::query()->sum('views'),
        ];
    }

    /* ───────── v0.23.0 — درآمد پلتفرم (اعداد + نمودار) ───────── */

    /**
     * Platform revenue totals: received commissions (paid orders) +
     * subscription sales. All-time for the hero number, last 30 days for
     * the trend hint. Plain array → JSON-cache friendly.
     */
    private function computeRevenue(): array
    {
        $commission = Order::query()
            ->where('status', 'paid')
            ->whereNotNull('commissions')
            ->get(['commissions'])
            ->sum(fn ($order) => (int) collect($order->commissions ?? [])->sum('commission_amount'));

        $subscription = (int) SellerSubscription::query()->where('price_paid', '>', 0)->sum('price_paid');

        $from30 = Carbon::today()->subDays(29)->startOfDay();

        $commission30 = Order::query()
            ->where('status', 'paid')
            ->whereNotNull('commissions')
            ->whereBetween('paid_at', [$from30, now()])
            ->get(['commissions'])
            ->sum(fn ($order) => (int) collect($order->commissions ?? [])->sum('commission_amount'));

        $subscription30 = (int) SellerSubscription::query()
            ->where('price_paid', '>', 0)
            ->whereBetween('created_at', [$from30, now()])
            ->sum('price_paid');

        return [
            'total' => (int) $commission + $subscription,
            'commission' => (int) $commission,
            'subscription' => $subscription,
            'total30' => (int) $commission30 + $subscription30,
        ];
    }

    /** 14-day STACKED revenue chart (commission + subscription). */
    private function computeRevenueChart(): array
    {
        $from = Carbon::today()->subDays(13);
        $window = [$from->copy()->startOfDay(), now()];

        $commissionByDay = Order::query()
            ->where('status', 'paid')
            ->whereNotNull('commissions')
            ->whereBetween('paid_at', $window)
            ->get(['paid_at', 'commissions'])
            ->groupBy(fn ($order) => $order->paid_at?->format('Y-m-d'))
            ->map(fn ($dayOrders) => (int) $dayOrders
                ->flatMap(fn ($order) => collect($order->commissions ?? []))
                ->sum('commission_amount'));

        $subscriptionByDay = SellerSubscription::query()
            ->where('price_paid', '>', 0)
            ->whereBetween('created_at', $window)
            ->get(['created_at', 'price_paid'])
            ->groupBy(fn ($row) => $row->created_at?->format('Y-m-d'))
            ->map(fn ($rows) => (int) $rows->sum('price_paid'));

        $out = [];

        for ($i = 0; $i < 14; $i++) {
            $day = $from->copy()->addDays($i);
            $key = $day->toDateString();
            $dayName = $day->locale('fa')->minDayName;
            $commission = (int) ($commissionByDay[$key] ?? 0);
            $subscription = (int) ($subscriptionByDay[$key] ?? 0);

            $out[] = [
                'label' => $dayName.' '.Fmt::toFa($day->day),
                'short' => mb_substr($dayName, 0, 1),
                'commission' => $commission,
                'subscription' => $subscription,
                'total' => $commission + $subscription,
                'today' => $i === 13,
            ];
        }

        return $out;
    }

    /* ─────────────── computed properties (batched reads) ─────────────── */

    public function getSellersProperty(): array
    {
        return $this->stats()['sellers'];
    }

    public function getCustomersProperty(): array
    {
        return $this->stats()['customers'];
    }

    public function getShopsProperty(): array
    {
        return $this->stats()['shops'];
    }

    public function getProductsProperty(): array
    {
        return $this->stats()['products'];
    }

    public function getOrderStatsProperty(): array
    {
        return $this->stats()['orderStats'];
    }

    /** Collection wrapper preserved for the view's ->sum()/->max() API. */
    public function getChartProperty(): Collection
    {
        return collect($this->stats()['chart']);
    }

    public function getStoryChartProperty(): Collection
    {
        return collect($this->stats()['storyChart']);
    }

    public function getStoryStatsProperty(): array
    {
        return $this->stats()['storyStats'];
    }

    public function getRevenueProperty(): array
    {
        return $this->stats()['revenue'];
    }

    public function getRevenueChartProperty(): Collection
    {
        return collect($this->stats()['revenueChart']);
    }

    /** Active home visuals (hero slides + banner cards) for the dashboard tile. */
    public function getBannersProperty(): int
    {
        return (int) $this->stats()['banners'];
    }

    public function getRecentOrdersProperty(): Collection
    {
        return Order::query()
            ->with(['customer:id,full_name,phone'])
            ->latest('id')
            ->limit(8)
            ->get();
    }

    public function render()
    {
        return view('livewire.admin.dashboard', [
            'sellers' => $this->sellers,
            'customers' => $this->customers,
            'shops' => $this->shops,
            'products' => $this->products,
            'orderStats' => $this->orderStats,
            'chart' => $this->chart,
            'storyChart' => $this->storyChart,
            'storyStats' => $this->storyStats,
            'banners' => $this->banners,
            'recentOrders' => $this->recentOrders,
            'recentActivities' => $this->recentActivities(),
            'revenue' => $this->revenue,
            'revenueChart' => $this->revenueChart,
        ])->title('داشبورد مدیریت')
            ->layout('layouts.admin-slot', ['breadcrumb' => 'مدیریت کل — داشبورد']);
    }

    /** Latest audit-trail entries for the «فعالیت‌های اخیر» widget. */
    protected function recentActivities()
    {
        try {
            if (! SchemaReady::check('activity_logs')) {
                return collect();
            }

            return ActivityLog::query()->latest()->limit(7)->get();
        } catch (\Throwable) {
            return collect();
        }
    }
}
