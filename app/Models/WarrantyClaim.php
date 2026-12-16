<?php

namespace App\Models;

use App\Concerns\BumpsSidebarBadges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarrantyClaim extends Model
{
    use BumpsSidebarBadges;

    protected $fillable = ['claim_no', 'repair_record_id', 'customer_id', 'branch_id', 'issue', 'photo_path', 'status', 'handled_by', 'decision_note', 'new_repair_record_id', 'rma_no', 'supplier_id', 'rma_status'];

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

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return ['pending' => 'Waiting for inspection', 'approved' => 'Approved', 'rejected' => 'Not approved'][$this->status] ?? $this->status;
    }
}
