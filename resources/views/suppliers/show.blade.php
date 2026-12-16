@extends('layouts.app')
@section('title', $supplier->supplier_name)
@section('own-errors', '1')
@section('content')
    @php
        $need = $parts->filter(fn ($p) => $p->stock_state !== 'ok')->count();
        $person = implode(' ', array_reverse(explode(', ', $supplier->contact_person)));
        $kpis = [
            ['Parts supplied', $parts->count(), 'Part types in Inventory', false],
            ['Units in stock', $parts->sum('stock_quantity'), 'Worth '.peso($parts->sum(fn ($p) => $p->stock_quantity * $p->selling_price)).' at selling price', false],
            ['Need restocking', $need, $need ? 'Order these from '.$person : 'Nothing to order', $need > 0],
            ['Last delivery', $deliveries->count() ? $deliveries->first()->movement_date->format('M j') : '—', $deliveries->count() ? $deliveries->count().' deliveries recorded' : 'No deliveries yet', false],
        ];
    @endphp
    <div class="rt-head">
        <div class="d-flex gap-3 align-items-start">
            <a href="{{ route('suppliers.index') }}" class="btn btn-light rt-back" aria-label="Back to Suppliers"><i class="bi bi-arrow-left"></i></a>
            <div><h1>{{ $supplier->supplier_name }} @if ($supplier->archived_at)<span class="pill pill-gray align-middle" style="font-size:13px">Archived</span>@else<span class="pill {{ $supplier->status === 'active' ? 'pill-blue' : 'pill-gray' }} align-middle" style="font-size:13px">{{ ucfirst($supplier->status) }}</span>@endif</h1>
                <p>Supplier in {{ $supplier->location }}</p></div>
        </div>
        @unless ($supplier->archived_at)
            <div class="d-flex gap-2">
                <form method="POST" action="{{ route('suppliers.toggle', $supplier) }}">@csrf<button class="btn btn-light">Mark {{ $supplier->status === 'active' ? 'inactive' : 'active' }}</button></form>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editModal">Edit supplier</button>
            </div>
        @endunless
    </div>
    @if ($supplier->archived_at)<div class="rt-alert rt-alert-warn">This supplier is inactive. Mark it active from the Inactive tab on the Suppliers page to edit it or order from it again.</div>@endif

    <div class="rt-kpis">
        @foreach ($kpis as [$label, $value, $sub, $warn])<div class="rt-card rt-kpi {{ $warn ? 'warn' : '' }}"><span class="rt-kpi-icon"><i class="bi {{ ['bi-box-seam', 'bi-boxes', 'bi-exclamation-triangle', 'bi-truck'][$loop->index] ?? 'bi-box' }}"></i></span><h2>{{ $label }}</h2><div class="rt-kpi-value">{{ $value }}</div><span class="small text-muted">{{ $sub }}</span></div>@endforeach
    </div>

    <div class="row g-3 align-items-start">
        <div class="col-lg-4">
            <section class="rt-card rt-card-pad d-flex flex-column gap-3">
                <h2 class="rt-card-title">Contact information</h2>
                @foreach ([['person', 'Contact person', $supplier->contact_person], ['telephone', 'Phone number', $supplier->phone], ['envelope', 'Email address', $supplier->email ?: '—'], ['messenger', 'Messenger / Facebook page', $supplier->messenger ?: '—'], ['geo-alt', 'Location', $supplier->location]] as [$icon, $label, $value])
                    <div class="d-flex gap-2"><i class="bi bi-{{ $icon }} text-primary"></i><div><div class="small text-muted">{{ $label }}</div><b>{{ $value }}</b></div></div>
                @endforeach
            </section>
        </div>
        <div class="col-lg-8 d-flex flex-column gap-3">
            <section class="rt-card">
                <div class="rt-card-pad pb-2 d-flex justify-content-between"><div><h2 class="rt-card-title">Spare parts from this supplier</h2><div class="small text-muted">Live from Inventory</div></div><a href="{{ route('inventory.index') }}" class="btn btn-light btn-sm">Open Inventory</a></div>
                <div class="rt-table-wrap"><table class="rt-table"><thead><tr><th scope="col">Ref. code</th><th scope="col">Part</th><th scope="col">Compatible gadget</th><th scope="col" class="num">Price</th><th scope="col" class="num">Quantity</th><th scope="col">Status</th></tr></thead>
                    <tbody>@foreach ($parts as $pt)<tr><td>{{ $pt->ref_code }}</td><th scope="row">{{ $pt->part_name }}<div class="sub">{{ $pt->category }}</div></th><td>{{ $pt->compatible }}</td><td class="num">{{ peso($pt->selling_price) }}</td><td class="num">{{ $pt->stock_quantity }}</td><td><span class="pill {{ $pt->status_pill }}">{{ $pt->status_label }}</span></td></tr>@endforeach</tbody></table></div>
                @if ($parts->isEmpty())<div class="rt-empty m-0 d-flex flex-column align-items-center gap-2"><span class="rt-empty-icon"><i class="bi bi-box-seam"></i></span><div>No spare parts in Inventory come from this supplier yet.</div></div>@endif
            </section>
            <section class="rt-card">
                <div class="rt-card-pad pb-2"><h2 class="rt-card-title">Deliveries received</h2><div class="small text-muted">Stock-ins recorded from this supplier</div></div>
                <div class="rt-table-wrap"><table class="rt-table"><thead><tr><th scope="col">Date</th><th scope="col">Ref. code</th><th scope="col">Part</th><th scope="col" class="num">Qty</th><th scope="col">Received by</th></tr></thead>
                    <tbody>@foreach ($deliveries as $d)<tr><th scope="row">{{ $d->movement_date->format('M j, Y') }}</th><td>{{ $d->part->ref_code }}</td><td>{{ $d->part->part_name }}</td><td class="num">+{{ $d->quantity }}</td><td>{{ $d->user?->full_name ?? '-' }}</td></tr>@endforeach</tbody></table></div>
                @if ($deliveries->isEmpty())<div class="rt-empty m-0 d-flex flex-column align-items-center gap-2"><span class="rt-empty-icon"><i class="bi bi-truck"></i></span><div>No deliveries recorded from this supplier yet.</div></div>@endif
            </section>
        </div>
    </div>

    <div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('suppliers.update', $supplier) }}" class="modal-content" aria-label="Edit supplier">
                @csrf @method('PUT') <input type="hidden" name="back" value="{{ route('suppliers.show', $supplier) }}">
                <div class="modal-header"><h5 class="modal-title">Edit supplier</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body d-flex flex-column gap-3">
                    @if ($errors->any())<div class="rt-alert rt-alert-error">{{ $errors->first() }}</div>@endif
                    <label class="form-label m-0">Contact person:<input name="contact_person" value="{{ old('contact_person', $supplier->contact_person) }}" class="form-control mt-1"></label>
                    <label class="form-label m-0">Phone number:<input type="tel" name="phone" value="{{ old('phone', $supplier->phone) }}" class="form-control mt-1"></label>
                    <label class="form-label m-0">Email address:<input type="email" name="email" value="{{ old('email', $supplier->email) }}" class="form-control mt-1"></label>
                    <label class="form-label m-0">Messenger / Facebook page:<input name="messenger" value="{{ old('messenger', $supplier->messenger) }}" class="form-control mt-1"></label>
                    <label class="form-label m-0">Location:<input name="location" value="{{ old('location', $supplier->location) }}" class="form-control mt-1"></label>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save changes</button></div>
            </form>
        </div>
    </div>
    @if ($errors->any())<span data-open-modal="editModal" hidden></span>@endif
@endsection
