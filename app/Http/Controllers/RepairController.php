<?php

namespace App\Http\Controllers;

use App\Mail\RepairStatusUpdated;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Gadget;
use App\Models\RepairCancellation;
use App\Models\RepairItem;
use App\Models\RepairPart;
use App\Models\RepairRecord;
use App\Models\RepairService;
use App\Models\ServicePrice;
use App\Models\SparePart;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Activity;
use App\Support\Numbers;
use App\Support\Sms;
use App\Support\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RepairController extends Controller
{
    public function index(Request $request)
    {
        $base = RepairRecord::forBranch($this->branchId());

        // Date received range
        $range = $request->input('range', 'all');
        $from = match ($range) {
            'today' => today(), 'week' => now()->startOfWeek(), 'month' => now()->startOfMonth(),
            'quarter' => now()->startOfQuarter(), 'year' => now()->startOfYear(), default => null,
        };
        if ($from) {
            $base->where('date_received', '>=', $from);
        }
        if ($q = trim((string) $request->input('q'))) {
            $base->where(function ($w) use ($q) {
                $w->whereLike('repair_no', "%{$q}%")
                    ->orWhereHas('customer', fn ($c) => $c->whereLike('last_name', "%{$q}%")->orWhereLike('first_name', "%{$q}%")->orWhereLike('contact_number', "%{$q}%")->orWhereLike('email', "%{$q}%"))
                    ->orWhereHas('items.gadget', fn ($g) => $g->whereLike('brand', "%{$q}%")->orWhereLike('model', "%{$q}%")->orWhereLike('type', "%{$q}%"))
                    ->orWhereHas('items', fn ($i) => $i->whereLike('reported_problem', "%{$q}%"));
            });
        }

        $stageFilter = function ($query, $stage) {
            return match ($stage) {
                'received' => $query->where('status', 'received'),
                'repair' => $query->where('status', 'in_repair'),
                'unpaid' => $query->where('status', 'completed')->where('payment_status', 'unpaid'),
                'paid' => $query->where('status', 'completed')->where('payment_status', 'paid'),
                default => $query,
            };
        };

        $stage = in_array($request->input('stage'), ['received', 'repair', 'unpaid', 'paid']) ? $request->input('stage') : 'all';
        $tabs = collect(['all' => 'All', 'received' => 'Received', 'repair' => 'In repair', 'unpaid' => 'Waiting for payment', 'paid' => 'Completed'])
            ->map(fn ($label, $key) => ['label' => $label, 'count' => $stageFilter(clone $base, $key)->count()]);

        $list = $stageFilter(clone $base, $stage);

        // Quick filter for loss-making repairs.
        if ($request->input('profit') === 'losses') {
            $list->whereRaw('total_amount < labor_cost + COALESCE((SELECT SUM(rp.unit_cost * rp.quantity) FROM repair_parts rp WHERE rp.repair_record_id = repair_records.id), 0)');
        }

        // Quick filter for late repairs.
        if ($request->boolean('late')) {
            $list->whereIn('status', ['received', 'in_repair'])->whereDate('estimated_completion', '<', today());
        }

        // Sorting.
        $sort = in_array($request->input('sort'), ['date', 'amount', 'profit']) ? $request->input('sort') : 'date';
        $dir = $request->input('dir') === 'asc' ? 'asc' : 'desc';
        if ($sort === 'amount') {
            $list->orderBy('total_amount', $dir);
        } elseif ($sort === 'profit') {
            $list->orderByRaw('(total_amount - labor_cost - COALESCE((SELECT SUM(rp.unit_cost * rp.quantity) FROM repair_parts rp WHERE rp.repair_record_id = repair_records.id), 0)) '.$dir);
        } else {
            $list->latest('date_received');
        }

        $repairs = $list->with(['customer', 'items.gadget', 'items.service', 'parts'])
            ->paginate(5)->withQueryString();

        $profitFilter = $request->input('profit') === 'losses' ? 'losses' : 'all';
        $lateFilter = $request->boolean('late');
        $lateCount = $base->whereIn('status', ['received', 'in_repair'])->whereDate('estimated_completion', '<', today())->count();

        // Customer requests table: booking requests, plus repair cancellation requests.
        $branchId = $this->branchId();
        $bookings = Booking::with(['customer', 'branch'])->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->latest()->get();
        $cancels = RepairCancellation::with(['customer', 'repair.items.gadget', 'branch'])->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->latest()->get();
        $requestTab = in_array($request->input('rtab'), ['all', 'approve', 'decline', 'cancel'], true) ? $request->input('rtab') : 'all';
        $requestCounts = [
            'all' => $bookings->count() + $cancels->count(),
            'approve' => $bookings->whereIn('status', ['confirmed', 'converted'])->count() + $cancels->where('status', 'approved')->count(),
            'decline' => $bookings->where('status', 'declined')->count() + $cancels->where('status', 'declined')->count(),
            'cancel' => $bookings->where('status', 'cancelled')->count() + $cancels->where('status', 'pending')->count(),
        ];
        $shownBookings = match ($requestTab) {
            'approve' => $bookings->whereIn('status', ['confirmed', 'converted'])->values(),
            'decline' => $bookings->where('status', 'declined')->values(),
            'cancel' => $bookings->where('status', 'cancelled')->values(),
            default => $bookings->values(),
        };
        $shownCancels = match ($requestTab) {
            'all' => $cancels->values(),
            'cancel' => $cancels->where('status', 'pending')->values(),
            'approve' => $cancels->where('status', 'approved')->values(),
            'decline' => $cancels->where('status', 'declined')->values(),
            default => collect(),
        };

        return view('repairs.index', compact('repairs', 'tabs', 'stage', 'range', 'requestTab', 'requestCounts', 'shownBookings', 'shownCancels', 'lateCount', 'profitFilter', 'lateFilter', 'sort', 'dir'));
    }

    public function create(Request $request)
    {
        $user = $request->user();
        $branches = $user->isOwner() ? Branch::where('is_active', true)->orderBy('name')->get() : Branch::whereKey($user->branch_id)->get();
        $booking = $request->filled('booking') ? Booking::with('customer')->find($request->integer('booking')) : null;
        if ($booking) {
            $this->checkBranch($booking->branch_id);
        }
        $services = RepairService::where('is_active', true)->with('prices')->orderBy('service_name')->get();

        return view('repairs.create', [
            'customers' => Customer::with('user')->withCount('repairs')->orderBy('last_name')->orderBy('first_name')->get(['id', 'user_id', 'last_name', 'first_name', 'contact_number', 'email']),
            'preselected' => $booking?->customer_id ?? ($request->integer('customer') ?: null),
            'booking' => $booking,
            'branches' => $branches,
            'defaultBranch' => $booking?->branch_id ?? $user->branch_id ?? $this->branchId() ?? $branches->first()?->id,
            'technicians' => User::where('role', 'employee')->where('status', 'active')->orderBy('last_name')->get(['id', 'last_name', 'first_name', 'branch_id']),
            'services' => $services,
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $owner = $user->isOwner();
        if (! $owner) {
            $request->merge(['branch_id' => $user->branch_id]);
        }
        $request->merge([
            'new_contact_number' => preg_replace('/\D/', '', (string) $request->input('new_contact_number')),
            'new_email' => Str::lower(trim((string) $request->input('new_email'))),
        ]);
        $items = $request->input('items', []);
        foreach ($items as $i => $item) {
            if (isset($item['price'])) {
                $items[$i]['price'] = preg_replace('/[^0-9.]/', '', (string) $item['price']);
            }
        }
        $request->merge(['items' => $items]);

        $data = $request->validate([
            'customer_mode' => ['required', 'in:existing,new'],
            'customer_id' => ['required_if:customer_mode,existing', 'nullable', 'exists:customers,id'],
            'new_last_name' => ['required_if:customer_mode,new', 'nullable', 'string', 'max:80'],
            'new_first_name' => ['required_if:customer_mode,new', 'nullable', 'string', 'max:80'],
            'new_contact_number' => ['required_if:customer_mode,new', 'nullable', 'regex:/^09\d{9}$/'],
            'new_email' => ['required_if:customer_mode,new', 'nullable', 'email', 'unique:customers,email', 'unique:users,email'],
            'branch_id' => ['required', 'exists:branches,id'],
            'date_received' => ['required', 'date', 'before_or_equal:today'],
            'estimated_completion' => ['required', 'date', 'after_or_equal:date_received'],
            'labor_cost' => ['nullable', 'numeric', 'min:0'],
            'user_id' => [$owner ? 'nullable' : 'required', Rule::exists('users', 'id')->where('role', 'employee')->where('branch_id', $request->input('branch_id'))],
            'booking_id' => ['nullable', 'exists:bookings,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.type' => ['required', 'string', 'max:50'],
            'items.*.brand' => ['required', 'string', 'max:80'],
            'items.*.model' => ['required', 'string', 'max:80'],
            'items.*.reported_problem' => ['required', 'string', 'max:500'],
            'items.*.repair_service_id' => ['required', 'exists:repair_services,id'],
            'items.*.price' => [$owner ? 'required' : 'nullable', 'numeric', 'min:1'],
            'items.*.warranty' => [$owner ? 'required' : 'nullable', Rule::in(array_keys(RepairService::WARRANTIES))],
        ], [
            'customer_id.required_if' => 'Pick a customer from the list, or switch to "New customer".',
            'new_contact_number.regex' => 'Use an 11-digit contact number starting with 09.',
            'new_email.unique' => 'This email is already used. Pick the customer under "Existing customer".',
            'items.required' => 'Add at least one gadget.',
            'user_id.required' => 'Choose who handles the repair.',
            'user_id.exists' => 'Choose an employee from the selected branch.',
            'items.*.price.required' => 'Enter the price for every gadget.',
            'items.*.warranty.required' => 'Choose the warranty for every gadget.',
            'estimated_completion.after_or_equal' => 'Estimated completion cannot be before the date received.',
        ]);

        $repair = DB::transaction(function () use ($data, $user, $owner) {
            if ($data['customer_mode'] === 'existing') {
                $customer = Customer::findOrFail($data['customer_id']);
            } else {
                // New customer: also make their portal account
                $account = User::create([
                    'last_name' => $data['new_last_name'], 'first_name' => $data['new_first_name'],
                    'username' => Str::lower(Str::before($data['new_email'], '@')).random_int(100, 999),
                    'email' => $data['new_email'], 'phone' => $data['new_contact_number'],
                    'password' => Str::password(16), 'role' => 'customer',
                ]);
                $customer = Customer::create([
                    'user_id' => $account->id, 'last_name' => $data['new_last_name'], 'first_name' => $data['new_first_name'],
                    'contact_number' => $data['new_contact_number'], 'email' => $data['new_email'],
                ]);
            }

            $repair = RepairRecord::create([
                'repair_no' => Numbers::repair(),
                'customer_id' => $customer->id,
                'branch_id' => $data['branch_id'],
                'user_id' => $owner ? ($data['user_id'] ?? $user->id) : $data['user_id'],
                'created_by' => $user->id,
                'status' => 'received',
                'payment_status' => 'unpaid',
                'date_received' => Carbon::parse($data['date_received'])->setTimeFrom(now()),
                'estimated_completion' => $data['estimated_completion'],
                'labor_cost' => $data['labor_cost'] ?? 0,
            ]);

            foreach ($data['items'] as $item) {
                $gadget = Gadget::firstOrCreate(
                    ['customer_id' => $customer->id, 'brand' => trim($item['brand']), 'model' => trim($item['model'])],
                    ['type' => trim($item['type'])]
                );
                $service = RepairService::find($item['repair_service_id']);
                if ($owner && ! $service->isDiagnosis()) {
                    // The owner's price and warranty are saved to the price list for this model
                    $days = RepairService::WARRANTIES[$item['warranty']];
                    ServicePrice::updateOrCreate(
                        ['repair_service_id' => $service->id, 'brand' => $gadget->brand, 'model' => $gadget->model],
                        ['price' => $item['price'], 'warranty_days' => $days]
                    );
                    $fee = (float) $item['price'];
                } else {
                    $saved = $service->priceFor($gadget->brand, $gadget->model);
                    $fee = $saved['price'] ?? 0; // 0 = "To be priced" by the owner
                    $days = $saved['warranty_days'] ?? 0;
                }
                RepairItem::create([
                    'repair_record_id' => $repair->id, 'gadget_id' => $gadget->id, 'repair_service_id' => $service->id,
                    'reported_problem' => $item['reported_problem'], 'service_fee' => $fee, 'warranty_days' => $days,
                ]);
            }
            $repair->recalculate();

            if (! empty($data['booking_id'])) {
                Booking::whereKey($data['booking_id'])->update(['status' => 'converted', 'repair_record_id' => $repair->id, 'handled_by' => $user->id]);
            }
            Activity::log('repair', "Created {$repair->repair_no} for {$customer->full_name}", $repair->branch_id);

            return $repair;
        });

        return redirect()->route('repairs.show', $repair)->with('ok', "Repair {$repair->repair_no} saved. Status: Received.");
    }

    public function show(RepairRecord $repair)
    {
        $this->checkBranch($repair->branch_id);
        $repair->load(['customer', 'technician', 'branch', 'creator', 'starter', 'completer', 'items.gadget', 'items.service', 'parts.part.supplier', 'parts.addedBy', 'transaction.user']);
        $partsLog = StockMovement::with('user')->where('repair_record_id', $repair->id)->where('movement_type', 'used')->get()->keyBy(fn ($m) => $m->spare_part_id.'|'.abs($m->quantity));

        // Parts that fit this gadget (same brand/model or any gadget) are listed first
        $gadget = $repair->items->first()?->gadget;
        $parts = SparePart::with('supplier')->where('branch_id', $repair->branch_id)->orderBy('ref_code')->get();
        $fits = fn ($p) => (! $p->compatible_brand && ! $p->compatible_model)
            || (strcasecmp((string) $p->compatible_brand, (string) $gadget?->brand) === 0 && (! $p->compatible_model || strcasecmp($p->compatible_model, (string) $gadget?->model) === 0));

        return view('repairs.show', [
            'repair' => $repair,
            'fitParts' => $parts->filter($fits)->values(),
            'otherParts' => $parts->reject($fits)->values(),
            'partsLog' => $partsLog,
            'pendingRef' => $repair->references()->where('status', 'pending')->latest()->first(),
            'technicians' => User::where('role', 'employee')->where('status', 'active')->when($repair->branch_id, fn ($q) => $q->where('branch_id', $repair->branch_id))->orderBy('last_name')->get(),
        ]);
    }

    public function print(RepairRecord $repair)
    {
        $this->checkBranch($repair->branch_id);
        $repair->load(['customer', 'technician', 'branch', 'items.gadget', 'items.service', 'parts.part']);

        return view('repairs.print', compact('repair'));
    }

    /** Received -> In repair -> Completed. Payment is recorded on the payment page. */
    public function advance(RepairRecord $repair)
    {
        $this->checkBranch($repair->branch_id);
        $next = ['received' => 'in_repair', 'in_repair' => 'completed'][$repair->status] ?? null;
        abort_unless($next, 422, 'This repair is already completed.');

        DB::transaction(function () use ($repair, $next) {
            $repair->status = $next;
            if ($next === 'in_repair') {
                $repair->started_at = now();
                $repair->started_by = auth()->id();
            } else {
                $repair->date_completed = now();
                $repair->completed_by = auth()->id();
                // Deferred stock deduction: deduct parts now that the repair is completed.
                if (! $repair->parts_deducted) {
                    foreach ($repair->parts()->with('part')->get() as $used) {
                        if ($used->part) {
                            Stock::move($used->part, 'used', -(int) $used->quantity, [
                                'repair_record_id' => $repair->id,
                                'notes' => 'Used in '.$repair->repair_no,
                            ]);
                        }
                    }
                    $repair->parts_deducted = true;
                }
            }
            $repair->save();
        });
        Activity::log('status', "{$repair->repair_no} moved to ".RepairRecord::STEPS[$next], $repair->branch_id);

        // Notify the customer by email when the status changes (queued).
        // A mail failure must not break the status change.
        if ($repair->customer && $repair->customer->email) {
            try {
                Mail::to($repair->customer->email)->queue(
                    new RepairStatusUpdated(
                        $repair->customer->first_name,
                        $repair->repair_no,
                        RepairRecord::STEPS[$next],
                    )
                );
            } catch (\Throwable $e) {
                Log::warning('Repair status email failed: '.$e->getMessage(), ['repair_no' => $repair->repair_no]);
            }
        }
        // Optional SMS alert (no-op when SMS_ENABLED is false).
        if ($repair->customer && $repair->customer->contact_number) {
            Sms::send(
                $repair->customer->contact_number,
                "RashTech: your repair {$repair->repair_no} is now ".RepairRecord::STEPS[$next].'.'
            );
        }

        return back()->with('ok', $next === 'completed'
            ? 'Marked as completed. It now waits for payment before release.'
            : 'Status changed to In repair. The customer sees it in My Repairs.');
    }

    /** Reassign the technician handling a repair. */
    public function assign(Request $request, RepairRecord $repair)
    {
        $this->checkBranch($repair->branch_id);
        $user = $request->user();
        $data = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where('role', 'employee')->where('status', 'active')],
        ], ['user_id.required' => 'Choose a technician.']);
        $tech = User::findOrFail($data['user_id']);
        abort_unless($user->isOwner() || $tech->branch_id === $repair->branch_id, 403, 'This technician belongs to another branch.');
        // Capacity limit: a technician may only hold N active repairs at once.
        $cap = (int) ($tech->repair_capacity ?: 5);
        $active = RepairRecord::whereIn('status', ['received', 'in_repair'])->where('user_id', $tech->id)->count();
        if ($repair->user_id !== $tech->id && $active >= $cap) {
            return back()->withErrors(['user_id' => "{$tech->full_name} already has {$active} active repairs (capacity {$cap})."]);
        }
        $repair->update(['user_id' => $tech->id]);
        Activity::log('repair', "{$repair->repair_no} assigned to {$tech->full_name}", $repair->branch_id);

        return back()->with('ok', "Assigned to {$tech->full_name}.");
    }

    /** Mobile-friendly technician job queue. */
    public function queue(Request $request)
    {
        $user = $request->user();
        $branchId = $user->isOwner() ? ($request->integer('branch') ?: null) : $user->branch_id;
        $repairs = RepairRecord::whereIn('status', ['received', 'in_repair'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($user->isEmployee(), fn ($q) => $q->where('user_id', $user->id))
            ->with(['customer', 'technician', 'items.gadget'])
            ->latest('date_received')->get();
        $branches = $user->isOwner() ? Branch::where('is_active', true)->orderBy('name')->get() : collect();

        return view('repairs.queue', compact('repairs', 'branches', 'branchId'));
    }

    /** Workload view: active repairs per technician. */
    public function workload(Request $request)
    {
        $user = $request->user();
        $branchId = $user->isOwner() ? ($request->integer('branch') ?: null) : $user->branch_id;
        $technicians = User::where('role', 'employee')->where('status', 'active')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('last_name')->get();
        $grouped = RepairRecord::whereIn('status', ['received', 'in_repair'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->selectRaw('user_id, status, count(*) as c')
            ->groupBy('user_id', 'status')
            ->get();
        $byTech = [];
        foreach ($grouped as $g) {
            $byTech[$g->user_id][$g->status] = (int) $g->c;
        }
        $rows = $technicians->map(fn ($t) => [
            'technician' => $t,
            'active' => (int) (($byTech[$t->id]['received'] ?? 0) + ($byTech[$t->id]['in_repair'] ?? 0)),
            'received' => (int) ($byTech[$t->id]['received'] ?? 0),
            'in_repair' => (int) ($byTech[$t->id]['in_repair'] ?? 0),
        ])->sortByDesc('active')->values();
        $unassigned = RepairRecord::whereIn('status', ['received', 'in_repair'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->whereNull('user_id')->count();
        $activeRepairs = RepairRecord::whereIn('status', ['received', 'in_repair'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->with(['customer', 'technician', 'branch'])
            ->latest('date_received')->get();
        $branches = $user->isOwner() ? Branch::where('is_active', true)->orderBy('name')->get() : collect();

        return view('repairs.workload', compact('rows', 'unassigned', 'branchId', 'branches', 'activeRepairs', 'technicians'));
    }

    /** Set the labor cost for a repair. */
    public function setLaborCost(Request $request, RepairRecord $repair)
    {
        $this->checkBranch($repair->branch_id);
        $data = $request->validate([
            'labor_cost' => ['required', 'numeric', 'min:0'],
        ], ['labor_cost.required' => 'Enter a labor cost.']);
        $repair->update(['labor_cost' => $data['labor_cost']]);
        Activity::log('repair', "{$repair->repair_no} labor cost set to ".number_format($data['labor_cost'], 2), $repair->branch_id);

        return back()->with('ok', 'Labor cost updated.');
    }

    public function estimate(Request $request, RepairRecord $repair)
    {
        $this->checkBranch($repair->branch_id);
        $data = $request->validate(['estimated_completion' => ['required', 'date', 'after_or_equal:'.$repair->date_received->toDateString()]]);
        $repair->update($data);

        return back()->with('ok', 'Estimated completion updated. The customer sees it in My Repairs.');
    }

    /** Use a spare part: lowers stock, adds it to the bill at the selling price. */
    public function addPart(Request $request, RepairRecord $repair)
    {
        $this->checkBranch($repair->branch_id);
        abort_if($repair->payment_status === 'paid', 422, 'This repair is already paid.');
        if ($repair->status === 'received') {
            return back()->withErrors(['spare_part_id' => 'Start the repair first, then log parts.']);
        }

        $data = $request->validate([
            'spare_part_id' => ['required', Rule::exists('spare_parts', 'id')->where('branch_id', $repair->branch_id)->whereNull('deleted_at')],
            'quantity' => ['required', 'integer', 'min:1'],
        ], ['quantity.min' => 'Quantity must be at least 1.', 'spare_part_id.required' => 'Choose a part.']);

        $added = DB::transaction(function () use ($data, $repair) {
            $part = SparePart::whereKey($data['spare_part_id'])->lockForUpdate()->firstOrFail();
            if ($part->stock_quantity < $data['quantity']) {
                throw ValidationException::withMessages([
                    'quantity' => "Only {$part->stock_quantity} left of {$part->part_name}.",
                ]);
            }
            RepairPart::create([
                'repair_record_id' => $repair->id, 'spare_part_id' => $part->id, 'quantity' => $data['quantity'],
                'unit_price' => $part->selling_price, 'unit_cost' => $part->unit_cost, 'subtotal' => $part->selling_price * $data['quantity'], 'added_by' => auth()->id(),
            ]);
            $repair->recalculate();
            Activity::log('stock', "Reserved {$data['quantity']} × {$part->part_name} in {$repair->repair_no}", $repair->branch_id);

            return $part->fresh();
        });

        return back()->with('ok', "{$added->part_name} added to the bill ({$added->stock_quantity} in stock). ".peso($added->selling_price * $data['quantity']).' added to the bill.');
    }

    public function destroy(RepairRecord $repair)
    {
        $this->checkBranch($repair->branch_id);
        // Return stock only for parts that were actually deducted (completed repairs).
        if ($repair->parts_deducted) {
            foreach ($repair->parts()->with('part')->get() as $used) {
                if ($used->part) {
                    try {
                        Stock::move($used->part, 'return', (int) $used->quantity, [
                            'repair_record_id' => $repair->id,
                            'notes' => "Returned: {$repair->repair_no} removed",
                        ]);
                    } catch (\Throwable $e) {
                        // ignore
                    }
                }
            }
        }
        $repair->delete();
        Activity::log('repair', "Closed {$repair->repair_no}", $repair->branch_id);

        return back()->with('ok', "{$repair->repair_no} closed and removed.");
    }
}
