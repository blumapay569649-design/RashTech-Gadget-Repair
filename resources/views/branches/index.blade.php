@extends('layouts.app')
@section('title', 'Branches')
@section('own-errors', '1')
@section('content')
    <div class="rt-head">
        <div><h1>Branches</h1><p>Repairs, staff and stock are recorded per branch.</p></div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#branchModal" data-fill='{"city":"Davao City","employees":[]}' data-action="{{ route('branches.store') }}" data-method="POST" data-title="Add branch"><i class="bi bi-plus-lg"></i>Add branch</button>
    </div>
    <section class="rt-card">
        <div class="d-flex flex-wrap align-items-center gap-3 p-3 border-bottom">
            <div class="rt-tabs-box" aria-label="Branch status">
                <a href="{{ route('branches.index') }}" class="rt-tab {{ $deleted ? '' : 'on' }}" aria-selected="{{ $deleted ? 'false' : 'true' }}">Active <span class="rt-count">{{ $counts['active'] }}</span></a>
                <a href="{{ route('branches.index', ['tab' => 'deleted']) }}" class="rt-tab {{ $deleted ? 'on' : '' }}" aria-selected="{{ $deleted ? 'true' : 'false' }}">Deleted <span class="rt-count">{{ $counts['deleted'] }}</span></a>
            </div>
        </div>
        <div class="rt-table-wrap">
            <table class="rt-table">
                <thead><tr><th scope="col">Branch</th><th scope="col">Address</th><th scope="col">Contact</th><th scope="col">Employees</th><th scope="col" class="num">Actions</th></tr></thead>
                <tbody>
                @foreach ($branches as $b)
                    <tr>
                        <th scope="row">{{ $b->name }}<div class="sub">{{ $b->city }}</div></th>
                        <td>{{ $b->address }}</td>
                        <td>{{ $b->contact_number ?: '—' }}</td>
                        <td>@forelse ($b->employees as $e)<span class="d-inline-flex align-items-center gap-1 me-2 mb-1"><x-avatar :user="$e" :size="26" />{{ $e->full_name }}</span>@empty<span class="text-muted">No employees yet</span>@endforelse</td>
                        <td class="num text-nowrap">
                            @php
                                $staffNames = $b->employees->map->full_name;
                                $empText = $staffNames->count() ? $staffNames->join(', ') : 'No employees yet';
                                $viewFill = ['vName' => $b->name, 'vCity' => $b->city, 'vAddress' => $b->address, 'vContact' => $b->contact_number ?: '—', 'vEmployees' => $empText];
                            @endphp
                            <div class="dropdown">
                                <button class="btn-icon" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-label="Actions for {{ $b->name }}" aria-haspopup="menu"><i class="bi bi-three-dots-vertical"></i></button>
                                <ul class="dropdown-menu dropdown-menu-end" aria-label="Branch actions">
                                    <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#viewBranch" data-fill="{{ json_encode($viewFill) }}"><i class="bi bi-eye me-2"></i>View details</button></li>
                                    @if ($deleted)
                                        <li><form method="POST" action="{{ route('branches.restore', $b->id) }}">@csrf<button class="dropdown-item"><i class="bi bi-arrow-counterclockwise me-2"></i>Restore</button></form></li>
                                    @else
                                        <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#branchModal" data-title="Edit branch" data-action="{{ route('branches.update', $b) }}" data-method="PUT" data-fill="{{ json_encode($b->only(['name', 'address', 'city', 'contact_number']) + ['employees' => $b->employees->pluck('id')]) }}" data-branch="{{ $b->id }}"><i class="bi bi-pencil me-2"></i>Edit</button></li>
                                        <li><button class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#deleteBranch" data-action="{{ route('branches.destroy', $b) }}" data-method="DELETE"
                                            data-fill="{{ json_encode(['confirmName' => $b->name, 'confirmText' => $staffNames->count() ? $staffNames->join(' and ').($staffNames->count() === 1 ? ' works' : ' work').' here and will have no branch until you assign them to another one. The branch disappears from every list and form; past records stay.' : 'The branch disappears from every list and form. Past records stay, and you can restore it from the Deleted tab.']) }}"><i class="bi bi-trash me-2"></i>Delete</button></li>
                                    @endif
                                </ul>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($branches->isEmpty())<div class="rt-empty m-0 d-flex flex-column align-items-center gap-2"><span class="rt-empty-icon"><i class="bi bi-shop"></i></span><div>{{ $deleted ? 'No deleted branches.' : 'No branches yet. Add your first branch.' }}</div></div>@endif
    </section>

    @if ($errors->any())<span data-open-modal="branchModal" hidden></span>@endif
    <div class="modal fade" id="branchModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form method="POST" action="{{ route('branches.store') }}" class="modal-content" id="branchForm">
                @csrf <input type="hidden" name="_method" value="POST">
                <div class="modal-header"><h5 class="modal-title">Add branch</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body row g-3">
                    <div class="col-md-6"><label class="form-label">Branch name:</label><input name="name" class="form-control" placeholder="e.g. Abreeza branch" required></div>
                    <div class="col-md-6"><label class="form-label">Contact number:</label><input type="tel" name="contact_number" class="form-control" placeholder="09XXXXXXXXX"></div>
                    <div class="col-md-8"><label class="form-label">Address:</label><input name="address" class="form-control" placeholder="Street, city" required></div>
                    <div class="col-md-4"><label class="form-label">City:</label><input name="city" class="form-control" placeholder="e.g. Davao City"></div>
                    <fieldset class="col-12 m-0"><legend class="form-label fs-6">Employees at this branch</legend>
                        <div class="border rounded-3 p-2" style="max-height:220px;overflow:auto">
                            @foreach ($staff as $e)
                                <label class="d-flex align-items-center gap-2 py-1 fw-normal"><input type="checkbox" class="form-check-input m-0" name="employees[]" value="{{ $e->id }}" data-home="{{ $e->branch_id }}" data-home-name="{{ $e->branch?->name }}"> <span>{{ $e->full_name }}</span> <span class="small text-muted note"></span></label>
                            @endforeach
                        </div>
                        <div class="small text-muted mt-1">Ticking someone who works at another branch moves them here. Add new employees in User Accounts.</div>
                    </fieldset>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save branch</button></div>
            </form>
        </div>
    </div>
    <div class="modal fade" id="viewBranch" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content" aria-label="Branch details">
            <div class="modal-header"><div><div class="small text-muted">Branch details</div><h5 class="modal-title" data-k="vName"></h5></div></div>
            <div class="modal-body">
                <dl class="rt-dl" style="grid-template-columns:1fr 1fr">
                    <div><dt>Branch</dt><dd data-k="vName"></dd></div>
                    <div><dt>City</dt><dd data-k="vCity"></dd></div>
                    <div><dt>Address</dt><dd data-k="vAddress"></dd></div>
                    <div><dt>Contact number</dt><dd data-k="vContact"></dd></div>
                    <div style="grid-column:1/-1"><dt>Employees</dt><dd data-k="vEmployees"></dd></div>
                </dl>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button></div>
        </div></div>
    </div>
    <div class="modal fade" id="deleteBranch" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><form method="POST" class="modal-content" aria-label="Delete branch">@csrf <input type="hidden" name="_method" value="DELETE">
            <div class="modal-body p-4"><h5 class="modal-title">Delete <span data-k="confirmName"></span>?</h5><p class="text-muted m-0 mt-2" data-k="confirmText"></p></div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Delete branch</button></div>
        </form></div>
    </div>
@endsection
@push('scripts')
<script>
{
    // "Works here" / "Will move here" / "Now at ..." notes beside each employee
    let editing = '';
    document.querySelectorAll('[data-bs-target="#branchModal"]').forEach(b => b.addEventListener('click', () => { editing = b.dataset.branch || ''; setTimeout(notes, 0); }));
    const notes = () => document.querySelectorAll('#branchForm [name="employees[]"]').forEach(cb => {
        const n = cb.parentElement.querySelector('.note');
        n.textContent = cb.checked ? (editing && cb.dataset.home === editing ? 'Works here' : 'Will move here') : (cb.dataset.homeName ? 'Now at ' + cb.dataset.homeName : 'No branch');
    });
    document.querySelectorAll('#branchForm [name="employees[]"]').forEach(cb => cb.addEventListener('change', notes));
}
</script>
@endpush
