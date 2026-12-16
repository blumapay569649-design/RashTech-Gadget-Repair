<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\User;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Owner only. Staff accounts; customers get their account at the branch (Customers page). */
class AccountController extends Controller
{
    public function index(Request $request)
    {
        $tab = in_array($request->input('tab'), ['inactive', 'deleted']) ? $request->input('tab') : 'active';
        $base = fn () => User::withTrashed()->with('branch')->where('role', 'employee');
        $q = $base();
        match ($tab) {
            'deleted' => $q->whereNotNull('deleted_at'),
            'inactive' => $q->whereNull('deleted_at')->where('status', 'inactive'),
            default => $q->whereNull('deleted_at')->where('status', 'active'),
        };

        return view('accounts.index', [
            'users' => $q->orderBy('last_name')->paginate(5)->withQueryString(),
            'tab' => $tab,
            'counts' => [
                'active' => $base()->whereNull('deleted_at')->where('status', 'active')->count(),
                'inactive' => $base()->whereNull('deleted_at')->where('status', 'inactive')->count(),
                'deleted' => $base()->whereNotNull('deleted_at')->count(),
            ],
            'branches' => Branch::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $request->merge(['phone' => preg_replace('/\D/', '', (string) $request->input('phone')) ?: null]);

        $data = $request->validate([
            'last_name' => ['required', 'string', 'max:80'],
            'first_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'branch_id' => ['required', 'exists:branches,id'],
        ], ['*' => 'Enter the last name, first name and a valid email.', 'email.unique' => 'This email already has an account.']);

        $temp = Str::password(12);
        $user = User::create($data + [
            'username' => Str::lower(Str::before($data['email'], '@')).random_int(100, 999),
            'password' => $temp, 'role' => 'employee', 'status' => 'active', 'must_change_password' => true,
        ]);
        Mail::raw("Hi {$user->first_name},\n\nYour RashTech account is ready.\nEmail: {$user->email}\nTemporary password: {$temp}\n\nYou'll be asked to change it when you first log in.", fn ($m) => $m->to($user->email)->subject('Your RashTech account'));
        Activity::log('account', "Added employee {$user->full_name}", $user->branch_id);

        return back()->with('ok', 'Account created. Log-in details sent to '.$user->email.'.');
    }

    public function update(Request $request, User $account)
    {
        abort_if($account->isOwner() || $account->isCustomer(), 403);
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $request->merge(['phone' => preg_replace('/\D/', '', (string) $request->input('phone')) ?: null]);

        $data = $request->validate([
            'last_name' => ['required', 'string', 'max:80'],
            'first_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'unique:users,email,'.$account->id],
            'phone' => ['nullable', 'string', 'max:20'],
            'branch_id' => ['required', 'exists:branches,id'],
        ], ['*' => 'Enter the last name, first name and a valid email.', 'email.unique' => 'This email already has an account.']);

        $account->update($data);
        Activity::log('account', "Updated employee {$account->full_name}", $account->branch_id);

        return back()->with('ok', 'Account updated.');
    }

    public function toggle(User $account)
    {
        abort_if($account->isOwner() || $account->isCustomer(), 403);
        $account->update(['status' => $account->status === 'active' ? 'inactive' : 'active']);

        return back()->with('ok', $account->status === 'active' ? "{$account->full_name} reactivated." : "{$account->full_name} deactivated.");
    }

    /** Sends an email pointing to "Forgot password?" where they get a code and set a new password. */
    public function resetPassword(User $account)
    {
        abort_if($account->isOwner() || $account->isCustomer(), 403);
        Mail::raw("Hi {$account->first_name},\n\nThe owner reset your RashTech password. Open ".route('password.request')." and enter {$account->email} to get a code and set a new password.", fn ($m) => $m->to($account->email)->subject('Reset your RashTech password'));

        return back()->with('ok', 'Password reset link sent to '.$account->email.'.');
    }

    public function destroy(User $account)
    {
        abort_if($account->isOwner() || $account->isCustomer(), 403);
        $account->delete(); // soft delete: records keep the name
        Activity::log('account', "Deleted employee {$account->full_name}");

        return back()->with('ok', "{$account->full_name}'s account deleted. Restore it from the Deleted tab.");
    }

    public function restore(User $account)
    {
        abort_if($account->isCustomer(), 403);
        $account->restore();
        $account->update(['status' => 'active']);

        return back()->with('ok', "{$account->full_name} restored.");
    }
}
