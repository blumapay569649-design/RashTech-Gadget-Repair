<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class CustomerPasswordSetupController extends Controller
{
    public function show(Request $request, string $token): RedirectResponse|View
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $data['email'] = Str::lower(trim($data['email']));
        $user = User::where('email', $data['email'])
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if (! $user || ! Password::broker()->tokenExists($user, $token)) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'This password setup link is invalid or has expired. Use Forgot password to request a new link.']);
        }

        return view('auth.setup-password', [
            'email' => $user->email,
            'token' => $token,
            'firstName' => $user->first_name,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->numbers()],
        ]);

        // A form sent from an email app has no page to go back to.
        // Send the customer to the set-password page so the error stays under the field.
        if ($validator->fails()) {
            $token = (string) $request->input('token');
            $email = Str::lower(trim((string) $request->input('email')));

            if ($token !== '' && $email !== '') {
                return redirect()->route('password.setup', ['token' => $token, 'email' => $email])
                    ->withErrors($validator);
            }

            return redirect()->route('password.request')
                ->withErrors(['email' => 'This password setup link is invalid or has expired. Use Forgot password to request a new link.']);
        }

        $data = $validator->validated();
        $data['email'] = Str::lower(trim($data['email']));

        $status = Password::broker()->reset($data, function (User $user, string $password): void {
            $user->forceFill([
                'password' => $password,
                'must_change_password' => false,
            ])->setRememberToken(Str::random(60));
            $user->save();

            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'This password setup link is invalid or has expired. Use Forgot password to request a new link.']);
        }

        return redirect()->route('login')->with('ok', 'Password set. You can now log in.');
    }
}
