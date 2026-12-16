@extends('layouts.app')
@section('title', 'Two-factor verification')
@section('content')
    <div class="rt-head"><div><h1>Enter your login code</h1><p>We sent a 6-digit code to your email. It expires in 5 minutes.</p></div></div>
    <div class="rt-card rt-card-pad" style="max-width:420px">
        <form method="POST" action="{{ route('login.2fa') }}" class="d-flex flex-column gap-3">
            @csrf
            <div>
                <label class="form-label">Code</label>
                <input type="text" name="code" class="form-control" maxlength="6" inputmode="numeric" required autofocus>
                @error('code')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <button class="btn btn-primary" style="min-height:48px">Verify</button>
        </form>
    </div>
@endsection