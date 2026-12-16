@extends('layouts.app')
@section('title', 'Sales Reports')
@section('content')
    @php
        $q = fn ($extra) => route('reports.index', array_merge(['tab' => $tab, 'date' => $date->toDateString(), 'branch' => $branchId ?? 0, 'cmp' => $cmp], $extra));
        $max = max(1, collect($bars)->max('v'), $ghost ? max($ghost) : 0);
        $bestIdx = collect($bars)->search(fn ($b) => $b['v'] == collect($bars)->max('v') && $b['v'] > 0);
        $c = $cur; $p = $prv;
        $share = fn ($v) => $c['total'] ? round($v / $c['total'] * 100) : 0;
    @endphp
    <div class="rt-head no-print">
        <div><h1>Sales Reports</h1><p>{{ $periodLabel }} · {{ $branchLabel }}</p></div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('reports.export', request()->query()) }}" class="btn btn-light">Export CSV</a>
            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#printModal" title="Choose &quot;Save as PDF&quot; in the print window">Download PDF</button>
            <button class="btn btn-dark" data-bs-toggle="modal" data-bs-target="#printModal"><i class="bi bi-printer"></i>Print</button>
        </div>
    </div>

    <section class="rt-card no-print">
        <div class="d-flex flex-wrap gap-2 p-3 border-bottom align-items-center">
            <div class="d-flex gap-2 flex-wrap" aria-label="Report type">
                @foreach ($tabs as $k => $label)
                    <a href="{{ $q(['tab' => $k, 'cmp' => 'prev']) }}" aria-selected="{{ $tab === $k ? 'true' : 'false' }}" class="btn btn-sm {{ $tab === $k ? 'btn-light rt-seg-on' : 'rt-seg' }}">{{ $label }} sales report</a>
                @endforeach
            </div>
            <div class="d-flex gap-2 flex-wrap ms-auto" aria-label="Branch">
                <a href="{{ $q(['branch' => 0]) }}" aria-checked="{{ ! $branchId ? 'true' : 'false' }}" class="btn btn-sm {{ ! $branchId ? 'btn-light rt-seg-on' : 'rt-seg' }}">All branches</a>
                @foreach ($branches as $b)<a href="{{ $q(['branch' => $b->id]) }}" aria-checked="{{ $branchId == $b->id ? 'true' : 'false' }}" class="btn btn-sm {{ $branchId == $b->id ? 'btn-light rt-seg-on' : 'rt-seg' }}">{{ $b->name }}</a>@endforeach
            </div>
        </div>
        <div class="d-flex flex-wrap gap-3 px-3 pt-3 align-items-center">
            @if ($tab === 'day')<span class="text-muted">Compared with the day before: <b class="text-dark">{{ $cmpDayText }}</b></span>@endif
            @if ($cmpOptions)
                <form method="GET" class="d-flex align-items-center gap-2"><input type="hidden" name="tab" value="{{ $tab }}"><input type="hidden" name="date" value="{{ $date->toDateString() }}"><input type="hidden" name="branch" value="{{ $branchId ?? 0 }}">
                    <label class="fw-semibold small m-0">Compare with:</label><select name="cmp" class="form-select" data-autosubmit style="width:auto">@foreach ($cmpOptions as $k => $v)<option value="{{ $k }}" @selected($cmp === $k)>{{ $v }}</option>@endforeach</select></form>
            @endif
        </div>

        @if ($calendar['type'] !== 'none')
            <section aria-label="Calendar" class="p-3">
                <div class="d-flex align-items-center gap-2 mb-2">
                    @if (isset($calendar['prev']))<a class="btn btn-light btn-sm {{ $calendar['prev'] ? '' : 'disabled' }}" href="{{ $calendar['prev'] ? $q(['date' => $calendar['prev']]) : '#' }}" aria-label="Previous"><i class="bi bi-chevron-left"></i></a>@endif
                    <div><b>{{ $calendar['title'] }}</b> <span class="small text-muted">{{ $calendar['sub'] }}</span></div>
                    @if (isset($calendar['next']))<a class="btn btn-light btn-sm {{ $calendar['next'] ? '' : 'disabled' }}" href="{{ $calendar['next'] ? $q(['date' => $calendar['next']]) : '#' }}" aria-label="Next"><i class="bi bi-chevron-right"></i></a>@endif
                    <span class="ms-auto small text-muted d-flex align-items-center gap-1">Lower <span class="rt-heat" style="--h:.15"></span><span class="rt-heat" style="--h:.45"></span><span class="rt-heat" style="--h:.72"></span> Higher sales</span>
                </div>
                @if ($calendar['type'] === 'days')
                    <div class="rt-cal">
                        @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $wd)<div class="rt-cal-wd">{{ $wd }}</div>@endforeach
                        @foreach ($calendar['cells'] as $cell)
                            @if (! $cell)<div></div>@else
                                <a href="{{ $cell['off'] ? '#' : $q(['date' => $cell['date']]) }}" class="rt-cal-day {{ $cell['on'] ? 'on' : '' }} {{ $cell['off'] ? 'off' : '' }}" style="--h:{{ $cell['heat'] }}" aria-label="{{ $cell['aria'] }}" aria-pressed="{{ $cell['on'] ? 'true' : 'false' }}"><b>{{ $cell['n'] }}</b><small>{{ $cell['k'] }}</small></a>
                            @endif
                        @endforeach
                    </div>
                @else
                    <div class="rt-tiles">
                        @foreach ($calendar['tiles'] as $t)
                            <a href="{{ $t['off'] ? '#' : $q(['date' => $t['date']]) }}" class="rt-tile {{ $t['on'] ? 'on' : '' }} {{ $t['off'] ? 'off' : '' }}" aria-pressed="{{ $t['on'] ? 'true' : 'false' }}"><b>{{ $t['label'] }}</b><span>{{ $t['k'] }}</span><small>{{ $t['delta'] }}</small></a>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif
    </section>

    <section aria-label="Key figures" class="rt-kpis no-print">
        @foreach ($kpis as $k)
            <div class="rt-card rt-kpi {{ $k['dark'] ? 'dark' : '' }}">
                <span class="rt-kpi-icon"><i class="bi {{ ['bi-cash-coin', 'bi-receipt', 'bi-basket', 'bi-percent', 'bi-graph-up-arrow'][$loop->index] ?? 'bi-bar-chart' }}"></i></span>
                <h2>{{ $k['label'] }}</h2>
                <div class="rt-kpi-value" style="font-size:24px">{{ $k['value'] }}</div>
                <div class="small">
                    @if ($k['chip'])<span class="pill {{ $k['up'] ? 'pill-blue' : 'pill-red' }}">{{ $k['chip'] }}</span> {{ $k['sub'] }}@else{{ $k['alt'] ?? '' }}@endif
                </div>
            </div>
        @endforeach
    </section>

    <div class="row g-3 no-print">
        <div class="col-lg-4"><section class="rt-card rt-card-pad h-100"><h2 class="rt-card-title mb-2"><i class="bi bi-lightbulb text-primary"></i> Insights</h2>
            <ul class="m-0 ps-3 d-flex flex-column gap-2">@forelse ($insights as $ins)<li>{{ $ins }}</li>@empty<li class="text-muted">No sales in this period yet.</li>@endforelse</ul></section></div>
        <div class="col-lg-8"><section class="rt-card rt-card-pad h-100">
            <div class="d-flex justify-content-between flex-wrap gap-2"><div><h2 class="rt-card-title">{{ $chartTitle }}</h2><div class="small text-muted">{{ $chartSub }}</div></div>
                <div class="small d-flex gap-3 align-items-center"><span><span class="rt-heat" style="--h:.8"></span> {{ $tab === 'all' ? 'All time' : ($tab === 'day' ? 'Last 14 days' : 'This period') }}</span>@if ($ghost)<span><span class="rt-heat" style="--h:.25"></span> {{ ucfirst($cmpLabel) }}</span>@endif</div></div>
            <div class="rt-bars mt-3" style="--n:{{ count($bars) }}">
                @foreach ($bars as $i => $b)
                    @php $tip = $b['full'].': '.peso($b['v']).(isset($ghost[$i]) ? ' · then '.peso($ghost[$i]) : ''); @endphp
                    <div class="rt-bar-col">
                        @if ($i === $bestIdx)<span class="rt-best">Highest</span>@endif
                        <a href="{{ $tab === 'day' ? $q(['date' => $b['date']]) : '#' }}" class="rt-bar-hit" title="{{ $tip }}" aria-label="{{ $tip }}" @if ($tab !== 'day') onclick="return false" @endif>
                            @if ($ghost)<span class="rt-bar ghost" style="height:{{ isset($ghost[$i]) ? max(2, $ghost[$i] / $max * 100) : 0 }}%"></span>@endif
                            <span class="rt-bar {{ ! empty($b['on']) ? 'on' : '' }}" style="height:{{ max(2, $b['v'] / $max * 100) }}%"></span>
                        </a>
                        <small>{{ count($bars) > 20 && $i % 3 ? '' : $b['label'] }}</small>
                    </div>
                @endforeach
            </div>
        </section></div>

        <div class="col-lg-7"><section class="rt-card h-100">
            <div class="rt-card-pad pb-2"><h2 class="rt-card-title">Sales by service</h2><div class="small text-muted">Service fees and parts together, per type of repair</div></div>
            <table class="rt-table"><thead><tr><th scope="col">Service</th><th scope="col" class="num">Repairs</th><th scope="col" class="num">Sales</th><th scope="col" class="num">Share</th><th scope="col" class="num">Change</th></tr></thead>
                <tbody>@foreach ($services as $sv)<tr><th scope="row">{{ $sv['name'] }}</th><td class="num">{{ $sv['count'] }}</td><td class="num fw-semibold">{{ peso($sv['sales']) }}</td><td class="num">{{ $sv['pct'] }}</td><td class="num">{{ $sv['change'] }}</td></tr>@endforeach</tbody></table>
            @if ($services->isEmpty())<x-empty>No sales in this period.</x-empty>@endif
        </section></div>
        <div class="col-lg-5 d-flex flex-column gap-3">
            <section class="rt-card rt-card-pad"><h2 class="rt-card-title mb-2">Where the money came from</h2>
                <div class="rt-split"><span style="width:{{ $share($c['parts']) }}%;background:#2563EB"></span><span style="width:{{ 100 - $share($c['parts']) }}%;background:#111827"></span></div>
                <div class="d-flex justify-content-between small mt-2"><span>Parts {{ $share($c['parts']) }}%<br><b>{{ peso($c['parts']) }}</b></span><span class="text-end">Service fees {{ $c['total'] ? 100 - $share($c['parts']) : 0 }}%<br><b>{{ peso($c['fees']) }}</b></span></div></section>
            <section class="rt-card rt-card-pad"><h2 class="rt-card-title mb-2">Payment method</h2>
                <div class="rt-split"><span style="width:{{ $share($c['cash']) }}%;background:#9CA3AF"></span><span style="width:{{ $c['total'] ? 100 - $share($c['cash']) : 0 }}%;background:#2563EB"></span></div>
                <div class="d-flex justify-content-between small mt-2"><span>Cash {{ $share($c['cash']) }}%<br><b>{{ peso($c['cash']) }}</b></span><span class="text-end">GCash {{ $c['total'] ? 100 - $share($c['cash']) : 0 }}%<br><b>{{ peso($c['gcash']) }}</b></span></div></section>
            @unless ($branchId)
                <section class="rt-card rt-card-pad"><h2 class="rt-card-title mb-2">By branch</h2>
                    @foreach ($byBranch as $br)<div class="mb-2"><div class="d-flex justify-content-between small"><b>{{ $br['name'] }}</b><span>{{ peso($br['amount']) }} · profit {{ peso($br['profit']) }} · {{ $br['pct'] }}% {{ $br['change'] }}</span></div><div class="rt-bar-h"><span style="width:{{ $br['pct'] }}%"></span></div></div>@endforeach</section>
            @endunless
            <section class="rt-card rt-card-pad"><h2 class="rt-card-title mb-2">Busiest days of the week</h2>
                <div class="d-flex align-items-end gap-2" style="height:80px">@foreach ($dows as $dw)<div class="flex-fill text-center" title="{{ $dw['title'] }}"><div style="height:{{ $dw['h'] }}px;background:{{ $dw['best'] ? '#2563EB' : '#9CA3AF' }};border-radius:4px"></div><small>{{ $dw['label'] }}</small></div>@endforeach</div></section>
        </div>

        <div class="col-12"><section class="rt-card">
            <div class="rt-card-pad pb-2 d-flex justify-content-between flex-wrap gap-2"><div><h2 class="rt-card-title">Spare parts sales</h2><div class="small text-muted">Best sellers this period, with how long the current stock will last at the last 30 days' pace</div></div><a href="{{ route('inventory.index') }}" class="btn btn-light btn-sm">Open Inventory</a></div>
            <div class="rt-table-wrap"><table class="rt-table"><thead><tr><th scope="col">#</th><th scope="col">Part</th><th scope="col" class="num">Units sold</th><th scope="col" class="num">Parts sales</th><th scope="col" class="num">Change</th><th scope="col" class="num">In stock</th><th scope="col">Stock lasts</th><th scope="col">Status</th></tr></thead>
                <tbody>@foreach ($topParts as $tp)<tr><td>{{ $tp['rank'] }}</td><th scope="row">{{ $tp['name'] }}<div class="sub">{{ $tp['ref'] }} · {{ $tp['compat'] }}</div></th><td class="num">{{ $tp['units'] }}</td><td class="num fw-semibold">{{ peso($tp['sales']) }}</td><td class="num">{{ $tp['change'] }}</td><td class="num">{{ $tp['qty'] }}</td><td>{{ $tp['lasts'] }}</td><td><span class="pill {{ $tp['pill'] }}">{{ $tp['status'] }}</span></td></tr>@endforeach</tbody></table></div>
            @if ($topParts->isEmpty())<x-empty>No parts sold in this period.</x-empty>@endif
            @if ($slowParts->count())<div class="p-3 small"><b>Slow-moving parts:</b> {{ $slowParts->join(' · ') }}</div>@endif
        </section></div>

        @if ($tab === 'day')
            @php $pp = max(1, (int) request('pp', 1)); $pc = max(1, (int) ceil($payRows->count() / 5)); $pp = min($pp, $pc); $slice = $payRows->slice(($pp - 1) * 5, 5); @endphp
            <div class="col-12"><section class="rt-card">
                <div class="rt-card-pad pb-2 d-flex justify-content-between flex-wrap gap-2"><div><h2 class="rt-card-title">Payments on {{ $date->format('l, M j') }}</h2><div class="small text-muted">Every receipt issued that day</div></div><a href="{{ route('transactions.index') }}" class="btn btn-light btn-sm">Open Payment History</a></div>
                <div class="rt-table-wrap"><table class="rt-table"><thead><tr><th scope="col">Transaction ID</th><th scope="col">Receipt no.</th><th scope="col">Time</th><th scope="col">Customer</th><th scope="col">Service</th><th scope="col">Method</th><th scope="col" class="num">Amount</th><th scope="col" class="num">Profit</th></tr></thead>
                    <tbody>@foreach ($slice as $t)<tr><th scope="row">{{ $t->transaction_no }}</th><td>{{ $t->receipt_no }}</td><td>{{ $t->payment_date->format('g:i A') }}</td><td>{{ $t->customer->full_name }}</td><td>{{ $t->repair->service_summary }}</td><td>{{ $t->method_label }}</td><td class="num fw-semibold">{{ peso($t->amount) }}</td><td class="num">{{ peso($t->repair->profit) }}</td></tr>@endforeach</tbody></table></div>
                @if ($payRows->isEmpty())<x-empty>No payments on this day.</x-empty>@endif
                <nav class="rt-foot" aria-label="Pagination"><span>{{ $payRows->count() ? 'Showing '.(($pp - 1) * 5 + 1).' - '.(($pp - 1) * 5 + $slice->count()).' of '.$payRows->count().' payments' : 'No results' }}</span>
                    <div class="d-flex gap-1">@if ($pp > 1)<a class="btn btn-light btn-sm" href="{{ $q(['pp' => $pp - 1]) }}">Previous</a>@endif @for ($n = 1; $n <= $pc; $n++)<a class="btn btn-sm {{ $n === $pp ? 'btn-primary' : 'btn-light' }}" href="{{ $q(['pp' => $n]) }}" aria-label="Page {{ $n }}">{{ $n }}</a>@endfor @if ($pp < $pc)<a class="btn btn-light btn-sm" href="{{ $q(['pp' => $pp + 1]) }}">Next</a>@endif</div></nav>
            </section></div>
        @endif
    </div>

    {{-- Print summary --}}
    @php $title = $tab === 'day' ? 'Daily sales summary' : $tabs[$tab].' sales summary'; @endphp
    <div class="modal fade" id="printModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content" aria-label="Print summary">
            <div class="modal-header no-print"><div><h5 class="modal-title">{{ $title }}</h5><div class="small text-muted">Print preview. Check it, then print. To download a PDF, choose "Save as PDF" in the print window.</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
                    <div class="d-flex gap-2 align-items-center"><img src="{{ asset('images/rashtech-logo.jpg') }}" alt="RashTech logo" style="width:44px;height:44px;border-radius:50%"><div class="lh-sm"><b>RashTech Gadget Repair</b><div>{{ $title }}</div></div></div>
                    <div class="text-end small text-muted">Printed<br><b class="text-dark">{{ now()->format('M j, Y') }}</b></div>
                </div>
                <dl class="rt-dl mb-3">
                    <div><dt>Period</dt><dd>{{ \Illuminate\Support\Str::after($periodLabel, ' · ') }}</dd></div>
                    <div><dt>Branch</dt><dd>{{ $branchLabel }}</dd></div>
                    <div><dt>Prepared by</dt><dd>{{ auth()->user()->full_name }}</dd></div>
                    <div><dt>Compared with</dt><dd>{{ $p ? ($tab === 'day' ? $cmpDayText : ucfirst($cmpLabel)) : 'No comparison' }}</dd></div>
                    <div><dt>Total sales</dt><dd>{{ peso($c['total']) }} {{ $kpis[0]['chip'] ?? '' }}</dd></div>
                    <div><dt>Transactions</dt><dd>{{ $c['count'] }} · Average {{ peso($c['avg']) }}</dd></div>
                    <div><dt>Parts · service fees</dt><dd>{{ peso($c['parts']) }} · {{ peso($c['fees']) }}</dd></div>
                    <div><dt>Parts cost · labor cost · profit</dt><dd>{{ peso($c['partsCost']) }} · {{ peso($c['laborCost']) }} · {{ peso($c['profit']) }}</dd></div>
                </dl>
                <table class="rt-table mb-3"><thead><tr><th scope="col">Payment method</th><th scope="col" class="num">Transactions</th><th scope="col" class="num">Amount</th><th scope="col" class="num">Share</th></tr></thead>
                    <tbody><tr><th scope="row">Cash</th><td class="num">{{ $c['cashN'] }}</td><td class="num">{{ peso($c['cash']) }}</td><td class="num">{{ $share($c['cash']) }}%</td></tr>
                        <tr><th scope="row">GCash</th><td class="num">{{ $c['gcashN'] }}</td><td class="num">{{ peso($c['gcash']) }}</td><td class="num">{{ $c['total'] ? 100 - $share($c['cash']) : 0 }}%</td></tr>
                        <tr class="fw-bold"><th scope="row">Total</th><td class="num">{{ $c['count'] }}</td><td class="num">{{ peso($c['total']) }}</td><td class="num">100%</td></tr></tbody></table>
                @if ($tab === 'day')
                    <b>Transactions</b>
                    <table class="rt-table mt-1"><thead><tr><th scope="col">Transaction ID</th><th scope="col">Receipt</th><th scope="col">Time</th><th scope="col">Customer</th><th scope="col">Method</th><th scope="col" class="num">Amount</th><th scope="col" class="num">Profit</th></tr></thead>
                        <tbody>@foreach ($payRows as $t)<tr><td>{{ $t->transaction_no }}</td><td>{{ $t->receipt_no }}</td><td>{{ $t->payment_date->format('g:i A') }}</td><td>{{ $t->customer->full_name }}</td><td>{{ $t->method_label }}</td><td class="num">{{ peso($t->amount) }}</td><td class="num">{{ peso($t->repair->profit) }}</td></tr>@endforeach</tbody></table>
                @endif
                <div class="d-flex justify-content-between mt-5 small"><div>______________________<br>Prepared by</div><div>______________________<br>Checked by</div></div>
            </div>
            <div class="modal-footer no-print"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="button" class="btn btn-dark" data-print-modal><i class="bi bi-printer"></i>Print</button></div>
        </div></div>
    </div>
@endsection
