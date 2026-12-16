<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RepairItem extends Model
{
    protected $fillable = ['repair_record_id', 'gadget_id', 'repair_service_id', 'reported_problem', 'service_fee', 'warranty_days'];

    protected function casts(): array
    {
        return ['service_fee' => 'decimal:2'];
    }

    public function repair()
    {
        return $this->belongsTo(RepairRecord::class, 'repair_record_id');
    }

    public function gadget()
    {
        return $this->belongsTo(Gadget::class);
    }

    public function service()
    {
        return $this->belongsTo(RepairService::class, 'repair_service_id');
    }
}
