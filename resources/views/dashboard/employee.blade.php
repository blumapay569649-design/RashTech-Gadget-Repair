@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    <div class="rt-head">
        <div><h1>{{ $greeting }}, {{ auth()->user()->first_name }}!</h1><p>Here's today's work at {{ auth()->user()->branch?->name }}.</p></div>
        <div class="d-flex gap-2"><a href="{{ route('payments.create') }}" class="btn btn-light"><i class="bi bi-credit-card"></i>Record payment</a><a href="{{ route('repairs.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>New repair</a></div>
    </div>

    <div class="rt-kpis">
        <div class="rt-card rt-kpi"><span class="rt-kpi-icon"><i class="bi bi-hourglass-split"></i></span><h2>Waiting to start</h2><div class="rt-kpi-value">{{ $received }}</div><span class="small text-muted"><span class="pill pill-gray">Received</span> {{ $receivedToday }} came in today</span><a href="{{ route('repairs.index', ['stage' => 'received']) }}" class="btn btn-primary btn-sm">View repairs</a></div>
        <div class="rt-card rt-kpi"><span class="rt-kpi-icon"><i class="bi bi-tools"></i></span><h2>In repair</h2><div class="rt-kpi-value">{{ $inRepair }}</div><span class="small text-muted">{{ $dueSoon }} due by tomorrow</span><a href="{{ route('repairs.index', ['stage' => 'repair']) }}" class="btn btn-primary btn-sm">View repairs</a></div>
        <div class="rt-card rt-kpi"><span class="rt-kpi-icon"><i class="bi bi-credit-card"></i></span><h2>Waiting for payment</h2><div class="rt-kpi-value">{{ $unpaid }}</div><span class="small text-muted"><span class="pill pill-blue">Completed · Unpaid</span> {{ peso($toCollect) }} to collect</span><a href="{{ route('payments.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-credit-card"></i>Record payment</a></div>
        <div class="rt-card rt-kpi {{ $low + $out ? 'warn' : '' }}"><span class="rt-kpi-icon"><i class="bi bi-exclamation-triangle"></i></span><h2>Low stock · restock soon</h2><div class="rt-kpi-value">{{ $low + $out }}</div><span class="small text-muted">{{ $out }} out of stock</span><a href="{{ route('inventory.index', ['level' => 'need']) }}" class="btn btn-primary btn-sm">Open Inventory</a></div>
    </div>

    @include('dashboard.requests')

    <section>
        <div class="d-flex justify-content-between align-items-center mb-2"><h2 class="rt-card-title">Repair queue</h2><a href="{{ route('repairs.index') }}" class="fw-semibold text-decoration-none">Repairs &rarr;</a></div>
        <div class="rt-board">
            @foreach (['received' => ['Received', 'pill-gray', 'Start repair'], 'repair' => ['In repair', 'pill-blue', 'Mark as completed'], 'completed' => ['Completed · Unpaid', 'pill-blue', null]] as $key => [$title, $pill, $action])
                <div class="rt-board-col">
                    <div class="d-flex justify-content-between"><span class="pill {{ $pill }}">{{ $title }}</span><b>{{ $queue[$key]->count() }}</b></div>
                    @forelse ($queue[$key] as $r)
                        @php $g = $r->items->first()?->gadget; @endphp
                        <div class="rt-board-card">
                            <div class="d-flex justify-content-between"><a href="{{ route('repairs.show', $r) }}" class="fw-semibold text-decoration-none">{{ $r->repair_no }}</a><span class="small text-muted">{{ ($key === 'received' ? $r->date_received : ($key === 'repair' ? ($r->started_at ?? $r->date_received) : $r->date_completed))?->diffForHumans() }}</span></div>
                            <b>{{ $r->gadget_summary }}</b><div class="small text-muted">{{ $g?->type }}</div>
                            <div class="small">{{ $r->customer->full_name }} · {{ \Illuminate\Support\Str::limit($r->items->first()?->reported_problem, 40) }}</div>
                            <div class="mt-2">
                                @if ($action)
                                    <form method="POST" action="{{ route('repairs.advance', $r) }}">@csrf<button class="btn btn-light btn-sm w-100">{{ $action }}</button></form>
                                @else
                                    <a href="{{ route('payments.create', ['repair' => $r->id]) }}" class="btn btn-primary btn-sm w-100"><i class="bi bi-credit-card"></i>Record payment</a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="text-muted small text-center py-3">Nothing here.</div>
                    @endforelse
                </div>
            @endforeach
        </div>
    </section>
@endsection
