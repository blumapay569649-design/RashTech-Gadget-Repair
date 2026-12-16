@extends('layouts.app')
@section('title', 'Warranty')
@section('content')
    <div class="rt-head"><div><h1>Warranty</h1><p>Coverage depends on the gadget model and the repair. It starts on the day you pay and pick up.</p></div></div>
    @if ($repairs->filter(fn ($r) => $r->warranty_state === 'active' && $r->warranty_until && $r->warranty_until->lte(now()->addDays(7)))->count())
        <div class="rt-alert rt-alert-warn"><i class="bi bi-shield-exclamation me-1"></i>Some of your warranties expire within 7 days. Check them below.</div>
    @endif
    <div class="rt-kpis" style="grid-template-columns: repeat(3, minmax(0, 1fr))">
        <div class="rt-card rt-kpi"><span class="rt-kpi-icon"><i class="bi bi-shield-check"></i></span><h2>Covered now</h2><div class="rt-kpi-value">{{ $covered->count() }}</div><span class="text-muted small">{{ $covered->count() ? 'You can claim on these' : 'Nothing covered right now' }}</span></div>
        <div class="rt-card rt-kpi"><span class="rt-kpi-icon"><i class="bi bi-shield-x"></i></span><h2>Expired</h2><div class="rt-kpi-value">{{ $expired }}</div><span class="text-muted small">Past repairs</span></div>
        <div class="rt-card rt-kpi"><span class="rt-kpi-icon"><i class="bi bi-clipboard2-check"></i></span><h2>Claims</h2><div class="rt-kpi-value">{{ $claims->count() }}</div><span class="text-muted small">{{ $claims->where('status', 'pending')->count() }} waiting for inspection</span></div>
    </div>
    <div class="row g-3 align-items-start">
        <div class="col-lg-7 d-flex flex-column gap-3">
            @forelse ($repairs as $r)
                @php
                    $state = $r->warranty_state;
                    $used = 0;
                    if ($state === 'active') { $total = max(1, $r->released_at->diffInDays($r->warranty_until)); $used = min(100, round($r->released_at->diffInDays(now()) / $total * 100)); }
                @endphp
                <div class="rt-card rt-card-pad">
                    <div class="d-flex justify-content-between gap-2 flex-wrap"><div><div class="small text-muted">{{ $r->repair_no }} · Paid {{ fmt_date($r->released_at) }}</div><b>{{ $r->gadget_summary }} · {{ $r->service_summary }}</b></div>
                        <span class="pill {{ $state === 'active' ? 'pill-blue' : 'pill-gray' }} align-self-start">{{ $r->warranty_text }}</span></div>
                    @if ($state === 'active')
                        <div class="rt-bar mt-3" role="img" aria-label="{{ $used }}% of the coverage used"><span style="width:{{ $used }}%"></span></div>
                        <div class="d-flex justify-content-between small text-muted mt-1"><span>{{ $used }}% used</span><span class="fw-semibold text-primary">{{ (int) now()->diffInDays($r->warranty_until->endOfDay()) }} days left</span></div>
                    @endif
                </div>
            @empty
                <section class="rt-card"><x-empty>No paid repairs yet.</x-empty></section>
            @endforelse
        </div>
        <div class="col-lg-5">
            <section class="rt-card rt-card-pad d-flex flex-column gap-3">
                <h2 class="rt-card-title">Claim warranty</h2>
                @if ($covered->count())
                    <form method="POST" action="{{ route('portal.warranty.store') }}" enctype="multipart/form-data" class="d-flex flex-column gap-3">@csrf
                        <div><label class="form-label">Covered repair:</label><select name="repair_record_id" class="form-select">@foreach ($covered as $r)<option value="{{ $r->id }}">{{ $r->repair_no }} · {{ $r->gadget_summary }} · {{ $r->service_summary }}</option>@endforeach</select></div>
                        <div><label class="form-label">What's wrong?</label><textarea name="issue" rows="3" class="form-control @error('issue') is-invalid @enderror" placeholder="e.g. Battery drains fast again">{{ old('issue') }}</textarea>@error('issue')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div><label class="form-label">Branch to visit:</label><select name="branch_id" class="form-select">@foreach ($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
                        <div><label class="form-label">Photo of the issue (optional):</label><input type="file" name="photo" class="form-control" accept="image/*"></div>
                        <p class="text-muted small m-0 p-2 rounded-3" style="background:#F3F4F6">Bring the gadget and your receipt. The technician checks it before the claim is approved.</p>
                        <button class="btn btn-primary" style="min-height:48px">Submit claim</button>
                    </form>
                @else
                    <p class="text-muted m-0">None of your repairs is covered right now.</p>
                @endif
                <div class="border-top pt-2">
                    <h3 class="fs-6 fw-bold">My claims</h3>
                    @forelse ($claims as $c)
                        <div class="d-flex justify-content-between gap-2 py-2 border-bottom small"><span><b>{{ $c->claim_no }}</b> · {{ $c->repair->repair_no }}<div class="text-muted">{{ $c->issue }}</div>@if ($c->photo_path)<div class="text-muted"><a href="{{ asset('storage/'.$c->photo_path) }}" target="_blank"><i class="bi bi-image"></i> photo</a></div>@endif @if ($c->decision_note)<div class="text-muted">Shop: {{ $c->decision_note }}</div>@endif</span>
                            <span class="pill {{ ['pending' => 'pill-amber', 'approved' => 'pill-blue'][$c->status] ?? 'pill-gray' }} align-self-start">{{ $c->status_label }}</span></div>
                    @empty
                        <p class="text-muted small m-0">No claims yet.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
