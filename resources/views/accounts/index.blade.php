@extends('layouts.app')
@section('title', 'User accounts')
@section('own-errors', '1')
@section('content')
    <div class="rt-head"><div><h1>User accounts</h1><p>Manage employee accounts. Each employee sees the modules and branch assigned to them.</p></div></div>
    <div class="row g-3 align-items-start">
        <div class="col-xl-8">
            <section class="rt-card">
                <div class="d-flex flex-wrap align-items-center gap-3 p-3 border-bottom">
                    <div class="rt-tabs-box" aria-label="Account status">
                        @foreach (['active' => 'Active', 'inactive' => 'Deactivated', 'deleted' => 'Deleted'] as $k => $v)
                            <a href="{{ route('accounts.index', $k === 'active' ? [] : ['tab' => $k]) }}" class="rt-tab {{ $tab === $k ? 'on' : '' }}" aria-selected="{{ $tab === $k ? 'true' : 'false' }}">{{ $v }} <span class="rt-count">{{ $counts[$k] }}</span></a>
                        @endforeach
                    </div>
                </div>
                <div class="rt-table-wrap">
                    <table class="rt-table">
                        <thead><tr><th scope="col">Name</th><th scope="col">Role</th><th scope="col">Branch</th><th scope="col" class="num">Actions</th></tr></thead>
                        <tbody>
                        @foreach ($users as $u)
                            <tr data-edit="{{ $u->id }}">
                                <th scope="row"><div class="d-flex gap-2 align-items-center"><x-avatar :user="$u" :size="36" /><div>{{ $u->full_name }}<div class="sub fw-normal">{{ $u->email }}</div></div></div></th>
                                <td>Employee</td>
                                <td>{{ $u->branch?->name ?? 'No branch' }}</td>
                                <td class="num text-nowrap">
                                    <div class="dropdown">
                                        <button class="btn-icon" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-label="Actions for {{ $u->full_name }}" aria-haspopup="menu"><i class="bi bi-three-dots-vertical"></i></button>
                                        <ul class="dropdown-menu dropdown-menu-end" aria-label="Account actions">
                                            @if (! $u->trashed())
                                                <li><button class="dropdown-item" data-edit-btn data-bs-toggle="modal" data-bs-target="#editAccount" data-action="{{ route('accounts.update', $u) }}" data-method="PUT" data-title="Edit {{ $u->full_name }}" data-fill="{{ json_encode(['last_name' => $u->last_name, 'first_name' => $u->first_name, 'email' => $u->email, 'phone' => $u->phone, 'branch_id' => $u->branch_id, 'account_id' => $u->id]) }}"><i class="bi bi-pencil me-2"></i>Edit</button></li>
                                                <li><form method="POST" action="{{ route('accounts.reset', $u) }}">@csrf<button class="dropdown-item" type="submit"><i class="bi bi-key me-2"></i>Reset password</button></form></li>
                                            @endif
                                            @if ($u->trashed())
                                                <li><form method="POST" action="{{ route('accounts.restore', $u->id) }}">@csrf<button class="dropdown-item" type="submit"><i class="bi bi-arrow-counterclockwise me-2"></i>Restore</button></form></li>
                                            @elseif ($u->status === 'active')
                                                <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#confirmAccount" data-action="{{ route('accounts.toggle', $u) }}" data-method="POST" data-fill="{{ json_encode(['ct' => 'Deactivate '.$u->full_name.'?', 'cx' => 'They can’t log in until you reactivate them. Nothing is deleted.', 'cb' => 'Deactivate']) }}"><i class="bi bi-pause-circle me-2"></i>Deactivate</button></li>
                                                <li><button class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#confirmAccount" data-action="{{ route('accounts.destroy', $u) }}" data-method="DELETE" data-fill="{{ json_encode(['ct' => 'Delete '.$u->full_name.'’s account?', 'cx' => 'They can’t log in and are removed from every list and function. Their records stay (soft delete), and you can restore the account from the Deleted tab.', 'cb' => 'Delete account']) }}"><i class="bi bi-trash me-2"></i>Delete</button></li>
                                            @else
                                                <li><form method="POST" action="{{ route('accounts.toggle', $u) }}">@csrf<button class="dropdown-item" type="submit"><i class="bi bi-play-circle me-2"></i>Reactivate</button></form></li>
                                                <li><button class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#confirmAccount" data-action="{{ route('accounts.destroy', $u) }}" data-method="DELETE" data-fill="{{ json_encode(['ct' => 'Delete '.$u->full_name.'’s account?', 'cx' => 'They can’t log in and are removed from every list and function. Their records stay (soft delete), and you can restore the account from the Deleted tab.', 'cb' => 'Delete account']) }}"><i class="bi bi-trash me-2"></i>Delete</button></li>
                                            @endif
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($users->isEmpty())<div class="rt-empty m-0"><span class="rt-empty-icon mb-2"><i class="bi bi-people"></i></span><div>No accounts here.</div></div>@endif
                <x-pager :items="$users" noun="accounts" />
            </section>
        </div>
        <div class="col-xl-4">
            <form method="POST" action="{{ route('accounts.store') }}" class="rt-card rt-card-pad d-flex flex-column gap-3" style="position:sticky;top:84px">
                @csrf
                <h2 class="rt-card-title">Add user</h2>
                @if ($errors->any())<div class="rt-alert rt-alert-error">{{ $errors->first() }}</div>@endif
                <label class="form-label m-0">Last name:<input name="last_name" value="{{ old('last_name') }}" class="form-control mt-1" placeholder="e.g. Villanueva"></label>
                <label class="form-label m-0">First name:<input name="first_name" value="{{ old('first_name') }}" class="form-control mt-1" placeholder="e.g. Jessa"></label>
                <label class="form-label m-0">Email:<input type="email" name="email" value="{{ old('email') }}" class="form-control mt-1" placeholder="Enter their email"></label>
                <label class="form-label m-0">Contact number:<input type="tel" name="phone" value="{{ old('phone') }}" class="form-control mt-1" placeholder="09XXXXXXXXX"></label>
                <label class="form-label m-0">Branch:<select name="branch_id" class="form-select mt-1">@foreach ($branches as $b)<option value="{{ $b->id }}" @selected(old('branch_id') == $b->id)>{{ $b->name }}</option>@endforeach</select></label>
                <button class="btn btn-primary">Create account</button>
            </form>
        </div>
    </div>
    <div class="modal fade" id="confirmAccount" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><form method="POST" class="modal-content">@csrf <input type="hidden" name="_method" value="POST">
            <div class="modal-body p-4"><h5 class="modal-title" data-k="ct"></h5><p class="text-muted m-0 mt-2" data-k="cx"></p></div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger" data-k="cb"></button></div>
        </form></div>
    </div>
    <div class="modal fade" id="editAccount" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ (old('_method') === 'PUT' && old('account_id')) ? route('accounts.update', old('account_id')) : route('accounts.store') }}" class="modal-content">
                @csrf <input type="hidden" name="_method" value="{{ old('_method', 'POST') }}"><input type="hidden" name="account_id" value="{{ old('account_id') }}">
                <div class="modal-header"><h5 class="modal-title">Edit employee</h5></div>
                <div class="modal-body row g-3">
                    <div class="col-6"><label class="form-label">Last name:</label><input name="last_name" value="{{ old('last_name') }}" class="form-control" required></div>
                    <div class="col-6"><label class="form-label">First name:</label><input name="first_name" value="{{ old('first_name') }}" class="form-control" required></div>
                    <div class="col-12"><label class="form-label">Email:</label><input type="email" name="email" value="{{ old('email') }}" class="form-control" required></div>
                    <div class="col-12"><label class="form-label">Contact number:</label><input type="tel" name="phone" value="{{ old('phone') }}" placeholder="09XXXXXXXXX" class="form-control"></div>
                    <div class="col-12"><label class="form-label">Branch:</label><select name="branch_id" class="form-select">@foreach ($branches as $b)<option value="{{ $b->id }}" @selected(old('branch_id') == $b->id)>{{ $b->name }}</option>@endforeach</select></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save changes</button></div>
            </form>
        </div>
    </div>
@if ($errors->any() && old('_method') === 'PUT')<span data-open-modal="editAccount" hidden></span>@endif
@push('scripts')
<script>
document.querySelectorAll('tr[data-edit]').forEach(function (tr) {
    tr.style.cursor = 'pointer';
    tr.addEventListener('click', function (e) {
        if (e.target.closest('button, a, form, input, select')) return;
        var btn = tr.querySelector('[data-edit-btn]');
        if (btn) { btn.click(); if (window.bootstrap) { var m = document.getElementById('editAccount'); if (m) bootstrap.Modal.getOrCreateInstance(m).show(); } }
    });
});
</script>
@endpush
@endsection
