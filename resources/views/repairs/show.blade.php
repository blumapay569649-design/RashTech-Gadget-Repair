@extends('layouts.app')
@section('title', $repair->repair_no)
@section('content')
    @php
        $s = $repair->step; // 0 received, 1 in repair, 2 completed unpaid, 3 paid
        $first = $repair->items->first();
        $title = $repair->repair_no.' · '.$repair->gadget_summary;
        $txn = $repair->transaction;
        $whens = [
            $repair->date_received->format('M j, g:i A').' · '.($repair->creator?->full_name ?? '-'),
            $repair->started_at ? $repair->started_at->format('M j, g:i A').' · '.($repair->starter?->full_name ?? '-') : null,
            $repair->date_completed ? $repair->date_completed->format('M j, g:i A').' · '.($repair->completer?->full_name ?? '-') : null,
            $txn ? $txn->payment_date->format('M j, g:i A').' · '.($txn->user?->full_name ?? '-') : null,
        ];
        $hints = ['Received at the branch. Start the repair when a technician picks it up.', 'Being repaired. Mark it completed when it is fixed and tested.', 'Fixed and waiting for payment. Record the payment to release the gadget to the customer.', 'Paid and released to the customer. The warranty starts today.'];
        $pay = [['Not due yet', 'pill-gray', 'Payment is collected once the repair is completed. The gadget is released only after payment.'], ['Not due yet', 'pill-gray', 'Payment is collected once the repair is completed. The gadget is released only after payment.'], ['Unpaid', 'pill-amber', 'Completed and waiting for payment. Recording it also adds it to Transactions and Sales Reports.'], ['Paid', 'pill-black', 'Paid and released. This payment is in Transactions and Sales Reports.']][$s];
        $fee = $repair->items->sum('service_fee'); $partsTotal = $repair->parts->sum('subtotal'); $partsQty = $repair->parts->sum('quantity');
        $maxDays = (int) $repair->items->max('warranty_days');
        $openPay = $errors->hasAny(['payment_method', 'cash_received', 'gcash_reference']);
    @endphp
    <div class="rt-head">
        <div class="d-flex gap-3 align-items-start">
            <a href="{{ route('repairs.index') }}" class="btn btn-light rt-back" aria-label="Back to Repairs"><i class="bi bi-arrow-left"></i></a>
            <div>
                <h1>{{ $title }} <span class="pill {{ stage_pill($repair->stage) }} align-middle" style="font-size:13px">{{ $repair->status_label }}</span></h1>
                <p>{{ $repair->items->pluck('gadget.type')->unique()->join(', ') }} · {{ $repair->branch->name }} branch</p>
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#slipModal"><i class="bi bi-printer"></i>Print job slip</button>
            @if ($s < 2)
                <form method="POST" action="{{ route('repairs.advance', $repair) }}">@csrf<button class="btn btn-primary">{{ $s === 0 ? 'Start repair' : 'Mark as completed' }}</button></form>
            @elseif ($s === 2)
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#payModal"><i class="bi bi-credit-card"></i>Record payment</button>
            @else
                <a href="{{ route('transactions.show', $txn) }}" class="btn btn-light"><i class="bi bi-printer"></i>Print receipt</a>
            @endif
        </div>
    </div>

    <div class="row g-3 align-items-start">
        <div class="col-lg-8 d-flex flex-column gap-3">
            <section class="rt-card rt-card-pad">
                <h2 class="rt-card-title">Repair &amp; payment status</h2>
                <p class="text-muted">{{ $hints[$s] }}</p>
                <ol class="rt-flow rt-flow-4 mt-3">
                    @foreach (['Received', 'In repair', 'Completed', 'Paid'] as $i => $label)
                        @php $state = ($i < $s || ($i === 3 && $s === 3)) ? 'done' : ($i === $s ? 'now' : 'todo'); @endphp
                        <li class="{{ $state }}"><span class="rt-flow-dot">{{ $state === 'done' ? '✓' : $i + 1 }}</span><span class="rt-flow-text"><b>{{ $label }}</b><small class="rt-flow-hint">{{ $i <= $s ? ($whens[$i] ?? 'Not yet') : ($i === 3 && $s === 2 ? 'Waiting for payment' : 'Not yet') }}</small></span></li>
                    @endforeach
                </ol>
            </section>

            <section class="rt-card">
                <div class="rt-card-pad pb-2 d-flex justify-content-between align-items-start gap-3">
                    <div class="flex-grow-1"><h2 class="rt-card-title">Parts used</h2><div class="small text-muted">Confirming a part deducts it from Inventory and adds its price to this repair's bill.</div></div>
                    @if ($s < 3)
                        @if ($s === 0)
                            <form method="POST" action="{{ route('repairs.parts.store', $repair) }}">@csrf<button class="btn btn-light btn-sm" name="spare_part_id" value="">+ Log part used</button></form>
                        @else
                            <button class="btn btn-light btn-sm text-nowrap" data-bs-toggle="collapse" data-bs-target="#partForm" aria-expanded="{{ $errors->hasAny(['spare_part_id', 'quantity']) ? 'true' : 'false' }}">+ Log part used</button>
                        @endif
                    @endif
                </div>
                @if ($s > 0 && $s < 3)
                    <form method="POST" action="{{ route('repairs.parts.store', $repair) }}" id="partForm" class="collapse px-3 pb-3 {{ $errors->hasAny(['spare_part_id', 'quantity']) ? 'show' : '' }}">
                        @csrf
                        <div class="row g-2 align-items-end">
                            <div class="col-md-8"><label class="form-label">Part (ref. code · name · price · left):</label>
                                <select name="spare_part_id" class="form-select">
                                    <optgroup label="Fits {{ $first?->gadget->name }}, or any gadget">
                                        @foreach ($fitParts as $p)<option value="{{ $p->id }}" @disabled($p->stock_quantity <= 0)>{{ $p->ref_code }} · {{ $p->part_name }} · {{ peso($p->selling_price) }} · {{ $p->stock_quantity > 0 ? $p->stock_quantity.' left' : 'out of stock' }}</option>@endforeach
                                    </optgroup>
                                    <optgroup label="Other parts">
                                        @foreach ($otherParts as $p)<option value="{{ $p->id }}" @disabled($p->stock_quantity <= 0)>{{ $p->ref_code }} · {{ $p->part_name }} · {{ peso($p->selling_price) }} · {{ $p->stock_quantity > 0 ? $p->stock_quantity.' left' : 'out of stock' }}</option>@endforeach
                                    </optgroup>
                                </select></div>
                            <div class="col-md-2"><label class="form-label">Qty:</label><input type="number" min="1" name="quantity" value="1" class="form-control"></div>
                            <div class="col-md-2 d-flex gap-1"><button class="btn btn-primary btn-sm flex-fill">Confirm part used</button></div>
                        </div>
                        <button type="button" class="btn btn-link btn-sm px-0" data-bs-toggle="collapse" data-bs-target="#partForm">Cancel</button>
                    </form>
                @endif
                @if ($repair->parts->isEmpty())
                    <p class="text-muted px-3 pb-3 m-0">No parts logged yet. Parts are logged once the repair starts.</p>
                @else
                    <table class="rt-table">
                        <thead><tr><th scope="col">Part</th><th scope="col" class="num">Qty</th><th scope="col" class="num">Amount</th><th scope="col">Logged by</th><th scope="col">Date</th></tr></thead>
                        <tbody>@foreach ($repair->parts as $pt)<tr><th scope="row"><b>{{ $pt->part->part_name }}</b><div class="sub">{{ $pt->part->ref_code }} · from {{ $pt->part->supplier?->supplier_name ?? '-' }}</div></th><td class="num">{{ $pt->quantity }}</td><td class="num">{{ peso($pt->subtotal) }}</td><td>{{ $pt->addedBy?->full_name ?? '-' }}</td><td>{{ $pt->created_at->format('M j, Y') }}</td></tr>@endforeach</tbody>
                    </table>
                    <div class="d-flex justify-content-between p-3"><b>Parts total</b><b>{{ peso($partsTotal) }}</b></div>
                @endif
            </section>
        </div>

        <aside class="col-lg-4">
            <section class="rt-card rt-card-pad d-flex flex-column gap-3">
                <div>
                <h2 class="rt-label">Estimated completion</h2>
                @if ($s < 2)
                    <div id="estView" class="{{ $errors->has('estimated_completion') ? 'd-none' : '' }}"><div class="d-flex justify-content-between align-items-center"><b class="fs-5">{{ fmt_date($repair->estimated_completion) }}</b><button class="btn btn-light btn-sm" onclick="document.getElementById('estView').classList.add('d-none');document.getElementById('estForm').classList.remove('d-none')">Change</button></div><p class="small text-muted m-0 mt-1">The customer sees this date in My Repairs.</p></div>
                    <form method="POST" action="{{ route('repairs.estimate', $repair) }}" id="estForm" class="d-flex gap-2 {{ $errors->has('estimated_completion') ? '' : 'd-none' }}">@csrf @method('PUT')
                        <input type="date" name="estimated_completion" value="{{ $repair->estimated_completion?->toDateString() }}" class="form-control" aria-label="Estimated completion date"><button class="btn btn-primary btn-sm">Save</button></form>
                @else
                    <b class="fs-5">{{ fmt_date($repair->estimated_completion) }}</b><p class="small text-muted m-0 mt-1">Completed {{ $repair->date_completed?->format('M j, Y') }}.</p>
                @endif
            </div>
                <div class="border-top pt-3">
                <h2 class="rt-label">Customer</h2>
                <b>{{ $repair->customer->full_name }}</b><div class="text-muted">{{ $repair->customer->contact_number }}</div><div class="text-muted">{{ $repair->customer->email }}</div>
                <a href="{{ route('customers.history', $repair->customer) }}" class="d-inline-block mt-2 text-decoration-none fw-semibold">View repair history</a>
            </div>
                <div class="border-top pt-3">
                <h2 class="rt-label">Gadget &amp; problem</h2>
                @foreach ($repair->items as $it)
                    <div class="{{ ! $loop->last ? 'border-bottom pb-2 mb-2' : '' }}"><b>{{ $it->gadget->name }}</b><div class="small text-muted">{{ $it->gadget->type }}</div><p class="m-0 mt-1">{{ $it->reported_problem }}</p></div>
                @endforeach
                <div class="small text-muted mt-2">Handled by {{ $repair->technician?->full_name ?? '-' }}</div>
                @unless (auth()->user()->isCustomer())
                <form method="POST" action="{{ route('repairs.assign', $repair) }}" class="mt-2 d-flex gap-2">
                    @csrf
                    <select name="user_id" class="form-select form-select-sm" aria-label="Assign technician">
                        <option value="" disabled selected>Assign technician…</option>
                        @foreach ($technicians as $t)
                            <option value="{{ $t->id }}" @selected($repair->user_id === $t->id)>{{ $t->full_name }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-light btn-sm text-nowrap">Assign</button>
                </form>
                @endunless
            </div>
                <div class="border-top pt-3">
                <h2 class="rt-label">Service &amp; payment</h2>
                @foreach ($repair->items as $it)
                    <div class="d-flex justify-content-between py-1"><span>{{ $it->service->service_name }} (service fee)</span><b>{{ $it->service_fee > 0 || $it->service->isDiagnosis() ? peso($it->service_fee) : 'To be priced' }}</b></div>
                @endforeach
                <div class="d-flex justify-content-between py-1"><span>Parts used ({{ $partsQty }})</span><b>{{ peso($partsTotal) }}</b></div>
                <div class="d-flex justify-content-between py-1"><span>Revenue</span><b>{{ peso($repair->total_amount) }}</b></div>
                <div class="d-flex justify-content-between py-1"><span>Parts cost</span><b>{{ peso($repair->parts_cost) }}</b></div>
                <div class="d-flex justify-content-between py-1"><span>Labor cost</span><b>{{ peso($repair->labor_cost) }}</b></div>
                <div class="d-flex justify-content-between py-1"><span>Profit</span><b>{{ peso($repair->profit) }}</b></div>
                <form method="POST" action="{{ route('repairs.labor', $repair) }}" class="d-flex gap-2 mt-2">
                    @csrf @method('PUT')
                    <input type="number" step="0.01" min="0" name="labor_cost" value="{{ $repair->labor_cost }}" class="form-control form-control-sm" aria-label="Labor cost">
                    <button class="btn btn-light btn-sm text-nowrap">Set labor cost</button>
                </form>
                <div class="d-flex justify-content-between py-2 border-top mt-1 fs-5"><b>Total to pay</b><b>{{ peso($repair->total_amount) }}</b></div>
                <div class="d-flex justify-content-between py-1"><span>Payment</span><b>{{ $pay[0] }}</b></div>
                @if ($txn)<div class="d-flex justify-content-between py-1"><span>Receipt</span><b>{{ $txn->receipt_no }}</b></div>@endif
                <div class="d-flex justify-content-between py-1"><span>Warranty</span><b>{{ $repair->warranty_text }}</b></div>
                <p class="small text-muted m-0 mt-2">{{ $pay[2] }}</p>
                @if ($pendingRef)<p class="small m-0 mt-2 rt-alert rt-alert-warn">Customer sent GCash ref {{ $pendingRef->reference_no }} · verify when recording payment
                    <form method="POST" action="{{ route('requests.references.reject', $pendingRef) }}" class="mt-1">@csrf<button class="btn btn-link btn-sm p-0">Not found in GCash</button></form></p>@endif
                @if ($repair->unpriced_count)<p class="small m-0 mt-2 rt-alert rt-alert-warn">{{ $repair->unpriced_count }} gadget(s) have no price for this model yet. The owner sets it in Services &amp; Prices before payment.</p>@endif
            </div>
            </section>
        </aside>
    </div>

    {{-- Job slip tag --}}
    <div class="modal fade" id="slipModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content" aria-label="Job slip tag">
            <div class="modal-header no-print"><div><h5 class="modal-title">Job slip tag</h5><div class="small text-muted">Print and stick it on the gadget so it's never mixed up.</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <div class="border rounded-3 p-3" style="border-style:dashed!important">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                        <div class="d-flex gap-2 align-items-center"><img src="{{ asset('images/rashtech-logo.jpg') }}" alt="RashTech logo" style="width:36px;height:36px;border-radius:50%"><div class="lh-sm"><b>RashTech Gadget Repair</b><div class="small text-muted">{{ $repair->branch->name }} branch</div></div></div>
                        <div class="text-end lh-sm"><div class="small text-muted">Repair no.</div><b class="fs-4">{{ $repair->repair_no }}</b></div>
                    </div>
                    <dl class="rt-dl" style="grid-template-columns:1fr 1fr">
                        <div><dt>Customer</dt><dd>{{ $repair->customer->full_name }} · {{ $repair->customer->contact_number }}</dd></div>
                        <div><dt>Gadget</dt><dd>{{ $repair->items->map(fn ($i) => $i->gadget->name.' ('.$i->gadget->type.')')->join(', ') }}</dd></div>
                        <div><dt>Received</dt><dd>{{ $repair->date_received->format('M j, Y') }}</dd></div>
                        <div><dt>Est. completion</dt><dd>{{ fmt_date($repair->estimated_completion) }}</dd></div>
                    </dl>
                    <p class="m-0 mt-2 small"><b>Problem:</b> {{ $repair->items->pluck('reported_problem')->join('; ') }}</p>
                </div>
            </div>
            <div class="modal-footer no-print"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="button" class="btn btn-dark" data-print-modal><i class="bi bi-printer"></i>Print tag</button></div>
        </div></div>
    </div>

    {{-- Record payment --}}
    @if ($s === 2)
        <div class="modal fade" id="payModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('payments.store') }}" class="modal-content" aria-label="Record payment for {{ $repair->repair_no }}">
                    @csrf
                    <input type="hidden" name="repair_id" value="{{ $repair->id }}">
                    <input type="hidden" name="from" value="detail">
                    <div class="modal-header"><div><h5 class="modal-title">Record payment · {{ $repair->repair_no }}</h5><div class="small text-muted">{{ $repair->customer->full_name }} · service fee + parts used</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                    <div class="modal-body d-flex flex-column gap-3">
                        @if ($pendingRef)<div class="rt-alert rt-alert-warn">The customer sent GCash reference <b>{{ $pendingRef->reference_no }}</b> from the portal. Check it in the shop's GCash app before saving.</div>@endif
                        <div class="d-flex justify-content-between align-items-baseline p-3 rounded-3" style="background:#F3F4F6"><span>Amount due</span><b class="fs-3">{{ peso($repair->total_amount, 2) }}</b></div>
                        @php $method = old('payment_method', $pendingRef ? 'gcash' : 'cash'); @endphp
                        <div class="d-flex gap-2" aria-label="Payment method">
                            <input type="radio" class="btn-check" name="payment_method" id="pmCash" value="cash" @checked($method === 'cash')><label class="btn btn-light flex-fill rt-pay-opt" for="pmCash"><i class="bi bi-cash-stack"></i>Cash</label>
                            <input type="radio" class="btn-check" name="payment_method" id="pmG" value="gcash" @checked($method === 'gcash')><label class="btn btn-light flex-fill rt-pay-opt" for="pmG"><img src="{{ asset('images/gcash-logo.svg') }}" alt="GCash" class="rt-gcash-img"></label>
                        </div>
                        <div id="cashFields"><label class="form-label">Amount received (₱):</label><input name="cash_received" inputmode="numeric" value="{{ old('cash_received') }}" placeholder="e.g. {{ (int) ceil($repair->total_amount / 500) * 500 }}" class="form-control" id="cashIn">
                            <div class="d-flex justify-content-end align-items-center gap-2 mt-2"><span class="small fw-semibold text-muted">Change to give</span><b id="changeOut" class="fs-6 fw-semibold">₱0</b></div></div>
                        <div id="gFields"><label class="form-label">GCash reference no.:</label><input name="gcash_reference" inputmode="numeric" maxlength="13" value="{{ old('gcash_reference', $pendingRef?->reference_no) }}" placeholder="13-digit reference" class="form-control"></div>
                        @if ($openPay)<div class="rt-alert rt-alert-error">{{ $errors->first('cash_received') ?: $errors->first('gcash_reference') }}</div>@endif
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save payment &amp; release</button></div>
                </form>
            </div>
        </div>
        @if ($openPay)<span data-open-modal="payModal" hidden></span>@endif
    @endif
@endsection
@push('scripts')
@if ($s === 2)
<script>
{
    const due = {{ (float) $repair->total_amount }};
    const sync = () => {
        const cash = document.getElementById('pmCash').checked;
        document.getElementById('cashFields').hidden = !cash; document.getElementById('gFields').hidden = cash;
        const got = Number(String(document.getElementById('cashIn').value).replace(/[^0-9.]/g, '')) || 0;
        document.getElementById('changeOut').textContent = got >= due ? peso(got - due) : '—';
    };
    document.querySelectorAll('[name=payment_method]').forEach(r => r.addEventListener('change', sync));
    document.getElementById('cashIn').addEventListener('input', sync); sync();
}
</script>
@endif
@endpush
