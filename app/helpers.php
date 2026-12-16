<?php

// Small formatting helpers used in the Blade views.

if (! function_exists('peso')) {
    function peso($amount, int $decimals = 0): string
    {
        return '₱'.number_format((float) $amount, $decimals);
    }
}

if (! function_exists('fmt_date')) {
    function fmt_date($date, string $format = 'M j, Y'): string
    {
        return $date ? \Illuminate\Support\Carbon::parse($date)->format($format) : '-';
    }
}

if (! function_exists('stage_pill')) {
    /** CSS class for a repair stage: received | repair | unpaid | paid */
    function stage_pill(?string $stage): string
    {
        $stage = $stage ?? 'received';
        return ['received' => 'pill-gray', 'repair' => 'pill-blue', 'unpaid' => 'pill-blue', 'paid' => 'pill-blue'][$stage] ?? 'pill-gray';
    }
}
