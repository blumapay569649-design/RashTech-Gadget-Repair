<?php

namespace App\Http\Controllers\Portal;

use App\Models\PaymentReference;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends PortalController
{
    public function index(Request $request)
    {
        $customer = $this->customer();
        $due = $customer->repairs()->where('payment_status', 'unpaid')->with(['items.gadget', 'items.service', 'parts.part', 'references'])->orderByRaw("CASE WHEN status = 'completed' THEN 0 ELSE 1 END")->oldest('date_received')->first();

        $q = Transaction::where('customer_id', $customer->id)->with(['repair.items.gadget', 'repair.items.service', 'repair.parts.part', 'branch', 'customer', 'user'])->latest('payment_date');
        if ($s = trim((string) $request->input('q'))) {
            $q->where(fn ($w) => $w->whereLike('receipt_no', "%{$s}%")->orWhereHas('repair', fn ($r) => $r->whereLike('repair_no', "%{$s}%")));
        }

        return view('portal.payments', [
            'due' => $due,
            'pendingRef' => $due?->references->where('status', 'pending')->first(),
            'receipts' => $q->paginate(5)->withQueryString(),
            'receipt' => $request->filled('receipt') ? Transaction::where('customer_id', $customer->id)->with(['repair.items.gadget', 'repair.items.service', 'repair.parts.part', 'branch', 'customer', 'user'])->find($request->integer('receipt')) : null,
        ]);
    }

    /** Customer sends a GCash reference. Staff check it, then record the payment. */
    public function reference(Request $request)
    {
        $customer = $this->customer();
        $data = $request->validate([
            'repair_record_id' => ['required', Rule::exists('repair_records', 'id')->where('customer_id', $customer->id)->where('payment_status', 'unpaid')],
            'reference_no' => ['required', 'regex:/^\d{13}$/'],
        ], ['reference_no.regex' => 'Enter the 13-digit reference number from your GCash receipt.']);

        $repair = $customer->repairs()->findOrFail($data['repair_record_id']);
        PaymentReference::where('repair_record_id', $repair->id)->where('status', 'pending')->update(['status' => 'rejected']);
        PaymentReference::create(['repair_record_id' => $repair->id, 'customer_id' => $customer->id, 'reference_no' => $data['reference_no'], 'amount' => $repair->total_amount]);

        return back()->with('ok', 'Reference sent. The shop will check it.');
    }
}
