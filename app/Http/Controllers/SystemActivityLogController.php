<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\View\View;

class SystemActivityLogController extends Controller
{
    public function index(): View
    {
        session(['dashboard_context' => 'system']);

        $activityLogs = ActivityLog::query()
            ->latest('created_at')
            ->paginate(25);

        return view('system.activity_logs.index', compact('activityLogs'));
    }
}
