<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Support\Activity;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $inactive = in_array($request->input('tab'), ['inactive', 'archived'], true);
        $branchId = $this->branchId();
        $q = Supplier::query()->with(['parts' => fn ($p) => $p->when($branchId, fn ($x) => $x->where('branch_id', $branchId))]);
        if ($inactive) {
            $q->where(fn ($w) => $w->where('status', 'inactive')->orWhereNotNull('archived_at'));
        } else {
            $q->whereNull('archived_at')->where('status', 'active');
        }

        if ($s = trim((string) $request->input('q'))) {
            $q->where(fn ($w) => $w->whereLike('supplier_name', "%{$s}%")->orWhereLike('contact_person', "%{$s}%")->orWhereLike('phone', "%{$s}%")->orWhereLike('email', "%{$s}%")->orWhereLike('messenger', "%{$s}%"));
        }
        if (($loc = $request->input('loc')) && $loc !== 'all') {
            $q->where('location', $loc);
        }

        return view('suppliers.index', [
            'suppliers' => $q->orderBy('supplier_name')->paginate(5)->withQueryString(),
            'inactive' => $inactive,
            'counts' => [
                'list' => Supplier::whereNull('archived_at')->where('status', 'active')->count(),
                'inactive' => Supplier::where(fn ($w) => $w->where('status', 'inactive')->orWhereNotNull('archived_at'))->count(),
            ],
            'locations' => Supplier::query()->distinct()->orderBy('location')->pluck('location'),
            'filtered' => $request->filled('q') || $request->input('loc', 'all') !== 'all',
        ]);
    }

    public function show(Supplier $supplier)
    {
        $branchId = $this->branchId();
        $parts = $supplier->parts()->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->orderBy('ref_code')->get();
        $deliveries = $supplier->movements()->where('movement_type', 'received')->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->with(['part', 'user'])->latest('movement_date')->get();

        return view('suppliers.show', compact('supplier', 'parts', 'deliveries'));
    }

    public function store(Request $request)
    {
        $supplier = Supplier::create($this->validated($request));
        Activity::log('supplier', "Added supplier {$supplier->supplier_name}");

        return redirect()->route('suppliers.index')->with('ok', $supplier->supplier_name.' added.'.($supplier->status === 'active' ? ' It now appears in Inventory.' : ''));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $supplier->update($this->validated($request, $supplier));
        Activity::log('supplier', "Edited supplier {$supplier->supplier_name}");

        return redirect()->to($request->input('back', route('suppliers.index')))->with('ok', 'Supplier updated.');
    }

    public function toggle(Supplier $supplier)
    {
        $active = $supplier->status !== 'active';
        $supplier->update(['status' => $active ? 'active' : 'inactive', 'archived_at' => $active ? null : $supplier->archived_at]);

        return back()->with('ok', $supplier->supplier_name.($supplier->status === 'inactive' ? ' marked inactive. It is hidden from new stock-ins.' : ' is active again.'));
    }

    public function archive(Supplier $supplier)
    {
        $supplier->update(['archived_at' => now()]);
        Activity::log('supplier', "Archived supplier {$supplier->supplier_name}");

        return back()->with('ok', "{$supplier->supplier_name} archived.");
    }

    public function restore(Supplier $supplier)
    {
        $supplier->update(['archived_at' => null]);

        return back()->with('ok', "{$supplier->supplier_name} restored.");
    }

    private function validated(Request $request, ?Supplier $supplier = null): array
    {
        if ($request->input('location') === 'Others') {
            $request->merge(['location' => trim((string) $request->input('location_other'))]);
        }
        if ($supplier && ! $request->has('supplier_name')) {
            $request->merge(['supplier_name' => $supplier->supplier_name, 'status' => $supplier->status]);
        }
        if ($request->has('contact_last_name') || $request->has('contact_first_name')) {
            $last = trim((string) $request->input('contact_last_name'));
            $first = trim((string) $request->input('contact_first_name'));
            $request->merge(['contact_person' => $last !== '' && $first !== '' ? $last.', '.$first : trim($last.' '.$first)]);
        }
        $phone = trim((string) $request->input('phone'));
        $request->merge(['phone' => (str_starts_with($phone, '+') ? '+' : '').preg_replace('/\D/', '', $phone)]);

        $data = $request->validate([
            'supplier_name' => ['required', 'string', 'max:120'],
            'contact_last_name' => ['nullable', 'string', 'max:80'],
            'contact_first_name' => ['nullable', 'string', 'max:80'],
            'contact_person' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^[0-9 +()-]{7,20}$/'],
            'email' => ['required', 'email', 'max:120'],
            'messenger' => ['nullable', 'string', 'max:120'],
            'location' => ['required', 'string', 'max:80'],
            'status' => ['required', 'in:active,inactive'],
        ], ['*.required' => 'Fill in the supplier name, contact last name and first name, phone number, email and location.', 'contact_person.required' => 'Enter the contact last name and first name.', 'phone.regex' => 'Enter a valid phone number.', 'email.email' => 'Enter a valid email address.']);
        unset($data['contact_last_name'], $data['contact_first_name']);

        return $data;
    }
}
