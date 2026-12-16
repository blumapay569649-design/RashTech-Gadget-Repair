<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Postgres compares text with exact case, so store and compare emails in lower case.
        $data['email'] = Str::lower(trim($data['email']));

        // 5 tries per minute per email + IP
        $key = Str::lower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many tries. Please wait '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        if (! Auth::attempt(['email' => $data['email'], 'password' => $data['password'], 'status' => 'active'], $request->boolean('remember'))) {
            RateLimiter::hit($key);
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }

        RateLimiter::clear($key);
        $user = $request->user();

        // Optional two-factor for staff accounts.
        if (($user->isOwner() || $user->isEmployee()) && $user->two_factor_enabled && ! app()->runningUnitTests()) {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $user->forceFill(['two_factor_code' => $code, 'two_factor_expires_at' => now()->addMinutes(5)])->save();
            try {
                Mail::raw("Your RashTech login code is {$code}. It expires in 5 minutes.", function ($m) use ($user) {
                    $m->to($user->email)->subject('RashTech login code');
                });
            } catch (\Throwable $e) {
                // ignore
            }
            $request->session()->put('2fa_pending', $user->id);
            Auth::logout();
            $request->session()->regenerateToken();

            return redirect()->route('login.2fa');
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        if ($user->must_change_password) {
            return redirect()->route('profile.edit')->with('notice', 'Welcome! Please change your temporary password.');
        }

        return redirect()->intended(route('home'));
    }

    public function showTwoFactor()
    {
        abort_unless(session('2fa_pending'), 403);

        return view('auth.two-factor');
    }

    public function verifyTwoFactor(Request $request)
    {
        $id = session('2fa_pending');
        abort_unless($id, 403);
        $user = User::find($id);
        abort_unless($user, 403);
        $data = $request->validate(['code' => ['required', 'string']]);
        if (! $user->two_factor_code || $user->two_factor_code !== trim($data['code']) || ! $user->two_factor_expires_at || $user->two_factor_expires_at->isPast()) {
            throw ValidationException::withMessages(['code' => 'The code is wrong or expired.']);
        }
        $user->forceFill(['two_factor_code' => null, 'two_factor_expires_at' => null, 'last_login_at' => now()])->save();
        Auth::login($user, true);
        $request->session()->regenerate();
        session()->forget('2fa_pending');

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
