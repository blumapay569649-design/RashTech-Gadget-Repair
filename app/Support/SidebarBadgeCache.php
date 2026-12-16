<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class SidebarBadgeCache
{
    public static function bump(): void
    {
        $current = (int) Cache::get('sidebar_badges_gen', 0);
        Cache::forever('sidebar_badges_gen', $current + 1);
    }
}