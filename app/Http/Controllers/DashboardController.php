<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\PaymentReference;
use App\Models\RepairCancellation;
use App\Models\RepairRecord;
use App\Models\SparePart;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\WarrantyClaim;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $branchId = $this->branchId();
        $repairs = fn () => RepairRecord::forBranch($branchId);
        $parts = SparePart::forBranch($branchId)->get();
        $hr = (int) now()->format('G');

        $data = [
            'greeting' => $hr < 12 ? 'Good morning' : ($hr < 18 ? 'Good afternoon' : 'Good evening'),
            'received' => $repairs()->where('status', 'received')->count(),
            'receivedToday' => $repairs()->where('status', 'received')->whereDate('date_received', today())->count(),
            'inRepair' => $repairs()->where('status', 'in_repair')->count(),
            'dueSoon' => $repairs()->where('status', 'in_repair')->whereDate('estimated_completion', '<=', today()->addDay())->count(),
            'lateRepairs' => $repairs()->whereIn('status', ['received', 'in_repair'])->whereDate('estimated_completion', '<', today())->with(['customer', 'items.gadget'])->orderBy('estimated_completion')->take(5)->get(),
            'unpaid' => $repairs()->where('status', 'completed')->where('payment_status', 'unpaid')->count(),
            'warrantyExpiring' => $repairs()->where('status', 'completed')->where('payment_status', 'paid')->whereDate('warranty_until', '>=', today())->whereDate('warranty_until', '<=', today()->addDays(7))->count(),
            'toCollect' => $repairs()->where('status', 'completed')->where('payment_status', 'unpaid')->sum('total_amount'),
            'low' => $parts->where('stock_state', 'low')->count(),
            'out' => $parts->where('stock_state', 'out')->count(),
            'requests' => $this->requests($branchId),
            'suppliers' => Supplier::orderBy('supplier_name')->get(),
        ];

        if ($user->isEmployee()) {
            $data['queue'] = [
                'received' => $repairs()->where('status', 'received')->with(['customer', 'items.gadget'])->orderBy('date_received')->get(),
                'repair' => $repairs()->where('status', 'in_repair')->with(['customer', 'items.gadget'])->orderBy('estimated_completion')->get(),
                'completed' => $repairs()->where('status', 'completed')->where('payment_status', 'unpaid')->with(['customer', 'items.gadget'])->orderBy('date_completed')->get(),
            ];

            return view('dashboard.employee', $data);
        }

        // Owner
        $today = Transaction::forBranch($branchId)->whereDate('payment_date', today())->get();
        $period = in_array($request->input('period'), ['week', 'month', 'quarter', 'year']) ? $request->input('period') : 'week';
        $data += [
            'branchText' => $branchId ? Branch::find($branchId)?->name : 'all branches',
            'sales' => ['total' => $today->sum('amount'), 'cash' => $today->where('payment_method', 'cash')->sum('amount'), 'gcash' => $today->where('payment_method', 'gcash')->sum('amount')],
            'doneToday' => $repairs()->whereDate('date_completed', today())->count(),
            'recent' => $repairs()->whereIn('status', ['received', 'in_repair'])->with(['customer', 'items.gadget'])->latest('date_received')->take(5)->get(),
            'restock' => $parts->filter(fn ($p) => $p->stock_state !== 'ok')->sortBy('stock_quantity')->take(5),
            'payments' => Transaction::forBranch($branchId)->with(['customer', 'repair'])->latest('payment_date')->take(5)->get(),
            'period' => $period,
            'chart' => $this->chart($period, $branchId),
        ];

        return view('dashboard.owner', $data);
    }

    private function chart(string $period, ?int $branchId): array
    {
        $now = now();
        [$title, $start, $end, $fmt, $step] = match ($period) {
            'month' => ['Sales this month ('.$now->format('M').' 1–'.$now->day.')', $now->copy()->startOfMonth(), $now->copy(), 'Y-m-d', 'day'],
            'quarter' => ['Sales this quarter (Q'.$now->quarter.' '.$now->year.')', $now->copy()->startOfQuarter(), $now->copy(), 'Y-m', 'month'],
            'year' => ['Sales this year ('.$now->year.')', $now->copy()->startOfYear(), $now->copy(), 'Y-m', 'month'],
            default => ['Sales this week', $now->copy()->startOfWeek(), $now->copy()->endOfWeek(), 'Y-m-d', 'day'],
        };
        $sums = Transaction::forBranch($branchId)->whereBetween('payment_date', [$start, $end])->get(['amount', 'payment_date'])
            ->groupBy(fn ($t) => $t->payment_date->format($fmt))->map(fn ($g) => (float) $g->sum('amount'));
        $bars = [];
        for ($d = $start->copy(); $d->lte($end); $step === 'day' ? $d->addDay() : $d->addMonthNoOverflow()) {
            $isNow = $step === 'day' ? $d->isToday() : $d->isSameMonth($now);
            $bars[] = [
                'short' => $step === 'day' ? ($period === 'week' ? ($isNow ? 'Today' : $d->format('D')) : $d->format('j')) : $d->format('M'),
                'full' => $step === 'day' ? ($isNow ? 'Today, '.$d->format('M j') : $d->format('l, M j')) : $d->format('F Y').($isNow ? ' (so far)' : ''),
                'v' => $sums[$d->format($fmt)] ?? 0,
                'today' => $step === 'day' && $d->isToday(),
            ];
        }

        return ['title' => $title, 'bars' => $bars, 'total' => array_sum(array_column($bars, 'v'))];
    }

    /** Pending bookings, warranty claims and GCash references for the panel on both dashboards. */
    private function requests(?int $branchId): array
    {
        return [
            'bookings' => Booking::with(['customer', 'branch'])->where('status', 'pending')->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->orderBy('preferred_date')->get(),
            'claims' => WarrantyClaim::with(['customer', 'repair.items.gadget', 'branch', 'supplier'])->where('status', 'pending')->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->oldest()->get(),
            'references' => PaymentReference::with(['customer', 'repair'])->where('status', 'pending')->when($branchId, fn ($q) => $q->whereHas('repair', fn ($r) => $r->where('branch_id', $branchId)))->oldest()->get(),
            'cancellations' => RepairCancellation::with(['customer', 'repair.items.gadget', 'branch'])->where('status', 'pending')->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->oldest()->get(),
        ];
    }
}
