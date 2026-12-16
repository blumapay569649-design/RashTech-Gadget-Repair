@extends('layouts.app')
@section('title', 'Payments')
@section('content')
    <div class="rt-head"><div><h1>Payments &amp; receipts</h1><p>Pay in cash at the branch, or by GCash and send us the reference number here.</p></div></div>

    @if ($receipt)<x-receipt-modal :txn="$receipt" :open="true" />@endif

    <div class="row g-3 align-items-start no-print">
        <div class="col-lg-5">
            <section class="rt-card rt-card-pad d-flex flex-column gap-3">
                @if ($due)
                    <div class="d-flex justify-content-between"><div><div class="text-primary fw-semibold small">Next payment · {{ $due->repair_no }}</div><b>{{ $due->gadget_summary }}</b></div><span class="pill {{ stage_pill($due->stage) }} align-self-start">{{ $due->status_label }}</span></div>
                    <div class="border rounded-3">
                        @foreach ($due->items as $it)<div class="d-flex justify-content-between px-3 py-2 border-bottom"><span>{{ $it->service->service_name }}</span><b>{{ peso($it->service_fee) }}</b></div>@endforeach
                        @foreach ($due->parts as $p)<div class="d-flex justify-content-between px-3 py-2 border-bottom"><span>{{ $p->part->part_name }} × {{ $p->quantity }}</span><b>{{ peso($p->subtotal) }}</b></div>@endforeach
                        <div class="d-flex justify-content-between px-3 py-2" style="background:#F9FAFB"><b>Amount</b><b class="fs-4">{{ peso($due->total_amount) }}</b></div>
                    </div>
                    @if ($pendingRef)
                        <div class="rt-alert rt-alert-warn"><b>Reference {{ $pendingRef->reference_no }} sent.</b> The shop checks it, then records your payment. Your receipt appears below after that.</div>
                    @else
                        <div class="fw-semibold">How will you pay?</div>
                        <div class="row g-2" role="tablist" aria-label="Payment method">
                            <div class="col-6"><button class="btn btn-light w-100 text-start p-2 {{ $errors->has('reference_no') ? '' : 'active' }}" data-bs-toggle="pill" data-bs-target="#payCash" type="button" style="height:auto"><b class="d-block">Cash</b><span class="small text-muted fw-normal">Pay at the branch on pickup</span></button></div>
                            <div class="col-6"><button class="btn btn-light w-100 text-start p-2 {{ $errors->has('reference_no') ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#payGcash" type="button" style="height:auto"><b class="d-block">GCash</b><span class="small text-muted fw-normal">Send, then enter the reference</span></button></div>
                        </div>
                        <div class="tab-content">
                            <div class="tab-pane fade {{ $errors->has('reference_no') ? '' : 'show active' }}" id="payCash"><p class="m-0 p-3 rounded-3" style="background:#F3F4F6">{{ $due->stage === 'unpaid' ? 'Your repair is done. Pay '.peso($due->total_amount).' in cash when you pick it up.' : 'No need to do anything now. Pay when you pick up your gadget.' }}</p></div>
                            <div class="tab-pane fade {{ $errors->has('reference_no') ? 'show active' : '' }}" id="payGcash">
                                <form method="POST" action="{{ route('portal.payments.reference') }}" class="d-flex flex-column gap-2">@csrf
                                    <input type="hidden" name="repair_record_id" value="{{ $due->id }}">
                                    <div class="rt-alert rt-alert-info">Send {{ peso($due->total_amount) }} to RashTech's GCash: <b>{{ config('app.gcash_number', '09175550100') }}</b>. Staff will check it before confirming.</div>
                                    <label class="form-label m-0">GCash reference no.:</label>
                                    <input name="reference_no" inputmode="numeric" maxlength="13" value="{{ old('reference_no') }}" placeholder="13-digit reference" class="form-control @error('reference_no') is-invalid @enderror" required>
                                    @error('reference_no')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    <button class="btn btn-primary">Submit reference</button>
                                </form>
                            </div>
                        </div>
                    @endif
                @else
                    <h2 class="rt-card-title">Nothing to pay</h2><p class="text-muted m-0">All your repairs are paid.</p>
                @endif
            </section>
        </div>
        <div class="col-lg-7">
            <section class="rt-card">
                <form method="GET" class="rt-toolbar"><h2 class="rt-card-title me-auto">Receipts</h2><x-search label="Search receipts" /></form>
                <table class="rt-table">
                    <thead><tr><th>Receipt no.</th><th>Repair</th><th>Method</th><th class="num">Amount</th><th class="num">Action</th></tr></thead>
                    <tbody>@foreach ($receipts as $t)<tr><td class="fw-semibold">{{ $t->receipt_no }}<div class="sub">{{ $t->payment_date->format('M j, Y') }}</div></td><td>{{ $t->repair->repair_no }}<div class="sub">{{ $t->repair->gadget_summary }}</div></td><td><span class="pill {{ $t->payment_method === 'gcash' ? 'pill-blue' : 'pill-gray' }}">{{ $t->method_label }}</span></td><td class="num fw-semibold">{{ peso($t->amount) }}</td><td class="num"><a href="{{ request()->fullUrlWithQuery(['receipt' => $t->id]) }}" class="btn btn-light btn-sm">View receipt</a></td></tr>@endforeach</tbody>
                </table>
                @if ($receipts->isEmpty())<x-empty>{{ request('q') ? 'No receipts match "'.request('q').'".' : 'No receipts yet.' }}</x-empty>@endif
                <x-pager :items="$receipts" noun="receipts" />
            </section>
        </div>
    </div>
@endsection
