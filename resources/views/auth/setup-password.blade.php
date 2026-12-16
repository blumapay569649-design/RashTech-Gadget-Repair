@extends('layouts.guest')
@section('title', 'Set up your password')
@section('headline', 'Create your customer portal password.')
@section('content')
    <div class="rt-step-label" style="margin-bottom:6px">Customer account</div>
    <h2 class="rt-auth-title">Set up your password</h2>
    <p class="rt-auth-sub">Hello {{ $firstName ?? 'there' }}, choose a password to access your RashTech customer account.</p>
    <form method="POST" action="{{ route('password.setup.store') }}" class="d-flex flex-column gap-3" novalidate>
        @csrf
        <input type="hidden" name="email" value="{{ $email }}">
        <input type="hidden" name="token" value="{{ $token }}">
        <label class="form-label m-0">New password:<div class="mt-1"><x-password name="password" placeholder="Enter a new password" required autofocus /></div></label>
        <label class="form-label m-0">Confirm new password:<div class="mt-1"><x-password name="password_confirmation" placeholder="Enter it again" required /></div></label>
        <x-pw-rules new="pw_password" confirm="pw_password_confirmation" />
        <button class="btn btn-primary w-100" type="submit" style="min-height:48px">Set your password</button>
    </form>
@endsection
