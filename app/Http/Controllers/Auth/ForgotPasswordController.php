<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\PasswordResetCode;
use App\Models\PasswordResetCode as ResetCode;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Reset password in three steps: 1) email, 2) 6-digit code, 3) new password.
 * Locally the email goes to storage/logs/laravel.log (MAIL_MAILER=log).
 */
class ForgotPasswordController extends Controller
{
    public function show(Request $request)
    {
        $step = 1;
        if (session('reset_done')) {
            $step = 4;
            session()->forget('reset_done');
        } elseif (session('reset_verified')) {
            $step = 3;
        } elseif (session('reset_email')) {
            $step = 2;
        }

        // j***@gmail.com
        $email = (string) session('reset_email');
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $masked = $email ? mb_substr($name, 0, 1).str_repeat('*', max(2, mb_strlen($name) - 1)).'@'.$domain : '';

        return view('auth.forgot', ['step' => $step, 'email' => $email, 'masked' => $masked]);
    }

    public function sendCode(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'regex:/^[^@\s]+@(gmail\.com|rashtech\.ph)$/i']], [
            'email.required' => 'Enter the email address on your account.',
            'email.email' => 'Enter a valid email address.',
            'email.regex' => 'Enter the Gmail or RashTech email address linked to your account.',
        ]);
        $data['email'] = Str::lower(trim($data['email']));
        $resent = session('reset_email') === $data['email'];
        $user = User::where('email', $data['email'])->where('status', 'active')->first();

        if ($user) {
            $code = (string) random_int(100000, 999999);
            ResetCode::where('email', $user->email)->delete();
            ResetCode::create(['email' => $user->email, 'code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes(10)]);
            try {
                Mail::to($user->email)->send(new PasswordResetCode($code, $user->email));
            } catch (\Throwable $e) {
                // The code row is useless without a delivered email. Remove it so a retry starts clean.
                report($e);
                ResetCode::where('email', $user->email)->delete();

                return redirect()->route('password.request')
                    ->withErrors(['email' => 'Could not send the reset code email. Check the mail settings and try again.']);
            }
        }

        // Same message whether or not the email exists, so accounts cannot be guessed.
        session(['reset_email' => $data['email'], 'reset_verified' => false]);

        return redirect()->route('password.request')->with('ok', $resent ? 'New code sent.' : 'If that email has an account, we sent a 6-digit code.');
    }

    public function verifyCode(Request $request)
    {
        // The form sends 6 separate digit boxes (code[]); join them into one 6-digit string.
        $digits = array_values(array_filter((array) $request->input('code', []), fn ($d) => $d !== null && $d !== ''));
        $request->merge(['code' => implode('', $digits)]);
        $request->validate(['code' => ['required', 'digits:6']], ['code.*' => 'Enter all 6 digits of the code.']);
        $row = ResetCode::where('email', session('reset_email'))->latest('id')->first();

        if (! $row || $row->expires_at->isPast() || $row->attempts >= 5) {
            session()->forget(['reset_email', 'reset_verified']);

            return redirect()->route('password.request')->withErrors(['email' => 'The code expired. Please request a new one.']);
        }

        if (! Hash::check($request->code, $row->code_hash)) {
            $row->increment('attempts');

            return back()->withErrors(['code' => 'That code is not correct. Enter all 6 digits of the code.']);
        }

        session(['reset_verified' => true]);

        return redirect()->route('password.request');
    }

    public function reset(Request $request)
    {
        abort_unless(session('reset_verified'), 403);
        $request->validate(['password' => ['required', 'confirmed', Password::min(8)->numbers()]], [
            'password.confirmed' => 'Your new password doesn’t meet all three rules yet.',
        ]);

        $user = User::where('email', session('reset_email'))->firstOrFail();
        $user->update(['password' => $request->password]);
        ResetCode::where('email', $user->email)->delete();
        session()->forget(['reset_email', 'reset_verified']);
        session(['reset_done' => true]);

        return redirect()->route('password.request');
    }

    public function restart(Request $request)
    {
        $to = (string) $request->input('to');

        if ($to === 'login') {
            session()->forget(['reset_email', 'reset_verified']);

            return redirect()->route('login');
        }

        if ($to === 'code') {
            // Back from step 3 to step 2: keep the email, ask for the code again.
            session()->forget('reset_verified');

            return redirect()->route('password.request');
        }

        session()->forget(['reset_email', 'reset_verified']);

        return redirect()->route('password.request');
    }
}
