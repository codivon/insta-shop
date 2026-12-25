<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Models\GrowthEvent;
use App\Models\Seller;
use App\Models\SellerSubscription;
use App\Models\Setting;
use App\Support\Fmt;
use App\Support\Growth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin — «رشد و قیف جذب» (v0.53.0). Answers the client's six funnel
 * questions in ONE page:
 *
 *   چند نفر وارد صفحهٔ اصلی می‌شوند / کلیک می‌کنند / فروشگاه می‌سازند /
 *   اولین محصول را ثبت می‌کنند / اولین سفارش موفق را می‌گیرند /
 *   بعد از یک ماه فعال مانده‌اند؟
 *
 * The bars make the LEAKY STEP obvious: a fat landing bar with a thin
 * register bar = traffic problem; a fat register bar with a thin product
 * bar = product/UX problem — exactly the diagnosis the client asked for.
 * Plus the welcome-campaign status (intro slots left / trial counts) and
 * the 30-day retention number (sellers.last_login_at based).
 */
#[Layout('layouts.admin-slot')]
#[Title('رشد و قیف جذب')]
class GrowthDashboard extends Component
{
    use GuardsPermissions;

    protected static string $permission = 'admin.growth';

    /** days | all — funnel window. */
    public string $window = '30';

    public function updatedWindow(): void
    {
        $this->resetErrorBag();
    }

    public function render()
    {
        $since = match ($this->window) {
            '90' => now()->subDays(90),
            '360' => now()->subDays(360),
            'all' => null,
            default => now()->subDays(30),
        };

        $counts = GrowthEvent::query()
            ->selectRaw('event, COUNT(DISTINCT COALESCE(visitor_token, CONCAT("s", seller_id))) AS uniq')
            ->whereIn('event', array_keys(Growth::FUNNEL))
            ->when($since !== null, fn ($q) => $q->where('created_at', '>=', $since))
            ->groupBy('event')
            ->pluck('uniq', 'event');

        $funnel = [];
        $prev = null;

        foreach (Growth::FUNNEL as $event => $label) {
            $count = (int) ($counts[$event] ?? 0);
            $stepPct = $prev !== null && $prev > 0 ? (int) round($count * 100 / $prev) : null;

            $funnel[] = [
                'event' => $event,
                'label' => $label,
                'count' => $count,
                'stepPct' => $stepPct,
                'barPct' => max(2, $funnel === [] ? 100 : ($prev > 0 ? (int) round($count * 100 / max(1, $funnel[0]['count'])) : 2)),
            ];

            $prev = $count;
        }

        // ── نگهداشت ۳۰ روزه: sellers registered ≥30 days ago whose LAST
        // login still falls inside the previous 30 days — «بعد از یک ماه
        // همچنان فعال هستند» (retention, not survival).
        $eligibleSellers = Seller::query()
            ->where('created_at', '<=', now()->subDays(30))
            ->where('status', '!=', 'suspended')
            ->count();

        $retained = Seller::query()
            ->where('created_at', '<=', now()->subDays(30))
            ->where('status', '!=', 'suspended')
            ->where('last_login_at', '>=', now()->subDays(30))
            ->count();

        $retentionPct = $eligibleSellers > 0 ? (int) round($retained * 100 / $eligibleSellers) : null;

        // ── welcome campaigns status ──
        $introGranted = SellerSubscription::query()->where('campaign', SellerSubscription::CAMPAIGN_INTRO)->count();
        $introSlots = max(0, (int) Setting::get('shops.intro_slots', 100));
        $introEnabled = (bool) Setting::get('shops.intro_offer_enabled', false);
        $trialGranted = SellerSubscription::query()->where('campaign', SellerSubscription::CAMPAIGN_TRIAL)->count();
        $trialActive = SellerSubscription::query()
            ->where('campaign', SellerSubscription::CAMPAIGN_TRIAL)
            ->where('ends_at', '>', now())
            ->count();

        // loyal sellers (≥ min renewals from wallet) — the loyalty-program reach
        $loyaltyMin = max(1, (int) Setting::get('shops.loyalty_min_renewals', 2));
        $loyalSellers = SellerSubscription::query()
            ->selectRaw('seller_id, COUNT(*) AS c')
            ->where('source', SellerSubscription::SOURCE_WALLET)
            ->groupBy('seller_id')
            ->get()
            ->filter(fn ($row) => (int) $row->c >= $loyaltyMin)
            ->count();

        return view('livewire.admin.growth-dashboard', [
            'funnel' => $funnel,
            'landingTotal' => (int) ($counts[Growth::LANDING_VIEW] ?? 0),
            'retentionPct' => $retentionPct,
            'retained' => $retained,
            'eligibleSellers' => $eligibleSellers,
            'introGranted' => $introGranted,
            'introSlots' => $introSlots,
            'introEnabled' => $introEnabled,
            'trialGranted' => $trialGranted,
            'trialActive' => $trialActive,
            'loyalSellers' => $loyalSellers,
            'windowLabel' => $this->window === 'all' ? 'همهٔ زمان‌ها' : Fmt::fa((int) $this->window).' روز اخیر',
        ])->title('رشد و قیف جذب');
    }
}
