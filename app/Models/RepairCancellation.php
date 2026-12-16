<?php

namespace App\Models;

use App\Concerns\BumpsSidebarBadges;
use Illuminate\Database\Eloquent\Model;

class RepairCancellation extends Model
{
    use BumpsSidebarBadges;
    protected $fillable = ['repair_record_id', 'customer_id', 'branch_id', 'reason', 'decision_note', 'status', 'handled_by'];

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

    public function getStatusLabelAttribute(): string
    {
        return ['pending' => 'Waiting for review', 'approved' => 'Approved', 'declined' => 'Declined'][$this->status] ?? ucfirst($this->status);
    }
}
