<?php

namespace App\Support;

use App\Models\ActivityLog;

class Activity
{
    /** Write one line to the activity log (shown on the owner dashboard). */
    public static function log(string $action, string $description, ?int $branchId = null): void
    {
        $user = auth()->user();
        ActivityLog::create([
            'user_id' => $user?->id,
            'branch_id' => $branchId ?? $user?->branch_id,
            'action' => $action,
            'description' => $description,
        ]);
    }
}
