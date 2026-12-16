<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\RepairRecord;
use App\Models\SparePart;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Support\Activity;
use App\Support\Numbers;
use App\Support\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $branchId = $this->branchId();
        $tab = $request->input('tab') === 'moves' ? 'moves' : 'parts';
        $all = SparePart::forBranch($branchId)->with('supplier')->orderBy('ref_code')->get();
        $categories = array_values(array_unique(array_merge(SparePart::CATEGORIES, $all->pluck('category')->all())));

        // Restock list: out of stock first, then low
        $alerts = $all->filter(fn ($p) => $p->stock_state !== 'ok')->sortBy(fn ($p) => [$p->stock_state === 'out' ? 0 : 1, $p->stock_quantity])->values();

        $s = mb_strtolower(trim((string) $request->input('q')));
        $parts = $moves = null;
        if ($tab === 'parts') {
            $level = $request->input('level', 'all');
            $list = $all->filter(function ($p) use ($s, $request, $level) {
                if ($s && ! str_contains(mb_strtolower($p->ref_code.' '.$p->part_name.' '.$p->category.' '.$p->compatible.' '.$p->supplier?->supplier_name), $s)) {
                    return false;
                }
                if ($request->filled('cat') && $p->category !== $request->input('cat')) {
                    return false;
                }

                return match ($level) { 'need' => $p->stock_state !== 'ok', 'ok', 'low', 'out' => $p->stock_state === $level, default => true };
            })->values();
            $parts = $this->paginate($list, 5, $request);
        } else {
            $q = StockMovement::with(['part', 'supplier', 'repair.customer', 'user'])->latest('movement_date')->latest('id');
            if ($branchId) {
                $q->where('branch_id', $branchId);
            }
            match ($request->input('kind')) { 'in' => $q->where('quantity', '>', 0), 'out' => $q->where('quantity', '<', 0), default => null };
            if ($s) {
                $q->where(fn ($w) => $w->whereHas('part', fn ($p) => $p->withTrashed()->whereLike('part_name', "%{$s}%")->orWhereLike('ref_code', "%{$s}%"))
                    ->orWhereHas('supplier', fn ($p) => $p->whereLike('supplier_name', "%{$s}%"))
                    ->orWhereHas('repair', fn ($p) => $p->whereLike('repair_no', "%{$s}%")));
            }
            $moves = $q->paginate(5)->withQueryString();
        }

        return view('inventory.index', [
            'tab' => $tab, 'parts' => $parts, 'moves' => $moves, 'alerts' => $alerts, 'categories' => $categories,
            'kpi' => [
                'types' => $all->count(), 'units' => $all->sum('stock_quantity'),
                'low' => $all->where('stock_state', 'low')->count(), 'out' => $all->where('stock_state', 'out')->count(),
            ],
            'partsCount' => $all->count(),
            'movesCount' => StockMovement::when($branchId, fn ($q) => $q->where('branch_id', $branchId))->count(),
            'allParts' => $all,
            'recent' => StockMovement::with(['supplier', 'repair'])->whereIn('spare_part_id', $all->pluck('id'))->latest('movement_date')->get()->groupBy('spare_part_id')->map->take(5),
            'suppliers' => Supplier::usable()->get(),
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
            'openRepairs' => RepairRecord::forBranch($branchId)->with('customer')->whereIn('status', ['in_repair', 'received'])->latest('date_received')->get(),
            'needBranch' => $request->user()->isOwner() && ! $branchId,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $part = DB::transaction(function () use ($data) {
            $qty = $data['stock_quantity'];
            $data['stock_quantity'] = 0;
            $data['ref_code'] = Numbers::part();
            $part = SparePart::create($data);
            Stock::move($part, 'received', $qty, ['supplier_id' => $data['supplier_id'] ?? null, 'notes' => 'Starting stock']);
            Activity::log('stock', "Added part {$part->ref_code} {$part->part_name} ({$qty})", $part->branch_id);

            return $part;
        });

        return redirect()->route('inventory.index')->with('ok', "{$part->part_name} added as {$part->ref_code}.");
    }

    public function update(Request $request, SparePart $part)
    {
        $this->checkBranch($part->branch_id);
        $part->update($this->validated($request, false));
        Activity::log('stock', "Edited part {$part->ref_code}", $part->branch_id);

        return back()->with('ok', "{$part->part_name} updated.");
    }

    /** Stock in (+) from a supplier, or stock out (−) used in a repair. */
    public function move(Request $request)
    {
        $data = $request->validate([
            'spare_part_id' => ['required', 'exists:spare_parts,id'],
            'direction' => ['required', 'in:in,out'],
            'quantity' => ['required', 'integer', 'min:1'],
            'supplier_id' => ['required_if:direction,in', 'nullable', 'exists:suppliers,id'],
            'repair_record_id' => ['required_if:direction,out', 'nullable', 'exists:repair_records,id'],
        ], ['supplier_id.required_if' => 'Choose the supplier it came from.', 'repair_record_id.required_if' => 'Choose the repair it was used in.', 'quantity.min' => 'Quantity must be at least 1.']);

        $part = SparePart::findOrFail($data['spare_part_id']);
        $this->checkBranch($part->branch_id);
        if ($data['direction'] === 'out' && $data['quantity'] > $part->stock_quantity) {
            return back()->withErrors(['quantity' => 'You can\'t take out more than the quantity on hand.'])->withInput();
        }

        DB::transaction(function () use ($data, $part) {
            if ($data['direction'] === 'in') {
                Stock::move($part, 'received', $data['quantity'], ['supplier_id' => $data['supplier_id']]);
            } else {
                $repair = RepairRecord::findOrFail($data['repair_record_id']);
                Stock::move($part, 'used', -$data['quantity'], ['repair_record_id' => $repair->id, 'notes' => 'Used in '.$repair->repair_no]);
            }
        });
        $part->refresh();
        Activity::log('stock', ($data['direction'] === 'in' ? 'Stock in ' : 'Stock out ').$data['quantity'].' × '.$part->part_name, $part->branch_id);

        return back()->with('ok', ($data['direction'] === 'in' ? 'Added ' : 'Took out ').$data['quantity'].' × '.$part->part_name.'. Now '.$part->stock_quantity.' on hand.');
    }

    public function destroy(SparePart $part)
    {
        $part->delete(); // soft delete: old repairs and movements still show it
        Activity::log('stock', "Deleted part {$part->ref_code}", $part->branch_id);

        return back()->with('ok', "{$part->part_name} deleted.");
    }

    private function validated(Request $request, bool $creating): array
    {
        if ($request->input('category') === 'Others') {
            $request->merge(['category' => trim((string) $request->input('category_other'))]);
        }
        if (! $request->user()->isOwner() || ! $request->filled('branch_id')) {
            $request->merge(['branch_id' => $request->user()->branch_id ?? $this->branchId() ?? Branch::orderBy('name')->value('id')]);
        }
        $rules = [
            'part_name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:50'],
            'supplier_id' => ['required', Rule::exists('suppliers', 'id')],
            'compatible_brand' => ['nullable', 'string', 'max:80'],
            'compatible_model' => ['nullable', 'string', 'max:80'],
            'selling_price' => ['required', 'numeric', 'min:1'],
            'low_stock_level' => ['required', 'integer', 'min:0'],
            'branch_id' => ['required', 'exists:branches,id'],
        ];
        if ($creating) {
            $rules['stock_quantity'] = ['required', 'integer', 'min:1'];
        }
        $msg = ['part_name.required' => 'part name', 'category.required' => 'category', 'supplier_id.required' => 'supplier', 'selling_price.*' => 'a selling price of at least ₱1', 'stock_quantity.*' => 'a starting quantity of 1 or more', 'low_stock_level.*' => 'the alert level'];
        $v = validator($request->all(), $rules, $msg);
        if ($v->fails()) {
            throw new \Illuminate\Validation\ValidationException($v);
        }

        return $v->validated();
    }

    private function paginate($items, int $per, Request $request)
    {
        $page = max(1, (int) $request->input('page', 1));

        return new \Illuminate\Pagination\LengthAwarePaginator($items->forPage($page, $per)->values(), $items->count(), $per, $page, ['path' => $request->url(), 'query' => $request->query()]);
    }
}
