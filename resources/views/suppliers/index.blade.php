@extends('layouts.app')
@section('title', 'Suppliers')
@section('own-errors', '1')
@section('content')
    @php
        $locs = \App\Models\Supplier::LOCATIONS;
        $fLoc = old('location', 'Davao City');
    @endphp
    <div class="rt-head">
        <div><h1>Suppliers</h1><p>Where spare parts come from and whom to call when ordering.</p></div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#supplierModal" data-fill='{"location":"Davao City","status":"active"}' data-action="{{ route('suppliers.store') }}" data-method="POST" data-title="Add supplier"><i class="bi bi-truck"></i>Add supplier</button>
    </div>

    <section class="rt-card">
        <div class="d-flex flex-wrap align-items-center gap-3 p-3 border-bottom">
            <div class="rt-tabs-box" aria-label="Supplier list">
                <a href="{{ route('suppliers.index') }}" class="rt-tab {{ $inactive ? '' : 'on' }}" aria-selected="{{ $inactive ? 'false' : 'true' }}">Active <span class="rt-count">{{ $counts['list'] }}</span></a>
                <a href="{{ route('suppliers.index', ['tab' => 'inactive']) }}" class="rt-tab {{ $inactive ? 'on' : '' }}" aria-selected="{{ $inactive ? 'true' : 'false' }}">Inactive <span class="rt-count">{{ $counts['inactive'] }}</span></a>
            </div>
            <form method="GET" class="d-flex flex-wrap align-items-center gap-3 ms-auto">
                @if ($inactive)<input type="hidden" name="tab" value="inactive">@endif
                <x-search label="Search suppliers" />
                <label class="d-flex align-items-center gap-2 fw-semibold small m-0">Location:<select name="loc" class="form-select" data-autosubmit><option value="all">All locations</option>@foreach ($locations as $l)<option @selected(request('loc') === $l)>{{ $l }}</option>@endforeach</select></label>
            </form>
        </div>
        <div class="rt-table-wrap">
            <table class="rt-table">
                <thead><tr><th scope="col">Supplier</th><th scope="col">Contact person</th><th scope="col">Email · Messenger</th><th scope="col">Status</th><th scope="col">Parts in Inventory</th><th scope="col" class="num">Action</th></tr></thead>
                <tbody>
                @foreach ($suppliers as $s)
                    @php
                        $need = $s->parts->filter(fn ($p) => $p->stock_state !== 'ok')->count();
                        $isActive = $s->status === 'active' && ! $s->archived_at;
                        [$cLast, $cFirst] = array_pad(array_map('trim', explode(',', (string) $s->contact_person, 2)), 2, '');
                        $sLoc = in_array($s->location, $locs, true) ? $s->location : 'Others';
                        $fill = ['supplier_name' => $s->supplier_name, 'contact_last_name' => $cLast, 'contact_first_name' => $cFirst, 'phone' => $s->phone, 'email' => $s->email, 'messenger' => $s->messenger, 'location' => $sLoc, 'location_other' => $sLoc === 'Others' ? $s->location : '', 'status' => $isActive ? 'active' : 'inactive'];
                    @endphp
                    <tr>
                        <th scope="row"><a href="{{ route('suppliers.show', $s) }}" class="fw-semibold text-decoration-none">{{ $s->supplier_name }}</a><div class="sub">{{ $s->location }}</div></th>
                        <td>{{ $s->contact_person }}<div class="sub">{{ $s->phone }}</div></td>
                        <td>{{ $s->email ?: '—' }}<div class="sub">{{ $s->messenger ?: '—' }}</div></td>
                        <td><span class="pill {{ $isActive ? 'pill-blue' : 'pill-gray' }}">{{ $isActive ? 'Active' : 'Inactive' }}</span></td>
                        <td>{{ $s->parts->count() ? $s->parts->count().($s->parts->count() === 1 ? ' part · ' : ' parts · ').$s->parts->sum('stock_quantity').' units' : 'No parts yet' }}<div class="sub" style="{{ $need ? 'color:#B45309' : '' }}">{{ $need ? $need.' need restocking' : ($s->parts->count() ? 'All in stock' : '—') }}</div></td>
                        <td class="num">
                            <div class="dropdown">
                                <button class="btn-icon" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-label="Actions for {{ $s->supplier_name }}" aria-haspopup="menu"><i class="bi bi-three-dots-vertical"></i></button>
                                <ul class="dropdown-menu dropdown-menu-end" aria-label="Supplier actions">
                                    <li><a class="dropdown-item" href="{{ route('suppliers.show', $s) }}"><i class="bi bi-eye me-2"></i>View details</a></li>
                                    <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#supplierModal" data-title="Edit supplier" data-action="{{ route('suppliers.update', $s) }}" data-method="PUT" data-fill="{{ json_encode($fill) }}"><i class="bi bi-pencil me-2"></i>Edit</button></li>
                                    <li><form method="POST" action="{{ route('suppliers.toggle', $s) }}">@csrf<button class="dropdown-item"><i class="bi bi-toggle-{{ $isActive ? 'on' : 'off' }} me-2"></i>Mark {{ $isActive ? 'inactive' : 'active' }}</button></form></li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($suppliers->isEmpty())
            <div class="rt-empty d-flex flex-column align-items-center gap-2"><span class="rt-empty-icon mb-2"><i class="bi bi-truck"></i></span><div><b class="d-block text-dark">{{ $filtered ? 'No supplier matches these filters' : ($inactive ? 'No inactive suppliers' : 'No suppliers yet') }}</b>{{ $filtered ? 'Try another name or location.' : ($inactive ? 'Suppliers marked inactive show up here and can be made active again.' : 'Use the Add supplier button to add your first one.') }}</div></div>
                @if ($filtered)<div class="mt-2"><a href="{{ route('suppliers.index', $inactive ? ['tab' => 'inactive'] : []) }}" class="btn btn-light btn-sm">Clear filters</a></div>@endif</div>
        @endif
        <x-pager :items="$suppliers" noun="suppliers" />
    </section>

    <div class="modal fade" id="supplierModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form method="POST" action="{{ old('_action', route('suppliers.store')) }}" class="modal-content" id="supplierForm">
                @csrf <input type="hidden" name="_method" value="{{ old('_method', 'POST') }}"><input type="hidden" name="_action" value="{{ old('_action', route('suppliers.store')) }}">
                <div class="modal-header"><h5 class="modal-title">{{ old('_method') === 'PUT' ? 'Edit supplier' : 'Add supplier' }}</h5></div>
                <div class="modal-body row g-3">
                    @if ($errors->any())<div class="col-12"><div class="rt-alert rt-alert-error">{{ $errors->first() }}</div></div>@endif
                    <div class="col-12"><label class="form-label">Supplier name:</label><input name="supplier_name" value="{{ old('supplier_name') }}" class="form-control" placeholder="e.g. DVO Cellparts"></div>
                    <div class="col-md-6"><label class="form-label">Contact last name:</label><input name="contact_last_name" value="{{ old('contact_last_name') }}" class="form-control" placeholder="e.g. Dela Cruz"></div>
                    <div class="col-md-6"><label class="form-label">Contact first name:</label><input name="contact_first_name" value="{{ old('contact_first_name') }}" class="form-control" placeholder="e.g. Juan"></div>
                    <div class="col-md-6"><label class="form-label">Phone number:</label><input type="tel" name="phone" value="{{ old('phone') }}" class="form-control" placeholder="09XXXXXXXXX"></div>
                    <div class="col-md-6"><label class="form-label">Email address:</label><input type="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="orders@supplier.ph"></div>
                    <div class="col-12"><label class="form-label">Messenger / Facebook page (optional):</label><input name="messenger" value="{{ old('messenger') }}" class="form-control" placeholder="e.g. fb.com/dvocellparts"></div>
                    <div class="col-md-6"><label class="form-label">Location:</label><select name="location" id="locSelect" class="form-select">@foreach ($locs as $l)<option @selected($fLoc === $l)>{{ $l }}</option>@endforeach<option value="Others" @selected($fLoc === 'Others')>Others</option></select></div>
                    <div class="col-md-6"><label class="form-label">Status:</label><select name="status" class="form-select"><option value="active" @selected(old('status', 'active') !== 'inactive')>Active</option><option value="inactive" @selected(old('status') === 'inactive')>Inactive</option></select></div>
                    <div class="col-12" id="locOtherBox" @if ($fLoc !== 'Others') hidden @endif><label class="form-label">Other location:</label><input name="location_other" value="{{ old('location_other') }}" class="form-control" placeholder="e.g. Cagayan de Oro"></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" id="supplierSave">{{ old('_method') === 'PUT' ? 'Save changes' : 'Save supplier' }}</button></div>
            </form>
        </div>
    </div>
    @if ($errors->any())<span data-open-modal="supplierModal" hidden></span>@endif
@endsection
@push('scripts')
<script>
{
    const loc = document.getElementById('locSelect');
    const syncLoc = () => { document.getElementById('locOtherBox').hidden = loc.value !== 'Others'; };
    loc.addEventListener('change', syncLoc);
    const form = document.getElementById('supplierForm');
    form.addEventListener('rt-filled', () => { syncLoc(); document.getElementById('supplierSave').textContent = form.querySelector('[name=_method]').value === 'PUT' ? 'Save changes' : 'Save supplier'; });
    syncLoc();
}
</script>
@endpush
