<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>Job order {{ $repair->repair_no }}</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>body{font-family:Inter,system-ui,sans-serif;padding:24px;max-width:800px;margin:auto}@media print{.no-print{display:none}}</style></head>
<body onload="window.print()">
<div class="d-flex justify-content-between align-items-start">
    <div><h3 class="mb-0">RashTech Gadget Repair</h3><div>{{ $repair->branch->name }}, {{ $repair->branch->city }} · {{ $repair->branch->contact_number }}</div></div>
    <div class="text-end"><h4 class="mb-0">Job order</h4><b>{{ $repair->repair_no }}</b><div>{{ $repair->date_received->format('M j, Y g:i A') }}</div></div>
</div>
<hr>
<p><b>Customer:</b> {{ $repair->customer->full_name }} · {{ $repair->customer->contact_number }}<br>
<b>Technician:</b> {{ $repair->technician?->full_name }} · <b>Estimated completion:</b> {{ fmt_date($repair->estimated_completion) }}</p>
<table class="table table-bordered">
    <thead><tr><th>Gadget</th><th>Service</th><th>Problem</th><th class="text-end">Fee</th></tr></thead>
    <tbody>
    @foreach ($repair->items as $item)<tr><td>{{ $item->gadget->name }}<br><small>{{ $item->gadget->type }} {{ $item->gadget->serial_number }}</small></td><td>{{ $item->service->service_name }}</td><td>{{ $item->reported_problem }}</td><td class="text-end">{{ peso($item->service_fee, 2) }}</td></tr>@endforeach
    @foreach ($repair->parts as $rp)<tr><td colspan="3">{{ $rp->part->part_name }} × {{ $rp->quantity }}</td><td class="text-end">{{ peso($rp->subtotal, 2) }}</td></tr>@endforeach
    <tr><th colspan="3" class="text-end">Total</th><th class="text-end">{{ peso($repair->total_amount, 2) }}</th></tr>
    </tbody>
</table>
<p class="small">Gadgets not claimed within 30 days after completion are not the shop's responsibility. Bring this job order when claiming.</p>
<div class="d-flex justify-content-between mt-5"><div>______________________<br>Customer signature</div><div>______________________<br>Received by</div></div>
<button class="btn btn-dark no-print mt-4" onclick="window.print()">Print</button>
</body></html>
