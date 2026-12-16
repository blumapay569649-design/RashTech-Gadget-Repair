<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServicePrice extends Model
{
    protected $fillable = ['repair_service_id', 'brand', 'model', 'price', 'warranty_days'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    public function service()
    {
        return $this->belongsTo(RepairService::class, 'repair_service_id');
    }
}
