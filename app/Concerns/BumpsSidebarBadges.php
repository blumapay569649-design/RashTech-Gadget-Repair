<?php

namespace App\Concerns;

use App\Support\SidebarBadgeCache;

trait BumpsSidebarBadges
{
    protected static function bootBumpsSidebarBadges(): void
    {
        static::saved(fn () => SidebarBadgeCache::bump());
        static::deleted(fn () => SidebarBadgeCache::bump());
    }
}