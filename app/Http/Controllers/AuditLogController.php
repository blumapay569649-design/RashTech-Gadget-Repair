<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->isOwner(), 403);

        $logs = ActivityLog::with(['user'])->latest()->paginate(25)->withQueryString();

        if ($action = $request->input('action')) {
            $logs = ActivityLog::with(['user'])->where('action', $action)->latest()->paginate(25)->withQueryString();
        }

        return view('audit.index', compact('logs', 'action'));
    }
}
