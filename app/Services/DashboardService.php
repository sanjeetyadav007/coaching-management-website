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
            ->groupBy('status')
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
                ->groupBy('status')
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

    /**
     * Role-specific analytics (Phase 6). Every figure is a live query;
     * each role sees only its own slice — the accountant never receives
     * payroll detail, the teacher only their assigned classes.
     */
    public static function roleAnalytics(\App\Models\User $user, School $school, ?AcademicSession $session): array
    {
        if ($user->hasRoleName('Super Admin') || $user->school_id === null) {
            return ['role' => 'super_admin', 'data' => self::superAdminAnalytics($school, $session)];
        }
        if ($user->hasRoleName('Accountant') || $user->hasRoleName('Fees Manager')) {
            return ['role' => 'accountant', 'data' => self::accountantAnalytics($school, $session)];
        }
        if ($user->hasRoleName('Teacher') || $user->hasRoleName('Class Teacher')) {
            return ['role' => 'teacher', 'data' => self::teacherAnalytics($user, $school, $session)];
        }
        if ($user->hasRoleName('Parent/Guardian')) {
            return ['role' => 'parent', 'data' => self::parentAnalytics($user, $school, $session)];
        }
        if ($user->hasRoleName('Student')) {
            return ['role' => 'student', 'data' => self::studentAnalytics($user, $school, $session)];
        }

        return ['role' => 'principal', 'data' => self::principalAnalytics($school, $session)];
    }

    /** Parents see only their linked children: attendance, fees, results. */
    public static function parentAnalytics(\App\Models\User $user, School $school, ?AcademicSession $session): array
    {
        $ids = $user->linkedStudentIds();
        $children = Student::whereIn('id', $ids ?: ['__none__'])->with('schoolClass')->get();
        $sessionId = $session?->id;

        return [
            'children' => $children->map(function ($child) use ($sessionId) {
                $stats = \App\Services\AttendanceService::percentage($child, $sessionId);
                $outstanding = ReportService::outstanding($child->school, ['academic_session_id' => $sessionId]);
                $row = collect($outstanding['rows'])->firstWhere('student.id', $child->id);
                $results = \App\Models\ExamResult::where('student_id', $child->id)
                    ->whereHas('exam', fn ($q) => $q->when($sessionId, fn ($qq) => $qq->where('academic_session_id', $sessionId)))
                    ->with('exam')->latest()->limit(5)->get();

                return [
                    'student' => $child, 'attendance_pct' => $stats['percentage'],
                    'outstanding_paise' => $row ? (int) $row['outstanding_paise'] : 0,
                    'results' => $results,
                ];
            })->all(),
        ];
    }

    /** A student sees only their own record. */
    public static function studentAnalytics(\App\Models\User $user, School $school, ?AcademicSession $session): array
    {
        $student = Student::where('user_id', $user->id)->first();
        if (! $student) {
            return ['student' => null, 'attendance' => null, 'results' => collect(), 'homework' => collect()];
        }
        $sessionId = $session?->id;

        return [
            'student' => $student,
            'attendance' => \App\Services\AttendanceService::percentage($student, $sessionId),
            'results' => \App\Models\ExamResult::where('student_id', $student->id)
                ->whereHas('exam', fn ($q) => $q->when($sessionId, fn ($qq) => $qq->where('academic_session_id', $sessionId)))
                ->with('exam')->latest()->limit(10)->get(),
            'homework' => \App\Models\Homework::where('school_id', $school->id)->where('class_id', $student->class_id)
                ->when($student->section_id, fn ($q) => $q->where('section_id', $student->section_id))
                ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->orderByDesc('due_date')->limit(10)->get(),
        ];
    }

    public static function superAdminAnalytics(School $school, ?AcademicSession $session): array
    {
        $metrics = self::metrics($school, $session);
        $sessionId = $session?->id;
        $examResults = \App\Models\ExamResult::query()
            ->whereHas('exam', fn ($q) => $q->where('school_id', $school->id)
                ->when($sessionId, fn ($qq) => $qq->where('academic_session_id', $sessionId)));
        $results = (clone $examResults)->get();

        return [
            'schools' => School::count(),
            'campuses' => \App\Models\Campus::where('school_id', $school->id)->count(),
            'total_strength' => $metrics['students'],
            'admissions_session' => Student::where('school_id', $school->id)
                ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))->count(),
            'admissions_today' => $metrics['admissionsToday'],
            'attendance_today' => $metrics['attendanceToday'],
            'overall_attendance_pct' => self::overallAttendancePct($school, $session),
            'fee_collected' => $metrics['feeCollected'],
            'fee_outstanding' => $metrics['feeOutstanding'],
            'employees' => $metrics['employees'],
            'teachers' => $metrics['teachers'],
            'classes' => $metrics['classes'],
            'exams_published' => \App\Models\Exam::where('school_id', $school->id)->where('status', 'published')->count(),
            'avg_exam_percentage' => $results->count() ? round($results->avg('percentage'), 1) : null,
            'pass_percentage' => $results->count() ? round($results->where('status', 'pass')->count() / $results->count() * 100, 1) : null,
            'attendance_trend' => self::attendanceTrend($school, $session),
            'fee_trend' => self::feeTrend($school, $session),
        ];
    }

    public static function principalAnalytics(School $school, ?AcademicSession $session): array
    {
        $metrics = self::metrics($school, $session);
        $sessionId = $session?->id;
        $today = Carbon::today();
        $staffToday = \App\Models\StaffAttendance::where('school_id', $school->id)
            ->whereDate('date', $today)->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
        $results = \App\Models\ExamResult::query()
            ->whereHas('exam', fn ($q) => $q->where('school_id', $school->id)
                ->when($sessionId, fn ($qq) => $qq->where('academic_session_id', $sessionId)))->get();

        return [
            'students' => $metrics['students'],
            'teachers' => $metrics['teachers'],
            'employees' => $metrics['employees'],
            'attendance_today' => $metrics['attendanceToday'],
            'overall_attendance_pct' => self::overallAttendancePct($school, $session),
            'staff_attendance_today' => [
                'present' => (int) ($staffToday['present'] ?? 0),
                'absent' => (int) ($staffToday['absent'] ?? 0),
                'late' => (int) ($staffToday['late'] ?? 0),
                'total' => (int) $staffToday->sum(),
            ],
            'avg_exam_percentage' => $results->count() ? round($results->avg('percentage'), 1) : null,
            'pass_percentage' => $results->count() ? round($results->where('status', 'pass')->count() / $results->count() * 100, 1) : null,
            'exams_published' => \App\Models\Exam::where('school_id', $school->id)->where('status', 'published')->count(),
            'admissions_session' => Student::where('school_id', $school->id)
                ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))->count(),
            'admissions_today' => $metrics['admissionsToday'],
            'fee_collected' => $metrics['feeCollected'],
            'fee_outstanding' => $metrics['feeOutstanding'],
            'low_attendance' => \App\Services\AttendanceService::belowThreshold($school->id, $sessionId ?? '', 75),
            'recent_activities' => self::recentActivities($school, 8),
            'upcoming_events' => self::upcomingEvents($school, 5),
            'attendance_trend' => self::attendanceTrend($school, $session),
        ];
    }

    public static function accountantAnalytics(School $school, ?AcademicSession $session): array
    {
        $sessionId = $session?->id;
        $today = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();
        $collectedToday = (float) FeePayment::query()
            ->join('fee_demands', 'fee_payments.fee_demand_id', '=', 'fee_demands.id')
            ->where('fee_demands.school_id', $school->id)->where('fee_payments.status', 'verified')
            ->whereDate('fee_payments.paid_at', $today)->sum('fee_payments.amount');
        $collectedMonth = (float) FeePayment::query()
            ->join('fee_demands', 'fee_payments.fee_demand_id', '=', 'fee_demands.id')
            ->where('fee_demands.school_id', $school->id)->where('fee_payments.status', 'verified')
            ->whereDate('fee_payments.paid_at', '>=', $monthStart)->sum('fee_payments.amount');
        $outstanding = ReportService::outstanding($school, ['academic_session_id' => $sessionId]);
        $defaulters = ReportService::defaulters($school, ['academic_session_id' => $sessionId]);
        $refunds = (float) \App\Models\FeeRefund::where('school_id', $school->id)
            ->where('status', 'processed')->sum('amount_paise');
        $incomePaise = (int) FeePayment::query()
            ->join('fee_demands', 'fee_payments.fee_demand_id', '=', 'fee_demands.id')
            ->where('fee_demands.school_id', $school->id)->where('fee_payments.status', 'verified')
            ->when($sessionId, fn ($q) => $q->where('fee_demands.academic_session_id', $sessionId))
            ->sum('fee_payments.amount_paise');
        $expensesPaise = (int) \App\Models\Expense::where('school_id', $school->id)
            ->whereIn('status', ['approved', 'paid'])->sum('amount_paise');
        $cashBank = \App\Models\Account::where('school_id', $school->id)
            ->where(function ($q) { $q->where('is_cash', true)->orWhere('is_bank', true); })
            ->where('is_active', true)->get()
            ->map(fn ($a) => ['name' => $a->name, 'balance_paise' => $a->balancePaise()]);

        return [
            'collected_today' => $collectedToday,
            'collected_month' => $collectedMonth,
            'collected_session' => (float) self::metrics($school, $session)['feeCollected'],
            'outstanding_paise' => $outstanding['total_outstanding_paise'],
            'outstanding_students' => $outstanding['students_count'],
            'defaulters_paise' => $defaulters['total_overdue_paise'],
            'defaulters_count' => $defaulters['students_count'],
            'refunds_paise' => (int) $refunds,
            'income_paise' => $incomePaise,
            'expenses_paise' => $expensesPaise,
            'cash_bank_accounts' => $cashBank,
            'cash_bank_total_paise' => (int) $cashBank->sum('balance_paise'),
            'by_head' => ReportService::byHead($school, ['academic_session_id' => $sessionId])['rows'],
            'fee_trend' => self::feeTrend($school, $session),
        ];
    }

    public static function teacherAnalytics(\App\Models\User $user, School $school, ?AcademicSession $session): array
    {
        $employeeIds = Employee::where('user_id', $user->id)->pluck('id');
        $classIds = \App\Models\TeacherAssignment::whereIn('employee_id', $employeeIds)->pluck('class_id')->unique();
        $sectionIds = \App\Models\Section::whereIn('class_teacher_employee_id', $employeeIds)->pluck('id');
        $classes = SchoolClass::where('school_id', $school->id)->whereIn('id', $classIds)->orderBy('numeric_level')->get();
        $sessionId = $session?->id;
        $classRows = [];
        foreach ($classes as $class) {
            $students = Student::where('school_id', $school->id)->where('class_id', $class->id)
                ->where('status', 'active')->get();
            $tot = $pre = 0;
            foreach ($students as $s) {
                $st = \App\Services\AttendanceService::percentage($s, $sessionId);
                $tot += $st['total'];
                $pre += $st['present'];
            }
            $homework = \App\Models\Homework::where('school_id', $school->id)->where('class_id', $class->id)
                ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))->get();
            $assigned = $submitted = 0;
            foreach ($homework as $hw) {
                $assigned += $students->count();
                $submitted += $hw->submissions()->count();
            }
            $classRows[] = [
                'class' => $class, 'students' => $students->count(),
                'attendance_pct' => $tot > 0 ? round($pre / $tot * 100, 1) : null,
                'homework_assigned' => $homework->count(),
                'homework_completion_pct' => $assigned > 0 ? round($submitted / $assigned * 100, 1) : null,
            ];
        }
        $examResults = \App\Models\ExamResult::query()
            ->whereHas('exam', fn ($q) => $q->where('school_id', $school->id)
                ->whereIn('class_id', $classIds)
                ->when($sessionId, fn ($qq) => $qq->where('academic_session_id', $sessionId)))->get();

        return [
            'classes' => $classRows,
            'sections_as_class_teacher' => $sectionIds->count(),
            'total_students' => $classRows ? collect($classRows)->sum('students') : 0,
            'avg_exam_percentage' => $examResults->count() ? round($examResults->avg('percentage'), 1) : null,
            'pass_percentage' => $examResults->count() ? round($examResults->where('status', 'pass')->count() / $examResults->count() * 100, 1) : null,
            'homework_pending' => \App\Models\Homework::where('school_id', $school->id)
                ->whereIn('class_id', $classIds)->whereDate('due_date', '>=', Carbon::today())->count(),
        ];
    }

    /** Overall student attendance % for the session (present+late over all records). */
    public static function overallAttendancePct(School $school, ?AcademicSession $session): ?float
    {
        $q = AttendanceRecord::where('school_id', $school->id)->where('attendable_type', Student::class)
            ->where('status', '!=', 'holiday')
            ->when($session?->id, fn ($qq) => $qq->where('academic_session_id', $session->id));
        $total = (clone $q)->count();
        if ($total === 0) {
            return null;
        }
        $present = (clone $q)->whereIn('status', ['present', 'late'])->count();

        return round($present / $total * 100, 1);
    }
}
