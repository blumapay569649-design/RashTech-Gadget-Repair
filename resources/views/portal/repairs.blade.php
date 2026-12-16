@extends('layouts.app')
@section('title', 'My repairs')
@section('content')
    <div class="rt-head"><div><h1>My repairs</h1><p>Status updates show here as soon as the shop changes them.</p></div><a href="{{ route('portal.book') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Book a repair</a></div>
    <div class="row g-3 align-items-start">
        <div class="col-lg-4">
            <section class="rt-card">
                <form method="GET" class="rt-toolbar flex-column align-items-stretch">
                    <x-search label="Search my repairs" />
                    <select name="status" class="form-select" data-autosubmit aria-label="Status"><option value="">All repairs</option><option value="active" @selected(request('status') === 'active')>In progress</option><option value="done" @selected(request('status') === 'done')>Completed</option></select>
                </form>
                <div class="p-2">
                    @forelse ($repairs as $r)
                        @php $rCancelled = $r->trashed() && $r->cancellations->where('status', 'approved')->isNotEmpty(); @endphp
                        <a href="{{ request()->fullUrlWithQuery(['r' => $r->id]) }}" class="d-flex justify-content-between align-items-center p-3 rounded-3 text-decoration-none text-dark {{ $selected && $selected->id === $r->id ? 'rt-pick-on' : '' }}">
                            <span><b>{{ $r->gadget_summary }}</b><div class="small text-muted">{{ $r->repair_no }} · {{ $r->date_received->format('M j, Y') }}</div></span>
                            <span class="pill {{ $rCancelled ? 'pill-red' : stage_pill($r->stage ?? 'received') }}">{{ $rCancelled ? 'Cancelled' : $r->status_label }}</span>
                        </a>
                    @empty
                        <x-empty>No repairs match.</x-empty>
                    @endforelse
                </div>
            </section>
        </div>
        <div class="col-lg-8">
            @if ($selected)
                <section class="rt-card rt-card-pad d-flex flex-column gap-3">
                    @php $selectedCancelled = $selected->trashed() && $selected->cancellations->where('status', 'approved')->isNotEmpty(); @endphp
                    <div class="d-flex justify-content-between gap-2 flex-wrap"><div><div class="text-primary fw-semibold small">{{ $selected->repair_no }}</div><h2 class="rt-card-title mt-1" style="font-size:20px">{{ $selected->gadget_summary }}</h2><div class="text-muted">{{ $selected->service_summary }}</div></div><span class="pill {{ $selectedCancelled ? 'pill-red' : stage_pill($selected->stage ?? 'received') }} align-self-start">{{ $selectedCancelled ? 'Cancelled' : $selected->status_label }}</span></div>
                    <ol class="rt-steps">@foreach (['Received', 'In repair', 'Completed', 'Paid & picked up'] as $i => $label)<li class="{{ $i <= $selected->step ? 'done' : '' }}">{{ $label }}</li>@endforeach</ol>
                    <dl class="rt-dl">
                        <div><dt>Reported problem</dt><dd>{{ $selected->items->pluck('reported_problem')->join('; ') }}</dd></div>
                        <div><dt>Branch · technician</dt><dd>{{ $selected->branch->name }} · {{ $selected->technician?->full_name }}</dd></div>
                        <div><dt>Received</dt><dd>{{ $selected->date_received->format('M j, Y') }}</dd></div>
                        <div><dt>{{ $selected->payment_status === 'paid' ? 'Paid' : 'Estimated completion' }}</dt><dd>{{ $selected->payment_status === 'paid' ? fmt_date($selected->released_at) : fmt_date($selected->estimated_completion) }}</dd></div>
                        <div><dt>Warranty</dt><dd>{{ $selected->warranty_text }}</dd></div>
                    </dl>
                    <div class="border rounded-3">
                        <div class="p-2 px-3 fw-bold border-bottom" style="background:#F9FAFB">{{ $selected->payment_status === 'paid' ? 'What you paid' : 'Your bill so far' }}</div>
                        @foreach ($selected->items as $it)<div class="d-flex justify-content-between px-3 py-2 border-bottom"><span>{{ $it->service->service_name }}<div class="small text-muted">Service fee · {{ $it->gadget->name }}</div></span><b>{{ peso($it->service_fee) }}</b></div>@endforeach
                        @foreach ($selected->parts as $p)<div class="d-flex justify-content-between px-3 py-2 border-bottom"><span>{{ $p->part->part_name }}<div class="small text-muted">Part × {{ $p->quantity }}</div></span><b>{{ peso($p->subtotal) }}</b></div>@endforeach
                        <div class="d-flex justify-content-between px-3 py-2 fs-5"><b>Total</b><b>{{ peso($selected->total_amount) }}</b></div>
                    </div>
                    @php $lastCancel = $selected->cancellations->sortByDesc('created_at')->first(); @endphp
                    @if ($lastCancel && $lastCancel->status === 'pending')
                        <div class="rt-alert rt-alert-warn m-0">Cancellation request sent. Waiting for the shop to review it. Reason: {{ $lastCancel->reason }}</div>
                    @elseif ($lastCancel && $lastCancel->status === 'approved')
                        <div class="rt-alert rt-alert-info m-0">Cancellation approved. The repair is cancelled. Reason: {{ $lastCancel->reason }}@if ($lastCancel->decision_note)<div class="small mt-1">{{ $lastCancel->decision_note }}</div>@endif</div>
                    @elseif ($lastCancel && $lastCancel->status === 'declined')
                        <div class="rt-alert rt-alert-warn m-0">Cancellation declined. Your repair stays active. Reason you gave: {{ $lastCancel->reason }}@if ($lastCancel->decision_note)<div class="small mt-1">Shop note: {{ $lastCancel->decision_note }}</div>@endif</div>
                    @endif
                    <div class="d-flex gap-2 justify-content-end flex-wrap">
                        @if ($selected->stage === 'unpaid')<a href="{{ route('portal.payments') }}" class="btn btn-primary">Pay now</a>@endif
                        @if ($selected->transaction)<button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#rcModal">View receipt</button>@endif
                        @if ($selected->warranty_state === 'active')<a href="{{ route('portal.warranty') }}" class="btn btn-light">Claim warranty</a>@endif
                        @if ($selected->payment_status !== 'paid' && ! ($lastCancel && $lastCancel->status === 'pending') && ! $selectedCancelled)
                            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#cancelRepairModal"><i class="bi bi-x-circle"></i>Request cancel</button>
                        @endif
                    </div>
                </section>
            @else
                <section class="rt-card"><x-empty>You have no repairs yet. <a href="{{ route('portal.book') }}" class="text-decoration-none">Book a repair</a>.</x-empty></section>
            @endif
        </div>
    </div>
    @if ($selected?->transaction)<x-receipt-modal :txn="$selected->transaction" />@endif
    @if ($selected && $selected->payment_status !== 'paid' && ! ($selected->trashed() && $selected->cancellations->where('status', 'approved')->isNotEmpty()))
        <div class="modal fade" id="cancelRepairModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('portal.repairs.cancel', $selected) }}" class="modal-content" aria-label="Request to cancel repair">@csrf
                <div class="modal-header"><h5 class="modal-title">Request to cancel {{ $selected->repair_no }}?</h5></div>
                <div class="modal-body">
                    <label class="form-label">Why do you want to cancel this repair?<textarea name="reason" rows="3" class="form-control mt-1" placeholder="Tell the shop the reason. For example: I found another repair shop, or I no longer need the repair." required></textarea></label>
                    <div class="small text-muted mt-1">The shop will review your request. Your repair stays active until the shop answers.</div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Continue repair</button><button class="btn btn-danger">Send cancellation request</button></div>
            </form></div>
        </div>
    @endif
@endsection
