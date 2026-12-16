<?php

namespace App\Http\Controllers;

use App\Mail\CustomerPasswordSetup;
use App\Models\Customer;
use App\Models\RepairRecord;
use App\Models\User;
use App\Support\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $sort = in_array($request->input('sort'), ['az', 'za', 'new', 'old']) ? $request->input('sort') : 'az';
        $query = Customer::query()->with('user')->withCount('repairs');
        $total = Customer::count();

        if ($q = trim((string) $request->input('q'))) {
            $query->where(function ($w) use ($q) {
                $w->whereLike('last_name', "%{$q}%")->orWhereLike('first_name', "%{$q}%")
                    ->orWhereLike('contact_number', "%{$q}%")->orWhereLike('email', "%{$q}%");
            });
        }

        match ($sort) {
            'za' => $query->orderByDesc('last_name')->orderByDesc('first_name'),
            'new' => $query->orderByDesc('created_at')->orderBy('last_name'),
            'old' => $query->orderBy('created_at')->orderBy('last_name'),
            default => $query->orderBy('last_name')->orderBy('first_name'),
        };

        $customers = $query->limit(300)->get();

        // Right panel: empty until a customer is picked
        $selected = $request->filled('c') ? Customer::with('user')->find($request->integer('c')) : null;
        $history = collect();
        $historyCount = 0;
        if ($selected) {
            $base = $selected->repairs()->forBranch($this->branchId());
            $historyCount = (clone $base)->count();
            $history = $base->with(['items.gadget', 'items.service', 'branch', 'technician'])->latest('date_received')->paginate(5)->withQueryString();
        }

        return view('customers.index', compact('customers', 'total', 'selected', 'history', 'historyCount', 'sort'));
    }

    /** Adding a customer creates their portal account and emails a password setup link. */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        [$customer, $user] = $this->createCustomerAndUser($data);
        Activity::log('customer', "Added customer {$customer->full_name}");

        $token = Password::broker()->createToken($user);
        $setupUrl = route('password.setup', ['token' => $token, 'email' => $user->email]);

        try {
            Mail::to($user->email)->send(new CustomerPasswordSetup($user->first_name, $setupUrl));
            $emailNotice = config('mail.default') === 'log'
                ? 'The password setup email was written to the local mail log. Configure SMTP to deliver it.'
                : "Password setup instructions sent to {$user->email}.";
        } catch (\Throwable $e) {
            // The customer is saved. Do not lose it because the mail server is down.
            report($e);
            $emailNotice = "Could not send the password setup email to {$user->email}. The customer can use Forgot password on the log in page to get a new link.";
        }

        return redirect()->route('customers.index', ['c' => $customer->id])
            ->with('ok', "{$customer->full_name} added. {$emailNotice}");
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $this->validated($request, $customer);
        DB::transaction(function () use ($customer, $data) {
            $customer->update($data);
            $customer->user?->update(['last_name' => $data['last_name'], 'first_name' => $data['first_name'], 'email' => $data['email'], 'phone' => $data['contact_number']]);
        });
        Activity::log('customer', "Updated customer {$customer->full_name}");

        return back()->with('ok', 'Details saved.');
    }

    public function destroy(Customer $customer)
    {
        if ($customer->repairs()->where('payment_status', 'unpaid')->exists()) {
            return back()->withErrors(['customer' => 'This customer still has unpaid repairs.']);
        }
        $customer->user?->delete();
        $customer->delete();
        Activity::log('customer', "Deleted customer {$customer->full_name}");

        return redirect()->route('customers.index')->with('ok', 'Customer deleted.');
    }

    public function history(Request $request, Customer $customer)
    {
        $repairs = $customer->repairs()->forBranch($this->branchId())
            ->with(['items.gadget', 'items.service', 'transaction', 'branch', 'parts.part', 'technician'])
            ->latest('date_received')->get();

        $status = $request->input('status');
        $warranty = $request->input('warranty');
        $q = mb_strtolower(trim((string) $request->input('q')));
        $shown = $repairs->filter(function (RepairRecord $r) use ($status, $warranty, $q) {
            if ($status && ($status === 'active' ? ! in_array($r->stage, ['received', 'repair']) : $r->stage !== $status)) {
                return false;
            }
            if ($warranty && $r->warranty_state !== $warranty) {
                return false;
            }

            return ! $q || str_contains(mb_strtolower($r->repair_no.' '.$r->gadget_summary.' '.$r->service_summary), $q);
        })->values();

        return view('customers.history', [
            'customer' => $customer, 'repairs' => $shown, 'all' => $repairs->count(),
            'total' => $shown->sum('total_amount'), 'status' => $status, 'warranty' => $warranty,
        ]);
    }

    private function validated(Request $request, ?Customer $customer = null): array
    {
        $request->merge([
            'contact_number' => preg_replace('/\D/', '', (string) $request->input('contact_number')),
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        return $request->validate([
            'last_name' => ['required', 'string', 'max:80'],
            'first_name' => ['required', 'string', 'max:80'],
            'contact_number' => ['required', 'regex:/^09\d{9}$/'],
            'email' => ['required', 'email', 'max:120', Rule::unique('customers')->ignore($customer?->id), Rule::unique('users')->ignore($customer?->user_id)],
        ], ['*' => 'Enter the last name, first name, an 11-digit contact number and a valid email.', 'email.unique' => 'This email is already used by another account.']);
    }

    /**
     * @param  array{last_name: string, first_name: string, contact_number: string, email: string}  $data
     * @return array{0: Customer, 1: User}
     */
    private function createCustomerAndUser(array $data): array
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return DB::transaction(function () use ($data) {
                $user = User::create([
                    'last_name' => $data['last_name'], 'first_name' => $data['first_name'],
                    'username' => Str::lower(Str::before($data['email'], '@')).random_int(100, 999),
                    'email' => $data['email'], 'phone' => $data['contact_number'],
                    'password' => Str::password(16), 'role' => 'customer',
                ]);

                return [Customer::create($data + ['user_id' => $user->id]), $user];
            });
        }

        $now = now();
        // Keep both inserts atomic in one statement rather than a multi-query transaction on Neon.
        $created = DB::connection()->selectOne(
            'WITH new_user AS (
                INSERT INTO users (last_name, first_name, username, email, phone, password, role, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                RETURNING id
            )
            INSERT INTO customers (last_name, first_name, contact_number, email, user_id, created_at, updated_at)
            SELECT ?, ?, ?, ?, new_user.id, ?, ?
            FROM new_user
            RETURNING id AS customer_id, user_id',
            [
                $data['last_name'], $data['first_name'],
                Str::lower(Str::before($data['email'], '@')).random_int(100, 999),
                $data['email'], $data['contact_number'], Hash::make(Str::password(16)), 'customer', $now, $now,
                $data['last_name'], $data['first_name'], $data['contact_number'], $data['email'], $now, $now,
            ],
            false,
        );

        if ($created === null) {
            throw new \RuntimeException('Customer account creation returned no database record.');
        }

        $customer = Customer::with('user')->findOrFail($created->customer_id);
        $user = $customer->user;

        if ($user === null) {
            throw new \RuntimeException('Customer account was created without its user record.');
        }

        return [$customer, $user];
    }
}
