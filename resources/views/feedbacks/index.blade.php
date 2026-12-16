@extends('layouts.app')
@section('own-errors', '1')
@section('title', 'Feedback')
@section('content')
    @php
        $isStaff = auth()->user()->isOwner() || auth()->user()->isEmployee();
    @endphp
    <div class="rt-head">
        <div>
            <h1>Feedback</h1>
            <p>{{ $isStaff ? 'Customer feedback, inquiries and complaints.' : 'Your feedback and inquiries to the shop.' }}</p>
        </div>
        @if (! $isStaff)
            <a href="{{ route('feedbacks.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>New feedback</a>
        @endif
    </div>

    <section class="rt-card">
        <div class="d-flex flex-wrap align-items-center gap-3 p-3 border-bottom">
            <div class="rt-tabs-box" aria-label="Feedback type">
                <a href="{{ route('feedbacks.index') }}" class="rt-tab {{ empty($type) ? 'on' : '' }}" aria-selected="{{ empty($type) ? 'true' : 'false' }}">All</a>
                @foreach (['inquiry', 'feedback', 'complaint'] as $t)
                    <a href="{{ route('feedbacks.index', ['type' => $t]) }}" class="rt-tab {{ $type === $t ? 'on' : '' }}" aria-selected="{{ $type === $t ? 'true' : 'false' }}">{{ ucfirst($t) }}</a>
                @endforeach
            </div>
        </div>
        <div class="rt-table-wrap">
            <table class="rt-table">
                <thead><tr>
                    <th scope="col">Date</th>
                    @if ($isStaff)<th scope="col">Customer</th>@endif
                    <th scope="col">Type</th>
                    <th scope="col">Rating</th>
                    <th scope="col">Subject</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="num">Actions</th>
                </tr></thead>
                <tbody>
                    @forelse ($feedbacks as $f)
                        <tr>
                            <td>{{ $f->created_at->format('M j, Y') }}</td>
                            @if ($isStaff)
                                <td>{{ $f->user?->full_name ?? $f->customer?->full_name ?? '-' }}</td>
                            @endif
                            <td><span class="pill pill-gray">{{ $f->typeLabel() }}</span></td>
                            <td>{{ $f->rating ? str_repeat('★', $f->rating) : '-' }}</td>
                            <td>{{ $f->subject ?? '-' }}</td>
                            <td>
                                @php
                                    $pill = match ($f->status) {
                                        'open' => 'pill-amber',
                                        'acknowledged' => 'pill-blue',
                                        'replied' => 'pill-blue',
                                        'closed' => 'pill-gray',
                                        default => 'pill-gray',
                                    };
                                @endphp
                                <span class="pill {{ $pill }}">{{ ucfirst($f->status) }}</span>
                            </td>
                            <td class="num text-nowrap">
                                <a href="{{ route('feedbacks.show', $f) }}" class="btn btn-light btn-sm">View</a>
                                @if ($isStaff && $f->status === 'open')
                                    <form method="POST" action="{{ route('feedbacks.acknowledge', $f) }}" class="d-inline">
                                        @csrf
                                        @method('PUT')
                                        <button class="btn btn-primary btn-sm" type="submit">Acknowledge</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $isStaff ? 7 : 6 }}" class="text-center text-muted py-4">No feedback yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($feedbacks->isEmpty())
            <x-empty>No feedback yet.</x-empty>
        @endif
        <x-pager :items="$feedbacks" noun="feedbacks" />
    </section>
@endsection