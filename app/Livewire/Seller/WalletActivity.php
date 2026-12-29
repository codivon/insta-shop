<?php

namespace App\Livewire\Seller;

use App\Models\BnplSettlement;
use App\Models\Wallet;
use App\Models\WalletDeposit;
use App\Models\WalletTransaction;
use App\Support\Fmt;
use App\Support\JDate;
use App\Support\Payments\PaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/**
 * بخش‌های دادهٔ صفحهٔ کیف پول — فرزند Lazy جدا از پوستهٔ ثابت صفحه.
 *
 * یک کلاس، پنج نمونه روی صفحه (اسلایس‌های داده‌ای که صفحات ثابت — دکمهٔ
 * کارت‌های بانکی و عنوان «گردش حساب» — بین‌شان قطع می‌کنند):
 *
 *   deposits → واریزهای در انتظار پرداخت (بنرهای زیر کارت موجودی)
 *   stats    → سه باکس مجموع درآمد / برداشت‌شده / در انتظار تأیید
 *   chart    → خلاصهٔ بازه + تقویم‌های بازه + میله‌های نمودار واریز و برداشت
 *   bnpl     → تسویه‌های اقساطی در انتظار واریز (کل بلاک شرطی)
 *   ledger   → گردش حساب (فهرست تراکنش‌ها + لود بیشتر)
 *
 * ── هم‌افتادگی (coupling) ──
 * • پس از برداشت موفق، پوستهٔ والد ایونت «wallet-updated» می‌فرستد؛ این
 *   کلاس و WalletBalance با listener مشترک refreshActivity() تازه‌سازی
 *   می‌شوند. واریز از درگاه، در بازگشت کل صفحه را از نو لود می‌کند پس
 *   ایونت جداگانه لازم ندارد.
 * • فیلتر تاریخ گردش حساب (txFrom/txTo) و granularity نمودار (chartMode)
 *   روی پوستهٔ والد (دکمه‌ها/تقویم‌ها = ثابت‌ها) هستند و با #[Reactive]
 *   به همین فرزند می‌رسند (مکانیزم بومی Livewire ۴ — بدون ایونت دستی).
 * • کلیک روی هر ردیف تراکنش با openTx() ایونت «wallet-tx-open» می‌فرستد و
 *   مودال جزئیات (کروم ثابت) روی والد باز می‌شود.
 */
#[Lazy]
class WalletActivity extends Component
{
    public const MODES = ['daily', 'weekly', 'monthly', 'yearly'];

    /** کدام اسلایس را این نمونه رندر می‌کند (از تگ والد). */
    public string $section = 'ledger';

    /* ── sync از پوستهٔ والد (#[Reactive] — فقط خواندنی در فرزند؛ فرزند
        این‌ها را mutate نمی‌کند تا CannotMutateReactiveProp نخورد) ──

        Nullable + null→'' normalization: reactive re-hydration can pass
        NULL for a missing prop (SupportReactiveProps getPassedInProp() is
        `$params[$name] ?? null`) — a typed `string` would TypeError 500 on
        «واریز به کیف پول» / «درخواست برداشت» (modal-driven re-hydration). */
    #[Reactive]
    public ?string $txFrom = '';

    #[Reactive]
    public ?string $txTo = '';

    #[Reactive]
    public ?string $chartMode = 'daily';

    /* ── ledger (section=ledger) ── */
    public int $perPage = 10;

    public bool $hasMore = true;

    private int $lastLoadAt = 0;

    /* ── chart (section=chart) ── */
    public string $chartFrom = '';

    public string $chartTo = '';

    public function mount(string $section = 'ledger'): void
    {
        $this->section = $section;

        // default chart window: last 7 days (همان پیش‌فرض قبلی WalletPage)
        $today = CarbonImmutable::today();

        $this->chartTo = $today->toDateString();
        $this->chartFrom = $today->subDays(6)->toDateString();
    }

    public function placeholder($params = [])
    {
        $section = $params['section'] ?? $this->section;

        return view('livewire.partials.wallet-activity-skeleton', ['section' => $section]);
    }

    /* ───────────────────────── reactive sync hooks ───────────────────────── */

    /** a fresh date filter must restart the lazy-loaded ledger */
    public function updatedTxFrom(): void
    {
        $this->resetLedgerPagination();
    }

    /** a fresh date filter must restart the lazy-loaded ledger */
    public function updatedTxTo(): void
    {
        $this->resetLedgerPagination();
    }

    /** a new granularity resets the chart to its default window */
    public function updatedChartMode(?string $mode): void
    {
        [$this->chartFrom, $this->chartTo] = $this->defaultWindow($mode ?? 'daily');
    }

    private function resetLedgerPagination(): void
    {
        $this->perPage = 10;
        $this->hasMore = true;
    }

    public function loadMore(): void
    {
        $now = (int) (microtime(true) * 1000);

        if ($now - $this->lastLoadAt < 400) {
            return;
        }

        $this->lastLoadAt = $now;
        $this->perPage += 10;
    }

    /* ───────────────────── per-row action → parent modal ───────────────────── */

    /** ردیف تراکنش (فرزند Lazy) → مودال جزئیات (کروم ثابت والد). */
    public function openTx(int $id): void
    {
        $this->dispatch('wallet-tx-open', id: $id);
    }

    /* ───────────────── after a successful withdrawal (parent) ───────────────── */

    #[On('wallet-updated')]
    public function refreshActivity(): void {}

    /* ───────────────────────────── render ───────────────────────────── */

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه TypeError
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.wallet-activity-skeleton', ['section' => $this->section]);
        }

        return match ($this->section) {
            'deposits' => $this->renderDeposits(),
            'stats' => $this->renderStats(),
            'chart' => $this->renderChart(),
            'bnpl' => $this->renderBnpl((int) $seller->id),
            default => $this->renderLedger(),
        };
    }

    private function renderDeposits()
    {
        $wallet = Wallet::ensureForSeller(auth('seller')->id());

        return view('livewire.seller.wallet-activity', [
            'section' => 'deposits',
            'pendingDeposits' => WalletDeposit::query()
                ->where('wallet_id', $wallet->id)
                ->where('status', WalletDeposit::STATUS_PENDING)
                ->orderByDesc('id')
                ->limit(3)
                ->get(),
            'depositGateways' => PaymentService::availableGateways(),
        ]);
    }

    private function renderStats()
    {
        $wallet = Wallet::ensureForSeller(auth('seller')->id());
        $txQuery = WalletTransaction::query()->where('wallet_id', $wallet->id);

        // all-time stats — the ledger date filter does NOT touch them
        // v0.76.0 — «مجموع درآمد» includes the تسهیم bank-leg receipts: that
        // money IS the seller's income even though it never joined the balance
        $stats = [
            'income' => (int) (clone $txQuery)->whereIn('type', [WalletTransaction::TYPE_DEPOSIT, WalletTransaction::TYPE_SPLIT])->sum('amount'),
            'withdrawn' => (int) (clone $txQuery)->where('type', WalletTransaction::TYPE_WITHDRAWAL)->where('status', WalletTransaction::STATUS_DONE)->sum('amount'),
            'pending' => $this->pendingWithdrawals($wallet->id),
        ];

        return view('livewire.seller.wallet-activity', [
            'section' => 'stats',
            'stats' => $stats,
        ]);
    }

    private function renderChart()
    {
        $wallet = Wallet::ensureForSeller(auth('seller')->id());

        $mode = $this->chartMode ?? 'daily';

        [$chartFrom, $chartTo] = $this->resolveChartRange($this->chartFrom, $this->chartTo, $mode);

        return view('livewire.seller.wallet-activity', [
            'section' => 'chart',
            'txChart' => $this->txChart($wallet->id, $mode, $chartFrom, $chartTo),
        ]);
    }

    private function renderBnpl(int $sellerId)
    {
        return view('livewire.seller.wallet-activity', [
            'section' => 'bnpl',
            // v0.30.0 — تسویه‌های اقساطی در انتظار واریز (دیجی‌پی/اسنپ‌پی/ترب‌پی):
            // the money is NOT in the wallet yet — these rows render faded
            // with the «بعد از تسویه {درگاه} به کیف پول شما واریز می‌شود»
            // promise until the daily cron / admin deposit pays them out.
            'bnplPending' => BnplSettlement::query()
                ->where('seller_id', $sellerId)
                ->where('status', 'pending')
                ->with('order:id,status,total_amount')
                ->orderBy('due_date')
                ->limit(20)
                ->get(),
        ]);
    }

    private function renderLedger()
    {
        $wallet = Wallet::ensureForSeller(auth('seller')->id());
        $txQuery = WalletTransaction::query()->where('wallet_id', $wallet->id);

        // «گردش حساب» date filter (optional from/to — parent-owned chrome)
        if (($this->txFrom ?? '') !== '' || ($this->txTo ?? '') !== '') {
            [$f, $t] = $this->resolveTxWindow();
            $txQuery->when($f !== null, fn ($q) => $q->where('created_at', '>=', $f))
                ->when($t !== null, fn ($q) => $q->where('created_at', '<=', $t));
        }

        // newest first — the latest transaction must surface immediately
        $txQuery->orderByDesc('id');

        $transactions = (clone $txQuery)
            ->with('order')
            ->limit(min(max($this->perPage, 1), 60))
            ->get();

        return view('livewire.seller.wallet-activity', [
            'section' => 'ledger',
            'transactions' => $transactions,
            'txHasMore' => $transactions->count() >= min(max($this->perPage, 1), 60),
        ]);
    }

    /* ───────────────────────── data helpers ───────────────────────── */

    /** Pending withdrawal total (already deducted from balance). */
    private function pendingWithdrawals(int $walletId): int
    {
        return (int) WalletTransaction::query()
            ->where('wallet_id', $walletId)
            ->where('type', WalletTransaction::TYPE_WITHDRAWAL)
            ->where('status', WalletTransaction::STATUS_PENDING)
            ->sum('amount');
    }

    /** Parse + sanitize the ledger date filter into [startOfDay, endOfDay]. */
    private function resolveTxWindow(): array
    {
        // reactive hydration may deliver NULL — normalize before any string use
        $rawFrom = (string) ($this->txFrom ?? '');
        $rawTo = (string) ($this->txTo ?? '');

        try {
            $f = $rawFrom !== '' ? CarbonImmutable::parse($rawFrom)->startOfDay() : null;
        } catch (\Throwable) {
            $f = null;
        }

        try {
            $t = $rawTo !== '' ? CarbonImmutable::parse($rawTo)->endOfDay() : null;
        } catch (\Throwable) {
            $t = null;
        }

        if ($f && $t && $f->gt($t)) {
            [$f, $t] = [$t->startOfDay(), $f->endOfDay()];
        }

        return [$f, $t];
    }

    /* ───────────────── deposit/withdraw chart machinery ───────────────── */

    /** Sensible default window per granularity. */
    private function defaultWindow(string $mode): array
    {
        $today = CarbonImmutable::today();

        return match ($mode) {
            'weekly' => [$today->subWeeks(11)->startOfWeek(Carbon::SATURDAY)->toDateString(), $today->toDateString()],
            'monthly' => [$today->subMonths(11)->startOfMonth()->toDateString(), $today->toDateString()],
            'yearly' => [$today->subYears(4)->startOfYear()->toDateString(), $today->toDateString()],
            default => [$today->subDays(6)->toDateString(), $today->toDateString()],
        };
    }

    /** Parse + sanitize the chart range and clamp it per mode caps. */
    private function resolveChartRange(string $from, string $to, string $mode): array
    {
        try {
            $f = CarbonImmutable::parse($from)->startOfDay();
            $t = CarbonImmutable::parse($to)->endOfDay();
        } catch (\Throwable) {
            [$fs, $ts] = $this->defaultWindow($mode);
            $f = CarbonImmutable::parse($fs)->startOfDay();
            $t = CarbonImmutable::parse($ts)->endOfDay();
        }

        if ($f->gt($t)) {
            [$f, $t] = [$t->startOfDay(), $f->endOfDay()];
        }

        // hard caps keep the query + loop light on shared hosting
        $today = CarbonImmutable::today();

        $f = match ($mode) {
            'daily' => $f->max($today->subDays(91)->startOfDay()),
            'weekly' => $f->max($today->subDays(364)->startOfDay()),
            'monthly' => $f->max($today->subYears(3)->startOfDay()),
            default => $f->max($today->subYears(9)->startOfDay()),
        };

        return [$f, $t->min($today->endOfDay())];
    }

    /** Which bucket does this timestamp belong to for the given mode? */
    private function bucketKey(string $mode, CarbonImmutable $date): string
    {
        return match ($mode) {
            'weekly' => $date->startOfWeek(Carbon::SATURDAY)->toDateString(),
            'monthly' => JDate::monthKey($date),
            'yearly' => JDate::yearKey($date),
            default => $date->toDateString(),
        };
    }

    /** Labeled, zero-filled two-series buckets covering the range for the given mode. */
    private function periodBuckets(string $mode, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $buckets = [];
        $today = CarbonImmutable::today()->toDateString();

        if ($mode === 'daily') {
            $cursor = $from->startOfDay();
            $steps = min((int) $from->diffInDays($to->endOfDay()) + 1, 92);

            for ($i = 0; $i < $steps; $i++) {
                $key = $cursor->toDateString();

                $buckets[$key] = [
                    'label' => $cursor->locale('fa')->minDayName.' '.Fmt::fa($cursor->day),
                    'sort' => $key,
                    'deposit' => 0,
                    'withdrawal' => 0,
                    'today' => $key === $today,
                ];
                $cursor = $cursor->addDay();
            }
        } elseif ($mode === 'weekly') {
            $cursor = $from->startOfWeek(Carbon::SATURDAY)->startOfDay();
            $steps = min((int) $cursor->diffInWeeks($to->endOfDay()) + 1, 52);

            for ($i = 0; $i < $steps; $i++) {
                $key = $cursor->toDateString();

                $buckets[$key] = [
                    'label' => JDate::short($cursor),
                    'sort' => $key,
                    'deposit' => 0,
                    'withdrawal' => 0,
                    'today' => $key === $this->bucketKey('weekly', CarbonImmutable::today()),
                ];
                $cursor = $cursor->addWeeks(1);
            }
        } elseif ($mode === 'monthly') {
            $buckets = JDate::monthBuckets($from, $to);
        } else {
            $buckets = JDate::yearBuckets($from, $to);
        }

        return $buckets;
    }

    /** Two-series chart: deposits vs withdrawals over the mode+range (60 s cache). */
    private function txChart(int $walletId, string $mode, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return Cache::remember(
            'ip:wallet:tx-chart:v1:'.$walletId.':'.$mode.':'.$from->format('YmdHi').':'.$to->format('YmdHi'),
            60,
            function () use ($walletId, $mode, $from, $to) {
                $buckets = $this->periodBuckets($mode, $from, $to);

                /* ONE row per (day, type), aggregated in SQL (DATE()/CASE work
                   on sqlite AND mysql) — instead of streaming every transaction
                   row into PHP. Buckets are still mapped in PHP below. */
                $rows = WalletTransaction::query()
                    ->selectRaw(
                        'DATE(created_at) as day, type, SUM(amount) as value, '
                        .'SUM(CASE WHEN status <> ? THEN amount ELSE 0 END) as value_ok',
                        [WalletTransaction::STATUS_REJECTED],
                    )
                    ->where('wallet_id', $walletId)
                    ->whereBetween('created_at', [$from, $to])
                    ->groupByRaw('DATE(created_at), type')
                    ->get();

                foreach ($rows as $row) {
                    if (! $row->day) {
                        continue;
                    }

                    $key = $this->bucketKey($mode, CarbonImmutable::parse($row->day.' 00:00:00'));

                    if (! isset($buckets[$key])) {
                        continue;
                    }

                    if ($row->type === WalletTransaction::TYPE_DEPOSIT || $row->type === WalletTransaction::TYPE_SPLIT) {
                        // v0.76.0 — تسهیم bank-leg receipts are income too (same definition as the stats card)
                        $buckets[$key]['deposit'] = ($buckets[$key]['deposit'] ?? 0) + (int) $row->value;
                    } elseif ($row->type === WalletTransaction::TYPE_BNPL) {
                        // v0.76.0 FIX — a BNPL settlement is a delayed DEPOSIT,
                        // it never was a withdrawal (the old else-branch counted it)
                        continue;
                    } else {
                        // pending + done withdrawals (non-rejected): money actually leaving the wallet
                        $buckets[$key]['withdrawal'] = ($buckets[$key]['withdrawal'] ?? 0) + (int) $row->value_ok;
                    }
                }

                $series = collect($buckets)
                    ->sortBy('sort')
                    ->map(fn ($b) => [
                        'label' => $b['label'],
                        'deposit' => (int) ($b['deposit'] ?? 0),
                        'withdrawal' => (int) ($b['withdrawal'] ?? 0),
                        'today' => $b['today'],
                    ])
                    ->values();

                // plain array — the cache unserializes with allowed_classes=false,
                // so Collections/objects do NOT survive a cache round-trip
                return [
                    'series' => $series->all(),
                    'depositTotal' => (int) $series->sum('deposit'),
                    'withdrawalTotal' => (int) $series->sum('withdrawal'),
                    'max' => max($series->max(fn ($b) => max($b['deposit'], $b['withdrawal'])) ?? 1, 1),
                ];
            },
        );
    }
}
