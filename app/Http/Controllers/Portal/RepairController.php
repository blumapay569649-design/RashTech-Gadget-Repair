<?php

namespace App\Http\Controllers\Portal;

use App\Models\RepairRecord;
use Illuminate\Http\Request;

class RepairController extends PortalController
{
    public function index(Request $request)
    {
        // Include soft-deleted repairs so a customer can still see a repair that was cancelled by the shop.
        // Only keep soft-deleted repairs that have an approved cancellation; drop repairs deleted for other reasons.
        $q = $this->customer()->repairs()->withTrashed()->with(['items.gadget', 'items.service', 'parts.part', 'branch', 'technician', 'transaction.branch', 'transaction.customer', 'transaction.user', 'cancellations'])->latest('date_received');
        $q->where(function ($w) {
            $w->whereNull('deleted_at')
              ->orWhereHas('cancellations', fn ($c) => $c->where('status', 'approved'));
        });

        if ($s = trim((string) $request->input('q'))) {
            $q->where(fn ($w) => $w->whereLike('repair_no', "%{$s}%")->orWhereHas('items.gadget', fn ($g) => $g->whereLike('brand', "%{$s}%")->orWhereLike('model', "%{$s}%")));
        }
        match ($request->input('status')) {
            'active' => $q->whereNull('deleted_at')->where('payment_status', 'unpaid'),
            'done' => $q->whereNull('deleted_at')->where('payment_status', 'paid'),
            default => null,
        };
        $repairs = $q->get();
        $selected = $repairs->firstWhere('id', $request->integer('r')) ?? $repairs->first();

        return view('portal.repairs', compact('repairs', 'selected'));
    }

    /** Customer asks to cancel a repair and gives the reason. The shop sees it under Repairs > Customer requests > Cancel. */
    public function cancelRequest(Request $request, RepairRecord $repair)
    {
        abort_unless($repair->customer_id === $this->customer()->id, 403);
        abort_if($repair->payment_status === 'paid', 422, 'A paid repair cannot be cancelled.');
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => 'Tell the shop why you want to cancel this repair.']);
        if ($repair->cancellations()->where('status', 'pending')->exists()) {
            return back()->with('ok', 'Cancellation request sent. The shop will review it.');
        }
        if ($repair->trashed() && $repair->cancellations()->where('status', 'approved')->exists()) {
            abort(422, 'This repair is already cancelled.');
        }
        $repair->cancellations()->create([
                'customer_id' => $this->customer()->id, 'branch_id' => $repair->branch_id,
                'reason' => $data['reason'],
            ]);

        return back()->with('ok', 'Cancellation request sent. The shop will review it.');
    }
}
