<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RepairService extends Model
{
    protected $fillable = ['service_name', 'gadget_type', 'description', 'base_price', 'warranty_days', 'is_active', 'is_builtin'];

    protected function casts(): array
    {
        return ['base_price' => 'decimal:2', 'is_active' => 'boolean', 'is_builtin' => 'boolean'];
    }

    public function prices()
    {
        return $this->hasMany(ServicePrice::class)->orderBy('brand')->orderBy('model');
    }

    public const WARRANTIES = ['None' => 0, '30 days' => 30, '3 months' => 90, '6 months' => 180, '1 year' => 365];

    /** The built-in Diagnosis service. It is marked by a flag, so a rename keeps its base price behavior. */
    public function isDiagnosis(): bool
    {
        return (bool) $this->is_builtin;
    }

    /** Saved price and warranty for this exact brand and model. Falls back to the base price, or null when neither is set. */
    public function priceFor(?string $brand, ?string $model): ?array
    {
        if ($this->isDiagnosis()) {
            return ['price' => (float) $this->base_price, 'warranty_days' => 0];
        }
        $row = $this->prices()
            ->whereRaw('LOWER(brand) = ?', [mb_strtolower(trim((string) $brand))])
            ->whereRaw('LOWER(model) = ?', [mb_strtolower(trim((string) $model))])
            ->first();

        if ($row) {
            return ['price' => (float) $row->price, 'warranty_days' => (int) ($row->warranty_days ?? $this->warranty_days)];
        }

        return (float) $this->base_price > 0
            ? ['price' => (float) $this->base_price, 'warranty_days' => (int) $this->warranty_days]
            : null;
    }

    public static function warrantyLabel(?int $days): string
    {
        return array_search((int) $days, self::WARRANTIES, true) ?: ($days ? $days.' days' : 'None');
    }
}
