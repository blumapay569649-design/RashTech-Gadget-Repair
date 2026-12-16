<?php

namespace App\Models;

use App\Concerns\BumpsSidebarBadges;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use BumpsSidebarBadges;

    protected $fillable = [
        'booking_no', 'customer_id', 'branch_id', 'gadget_type', 'brand', 'model', 'problem', 'description',
        'photo_path', 'preferred_date', 'time_slot', 'status', 'handled_by', 'decline_reason', 'repair_record_id',
    ];

    protected function casts(): array
    {
        return ['preferred_date' => 'date'];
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
        return [
            'pending' => 'Waiting for confirmation', 'confirmed' => 'Confirmed', 'declined' => 'Declined',
            'cancelled' => 'Cancelled', 'converted' => 'Repair created',
        ][$this->status] ?? $this->status;
    }
}
