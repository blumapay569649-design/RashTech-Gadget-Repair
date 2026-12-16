<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    public const LOCATIONS = ['Davao City', 'Manila', 'Cebu City'];

    protected $fillable = ['supplier_name', 'contact_person', 'phone', 'email', 'messenger', 'location', 'status', 'archived_at'];

    protected function casts(): array
    {
        return ['archived_at' => 'datetime'];
    }

    public function parts()
    {
        return $this->hasMany(SparePart::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    /** Suppliers that can be picked for new stock. */
    public function scopeUsable($query)
    {
        return $query->whereNull('archived_at')->where('status', 'active')->orderBy('supplier_name');
    }
}
