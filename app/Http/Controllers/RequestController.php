<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\PaymentReference;
use App\Models\RepairCancellation;
use App\Models\Supplier;
use App\Models\WarrantyClaim;
use App\Support\Activity;
use App\Support\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Staff answers to customer requests from the portal. */
class RequestController extends Controller
{
    public function confirmBooking(Booking $booking)
    {
        $this->checkBranch($booking->branch_id);
        $booking->update(['status' => 'confirmed', 'handled_by' => auth()->id()]);
        Activity::log('booking', "Confirmed booking {$booking->booking_no}", $booking->branch_id);

        return back()->with('ok', "{$booking->booking_no} confirmed. The customer sees it in their portal.");
    }

    public function declineBooking(Request $request, Booking $booking)
    {
        $this->checkBranch($booking->branch_id);
        $data = $request->validate(['decline_reason' => ['required', 'string', 'max:500']], ['decline_reason.required' => 'Enter the reason for declining this request.']);
        $booking->update(['status' => 'declined', 'decline_reason' => $data['decline_reason'], 'handled_by' => auth()->id()]);
        Activity::log('booking', "Declined booking {$booking->booking_no}", $booking->branch_id);

        return back()->with('ok', "{$booking->booking_no} declined.");
    }

    /** Close (delete) a booking request from the system. */
    public function closeBooking(Booking $booking)
    {
        $this->checkBranch($booking->branch_id);
        $no = $booking->booking_no;
        $booking->delete();
        Activity::log('booking', "Closed booking {$no}", $booking->branch_id);

        return back()->with('ok', "{$no} closed and removed.");
    }

    public function closeCancellation(RepairCancellation $cancellation)
    {
        $this->checkBranch($cancellation->branch_id);
        $cancellation->delete();

        return back()->with('ok', 'Cancellation request closed.');
    }

    /** Owner approves: the cancel request is approved and the repair itself is cancelled (removed) from the system. */
    public function approveCancellation(Request $request, RepairCancellation $cancellation)
    {
        abort_unless($request->user()?->isOwner(), 403);
        $this->checkBranch($cancellation->branch_id);
        abort_unless($cancellation->status === 'pending', 422, 'Only a waiting cancellation request can be approved.');

        $data = $request->validate(['decision_note' => ['nullable', 'string', 'max:500']]);
        $repair = $cancellation->repair;
        $no = $repair?->repair_no ?? 'Repair';

        DB::transaction(function () use ($cancellation, $repair, $data, $no) {
            if ($repair) {
                // Return stock only for parts that were actually deducted.
                if ($repair->parts_deducted) {
                    foreach ($repair->parts()->with('part')->get() as $used) {
                        if ($used->part) {
                            Stock::move($used->part, 'return', (int) $used->quantity, [
                                'repair_record_id' => $repair->id,
                                'notes' => "Returned: {$no} cancelled",
                            ]);
                        }
                    }
                }
                $repair->delete();
                Activity::log('repair', "Cancelled {$no} (approved cancellation request)", $repair->branch_id);
            }

            $cancellation->update([
                'status' => 'approved',
                'decision_note' => $data['decision_note'] ?? null,
                'handled_by' => auth()->id(),
            ]);
        });

        return back()->with('ok', "Cancellation approved. Repair {$no} is cancelled and removed.");
    }

    /** Owner declines: the repair stays active. The shop note is shown to the customer. */
    public function declineCancellation(Request $request, RepairCancellation $cancellation)
    {
        abort_unless($request->user()?->isOwner(), 403);
        $this->checkBranch($cancellation->branch_id);
        abort_unless($cancellation->status === 'pending', 422, 'Only a waiting cancellation request can be declined.');

        $data = $request->validate(['decision_note' => ['nullable', 'string', 'max:500']]);
        $cancellation->update([
            'status' => 'declined',
            'decision_note' => $data['decision_note'] ?? null,
            'handled_by' => auth()->id(),
        ]);
        Activity::log('repair', "Declined cancellation request for {$cancellation->repair?->repair_no}", $cancellation->branch_id);

        return back()->with('ok', 'Cancellation request declined. The repair stays active.');
    }

    public function approveClaim(Request $request, WarrantyClaim $claim)
    {
        $this->checkBranch($claim->branch_id);
        $claim->update(['status' => 'approved', 'decision_note' => $request->input('decision_note'), 'handled_by' => auth()->id()]);
        Activity::log('warranty', "Approved claim {$claim->claim_no}", $claim->branch_id);

        return back()->with('ok', "{$claim->claim_no} approved. The customer sees it in their portal.");
    }

    public function rejectClaim(Request $request, WarrantyClaim $claim)
    {
        $this->checkBranch($claim->branch_id);
        $claim->update(['status' => 'rejected', 'decision_note' => $request->input('decision_note'), 'handled_by' => auth()->id()]);
        Activity::log('warranty', "Rejected claim {$claim->claim_no}", $claim->branch_id);

        return back()->with('ok', "{$claim->claim_no} rejected.");
    }

    /** List all warranty claims so staff can record RMA details. */
    public function claims(Request $request)
    {
        $branchId = $this->branchId();
        $claims = WarrantyClaim::with(['customer', 'repair.items.gadget', 'branch', 'supplier'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest()->get();
        $suppliers = Supplier::orderBy('supplier_name')->get();

        return view('requests.claims', compact('claims', 'suppliers', 'branchId'));
    }

    /** Record supplier RMA details for a warranty claim. */
    public function setRma(Request $request, WarrantyClaim $claim)
    {
        $this->checkBranch($claim->branch_id);
        $data = $request->validate([
            'rma_no' => ['nullable', 'string', 'max:80'],
            'supplier_id' => ['nullable', Rule::exists('suppliers', 'id')],
            'rma_status' => ['required', 'in:none,requested,shipped,received,closed'],
        ], ['rma_status.required' => 'Choose an RMA status.']);
        $claim->update([
            'rma_no' => $data['rma_no'] ?? null,
            'supplier_id' => $data['supplier_id'] ?? null,
            'rma_status' => $data['rma_status'],
        ]);
        Activity::log('warranty', "Updated RMA for claim {$claim->claim_no}", $claim->branch_id);

        return back()->with('ok', "RMA details saved for {$claim->claim_no}.");
    }

    public function rejectReference(PaymentReference $reference)
    {
        $this->checkBranch($reference->repair->branch_id);
        $reference->update(['status' => 'rejected', 'verified_by' => auth()->id(), 'verified_at' => now()]);

        return back()->with('ok', 'Reference marked as not found. The customer can send another one.');
    }
}
