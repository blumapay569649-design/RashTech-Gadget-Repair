@extends('layouts.app')
@section('title', 'Receipt '.$txn->receipt_no)
@section('content')
    <div class="rt-head no-print">
        <div><h1>Reprint receipt</h1><p>Check the receipt, then print a copy.</p></div>
        <div class="d-flex gap-2"><a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('transactions.index') }}" class="btn btn-light">Cancel</a><button class="btn btn-dark" onclick="window.print()"><i class="bi bi-printer"></i>Print receipt</button></div>
    </div>
    <x-receipt :txn="$txn" :copy="true" />
@endsection
