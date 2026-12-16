<?php

namespace App\Http\Controllers\Portal;

use App\Models\Branch;
use App\Models\WarrantyClaim;
use App\Support\Numbers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WarrantyController extends PortalController
{
    public function index()
    {
        $customer = $this->customer();
        $repairs = $customer->repairs()->with(['items.gadget', 'items.service'])->where('payment_status', 'paid')->latest('released_at')->get();
        $covered = $repairs->filter(fn ($r) => $r->warranty_state === 'active');

        return view('portal.warranty', [
            'repairs' => $repairs,
            'covered' => $covered,
            'expired' => $repairs->where('warranty_state', 'expired')->count(),
            'claims' => $customer->claims()->with('repair')->latest()->get(),
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $customer = $this->customer();
        $data = $request->validate([
            'repair_record_id' => ['required', Rule::exists('repair_records', 'id')->where('customer_id', $customer->id)],
            'issue' => ['required', 'string', 'max:500'],
            'branch_id' => ['required', 'exists:branches,id'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ], ['issue.required' => 'Describe what\'s wrong so the technician knows what to check.']);

        $repair = $customer->repairs()->with('items')->findOrFail($data['repair_record_id']);
        abort_unless($repair->warranty_state === 'active', 422, 'This repair is not covered by warranty.');

        $claim = DB::transaction(fn () => WarrantyClaim::create([
            'claim_no' => Numbers::claim(), 'customer_id' => $customer->id,
            'repair_record_id' => $data['repair_record_id'], 'issue' => $data['issue'], 'branch_id' => $data['branch_id'],
            'photo_path' => $request->hasFile('photo') ? $request->file('photo')->store('claims', 'public') : null,
        ]));

        return back()->with('ok', "Claim {$claim->claim_no} sent. Bring the gadget and receipt to the branch.");
    }
}
