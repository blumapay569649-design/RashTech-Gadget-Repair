<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Gadget extends Model
{
    protected $fillable = ['customer_id', 'type', 'brand', 'model', 'serial_number'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function getNameAttribute(): string
    {
        return trim($this->brand.' '.$this->model);
    }
}
