{{-- The receipt layout used after recording a payment, on reprint and in the customer portal. --}}
@props(['txn', 'copy' => false])
@php $repair = $txn->repair; @endphp
<div class="rt-receipt position-relative" id="receipt-{{ $txn->id }}">
    @if ($copy)<span class="position-absolute top-0 end-0 m-3 pill pill-gray">COPY</span>@endif
    <div class="head">
        <img src="{{ asset('images/rashtech-logo.jpg') }}" alt="RashTech logo" style="width:52px;height:52px;border-radius:50%;object-fit:cover" class="mb-2">
        <div style="font-size:18px;font-weight:700">RashTech Gadget Repair</div>
        <div class="text-muted">{{ $txn->branch->name }}, {{ $txn->branch->city }}</div>
        <div class="text-muted">Receipt no. <b class="text-dark">{{ $txn->receipt_no }}</b></div>
    </div>
    <div class="mt-3">
        <div class="row-line"><span>Transaction ID</span><span>{{ $txn->transaction_no }}</span></div>
        <div class="row-line"><span>Customer</span><span>{{ $txn->customer->full_name }}</span></div>
        <div class="row-line"><span>Repair no.</span><span>{{ $repair->repair_no }}</span></div>
        <div class="row-line"><span>Date</span><span>{{ $txn->payment_date->format('M j, Y g:i A') }}</span></div>
        <div class="row-line"><span>Gadget</span><span>{{ $repair->gadget_summary }}</span></div>
        @foreach ($repair->items as $item)
            <div class="row-line"><span>Service</span><span>{{ $item->service->service_name }} · {{ peso($item->service_fee) }}</span></div>
        @endforeach
        @foreach ($repair->parts as $rp)
            <div class="row-line"><span>Part</span><span>{{ $rp->part->part_name }} × {{ $rp->quantity }} · {{ peso($rp->subtotal) }}</span></div>
        @endforeach
        <div class="row-line"><span>Paid by</span><span>{{ $txn->method_label }}{{ $txn->gcash_reference ? ' · '.$txn->gcash_reference : '' }}</span></div>
        <div class="row-line"><span>Recorded by</span><span>{{ $txn->user?->full_name ?? '-' }}</span></div>
    </div>
    <div class="total"><span>Total paid</span><span>{{ peso($txn->amount) }}</span></div>
    @if ($txn->payment_method === 'cash')
        <div class="row-line"><span>Cash received</span><span>{{ peso($txn->cash_received) }}</span></div>
        <div class="row-line"><span>Change</span><span>{{ peso($txn->change_amount) }}</span></div>
    @endif
    <div class="mt-3 p-2 rounded" style="background:#F3F4F6"><b>Warranty:</b> {{ $repair->warranty_state === 'none' ? 'No warranty for this service.' : \App\Models\RepairService::warrantyLabel((int) $repair->items->max('warranty_days')).', until '.fmt_date($repair->warranty_until).'.' }}</div>
    <div class="text-center text-muted mt-3" style="font-size:12px">Thank you!</div>
</div>
