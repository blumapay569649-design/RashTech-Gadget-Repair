@extends('layouts.app')
@section('title', 'My profile')
@section('own-errors', '1')
@section('content')
    @php $editing = $errors->hasAny(['last_name', 'first_name', 'email', 'phone']) || request('edit'); @endphp
    <div class="rt-head">
        <div class="d-flex gap-3 align-items-center">
            <a href="{{ route('home') }}" class="btn btn-light rt-back" aria-label="Back"><i class="bi bi-arrow-left"></i></a>
            <div><h1>My profile</h1><p>Your details, password and account.</p></div>
        </div>
    </div>
    <div class="row g-3">
        <div class="col-lg-7">
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="rt-card rt-card-pad d-flex flex-column gap-3">
                @csrf @method('PUT')
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <x-avatar :user="$user" :size="56" />
                    <div class="flex-grow-1"><h2 class="rt-card-title" style="font-size:20px">{{ $user->full_name }}</h2><div class="text-muted">{{ ucfirst($user->role) }}</div></div>
                    <label class="btn btn-light mb-0"><i class="bi bi-camera"></i>Change photo<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="d-none" onchange="document.getElementById('photoSave').hidden=false"></label>
                    <button class="btn btn-primary" id="photoSave" hidden>Save photo</button>
                    @if ($user->avatar_url)<button class="btn btn-link text-danger text-decoration-none px-1" type="submit" name="remove_photo" value="1">Remove photo</button>@endif
                    @unless ($editing)<a href="{{ route('profile.edit', ['edit' => 1]) }}" class="btn btn-light">Edit details</a>@endunless
                </div>
                <div class="small text-muted">Profile picture: JPG, PNG or WebP, up to 2 MB. It shows beside your name across the system.</div>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Last name:</label><input name="last_name" value="{{ old('last_name', $user->last_name) }}" class="form-control @error('last_name') is-invalid @enderror" @readonly(! $editing) required></div>
                    <div class="col-md-6"><label class="form-label">First name:</label><input name="first_name" value="{{ old('first_name', $user->first_name) }}" class="form-control @error('first_name') is-invalid @enderror" @readonly(! $editing) required></div>
                    <div class="col-md-6"><label class="form-label">Email:</label><input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" @readonly(! $editing) required></div>
                    <div class="col-md-6"><label class="form-label">Contact number:</label><input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control" placeholder="09XXXXXXXXX" @readonly(! $editing)></div>
                    @unless ($user->isOwner())
                        <div class="col-12"><label class="form-label">Branch:</label><input class="form-control" value="{{ $user->isCustomer() ? 'Customer' : ($user->branch?->name ?? 'No branch yet') }}" readonly></div>
                    @endunless
                </div>
                @if ($editing)
                    <div class="d-flex gap-2 justify-content-end"><a href="{{ route('profile.edit') }}" class="btn btn-light">Cancel</a><button class="btn btn-primary">Save details</button></div>
                @endif
            </form>
        </div>
        <div class="col-lg-5 d-flex flex-column gap-3">
            <form method="POST" action="{{ route('profile.password') }}" class="rt-card rt-card-pad d-flex flex-column gap-3">
                @csrf @method('PUT')
                <h2 class="rt-card-title">Change password</h2>
                @if ($errors->hasAny(['current_password', 'password']))<div class="rt-alert rt-alert-error">{{ $errors->first('current_password') ?: $errors->first('password') }}</div>@endif
                <label class="form-label m-0">Current password:<div class="mt-1"><x-password name="current_password" autocomplete="current-password" required /></div></label>
                <label class="form-label m-0">New password:<div class="mt-1"><x-password name="password" required /></div></label>
                <label class="form-label m-0">Confirm new password:<div class="mt-1"><x-password name="password_confirmation" required /></div></label>
                <x-pw-rules new="pw_password" confirm="pw_password_confirmation" />
                <button class="btn btn-dark">Update password</button>
            </form>
            @if ($user->isOwner() || $user->isEmployee())
            <section class="rt-card rt-card-pad d-flex flex-column gap-3">
                <h2 class="rt-card-title">Two-factor login</h2>
                @if ($user->two_factor_enabled)
                    <p class="text-muted m-0">Two-factor login is on. Each login will ask for a code sent to your email.</p>
                    <form method="POST" action="{{ route('profile.2fa.disable') }}">@csrf<button class="btn btn-light align-self-start">Turn off</button></form>
                @else
                    <p class="text-muted m-0">Add a second step to log in. We send a code to your email.</p>
                    <form method="POST" action="{{ route('profile.2fa.enable') }}">@csrf<button class="btn btn-primary align-self-start">Turn on</button></form>
                    @if (session('notice'))
                        <form method="POST" action="{{ route('profile.2fa.verify') }}" class="d-flex gap-2 align-items-end">
                            @csrf
                            <div class="flex-grow-1"><label class="form-label m-0">Enter the code:<input name="code" class="form-control mt-1" maxlength="6" inputmode="numeric" required></label>
                            @error('code')<div class="text-danger small">{{ $message }}</div>@enderror</div>
                            <button class="btn btn-dark" type="submit">Verify</button>
                        </form>
                    @endif
                @endif
            </section>
            @endif
            <section class="rt-card rt-card-pad d-flex flex-column gap-2" style="border-color:#FCA5A5">
                <h2 class="rt-card-title">Delete account</h2>
                <p class="text-muted m-0">This permanently removes your access to RashTech. Your account can't log in and is removed from every function and list. Past repairs, payments and receipts stay in the shop's records.</p>
                <button class="btn rt-danger-btn align-self-start" data-bs-toggle="modal" data-bs-target="#deleteModal">Delete account</button>
            </section>
        </div>
    </div>

    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true" @if ($errors->has('confirm')) data-open-modal="deleteModal" @endif>
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('profile.destroy') }}" class="modal-content" aria-label="Delete your account">
                @csrf @method('DELETE')
                <div class="modal-header"><h5 class="modal-title">Delete your account?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body d-flex flex-column gap-3">
                    <p class="m-0">You'll be logged out and won't be able to log in again with {{ $user->email }}. This can't be undone from your side. Only the owner can restore it.</p>
                    @if ($user->isOwner())<div class="rt-alert rt-alert-warn">You're an Owner. Make sure another Owner account exists in User Accounts first, or nobody can manage the system.</div>@endif
                    <label class="form-label m-0">Type DELETE to confirm:<input name="confirm" id="delConfirm" placeholder="DELETE" class="form-control mt-1 @error('confirm') is-invalid @enderror" autocomplete="off"></label>
                    @error('confirm')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger" id="delBtn" disabled>Delete my account</button></div>
            </form>
        </div>
    </div>
    @if ($errors->has('confirm'))<span data-open-modal="deleteModal" hidden></span>@endif
@endsection
@push('scripts')
<script>
    document.getElementById('delConfirm').addEventListener('input', e => document.getElementById('delBtn').disabled = e.target.value !== 'DELETE');
</script>
@endpush
