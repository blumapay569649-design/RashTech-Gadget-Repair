@extends('layouts.app')
@section('title', 'Book a repair')
@section('own-errors', '1')
@section('content')
    <div class="rt-head">
        <div class="d-flex gap-3 align-items-center">
            <a href="{{ route('portal.home') }}" class="btn btn-light rt-back" id="backBtn" aria-label="Back"><i class="bi bi-arrow-left"></i></a>
            <div><h1>Book a repair</h1><p id="stepText">Step 1 of 3 · Your gadget</p></div>
        </div>
    </div>

    @if ($sent)
        <div class="rt-alert rt-alert-info d-flex justify-content-between align-items-center gap-2 flex-wrap">
            <span><b>Request sent</b> Request {{ $sent->booking_no }} is waiting for confirmation. Once confirmed, bring your gadget to {{ $sent->branch->name }} on {{ $sent->preferred_date->format('D, M j, Y') }}.</span>
            <span class="d-flex gap-2"><a href="{{ route('portal.book') }}" class="btn btn-light btn-sm">Book another</a><a href="{{ route('portal.home') }}" class="btn btn-light btn-sm">Back to home</a></span>
        </div>
    @endif
    @if ($errors->any())<div class="rt-alert rt-alert-error">Please complete: {{ collect($errors->all())->unique()->join('; ') }}.</div>@endif

    <section class="rt-card rt-card-pad mb-3">
        <ol class="rt-flow" aria-label="Progress" id="stepBar">
            @foreach (['Your gadget', 'The problem', 'Branch & date'] as $i => $label)
                <li><button type="button" class="d-flex align-items-center gap-2 border-0 bg-transparent p-0 text-start" data-go="{{ $i + 1 }}"><span class="rt-flow-dot">{{ $i + 1 }}</span><span class="rt-flow-text"><small>Step {{ $i + 1 }}</small><b>{{ $label }}</b></span></button></li>
            @endforeach
        </ol>
    </section>

    <form method="POST" action="{{ route('portal.book.store') }}" enctype="multipart/form-data" class="row g-3 align-items-start" id="bookForm">
        @csrf
        <div class="col-lg-8 d-flex flex-column gap-3">
            {{-- STEP 1 --}}
            <section class="rt-card rt-card-pad step" data-step="1">
                <h2 class="rt-card-title mb-3">Your gadget</h2>
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Gadget type:</label><input name="gadget_type" list="cust-gadget-types" value="{{ old('gadget_type') }}" class="form-control" placeholder="e.g. Laptop, Drone, Phone" data-sum>
                        <datalist id="cust-gadget-types">@foreach (['Phone', 'Tablet', 'Laptop', 'Smartwatch', 'Earbuds / headphones', 'Action camera', 'Drone', 'Game console', 'Speaker'] as $t)<option value="{{ $t }}"></option>@endforeach</datalist></div>
                    <div class="col-md-4"><label class="form-label">Brand:</label><input name="brand" value="{{ old('brand') }}" class="form-control" placeholder="e.g. Insta360" data-sum></div>
                    <div class="col-md-4"><label class="form-label">Model:</label><input name="model" value="{{ old('model') }}" class="form-control" placeholder="e.g. GO 3" data-sum></div>
                </div>
                <div class="d-flex justify-content-end border-top mt-3 pt-3">
                    <button type="button" class="btn btn-primary" id="nextStep1">Next<i class="bi bi-arrow-right"></i></button>
                </div>
            </section>

            {{-- STEP 2 --}}
            <section class="rt-card rt-card-pad step" data-step="2" hidden>
                <h2 class="rt-card-title mb-3">What's the problem?</h2>
                <div class="d-flex flex-wrap gap-2 mb-3" aria-label="Common problems">@foreach ($problems as $p)
                    <input type="checkbox" class="btn-check" name="problems[]" id="p{{ $loop->index }}" value="{{ $p }}" @checked(in_array($p, old('problems', []))) data-sum><label class="btn btn-light btn-sm" for="p{{ $loop->index }}">{{ $p }}</label>
                @endforeach</div>
                <label class="form-label">Describe it in your own words:</label><textarea name="description" rows="3" class="form-control" placeholder="What happened, and what does it do now?" data-sum>{{ old('description') }}</textarea>
                <div><label class="form-label mt-2">Photo of the gadget (optional):</label><input type="file" name="photo" class="form-control" accept="image/*"></div>
                <div class="d-flex justify-content-between border-top mt-3 pt-3">
                    <button type="button" class="btn btn-light" id="backStep2"><i class="bi bi-arrow-left"></i>Back</button>
                    <button type="button" class="btn btn-primary" id="nextStep2">Next<i class="bi bi-arrow-right"></i></button>
                </div>
            </section>

            {{-- STEP 3 --}}
            <section class="rt-card rt-card-pad step" data-step="3" hidden>
                <h2 class="rt-card-title mb-3">Branch and date</h2>
                <div class="row g-2 mb-3" aria-label="Branch">@foreach ($branches as $b)
                    <div class="col-md-6"><input type="radio" class="btn-check" name="branch_id" id="b{{ $b->id }}" value="{{ $b->id }}" data-name="{{ $b->name }}" @checked(old('branch_id', $branches->first()?->id) == $b->id) data-sum>
                        <label class="btn btn-light w-100 text-start d-block p-3" for="b{{ $b->id }}" style="height:auto"><b>{{ $b->name }}</b><div class="text-muted small fw-normal">{{ $b->address }}</div></label></div>
                @endforeach</div>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Preferred date:</label><input type="date" name="preferred_date" min="{{ now()->toDateString() }}" value="{{ old('preferred_date') }}" class="form-control" data-sum></div>
                    <div class="col-md-6"><label class="form-label">Time:</label><select name="time_slot" class="form-select" data-sum><option @selected(old('time_slot') === 'Morning')>Morning</option><option @selected(old('time_slot') === 'Afternoon')>Afternoon</option></select></div>
                </div>
                <div class="d-flex justify-content-between border-top mt-3 pt-3">
                    <button type="button" class="btn btn-light" id="backStep3"><i class="bi bi-arrow-left"></i>Back</button>
                    <button type="submit" class="btn btn-primary" style="min-height:48px"><i class="bi bi-check-lg"></i>Submit request</button>
                </div>
            </section>
        </div>

        <aside class="col-lg-4">
            <div class="rt-card rt-card-pad d-flex flex-column gap-2" style="position:sticky;top:84px">
                <h2 class="rt-card-title">Your request</h2>
                <dl class="m-0">
                    <dt class="small text-muted fw-normal">Gadget</dt><dd class="fw-semibold" id="sGadget">—</dd>
                    <dt class="small text-muted fw-normal">Problem</dt><dd class="fw-semibold" id="sProblem">—</dd>
                    <dt class="small text-muted fw-normal">Branch</dt><dd class="fw-semibold" id="sBranch">—</dd>
                    <dt class="small text-muted fw-normal">When</dt><dd class="fw-semibold" id="sWhen">—</dd>
                </dl>
                <p class="small text-muted m-0">The final price is set after the technician checks your gadget at the branch.</p>
            </div>
        </aside>
    </form>

    <section class="rt-card mt-3">
        <div class="rt-card-pad pb-2"><h2 class="rt-card-title">My booking requests</h2><div class="text-muted small">The shop confirms or declines each request. Updates show here.</div></div>
        <div class="rt-table-wrap">
            <table class="rt-table">
                <thead><tr><th scope="col">Request</th><th scope="col">Gadget &amp; problem</th><th scope="col">Drop-off</th><th scope="col">Status</th><th scope="col" class="num">Action</th></tr></thead>
                <tbody>
                @foreach ($bookings as $b)
                    <tr>
                        <th scope="row">{{ $b->booking_no }}<div class="sub fw-normal">{{ $b->created_at->format('M j, Y') }}</div></th>
                        <td>{{ $b->brand }} {{ $b->model }} ({{ $b->gadget_type }})<div class="sub">{{ $b->problem }}</div></td>
                        <td>{{ $b->preferred_date->format('D, M j, Y') }} · {{ $b->time_slot }}<div class="sub">{{ $b->branch->name }}</div></td>
                        <td><span class="pill {{ ['pending' => 'pill-amber', 'confirmed' => 'pill-blue', 'declined' => 'pill-red', 'converted' => 'pill-black'][$b->status] ?? 'pill-gray' }}">{{ $b->status_label }}</span></td>
                        <td class="num">@if ($b->status === 'pending')<form method="POST" action="{{ route('portal.book.cancel', $b) }}">@csrf<button class="btn btn-outline-danger btn-sm" data-confirm="Cancel {{ $b->booking_no }}?">Cancel request</button></form>@else - @endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($bookings->isEmpty())<div class="rt-empty m-0 d-flex flex-column align-items-center gap-2"><span class="rt-empty-icon"><i class="bi bi-calendar"></i></span><div>No booking requests yet.</div></div>@endif
    </section>

    <div class="modal fade" id="leaveModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <div class="modal-body p-4"><h5 class="modal-title" id="leaveTitle">Leave this booking?</h5><p class="text-muted m-0 mt-2">You're on step <span id="leaveStep">1</span> of 3. If you leave now, the details you entered won't be saved.</p></div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Continue</button><a href="#" id="leaveGo" class="btn btn-danger">Discard</a></div>
        </div></div>
    </div>
@endsection

@push('scripts')
<script>
{
    const f = document.getElementById('bookForm');
    const v = n => (f.querySelector('[name="' + n + '"]')?.value || '').trim();
    let dirty = false;
    f.querySelectorAll('input, textarea, select').forEach(el => { el.addEventListener('input', () => { dirty = true; }); el.addEventListener('change', () => { dirty = true; }); });
    const sync = () => {
        const g = [v('brand'), v('model')].filter(Boolean).join(' ') + (v('gadget_type') ? ' (' + v('gadget_type') + ')' : '');
        const probs = [...f.querySelectorAll('[name="problems[]"]:checked')].map(c => c.value).concat(v('description') ? [v('description')] : []);
        const br = f.querySelector('[name=branch_id]:checked');
        const d = v('preferred_date');
        document.getElementById('sGadget').textContent = g.trim() || '—';
        document.getElementById('sProblem').textContent = probs.join(', ') || '—';
        document.getElementById('sBranch').textContent = br ? br.dataset.name : '—';
        document.getElementById('sWhen').textContent = (d ? new Date(d + 'T00:00').toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' }) : '—') + ' · ' + v('time_slot');
    };
    f.querySelectorAll('[data-sum]').forEach(el => { el.addEventListener('input', sync); el.addEventListener('change', sync); });
    sync();

    const NAMES = ['Your gadget', 'The problem', 'Branch & date'];
    let step = 1;
    function errors(upTo) {
        const bad = [];
        const add = (field, msg) => { if (field && !bad.some(x => x[0] === field)) bad.push([field, msg]); };
        if (upTo >= 1) {
            if (!v('gadget_type') && !v('brand') && !v('model')) { /* require at least brand/model */ }
            if (!v('gadget_type').trim()) add(f.querySelector('[name="gadget_type"]'), 'Enter the gadget type.');
            if (!v('brand').trim()) add(f.querySelector('[name="brand"]'), 'Enter the brand.');
            if (!v('model').trim()) add(f.querySelector('[name="model"]'), 'Enter the model.');
        }
        if (upTo >= 2) {
            const checked = f.querySelectorAll('[name="problems[]"]:checked').length;
            if (!checked && !v('description').trim()) add(f.querySelector('[name="description"]'), 'Describe the problem.');
        }
        if (upTo >= 3) {
            if (!f.querySelector('[name="branch_id"]:checked')) add(f.querySelector('[name="branch_id"]'), 'Choose a branch.');
            if (!v('preferred_date')) add(f.querySelector('[name="preferred_date"]'), 'Choose a preferred date.');
        }
        return bad;
    }
    function clearErr() { f.querySelectorAll('.is-invalid').forEach(e => e.classList.remove('is-invalid')); f.querySelectorAll('.invalid-feedback').forEach(e => e.remove()); }
    function showErr(list) { clearErr(); (list || []).forEach(([field, msg]) => { if (window.rtFieldError) rtFieldError(field, msg); }); const first = list && list[0] && list[0][0]; if (first && first.scrollIntoView) first.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
    function go(n) {
        if (n > step) { const e = errors(step); if (e.length) { showErr(e); return; } }
        clearErr(); step = n;
        document.querySelectorAll('.step').forEach(s => s.hidden = Number(s.dataset.step) !== step);
        document.getElementById('stepText').textContent = 'Step ' + step + ' of 3 · ' + NAMES[step - 1];
        document.querySelectorAll('#stepBar li').forEach((li, i) => { li.className = i + 1 < step ? 'done' : (i + 1 === step ? 'now' : 'todo'); const dot = li.querySelector('.rt-flow-dot'); if (dot) dot.textContent = i + 1 < step ? '✓' : (i + 1); });
        window.scrollTo(0, 0);
    }
    document.querySelectorAll('[data-go]').forEach(b => b.onclick = () => go(Number(b.dataset.go)));
    document.getElementById('nextStep1').onclick = () => go(2);
    document.getElementById('backStep2').onclick = () => go(1);
    document.getElementById('nextStep2').onclick = () => go(3);
    document.getElementById('backStep3').onclick = () => go(2);
    f.addEventListener('submit', e => { const er = errors(3); if (er.length) { e.preventDefault(); showErr(er); } else { dirty = false; } });

    const backBtn = document.getElementById('backBtn');
    if (backBtn) {
        backBtn.addEventListener('click', e => {
            const anything = dirty || v('gadget_type') || v('brand') || v('model') || v('description') || (f.querySelector('[name="photo"]')?.files?.length) || f.querySelectorAll('[name="problems[]"]:checked').length || v('preferred_date');
            if (!anything) return;
            e.preventDefault();
            document.getElementById('leaveStep').textContent = step;
            document.getElementById('leaveGo').href = backBtn.href;
            new bootstrap.Modal(document.getElementById('leaveModal')).show();
        });
    }

    // server errors: pick step
    const srv = {{ \Illuminate\Support\Js::from($errors->getBag('default')->getMessages()) }};
    if (Object.keys(srv).length) {
        if (srv.branch_id || srv.preferred_date || srv.time_slot) step = 3;
        else if (srv.problems || srv.description) step = 2;
        else step = 1;
    }
    go(step);
    sync();
}
</script>
@endpush