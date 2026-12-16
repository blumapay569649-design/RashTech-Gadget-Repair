<?php

namespace App\Http\Middleware;

use App\Models\Booking;
use App\Models\PaymentReference;
use App\Models\RepairCancellation;
use App\Models\RepairRecord;
use App\Models\SparePart;
use App\Models\WarrantyClaim;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class SidebarBadges
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $sideBadge = [];
        if ($user && ! $user->isCustomer()) {
            $sb = $user->activeBranchId();
            $gen = (int) Cache::get('sidebar_badges_gen', 0);
            $key = 'sidebar_badges:'.$user->id.':'.($sb ?? 'all').':'.$gen;
            $sideBadge = Cache::remember($key, 60, function () use ($sb) {
                $badges = [];
                $badges['dashboard'] = Booking::when($sb, fn ($q) => $q->where('branch_id', $sb))->where('status', 'pending')->count()
                    + WarrantyClaim::when($sb, fn ($q) => $q->where('branch_id', $sb))->where('status', 'pending')->count()
                    + PaymentReference::where('status', 'pending')->when($sb, fn ($q) => $q->whereHas('repair', fn ($r) => $r->where('branch_id', $sb)))->count()
                    + RepairCancellation::when($sb, fn ($q) => $q->where('branch_id', $sb))->where('status', 'pending')->count();
                $badges['repairs.index'] = RepairRecord::forBranch($sb)->whereIn('status', ['received', 'in_repair'])->count();
                $badges['inventory.index'] = SparePart::forBranch($sb)->where(fn ($q) => $q->where('stock_quantity', '<=', 0)->orWhereColumn('stock_quantity', '<=', 'low_stock_level'))->count();
                return $badges;
            });
        }
        view()->share('sideBadge', $sideBadge);

        return $next($request);
    }
}
