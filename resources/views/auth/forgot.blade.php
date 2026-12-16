@extends('layouts.guest')
@section('title', 'Forgot password')
@section('headline', 'Reset your password in three steps.')
@section('side')
    <ol class="rt-auth-steps">
        @foreach (['Find your account', 'Enter the code', 'Create a new password'] as $i => $label)
            <li class="{{ $step > $i + 1 ? 'done' : ($step === $i + 1 ? 'now' : '') }}"><span>{{ $step > $i + 1 ? '✓' : $i + 1 }}</span>{{ $label }}</li>
        @endforeach
    </ol>
@endsection
@section('content')
    @if ($step < 4)
        @if ($step === 1)
            <a href="{{ route('password.restart', ['to' => 'login']) }}" class="btn btn-light rt-back" data-leave-reset aria-label="Back to log in" title="Back to log in"><i class="bi bi-arrow-left"></i></a>
        @elseif ($step === 2)
            <a href="{{ route('password.restart') }}" class="btn btn-light rt-back" aria-label="Back to step 1" title="Back"><i class="bi bi-arrow-left"></i></a>
        @else
            <a href="{{ route('password.restart', ['to' => 'code']) }}" class="btn btn-light rt-back" aria-label="Back to step 2" title="Back"><i class="bi bi-arrow-left"></i></a>
        @endif
    @endif
    @if ($step !== 1 && $errors->any())<div class="rt-alert rt-alert-error mb-3" role="alert">{{ $errors->first() }}</div>@endif

    @if ($step === 1)
        <div class="rt-step-label" style="margin-bottom:6px">Step 1 of 3</div>
        <h2 class="rt-auth-title">Find your account</h2>
        <p class="rt-auth-sub">Enter the email on your account. We'll send it a 6-digit code.</p>
        <form method="POST" action="{{ route('password.email') }}" class="d-flex flex-column gap-3" novalidate>
            @csrf
            <div>
                <label class="form-label m-0" for="reset-email">Email:</label>
                <input id="reset-email" type="email" name="email" value="{{ old('email') }}" placeholder="Enter your email" class="form-control mt-1 @error('email') is-invalid @enderror" required autofocus>
                @error('email')<div class="invalid-feedback d-block mt-1">{{ $message }}</div>@enderror
            </div>
            <button class="btn btn-primary w-100" style="min-height:48px">Send code</button>
        </form>
    @elseif ($step === 2)
        <div class="rt-step-label" style="margin-bottom:6px">Step 2 of 3</div>
        <h2 class="rt-auth-title">Enter the code</h2>
        <p class="rt-auth-sub">We sent a 6-digit code to {{ $masked }}. It expires in 10 minutes.</p>
        <form method="POST" action="{{ route('password.verify') }}" class="d-flex flex-column gap-3" data-otp novalidate>
            @csrf
            <label class="form-label m-0" for="code-0">Verification code:</label>
            <div class="rt-otp">
                @for ($i = 0; $i < 6; $i++)
                    <input id="code-{{ $i }}" type="text" name="code[]" value="{{ old('code.'.$i) }}" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="rt-otp-box" aria-label="Digit {{ $i + 1 }} of 6" @if ($i === 0) autocomplete="one-time-code" autofocus @else autocomplete="off" @endif>
                @endfor
            </div>
        </form>
        <form method="POST" action="{{ route('password.email') }}" class="mt-3 text-center">@csrf
            <input type="hidden" name="email" value="{{ $email }}">
            <p class="m-0 text-muted" style="font-size:14px">Didn't get it? <button class="btn btn-link p-0 align-baseline fw-semibold text-decoration-none" style="min-height:0">Resend code</button></p>
        </form>
    @elseif ($step === 3)
        <div class="rt-step-label" style="margin-bottom:6px">Step 3 of 3</div>
        <h2 class="rt-auth-title" style="margin-bottom:18px">Create a new password</h2>
        <form method="POST" action="{{ route('password.update') }}" class="d-flex flex-column gap-3">
            @csrf
            <label class="form-label m-0">New password:<div class="mt-1"><x-password name="password" placeholder="Enter a new password" required /></div></label>
            <label class="form-label m-0">Confirm new password:<div class="mt-1"><x-password name="password_confirmation" placeholder="Enter it again" required /></div></label>
            <x-pw-rules new="pw_password" confirm="pw_password_confirmation" />
            <button class="btn btn-primary w-100" style="min-height:48px">Reset password</button>
        </form>
    @else
        <div class="text-center py-2">
            <div class="rt-done-icon mx-auto mb-3"><i class="bi bi-check-lg"></i></div>
            <h2 class="rt-auth-title" style="margin-bottom:8px">Password updated</h2>
            <p class="rt-auth-sub" style="margin-bottom:22px">You can now log in with your new password.</p>
            <a href="{{ route('login') }}" class="btn btn-primary w-100" style="min-height:48px">Back to log in</a>
        </div>
    @endif

    @if ($step === 1)
        <div class="modal fade" id="leaveResetModal" tabindex="-1" aria-labelledby="leaveResetTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="leaveResetTitle">Leave password reset?</h2>
                    </div>
                    <div class="modal-body">Are you sure you want to leave? You will go back to the log in page.</div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Stay on this page</button>
                        <a href="{{ route('password.restart', ['to' => 'login']) }}" class="btn btn-primary">Back to log in</a>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
