<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    /** Role-specific analytics dashboard (extends DashboardService). */
    public function index(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school, 404);
        $analytics = DashboardService::roleAnalytics($request->user(), $school, $session);

        return view('analytics.index', [
            'school' => $school, 'session' => $session,
            'role' => $analytics['role'], 'data' => $analytics['data'],
        ]);
    }
}
