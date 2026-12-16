<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\User;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    public function index(Request $request)
    {
        $deleted = $request->input('tab') === 'deleted';
        $q = $deleted ? Branch::onlyTrashed() : Branch::query();

        return view('branches.index', [
            'branches' => $q->with(['employees' => fn ($e) => $e->orderBy('last_name')])->orderBy('name')->get(),
            'deleted' => $deleted,
            'counts' => ['active' => Branch::count(), 'deleted' => Branch::onlyTrashed()->count()],
            'staff' => User::where('role', 'employee')->with('branch')->orderBy('last_name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data, $request) {
            $branch = Branch::create($data);
            User::whereIn('id', $request->input('employees', []))->where('role', 'employee')->update(['branch_id' => $branch->id]);
            Activity::log('branch', "Added branch {$branch->name}", $branch->id);
        });

        return back()->with('ok', $data['name'].' added. It now shows on the log-in page and in every branch list.');
    }

    public function update(Request $request, Branch $branch)
    {
        $data = $this->validated($request, $branch);
        DB::transaction(function () use ($data, $request, $branch) {
            $branch->update($data);
            $chosen = array_map('intval', $request->input('employees', []));
            User::where('role', 'employee')->whereIn('id', $chosen)->update(['branch_id' => $branch->id]);
            User::where('role', 'employee')->where('branch_id', $branch->id)->whereNotIn('id', $chosen ?: [0])->update(['branch_id' => null]);
            Activity::log('branch', "Edited branch {$branch->name}", $branch->id);
        });

        return back()->with('ok', 'Branch updated.');
    }

    /** Soft delete: the branch leaves every list and form; past records stay. */
    public function destroy(Branch $branch)
    {
        User::where('branch_id', $branch->id)->update(['branch_id' => null]);
        $branch->delete();
        if (session('branch_filter') == $branch->id) {
            session()->forget('branch_filter');
        }
        Activity::log('branch', "Deleted branch {$branch->name}");

        return back()->with('ok', 'Branch deleted. Restore it from the Deleted tab.');
    }

    public function restore(Branch $branch)
    {
        $branch->restore();

        return back()->with('ok', "{$branch->name} restored.");
    }

    private function validated(Request $request, ?Branch $branch = null): array
    {
        $request->merge(['contact_number' => preg_replace('/\D/', '', (string) $request->input('contact_number')) ?: null]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('branches')->ignore($branch?->id)],
            'address' => ['required', 'string', 'max:200'],
            'city' => ['nullable', 'string', 'max:80'],
            'contact_number' => ['nullable', 'string', 'max:20'],
            'employees' => ['array'],
            'employees.*' => ['integer', 'exists:users,id'],
        ], ['name.required' => 'Enter the branch name and address.', 'address.required' => 'Enter the branch name and address.', 'name.unique' => 'A branch with this name already exists.']);
        unset($data['employees']);

        return $data + ['is_active' => true, 'city' => $data['city'] ?? 'Davao City'];
    }
}
