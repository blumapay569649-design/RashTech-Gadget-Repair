<?php

namespace App\Http\Controllers\Portal;

use App\Models\Branch;

class HomeController extends PortalController
{
    public function index()
    {
        $customer = $this->customer();
        $repairs = $customer->repairs()->with(['items.gadget', 'items.service', 'branch', 'technician', 'references'])->latest('date_received')->get();
        $active = $repairs->where('payment_status', 'unpaid');
        $current = $active->sortByDesc('date_received')->first();
        $bookings = $customer->bookings()->with('branch')->latest()->get();
        $claims = $customer->claims()->with('repair')->latest()->get();
        $warranties = $repairs->filter(fn ($r) => $r->warranty_state === 'active');

        // Latest updates: newest first
        $updates = collect();
        foreach ($repairs->take(6) as $r) {
            $text = match ($r->stage) {
                'received' => 'received at '.$r->branch->name.' and waiting for a technician.',
                'repair' => 'your '.$r->gadget_summary.' is being repaired. Estimated completion '.fmt_date($r->estimated_completion).'.',
                'unpaid' => 'repair completed. Pay '.peso($r->total_amount).' and pick it up.',
                'paid' => 'paid and picked up. Thank you!',
            };
            $updates->push(['when' => $r->updated_at, 'dot' => stage_pill($r->stage), 'text' => $r->repair_no.' · '.$text]);
            foreach ($r->references as $ref) {
                $updates->push(['when' => $ref->updated_at, 'dot' => $ref->status === 'pending' ? 'pill-amber' : 'pill-blue', 'text' => 'GCash reference '.$ref->reference_no.match ($ref->status) { 'pending' => ' sent. Waiting for the shop to check it.', 'verified' => ' verified by the shop.', default => ' was not found. Please check the number and send it again.' }]);
            }
        }
        foreach ($bookings->take(4) as $b) {
            $updates->push(['when' => $b->updated_at, 'dot' => $b->status === 'pending' ? 'pill-amber' : ($b->status === 'confirmed' ? 'pill-blue' : 'pill-gray'),
                'text' => $b->booking_no.' · '.$b->brand.' '.$b->model.' booking '.match ($b->status) {
                    'pending' => 'is waiting for confirmation.',
                    'confirmed' => 'is confirmed. Bring it to '.$b->branch->name.' on '.$b->preferred_date->format('D, M j').' ('.strtolower($b->time_slot).').',
                    'declined' => 'was declined: '.$b->decline_reason,
                    'converted' => 'became a repair record.',
                    default => 'was cancelled.',
                }]);
        }
        foreach ($claims->take(3) as $c) {
            $updates->push(['when' => $c->updated_at, 'dot' => $c->status === 'pending' ? 'pill-amber' : 'pill-blue', 'text' => $c->claim_no.' · warranty claim for '.$c->repair->repair_no.' '.match ($c->status) { 'pending' => 'is waiting for inspection.', 'approved' => 'was approved. Bring the gadget to the branch.', default => 'was not approved: '.$c->decision_note }]);
        }

        return view('portal.home', [
            'customer' => $customer,
            'current' => $current,
            'activeCount' => $active->count(),
            'due' => $active->where('status', 'completed')->sum('total_amount'),
            'pendingBookings' => $bookings->where('status', 'pending')->count(),
            'warranties' => $warranties,
            'updates' => $updates->sortByDesc('when')->take(8)->values(),
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
