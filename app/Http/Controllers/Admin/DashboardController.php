<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use App\Services\LeafletWorkflowService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard, LeafletWorkflowService $workflow): View
    {
        // Keep date-driven statuses current even if the scheduler is not running.
        $workflow->syncScheduledStatuses();

        return view('admin.dashboard', $dashboard->forUser($request->user()));
    }
}
