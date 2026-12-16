@extends('layouts.app')
@section('title', 'Repairs')
@section('content')
    @php
        $rangeLabels = ['all' => 'All dates', 'today' => 'Today', 'week' => 'This week', 'month' => 'This month', 'quarter' => 'This quarter', 'year' => 'This year'];
        $requestLabels = ['all' => 'All', 'approve' => 'Approve', 'decline' => 'Decline', 'cancel' => 'Cancel'];
        $bPill = ['pending' => 'pill-amber', 'confirmed' => 'pill-blue', 'declined' => 'pill-red', 'cancelled' => 'pill-gray', 'converted' => 'pill-blue'];
    @endphp
    <div class="rt-head">
        <div><h1>Repairs</h1><p>Every gadget from the day it is received until it is completed and paid.</p></div>
        <a href="{{ route('repairs.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>New repair</a>
        @unless (auth()->user()->isCustomer())<a href="{{ route('repairs.workload') }}" class="btn btn-light"><i class="bi bi-people"></i>Workload</a>@endunless
    </div>

    {{-- Customer requests: bookings and cancellation requests --}}
    <section class="rt-card" aria-labelledby="reqTitle">
        <div class="rt-card-pad pb-2 d-flex justify-content-between align-items-start gap-2 flex-wrap">
            <div><h2 class="rt-card-title" id="reqTitle">Customer requests</h2><div class="small text-muted">Booking requests from the customer portal and requests to cancel a repair.</div></div>
        </div>
        <div class="px-3 pb-3 d-flex flex-wrap align-items-center gap-3 border-bottom">
            <div class="rt-tabs-box" aria-label="Customer request status">
                @foreach ($requestLabels as $key => $label)
                    <a href="{{ request()->fullUrlWithQuery(['rtab' => $key === 'all' ? null : $key]) }}" class="rt-tab {{ $requestTab === $key ? 'on' : '' }}" aria-selected="{{ $requestTab === $key ? 'true' : 'false' }}">{{ $label }} <span class="rt-count">{{ $requestCounts[$key] }}</span></a>
                @endforeach
            </div>
        </div>
        <div class="rt-table-wrap">
            <table class="rt-table">
                <thead><tr><th scope="col">Customer</th><th scope="col">Request</th><th scope="col">Gadget / repair</th><th scope="col">Schedule / reason</th><th scope="col">Status</th><th scope="col" class="num">Action</th></tr></thead>
                <tbody>
                @foreach ($shownBookings as $b)
                    @php
                        $bfill = ['bNo' => $b->booking_no, 'bCustomer' => $b->customer->full_name, 'bContact' => $b->customer->contact_number.' · '.($b->customer->email ?: '—'), 'bGadget' => $b->gadget_type.' · '.$b->brand.' '.$b->model, 'bProblem' => $b->problem.($b->description ? ' — '.$b->description : ''), 'bSchedule' => $b->preferred_date->format('D, M j, Y').' · '.$b->time_slot, 'bBranch' => $b->branch->name, 'bStatus' => $b->status_label, 'bReason' => $b->decline_reason ?: '—'];
                    @endphp
                    <tr>
                        <td><b>{{ $b->customer->full_name }}</b><div class="sub">{{ $b->customer->contact_number }}</div></td>
                        <td><b>{{ $b->booking_no }}</b><div class="sub">{{ $b->created_at->format('M j, g:i A') }}</div></td>
                        <td><b>{{ $b->brand }} {{ $b->model }}</b><div class="sub">{{ $b->gadget_type }} · {{ \Illuminate\Support\Str::limit($b->problem, 48) }}</div>@if ($b->photo_path)<div class="sub"><a href="{{ asset('storage/'.$b->photo_path) }}" target="_blank"><i class="bi bi-image"></i> photo</a></div>@endif</td>
                        <td>{{ $b->preferred_date->format('D, M j, Y') }} · {{ $b->time_slot }}<div class="sub">{{ $b->branch->name }}</div></td>
                        <td><span class="pill {{ $bPill[$b->status] ?? 'pill-gray' }}">{{ $b->status_label }}</span></td>
                        <td class="num text-nowrap">
                            <div class="dropdown">
                                <button class="btn-icon" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-label="Actions for request {{ $b->booking_no }}" aria-haspopup="menu"><i class="bi bi-three-dots-vertical"></i></button>
                                <ul class="dropdown-menu dropdown-menu-end" aria-label="Request actions">
                                    <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#viewBookingModal" data-fill="{{ json_encode($bfill) }}"><i class="bi bi-eye me-2"></i>View</button></li>
                                    @if (in_array($b->status, ['pending', 'declined']))
                                        <li><form method="POST" action="{{ route('requests.bookings.confirm', $b) }}">@csrf<button class="dropdown-item"><i class="bi bi-check2 me-2"></i>Approve</button></form></li>
                                    @endif
                                    @if ($b->status === 'pending')
                                        <li><button class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#declineBookingModal" data-action="{{ route('requests.bookings.decline', $b) }}" data-fill="{{ json_encode(['declineNo' => $b->booking_no]) }}"><i class="bi bi-x-circle me-2"></i>Decline</button></li>
                                    @endif
                                    <li><button class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#closeRequestModal" data-action="{{ route('requests.bookings.close', $b) }}" data-method="DELETE" data-fill="{{ json_encode(['closeNo' => $b->booking_no, 'closeWhat' => 'booking request']) }}"><i class="bi bi-trash me-2"></i>Close</button></li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                @endforeach
                @foreach ($shownCancels as $c)
                    @php
                        $cfill = ['cNo' => $c->repair?->repair_no ?? 'Repair', 'cCustomer' => $c->customer->full_name, 'cRepair' => ($c->repair?->gadget_summary ?? 'Repair').' · '.($c->branch?->name ?? ''), 'cReason' => $c->reason, 'cStatus' => $c->status_label];
                        $gadget = $c->repair?->items->first()?->gadget;
                    @endphp
                    <tr>
                        <td><b>{{ $c->customer->full_name }}</b><div class="sub">{{ $c->customer->contact_number }}</div></td>
                        <td><b>{{ $c->repair?->repair_no ?? '—' }}</b><div class="sub">Cancellation request · {{ $c->created_at->format('M j, g:i A') }}</div></td>
                        <td><b>{{ $gadget?->name ?? 'Repair' }}</b><div class="sub">{{ $gadget?->type }}</div></td>
                        <td>{{ \Illuminate\Support\Str::limit($c->reason, 80) }}<div class="sub">{{ $c->branch?->name }}</div></td>
                        <td><span class="pill {{ ['pending' => 'pill-amber', 'approved' => 'pill-blue', 'declined' => 'pill-red'][$c->status] ?? 'pill-gray' }}">{{ $c->status_label }}</span></td>
                        <td class="num text-nowrap">
                            <div class="dropdown">
                                <button class="btn-icon" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-label="Actions for cancellation request" aria-haspopup="menu"><i class="bi bi-three-dots-vertical"></i></button>
                                <ul class="dropdown-menu dropdown-menu-end" aria-label="Cancellation request actions">
                                    <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#viewCancelModal" data-fill="{{ json_encode($cfill) }}"><i class="bi bi-eye me-2"></i>View</button></li>
                                    @if ($c->status === 'pending')
                                        @if (auth()->user()->isOwner())
                                            <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#approveCancelModal" data-action="{{ route('requests.cancellations.approve', $c) }}" data-fill="{{ json_encode(['approveNo' => $c->repair?->repair_no ?? 'repair']) }}"><i class="bi bi-check2 me-2"></i>Approve</button></li>
                                        @endif
                                        @if (auth()->user()->isOwner())
                                            <li><button class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#declineCancelModal" data-action="{{ route('requests.cancellations.decline', $c) }}" data-fill="{{ json_encode(['declineCancelNo' => $c->repair?->repair_no ?? 'repair']) }}"><i class="bi bi-x-circle me-2"></i>Decline</button></li>
                                        @endif
                                    @endif
                                    <li><button class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#closeRequestModal" data-action="{{ route('requests.cancellations.close', $c) }}" data-method="DELETE" data-fill="{{ json_encode(['closeNo' => $c->repair?->repair_no ?? 'cancellation request', 'closeWhat' => 'cancellation request']) }}"><i class="bi bi-trash me-2"></i>Close</button></li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($shownBookings->isEmpty() && $shownCancels->isEmpty())
            <div class="rt-empty d-flex flex-column align-items-center gap-2"><span class="rt-empty-icon mb-2"><i class="bi bi-inbox"></i></span><div>No customer requests in this tab.</div></div>
        @endif
    </section>

    <section class="rt-card">
        <div class="d-flex flex-wrap align-items-center gap-3 p-3 border-bottom">
            <div class="rt-tabs-box" aria-label="Filter by status">
                @foreach ($tabs as $key => $t)
                    <a href="{{ request()->fullUrlWithQuery(['stage' => $key === 'all' ? null : $key, 'page' => null]) }}" aria-selected="{{ $stage === $key ? 'true' : 'false' }}"
                       class="rt-tab {{ $stage === $key ? 'on' : '' }}">{{ $t['label'] }} <span class="rt-count">{{ $t['count'] }}</span></a>
                @endforeach
            </div>
            <div class="d-flex gap-2">
                <a href="{{ request()->fullUrlWithQuery(['profit' => 'losses', 'page' => null]) }}" class="btn btn-sm {{ ($profitFilter ?? 'all') === 'losses' ? 'btn-danger' : 'btn-light' }}">Loss-making</a>
                <a href="{{ request()->fullUrlWithQuery(['late' => 1, 'page' => null]) }}" class="btn btn-sm {{ ($lateFilter ?? false) ? 'btn-danger' : 'btn-light' }}">Late</a>
                @if (($profitFilter ?? 'all') === 'losses' || ($lateFilter ?? false))
                    <a href="{{ request()->fullUrlWithQuery(['profit' => null, 'late' => null, 'page' => null]) }}" class="btn btn-sm btn-light">Clear</a>
                @endif
            </div>
            <form method="GET" class="d-flex flex-wrap align-items-center gap-3 ms-auto">
                @if ($stage !== 'all')<input type="hidden" name="stage" value="{{ $stage }}">@endif
                @if ($range !== 'all')<input type="hidden" name="range" value="{{ $range }}">@endif
                @if ($requestTab !== 'all')<input type="hidden" name="rtab" value="{{ $requestTab }}">@endif
                <x-search label="Search repairs" />
                <div class="dropdown">
                    <button class="btn btn-light rt-filter-btn" type="button" data-bs-toggle="dropdown" aria-label="Filter repairs by date received" title="Filter: {{ $rangeLabels[$range] ?? 'All dates' }}"><i class="bi bi-funnel"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><h6 class="dropdown-header">Date received</h6></li>
                        @foreach ($rangeLabels as $k => $v)
                            <li><a class="dropdown-item {{ $range === $k ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['range' => $k === 'all' ? null : $k, 'page' => null]) }}">{{ $v }}</a></li>
                        @endforeach
                    </ul>
                </div>
            </form>
        </div>
        <div class="rt-table-wrap">
            <table class="rt-table">
        @if (($lateCount ?? 0) > 0)
            <div class="rt-alert rt-alert-error mb-3">{{ $lateCount }} repair(s) are past their promised completion date.</div>
        @endif
                <thead><tr><th scope="col">Repair no.</th><th scope="col">Customer</th><th scope="col">Gadget &amp; problem</th><th scope="col">Status</th><th scope="col" class="num"><a href="{{ request()->fullUrlWithQuery(['sort' => 'amount', 'dir' => ($sort === 'amount' && $dir === 'desc') ? 'asc' : 'desc', 'page' => null]) }}">Amount</a></th><th scope="col" class="num">Cost</th><th scope="col" class="num"><a href="{{ request()->fullUrlWithQuery(['sort' => 'profit', 'dir' => ($sort === 'profit' && $dir === 'desc') ? 'asc' : 'desc', 'page' => null]) }}">Profit</a></th><th scope="col">Received</th><th scope="col" class="num">Action</th></tr></thead>
                <tbody>
                @foreach ($repairs as $r)
                    @php $g = $r->items->first()?->gadget; @endphp
                    <tr>
                        <th scope="row" class="fw-semibold">{{ $r->repair_no }}</th>
                        <td><b>{{ $r->customer->full_name }}</b><div class="sub">{{ $r->customer->contact_number }}</div><div class="sub">{{ $r->customer->email }}</div></td>
                        <td>@foreach ($r->items as $it)<div><b>{{ $it->gadget->name }}</b> · {{ $it->gadget->type }}</div>@endforeach<div class="sub">{{ $r->items->pluck('reported_problem')->join('; ') }}</div></td>
                        <td><span class="pill {{ stage_pill($r->stage) }}">{{ $r->status_label }}</span>@if ($r->is_late)<span class="pill pill-red ms-1">Late</span>@endif @if ($r->warranty_state === 'active' && $r->warranty_until && $r->warranty_until->lte(now()->addDays(7)))<span class="pill pill-amber ms-1">Warranty ending</span>@endif</td>
                        <td class="num fw-semibold">{{ peso($r->total_amount) }}</td>
                        <td class="num">{{ peso($r->parts_cost + $r->labor_cost) }}</td>
                        <td class="num {{ $r->profit < 0 ? 'text-danger fw-semibold' : '' }}">{{ peso($r->profit) }}</td>
                        <td>{{ $r->date_received->isToday() ? 'Today' : ($r->date_received->isYesterday() ? 'Yesterday' : $r->date_received->format('M j')) }}</td>
                        <td class="num text-nowrap">
                            @if ($r->stage === 'unpaid')<a href="{{ route('payments.create', ['repair' => $r->id]) }}" class="btn btn-primary btn-sm">Collect</a>@endif
                            <a href="{{ route('repairs.show', $r) }}" class="btn btn-light btn-sm">Open</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($repairs->isEmpty())
            <div class="rt-empty d-flex flex-column align-items-center gap-2"><span class="rt-empty-icon mb-2"><i class="bi bi-tools"></i></span><div>No repairs match these filters <a href="{{ route('repairs.index') }}" class="btn btn-light btn-sm ms-2">Clear filters</a></div></div>
        @endif
        <x-pager :items="$repairs" noun="repairs" />
    </section>

    {{-- Booking request details --}}
    <div class="modal fade" id="viewBookingModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content" aria-label="Booking request details">
            <div class="modal-header"><div><div class="small text-muted">Booking request</div><h5 class="modal-title" data-k="bNo"></h5></div></div>
            <div class="modal-body">
                <dl class="rt-dl" style="grid-template-columns:1fr 1fr">
                    <div><dt>Customer</dt><dd data-k="bCustomer"></dd></div><div><dt>Contact</dt><dd data-k="bContact"></dd></div>
                    <div><dt>Gadget</dt><dd data-k="bGadget"></dd></div><div><dt>Drop-off</dt><dd data-k="bSchedule"></dd></div>
                    <div><dt>Branch</dt><dd data-k="bBranch"></dd></div><div><dt>Status</dt><dd data-k="bStatus"></dd></div>
                    <div style="grid-column:1/-1"><dt>Reported problem</dt><dd data-k="bProblem"></dd></div>
                    <div style="grid-column:1/-1"><dt>Decline reason</dt><dd data-k="bReason"></dd></div>
                </dl>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button></div>
        </div></div>
    </div>

    <div class="modal fade" id="viewCancelModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content" aria-label="Cancellation request details">
            <div class="modal-header"><div><div class="small text-muted">Cancellation request</div><h5 class="modal-title" data-k="cNo"></h5></div></div>
            <div class="modal-body">
                <dl class="rt-dl" style="grid-template-columns:1fr 1fr">
                    <div><dt>Customer</dt><dd data-k="cCustomer"></dd></div><div><dt>Repair</dt><dd data-k="cRepair"></dd></div>
                    <div><dt>Status</dt><dd data-k="cStatus"></dd></div>
                    <div style="grid-column:1/-1"><dt>Reason for cancelling</dt><dd data-k="cReason"></dd></div>
                </dl>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button></div>
        </div></div>
    </div>

    <div class="modal fade" id="declineBookingModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><form method="POST" class="modal-content" aria-label="Decline booking request">@csrf
            <div class="modal-header"><h5 class="modal-title">Decline <span data-k="declineNo"></span>?</h5></div>
            <div class="modal-body">
                <label class="form-label">Reason for declining (required):<textarea name="decline_reason" id="declineReason" rows="3" class="form-control mt-1" placeholder="Tell the customer why this request cannot be accepted." required></textarea></label>
                <div class="small text-muted mt-1">The customer sees this reason in their portal.</div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Decline request</button></div>
        </form></div>
    </div>

    {{-- Approve a cancellation request: this cancels the repair itself --}}
    <div class="modal fade" id="approveCancelModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><form method="POST" class="modal-content" aria-label="Approve cancellation request">@csrf
            <div class="modal-header"><h5 class="modal-title">Approve cancellation of <span data-k="approveNo"></span>?</h5></div>
            <div class="modal-body">
                <p class="m-0">This will <b>cancel the repair itself</b> and remove it from the system. Parts used in this repair will go back to stock.</p>
                <label class="form-label mt-3">Note for the customer (optional):<textarea name="decision_note" rows="3" class="form-control mt-1" placeholder="Tell the customer anything about this decision."></textarea></label>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Approve and cancel repair</button></div>
        </form></div>
    </div>

    <div class="modal fade" id="declineCancelModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><form method="POST" class="modal-content" aria-label="Decline cancellation request">@csrf
            <div class="modal-header"><h5 class="modal-title">Decline cancellation for <span data-k="declineCancelNo"></span>?</h5></div>
            <div class="modal-body">
                <p class="m-0">The repair stays active. The customer can keep the repair or send a new request.</p>
                <label class="form-label mt-3">Note for the customer (optional):<textarea name="decision_note" rows="3" class="form-control mt-1" placeholder="Tell the customer why the repair cannot be cancelled."></textarea></label>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Decline request</button></div>
        </form></div>
    </div>

    <div class="modal fade" id="closeRequestModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><form method="POST" class="modal-content" aria-label="Close request">@csrf <input type="hidden" name="_method" value="DELETE">
            <div class="modal-body p-4"><h5 class="modal-title">Close <span data-k="closeNo"></span>?</h5><p class="text-muted m-0 mt-2">This <span data-k="closeWhat"></span> will be removed from the system.</p></div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Close request</button></div>
        </form></div>
    </div>
@endsection
