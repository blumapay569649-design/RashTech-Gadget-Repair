<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = ['spare_part_id', 'supplier_id', 'repair_record_id', 'user_id', 'branch_id', 'movement_type', 'quantity', 'movement_date', 'notes'];

    protected function casts(): array
    {
        return ['movement_date' => 'datetime'];
    }

    public function part()
    {
        return $this->belongsTo(SparePart::class, 'spare_part_id')->withTrashed();
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function repair()
    {
        return $this->belongsTo(RepairRecord::class, 'repair_record_id')->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
