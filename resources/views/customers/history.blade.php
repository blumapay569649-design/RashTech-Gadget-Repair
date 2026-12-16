@extends('layouts.app')
@section('title', 'Repair history')
@section('content')
    @php
        $allRepairs = $customer->repairs()->with('items')->get();
        $paid = $allRepairs->where('payment_status', 'paid');
        $years = $allRepairs->map(fn ($r) => $r->date_received->format('Y'))->unique()->sortDesc();
        $year = request('year');
        if ($year) { $repairs = $repairs->filter(fn ($r) => $r->date_received->format('Y') === $year)->values(); $total = $repairs->sum('total_amount'); }
        $kpis = [
            ['Total repairs', $allRepairs->count(), 'Since '.$customer->created_at->format('M Y')],
            ['Total paid', peso($paid->sum('total_amount')), $paid->count().' paid repairs'],
            ['In progress', $allRepairs->whereIn('status', ['received', 'in_repair'])->count(), 'Received or in repair'],
            ['Active warranties', $allRepairs->filter(fn ($r) => $r->warranty_state === 'active')->count(), 'Still covered today'],
        ];
        $page = max(1, (int) request('page', 1)); $per = 10; $pages = max(1, (int) ceil($repairs->count() / $per)); $page = min($page, $pages);
        $pageRows = $repairs->slice(($page - 1) * $per, $per);
        $pager = new \Illuminate\Pagination\LengthAwarePaginator($pageRows, $repairs->count(), $per, $page, ['path' => request()->url(), 'query' => request()->except('page')]);
    @endphp
    <div class="rt-head no-print">
        <div class="d-flex gap-3 align-items-center">
            <a href="{{ route('customers.index', ['c' => $customer->id]) }}" class="btn btn-light rt-back" aria-label="Back to Customers"><i class="bi bi-arrow-left"></i></a>
            <x-avatar :user="$customer->user" :initials="$customer->initials" :size="52" />
            <div><h1>{{ $customer->full_name }}</h1><p>{{ $customer->contact_number }} · {{ $customer->email }} · Customer since {{ $customer->created_at->format('M Y') }}</p></div>
        </div>
        <button class="btn btn-dark" data-bs-toggle="modal" data-bs-target="#printAll"><i class="bi bi-printer"></i>Print full history</button>
    </div>

    <div class="rt-kpis no-print">
                    @foreach ($kpis as [$label, $value, $sub])<div class="rt-card rt-kpi"><span class="rt-kpi-icon"><i class="bi {{ ['bi-tools', 'bi-cash-coin', 'bi-hourglass-split', 'bi-shield-check'][$loop->index] ?? 'bi-bar-chart' }}"></i></span><h2>{{ $label }}</h2><div class="rt-kpi-value">{{ $value }}</div><span class="text-muted small">{{ $sub }}</span></div>@endforeach
    </div>

    <section class="rt-card no-print">
        <form method="GET" class="rt-toolbar">
            <x-search label="Search repair history" />
            <label class="d-flex align-items-center gap-2 fw-semibold small m-0">Status:<select name="status" class="form-select" data-autosubmit><option value="">All statuses</option><option value="active" @selected($status === 'active')>Received / in repair</option><option value="unpaid" @selected($status === 'unpaid')>Waiting for payment</option><option value="paid" @selected($status === 'paid')>Completed</option></select></label>
            <label class="d-flex align-items-center gap-2 fw-semibold small m-0">Warranty:<select name="warranty" class="form-select" data-autosubmit><option value="">All warranties</option><option value="active" @selected($warranty === 'active')>Active</option><option value="expired" @selected($warranty === 'expired')>Expired</option></select></label>
            <label class="d-flex align-items-center gap-2 fw-semibold small m-0">Year:<select name="year" class="form-select" data-autosubmit><option value="">All years</option>@foreach ($years as $y)<option @selected($year === $y)>{{ $y }}</option>@endforeach</select></label>
            <span class="ms-auto fw-semibold">Total of shown repairs:&nbsp;{{ peso($total) }}</span>
        </form>
        @include('customers.history-table', ['rows' => $pageRows, 'warrantyCol' => true])
        @if ($repairs->isEmpty())
            <div class="rt-empty d-flex flex-column align-items-center gap-2"><span class="rt-empty-icon mb-2"><i class="bi bi-clock-history"></i></span><div>No repairs match these filters <a href="{{ route('customers.history', $customer) }}" class="btn btn-light btn-sm ms-2">Clear filters</a></div></div>
        @endif
        <div class="rt-foot">
            <span>{{ $pager->total() ? 'Showing '.$pager->firstItem().' - '.$pager->lastItem().' of '.$pager->total().' repairs' : 'No results' }}</span>
            {{ $pager->onEachSide(1)->links('pagination.rt') }}
        </div>
    </section>

    @include('customers.row-modals')

    <div class="modal fade" id="printAll" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header no-print"><div><h5 class="modal-title">Print full history</h5><div class="small text-muted">Print preview. Check the details, then print.</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <x-print-head />
                <p><b>Customer</b> {{ $customer->full_name }}<br><b>Contact</b> {{ $customer->contact_number }} · {{ $customer->email }}</p>
                <table class="rt-table"><thead><tr><th>Repair no.</th><th>Received</th><th>Gadget · service</th><th>Status</th><th class="num">Amount</th></tr></thead>
                    <tbody>@foreach ($repairs as $r)<tr><td>{{ $r->repair_no }}</td><td>{{ $r->date_received->format('M j, Y') }}</td><td>{{ $r->gadget_summary }} · {{ $r->service_summary }}</td><td>{{ $r->status_label }}</td><td class="num">{{ peso($r->total_amount) }}</td></tr>@endforeach</tbody></table>
                <div class="d-flex justify-content-between mt-3"><span class="text-muted">{{ $repairs->count() }} {{ $repairs->count() === 1 ? 'repair' : 'repairs' }}</span><b>Total amount {{ peso($total) }}</b></div>
            </div>
            <div class="modal-footer no-print"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="button" class="btn btn-dark" data-print-modal><i class="bi bi-printer"></i>Print</button></div>
        </div></div>
    </div>
@endsection
