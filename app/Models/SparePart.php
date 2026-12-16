<?php

namespace App\Models;

use App\Concerns\BumpsSidebarBadges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SparePart extends Model
{
    use BumpsSidebarBadges;
    use SoftDeletes;

    public const CATEGORIES = ['Display', 'Battery', 'Charging port', 'Camera / lens', 'Keyboard', 'Consumables'];

    protected $fillable = [
        'ref_code', 'branch_id', 'supplier_id', 'part_name', 'category', 'compatible_brand',
        'compatible_model', 'unit_cost', 'selling_price', 'stock_quantity', 'low_stock_level',
    ];

    protected function casts(): array
    {
        return ['unit_cost' => 'decimal:2', 'selling_price' => 'decimal:2'];
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeForBranch($query, ?int $branchId)
    {
        return $branchId ? $query->where('branch_id', $branchId) : $query;
    }

    public function scopeLow($query)
    {
        return $query->whereColumn('stock_quantity', '<=', 'low_stock_level');
    }

    public function getStockStateAttribute(): string
    {
        if ($this->stock_quantity <= 0) {
            return 'out';
        }

        return $this->stock_quantity <= $this->low_stock_level ? 'low' : 'ok';
    }

    public function getStatusLabelAttribute(): string
    {
        return ['out' => 'Out of stock', 'low' => 'Low stock', 'ok' => 'In stock'][$this->stock_state];
    }

    public function getStatusPillAttribute(): string
    {
        return ['out' => 'pill-red', 'low' => 'pill-amber', 'ok' => 'pill-gray'][$this->stock_state];
    }

    /** Suggested order brings the part back to twice its alert level. */
    public function getSuggestedOrderAttribute(): int
    {
        return max(1, $this->low_stock_level * 2 - max(0, $this->stock_quantity));
    }

    public function getCompatibleAttribute(): string
    {
        return trim(($this->compatible_brand ?? '').' '.($this->compatible_model ?? '')) ?: 'Fits many gadgets';
    }
}
