@extends('layouts.app')
@section('title', 'Customers')
@section('own-errors', '1')
@section('content')
    <div class="rt-head">
        <div><h1>Customers</h1><p>Find a customer to see their details and every past repair.</p></div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#customerModal" data-fill="{}" data-action="{{ route('customers.store') }}" data-method="POST" data-title="Add customer"><i class="bi bi-person-plus"></i>Add customer</button>
    </div>

    <div class="row g-3 align-items-start">
        <div class="col-lg-4">
            <section class="rt-card d-flex flex-column">
                <form method="GET" class="p-3 border-bottom d-flex flex-column gap-2">
                    @if ($selected)<input type="hidden" name="c" value="{{ $selected->id }}">@endif
                    <label class="rt-search w-100"><i class="bi bi-search"></i><input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search last name, first name, number or email" aria-label="Search customers"><button type="button" class="rt-clear" aria-label="Clear search"><i class="bi bi-x-lg"></i></button></label>
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span class="text-muted small">{{ $customers->count() }} of {{ $total }} customers</span>
                        @php $sortLabels = ['az' => 'A-Z', 'za' => 'Z-A', 'new' => 'Newest', 'old' => 'Oldest']; @endphp
                        <div class="dropdown">
                            <button class="btn btn-light rt-filter-btn" type="button" data-bs-toggle="dropdown" aria-label="Filter and sort customers" title="Filter: {{ $sortLabels[$sort] }}"><i class="bi bi-funnel"></i></button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><h6 class="dropdown-header">Sort customers</h6></li>
                                @foreach ($sortLabels as $k => $label)
                                    <li><a class="dropdown-item {{ $sort === $k ? 'active' : '' }}" href="{{ route('customers.index', array_merge(request()->except('sort'), $k === 'az' ? [] : ['sort' => $k])) }}">{{ $label }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </form>
                <ul class="list-unstyled m-0 p-2 rt-cust-list" aria-label="Customers">
                    @forelse ($customers as $c)
                        @php $on = $selected && $selected->id === $c->id; @endphp
                        <li><a href="{{ route('customers.index', array_merge(request()->except('c'), ['c' => $c->id])) }}" aria-pressed="{{ $on ? 'true' : 'false' }}" class="d-flex align-items-center gap-2 p-2 rounded-3 text-decoration-none text-dark {{ $on ? 'rt-pick-on' : '' }}">
                            <x-avatar :user="$c->user" :initials="$c->initials" :size="36" />
                            <span class="flex-grow-1 lh-sm"><b>{{ $c->full_name }}</b><div class="small text-muted">{{ $c->contact_number }}</div></span>
                            <span class="small text-muted">{{ $c->repairs_count }} {{ $c->repairs_count === 1 ? 'repair' : 'repairs' }}</span>
                        </a></li>
                    @empty
                        <li class="rt-empty d-flex flex-column align-items-center gap-2"><span class="rt-empty-icon"><i class="bi bi-people"></i></span><div>No customer matches "{{ request('q') }}".</div></li>
                    @endforelse
                </ul>
            </section>
        </div>

        <div class="col-lg-8 d-flex flex-column gap-3">
            @if (! $selected)
                <section class="rt-card rt-card-pad text-center text-muted py-5">
                    <span class="rt-empty-icon"><i class="bi bi-person"></i></span>
                    <h2 class="rt-card-title text-dark mt-3">No customer selected</h2>
                    <p class="m-0">Pick a customer from the list to see their details and repair history.</p>
                </section>
                <section class="rt-card d-flex flex-column flex-grow-1">
                    <div class="rt-card-pad pb-2"><h3 class="rt-card-title" style="font-size:15px">Repair history</h3></div>
                    <div class="rt-table-wrap"><table class="rt-table"><thead><tr><th scope="col">Repair no.</th><th scope="col">Gadget</th><th scope="col">Service</th><th scope="col">Status</th><th scope="col">Date</th><th scope="col" class="num">Amount</th><th scope="col" class="num">Action</th></tr></thead></table></div>
                    <div class="rt-empty flex-grow-1 d-flex flex-column align-items-center justify-content-center"><span class="rt-empty-icon mb-2"><i class="bi bi-clock-history"></i></span><span>Select a customer to see their repair history.</span></div>
                    <div class="rt-foot">No customer selected</div>
                </section>
            @else
                <section class="rt-card d-flex flex-column flex-grow-1">
                    <div class="rt-card-pad d-flex gap-3 align-items-start flex-wrap border-bottom">
                        <x-avatar :user="$selected->user" :initials="$selected->initials" :size="56" />
                        <div class="flex-grow-1">
                            <h2 class="rt-card-title" style="font-size:20px">{{ $selected->full_name }}</h2>
                            <div class="text-muted"><i class="bi bi-telephone"></i> {{ $selected->contact_number }} · <i class="bi bi-envelope"></i> {{ $selected->email }}</div>
                            <div class="small text-muted mt-1">Customer since {{ $selected->created_at->format('M Y') }}</div>
                        </div>
                        <div class="d-flex gap-2 flex-wrap">
                            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#customerModal" data-title="Edit customer details" data-action="{{ route('customers.update', $selected) }}" data-method="PUT"
                                data-fill="{{ json_encode($selected->only(['last_name', 'first_name', 'contact_number', 'email'])) }}">Edit details</button>
                            <a href="{{ route('repairs.create', ['customer' => $selected->id]) }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>New repair for {{ $selected->first_name }}</a>
                            <a href="{{ route('customers.index', request()->except('c')) }}" class="btn-icon d-inline-flex align-items-center justify-content-center" aria-label="Clear selected customer" title="Clear selection"><i class="bi bi-x-lg"></i></a>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center px-3 pt-3"><h3 class="rt-card-title" style="font-size:15px">Repair history <span class="text-muted fw-normal small">{{ $historyCount }} {{ $historyCount === 1 ? 'repair' : 'repairs' }}</span></h3>
                        @if ($historyCount > 5)<a href="{{ route('customers.history', $selected) }}" class="text-decoration-none fw-semibold">View full history <i class="bi bi-arrow-right"></i></a>@endif</div>
                    @include('customers.history-table', ['rows' => $history, 'warrantyCol' => false, 'fill' => true])
                    @if ($history->isEmpty())<div class="rt-empty d-flex flex-column align-items-center gap-2"><span class="rt-empty-icon mb-2"><i class="bi bi-tools"></i></span><div>No repairs yet.</div></div>@endif
                    <x-pager :items="$history" noun="repairs" />
                </section>
            @endif
        </div>
    </div>

    @if ($selected)@include('customers.row-modals', ['customer' => $selected])@endif

    @if ($errors->hasAny(['last_name', 'first_name', 'contact_number', 'email']))<span data-open-modal="customerModal" hidden></span>@endif
    <div class="modal fade" id="customerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('customers.store') }}" class="modal-content">
                @csrf <input type="hidden" name="_method" value="POST">
                <div class="modal-header"><h5 class="modal-title">Add customer</h5></div>
                <div class="modal-body row g-3">
                    <div class="col-6"><label class="form-label">Last name:</label><input name="last_name" class="form-control" placeholder="e.g. Dela Cruz" required></div>
                    <div class="col-6"><label class="form-label">First name:</label><input name="first_name" class="form-control" placeholder="e.g. Juan" required></div>
                    <div class="col-12"><label class="form-label">Contact number:</label><input type="tel" name="contact_number" placeholder="09XXXXXXXXX" class="form-control" required></div>
                    <div class="col-12"><label class="form-label">Email address:</label><input type="email" name="email" placeholder="e.g. juan.delacruz@gmail.com" class="form-control" required></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save customer</button></div>
            </form>
        </div>
    </div>
@endsection
