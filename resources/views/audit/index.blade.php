@extends('layouts.app')
@section('title', 'Audit log')
@section('content')
    <div class="rt-page-head"><h1>Audit log</h1></div>

    <section class="rt-card">
        <div class="rt-table-wrap">
            <table class="rt-table">
                <thead><tr><th scope="col">When</th><th scope="col">User</th><th scope="col">Action</th><th scope="col">Description</th></tr></thead>
                <tbody>
                    @forelse ($logs as $l)
                        <tr>
                            <td>{{ $l->created_at->format('M j, Y g:i A') }}</td>
                            <td>{{ $l->user?->full_name ?? '-' }}</td>
                            <td>{{ $l->action }}</td>
                            <td>{{ $l->description }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">No activity yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <div class="mt-3">{{ $logs->links() }}</div>
@endsection
