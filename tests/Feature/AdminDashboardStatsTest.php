<?php

namespace Tests\Feature;

use App\Livewire\Admin\Dashboard;
use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\CreatesCheckoutFixtures;
use Tests\TestCase;

/**
 * v0.75.0 — admin dashboard batched stats.
 *
 * The v3 dashboard cached each stat under its own key: with the shared-
 * hosting default CACHE_STORE=database a warm render still paid ~13 cache
 * round trips per view (measured 21 queries on MariaDB, 13 of them cache
 * reads). v4 holds every stat in ONE cache entry and merges the five
 * per-status histograms into a single UNION ALL query.
 *
 * These tests pin: correct KPI math on fixture data, the batched key
 * layout, warm-render behavior (no aggregate recompute) and the cold-path
 * histogram parity with plain per-table GROUP BY queries.
 */
class AdminDashboardStatsTest extends TestCase
{
    use CreatesCheckoutFixtures;
    use RefreshDatabase;

    private function dashComponent(): Dashboard
    {
        $component = app(Dashboard::class);

        return $component;
    }

    private function admin(): Admin
    {
        $admin = Admin::create(['name' => 'مدیر آزمون', 'email' => 'dash-test@local.test', 'password' => 'Adm!n-Test-1405']);
        $admin->forceFill(['is_super' => true])->save();

        return $admin;
    }

    public function test_batched_key_holds_every_stat_and_warm_render_skips_aggregates(): void
    {
        $this->createShopFixture();
        $admin = $this->admin();

        // Cold render: fills the single batched key.
        $this->actingAs($admin, 'admin')->get('/admin')->assertOk();

        Cache::has('admin.dash.v4.all');
        $blob = Cache::get('admin.dash.v4.all');
        $this->assertIsString($blob, 'batched stats entry must be a JSON string');

        $decoded = json_decode($blob, true);
        foreach (['sellers', 'customers', 'shops', 'products', 'orderStats', 'chart', 'storyChart', 'storyStats', 'revenue', 'revenueChart', 'banners'] as $k) {
            $this->assertArrayHasKey($k, $decoded, "batched blob must carry [{$k}]");
        }

        // Warm render: aggregate tables must NOT be touched again — only
        // session ops, the settings cache read, admin user, the three live
        // widgets and the batched cache read may run.
        $aggregate = 0;
        DB::listen(function ($q) use (&$aggregate) {
            $sql = $q->sql;
            if (str_contains($sql, 'group by `status`) union all')
                || str_contains($sql, 'date(created_at)')
                || str_contains($sql, 'seller_subscriptions')
                || str_contains($sql, 'commissions')) {
                $aggregate++;
            }
        });

        $this->actingAs($admin, 'admin')->get('/admin')->assertOk();

        $this->assertSame(0, $aggregate, 'warm render must not re-run any dashboard aggregate');
    }

    public function test_kpi_numbers_match_fixture_data(): void
    {
        $fixture = $this->createShopFixture();
        $component = $this->dashComponent();
        $component->shop = $fixture['shop'];

        $stats = $component->getSellersProperty();
        $this->assertSame(1, $stats['total']);
        $this->assertSame(1, $stats['approved']);

        $this->assertSame(1, $component->getShopsProperty()['active']);

        // No orders yet: orderStats all zero.
        $orders = $component->getOrderStatsProperty();
        $this->assertSame(0, $orders['total']);
        $this->assertSame(0, $orders['paidAmount']);
    }

    public function test_order_kpis_count_paid_amounts_from_histogram(): void
    {
        $fixture = $this->createShopFixture();
        $customer = $this->createCustomerFixture();
        $this->fillCart($customer, $fixture['product'], 1);

        $order = $this->makeOrder($customer, gateway: 'local', idempotencyToken: 'dash-kpi-1');
        $order->forceFill(['status' => 'paid', 'total_amount' => 123456, 'paid_at' => now()])->save();

        $component = $this->dashComponent();
        $component->shop = $fixture['shop'];

        $stats = $component->getOrderStatsProperty();
        $this->assertSame(1, $stats['total']);
        $this->assertSame(1, $stats['paid']);
        $this->assertSame(123456, $stats['paidAmount']);
    }

    public function test_union_histogram_matches_plain_group_by_queries(): void
    {
        $fixture = $this->createShopFixture();

        $component = $this->dashComponent();
        $component->shop = $fixture['shop'];

        $union = $this->invokeStatusHistograms($component);

        // Independent plain GROUP BY per table — the legacy shape.
        $plain = [];
        foreach (['sellers', 'customers', 'shops', 'products', 'orders'] as $t) {
            foreach (DB::table($t)->selectRaw('status, count(*) as total')->groupBy('status')->get() as $row) {
                $plain[$t][$row->status] = (int) $row->total;
            }
        }

        foreach ($plain as $table => $byStatus) {
            foreach ($byStatus as $status => $total) {
                $this->assertSame(
                    $total,
                    $union[$table][$status]['total'] ?? 0,
                    "histogram mismatch for {$table}.{$status}",
                );
            }
        }
    }

    private function invokeStatusHistograms(Dashboard $component): array
    {
        $m = new \ReflectionMethod($component, 'statusHistograms');
        $m->setAccessible(true);

        return $m->invoke($component);
    }
}
