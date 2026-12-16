@extends('layouts.app')
@section('own-errors', '1')
@section('title', 'Warranty claims')
@section('content')
    <div class="rt-head">
        <div><h1>Warranty claims</h1><p>Record supplier RMA details for approved, rejected and pending claims.</p></div>
        <a href="{{ route('dashboard') }}" class="btn btn-light">Back to dashboard</a>
    </div>
    @if ($claims->isEmpty())
        <x-empty>No warranty claims yet.</x-empty>
    @else
        <div class="d-flex flex-column gap-3">
            @foreach ($claims as $c)
                <div class="rt-card rt-card-pad">
                    <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
                        <div>
                            <b>{{ $c->claim_no }}</b> · {{ $c->repair?->repair_no }}
                            <div class="small text-muted">{{ $c->customer?->full_name }} · {{ $c->repair?->gadget_summary }}</div>
                        </div>
                        <span class="pill {{ ['pending' => 'pill-amber', 'approved' => 'pill-blue', 'rejected' => 'pill-red'][$c->status] ?? 'pill-gray' }}">{{ $c->status_label }}</span>
                    </div>
                    @if ($c->issue)
                        <div class="small mb-2">{{ $c->issue }}</div>
                    @endif
                    @if ($c->photo_path)
                        <div class="small mb-2"><a href="{{ asset('storage/'.$c->photo_path) }}" target="_blank"><i class="bi bi-image"></i> photo</a></div>
                    @endif
                    <form method="POST" action="{{ route('requests.claims.rma', $c) }}" class="d-flex flex-wrap gap-2 align-items-center">
                        @csrf
                        <input type="text" name="rma_no" value="{{ $c->rma_no }}" class="form-control form-control-sm" style="max-width:160px" placeholder="RMA no.">
                        <select name="supplier_id" class="form-select form-select-sm" style="max-width:200px">
                            <option value="">Supplier</option>
                            @foreach ($suppliers as $s)
                                <option value="{{ $s->id }}" @selected($c->supplier_id == $s->id)>{{ $s->supplier_name }}</option>
                            @endforeach
                        </select>
                        <select name="rma_status" class="form-select form-select-sm" style="max-width:140px">
                            @foreach (['none' => 'No RMA', 'requested' => 'Requested', 'shipped' => 'Shipped', 'received' => 'Received', 'closed' => 'Closed'] as $k => $v)
                                <option value="{{ $k }}" @selected($c->rma_status === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-light btn-sm" type="submit">Save RMA</button>
                    </form>
                    @if ($c->rma_status && $c->rma_status !== 'none')
                        <div class="small text-muted mt-1">Current: {{ $c->rma_no ?: '—' }} · {{ $c->supplier?->supplier_name ?: 'no supplier' }} · {{ ucfirst($c->rma_status) }}</div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
@endsection