@extends('layouts.app')
@section('title', 'Record payment')
@section('own-errors', '1')
@section('content')
    @php
        $step = $repair ? 2 : 1;
        $method = $saved ? $saved->payment_method : old('payment_method', $pendingRef ? 'gcash' : 'cash');
        $branchLine = $repair ? $repair->branch->name.', '.$repair->branch->city : '';
        $nextOr = 'OR-'.now()->format('Y').'-'.str_pad((string) (((int) substr((string) \App\Models\Transaction::where('receipt_no', 'like', 'OR-'.now()->format('Y').'-%')->orderByRaw('LENGTH(receipt_no) DESC')->orderByDesc('receipt_no')->value('receipt_no'), 8)) + 1), 4, '0', STR_PAD_LEFT);
    @endphp
    <div class="rt-head"><a href="{{ route('transactions.index') }}" class="btn btn-light rt-back" aria-label="Back to Payment History"><i class="bi bi-arrow-left"></i></a><div><h1>Record payment</h1><p>Step {{ $step }} of 2 · {{ $step === 1 ? 'Choose the repair' : 'Payment details' }}</p></div></div>
    <ol class="rt-wizard" aria-label="Progress">
        <li class="{{ $step > 1 ? 'done' : 'now' }}"><button type="button"><span class="dot">{{ $step > 1 ? '✓' : 1 }}</span><span><small>Step 1</small>Choose the repair</span></button></li>
        <li class="{{ $step === 2 ? 'now' : '' }}"><button type="button" @disabled($step === 1)><span class="dot">2</span><span><small>Step 2</small>Payment details</span></button></li>
    </ol>
    @if ($errors->any())<div class="rt-alert rt-alert-error" role="alert">{{ $errors->first() }}</div>@endif

    <div class="row g-3 align-items-start">
        <div class="col-lg-7">
            @if ($step === 1)
                <section class="rt-card rt-card-pad">
                    <h2 class="rt-card-title">Which repair is being paid?</h2><p class="text-muted">Only completed repairs that are not yet paid are listed.</p>
                    @forelse ($jobs as $j)
                        <button type="button" class="d-flex justify-content-between align-items-center gap-3 p-3 mb-2 rounded-3 border bg-white w-100 text-start rt-pay-job" data-href="{{ route('payments.create', ['repair' => $j->id]) }}">
                            <span><b>{{ $j->repair_no }} · {{ $j->customer->full_name }}</b><div class="small text-muted">{{ $j->gadget_summary }} · {{ $j->service_summary }}</div><div class="small text-muted">Completed {{ $j->date_completed?->format('M j, Y') }} · {{ $j->items->count() }} service{{ $j->items->count() === 1 ? '' : 's' }}{{ $j->parts->count() ? ' + '.$j->parts->sum('quantity').' part'.($j->parts->sum('quantity') === 1 ? '' : 's') : '' }}</div></span>
                            <b class="fs-5 text-nowrap">{{ $j->unpriced_count ? 'To be priced' : peso($j->total_amount) }}</b>
                        </button>
                    @empty
                        <p class="text-muted m-0">All completed repairs are paid. Nothing to collect right now.</p>
                    @endforelse
                    <div class="d-flex justify-content-end border-top mt-3 pt-3" id="payNextWrap" hidden>
                        <button type="button" class="btn btn-primary" id="payNext">Next<i class="bi bi-arrow-right"></i></button>
                    </div>
                </section>
            @else
                <form method="POST" action="{{ route('payments.store') }}" class="rt-card rt-card-pad d-flex flex-column gap-3" id="payForm">
                    @csrf
                    <input type="hidden" name="repair_id" value="{{ $repair->id }}">
                    <div><h2 class="rt-card-title">How is the customer paying?</h2><p class="text-muted m-0">{{ $repair->repair_no }} · {{ $repair->customer->full_name }} · {{ $repair->gadget_summary }}</p></div>
                    <div class="d-flex justify-content-between align-items-baseline p-3 rounded-3" style="background:#F3F4F6"><span>Amount due</span><b class="fs-3">{{ peso($repair->total_amount) }}</b></div>
                    @if ($pendingRef)<div class="rt-alert rt-alert-warn">The customer sent GCash reference <b>{{ $pendingRef->reference_no }}</b> from the portal.</div>@endif
                    <div class="d-flex gap-2" aria-label="Payment method">
                        <input type="radio" class="btn-check" name="payment_method" id="mCash" value="cash" @checked($method === 'cash') @disabled($saved)><label class="btn btn-light flex-fill rt-pay-opt" for="mCash"><i class="bi bi-cash-stack"></i>Cash</label>
                        <input type="radio" class="btn-check" name="payment_method" id="mG" value="gcash" @checked($method === 'gcash') @disabled($saved)><label class="btn btn-light flex-fill rt-pay-opt" for="mG"><img src="{{ asset('images/gcash-logo.svg') }}" alt="GCash" class="rt-gcash-img"></label>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6" id="cashBox"><label class="form-label">Cash received (₱):</label><input name="cash_received" id="cashIn" inputmode="numeric" placeholder="e.g. 3000" value="{{ $saved ? (float) $saved->cash_received : old('cash_received') }}" class="form-control" @readonly($saved)></div>
                        <div class="col-md-6" id="gBox"><label class="form-label">GCash reference no.:</label><input name="gcash_reference" id="gIn" inputmode="numeric" maxlength="13" placeholder="13-digit reference" value="{{ $saved ? $saved->gcash_reference : old('gcash_reference', $pendingRef?->reference_no) }}" class="form-control" @readonly($saved)></div>
                        <div class="col-md-6"><label class="form-label">Payment date:</label><input type="date" value="{{ ($saved?->payment_date ?? now())->toDateString() }}" class="form-control" readonly></div>
                    </div>
                    <div class="d-flex justify-content-end align-items-center gap-2" id="changeBox"><span class="small fw-semibold text-muted">Change to give</span><b class="fs-6 fw-semibold" id="changeOut">₱0</b></div>
                    @if ($saved)
                        <div class="rt-alert rt-alert-info d-flex justify-content-between align-items-center gap-2 flex-wrap"><span>Payment saved. {{ $repair->repair_no }} is now Completed and in Sales Reports.</span><a href="{{ route('payments.create') }}" class="btn btn-light btn-sm">Record another</a></div>
                    @else
                        <div class="d-flex justify-content-between">
                            <a href="{{ route('payments.create') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i>Back</a>
                            <button class="btn btn-primary"><i class="bi bi-check-lg"></i>Save payment</button>
                        </div>
                    @endif
                </form>
            @endif
        </div>

        <aside class="col-lg-5">
            <div class="rt-card rt-card-pad">
                <div class="small fw-bold text-muted mb-2 no-print">Receipt preview</div>
                @if ($repair)
                    @php $txn = $saved; @endphp
                    <div class="rt-receipt position-relative" style="max-width:none">
                        @if ($saved)<span class="position-absolute top-0 end-0 m-3 pill pill-black">PAID</span>@endif
                        <div class="head">
                            <img src="{{ asset('images/rashtech-logo.jpg') }}" alt="RashTech logo" style="width:52px;height:52px;border-radius:50%;object-fit:cover" class="mb-2">
                            <div style="font-size:18px;font-weight:700">RashTech Gadget Repair</div>
                            <div class="text-muted">{{ $branchLine }}</div>
                            <div class="text-muted">Receipt no. <b class="text-dark">{{ $saved->receipt_no ?? $nextOr }}</b></div>
                        </div>
                        <div class="mt-3">
                            <div class="row-line"><span>Customer</span><span>{{ $repair->customer->full_name }}</span></div>
                            <div class="row-line"><span>Repair no.</span><span>{{ $repair->repair_no }}</span></div>
                            <div class="row-line"><span>Date</span><span>{{ ($saved?->payment_date ?? now())->format('M j, Y') }}</span></div>
                            <div class="row-line"><span>Gadget</span><span>{{ $repair->gadget_summary }}</span></div>
                            @foreach ($repair->items as $it)<div class="row-line"><span>Service</span><span>{{ $it->service->service_name }} · {{ peso($it->service_fee) }}</span></div>@endforeach
                            @foreach ($repair->parts as $rp)<div class="row-line"><span>Part</span><span>{{ $rp->part->part_name }} × {{ $rp->quantity }} · {{ peso($rp->subtotal) }}</span></div>@endforeach
                            <div class="row-line"><span>Paid by</span><span id="rcMethod">{{ $saved ? $saved->method_label.($saved->gcash_reference ? ' · '.$saved->gcash_reference : '') : '' }}</span></div>
                        </div>
                        <div class="total"><span>Total paid</span><span>{{ peso($repair->total_amount) }}</span></div>
                        <div id="rcCash">
                            <div class="row-line"><span>Cash received</span><span id="rcCashIn">—</span></div>
                            <div class="row-line"><span>Change</span><span id="rcChange">—</span></div>
                        </div>
                        @php $days = (int) $repair->items->max('warranty_days'); @endphp
                        <div class="mt-3 p-2 rounded" style="background:#F3F4F6"><b>Warranty:</b> {{ $days ? \App\Models\RepairService::warrantyLabel($days).' from the payment date' : 'No warranty for this service.' }}</div>
                    </div>
                    <button class="btn btn-dark w-100 mt-3 no-print" onclick="window.print()" @disabled(! $saved)><i class="bi bi-printer"></i>Print receipt</button>
                @else
                    <p class="text-muted m-0">Choose a repair to see its receipt.</p>
                @endif
            </div>
        </aside>
    </div>
@endsection
@if ($step === 1)
@push('scripts')
<script>
{
    const next = document.getElementById('payNext');
    const wrap = document.getElementById('payNextWrap');
    document.querySelectorAll('.rt-pay-job').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('.rt-pay-job').forEach(x => x.classList.remove('rt-pick-on'));
        b.classList.add('rt-pick-on');
        next.dataset.href = b.dataset.href;
        if (wrap) wrap.hidden = false;
    }));
    next.addEventListener('click', () => { if (next.dataset.href) window.location = next.dataset.href; });
}
</script>
@endpush
@endif
@if ($repair)
@push('scripts')
<script>
{
    const due = {{ (float) $repair->total_amount }};
    const $ = id => document.getElementById(id);
    const sync = () => {
        const cash = $('mCash').checked;
        $('cashBox').hidden = !cash; $('changeBox').hidden = !cash; $('rcCash').hidden = !cash; $('gBox').hidden = cash;
        const got = Number(String($('cashIn').value).replace(/[^0-9.]/g, '')) || 0;
        $('changeOut').textContent = got >= due ? peso(got - due) : '—';
        $('rcCashIn').textContent = got ? peso(got) : '—'; $('rcChange').textContent = got >= due ? peso(got - due) : '—';
        @unless ($saved) $('rcMethod').textContent = cash ? 'Cash' : 'GCash' + ($('gIn').value ? ' · ' + $('gIn').value : ''); @endunless
    };
    document.querySelectorAll('[name=payment_method]').forEach(r => r.addEventListener('change', sync));
    ['cashIn', 'gIn'].forEach(i => $(i).addEventListener('input', sync)); sync();
}
</script>
@endpush
@endif
