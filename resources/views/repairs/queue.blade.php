@extends('layouts.app')
@section('title', 'Job queue')
@section('content')
    <div class="rt-head">
        <div><h1>Job queue</h1><p>Active repairs assigned to you. Tap to start or finish.</p></div>
    </div>
    @if ($repairs->isEmpty())
        <x-empty>No active repairs right now.</x-empty>
    @else
        <div class="d-flex flex-column gap-3">
            @foreach ($repairs as $r)
                <div class="rt-card rt-card-pad">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <b>{{ $r->repair_no }}</b>
                            <div class="small text-muted">{{ $r->customer?->full_name }}</div>
                            <div class="small">{{ $r->gadget_summary }}</div>
                        </div>
                        <span class="pill {{ $r->status === 'in_repair' ? 'pill-blue' : 'pill-gray' }}">{{ $r->status === 'in_repair' ? 'In repair' : 'Received' }}</span>
                    </div>
                    <div class="d-flex gap-2">
                        <form method="POST" action="{{ route('repairs.advance', $r) }}" class="flex-fill">
                            @csrf
                            <button class="btn btn-dark w-100" type="submit">
                                {{ $r->status === 'received' ? 'Start repair' : 'Mark completed' }}
                            </button>
                        </form>
                        <a href="{{ route('repairs.show', $r) }}" class="btn btn-light">Details</a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection