@extends('layouts.app')
@section('title', 'Technician workload')
@section('content')
    <div class="rt-head">
        <div><h1>Technician workload</h1><p>Active repairs per technician. Balance work by reassigning from the repair detail page.</p></div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('repairs.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back to repairs</a>
        </div>
    </div>

    @if ($branches->count())
        <div class="d-flex gap-2 flex-wrap mb-3">
            <a href="{{ route('repairs.workload') }}" class="btn btn-sm {{ ! $branchId ? 'btn-primary' : 'btn-light' }}">All branches</a>
            @foreach ($branches as $b)
                <a href="{{ route('repairs.workload', ['branch' => $b->id]) }}" class="btn btn-sm {{ $branchId == $b->id ? 'btn-primary' : 'btn-light' }}">{{ $b->name }}</a>
            @endforeach
        </div>
    @endif

    @if ($unassigned > 0)
        <div class="rt-alert rt-alert-warn mb-3">{{ $unassigned }} active repair(s) have no technician assigned.</div>
    @endif

    <section class="rt-card">
        <div class="rt-table-wrap">
            <table class="rt-table">
                <thead><tr><th scope="col">Technician</th><th scope="col">Branch</th><th scope="col" class="num">Active</th><th scope="col" class="num">Received</th><th scope="col" class="num">In repair</th></tr></thead>
                <tbody>
                    @forelse ($rows as $r)
                        <tr>
                            <th scope="row">{{ $r['technician']->full_name }}</th>
                            <td>{{ $r['technician']->branch?->name ?? '-' }}</td>
                            <td class="num fw-semibold">{{ $r['active'] }}</td>
                            <td class="num">{{ $r['received'] }}</td>
                            <td class="num">{{ $r['in_repair'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No technicians found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if (auth()->user()->isOwner())
        <section class="rt-card mt-3">
            <div class="rt-card-pad pb-2"><h2 class="rt-card-title">Reassign active repairs</h2><div class="small text-muted">Pick a new technician for any active repair.</div></div>
            <div class="rt-table-wrap">
                <table class="rt-table">
                    <thead><tr><th scope="col">Repair no.</th><th scope="col">Customer</th><th scope="col">Status</th><th scope="col">Current technician</th><th scope="col">Reassign</th></tr></thead>
                    <tbody>
                        @forelse ($activeRepairs as $r)
                            <tr>
                                <th scope="row">{{ $r->repair_no }}</th>
                                <td>{{ $r->customer->full_name }}</td>
                                <td><span class="pill {{ stage_pill($r->stage) }}">{{ $r->status_label }}</span></td>
                                <td>{{ $r->technician?->full_name ?? 'Unassigned' }}</td>
                                <td>
                                    <form method="POST" action="{{ route('repairs.assign', $r) }}" class="d-flex gap-2">
                                        @csrf
                                        <select name="user_id" class="form-select form-select-sm" aria-label="New technician">
                                            @foreach ($technicians as $t)
                                                <option value="{{ $t->id }}" @selected($r->user_id === $t->id)>{{ $t->full_name }}</option>
                                            @endforeach
                                        </select>
                                        <button class="btn btn-light btn-sm text-nowrap">Assign</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No active repairs.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection