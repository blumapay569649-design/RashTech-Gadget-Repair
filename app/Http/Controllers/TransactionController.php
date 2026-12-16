<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $range = in_array($request->input('range'), ['today', 'week', 'month', 'quarter', 'year']) ? $request->input('range') : 'today';
        $method = in_array($request->input('method'), ['cash', 'gcash']) ? $request->input('method') : 'all';
        $from = match ($range) {
            'today' => today(), 'week' => now()->startOfWeek(), 'month' => now()->startOfMonth(),
            'quarter' => now()->startOfQuarter(), default => now()->startOfYear(),
        };

        $q = Transaction::forBranch($this->branchId())->with(['customer', 'repair.items.service', 'user', 'branch'])
            ->where('payment_date', '>=', $from)->latest('payment_date');
        if ($method !== 'all') {
            $q->where('payment_method', $method);
        }
        if ($s = trim((string) $request->input('q'))) {
            $q->where(fn ($w) => $w->whereLike('transaction_no', "%{$s}%")->orWhereLike('receipt_no', "%{$s}%")
                ->orWhereLike('gcash_reference', "%{$s}%")
                ->orWhereHas('repair', fn ($r) => $r->whereLike('repair_no', "%{$s}%"))
                ->orWhereHas('customer', fn ($c) => $c->whereLike('last_name', "%{$s}%")->orWhereLike('first_name', "%{$s}%")));
        }

        $all = (clone $q)->get(['amount', 'payment_method']);

        return view('transactions.index', [
            'transactions' => $q->paginate(5)->withQueryString(),
            'range' => $range, 'method' => $method,
            'count' => $all->count(), 'sum' => $all->sum('amount'),
            'cash' => $all->where('payment_method', 'cash')->sum('amount'),
            'gcash' => $all->where('payment_method', 'gcash')->sum('amount'),
        ]);
    }

    public function show(Transaction $transaction)
    {
        $this->checkBranch($transaction->branch_id);
        $transaction->load(['repair.items.gadget', 'repair.items.service', 'repair.parts.part', 'customer', 'branch', 'user']);

        return view('transactions.show', ['txn' => $transaction]);
    }
}
