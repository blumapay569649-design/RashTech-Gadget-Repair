<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
            'phone' => preg_replace('/\D/', '', (string) $request->input('phone')) ?: null,
        ]);
        $data = $request->validate([
            'last_name' => ['required', 'string', 'max:80'],
            'first_name' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
        ], ['photo.image' => 'Choose a JPG, PNG or WebP image.', 'photo.mimes' => 'Choose a JPG, PNG or WebP image.', 'photo.max' => 'The photo must be 2 MB or smaller.']);
        $removePhoto = ! empty($data['remove_photo'] ?? false);
        unset($data['photo'], $data['remove_photo']);
        if ($removePhoto && ! $request->hasFile('photo')) {
            $data['avatar_data'] = null;
            $data['avatar_mime'] = null;
            $data['avatar_path'] = null;
        }
        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            // Store the photo in the database (base64 text): Render's filesystem
            // is wiped on every deploy/restart, the Postgres database is not.
            $data['avatar_data'] = base64_encode((string) file_get_contents($file->getRealPath()));
            $data['avatar_mime'] = $file->getMimeType() ?: 'image/jpeg';
            if ($user->avatar_path && is_file(public_path($user->avatar_path))) {
                @unlink(public_path($user->avatar_path));
            }
            $data['avatar_path'] = null;
        }
        $user->update($data);
        $user->customer?->update(['last_name' => $data['last_name'], 'first_name' => $data['first_name'], 'email' => $data['email'], 'contact_number' => $data['phone'] ?: $user->customer->contact_number]);

        return redirect()->route('profile.edit')->with('ok', 'Profile details saved.');
    }

    /** Serves the stored profile picture bytes. Login is required. */
    public function avatar(int $user)
    {
        $row = DB::table('users')->select('avatar_data', 'avatar_mime')->where('id', $user)->first();

        if (! $row || ! $row->avatar_data) {
            abort(404);
        }

        $bytes = $this->photoBytes($row->avatar_data);

        if ($bytes === null) {
            abort(404);
        }

        return response($bytes)
            ->header('Content-Type', $this->photoMimeType($row->avatar_data, $row->avatar_mime))
            ->header('Cache-Control', 'private, max-age=3600')
            ->header('ETag', '"'.md5($bytes).'"');
    }

    /** Turns the stored value into photo bytes: base64 text now, raw bytes only for very old rows. */
    protected function photoBytes($value): ?string
    {
        if (! $value) {
            return null;
        }

        $decoded = base64_decode((string) $value, true);

        return $decoded !== false && $decoded !== '' ? $decoded : null;
    }

    protected function photoMimeType($value, ?string $stored): string
    {
        if ($stored) {
            return $stored;
        }

        $bytes = $this->photoBytes($value);

        if ($bytes !== null && str_starts_with($bytes, "\x89PNG")) {
            return 'image/png';
        }

        if ($bytes !== null && str_starts_with($bytes, 'RIFF')) {
            return 'image/webp';
        }

        return 'image/jpeg';
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'confirmed', Password::min(8)->numbers()],
        ], ['current_password.required' => 'Enter your current password.', 'password.confirmed' => 'Your new password doesn’t meet all three rules yet.']);

        if (! Hash::check($request->current_password, $request->user()->password)) {
            return back()->withErrors(['current_password' => 'Your current password is not correct.']);
        }

        $request->user()->update(['password' => $request->password, 'must_change_password' => false]);

        return back()->with('ok', 'Password updated.');
    }

    /** Start 2FA setup: send a code to the user's email. */
    public function enableTwoFactor(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isOwner() || $user->isEmployee(), 403);
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $user->forceFill(['two_factor_code' => $code, 'two_factor_expires_at' => now()->addMinutes(10)])->save();
        try {
            Mail::raw("Your RashTech verification code is {$code}. It expires in 10 minutes.", function ($m) use ($user) {
                $m->to($user->email)->subject('RashTech two-factor setup');
            });
        } catch (\Throwable $e) {
            // ignore
        }

        return back()->with('notice', 'We sent a 6-digit code to your email. Enter it below to finish.');
    }

    /** Confirm the code and turn 2FA on. */
    public function verifyTwoFactor(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isOwner() || $user->isEmployee(), 403);
        $data = $request->validate(['code' => ['required', 'string']]);
        if (! $user->two_factor_code || $user->two_factor_code !== trim($data['code']) || ! $user->two_factor_expires_at || $user->two_factor_expires_at->isPast()) {
            return back()->withErrors(['code' => 'The code is wrong or expired.']);
        }
        $user->forceFill(['two_factor_enabled' => true, 'two_factor_code' => null, 'two_factor_expires_at' => null])->save();

        return back()->with('ok', 'Two-factor login is now on.');
    }

    /** Turn 2FA off. */
    public function disableTwoFactor(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isOwner() || $user->isEmployee(), 403);
        $user->forceFill(['two_factor_enabled' => false, 'two_factor_code' => null, 'two_factor_expires_at' => null])->save();

        return back()->with('ok', 'Two-factor login is now off.');
    }

    /** The user deletes their own account (soft delete: records stay, log-in stops). */
    public function destroy(Request $request)
    {
        $request->validate(['confirm' => ['required', 'in:DELETE']], ['confirm.*' => 'Type DELETE to confirm.']);
        $user = $request->user();
        $user->update(['status' => 'inactive']);
        $user->delete();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('account.deleted');
    }
}
