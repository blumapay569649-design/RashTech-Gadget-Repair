@extends('layouts.guest')
@section('title', 'Account deleted')
@section('content')
    <div class="text-center py-2">
        <div class="rt-avatar mx-auto mb-3" style="width:56px;height:56px;font-size:24px"><i class="bi bi-person-x"></i></div>
        <h2 style="font-size:24px;font-weight:700">Your account has been deleted</h2>
        <p class="text-muted">You've been logged out and can't log in with this email anymore. The shop keeps your past repair and payment records.</p>
        <a href="{{ route('login') }}" class="btn btn-primary w-100" style="min-height:48px">Go to log in</a>
    </div>
@endsection
