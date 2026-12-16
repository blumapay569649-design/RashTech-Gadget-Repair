@extends('layouts.app')
@section('own-errors', '1')
@section('title', 'Feedback')
@section('content')
    <div class="rt-head">
        <div><h1>Feedback #{{ $feedback->id }}</h1><p>{{ $feedback->typeLabel() }} · {{ $feedback->created_at->format('M j, Y') }}</p></div>
        <a href="{{ route('feedbacks.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i>Back</a>
    </div>

    <section class="rt-card">
        <div class="rt-card-pad">
            <dl class="rt-dl">
                <div><dt>Type</dt><dd>{{ $feedback->typeLabel() }}</dd></div>
                <div><dt>Rating</dt><dd>{{ $feedback->rating ? str_repeat('★', $feedback->rating) : '-' }}</dd></div>
                <div><dt>Subject</dt><dd>{{ $feedback->subject ?? '-' }}</dd></div>
                <div><dt>Status</dt><dd>{{ ucfirst($feedback->status) }}</dd></div>
                <div><dt>From</dt><dd>{{ $feedback->user?->full_name ?? $feedback->customer?->full_name ?? '-' }}</dd></div>
                <div style="grid-column:1/-1"><dt>Message</dt><dd>{{ $feedback->message }}</dd></div>
                @if ($feedback->reply)
                    <div style="grid-column:1/-1"><dt>Reply</dt><dd>{{ $feedback->reply }}</dd></div>
                    <div><dt>Replied by</dt><dd>{{ $feedback->repliedBy?->full_name ?? '-' }}</dd></div>
                    <div><dt>Replied on</dt><dd>{{ $feedback->replied_at?->format('M j, Y') ?? '-' }}</dd></div>
                @endif
            </dl>

            @if (auth()->user()->isOwner() || auth()->user()->isEmployee())
                <hr>
                <form method="POST" action="{{ route('feedbacks.reply', $feedback) }}" class="d-flex flex-column gap-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="form-label">Reply</label>
                        <textarea name="reply" class="form-control @error('reply') is-invalid @enderror" rows="4" required>{{ old('reply', $feedback->reply) }}</textarea>
                        @error('reply')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror">
                            @foreach (['open', 'acknowledged', 'replied', 'closed'] as $s)
                                <option value="{{ $s }}" @selected(old('status', $feedback->status) === $s)>{{ ucfirst($s) }}</option>
                            @endforeach
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-primary align-self-start">Save reply</button>
                </form>
            @endif
        </div>
    </section>
@endsection