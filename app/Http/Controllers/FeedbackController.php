<?php

namespace App\Http\Controllers;

use App\Models\Feedback;
use App\Models\RepairRecord;
use Illuminate\Http\Request;

class FeedbackController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Feedback::with(['user', 'customer', 'repair', 'repliedBy'])->latest();

        if (! $user->isOwner() && ! $user->isEmployee()) {
            // customers see only their own
            $query->where('user_id', $user->id);
        }

        if ($type = $request->input('type')) {
            if (in_array($type, Feedback::TYPES, true)) {
                $query->where('type', $type);
            }
        }

        $feedbacks = $query->paginate(15)->withQueryString();

        return view('feedbacks.index', compact('feedbacks', 'type'));
    }

    public function create()
    {
        $repairs = auth()->user()->isCustomer()
            ? RepairRecord::where('customer_id', auth()->user()->customer?->id)->latest()->get()
            : collect();

        return view('feedbacks.create', compact('repairs'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:inquiry,feedback,complaint'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:2000'],
            'repair_record_id' => ['nullable', 'exists:repair_records,id'],
        ]);

        $user = $request->user();
        $customer = $user->customer ?? null;

        Feedback::create([
            'user_id' => $user->id,
            'customer_id' => $customer?->id,
            'repair_record_id' => $data['repair_record_id'] ?? null,
            'type' => $data['type'],
            'rating' => $data['rating'] ?? null,
            'subject' => $data['subject'] ?? null,
            'message' => $data['message'],
            'status' => 'open',
        ]);

        return redirect()->route('feedbacks.index')->with('ok', 'Feedback submitted. Thank you.');
    }

    public function show(Feedback $feedback)
    {
        $this->authorizeView($feedback);

        return view('feedbacks.show', compact('feedback'));
    }

    public function acknowledge(Request $request, Feedback $feedback)
    {
        abort_unless($request->user()->isOwner() || $request->user()->isEmployee(), 403);

        $feedback->update([
            'status' => 'acknowledged',
            'replied_by' => $request->user()->id,
            'replied_at' => now(),
        ]);

        return back()->with('ok', 'Feedback acknowledged.');
    }

    public function reply(Request $request, Feedback $feedback)
    {
        abort_unless($request->user()->isOwner() || $request->user()->isEmployee(), 403);

        $data = $request->validate([
            'reply' => ['required', 'string', 'max:2000'],
            'status' => ['required', 'in:open,replied,closed'],
        ]);

        $feedback->update([
            'reply' => $data['reply'],
            'status' => $data['status'],
            'replied_by' => $request->user()->id,
            'replied_at' => now(),
        ]);

        return back()->with('ok', 'Reply saved.');
    }

    private function authorizeView(Feedback $feedback): void
    {
        $user = auth()->user();
        if ($user->isOwner() || $user->isEmployee()) {
            return;
        }
        abort_unless($feedback->user_id === $user->id, 403);
    }
}
