@extends('layouts.app')
@section('title', 'Home')
@section('content')
    @php $h = (int) now()->format('G'); @endphp
    <div class="rt-head">
        <div><h1>{{ $h < 12 ? 'Good morning' : ($h < 18 ? 'Good afternoon' : 'Good evening') }}, {{ $customer->first_name }}!</h1><p>Here's where your gadgets are.</p></div>
    </div>

    <div class="rt-kpis">
        <div class="rt-card rt-kpi"><span class="rt-kpi-icon"><i class="bi bi-tools"></i></span><h2>Repairs in progress</h2><div class="rt-kpi-value">{{ $activeCount }}</div><span class="text-muted small">{{ $current ? $current->status_label : 'Nothing in the shop' }}</span><a href="{{ route('portal.repairs') }}" class="btn btn-primary btn-sm">My repairs</a></div>
        <div class="rt-card rt-kpi"><span class="rt-kpi-icon"><i class="bi bi-cash-coin"></i></span><h2>Amount to pay</h2><div class="rt-kpi-value">{{ peso($due) }}</div><span class="text-muted small">{{ $due > 0 ? 'Ready to pay now' : ($activeCount ? 'Pay when it is completed' : 'All paid') }}</span><a href="{{ route('portal.payments') }}" class="btn btn-primary btn-sm">Payments</a></div>
        <div class="rt-card rt-kpi"><span class="rt-kpi-icon"><i class="bi bi-calendar-check"></i></span><h2>Booking requests</h2><div class="rt-kpi-value">{{ $pendingBookings }}</div><span class="text-muted small">{{ $pendingBookings ? 'Waiting for confirmation' : 'No requests waiting' }}</span><div class="d-flex justify-content-end"><i class="bi bi-arrow-down-right fs-4 rt-arrow-slant text-primary"></i></div><a href="{{ route('portal.book') }}" class="btn btn-primary btn-sm align-self-end">Book a repair</a></div>
        <div class="rt-card rt-kpi"><span class="rt-kpi-icon"><i class="bi bi-shield-check"></i></span><h2>Active warranties</h2><div class="rt-kpi-value">{{ $warranties->count() }}</div><span class="text-muted small">{{ $warranties->count() ? 'Next expiry '.fmt_date($warranties->min('warranty_until')) : 'None active' }}</span><a href="{{ route('portal.warranty') }}" class="btn btn-primary btn-sm">Warranty</a></div>
    </div>

    @if ($current)
        <section class="rt-card rt-card-pad d-flex flex-column gap-3">
            <div class="d-flex justify-content-between gap-2 flex-wrap">
                <div><div class="text-primary fw-semibold small">Current repair · {{ $current->repair_no }}</div><h2 class="rt-card-title mt-1" style="font-size:20px">{{ $current->gadget_summary }} · {{ $current->service_summary }}</h2><div class="text-muted">{{ $current->branch->name }} · Handled by {{ $current->technician?->full_name }}</div></div>
                <span class="pill {{ stage_pill($current->stage) }} align-self-start">{{ $current->status_label }}</span>
            </div>
            @php $notes = [$current->date_received->format('M j, g:i A'), $current->started_at ? 'Since '.$current->started_at->format('M j, g:i A') : '', 'Estimated '.fmt_date($current->estimated_completion), 'Pay at pickup or by GCash']; @endphp
            <ol class="rt-steps">@foreach (['Received', 'In repair', 'Completed', 'Paid & picked up'] as $i => $label)<li class="{{ $i <= $current->step ? 'done' : '' }}">{{ $i <= $current->step ? '✓ ' : '' }}{{ $label }}<span class="small text-muted fw-normal">{{ $i <= $current->step || $i >= 2 ? $notes[$i] : '' }}</span></li>@endforeach</ol>
            <div class="d-flex justify-content-between flex-wrap gap-2 p-3 rounded-3" style="background:#F3F4F6">
                <span>Estimated completion: <b>{{ fmt_date($current->estimated_completion) }}</b> · Bill so far: <b>{{ peso($current->total_amount) }}</b></span>
                <a href="{{ route('portal.repairs', ['r' => $current->id]) }}" class="fw-semibold text-decoration-none">See repair details</a>
            </div>
        </section>
    @endif

    <div class="row g-3">
        <div class="col-lg-8"><section class="rt-card rt-card-pad"><h2 class="rt-card-title mb-2">Latest updates</h2>
            @forelse ($updates as $u)<div class="d-flex gap-3 py-2 border-bottom"><span class="pill {{ $u['dot'] }}" style="width:10px;height:10px;padding:0;margin-top:6px"></span><span class="flex-grow-1">{{ $u['text'] }}</span><span class="text-muted small text-nowrap">{{ $u['when']->diffForHumans() }}</span></div>@empty<p class="text-muted">No updates yet. Book a repair to get started.</p>@endforelse
        </section></div>
        <div class="col-lg-4"><section class="rt-card rt-card-pad"><h2 class="rt-card-title mb-2">Our branches</h2>
            @foreach ($branches as $b)<div class="d-flex gap-2 py-2"><i class="bi bi-geo-alt text-primary"></i><div><b>{{ $b->name }}</b><div class="text-muted small">{{ $b->address }}, {{ $b->city }}</div><div class="text-muted small">{{ $b->contact_number }}</div></div></div>@endforeach
            <div class="text-muted small border-top pt-2">Questions? Message us on <a href="https://www.facebook.com/profile.php?id=61590453358546&rdid=He8XfaQ6jrocoOgN&share_url=https%3A%2F%2Fwww.facebook.com%2Fshare%2F1EUNQjcG6N#" class="rt-fb-link">Facebook</a>.</div>
        </section></div>
    </div>
@endsection
