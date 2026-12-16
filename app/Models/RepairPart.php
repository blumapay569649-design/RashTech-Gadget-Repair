<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RepairPart extends Model
{
    protected $fillable = ['repair_record_id', 'spare_part_id', 'quantity', 'unit_price', 'unit_cost', 'subtotal', 'added_by'];

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2', 'unit_cost' => 'decimal:2', 'subtotal' => 'decimal:2'];
    }

    public function repair()
    {
        return $this->belongsTo(RepairRecord::class, 'repair_record_id');
    }

    public function part()
    {
        return $this->belongsTo(SparePart::class, 'spare_part_id')->withTrashed();
    }

    public function addedBy()
    {
        return $this->belongsTo(User::class, 'added_by')->withTrashed();
    }
}
