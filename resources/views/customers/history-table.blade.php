{{-- Repair rows used on the Customers panel and the full history page --}}
<div class="rt-table-wrap">
    <table class="rt-table">
        <thead><tr><th scope="col">Repair no.</th><th scope="col">Gadget</th><th scope="col">Service</th><th scope="col">Status</th>@if ($warrantyCol)<th scope="col">Warranty until</th>@else<th scope="col">Date</th>@endif<th scope="col" class="num">Amount</th><th scope="col" class="num">Action</th></tr></thead>
        <tbody>
        @foreach ($rows as $r)
            @php
                $pv = ['id' => $r->repair_no, 'status' => $r->status_label, 'gadget' => $r->gadget_summary, 'service' => $r->service_summary, 'problem' => $r->items->pluck('reported_problem')->join('; '),
                       'branch' => $r->branch->name.' · '.($r->technician?->full_name ?? '-'), 'date' => $r->date_received->format('M j, Y'),
                       'warranty' => in_array($r->warranty_state, ['active', 'expired']) ? fmt_date($r->warranty_until) : '-', 'amount' => peso($r->total_amount)];
            @endphp
            <tr>
                <th scope="row" class="fw-semibold">{{ $r->repair_no }}</th>
                <td>{{ $r->gadget_summary }}</td>
                <td>{{ $r->service_summary }}</td>
                <td><span class="pill {{ stage_pill($r->stage) }}">{{ $r->status_label }}</span></td>
                <td>{{ $warrantyCol ? $pv['warranty'] : $pv['date'] }}</td>
                <td class="num fw-semibold">{{ peso($r->total_amount) }}</td>
                <td class="num">
                    <div class="dropdown">
                        <button class="btn-icon" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-label="Actions for {{ $r->repair_no }}" aria-haspopup="menu"><i class="bi bi-three-dots-vertical"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-label="Repair actions">
                            <li><a class="dropdown-item" href="{{ route('repairs.show', $r) }}"><i class="bi bi-box-arrow-up-right me-2"></i>Open details</a></li>
                            <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#printOne" data-fill="{{ json_encode($pv) }}" data-keep="1"><i class="bi bi-printer me-2"></i>Print</button></li>
                            <li><button class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#closeRepair" data-action="{{ route('repairs.destroy', $r) }}" data-method="DELETE" data-fill="{{ json_encode(['closeId' => $r->repair_no, 'closeDesc' => $r->repair_no.' ('.$r->gadget_summary.', '.$r->service_summary.')']) }}"><i class="bi bi-x-circle me-2"></i>Close</button></li>
                        </ul>
                    </div>
                </td>
            </tr>
        @endforeach
        @if (! empty($fill) && $rows->count() < 5)
            <tr><td colspan="7" style="height:{{ $rows->isEmpty() ? 245 : (5 - $rows->count()) * 49 }}px;border:0" class="text-center text-muted">@if ($rows->isEmpty())<span class="rt-empty-icon d-inline-flex mb-2"><i class="bi bi-tools"></i></span><div class="fw-semibold text-dark">No repairs yet</div>@endif</td></tr>
        @endif
        </tbody>
    </table>
</div>
