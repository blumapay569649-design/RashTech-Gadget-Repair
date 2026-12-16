{{-- Customer requests panel (owner and employee dashboards) --}}
@php
    $tab = in_array(request('rq'), ['bookings', 'claims', 'refs', 'cancellation']) ? request('rq') : 'bookings';
    $n = ['bookings' => $requests['bookings']->count(), 'claims' => $requests['claims']->count(), 'refs' => $requests['references']->count(), 'cancellation' => $requests['cancellations']->count()];
    $total = array_sum($n);
    $badge = ['bookings' => 'blue', 'claims' => 'amber', 'refs' => 'gray', 'cancellation' => 'amber'];
@endphp
<section class="rt-card" id="requests" aria-labelledby="crTitle">
    <div class="cr-head">
        <div><h2 class="cr-title" id="crTitle">Customer requests</h2><div class="cr-sub">Sent from the customer portal. Your answer shows on their side right away.</div></div>
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <a href="{{ route('repairs.index') }}" class="small text-decoration-none fw-semibold text-nowrap">Repairs &rarr;</a>
            <span class="pill {{ $total ? 'pill-amber' : 'pill-gray' }}">{{ $total ? $total.' waiting' : 'All caught up' }}</span>
        </div>
    </div>
    <div class="cr-tabs" aria-label="Request type">
        @foreach (['bookings' => 'Bookings', 'claims' => 'Warranty claims', 'refs' => 'GCash references', 'cancellation' => 'Cancellation requests'] as $k => $v)
            <a href="{{ request()->fullUrlWithQuery(['rq' => $k]) }}" class="cr-tab {{ $tab === $k ? 'on' : '' }}" @if ($tab === $k) aria-current="page" @endif>{{ $v }}<span class="cr-badge {{ $badge[$k] }}">{{ $n[$k] }}</span></a>
        @endforeach
    </div>
    @if ($tab === 'bookings')
        @foreach ($requests['bookings'] as $b)
            <div class="cr-row">
                <div><b class="cr-name">{{ $b->brand }} {{ $b->model }}</b> <span class="cr-meta">{{ $b->booking_no }} · sent {{ $b->created_at->format('M j, g:i A') }}</span>
                    <div class="cr-line">{{ $b->customer->full_name }} · {{ $b->customer->contact_number }} · {{ $b->problem }}</div>
                    <div class="cr-meta">Drop-off: <b class="cr-strong">{{ $b->preferred_date->format('D, M j') }}, {{ strtolower($b->time_slot) }}</b> at {{ $b->branch->name }}</div></div>
                <div class="cr-actions">
                    <form method="POST" action="{{ route('requests.bookings.decline', $b) }}">@csrf<button class="btn btn-outline-danger">Decline</button></form>
                    <form method="POST" action="{{ route('requests.bookings.confirm', $b) }}">@csrf<button class="btn btn-primary">Approve</button></form>
                </div>
            </div>
        @endforeach
        @if ($n['bookings'] === 0)<p class="cr-empty">No booking requests waiting.</p>@endif
    @elseif ($tab === 'claims')
        @foreach ($requests['claims'] as $c)
            <div class="cr-row">
                <div><b class="cr-name">{{ $c->repair->gadget_summary }}</b> <span class="cr-meta">{{ $c->claim_no }} · for {{ $c->repair->repair_no }} · sent {{ $c->created_at->format('M j, g:i A') }}</span>
                    <div class="cr-line">{{ $c->customer->full_name }} · "{{ $c->issue }}"</div>
                    @if ($c->photo_path)<div class="cr-meta"><a href="{{ asset('storage/'.$c->photo_path) }}" target="_blank"><i class="bi bi-image"></i> photo</a></div>@endif
                    @if ($c->rma_status && $c->rma_status !== 'none')
                        <div class="cr-meta">RMA: <b>{{ $c->rma_no ?: '—' }}</b> · {{ $c->supplier?->supplier_name ?: 'no supplier' }} · {{ ucfirst($c->rma_status) }}</div>
                    @endif
                    <form method="POST" action="{{ route('requests.claims.rma', $c) }}" class="d-flex flex-wrap gap-2 mt-2 align-items-center">
                        @csrf
                        <input type="text" name="rma_no" value="{{ $c->rma_no }}" class="form-control form-control-sm" style="max-width:160px" placeholder="RMA no.">
                        <select name="supplier_id" class="form-select form-select-sm" style="max-width:200px">
                            <option value="">Supplier</option>
                            @foreach (($suppliers ?? collect()) as $s)
                                <option value="{{ $s->id }}" @selected($c->supplier_id == $s->id)>{{ $s->supplier_name }}</option>
                            @endforeach
                        </select>
                        <select name="rma_status" class="form-select form-select-sm" style="max-width:140px">
                            @foreach (['none' => 'No RMA', 'requested' => 'Requested', 'shipped' => 'Shipped', 'received' => 'Received', 'closed' => 'Closed'] as $k => $v)
                                <option value="{{ $k }}" @selected($c->rma_status === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-light btn-sm" type="submit">Save RMA</button>
                    </form>
                    <div class="cr-meta">Inspect at <b class="cr-strong">{{ $c->branch->name }}</b> before deciding</div></div>
                <div class="cr-actions">
                    <form method="POST" action="{{ route('requests.claims.reject', $c) }}">@csrf<button class="btn btn-outline-danger">Reject</button></form>
                    <form method="POST" action="{{ route('requests.claims.approve', $c) }}">@csrf<button class="btn btn-primary">Approve</button></form>
                </div>
            </div>
        @endforeach
        @if ($n['claims'] === 0)<p class="cr-empty">No warranty claims waiting.</p>@endif
        <div class="px-3 pb-3"><a href="{{ route('requests.claims.index') }}" class="small text-decoration-none fw-semibold">Manage RMA for all claims &rarr;</a></div>
    @else
        @if ($tab === 'refs')
        @foreach ($requests['references'] as $g)
            <div class="cr-row">
                <div><b class="cr-name">{{ $g->repair->repair_no }} · {{ $g->customer->full_name }}</b> <span class="cr-meta">{{ peso($g->amount) }}</span>
                    <div class="cr-meta">GCash reference {{ $g->reference_no }} · {{ $g->repair->status === 'completed' ? 'repair is completed, ready to verify' : 'sent early; verify once the repair is completed' }}</div></div>
                <a href="{{ route('repairs.show', $g->repair) }}" class="btn btn-primary">Open repair to verify</a>
            </div>
        @endforeach
        @if ($n['refs'] === 0)<p class="cr-empty">No GCash references to check.</p>@endif
        @else
        @foreach ($requests['cancellations'] as $x)
            <div class="cr-row">
                <div><b class="cr-name">{{ $x->repair?->gadget_summary ?? 'Repair' }}</b> <span class="cr-meta">{{ $x->repair?->repair_no }} · sent {{ $x->created_at->format('M j, g:i A') }}</span>
                    <div class="cr-line">{{ $x->customer->full_name }} · “{{ $x->reason }}”</div>
                    <div class="cr-meta">At <b class="cr-strong">{{ $x->branch?->name }}</b></div></div>
                @if (auth()->user()->isOwner())
                <div class="cr-actions">
                    <form method="POST" action="{{ route('requests.cancellations.decline', $x) }}">@csrf<button class="btn btn-outline-danger">Decline</button></form>
                    <form method="POST" action="{{ route('requests.cancellations.approve', $x) }}" data-confirm="Approve this cancellation? The repair {{ $x->repair?->repair_no }} will be cancelled and removed.">@csrf<button class="btn btn-primary">Approve</button></form>
                </div>
                @endif
            </div>
        @endforeach
        @if ($n['cancellation'] === 0)<p class="cr-empty">No cancellation requests waiting.</p>@endif
        @endif
    @endif
</section>
