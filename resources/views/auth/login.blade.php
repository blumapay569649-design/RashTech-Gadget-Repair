@extends('layouts.guest')
@section('title', 'Log in')
@section('content')
    <h2 class="rt-auth-title">Log in</h2>
    <p class="rt-auth-sub">Enter your email and password.</p>
    @if (session('ok'))<div class="rt-alert rt-alert-info mb-3">{{ session('ok') }}</div>@endif
    <form method="POST" action="{{ route('login') }}" class="d-flex flex-column gap-3" novalidate>
        @csrf
        <label class="form-label m-0">Email:
            <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" placeholder="Enter your email" class="form-control mt-1 @error('email') is-invalid @enderror" required autofocus>
        </label>
        <label class="form-label m-0">Password:
            <div class="mt-1"><x-password name="password" placeholder="Enter your password" autocomplete="current-password" required /></div>
        </label>
        <div class="d-flex justify-content-between align-items-center">
            <label class="d-flex align-items-center gap-2 fw-normal"><input type="checkbox" name="remember" class="form-check-input m-0" checked> Remember me</label>
            <a href="{{ route('password.request') }}" class="fw-semibold text-decoration-none">Forgot password?</a>
        </div>
        <button class="btn btn-primary w-100" type="submit" style="min-height:48px">Log in</button>
        <p class="text-muted small m-0 text-center">Customers: your account is created at the branch when you first drop off a gadget.</p>
    </form>
@endsection
