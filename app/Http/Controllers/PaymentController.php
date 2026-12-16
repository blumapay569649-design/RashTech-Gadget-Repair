<?php

namespace App\Http\Controllers;

use App\Models\PaymentReference;
use App\Models\RepairRecord;
use App\Models\Transaction;
use App\Support\Activity;
use App\Support\Numbers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Record payment in 2 steps: pick a Completed · Unpaid repair, then cash or GCash. */
class PaymentController extends Controller
{
    public function create(Request $request)
    {
        $saved = $request->filled('saved') ? Transaction::with(['repair.items.gadget', 'repair.items.service', 'repair.parts.part', 'customer', 'branch'])->find($request->integer('saved')) : null;
        if ($saved) {
            $this->checkBranch($saved->branch_id);
        }
        $repair = $saved?->repair;
        $pendingRef = null;
        if (! $repair && $request->filled('repair')) {
            $repair = RepairRecord::with(['customer', 'items.gadget', 'items.service', 'parts.part', 'branch'])->findOrFail($request->integer('repair'));
            $this->checkBranch($repair->branch_id);
            if ($repair->stage !== 'unpaid') {
                return redirect()->route('repairs.show', $repair)->withErrors(['repair' => 'Only completed repairs that are not yet paid can be paid.']);
            }
            $pendingRef = $repair->references()->where('status', 'pending')->latest()->first();
        }

        $jobs = RepairRecord::forBranch($this->branchId())->with(['customer', 'items.gadget', 'items.service', 'parts'])
            ->where('status', 'completed')->where('payment_status', 'unpaid')->orderBy('date_completed')->get();

        return view('payments.create', ['jobs' => $jobs, 'repair' => $repair, 'pendingRef' => $pendingRef, 'saved' => $saved]);
    }

    public function store(Request $request)
    {
        $request->merge(['cash_received' => $request->filled('cash_received') ? preg_replace('/[^0-9.]/', '', (string) $request->input('cash_received')) : null]);
        $data = $request->validate([
            'repair_id' => ['required', 'exists:repair_records,id'],
            'payment_method' => ['required', 'in:cash,gcash'],
            'cash_received' => ['required_if:payment_method,cash', 'nullable', 'numeric', 'min:0'],
            'gcash_reference' => ['required_if:payment_method,gcash', 'nullable', 'regex:/^\d{13}$/'],
        ], ['gcash_reference.regex' => 'Enter the 13-digit GCash reference number.', 'gcash_reference.required_if' => 'Enter the 13-digit GCash reference number.', 'cash_received.required_if' => 'Enter the amount received.']);

        $txn = DB::transaction(function () use ($data, $request) {
            $repair = RepairRecord::whereKey($data['repair_id'])->lockForUpdate()->firstOrFail();
            $this->checkBranch($repair->branch_id);
            if ($repair->status !== 'completed' || $repair->payment_status === 'paid') {
                throw ValidationException::withMessages(['repair_id' => 'This repair is not waiting for payment.']);
            }
            $total = (float) $repair->total_amount;
            $cash = $data['payment_method'] === 'cash' ? (float) $request->input('cash_received') : null;
            if ($cash !== null && $cash < $total) {
                throw ValidationException::withMessages(['cash_received' => 'Amount received must be at least '.peso($total).'.']);
            }
            if ($repair->unpriced_count) {
                throw ValidationException::withMessages(['repair_id' => 'Set the price for every gadget in Services & Prices first.']);
            }

            $now = now();
            $txn = Transaction::create([
                'transaction_no' => Numbers::transaction(),
                'receipt_no' => Numbers::receipt(),
                'repair_record_id' => $repair->id,
                'customer_id' => $repair->customer_id,
                'branch_id' => $repair->branch_id,
                'user_id' => auth()->id(),
                'amount' => $total,
                'payment_method' => $data['payment_method'],
                'cash_received' => $cash,
                'change_amount' => $cash !== null ? $cash - $total : null,
                'gcash_reference' => $data['payment_method'] === 'gcash' ? $data['gcash_reference'] : null,
                'payment_date' => $now,
            ]);

            $days = (int) $repair->items()->max('warranty_days');
            $repair->update([
                'payment_status' => 'paid',
                'released_at' => $now,
                'warranty_until' => $days ? $now->copy()->addDays($days)->toDateString() : null,
            ]);

            PaymentReference::where('repair_record_id', $repair->id)->where('status', 'pending')
                ->update(['status' => $data['payment_method'] === 'gcash' ? 'verified' : 'rejected', 'verified_by' => auth()->id(), 'verified_at' => $now]);

            Activity::log('payment', "Recorded {$txn->receipt_no} ".peso($total)." ({$txn->method_label}) for {$repair->repair_no}", $repair->branch_id);

            return $txn;
        });

        if ($request->input('from') === 'detail') {
            return redirect()->route('repairs.show', $txn->repair_record_id)->with('ok', "Payment saved. Receipt {$txn->receipt_no}. The gadget can be released.");
        }

        return redirect()->route('payments.create', ['saved' => $txn->id])->with('ok', "Payment saved. Receipt {$txn->receipt_no}.");
    }
}
