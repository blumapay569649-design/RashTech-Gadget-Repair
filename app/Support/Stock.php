<?php

namespace App\Support;

use App\Models\SparePart;
use App\Models\StockMovement;
use Illuminate\Validation\ValidationException;

class Stock
{
    /**
     * Change a part's quantity and record the movement.
     * $quantity is positive for stock in, negative for stock out.
     */
    public static function move(SparePart $part, string $type, int $quantity, array $extra = []): StockMovement
    {
        $part = SparePart::whereKey($part->id)->lockForUpdate()->firstOrFail();

        if ($part->stock_quantity + $quantity < 0) {
            throw ValidationException::withMessages([
                'quantity' => "Only {$part->stock_quantity} left of {$part->part_name}.",
            ]);
        }

        $part->stock_quantity += $quantity;
        $part->save();

        return StockMovement::create(array_merge([
            'spare_part_id' => $part->id,
            'branch_id' => $part->branch_id,
            'user_id' => auth()->id(),
            'movement_type' => $type,
            'quantity' => $quantity,
            'movement_date' => now(),
        ], $extra));
    }
}
