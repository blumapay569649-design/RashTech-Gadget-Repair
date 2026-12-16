@extends('layouts.app')
@section('title', 'Inventory')
@section('own-errors', '1')
@section('content')
    @php
        $isOwner = auth()->user()->isOwner();
        $partFill = fn ($p) => $p->only(['part_name', 'category', 'compatible_brand', 'compatible_model', 'supplier_id', 'selling_price', 'low_stock_level', 'branch_id']) + ['ref' => $p->ref_code, 'editQty' => $p->stock_quantity];
        $moveOpen = $errors->hasAny(['quantity', 'supplier_id', 'repair_record_id', 'spare_part_id']) && (old('direction') !== null || ! $errors->hasAny(['part_name', 'category', 'compatible_brand', 'compatible_model', 'selling_price', 'stock_quantity', 'low_stock_level', 'branch_id']));
        $formOpen = $errors->has('form') || ($errors->hasAny(['part_name', 'category', 'category_other', 'supplier_id', 'compatible_brand', 'compatible_model', 'selling_price', 'stock_quantity', 'low_stock_level', 'branch_id']) && ! $moveOpen);
    @endphp
    <div class="rt-head">
        <div><h1>Inventory</h1><p>Spare parts, which gadgets they fit, and every part received or used.</p></div>
        <div class="d-flex gap-2">
            <button class="btn btn-light" data-bs-toggle="offcanvas" data-bs-target="#movePanel" data-fill='{"direction":"in","quantity":1}'><i class="bi bi-arrow-down-up"></i>Stock in / out</button>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#partModal" data-fill='{"low_stock_level":2,"stock_quantity":1,"ref":"Made automatically"}' data-action="{{ route('inventory.store') }}" data-method="POST" data-title="Add part"><i class="bi bi-plus-lg"></i>Add part</button>
        </div>
    </div>
    @if ($errors->any() && ! $formOpen && ! $moveOpen)<div class="rt-alert rt-alert-error">{{ $errors->first() }}</div>@endif

    <div class="rt-kpis rt-kpis-compact">
        <div class="rt-card rt-kpi"><span class="rt-kpi-icon"><i class="bi bi-boxes"></i></span><h2>Part types</h2><div class="rt-kpi-value">{{ $kpi['types'] }}</div><span class="text-muted small">Different spare parts registered</span></div>
        <div class="rt-card rt-kpi"><span class="rt-kpi-icon"><i class="bi bi-box-seam"></i></span><h2>Total parts</h2><div class="rt-kpi-value">{{ $kpi['units'] }}</div><span class="text-muted small">Units on hand, all parts</span></div>
        <div class="rt-card rt-kpi warn"><span class="rt-kpi-icon"><i class="bi bi-exclamation-triangle"></i></span><h2>Low stock</h2><div class="rt-kpi-value">{{ $kpi['low'] }}</div><span class="small">At or below their alert level</span></div>
        <div class="rt-card rt-kpi danger"><span class="rt-kpi-icon"><i class="bi bi-x-octagon"></i></span><h2>Out of stock</h2><div class="rt-kpi-value">{{ $kpi['out'] }}</div><span class="small">Can't be used in repairs</span></div>
    </div>

    @if ($alerts->count())
        <section class="rt-card" style="border-color:#FCD34D;border-left:6px solid #F59E0B" aria-labelledby="restockTitle">
            <div class="rt-card-pad pb-2 d-flex justify-content-between flex-wrap gap-2">
                <div><h2 class="rt-card-title" id="restockTitle">{{ $alerts->count() }} {{ $alerts->count() === 1 ? 'part needs' : 'parts need' }} restocking</h2><div class="small text-muted">Out of stock first. Suggested order brings each part back to twice its alert level.</div></div>
                <a href="{{ route('inventory.index', ['level' => 'need']) }}" class="btn btn-light btn-sm" style="border-color:#FCD34D;color:#78350F">Show only these in the table</a>
            </div>
            <div class="rt-table-wrap"><table class="rt-table">
                <thead><tr><th scope="col">Part</th><th scope="col">Left / alert at</th><th scope="col">Order from</th><th scope="col">Suggested order</th><th scope="col" class="num">Action</th></tr></thead>
                <tbody>@foreach ($alerts as $al)<tr>
                    <th scope="row"><span class="pill {{ $al->status_pill }} me-2">{{ $al->status_label }}</span>{{ $al->part_name }} <span class="fw-normal text-muted">· {{ $al->ref_code }}</span></th>
                    <td>{{ $al->stock_quantity }} / {{ $al->low_stock_level }}</td><td>{{ $al->supplier?->supplier_name ?? '-' }}</td><td>{{ $al->suggested_order }} pcs</td>
                    <td class="num"><button class="btn btn-primary btn-sm rt-blue-hover" data-bs-toggle="offcanvas" data-bs-target="#movePanel" data-fill="{{ json_encode(['direction' => 'in', 'spare_part_id' => $al->id, 'quantity' => $al->suggested_order, 'supplier_id' => $al->supplier_id]) }}">Restock</button></td>
                </tr>@endforeach</tbody>
            </table></div>
        </section>
    @endif

    <section class="rt-card">
        <div class="d-flex flex-wrap align-items-center gap-3 p-3 border-bottom">
            <div class="rt-tabs-box" aria-label="Inventory view">
                <a href="{{ route('inventory.index') }}" class="rt-tab {{ $tab === 'parts' ? 'on' : '' }}" aria-selected="{{ $tab === 'parts' ? 'true' : 'false' }}">Parts <span class="rt-count">{{ $partsCount }}</span></a>
                <a href="{{ route('inventory.index', ['tab' => 'moves']) }}" class="rt-tab {{ $tab === 'moves' ? 'on' : '' }}" aria-selected="{{ $tab === 'moves' ? 'true' : 'false' }}">Stock Activity <span class="rt-count">{{ $movesCount }}</span></a>
            </div>
            <form method="GET" class="d-flex flex-wrap align-items-center gap-3 ms-auto">
                @if ($tab === 'moves')<input type="hidden" name="tab" value="moves">@endif
                <x-search label="Search inventory" />
                @if ($tab === 'parts')
                    <label class="d-flex align-items-center gap-2 fw-semibold small m-0">Category:<select name="cat" class="form-select" data-autosubmit><option value="">All categories</option>@foreach ($categories as $c)<option @selected(request('cat') === $c)>{{ $c }}</option>@endforeach</select></label>
                    <label class="d-flex align-items-center gap-2 fw-semibold small m-0">Stock level:<select name="level" class="form-select" data-autosubmit>@foreach (['all' => 'All levels', 'need' => 'Needs restock', 'ok' => 'In stock', 'low' => 'Low stock', 'out' => 'Out of stock'] as $k => $v)<option value="{{ $k }}" @selected(request('level', 'all') === $k)>{{ $v }}</option>@endforeach</select></label>
                @else
                    <label class="d-flex align-items-center gap-2 fw-semibold small m-0">Type:<select name="kind" class="form-select" data-autosubmit><option value="all">All activity</option><option value="in" @selected(request('kind') === 'in')>Stock in (received)</option><option value="out" @selected(request('kind') === 'out')>Stock out (used)</option></select></label>
                @endif
            </form>
        </div>
        <div class="rt-table-wrap">
            @if ($tab === 'parts')
                <table class="rt-table">
                    <thead><tr><th scope="col">Ref. code</th><th scope="col">Part</th><th scope="col">Compatible gadget</th><th scope="col">Supplier</th><th scope="col" class="num">Price</th><th scope="col" class="num">Quantity</th><th scope="col">Status</th><th scope="col" class="num">Action</th></tr></thead>
                    <tbody>
                    @foreach ($parts as $pt)
                        <tr class="stock-row {{ $pt->stock_state }}">
                            <td>{{ $pt->ref_code }}</td>
                            <th scope="row">{{ $pt->part_name }}<div class="sub">{{ $pt->category }}</div></th>
                            <td>{{ $pt->compatible }}</td>
                            <td>{{ $pt->supplier?->supplier_name ?? '-' }}</td>
                            <td class="num">{{ peso($pt->selling_price) }}</td>
                            <td class="num fw-semibold">{{ $pt->stock_quantity }}</td>
                            <td><span class="pill {{ $pt->status_pill }}">{{ $pt->status_label }}</span></td>
                            <td class="num">
                                <div class="dropdown">
                                    <button class="btn-icon" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-label="Actions for {{ $pt->part_name }}" aria-haspopup="menu"><i class="bi bi-three-dots-vertical"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end" aria-label="Part actions">
                                        <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#viewPart{{ $pt->id }}"><i class="bi bi-eye me-2"></i>View</button></li>
                                        <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#partModal" data-title="Edit part" data-action="{{ route('inventory.update', $pt) }}" data-method="PUT" data-fill="{{ json_encode($partFill($pt)) }}"><i class="bi bi-pencil me-2"></i>Edit</button></li>
                                        @if ($isOwner)<li><button class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#deletePart" data-action="{{ route('inventory.destroy', $pt) }}" data-method="DELETE" data-fill="{{ json_encode(['delName' => $pt->part_name]) }}"><i class="bi bi-trash me-2"></i>Delete</button></li>@endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                @php $list = $parts; @endphp
            @else
                <table class="rt-table">
                    <thead><tr><th scope="col">Date</th><th scope="col">Ref. code</th><th scope="col">Part</th><th scope="col">Type</th><th scope="col" class="num">Qty</th><th scope="col">Supplier or repair</th><th scope="col">Recorded by</th></tr></thead>
                    <tbody>
                    @foreach ($moves as $m)
                        <tr>
                            <th scope="row">{{ $m->movement_date->format('M j, Y') }}</th>
                            <td>{{ $m->part->ref_code }}</td><td>{{ $m->part->part_name }}</td>
                            <td><span class="pill {{ $m->quantity > 0 ? 'pill-blue' : 'pill-black' }}">{{ $m->quantity > 0 ? 'Stock in' : 'Stock out' }}</span></td>
                            <td class="num fw-semibold">{{ $m->quantity > 0 ? '+'.$m->quantity : '−'.abs($m->quantity) }}</td>
                            <td>@if ($m->repair)<a href="{{ route('repairs.show', $m->repair) }}" class="text-decoration-none">{{ $m->repair->repair_no }} · {{ $m->repair->customer->full_name }}</a>@else{{ $m->supplier?->supplier_name ?? ($m->notes ?: '-') }}@endif</td>
                            <td>{{ $m->user?->full_name ?? '-' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                @php $list = $moves; @endphp
            @endif
        </div>
        @if ($list->isEmpty())<div class="rt-empty d-flex flex-column align-items-center gap-2"><span class="rt-empty-icon mb-2"><i class="bi bi-box-seam"></i></span><div>Nothing matches these filters <a href="{{ route('inventory.index', $tab === 'moves' ? ['tab' => 'moves'] : []) }}" class="btn btn-light btn-sm ms-2">Clear filters</a></div></div>@endif
        <x-pager :items="$list" :noun="$tab === 'parts' ? 'parts' : 'records'" />
    </section>

    {{-- View part (one per row on this page) --}}
    @if ($tab === 'parts')
        @foreach ($parts as $pt)
            <div class="modal fade" id="viewPart{{ $pt->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered"><div class="modal-content" aria-label="Part details">
                    <div class="modal-header"><div><div class="small text-muted">{{ $pt->ref_code }}</div><h5 class="modal-title">{{ $pt->part_name }}</h5></div><span class="pill {{ $pt->status_pill }} ms-auto me-2">{{ $pt->status_label }}</span><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                    <div class="modal-body">
                        <dl class="rt-dl" style="grid-template-columns:1fr 1fr">
                            <div><dt>Category</dt><dd>{{ $pt->category }}</dd></div><div><dt>Compatible gadget</dt><dd>{{ $pt->compatible }}</dd></div>
                            <div><dt>Supplier</dt><dd>{{ $pt->supplier?->supplier_name ?? '-' }}</dd></div><div><dt>Selling price</dt><dd>{{ peso($pt->selling_price) }}</dd></div>
                            <div><dt>Quantity</dt><dd>{{ $pt->stock_quantity }}</dd></div><div><dt>Alert when at</dt><dd>{{ $pt->low_stock_level }}</dd></div>
                        </dl>
                        <h3 class="fs-6 fw-bold mt-3">Recent activity</h3>
                        @forelse ($recent[$pt->id] ?? [] as $vm)
                            <div class="d-flex justify-content-between py-1 border-bottom small"><span><b>{{ $vm->quantity > 0 ? '+'.$vm->quantity : '−'.abs($vm->quantity) }}</b> · {{ $vm->repair?->repair_no ?? $vm->supplier?->supplier_name ?? $vm->notes }}</span><span class="text-muted">{{ $vm->movement_date->format('M j, Y') }}</span></div>
                        @empty
                            <p class="text-muted small m-0">No stock activity yet.</p>
                        @endforelse
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#partModal" data-title="Edit part" data-action="{{ route('inventory.update', $pt) }}" data-method="PUT" data-fill="{{ json_encode($partFill($pt)) }}">Edit part</button></div>
                </div></div>
            </div>
        @endforeach
    @endif

    {{-- Stock in / out (right-side panel) --}}
    <div class="offcanvas offcanvas-end rt-stock-panel" tabindex="-1" id="movePanel" aria-labelledby="moveTitle">
        <form method="POST" action="{{ route('inventory.move') }}" class="d-flex flex-column h-100" aria-label="Record stock in or out" id="moveForm">
            @csrf
            <div class="offcanvas-body d-flex flex-column gap-3">
                <h2 class="rt-panel-title" id="moveTitle">Stock in / out</h2>
                <input type="hidden" name="direction" id="mvDir" value="{{ old('direction', 'in') }}">
                <div class="rt-stock-seg" role="group" aria-label="Movement type"><button type="button" data-dir="in">Stock in (+)</button><button type="button" data-dir="out">Stock out (−)</button></div>
                <label class="form-label m-0">Part:<select name="spare_part_id" id="mvPart" class="form-select mt-1">@foreach ($allParts as $p)<option value="{{ $p->id }}" data-qty="{{ $p->stock_quantity }}" data-low="{{ $p->low_stock_level }}" data-fits="{{ $p->compatible }}" @selected(old('spare_part_id') == $p->id)>{{ $p->ref_code }} · {{ $p->part_name }}</option>@endforeach</select></label>
                <div class="rt-info-box" id="mvInfo"></div>
                <label class="form-label m-0">Quantity:
                    <div class="rt-qty-row"><button type="button" class="btn btn-light" id="mvDec" aria-label="Decrease quantity">−</button><input name="quantity" id="mvQty" value="{{ old('quantity', 1) }}" class="form-control" aria-label="Quantity" inputmode="numeric"><button type="button" class="btn btn-light" id="mvInc" aria-label="Increase quantity">+</button></div>
                </label>
                <label class="form-label m-0" id="mvSupBox">Received from supplier:<select name="supplier_id" class="form-select mt-1">@foreach ($suppliers as $sp)<option value="{{ $sp->id }}" @selected(old('supplier_id') == $sp->id)>{{ $sp->supplier_name }}</option>@endforeach</select></label>
                <div id="mvRepBox">
                    <label class="form-label m-0 w-100">Used in repair:<select name="repair_record_id" class="form-select mt-1">@foreach ($openRepairs as $r)<option value="{{ $r->id }}" @selected(old('repair_record_id') == $r->id)>{{ $r->repair_no }} · {{ $r->customer->full_name }}</option>@endforeach</select></label>
                    <p class="small text-muted m-0 mt-2">Tip: logging the part on the repair's own page also adds its price to the customer's bill.</p>
                </div>
                <div class="rt-info-box rt-info-blue">Quantity after saving: <b id="mvAfter"></b></div>
                @if ($moveOpen && ! $errors->has('quantity'))<div class="rt-alert rt-alert-error">{{ $errors->first() }}</div>@endif
            </div>
            <div class="rt-panel-foot"><button type="button" class="btn btn-light" data-bs-dismiss="offcanvas">Cancel</button><button class="btn btn-primary" id="mvSave">Save</button></div>
        </form>
    </div>

    {{-- Add / edit part --}}
    <div class="modal fade" id="partModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form method="POST" action="{{ old('_action', route('inventory.store')) }}" class="modal-content" id="partForm">
                @csrf <input type="hidden" name="_method" value="{{ old('_method', 'POST') }}"><input type="hidden" name="_action" value="{{ old('_action', route('inventory.store')) }}" id="partAction">
                <div class="modal-header"><div><h5 class="modal-title">{{ old('_method') === 'PUT' ? 'Edit part' : 'Add part' }}</h5><div class="small text-muted">Ref. code <span data-k="ref">Made automatically</span></div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body row g-3">
                    @if ($errors->has('form'))<div class="col-12"><div class="rt-alert rt-alert-error">{{ $errors->first('form') }}</div></div>@endif
                    <div class="col-md-6"><label class="form-label">Part name:</label><input name="part_name" value="{{ old('part_name') }}" class="form-control" placeholder="e.g. Galaxy Tab S8 charging port"></div>
                    <div class="col-md-3"><label class="form-label">Category:</label><select name="category" id="catSelect" class="form-select">@foreach ($categories as $c)<option @selected(old('category') === $c)>{{ $c }}</option>@endforeach<option value="Others">Others</option></select></div>
                    <div class="col-md-3"><label class="form-label">Supplier:</label><select name="supplier_id" class="form-select"><option value="">Choose a supplier</option>@foreach ($suppliers as $sp)<option value="{{ $sp->id }}" @selected(old('supplier_id') == $sp->id)>{{ $sp->supplier_name }}</option>@endforeach</select></div>
                    <div class="col-md-6" id="catOtherBox" hidden><label class="form-label">Other category:</label><input name="category_other" value="{{ old('category_other') }}" class="form-control" placeholder="e.g. Speaker, Back glass, Fan"></div>
                    <fieldset class="col-12 border rounded-3 p-3 m-0"><legend class="fs-6 fw-semibold float-none w-auto px-1 mb-0">Compatible gadget (optional)</legend>
                        <div class="row g-3"><div class="col-md-6"><label class="form-label">Brand:</label><input name="compatible_brand" value="{{ old('compatible_brand') }}" class="form-control" placeholder="e.g. Samsung"></div>
                            <div class="col-md-6"><label class="form-label">Model:</label><input name="compatible_model" value="{{ old('compatible_model') }}" class="form-control" placeholder="e.g. Galaxy Tab S8"></div></div>
                        <div class="small text-muted mt-2">Leave blank for parts that fit many gadgets, like adhesive or a USB-C port.</div></fieldset>
                    <div class="col-md-4"><label class="form-label">Selling price (₱):</label><input type="number" min="1" name="selling_price" value="{{ old('selling_price') }}" class="form-control"></div>
                    <div class="col-md-4" id="qtyNew"><label class="form-label">Starting quantity:</label><input type="number" min="1" name="stock_quantity" value="{{ old('stock_quantity', 1) }}" class="form-control"><div class="small text-muted">1 or more</div></div>
                    <div class="col-md-4" id="qtyEdit" hidden><label class="form-label">Quantity:</label><div class="fs-5 fw-bold" data-k="editQty"></div><div class="small text-muted">Change it with Stock in / out</div></div>
                    <div class="col-md-4"><label class="form-label">Alert when at:</label><input type="number" min="0" name="low_stock_level" value="{{ old('low_stock_level', 2) }}" class="form-control"><div class="small text-muted">Shows "Low stock"</div></div>
                    @if ($needBranch)<div class="col-md-6"><label class="form-label">Branch:</label><select name="branch_id" class="form-select">@foreach ($branches as $b)<option value="{{ $b->id }}" @selected(old('branch_id') == $b->id)>{{ $b->name }}</option>@endforeach</select></div>@endif
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" id="partSave">{{ old('_method') === 'PUT' ? 'Save changes' : 'Add part' }}</button></div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="deletePart" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><form method="POST" class="modal-content">@csrf <input type="hidden" name="_method" value="DELETE">
            <div class="modal-body p-4"><h5 class="modal-title">Delete <span data-k="delName"></span>?</h5><p class="text-muted m-0 mt-2">It will be removed permanently from Inventory, from the parts list in Repair Details and from the dashboard's restock list.</p></div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Yes, delete it</button></div>
        </form></div>
    </div>
    @if ($formOpen)<span data-open-modal="partModal" hidden></span>@elseif ($moveOpen)<span data-open-modal="movePanel" hidden></span>@endif
@endsection
@push('scripts')
<script>
{
    const $ = id => document.getElementById(id);
    // Add / edit form: "Others" category box, new vs edit quantity, form action kept after a validation error
    const cat = $('catSelect'), form = $('partForm');
    const syncCat = () => { $('catOtherBox').hidden = cat.value !== 'Others'; };
    cat.addEventListener('change', syncCat);
    form.addEventListener('rt-filled', () => {
        const editing = form.querySelector('[name=_method]').value === 'PUT';
        $('partAction').value = form.action;
        $('qtyNew').hidden = editing; $('qtyEdit').hidden = !editing;
        $('partSave').textContent = editing ? 'Save changes' : 'Add part';
        if (!cat.value) cat.selectedIndex = 0;
        syncCat();
    });
    $('qtyNew').hidden = {{ old('_method') === 'PUT' ? 'true' : 'false' }}; $('qtyEdit').hidden = !$('qtyNew').hidden; syncCat();

    // Stock in / out panel
    const dir = $('mvDir'), part = $('mvPart'), qty = $('mvQty');
    const syncMove = () => {
        const isIn = dir.value === 'in', o = part.options[part.selectedIndex];
        document.querySelectorAll('[data-dir]').forEach(b => { const on = b.dataset.dir === dir.value; b.classList.toggle('on', on); b.setAttribute('aria-checked', on); });
        $('mvSupBox').hidden = !isIn; $('mvRepBox').hidden = isIn;
        const now = Number(o?.dataset.qty || 0), n = Math.max(1, parseInt(qty.value, 10) || 1);
        $('mvInfo').textContent = o ? 'Quantity now: ' + now + ' · alert at ' + o.dataset.low + ' · fits ' + o.dataset.fits : '';
        const after = isIn ? now + n : now - n;
        $('mvAfter').textContent = after; $('mvSave').disabled = after < 0;
        const qtyHost = qty.closest('.rt-qty-row');
        const oldFb = qtyHost && qtyHost.nextElementSibling && qtyHost.nextElementSibling.classList.contains('invalid-feedback') ? qtyHost.nextElementSibling : null;
        if (after < 0) {
            if (!oldFb && window.rtFieldError) rtFieldError(qty, "You can't take out more than the quantity on hand.", true);
        } else {
            if (oldFb) oldFb.remove();
            qty.classList.remove('is-invalid');
        }
    };
    document.querySelectorAll('[data-dir]').forEach(b => b.addEventListener('click', () => { dir.value = b.dataset.dir; syncMove(); }));
    $('mvDec').onclick = () => { qty.value = Math.max(1, (parseInt(qty.value, 10) || 1) - 1); syncMove(); };
    $('mvInc').onclick = () => { qty.value = (parseInt(qty.value, 10) || 0) + 1; syncMove(); };
    [part, qty].forEach(el => el.addEventListener('input', syncMove)); part.addEventListener('change', syncMove);
    $('moveForm').addEventListener('rt-filled', syncMove);
    syncMove();
}
</script>
@endpush
