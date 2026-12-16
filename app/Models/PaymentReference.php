<?php

namespace App\Models;

use App\Concerns\BumpsSidebarBadges;
use Illuminate\Database\Eloquent\Model;

class PaymentReference extends Model
{
    use BumpsSidebarBadges;
    protected $fillable = ['repair_record_id', 'customer_id', 'reference_no', 'amount', 'status', 'verified_by', 'verified_at'];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime', 'amount' => 'decimal:2'];
    }

    public function repair()
    {
        return $this->belongsTo(RepairRecord::class, 'repair_record_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }
}
