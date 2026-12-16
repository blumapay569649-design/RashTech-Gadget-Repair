<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $fillable = ['user_id', 'last_name', 'first_name', 'contact_number', 'email', 'address', 'notes'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function gadgets()
    {
        return $this->hasMany(Gadget::class);
    }

    public function repairs()
    {
        return $this->hasMany(RepairRecord::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function claims()
    {
        return $this->hasMany(WarrantyClaim::class);
    }

    public function getFullNameAttribute(): string
    {
        return $this->last_name.', '.$this->first_name;
    }

    public function getInitialsAttribute(): string
    {
        return strtoupper(mb_substr($this->last_name, 0, 1).mb_substr($this->first_name, 0, 1));
    }
}
