<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\FeeDemand;
use App\Models\FeePayment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolEvent;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Real, database-backed dashboard metrics for one school + session.
     * No invented numbers: every value is a query result (possibly 0).
     */
    public static function metrics(School $school, ?AcademicSession $session): array
    {
        $today = Carbon::today();
        $sessionId = $session?->id;

        $attendanceToday = AttendanceRecord::query()
            ->where('school_id', $school->id)
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->whereDate('date', $today)
            ->selectRaw("status, COUNT(*) as c")
            ->pluck('c', 'status');

        $unpaidDemandIds = FeeDemand::query()
            ->where('school_id', $school->id)
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->whereIn('status', ['unpaid', 'partial'])
            ->pluck('id');

        $demanded = (float) FeeDemand::query()->whereIn('id', $unpaidDemandIds)->sum('amount');
        $paidAgainst = (float) FeePayment::query()->whereIn('fee_demand_id', $unpaidDemandIds)->sum('amount');

        $feeCollected = $session
            ? (float) FeePayment::query()
                ->join('fee_demands', 'fee_payments.fee_demand_id', '=', 'fee_demands.id')
                ->where('fee_demands.school_id', $school->id)
                ->where('fee_demands.academic_session_id', $session->id)
                ->whereBetween('fee_payments.paid_at', [$session->start_date, $session->end_date])
                ->sum('fee_payments.amount')
            : 0.0;

        return [
            'students' => Student::where('school_id', $school->id)->where('status', 'active')->count(),
            'teachers' => Employee::where('school_id', $school->id)
                ->where('employment_type', 'teaching')->where('status', 'active')->count(),
            'employees' => Employee::where('school_id', $school->id)->where('status', 'active')->count(),
            'classes' => SchoolClass::where('school_id', $school->id)->count(),
            'attendanceToday' => [
                'present' => (int) ($attendanceToday['present'] ?? 0),
                'absent' => (int) ($attendanceToday['absent'] ?? 0),
                'late' => (int) ($attendanceToday['late'] ?? 0),
                'total' => (int) $attendanceToday->sum(),
            ],
            'admissionsToday' => Student::where('school_id', $school->id)
                ->whereDate('admission_date', $today)->count(),
            'feeCollected' => $feeCollected,
            'feeOutstanding' => max(0, $demanded - $paidAgainst),
        ];
    }

    /** Attendance present/absent per day for the last 7 days (students). */
    public static function attendanceTrend(School $school, ?AcademicSession $session): array
    {
        $labels = [];
        $present = [];
        $absent = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $labels[] = $date->format('D d M');

            $counts = AttendanceRecord::query()
                ->where('school_id', $school->id)
                ->when($session?->id, fn ($q) => $q->where('academic_session_id', $session->id))
                ->where('attendable_type', Student::class)
                ->whereDate('date', $date)
                ->selectRaw("status, COUNT(*) as c")
                ->pluck('c', 'status');

            $present[] = (int) ($counts['present'] ?? 0);
            $absent[] = (int) ($counts['absent'] ?? 0);
        }

        return ['labels' => $labels, 'present' => $present, 'absent' => $absent];
    }

    /** Fee collection per month for the last 6 months. */
    public static function feeTrend(School $school, ?AcademicSession $session): array
    {
        $labels = [];
        $amounts = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::today()->subMonths($i);
            $labels[] = $month->format('M Y');

            $amounts[] = (float) FeePayment::query()
                ->join('fee_demands', 'fee_payments.fee_demand_id', '=', 'fee_demands.id')
                ->where('fee_demands.school_id', $school->id)
                ->when($session?->id, fn ($q) => $q->where('fee_demands.academic_session_id', $session->id))
                ->whereYear('fee_payments.paid_at', $month->year)
                ->whereMonth('fee_payments.paid_at', $month->month)
                ->sum('fee_payments.amount');
        }

        return ['labels' => $labels, 'amounts' => $amounts];
    }

    public static function recentActivities(School $school, int $limit = 10)
    {
        return AuditLog::query()
            ->with('user')
            ->where(function ($q) use ($school) {
                // Audit rows are not school-scoped in Phase 1; show the latest
                // activity by users of this school plus global rows.
                $q->whereIn('user_id', function ($sub) use ($school) {
                    $sub->select('id')->from('users')->where('school_id', $school->id);
                })->orWhereNull('user_id');
            })
            ->latest()
            ->limit($limit)
            ->get();
    }

    public static function upcomingEvents(School $school, int $limit = 5)
    {
        return SchoolEvent::query()
            ->where('school_id', $school->id)
            ->where('status', 'active')
            ->whereDate('event_date', '>=', Carbon::today())
            ->orderBy('event_date')
            ->limit($limit)
            ->get();
    }
}
