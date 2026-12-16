<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'transaction_no', 'receipt_no', 'repair_record_id', 'customer_id', 'branch_id', 'user_id',
        'amount', 'payment_method', 'cash_received', 'change_amount', 'gcash_reference', 'payment_date',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'datetime',
            'amount' => 'decimal:2',
            'cash_received' => 'decimal:2',
            'change_amount' => 'decimal:2',
        ];
    }

    public function repair()
    {
        return $this->belongsTo(RepairRecord::class, 'repair_record_id')->withTrashed();
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function scopeForBranch($query, ?int $branchId)
    {
        return $branchId ? $query->where('branch_id', $branchId) : $query;
    }

    public function getMethodLabelAttribute(): string
    {
        return $this->payment_method === 'gcash' ? 'GCash' : 'Cash';
    }
}
