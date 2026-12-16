@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    @php
        $bars = $chart['bars']; $max = max(1, collect($bars)->max('v')); $best = collect($bars)->sortByDesc('v')->first();
        $short = fn ($v) => $v >= 1000 ? number_format($v / 1000, 1).'k' : ($v > 0 ? number_format($v) : '');
    @endphp
    <div class="rt-head">
        <div><h1>{{ $greeting }}, {{ auth()->user()->first_name }}!</h1><p>Here's what needs attention at {{ $branchText }} today.</p></div>
        <div class="d-flex gap-2"><a href="{{ route('payments.create') }}" class="btn btn-light"><i class="bi bi-credit-card"></i>Record payment</a><a href="{{ route('repairs.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>New repair</a></div>
    </div>
    @if (($warrantyExpiring ?? 0) > 0)
        <div class="rt-alert rt-alert-warn"><i class="bi bi-shield-check me-1"></i>{{ $warrantyExpiring }} warrant{{ $warrantyExpiring === 1 ? 'y' : 'ies' }} expire within 7 days. <a href="{{ route('repairs.index') }}">Review repairs</a></div>
    @endif
    @if (($lateRepairs ?? collect())->count())
        <section class="rt-card">
            <div class="rt-card-pad pb-2"><h2 class="rt-card-title">Late repairs</h2><div class="small text-muted">Past promised completion date.</div></div>
            <div class="rt-table-wrap">
                <table class="rt-table">
                    <thead><tr><th scope="col">Repair no.</th><th scope="col">Customer</th><th scope="col">Status</th><th scope="col">Promised</th></tr></thead>
                    <tbody>
                        @foreach ($lateRepairs as $r)
                            <tr>
                                <th scope="row"><a href="{{ route('repairs.show', $r) }}">{{ $r->repair_no }}</a></th>
                                <td>{{ $r->customer->full_name }}</td>
                                <td><span class="pill {{ stage_pill($r->stage) }}">{{ $r->status_label }}</span></td>
                                <td>{{ $r->estimated_completion?->format('M j, Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <div class="rt-kpis">
        <div class="rt-card rt-kpi">
            <span class="rt-kpi-icon"><i class="bi bi-cash-coin"></i></span>
            <h2>Today's sales</h2>
            <div class="rt-kpi-value">{{ peso($sales['total']) }}</div>
            <div class="rt-chips"><span class="rt-chip">Cash {{ peso($sales['cash']) }}</span><span class="rt-chip rt-chip-blue">GCash {{ peso($sales['gcash']) }}</span></div>
            <a href="{{ route('reports.index') }}" class="btn btn-primary w-100">View daily sales</a>
        </div>
        <div class="rt-card rt-kpi">
            <span class="rt-kpi-icon"><i class="bi bi-wrench-adjustable"></i></span>
            <h2>Active repairs</h2>
            <div class="rt-kpi-value">{{ $received + $inRepair }}</div>
            <div class="rt-chips"><span class="rt-chip">{{ $received }} received</span><span class="rt-chip rt-chip-blue">{{ $inRepair }} in repair</span></div>
            <a href="{{ route('repairs.index') }}" class="btn btn-primary w-100">View repairs</a>
        </div>
        <div class="rt-card rt-kpi">
            <span class="rt-kpi-icon"><i class="bi bi-check2-circle"></i></span>
            <h2>Completed today</h2>
            <div class="rt-kpi-value">{{ $doneToday }}</div>
            <div class="rt-chips"><span class="rt-chip rt-chip-amber">{{ $unpaid }} waiting for payment</span></div>
            <a href="{{ route('payments.create') }}" class="btn btn-primary w-100">Collect payment</a>
        </div>
        <div class="rt-card rt-kpi {{ $low + $out ? 'warn' : '' }}">
            <span class="rt-kpi-icon"><i class="bi bi-exclamation-triangle"></i></span>
            <h2>Low-stock parts · action needed</h2>
            <div class="rt-kpi-value">{{ $low + $out }}</div>
            <div class="rt-chips"><span class="rt-chip rt-chip-red">{{ $out }} out of stock</span><span class="rt-chip rt-chip-amber">{{ $low }} running low</span></div>
            <a href="{{ route('inventory.index', ['level' => 'need']) }}" class="btn btn-primary w-100">Restock now</a>
        </div>
    </div>

    @include('dashboard.requests')

    <div class="row g-3">
        <div class="col-lg-8"><section class="rt-card h-100">
            <div class="rt-card-pad pb-2 d-flex justify-content-between align-items-start"><div><h2 class="rt-card-title">Repairs in progress</h2><div class="small text-muted">5 most recent</div></div><a href="{{ route('repairs.index') }}" class="small text-decoration-none fw-semibold text-nowrap">Repairs &rarr;</a></div>
            <div class="rt-table-wrap"><table class="rt-table"><thead><tr><th scope="col">Repair no.</th><th scope="col">Customer</th><th scope="col">Gadget</th><th scope="col">Status</th><th scope="col">Received</th><th scope="col" class="num">Action</th></tr></thead>
                <tbody>@foreach ($recent as $r)<tr><th scope="row">{{ $r->repair_no }}</th><td>{{ $r->customer->full_name }}</td><td><b>{{ $r->gadget_summary }}</b><div class="sub">{{ $r->items->first()?->gadget->type }}</div></td><td><span class="pill {{ stage_pill($r->stage) }}">{{ $r->status_label }}</span></td><td class="text-muted">{{ $r->date_received->isToday() ? 'Today' : $r->date_received->format('M j') }}</td><td class="num"><a href="{{ route('repairs.show', $r) }}" class="btn btn-primary btn-sm rt-blue-hover">Open</a></td></tr>@endforeach</tbody></table></div>
            @if ($recent->isEmpty())<x-empty>No repairs in progress.</x-empty>@endif
        </section></div>
        <div class="col-lg-4"><section class="rt-card rt-card-pad h-100">
            <div class="d-flex justify-content-between mb-2"><h2 class="rt-card-title">Parts to restock</h2><a href="{{ route('inventory.index') }}" class="small text-decoration-none fw-semibold text-nowrap">Inventory &rarr;</a></div>
            <ul class="list-unstyled m-0">@forelse ($restock as $pt)<li class="d-flex justify-content-between align-items-center py-2 border-bottom"><span>{{ $pt->part_name }}<div class="mt-1"><span class="pill {{ $pt->stock_quantity <= 0 ? 'pill-red' : 'pill-amber' }}">{{ $pt->stock_quantity }} left</span></div></span><a href="{{ route('inventory.index', ['level' => 'need']) }}" class="btn btn-primary btn-sm rt-blue-hover">Restock</a></li>@empty<li class="text-muted text-center w-100 py-4">All parts are stocked.</li>@endforelse</ul>
        </section></div>

        <div class="col-lg-8"><section class="rt-card rt-card-pad h-100">
            @php $dense = count($bars) > 16; $rows = $dense ? array_chunk($bars, (int) ceil(count($bars) / 2)) : [$bars]; @endphp
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                <div>
                    <h2 class="rt-card-title">{{ $chart['title'] }}</h2>
                    <div class="small text-muted">Total Sales: <b class="text-dark">{{ peso($chart['total']) }}</b></div>
                    <div class="small text-muted mt-2"><span class="rt-dot"></span><span class="text-muted">Highest:</span> <b class="text-dark">{{ $best && $best['v'] > 0 ? $best['full'].' · '.peso($best['v']) : '—' }}</b></div>
                </div>
                <div class="d-flex align-items-center gap-3 flex-wrap justify-content-end">
                    <a href="{{ route('reports.index') }}" class="small text-decoration-none fw-semibold text-nowrap">Sales &rarr;</a>
                    <div class="rt-segs" role="tablist" aria-label="Sort sales by">@foreach (['week' => 'Week', 'month' => 'Month', 'quarter' => 'Quarterly', 'year' => 'Yearly'] as $k => $v)<a href="{{ route('dashboard', ['period' => $k]) }}" role="tab" aria-selected="{{ $period === $k ? 'true' : 'false' }}" class="rt-seg-btn {{ $period === $k ? 'on' : '' }}">{{ $v }}</a>@endforeach</div>
                </div>
            </div>
            @foreach ($rows as $rowBars)
                <div class="rt-bars {{ $loop->first ? 'mt-3' : 'mt-2' }} {{ $dense ? 'rt-bars-dense' : '' }}" style="height:{{ $dense ? 150 : 200 }}px">
                    @foreach ($rowBars as $b)
                        <div class="rt-bar-col">
                            <button type="button" class="rt-bar-hit border-0 bg-transparent p-0" data-bar="{{ json_encode(['full' => $b['full'], 'v' => $b['v']]) }}" aria-label="{{ $b['full'] }}: {{ peso($b['v']) }}">
                                <small class="rt-bar-val">{{ $short($b['v']) }}</small>
                                <span class="rt-bar {{ ($b['today'] ?? false) ? 'now' : '' }}" style="height:{{ max(2, $b['v'] / $max * 100) }}%"></span>
                            </button>
                            <span class="rt-tip" aria-hidden="true"><b>{{ $b['full'] }}</b><span>{{ peso($b['v']) }}</span></span>
                            <small>{{ $b['short'] }}</small>
                        </div>
                    @endforeach
                </div>
            @endforeach
            <div class="rt-chart-foot" id="barSelFoot" hidden>
                <span id="barSel" class="text-muted"></span>
            </div>
        </section></div>
        <div class="col-lg-4"><section class="rt-card rt-card-pad h-100">
            <div class="d-flex justify-content-between mb-2"><h2 class="rt-card-title">Latest payments</h2><a href="{{ route('transactions.index') }}" class="small text-decoration-none fw-semibold text-nowrap">Payment History &rarr;</a></div>
            <ul class="list-unstyled m-0">@forelse ($payments as $py)<li class="d-flex justify-content-between py-2 border-bottom"><span><b>{{ $py->customer->full_name }}</b><div class="small text-muted">{{ $py->repair->repair_no }} · {{ $py->payment_date->format('g:i A') }} · {{ $py->method_label }}</div></span><b>{{ peso($py->amount) }}</b></li>@empty<li class="text-muted text-center w-100 py-4">No payments yet.</li>@endforelse</ul>
        </section></div>
    </div>
@endsection
@push('scripts')
<script>
{
    const total = {{ (float) $chart['total'] }};
    document.querySelectorAll('[data-bar]').forEach(b => b.addEventListener('click', () => {
        const d = JSON.parse(b.dataset.bar);
        const col = b.closest('.rt-bar-col');
        document.querySelectorAll('.rt-bar-col').forEach(c => { c.classList.remove('sel'); const bar = c.querySelector('.rt-bar'); if (bar) bar.classList.remove('on'); });
        col.classList.add('sel');
        b.querySelector('.rt-bar').classList.add('on');
        document.getElementById('barSel').textContent = 'Selected: ' + d.full + ' · ' + peso(d.v) + (total ? ' (' + Math.round(100 * d.v / total) + '% of total)' : '');
        document.getElementById('barSelFoot').hidden = false;
    }));
}
</script>
@endpush
