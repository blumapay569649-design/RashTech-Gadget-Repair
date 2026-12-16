@extends('layouts.app')
@section('own-errors', '1')
@section('title', 'New feedback')
@section('content')
    <div class="rt-head">
        <div><h1>New feedback</h1><p>Send an inquiry, feedback or complaint to the shop.</p></div>
        <a href="{{ route('feedbacks.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i>Back</a>
    </div>

    <section class="rt-card">
        <form method="POST" action="{{ route('feedbacks.store') }}" class="rt-card-pad d-flex flex-column gap-3">
            @csrf
            <div>
                <label class="form-label">Type</label>
                <select name="type" class="form-select @error('type') is-invalid @enderror" required>
                    @foreach (['inquiry', 'feedback', 'complaint'] as $t)
                        <option value="{{ $t }}" @selected(old('type', 'feedback') === $t)>{{ ucfirst($t) }}</option>
                    @endforeach
                </select>
                @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div>
                <label class="form-label">Rating</label>
                <input type="hidden" name="rating" id="ratingInput" value="{{ old('rating') }}">
                <div class="d-flex align-items-center gap-1" id="starRating" role="radiogroup" aria-label="Rating">
                    @for ($i = 1; $i <= 5; $i++)
                        <button type="button" class="btn btn-link p-0 fs-4 text-warning star-btn" data-value="{{ $i }}" aria-label="{{ $i }} star{{ $i > 1 ? 's' : '' }}"><i class="bi bi-star{{ old('rating') >= $i ? '-fill' : '' }}"></i></button>
                    @endfor
                    <button type="button" class="btn btn-link btn-sm text-muted ms-2" id="clearRating">Clear</button>
                </div>
                @error('rating')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div>
                <label class="form-label">Subject</label>
                <input type="text" name="subject" value="{{ old('subject') }}" class="form-control @error('subject') is-invalid @enderror" maxlength="150">
                @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div>
                <label class="form-label">Message</label>
                <textarea name="message" class="form-control @error('message') is-invalid @enderror" rows="5" required maxlength="2000">{{ old('message') }}</textarea>
                @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div>
                <label class="form-label">Related repair (optional)</label>
                <select name="repair_record_id" class="form-select @error('repair_record_id') is-invalid @enderror">
                    <option value="">None</option>
                    @foreach ($repairs as $r)
                        <option value="{{ $r->id }}" @selected(old('repair_record_id') == $r->id)>{{ $r->repair_no }}</option>
                    @endforeach
                </select>
                @error('repair_record_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <button class="btn btn-primary align-self-start">Submit</button>
        </form>
    </section>
@endsection

@push('scripts')
<script>
{
    const input = document.getElementById('ratingInput');
    const stars = [...document.querySelectorAll('#starRating .star-btn')];
    function paint(val) {
        stars.forEach((s, i) => {
            const icon = s.querySelector('i');
            icon.className = 'bi ' + (i < val ? 'bi-star-fill' : 'bi-star');
        });
    }
    stars.forEach(s => {
        s.addEventListener('click', () => {
            const val = Number(s.dataset.value);
            input.value = (input.value == val) ? '' : val;
            paint(Number(input.value) || 0);
        });
        s.addEventListener('mouseenter', () => paint(Number(s.dataset.value)));
    });
    document.getElementById('starRating').addEventListener('mouseleave', () => paint(Number(input.value) || 0));
    document.getElementById('clearRating').addEventListener('click', () => { input.value = ''; paint(0); });
    paint(Number(input.value) || 0);
}
</script>
@endpush