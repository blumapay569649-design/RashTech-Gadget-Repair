<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Makes the human-readable numbers: RT-0001, SP-0001, BK-0001, WC-0001,
 * OR-2026-0001 (resets yearly) and TXN-20261213-001 (resets daily).
 * Call these inside DB::transaction() so two users never get the same number.
 */
class Numbers
{
    private static function next(string $table, string $column, string $prefix, int $pad): string
    {
        // Longest first, so RT-10000 comes after RT-9999
        $last = DB::table($table)->where($column, 'like', $prefix.'%')->lockForUpdate()
            ->orderByRaw('LENGTH('.$column.') DESC')->orderByDesc($column)->value($column);
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $n, $pad, '0', STR_PAD_LEFT);
    }

    public static function repair(): string
    {
        return self::next('repair_records', 'repair_no', 'RT-', 4);
    }

    public static function part(): string
    {
        return self::next('spare_parts', 'ref_code', 'SP-', 4);
    }

    public static function booking(): string
    {
        return self::next('bookings', 'booking_no', 'BK-', 4);
    }

    public static function claim(): string
    {
        return self::next('warranty_claims', 'claim_no', 'WC-', 4);
    }

    public static function receipt(): string
    {
        return self::next('transactions', 'receipt_no', 'OR-'.now()->format('Y').'-', 4);
    }

    public static function transaction(): string
    {
        return self::next('transactions', 'transaction_no', 'TXN-'.now()->format('Ymd').'-', 3);
    }
}
