@extends('layouts.app')
@section('own-errors', '1')
@section('title', 'Payment History')
@section('content')
    <div class="rt-head"><div><h1>Payment History</h1><p>History of every payment recorded, with its receipt. Reprint a receipt any time.</p></div>
        <a href="{{ route('payments.create') }}" class="btn btn-primary"><i class="bi bi-credit-card"></i> Record payment</a></div>
    <div class="rt-kpis">
        <div class="rt-card rt-kpi"><span class="rt-kpi-icon"><i class="bi bi-receipt"></i></span><h2>Payments</h2><div class="rt-kpi-value">{{ $count }}</div><span class="text-muted small">In this period</span></div>
        <div class="rt-card rt-kpi"><span class="rt-kpi-icon"><i class="bi bi-cash-coin"></i></span><h2>Total paid</h2><div class="rt-kpi-value">{{ peso($sum) }}</div><span class="text-muted small">All methods</span></div>
        <div class="rt-card rt-kpi"><span class="rt-kpi-icon"><i class="bi bi-cash-stack"></i></span><h2>Cash</h2><div class="rt-kpi-value">{{ peso($cash) }}</div><span class="text-muted small">Cash payments</span></div>
        <div class="rt-card rt-kpi"><span class="rt-kpi-icon"><i class="bi bi-phone"></i></span><h2>GCash</h2><div class="rt-kpi-value">{{ peso($gcash) }}</div><span class="text-muted small">GCash payments</span></div>
    </div>
    <section class="rt-card">
        <div class="d-flex flex-wrap align-items-center gap-3 p-3 border-bottom">
            <div class="rt-tabs-box" aria-label="Payment method">
                @foreach (['all' => 'All methods', 'cash' => 'Cash', 'gcash' => 'GCash'] as $k => $v)
                    <a href="{{ request()->fullUrlWithQuery(['method' => $k === 'all' ? null : $k, 'page' => null]) }}" aria-selected="{{ $method === $k ? 'true' : 'false' }}" class="rt-tab {{ $method === $k ? 'on' : '' }}">{{ $v }}</a>
                @endforeach
            </div>
            <form method="GET" class="d-flex flex-wrap align-items-center gap-3 ms-auto">
                @if ($method !== 'all')<input type="hidden" name="method" value="{{ $method }}">@endif
                <x-search label="Search transactions" />
                <label class="d-flex align-items-center gap-2 fw-semibold small m-0">Payment date:
                    <select name="range" class="form-select w-auto" data-autosubmit>@foreach (['today' => 'Today', 'week' => 'This week', 'month' => 'This month', 'quarter' => 'This quarter', 'year' => 'This year'] as $k => $v)<option value="{{ $k }}" @selected($range === $k)>{{ $v }}</option>@endforeach</select>
                </label>
            </form>
        </div>
        <div class="rt-table-wrap">
            <table class="rt-table">
                <thead><tr><th scope="col">Receipt no.</th><th scope="col">Date &amp; time</th><th scope="col">Customer</th><th scope="col">Repair &amp; service</th><th scope="col">Method</th><th scope="col">Recorded by</th><th scope="col" class="num">Amount</th><th scope="col" class="num">Receipt</th></tr></thead>
                <tbody>
                @foreach ($transactions as $t)
                    <tr>
                        <th scope="row" class="fw-semibold">{{ $t->receipt_no }}</th>
                        <td>{{ $t->payment_date->format('M j, Y · g:i A') }}</td>
                        <td>{{ $t->customer->full_name }}</td>
                        <td>{{ $t->repair->repair_no }}<div class="sub">{{ $t->repair->service_summary }}</div></td>
                        <td><span class="pill {{ $t->payment_method === 'gcash' ? 'pill-blue' : 'pill-gray' }}">{{ $t->method_label }}</span></td>
                        <td>{{ $t->user?->full_name ?? '-' }}</td>
                        <td class="num fw-semibold">{{ peso($t->amount) }}</td>
                        <td class="num"><a href="{{ route('transactions.show', $t) }}" class="btn btn-light btn-sm"><i class="bi bi-printer"></i> Print</a></td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot><tr class="fw-semibold" style="background:#F9FAFB"><th scope="row" class="p-3">Total</th><td>{{ $count }} payments</td><td></td><td>Cash {{ peso($cash) }} · GCash {{ peso($gcash) }}</td><td></td><td></td><td class="num">{{ peso($sum) }}</td><td></td></tr></tfoot>
            </table>
        </div>
        @if ($transactions->isEmpty())<x-empty>No payments match these filters.</x-empty>@endif
        <x-pager :items="$transactions" noun="payments" />
    </section>
@endsection