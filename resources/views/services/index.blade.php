@extends('layouts.app')
@section('title', 'Services & prices')
@section('own-errors', '1')
@section('content')
    @php
        $e = $editing;
        $wOf = fn ($days) => \App\Models\RepairService::warrantyLabel($days);
        $sortLabels = ['az' => 'A-Z', 'za' => 'Z-A', 'new' => 'Newest', 'old' => 'Oldest'];
    @endphp
    <div class="rt-head"><div><h1>Services &amp; prices</h1><p>Manage repair services. Set price and warranty per gadget model.</p></div></div>

    @if ($errors->has('service'))<div class="rt-alert rt-alert-error">{{ $errors->first('service') }}</div>@endif

    <div class="row g-3 align-items-start">
        <div class="col-xl-8 d-flex flex-column gap-3">
            <section class="rt-card" id="services">
                <div class="rt-card-pad pb-2"><h2 class="rt-card-title">Manage services</h2><div class="small text-muted">{{ $totalServices }} {{ $totalServices === 1 ? 'service' : 'services' }} in the catalog</div></div>
                @if ($renaming)
                    <form method="POST" action="{{ route('services.catalog.update', $renaming) }}" class="d-flex flex-column gap-2 m-3 p-3 rounded-3" style="background:#EFF6FF">
                        @csrf @method('PUT')
                        <label class="form-label m-0">New name for this service:<input name="service_name" value="{{ old('service_name', $renaming->service_name) }}" class="form-control mt-1" required></label>
                        <div class="d-flex gap-2"><button class="btn btn-primary btn-sm">Save name</button><a href="{{ route('services.index', request()->except('rename')) }}#services" class="btn btn-light btn-sm">Cancel</a></div>
                    </form>
                @endif
                @if ($errors->has('service_name'))<div class="rt-alert rt-alert-error mx-3">{{ $errors->first('service_name') }}</div>@endif
                <form method="GET" class="rt-toolbar justify-content-between" action="{{ route('services.index') }}#services">
                    <input type="hidden" name="sort" value="{{ $sort }}">
                    <x-search name="sq" label="Search services" />
                    <div class="dropdown">
                        <button class="btn btn-light rt-filter-btn" type="button" data-bs-toggle="dropdown" aria-label="Filter and sort services" title="Filter: {{ $sortLabels[$sort] }}"><i class="bi bi-funnel"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><h6 class="dropdown-header">Sort services</h6></li>
                            @foreach ($sortLabels as $k => $label)
                                <li><a class="dropdown-item {{ $sort === $k ? 'active' : '' }}" href="{{ route('services.index', array_merge(request()->except(['sort', 'spage']), $k === 'az' ? [] : ['sort' => $k])) }}#services">{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                </form>
                <div class="rt-table-wrap">
                    <table class="rt-table">
                        <thead><tr><th scope="col">Service</th><th scope="col">Model prices</th><th scope="col" class="num">Actions</th></tr></thead>
                        <tbody>
                        @forelse ($serviceList as $s)
                            <tr>
                                <th scope="row"><b>{{ $s->service_name }}</b>@if ($s->isDiagnosis()) <span class="pill pill-gray">Built-in</span>@endif</th>
                                <td>{{ $s->prices_count }} {{ $s->prices_count === 1 ? 'model price' : 'model prices' }}</td>
                                <td class="num text-nowrap">
                                    <a href="{{ route('services.index', array_merge(request()->except(['rename', 'edit']), ['rename' => $s->id])) }}#services" class="btn btn-light btn-sm">Rename</a>
                                    <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteService" data-action="{{ route('services.catalog.destroy', $s) }}" data-method="DELETE" data-fill="{{ json_encode(['confirmName' => $s->service_name, 'priceCount' => $s->prices_count]) }}">Delete</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="rt-empty"><span class="rt-empty-icon mb-2"><i class="bi bi-tag"></i></span><div>No services match.</div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <x-pager :items="$serviceList" noun="services" />
            </section>

            <section class="rt-card" id="prices">
                <div class="rt-card-pad pb-2"><h2 class="rt-card-title">Model prices</h2><div class="small text-muted">{{ $total }} {{ $total === 1 ? 'price' : 'prices' }} set for gadget models</div></div>
                <form method="GET" class="rt-toolbar justify-content-between" action="{{ route('services.index') }}#prices">
                    <input type="hidden" name="sort" value="{{ $sort }}">
                    <x-search label="Search price list" />
                    <label class="d-flex align-items-center gap-2 fw-semibold small m-0">Service:<select name="svc" class="form-select" data-autosubmit><option value="">All services</option>@foreach ($services as $s)<option value="{{ $s->id }}" @selected(request('svc') == $s->id)>{{ $s->service_name }}</option>@endforeach</select></label>
                    <div class="dropdown">
                        <button class="btn btn-light rt-filter-btn" type="button" data-bs-toggle="dropdown" aria-label="Filter and sort model prices" title="Filter: {{ $sortLabels[$sort] }}"><i class="bi bi-funnel"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><h6 class="dropdown-header">Sort prices</h6></li>
                            @foreach ($sortLabels as $k => $label)
                                <li><a class="dropdown-item {{ $sort === $k ? 'active' : '' }}" href="{{ route('services.index', array_merge(request()->except(['sort', 'ppage']), $k === 'az' ? [] : ['sort' => $k])) }}#prices">{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                </form>
                <div class="rt-table-wrap">
                    <table class="rt-table">
                        <thead><tr><th scope="col">Service</th><th scope="col">Gadget model</th><th scope="col" class="num">Price</th><th scope="col">Warranty</th><th scope="col" class="num">Actions</th></tr></thead>
                        <tbody>
                        @forelse ($prices as $r)
                            <tr style="{{ $e && $e->id === $r->id ? 'background:#EFF6FF' : '' }}">
                                <th scope="row">{{ $r->service->service_name }}</th>
                                <td>{{ $r->brand }} {{ $r->model }}</td>
                                <td class="num fw-semibold">{{ peso($r->price) }}</td>
                                <td>{{ $wOf($r->warranty_days) }}</td>
                                <td class="num text-nowrap">
                                    <a href="{{ route('services.index', array_merge(request()->query(), ['edit' => $r->id])) }}#prices" class="btn btn-light btn-sm">Edit</a>
                                    <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deletePrice" data-action="{{ route('services.destroy', $r) }}" data-method="DELETE" data-fill="{{ json_encode(['confirmName' => $r->service->service_name.' for '.$r->brand.' '.$r->model]) }}">Delete</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="rt-empty"><span class="rt-empty-icon mb-2"><i class="bi bi-tag"></i></span><div>No prices match. Add one with the form.</div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <x-pager :items="$prices" noun="model prices" />
            </section>
        </div>

        <div class="col-xl-4">
            <div class="d-flex flex-column gap-3" style="position:sticky;top:84px">
                <form method="POST" action="{{ route('services.catalog.store') }}" class="rt-card rt-card-pad d-flex flex-column gap-3">
                    @csrf
                    <h2 class="rt-card-title">Add a service</h2>
                    <p class="small text-muted m-0">New services appear in the service list and in the repair form.</p>
                    <label class="form-label m-0">Service name:<input name="service_name" value="{{ old('service_name') }}" class="form-control mt-1" placeholder="e.g. Software reset" required></label>
                    <button class="btn btn-primary">Add service</button>
                </form>
                <form method="POST" action="{{ $e ? route('services.update', $e) : route('services.store') }}" class="rt-card rt-card-pad d-flex flex-column gap-3">
                    @csrf @if ($e) @method('PUT') @endif
                    <h2 class="rt-card-title">{{ $e ? 'Edit price' : 'Add a model price' }}</h2>
                    @if ($errors->hasAny(['repair_service_id', 'brand', 'model', 'price', 'warranty']))<div class="rt-alert rt-alert-error">{{ $errors->first() }}</div>@endif
                    <label class="form-label m-0">Service:<select name="repair_service_id" class="form-select mt-1"><option value="">Choose a service</option>@foreach ($services as $s)<option value="{{ $s->id }}" @selected(old('repair_service_id', $e?->repair_service_id) == $s->id)>{{ $s->service_name }}</option>@endforeach</select></label>
                    <label class="form-label m-0">Brand:<input name="brand" value="{{ old('brand', $e?->brand) }}" class="form-control mt-1" placeholder="e.g. Apple"></label>
                    <label class="form-label m-0">Model:<input name="model" value="{{ old('model', $e?->model) }}" class="form-control mt-1" placeholder="e.g. iPhone 15"></label>
                    <div class="row g-2">
                        <label class="form-label m-0 col-6">Price (₱):<input name="price" inputmode="numeric" value="{{ old('price', $e ? (float) $e->price : '') }}" class="form-control mt-1" placeholder="0.00"></label>
                        <label class="form-label m-0 col-6">Warranty:<select name="warranty" class="form-select mt-1"><option value="">Choose</option>@foreach (array_keys(\App\Models\RepairService::WARRANTIES) as $w)<option @selected(old('warranty', $e ? $wOf($e->warranty_days) : '') === $w)>{{ $w }}</option>@endforeach</select></label>
                    </div>
                    <button class="btn btn-primary">{{ $e ? 'Save changes' : 'Add price' }}</button>
                    @if ($e)<a href="{{ route('services.index', request()->except('edit')) }}#prices" class="btn btn-light">Cancel editing</a>@endif
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="deleteService" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><form method="POST" class="modal-content" aria-label="Delete service">@csrf <input type="hidden" name="_method" value="DELETE">
            <div class="modal-body p-4"><h5 class="modal-title">Delete this service?</h5><p class="text-muted m-0 mt-2"><span data-k="confirmName"></span> will be removed from the service list. Its <span data-k="priceCount"></span> model price(s) will also be deleted. A service used by past repairs cannot be deleted.</p></div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Delete service</button></div>
        </form></div>
    </div>
    <div class="modal fade" id="deletePrice" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><form method="POST" class="modal-content" aria-label="Delete price">@csrf <input type="hidden" name="_method" value="DELETE">
            <div class="modal-body p-4"><h5 class="modal-title">Delete this price?</h5><p class="text-muted m-0 mt-2"><span data-k="confirmName"></span> will no longer fill in automatically. Past repairs keep the price they were charged.</p></div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Delete price</button></div>
        </form></div>
    </div>
@endsection
