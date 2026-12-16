<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\RepairPart;
use App\Models\SparePart;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Owner only. Daily, monthly, quarterly, yearly and all-time sales with a calendar,
 * comparison, insights, services, parts, payment methods and branches.
 */
class ReportController extends Controller
{
    private const TABS = ['day' => 'Daily', 'month' => 'Monthly', 'quarter' => 'Quarterly', 'year' => 'Yearly', 'all' => 'All time'];

    public function index(Request $request)
    {
        $r = $this->build($request);

        return view('reports.index', $r);
    }

    /** Export CSV of the payments in the shown period. */
    public function export(Request $request)
    {
        $r = $this->build($request);
        $name = 'rashtech-sales-'.$r['tab'].'-'.$r['date']->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($r) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Transaction ID', 'Receipt no.', 'Date', 'Time', 'Branch', 'Customer', 'Repair no.', 'Service', 'Method', 'Amount']);
            foreach ($r['current'] as $t) {
                fputcsv($out, [$t->transaction_no, $t->receipt_no, $t->payment_date->format('Y-m-d'), $t->payment_date->format('H:i'), $t->branch->name, $t->customer->full_name, $t->repair->repair_no, $t->repair->service_summary, $t->method_label, number_format((float) $t->amount, 2, '.', '')]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Total', '', '', '', '', '', '', '', $r['current']->count().' payments', number_format($r['cur']['total'], 2, '.', '')]);
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv']);
    }

    private function build(Request $request): array
    {
        $tab = array_key_exists($request->input('tab'), self::TABS) ? $request->input('tab') : 'day';
        $date = Carbon::parse($request->input('date', today()->toDateString()))->startOfDay();
        if ($date->isFuture()) {
            $date = today();
        }
        $branchId = $request->has('branch') ? ($request->integer('branch') ?: null) : $this->branchId();
        $cmp = $request->input('cmp', 'prev');
        $first = Transaction::min('payment_date');
        $first = $first ? Carbon::parse($first)->startOfDay() : today();

        // Period and the period it is compared with
        [$start, $end, $periodLabel] = match ($tab) {
            'day' => [$date->copy(), $date->copy()->endOfDay(), 'Daily report · '.$date->format('l, F j, Y')],
            'month' => [$date->copy()->startOfMonth(), $date->copy()->endOfMonth(), 'Monthly report · '.$date->format('F Y')],
            'quarter' => [$date->copy()->startOfQuarter(), $date->copy()->endOfQuarter(), 'Quarterly report · Q'.$date->quarter.' '.$date->year],
            'year' => [$date->copy()->startOfYear(), $date->copy()->endOfYear(), 'Yearly report · '.$date->year],
            'all' => [$first->copy(), today()->endOfDay(), 'All-time report · '.$first->format('M j, Y').' – '.today()->format('M j, Y')],
        };
        [$pStart, $pEnd, $cmpLabel] = match (true) {
            $tab === 'day' => [$start->copy()->subDay(), $end->copy()->subDay(), $start->copy()->subDay()->format('l, M j')],
            $tab === 'all' => [null, null, ''],
            $cmp === 'year' && $tab !== 'year' => [$start->copy()->subYear(), $end->copy()->subYear(), ($tab === 'month' ? 'the same month last year' : 'the same quarter last year')],
            $tab === 'month' => [$start->copy()->subMonthNoOverflow()->startOfMonth(), $start->copy()->subMonthNoOverflow()->endOfMonth(), 'the month before'],
            $tab === 'quarter' => [$start->copy()->subQuarterNoOverflow()->startOfQuarter(), $start->copy()->subQuarterNoOverflow()->endOfQuarter(), 'the quarter before'],
            default => [$start->copy()->subYear(), $end->copy()->subYear(), 'the year before'],
        };
        $cmpOptions = match ($tab) {
            'month' => ['prev' => 'Previous month', 'year' => 'Same month last year'],
            'quarter' => ['prev' => 'Previous quarter', 'year' => 'Same quarter last year'],
            'year' => ['prev' => 'Previous year'],
            default => [],
        };

        $rows = fn ($a, $b) => Transaction::forBranch($branchId)->whereBetween('payment_date', [$a, $b])
            ->with(['customer', 'branch', 'user', 'repair.items.service', 'repair.parts.part'])->orderBy('payment_date')->get();
        $current = $rows($start, $end);
        $previous = $pStart ? $rows($pStart, $pEnd) : collect();
        $cur = $this->totals($current, $start, $end);
        $prv = $pStart ? $this->totals($previous, $pStart, $pEnd) : null;
        $pct = fn ($now, $then) => $then ? round(($now - $then) / $then * 100, 1) : ($now ? 100.0 : 0.0);

        $kpi = function ($label, $value, $now, $then, $thenText, $dark = false) use ($prv, $pct) {
            return ['label' => $label, 'value' => $value, 'dark' => $dark,
                'chip' => $prv ? (($pct($now, $then) >= 0 ? '▲ ' : '▼ ').abs($pct($now, $then)).'%') : null,
                'up' => $prv ? $pct($now, $then) >= 0 : true, 'sub' => $prv ? 'was '.$thenText : null];
        };
        $gShare = $cur['total'] ? $cur['gcash'] / $cur['total'] * 100 : 0;
        $gThen = $prv && $prv['total'] ? $prv['gcash'] / $prv['total'] * 100 : 0;
        $kpis = [
            $kpi('Total sales', peso($cur['total']), $cur['total'], $prv['total'] ?? 0, peso($prv['total'] ?? 0), true) + ['alt' => $cur['days'].' days of sales'],
            $kpi('Repairs paid', (string) $cur['count'], $cur['count'], $prv['count'] ?? 0, (string) ($prv['count'] ?? 0)),
            $kpi('Average per repair', peso($cur['avg']), $cur['avg'], $prv['avg'] ?? 0, peso($prv['avg'] ?? 0)),
            $kpi('Parts sales', peso($cur['parts']), $cur['parts'], $prv['parts'] ?? 0, peso($prv['parts'] ?? 0)),
            $kpi('Service fees', peso($cur['fees']), $cur['fees'], $prv['fees'] ?? 0, peso($prv['fees'] ?? 0)),
            $kpi('Profit', peso($cur['profit']), $cur['profit'], $prv['profit'] ?? 0, peso($prv['profit'] ?? 0)),
            $kpi('Paid by GCash', round($gShare).'%', $gShare, $gThen, round($gThen).'%'),
        ];

        // Chart
        [$chartTitle, $bars, $ghost] = $this->chart($tab, $date, $start, $end, $pStart, $branchId, $first);
        $chartSub = $tab === 'day' ? 'Click a bar to open that day' : ($ghost ? 'Lighter bars show '.$cmpLabel : 'Hover a bar to see the exact amount');

        // Services (fees and parts together), with change
        $services = $this->byService($current);
        $servicesThen = $this->byService($previous)->keyBy('name');
        $services = $services->map(fn ($s) => $s + [
            'pct' => $cur['total'] ? round($s['sales'] / $cur['total'] * 100).'%' : '0%',
            'change' => $prv ? (($pct($s['sales'], $servicesThen[$s['name']]['sales'] ?? 0) >= 0 ? '+' : '').$pct($s['sales'], $servicesThen[$s['name']]['sales'] ?? 0).'%') : '—',
        ]);

        // Branches
        $branches = Branch::orderBy('name')->get();
        $byBranch = $branches->map(function ($b) use ($current, $previous, $cur, $prv, $pct) {
            $branchRows = $current->where('branch_id', $b->id);
            $now = (float) $branchRows->sum('amount');
            $partsCost = (float) $branchRows->sum(fn ($t) => $t->repair->parts->sum(fn ($p) => ((float) $p->unit_cost) * $p->quantity));
            $laborCost = (float) $branchRows->sum(fn ($t) => (float) $t->repair->labor_cost);
            $profit = $now - $partsCost - $laborCost;
            $then = (float) $previous->where('branch_id', $b->id)->sum('amount');

            return ['name' => $b->name, 'amount' => $now, 'profit' => $profit, 'pct' => $cur['total'] ? round($now / $cur['total'] * 100) : 0, 'change' => $prv ? (($pct($now, $then) >= 0 ? '▲ ' : '▼ ').abs($pct($now, $then)).'%') : ''];
        });

        // Busiest days of the week (average per calendar day in the period)
        $dowNames = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        $dowTotals = array_fill(0, 7, 0.0);
        $dowDays = array_fill(0, 7, 0);
        for ($d = $start->copy(); $d->lte(min($end, today()->endOfDay())); $d->addDay()) {
            $dowDays[$d->dayOfWeekIso - 1]++;
        }
        foreach ($current as $t) {
            $dowTotals[$t->payment_date->dayOfWeekIso - 1] += (float) $t->amount;
        }
        $dowAvg = array_map(fn ($i) => $dowDays[$i] ? $dowTotals[$i] / $dowDays[$i] : 0, range(0, 6));
        $bestDow = array_search(max($dowAvg), $dowAvg);
        $dMax = max(1, max($dowAvg));
        $dows = collect(range(0, 6))->map(fn ($i) => ['label' => $dowNames[$i], 'h' => max(3, round($dowAvg[$i] / $dMax * 54)), 'best' => $i === $bestDow && $dowAvg[$i] > 0, 'title' => Carbon::now()->startOfWeek()->addDays($i)->format('l').' average: '.peso($dowAvg[$i])]);

        // Spare parts: units sold, change, stock left and how long it lasts at the last 30 days' pace
        $repairIds = $current->pluck('repair_record_id');
        $prevIds = $previous->pluck('repair_record_id');
        $sold = RepairPart::whereIn('repair_record_id', $repairIds)->get()->groupBy('spare_part_id');
        $soldThen = RepairPart::whereIn('repair_record_id', $prevIds)->get()->groupBy('spare_part_id');
        $last30 = RepairPart::where('created_at', '>=', now()->subDays(30))->get()->groupBy('spare_part_id');
        $partsQ = SparePart::withTrashed()->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->get()->keyBy('id');
        $topParts = $sold->map(function ($g, $id) use ($partsQ, $soldThen, $last30, $pct, $prv) {
            $p = $partsQ[$id] ?? null;
            if (! $p) {
                return null;
            }
            $units = (int) $g->sum('quantity');
            $pace = ((int) ($last30[$id] ?? collect())->sum('quantity')) / 30;
            $daysLeft = $pace > 0 ? $p->stock_quantity / $pace : INF;
            $status = $p->stock_quantity <= 0 ? ['Out of stock', 'pill-red'] : ($daysLeft < 14 ? ['Reorder soon', 'pill-amber'] : ['Healthy', 'pill-gray']);

            return ['name' => $p->part_name, 'ref' => $p->ref_code, 'compat' => $p->compatible_brand || $p->compatible_model ? $p->compatible : 'Fits many gadgets',
                'units' => $units, 'sales' => (float) $g->sum('subtotal'), 'qty' => $p->stock_quantity,
                'change' => $prv ? (($pct($units, (int) ($soldThen[$id] ?? collect())->sum('quantity')) >= 0 ? '+' : '').$pct($units, (int) ($soldThen[$id] ?? collect())->sum('quantity')).'%') : '—',
                'lasts' => $p->stock_quantity <= 0 ? '0 days' : ($daysLeft === INF ? 'No recent sales' : ($daysLeft > 365 ? 'Over a year' : '~'.round($daysLeft).' days')),
                'status' => $status[0], 'pill' => $status[1], 'daysLeft' => $daysLeft];
        })->filter()->sortByDesc('units')->values()->take(8)->map(fn ($x, $i) => $x + ['rank' => $i + 1]);
        $slowParts = $partsQ->filter(fn ($p) => ! $p->trashed() && $p->stock_quantity > 0 && ! isset($sold[$p->id]))->sortByDesc('stock_quantity')->take(5)->map(fn ($p) => $p->part_name.' ('.$p->stock_quantity.' in stock)')->values();

        // Insights
        $insights = [];
        if ($prv) {
            $d = $cur['total'] - $prv['total'];
            $insights[] = 'Sales are '.($d >= 0 ? 'up ' : 'down ').abs($pct($cur['total'], $prv['total'])).'% vs '.$cmpLabel.' ('.($d >= 0 ? '+' : '−').peso(abs($d)).').';
        } elseif ($tab === 'all') {
            $insights[] = 'Since '.$first->format('F Y').' the shop has made '.peso($cur['total']).' from '.number_format($cur['count']).' paid repairs.';
        }
        if ($tab !== 'day' && $cur['bestDay']) {
            $insights[] = 'Best day: '.$cur['bestDay']->format('l, M j').' with '.peso($cur['bestValue']).'.';
        }
        if ($tab === 'day') {
            $insights[] = $cur['count'].' repairs paid, averaging '.peso($cur['avg']).' each.';
        }
        if ($services->count()) {
            $insights[] = $services[0]['name'].' brings in the most: '.$services[0]['pct'].' of sales ('.peso($services[0]['sales']).').';
        }
        if ($cur['days'] >= 7 && $dowAvg[$bestDow] > 0) {
            $insights[] = Carbon::now()->startOfWeek()->addDays($bestDow)->format('l').'s are the busiest, averaging '.peso($dowAvg[$bestDow]).' a day.';
        }
        $urgent = $topParts->first(fn ($p) => $p['status'] !== 'Healthy');
        if ($urgent) {
            $insights[] = $urgent['name'].' sold '.$urgent['units'].' this '.($tab === 'all' ? 'whole time' : ['day' => 'day', 'month' => 'month', 'quarter' => 'quarter', 'year' => 'year'][$tab]).' but only '.$urgent['qty'].' left in stock. Reorder it.';
        }
        if (! $branchId && $cur['total'] && $branches->count() > 1) {
            $top = $byBranch->sortByDesc('amount')->first();
            $insights[] = $top['name'].' made '.$top['pct'].'% of sales.';
        }

        return [
            'tab' => $tab, 'tabs' => self::TABS, 'date' => $date, 'branchId' => $branchId, 'branches' => $branches, 'cmp' => $cmp, 'cmpOptions' => $cmpOptions,
            'periodLabel' => $periodLabel, 'cmpLabel' => $cmpLabel, 'branchLabel' => $branchId ? $branches->firstWhere('id', $branchId)?->name : 'All branches',
            'cmpDayText' => $tab === 'day' ? $start->copy()->subDay()->format('l, M j') : '',
            'calendar' => $this->calendar($tab, $date, $branchId, $first),
            'current' => $current, 'cur' => $cur, 'prv' => $prv, 'kpis' => $kpis, 'insights' => $insights,
            'chartTitle' => $chartTitle, 'chartSub' => $chartSub, 'bars' => $bars, 'ghost' => $ghost,
            'services' => $services, 'byBranch' => $byBranch, 'dows' => $dows, 'topParts' => $topParts, 'slowParts' => $slowParts,
            'payRows' => $current->sortByDesc('payment_date')->values(),
        ];
    }

    private function totals(Collection $rows, Carbon $start, Carbon $end): array
    {
        $total = (float) $rows->sum('amount');
        $parts = (float) $rows->sum(fn ($t) => $t->repair->parts->sum('subtotal'));
        $partsCost = (float) $rows->sum(fn ($t) => $t->repair->parts->sum(fn ($p) => ((float) $p->unit_cost) * $p->quantity));
        $laborCost = (float) $rows->sum(fn ($t) => (float) $t->repair->labor_cost);
        $perDay = $rows->groupBy(fn ($t) => $t->payment_date->toDateString())->map(fn ($g) => (float) $g->sum('amount'));
        $best = $perDay->sortDesc()->keys()->first();

        return [
            'total' => $total, 'count' => $rows->count(), 'avg' => $rows->count() ? $total / $rows->count() : 0,
            'parts' => $parts, 'fees' => $total - $parts, 'partsCost' => $partsCost, 'laborCost' => $laborCost, 'profit' => $total - $partsCost - $laborCost,
            'cash' => (float) $rows->where('payment_method', 'cash')->sum('amount'), 'cashN' => $rows->where('payment_method', 'cash')->count(),
            'gcash' => (float) $rows->where('payment_method', 'gcash')->sum('amount'), 'gcashN' => $rows->where('payment_method', 'gcash')->count(),
            'days' => $perDay->count(), 'bestDay' => $best ? Carbon::parse($best) : null, 'bestValue' => $best ? $perDay[$best] : 0,
        ];
    }

    /** Service sales: each repair's total goes to its first service (fees and parts together). */
    private function byService(Collection $rows): Collection
    {
        return $rows->groupBy(fn ($t) => $t->repair->items->first()?->service?->service_name ?? 'Other')
            ->map(fn ($g, $name) => ['name' => $name, 'count' => $g->count(), 'sales' => (float) $g->sum('amount')])
            ->sortByDesc('sales')->values();
    }

    private function sumsBy(?int $branchId, Carbon $a, Carbon $b, string $format): Collection
    {
        return Transaction::forBranch($branchId)->whereBetween('payment_date', [$a, $b])->get(['amount', 'payment_date'])
            ->groupBy(fn ($t) => $t->payment_date->format($format))->map(fn ($g) => (float) $g->sum('amount'));
    }

    private function chart(string $tab, Carbon $date, Carbon $start, Carbon $end, ?Carbon $pStart, ?int $branchId, Carbon $first): array
    {
        $bars = [];
        $ghost = [];
        if ($tab === 'day') {
            $a = $date->copy()->subDays(13);
            $sums = $this->sumsBy($branchId, $a, $date->copy()->endOfDay(), 'Y-m-d');
            for ($d = $a->copy(); $d->lte($date); $d->addDay()) {
                $bars[] = ['label' => $d->format('j'), 'full' => $d->format('D, M j'), 'v' => $sums[$d->toDateString()] ?? 0, 'date' => $d->toDateString(), 'on' => $d->isSameDay($date)];
            }

            return ['Last 14 days', $bars, []];
        }
        if ($tab === 'month') {
            $sums = $this->sumsBy($branchId, $start, $end, 'Y-m-d');
            for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
                $bars[] = ['label' => $d->format('j'), 'full' => $d->format('D, M j'), 'v' => $sums[$d->toDateString()] ?? 0, 'date' => $d->toDateString()];
            }
            if ($pStart) {
                $g = $this->sumsBy($branchId, $pStart, $pStart->copy()->endOfMonth(), 'Y-m-d');
                for ($d = $pStart->copy(); $d->lte($pStart->copy()->endOfMonth()); $d->addDay()) {
                    $ghost[] = $g[$d->toDateString()] ?? 0;
                }
            }

            return ['Sales per day', $bars, $ghost];
        }
        if ($tab === 'quarter') {
            $sums = $this->sumsBy($branchId, $start, $end, 'o-W');
            for ($d = $start->copy()->startOfWeek(); $d->lte($end); $d->addWeek()) {
                $bars[] = ['label' => $d->format('M j'), 'full' => 'Week of '.$d->format('M j'), 'v' => $sums[$d->format('o-W')] ?? 0, 'date' => $d->toDateString()];
            }
            if ($pStart) {
                $g = $this->sumsBy($branchId, $pStart, $pStart->copy()->endOfQuarter(), 'o-W');
                for ($d = $pStart->copy()->startOfWeek(); $d->lte($pStart->copy()->endOfQuarter()); $d->addWeek()) {
                    $ghost[] = $g[$d->format('o-W')] ?? 0;
                }
            }

            return ['Sales per week', $bars, $ghost];
        }
        $a = $tab === 'all' ? $first->copy()->startOfMonth() : $start;
        $sums = $this->sumsBy($branchId, $a, $end, 'Y-m');
        for ($d = $a->copy(); $d->lte($end); $d->addMonthNoOverflow()) {
            $bars[] = ['label' => $d->format($tab === 'all' ? 'M y' : 'M'), 'full' => $d->format('F Y'), 'v' => $sums[$d->format('Y-m')] ?? 0, 'date' => $d->toDateString()];
        }
        if ($pStart && $tab === 'year') {
            $g = $this->sumsBy($branchId, $pStart, $pStart->copy()->endOfYear(), 'Y-m');
            for ($d = $pStart->copy(); $d->lte($pStart->copy()->endOfYear()); $d->addMonthNoOverflow()) {
                $ghost[] = $g[$d->format('Y-m')] ?? 0;
            }
        }

        return [$tab === 'all' ? 'Sales per month since '.$first->year : 'Sales per month', $bars, $ghost];
    }

    /** Daily: a month grid with each day's sales. Others: tiles (months, quarters or years) with change. */
    private function calendar(string $tab, Carbon $date, ?int $branchId, Carbon $first): array
    {
        $short = fn ($v) => $v >= 1000 ? '₱'.round($v / 1000, $v >= 10000 ? 0 : 1).'k' : ($v > 0 ? '₱'.round($v) : '');
        if ($tab === 'day') {
            $m0 = $date->copy()->startOfMonth();
            $sums = $this->sumsBy($branchId, $m0, $m0->copy()->endOfMonth(), 'Y-m-d');
            $max = max(1, $sums->max() ?? 1);
            $cells = [];
            for ($i = 1; $i < $m0->dayOfWeekIso; $i++) {
                $cells[] = null;
            }
            for ($d = $m0->copy(); $d->lte($m0->copy()->endOfMonth()); $d->addDay()) {
                $v = $sums[$d->toDateString()] ?? 0;
                $cells[] = ['n' => $d->day, 'k' => $short($v), 'date' => $d->toDateString(), 'on' => $d->isSameDay($date), 'off' => $d->isFuture() || $d->lt($first),
                    'heat' => $v ? 0.12 + 0.6 * $v / $max : 0, 'aria' => $d->format('l, F j').': '.peso($v)];
            }

            return ['type' => 'days', 'title' => $m0->format('F Y'), 'sub' => 'Pick a day', 'cells' => $cells,
                'prev' => $m0->copy()->subMonthNoOverflow()->lt($first->copy()->startOfMonth()) ? null : $date->copy()->subMonthNoOverflow()->toDateString(),
                'next' => $m0->copy()->addMonthNoOverflow()->gt(today()) ? null : $date->copy()->addMonthNoOverflow()->min(today())->toDateString()];
        }
        if ($tab === 'all') {
            return ['type' => 'none'];
        }
        $tiles = [];
        if ($tab === 'month' || $tab === 'quarter') {
            $y = $date->copy()->startOfYear();
            $sums = $this->sumsBy($branchId, $y->copy()->subMonths(3), $y->copy()->endOfYear(), 'Y-m');
            $val = fn (Carbon $a, int $months) => collect(range(0, $months - 1))->sum(fn ($i) => $sums[$a->copy()->addMonths($i)->format('Y-m')] ?? 0);
            $step = $tab === 'month' ? 1 : 3;
            for ($d = $y->copy(); $d->year === $y->year; $d->addMonths($step)) {
                $v = $val($d, $step);
                $p = $val($d->copy()->subMonths($step), $step);
                $tiles[] = ['label' => $tab === 'month' ? $d->format('M') : 'Q'.$d->quarter, 'k' => $short($v) ?: '₱0', 'date' => $d->toDateString(),
                    'on' => $tab === 'month' ? $d->month === $date->month : $d->quarter === $date->quarter,
                    'off' => $d->isFuture() || $d->copy()->addMonths($step)->lte($first->copy()->startOfMonth()),
                    'delta' => $p ? (($v >= $p ? '▲ ' : '▼ ').abs(round(($v - $p) / $p * 100)).'%') : ''];
            }

            return ['type' => 'tiles', 'title' => (string) $y->year, 'sub' => $tab === 'month' ? 'Pick a month · % is vs the month before' : 'Pick a quarter · % is vs the quarter before', 'tiles' => $tiles,
                'prev' => $y->year > $first->year ? $date->copy()->subYear()->toDateString() : null,
                'next' => $y->year < today()->year ? $date->copy()->addYear()->min(today())->toDateString() : null];
        }
        $sums = $this->sumsBy($branchId, $first->copy()->startOfYear()->subYear(), today()->endOfDay(), 'Y');
        for ($y = $first->year; $y <= today()->year; $y++) {
            $v = $sums[(string) $y] ?? 0;
            $p = $sums[(string) ($y - 1)] ?? 0;
            $tiles[] = ['label' => (string) $y, 'k' => $short($v) ?: '₱0', 'date' => $y.'-01-01', 'on' => $y === $date->year, 'off' => false,
                'delta' => $p ? (($v >= $p ? '▲ ' : '▼ ').abs(round(($v - $p) / $p * 100)).'%') : ($y === $first->year ? 'First year' : '')];
        }

        return ['type' => 'tiles', 'title' => 'Every year so far', 'sub' => 'Pick a year · % is vs the year before', 'tiles' => $tiles, 'prev' => null, 'next' => null];
    }
}
