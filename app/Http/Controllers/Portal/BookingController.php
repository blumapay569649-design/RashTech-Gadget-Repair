<?php

namespace App\Http\Controllers\Portal;

use App\Models\Booking;
use App\Models\Branch;
use App\Support\Numbers;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BookingController extends PortalController
{
    public const PROBLEMS = ['Cracked screen', 'Battery drains', 'Won’t charge', 'No power', 'Water damage', 'Camera / lens', 'Something else'];

    public function create()
    {
        $sent = session('sent') ? Booking::with('branch')->find(session('sent')) : null;

        return view('portal.book', [
            'sent' => $sent,
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
            'bookings' => $this->customer()->bookings()->with('branch')->latest()->get(),
            'problems' => self::PROBLEMS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'gadget_type' => ['required', 'string', 'max:50'],
            'brand' => ['required', 'string', 'max:80'],
            'model' => ['required', 'string', 'max:80'],
            'problems' => ['array'],
            'problems.*' => [Rule::in(self::PROBLEMS)],
            'description' => ['required_without:problems', 'nullable', 'string', 'max:500'],
            'branch_id' => ['required', Rule::exists('branches', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'preferred_date' => ['required', 'date', 'after_or_equal:today', function ($attr, $value, $fail) {
                if (Carbon::parse($value)->isSunday()) {
                    $fail('The shop is closed on Sundays. Pick another day.');
                }
            }],
            'time_slot' => ['required', 'in:Morning,Afternoon'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ], [
            'gadget_type.required' => 'gadget type, brand and model', 'brand.required' => 'gadget type, brand and model', 'model.required' => 'gadget type, brand and model',
            'description.required_without' => 'what’s wrong with it', 'preferred_date.required' => 'a preferred date',
        ]);

        $booking = DB::transaction(fn () => Booking::create([
            'booking_no' => Numbers::booking(),
            'customer_id' => $this->customer()->id,
            'branch_id' => $data['branch_id'],
            'gadget_type' => $data['gadget_type'], 'brand' => $data['brand'], 'model' => $data['model'],
            'problem' => implode(', ', $data['problems'] ?? []) ?: 'Something else',
            'description' => $data['description'] ?? null,
            'photo_path' => $request->hasFile('photo') ? $request->file('photo')->store('bookings', 'public') : null,
            'preferred_date' => $data['preferred_date'],
            'time_slot' => $data['time_slot'],
        ]));

        return redirect()->route('portal.book')->with('sent', $booking->id);
    }

    public function cancel(Booking $booking)
    {
        abort_unless($booking->customer_id === $this->customer()->id, 403);
        abort_unless($booking->status === 'pending', 422, 'Only waiting requests can be cancelled.');
        $booking->update(['status' => 'cancelled']);

        return back()->with('ok', "{$booking->booking_no} cancelled.");
    }
}
