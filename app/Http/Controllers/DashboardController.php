<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\School;
use App\Services\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** Resolve the school + current session for the signed-in user. */
    public static function context(Request $request): array
    {
        $school = $request->user()?->school ?? School::first();
        $session = null;

        if ($school) {
            $session = $school->academicSessions()->where('is_current', true)->first()
                ?? $school->academicSessions()->latest('start_date')->first();
        }

        return [$school, $session];
    }

    public function index(Request $request)
    {
        [$school, $session] = self::context($request);

        if (! $school) {
            return view('dashboard.index', [
                'school' => null,
                'session' => null,
                'metrics' => [
                    'students' => 0, 'teachers' => 0, 'employees' => 0, 'classes' => 0,
                    'attendanceToday' => ['present' => 0, 'absent' => 0, 'late' => 0, 'total' => 0],
                    'admissionsToday' => 0, 'feeCollected' => 0, 'feeOutstanding' => 0,
                ],
                'attendanceTrend' => ['labels' => [], 'present' => [], 'absent' => []],
                'feeTrend' => ['labels' => [], 'amounts' => []],
                'recentActivities' => collect(),
                'upcomingEvents' => collect(),
            ]);
        }

        return view('dashboard.index', [
            'school' => $school,
            'session' => $session,
            'metrics' => DashboardService::metrics($school, $session),
            'attendanceTrend' => DashboardService::attendanceTrend($school, $session),
            'feeTrend' => DashboardService::feeTrend($school, $session),
            'recentActivities' => DashboardService::recentActivities($school),
            'upcomingEvents' => DashboardService::upcomingEvents($school),
        ]);
    }

    /** JSON metrics for the dashboard (REST-ready; session auth in Phase 1). */
    public function api(Request $request)
    {
        [$school, $session] = self::context($request);

        if (! $school) {
            return response()->json(['school' => null, 'metrics' => null], 404);
        }

        return response()->json([
            'school' => ['id' => $school->id, 'name' => $school->name],
            'session' => $session ? ['id' => $session->id, 'name' => $session->name] : null,
            'metrics' => DashboardService::metrics($school, $session),
        ]);
    }
}
