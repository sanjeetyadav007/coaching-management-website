<?php

namespace App\Services;

use App\Models\AcademicProgress;
use App\Models\AcademicSession;
use App\Models\Account;
use App\Models\Asset;
use App\Models\AttendanceRecord;
use App\Models\BookIssue;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamResult;
use App\Models\Expense;
use App\Models\FeeConcession;
use App\Models\FeeDemand;
use App\Models\FeeLedgerEntry;
use App\Models\FeePayment;
use App\Models\FeeRefund;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\HostelAllocation;
use App\Models\InventoryItem;
use App\Models\LeaveRequest;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\PurchaseOrder;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\StudentAcademicHistory;
use App\Models\TransportAllocation;
use App\Models\User;
use App\Support\Money;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Central reporting centre. Every report is a real query against the
 * school's data (never invented rows); all reports share the same filters
 * (date range, session, campus, class, section + module filters), sorting
 * and pagination, and the same CSV / Excel / PDF export path.
 *
 * Financial student/outstanding/defaulter/head/class figures reuse
 * ReportService so the centre and the Fees module can never disagree.
 */
class ReportingService
{
    public static function categories(): array
    {
        return [
            'student' => 'Student Reports',
            'attendance' => 'Attendance Reports',
            'financial' => 'Financial Reports',
            'academic' => 'Academic Reports',
            'hr' => 'HR Reports',
            'operational' => 'Operational Reports',
        ];
    }

    /** key => [category, label, description, headings [[key, label], ...]] */
    public static function definitions(): array
    {
        return [
            'student.directory' => ['student', 'Student Directory', 'All students with class, section and status.', [['student', 'Student'], ['admission_no', 'Admission No'], ['class', 'Class'], ['section', 'Section'], ['gender', 'Gender'], ['status', 'Status'], ['admission_date', 'Admission Date']]],
            'student.class-strength' => ['student', 'Class-wise Strength', 'Active students per class with gender split.', [['class', 'Class'], ['total', 'Total'], ['male', 'Male'], ['female', 'Female'], ['other', 'Other']]],
            'student.admission' => ['student', 'Admission Report', 'Students admitted in the selected period.', [['student', 'Student'], ['admission_no', 'Admission No'], ['class', 'Class'], ['admission_date', 'Admission Date'], ['status', 'Status']]],
            'student.withdrawal' => ['student', 'Withdrawal Report', 'Withdrawn and transferred students.', [['student', 'Student'], ['admission_no', 'Admission No'], ['class', 'Class'], ['status', 'Status'], ['updated', 'Last Updated']]],
            'student.promotion' => ['student', 'Promotion Report', 'Promotion history and eligibility per session.', [['student', 'Student'], ['session', 'Session'], ['class', 'Class'], ['result', 'Result'], ['attendance', 'Attendance %']]],
            'student.demographics' => ['student', 'Student Demographics', 'Gender split per class.', [['class', 'Class'], ['gender', 'Gender'], ['count', 'Students']]],
            'attendance.daily' => ['attendance', 'Daily Attendance', 'Student attendance for one day.', [['date', 'Date'], ['student', 'Student'], ['class', 'Class'], ['status', 'Status'], ['arrival', 'Arrival'], ['departure', 'Departure']]],
            'attendance.monthly' => ['attendance', 'Monthly Attendance', 'Per-student attendance summary for a month.', [['student', 'Student'], ['class', 'Class'], ['total', 'Days'], ['present', 'Present'], ['absent', 'Absent'], ['late', 'Late'], ['percentage', 'Attendance %']]],
            'attendance.session' => ['attendance', 'Session-wise Attendance', 'Per-student attendance summary for the session.', [['student', 'Student'], ['class', 'Class'], ['total', 'Days'], ['present', 'Present'], ['absent', 'Absent'], ['late', 'Late'], ['percentage', 'Attendance %']]],
            'attendance.class-wise' => ['attendance', 'Class-wise Attendance', 'Attendance percentage per class.', [['class', 'Class'], ['students', 'Students'], ['total', 'Records'], ['present', 'Present'], ['percentage', 'Attendance %']]],
            'attendance.student-wise' => ['attendance', 'Student-wise Attendance', 'Every attendance record for the selected students.', [['date', 'Date'], ['student', 'Student'], ['class', 'Class'], ['status', 'Status']]],
            'attendance.staff' => ['attendance', 'Staff Attendance', 'Employee attendance records.', [['date', 'Date'], ['employee', 'Employee'], ['status', 'Status'], ['check_in', 'Check-in'], ['check_out', 'Check-out']]],
            'attendance.late-arrivals' => ['attendance', 'Late Arrivals', 'Students marked late.', [['date', 'Date'], ['student', 'Student'], ['class', 'Class'], ['arrival', 'Arrival Time']]],
            'attendance.low-attendance' => ['attendance', 'Low Attendance', 'Students below the configured threshold.', [['student', 'Student'], ['class', 'Class'], ['total', 'Days'], ['percentage', 'Attendance %'], ['threshold', 'Threshold %']]],
            'financial.daily-collection' => ['financial', 'Daily Collection', 'Verified payments received per day.', [['date', 'Date'], ['receipt', 'Receipt'], ['student', 'Student'], ['method', 'Method'], ['amount', 'Amount (₹)'], ['status', 'Status']]],
            'financial.monthly-collection' => ['financial', 'Monthly Collection', 'Verified payments received in the month.', [['date', 'Date'], ['receipt', 'Receipt'], ['student', 'Student'], ['method', 'Method'], ['amount', 'Amount (₹)'], ['status', 'Status']]],
            'financial.session-collection' => ['financial', 'Session-wise Collection', 'Verified payments received in the session.', [['date', 'Date'], ['receipt', 'Receipt'], ['student', 'Student'], ['method', 'Method'], ['amount', 'Amount (₹)'], ['status', 'Status']]],
            'financial.fee-head' => ['financial', 'Fee-head Collection', 'Collections grouped by fee head.', [['head', 'Fee Head'], ['payments', 'Payments'], ['amount', 'Collected (₹)']]],
            'financial.outstanding' => ['financial', 'Outstanding Dues', 'Students with unpaid or partly paid demands.', [['student', 'Student'], ['admission_no', 'Admission No'], ['demanded', 'Demanded (₹)'], ['paid', 'Paid (₹)'], ['outstanding', 'Outstanding (₹)'], ['overdue', 'Overdue (₹)']]],
            'financial.defaulter' => ['financial', 'Defaulter List', 'Students with overdue demands.', [['student', 'Student'], ['admission_no', 'Admission No'], ['demanded', 'Demanded (₹)'], ['paid', 'Paid (₹)'], ['outstanding', 'Outstanding (₹)'], ['overdue', 'Overdue (₹)']]],
            'financial.student-ledger' => ['financial', 'Student Ledger', 'Ledger entries for the selected students.', [['date', 'Date'], ['student', 'Student'], ['type', 'Type'], ['narration', 'Narration'], ['amount', 'Amount (₹)'], ['balance', 'Balance (₹)']]],
            'financial.concession' => ['financial', 'Concession Report', 'Fee concessions and scholarships.', [['student', 'Student'], ['type', 'Type'], ['value', 'Value'], ['status', 'Status'], ['requested', 'Requested']]],
            'financial.refund' => ['financial', 'Refund Report', 'Payment refunds.', [['student', 'Student'], ['receipt', 'Receipt'], ['amount', 'Amount (₹)'], ['status', 'Status'], ['requested', 'Requested']]],
            'financial.income-expense' => ['financial', 'Income & Expense', 'Fee income vs recorded expenses.', [['date', 'Date'], ['type', 'Type'], ['description', 'Description'], ['amount', 'Amount (₹)']]],
            'academic.exam-results' => ['academic', 'Examination Results', 'Published and unpublished results per exam.', [['student', 'Student'], ['exam', 'Exam'], ['total', 'Total'], ['percentage', 'Percentage %'], ['grade', 'Grade'], ['rank', 'Rank'], ['result', 'Result']]],
            'academic.class-performance' => ['academic', 'Class Performance', 'Average percentage per exam and class.', [['exam', 'Exam'], ['class', 'Class'], ['students', 'Students'], ['average', 'Average %'], ['pass', 'Pass %']]],
            'academic.subject-performance' => ['academic', 'Subject Performance', 'Average marks per subject.', [['exam', 'Exam'], ['subject', 'Subject'], ['students', 'Students'], ['average', 'Average Marks'], ['max', 'Max Marks']]],
            'academic.student-progress' => ['academic', 'Student Progress', 'Syllabus completion per student and subject.', [['student', 'Student'], ['subject', 'Subject'], ['term', 'Term'], ['completed', 'Completed'], ['total', 'Total'], ['percentage', 'Completion %']]],
            'academic.grade-distribution' => ['academic', 'Grade Distribution', 'How many students earned each grade.', [['exam', 'Exam'], ['grade', 'Grade'], ['students', 'Students']]],
            'academic.rank-list' => ['academic', 'Rank List', 'Class ranks for an exam.', [['rank', 'Rank'], ['student', 'Student'], ['total', 'Total'], ['percentage', 'Percentage %'], ['grade', 'Grade']]],
            'academic.homework-completion' => ['academic', 'Homework Completion', 'Submission rate per homework.', [['homework', 'Homework'], ['class', 'Class'], ['assigned', 'Assigned'], ['submitted', 'Submitted'], ['completion', 'Completion %']]],
            'hr.employee-directory' => ['hr', 'Employee Directory', 'All employees with department and status.', [['employee', 'Employee'], ['employee_id', 'Employee ID'], ['type', 'Type'], ['department', 'Department'], ['status', 'Status'], ['joining_date', 'Joining Date']]],
            'hr.staff-attendance' => ['hr', 'Staff Attendance Summary', 'Per-employee attendance summary.', [['employee', 'Employee'], ['total', 'Days'], ['present', 'Present'], ['absent', 'Absent'], ['late', 'Late']]],
            'hr.leave' => ['hr', 'Leave Report', 'Leave requests and balances.', [['employee', 'Employee'], ['leave_type', 'Leave Type'], ['from', 'From'], ['to', 'To'], ['days', 'Days'], ['status', 'Status']]],
            'hr.payroll' => ['hr', 'Payroll Report', 'Payroll items per run.', [['employee', 'Employee'], ['month', 'Month'], ['gross', 'Gross (₹)'], ['deductions', 'Deductions (₹)'], ['net', 'Net (₹)'], ['status', 'Status']]],
            'hr.salary-history' => ['hr', 'Salary History', 'Net pay history per employee.', [['employee', 'Employee'], ['month', 'Month'], ['basic', 'Basic (₹)'], ['gross', 'Gross (₹)'], ['net', 'Net (₹)']]],
            'operational.transport' => ['operational', 'Transport Report', 'Student route allocations.', [['student', 'Student'], ['route', 'Route'], ['vehicle', 'Vehicle'], ['status', 'Status']]],
            'operational.library' => ['operational', 'Library Report', 'Book issues, returns and overdue items.', [['student', 'Student'], ['book', 'Book'], ['issue_date', 'Issue Date'], ['due_date', 'Due Date'], ['status', 'Status'], ['fine', 'Fine (₹)']]],
            'operational.hostel' => ['operational', 'Hostel Report', 'Hostel allocations.', [['student', 'Student'], ['hostel', 'Hostel'], ['room', 'Room'], ['status', 'Status'], ['allocated', 'Allocated On']]],
            'operational.inventory' => ['operational', 'Inventory Report', 'Stock levels and low-stock items.', [['item', 'Item'], ['sku', 'SKU'], ['stock', 'Stock'], ['reorder_level', 'Reorder Level'], ['unit_price', 'Unit Price (₹)'], ['low_stock', 'Low Stock']]],
            'operational.procurement' => ['operational', 'Procurement Report', 'Purchase orders and their status.', [['po', 'PO Number'], ['vendor', 'Vendor'], ['order_date', 'Order Date'], ['total', 'Total (₹)'], ['status', 'Status']]],
            'operational.assets' => ['operational', 'Asset Register', 'School assets and their status.', [['asset', 'Asset'], ['tag', 'Asset Tag'], ['category', 'Category'], ['location', 'Location'], ['status', 'Status']]],
        ];
    }

    public static function definition(string $key): ?array
    {
        $defs = self::definitions();

        return $defs[$key] ?? null ? array_merge(['key' => $key], ['category' => $defs[$key][0], 'label' => $defs[$key][1], 'description' => $defs[$key][2], 'headings' => $defs[$key][3]]) : null;
    }

    /** Student ids the signed-in user may see in reports (null = whole school). */
    public static function scopedStudentIds(User $user): ?array
    {
        if ($user->hasRoleName('Parent/Guardian')) {
            return $user->linkedStudentIds() ?: ['__none__'];
        }
        if ($user->hasRoleName('Student')) {
            $student = Student::where('user_id', $user->id)->first();

            return $student ? [$student->id] : ['__none__'];
        }

        return null;
    }

    /** Run a report: returns [definition, rows (Collection of assoc arrays), summary]. */
    public static function run(School $school, string $key, array $filters, User $user): array
    {
        $def = self::definition($key);
        abort_if(! $def, 404, 'Unknown report.');

        $scopedIds = self::scopedStudentIds($user);
        $rows = match ($key) {
            'student.directory' => self::studentDirectory($school, $filters, $scopedIds),
            'student.class-strength' => self::classStrength($school, $filters),
            'student.admission' => self::admissionReport($school, $filters, $scopedIds),
            'student.withdrawal' => self::withdrawalReport($school, $filters, $scopedIds),
            'student.promotion' => self::promotionReport($school, $filters, $scopedIds),
            'student.demographics' => self::demographics($school, $filters),
            'attendance.daily' => self::attendanceDaily($school, $filters, $scopedIds),
            'attendance.monthly' => self::attendanceAggregate($school, $filters, $scopedIds, 'month'),
            'attendance.session' => self::attendanceAggregate($school, $filters, $scopedIds, 'session'),
            'attendance.class-wise' => self::attendanceClassWise($school, $filters),
            'attendance.student-wise' => self::attendanceStudentWise($school, $filters, $scopedIds),
            'attendance.staff' => self::staffAttendanceRows($school, $filters),
            'attendance.late-arrivals' => self::lateArrivals($school, $filters, $scopedIds),
            'attendance.low-attendance' => self::lowAttendance($school, $filters),
            'financial.daily-collection' => self::collectionRows($school, $filters, $scopedIds, 'day'),
            'financial.monthly-collection' => self::collectionRows($school, $filters, $scopedIds, 'month'),
            'financial.session-collection' => self::collectionRows($school, $filters, $scopedIds, 'session'),
            'financial.fee-head' => self::feeHeadRows($school, $filters),
            'financial.outstanding' => self::outstandingRows($school, $filters, $scopedIds, false),
            'financial.defaulter' => self::outstandingRows($school, $filters, $scopedIds, true),
            'financial.student-ledger' => self::ledgerRows($school, $filters, $scopedIds),
            'financial.concession' => self::concessionRows($school, $filters, $scopedIds),
            'financial.refund' => self::refundRows($school, $filters, $scopedIds),
            'financial.income-expense' => self::incomeExpenseRows($school, $filters),
            'academic.exam-results' => self::examResults($school, $filters, $scopedIds),
            'academic.class-performance' => self::classPerformance($school, $filters),
            'academic.subject-performance' => self::subjectPerformance($school, $filters),
            'academic.student-progress' => self::studentProgress($school, $filters, $scopedIds),
            'academic.grade-distribution' => self::gradeDistribution($school, $filters),
            'academic.rank-list' => self::rankList($school, $filters, $scopedIds),
            'academic.homework-completion' => self::homeworkCompletion($school, $filters),
            'hr.employee-directory' => self::employeeDirectory($school, $filters),
            'hr.staff-attendance' => self::staffAttendanceSummary($school, $filters),
            'hr.leave' => self::leaveRows($school, $filters),
            'hr.payroll' => self::payrollRows($school, $filters),
            'hr.salary-history' => self::salaryHistory($school, $filters),
            'operational.transport' => self::transportRows($school, $filters, $scopedIds),
            'operational.library' => self::libraryRows($school, $filters, $scopedIds),
            'operational.hostel' => self::hostelRows($school, $filters, $scopedIds),
            'operational.inventory' => self::inventoryRows($school, $filters),
            'operational.procurement' => self::procurementRows($school, $filters),
            'operational.assets' => self::assetRows($school, $filters),
            default => collect(),
        };

        $rows = self::sortRows($rows, $filters['sort'] ?? null, $filters['dir'] ?? 'asc');
        $summary = self::summaryFor($key, $rows);

        return ['definition' => $def, 'rows' => $rows->values(), 'summary' => $summary];
    }

    public static function paginate(Collection $rows, int $perPage = 25): LengthAwarePaginator
    {
        $page = max(1, (int) request()->input('page', 1));
        $total = $rows->count();

        return new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $total, $perPage, $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }

    public static function sortRows(Collection $rows, ?string $sort, string $dir = 'asc'): Collection
    {
        if (! $sort || $rows->isEmpty() || ! array_key_exists($sort, $rows->first())) {
            return $rows;
        }

        return $dir === 'desc' ? $rows->sortByDesc($sort) : $rows->sortBy($sort);
    }

    private static function summaryFor(string $key, Collection $rows): array
    {
        $summary = ['rows' => $rows->count()];
        foreach (['amount', 'outstanding', 'overdue', 'demanded', 'paid', 'total', 'net', 'gross'] as $moneyKey) {
            if ($rows->isNotEmpty() && array_key_exists($moneyKey, $rows->first()) && is_numeric(str_replace([','], '', (string) $rows->first()[$moneyKey]))) {
                $summary['total_'.$moneyKey] = $rows->sum(fn ($r) => (float) str_replace([','], '', (string) ($r[$moneyKey] ?? 0)));
            }
        }

        return $summary;
    }

    // ---- shared filter helpers ----

    private static function studentQuery(School $school, array $filters, ?array $scopedIds)
    {
        return Student::query()->where('school_id', $school->id)
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('academic_session_id', $v))
            ->when($filters['campus_id'] ?? null, fn ($q, $v) => $q->where('campus_id', $v))
            ->when($filters['class_id'] ?? null, fn ($q, $v) => $q->where('class_id', $v))
            ->when($filters['section_id'] ?? null, fn ($q, $v) => $q->where('section_id', $v))
            ->when($scopedIds !== null, fn ($q) => $q->whereIn('id', $scopedIds));
    }

    private static function dateRange(array $filters): array
    {
        return [$filters['from'] ?? null, $filters['to'] ?? null];
    }

    private static function money(int $paise): string
    {
        return Money::fromPaise($paise);
    }

    // ---- Student reports ----

    private static function studentDirectory(School $school, array $filters, ?array $scopedIds): Collection
    {
        return self::studentQuery($school, $filters, $scopedIds)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->with(['schoolClass', 'section'])->orderBy('first_name')->get()
            ->map(fn ($s) => [
                'student' => $s->fullName(), 'admission_no' => $s->admission_no,
                'class' => $s->schoolClass?->name ?? '—', 'section' => $s->section?->name ?? '—',
                'gender' => ucfirst($s->gender ?? '—'), 'status' => ucfirst($s->status),
                'admission_date' => $s->admission_date?->format('d-m-Y') ?? '—',
            ]);
    }

    private static function classStrength(School $school, array $filters): Collection
    {
        return SchoolClass::where('school_id', $school->id)
            ->when($filters['class_id'] ?? null, fn ($q, $v) => $q->where('id', $v))
            ->orderBy('numeric_level')->get()
            ->map(function ($class) use ($school, $filters) {
                $students = Student::where('school_id', $school->id)->where('class_id', $class->id)
                    ->where('status', 'active')
                    ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('academic_session_id', $v))
                    ->when($filters['section_id'] ?? null, fn ($q, $v) => $q->where('section_id', $v))
                    ->get();

                return [
                    'class' => $class->name, 'total' => $students->count(),
                    'male' => $students->where('gender', 'male')->count(),
                    'female' => $students->where('gender', 'female')->count(),
                    'other' => $students->whereNotIn('gender', ['male', 'female'])->count(),
                ];
            });
    }

    private static function admissionReport(School $school, array $filters, ?array $scopedIds): Collection
    {
        [$from, $to] = self::dateRange($filters);

        return self::studentQuery($school, $filters, $scopedIds)
            ->when($from, fn ($q) => $q->whereDate('admission_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('admission_date', '<=', $to))
            ->with('schoolClass')->orderByDesc('admission_date')->get()
            ->map(fn ($s) => [
                'student' => $s->fullName(), 'admission_no' => $s->admission_no,
                'class' => $s->schoolClass?->name ?? '—',
                'admission_date' => $s->admission_date?->format('d-m-Y') ?? '—',
                'status' => ucfirst($s->status),
            ]);
    }

    private static function withdrawalReport(School $school, array $filters, ?array $scopedIds): Collection
    {
        return self::studentQuery($school, $filters, $scopedIds)
            ->whereIn('status', ['withdrawn', 'transferred'])
            ->with('schoolClass')->orderByDesc('updated_at')->get()
            ->map(fn ($s) => [
                'student' => $s->fullName(), 'admission_no' => $s->admission_no,
                'class' => $s->schoolClass?->name ?? '—', 'status' => ucfirst($s->status),
                'updated' => $s->updated_at?->format('d-m-Y') ?? '—',
            ]);
    }

    private static function promotionReport(School $school, array $filters, ?array $scopedIds): Collection
    {
        return StudentAcademicHistory::query()
            ->whereHas('student', fn ($q) => $q->where('school_id', $school->id)
                ->when($filters['class_id'] ?? null, fn ($qq, $v) => $qq->where('class_id', $v))
                ->when($filters['section_id'] ?? null, fn ($qq, $v) => $qq->where('section_id', $v))
                ->when($scopedIds !== null, fn ($qq) => $qq->whereIn('id', $scopedIds)))
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('academic_session_id', $v))
            ->with(['student', 'academicSession', 'schoolClass'])->orderByDesc('created_at')->get()
            ->map(fn ($h) => [
                'student' => $h->student?->fullName() ?? '—',
                'session' => $h->academicSession?->name ?? '—',
                'class' => $h->schoolClass?->name ?? '—',
                'result' => ucfirst(str_replace('_', ' ', $h->result ?? '—')),
                'attendance' => $h->attendance_percentage !== null ? round((float) $h->attendance_percentage, 1) : '—',
            ]);
    }

    private static function demographics(School $school, array $filters): Collection
    {
        $rows = DB::table('students')
            ->leftJoin('classes', 'students.class_id', '=', 'classes.id')
            ->where('students.school_id', $school->id)->where('students.status', 'active')
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('students.academic_session_id', $v))
            ->when($filters['class_id'] ?? null, fn ($q, $v) => $q->where('students.class_id', $v))
            ->selectRaw('COALESCE(classes.name, ?) as class_name, COALESCE(students.gender, ?) as gender, COUNT(*) as n', ['—', 'not specified'])
            ->groupBy('classes.name', 'students.gender')->orderBy('classes.name')->orderBy('students.gender')->get();

        return $rows->map(fn ($r) => ['class' => $r->class_name, 'gender' => ucfirst($r->gender), 'count' => (int) $r->n]);
    }

    // ---- Attendance reports ----

    private static function attendanceStudentStats(School $school, array $filters, ?array $scopedIds, ?string $from, ?string $to): Collection
    {
        $students = self::studentQuery($school, $filters, $scopedIds)->where('status', 'active')
            ->with('schoolClass')->orderBy('first_name')->get();

        return $students->map(function ($s) use ($filters, $from, $to) {
            $q = AttendanceRecord::where('attendable_type', Student::class)->where('attendable_id', $s->id)
                ->where('status', '!=', 'holiday')
                ->when($filters['academic_session_id'] ?? null, fn ($qq, $v) => $qq->where('academic_session_id', $v))
                ->when($from, fn ($qq) => $qq->whereDate('date', '>=', $from))
                ->when($to, fn ($qq) => $qq->whereDate('date', '<=', $to));
            $total = (clone $q)->count();
            $present = (clone $q)->whereIn('status', ['present', 'late'])->count();
            $absent = (clone $q)->where('status', 'absent')->count();
            $late = (clone $q)->where('status', 'late')->count();

            return [
                'student' => $s->fullName(), 'class' => $s->schoolClass?->name ?? '—',
                'total' => $total, 'present' => $present, 'absent' => $absent, 'late' => $late,
                'percentage' => $total > 0 ? round($present / $total * 100, 1) : null,
            ];
        });
    }

    private static function attendanceDaily(School $school, array $filters, ?array $scopedIds): Collection
    {
        $date = $filters['from'] ?? today()->toDateString();

        return AttendanceRecord::where('school_id', $school->id)->where('attendable_type', Student::class)
            ->whereDate('date', $date)
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('academic_session_id', $v))
            ->when($filters['class_id'] ?? null, fn ($q, $v) => $q->where('class_id', $v))
            ->when($filters['section_id'] ?? null, fn ($q, $v) => $q->where('section_id', $v))
            ->when($scopedIds !== null, fn ($q) => $q->whereIn('attendable_id', $scopedIds))
            ->with(['attendable', 'attendable.schoolClass'])->orderBy('attendable_id')->get()
            ->map(fn ($r) => [
                'date' => $r->date?->format('d-m-Y') ?? '—', 'student' => $r->attendable?->fullName() ?? '—',
                'class' => $r->attendable?->schoolClass?->name ?? '—', 'status' => ucfirst($r->status),
                'arrival' => $r->arrival_time ?? '—', 'departure' => $r->departure_time ?? '—',
            ]);
    }

    private static function attendanceAggregate(School $school, array $filters, ?array $scopedIds, string $mode): Collection
    {
        if ($mode === 'month') {
            $month = $filters['month'] ?? now()->format('Y-m');
            $from = $month.'-01';
            $to = date('Y-m-t', strtotime($from));
        } else {
            $session = AcademicSession::find($filters['academic_session_id'] ?? null)
                ?? AcademicSession::where('school_id', $school->id)->where('is_current', true)->first();
            $from = $session?->start_date?->format('Y-m-d');
            $to = $session?->end_date?->format('Y-m-d');
        }

        return self::attendanceStudentStats($school, $filters, $scopedIds, $from, $to);
    }

    private static function attendanceClassWise(School $school, array $filters): Collection
    {
        [$from, $to] = self::dateRange($filters);

        return SchoolClass::where('school_id', $school->id)
            ->when($filters['class_id'] ?? null, fn ($q, $v) => $q->where('id', $v))
            ->orderBy('numeric_level')->get()
            ->map(function ($class) use ($school, $filters, $from, $to) {
                $studentIds = Student::where('school_id', $school->id)->where('class_id', $class->id)
                    ->where('status', 'active')->pluck('id');
                $q = AttendanceRecord::where('school_id', $school->id)->where('attendable_type', Student::class)
                    ->whereIn('attendable_id', $studentIds)->where('status', '!=', 'holiday')
                    ->when($filters['academic_session_id'] ?? null, fn ($qq, $v) => $qq->where('academic_session_id', $v))
                    ->when($from, fn ($qq) => $qq->whereDate('date', '>=', $from))
                    ->when($to, fn ($qq) => $qq->whereDate('date', '<=', $to));
                $total = (clone $q)->count();
                $present = (clone $q)->whereIn('status', ['present', 'late'])->count();

                return [
                    'class' => $class->name, 'students' => $studentIds->count(),
                    'total' => $total, 'present' => $present,
                    'percentage' => $total > 0 ? round($present / $total * 100, 1) : null,
                ];
            });
    }

    private static function attendanceStudentWise(School $school, array $filters, ?array $scopedIds): Collection
    {
        [$from, $to] = self::dateRange($filters);

        return AttendanceRecord::where('school_id', $school->id)->where('attendable_type', Student::class)
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('academic_session_id', $v))
            ->when($filters['class_id'] ?? null, fn ($q, $v) => $q->where('class_id', $v))
            ->when($filters['section_id'] ?? null, fn ($q, $v) => $q->where('section_id', $v))
            ->when($from, fn ($q) => $q->whereDate('date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('date', '<=', $to))
            ->when($scopedIds !== null, fn ($q) => $q->whereIn('attendable_id', $scopedIds))
            ->with(['attendable', 'attendable.schoolClass'])->orderByDesc('date')->limit(5000)->get()
            ->map(fn ($r) => [
                'date' => $r->date?->format('d-m-Y') ?? '—', 'student' => $r->attendable?->fullName() ?? '—',
                'class' => $r->attendable?->schoolClass?->name ?? '—', 'status' => ucfirst($r->status),
            ]);
    }

    private static function staffAttendanceRows(School $school, array $filters): Collection
    {
        [$from, $to] = self::dateRange($filters);

        return StaffAttendance::where('school_id', $school->id)
            ->when($from, fn ($q) => $q->whereDate('date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('date', '<=', $to))
            ->with('employee')->orderByDesc('date')->limit(5000)->get()
            ->map(fn ($r) => [
                'date' => $r->date?->format('d-m-Y') ?? '—',
                'employee' => trim(($r->employee?->first_name ?? '').' '.($r->employee?->last_name ?? '')) ?: '—',
                'status' => ucfirst($r->status), 'check_in' => $r->check_in ?? '—', 'check_out' => $r->check_out ?? '—',
            ]);
    }

    private static function lateArrivals(School $school, array $filters, ?array $scopedIds): Collection
    {
        [$from, $to] = self::dateRange($filters);

        return AttendanceRecord::where('school_id', $school->id)->where('attendable_type', Student::class)
            ->where('status', 'late')
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('academic_session_id', $v))
            ->when($filters['class_id'] ?? null, fn ($q, $v) => $q->where('class_id', $v))
            ->when($filters['section_id'] ?? null, fn ($q, $v) => $q->where('section_id', $v))
            ->when($from, fn ($q) => $q->whereDate('date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('date', '<=', $to))
            ->when($scopedIds !== null, fn ($q) => $q->whereIn('attendable_id', $scopedIds))
            ->with(['attendable', 'attendable.schoolClass'])->orderByDesc('date')->limit(5000)->get()
            ->map(fn ($r) => [
                'date' => $r->date?->format('d-m-Y') ?? '—', 'student' => $r->attendable?->fullName() ?? '—',
                'class' => $r->attendable?->schoolClass?->name ?? '—', 'arrival' => $r->arrival_time ?? '—',
            ]);
    }

    private static function lowAttendance(School $school, array $filters): Collection
    {
        $sessionId = $filters['academic_session_id'] ?? null;
        $session = $sessionId ? AcademicSession::find($sessionId)
            : AcademicSession::where('school_id', $school->id)->where('is_current', true)->first();
        if (! $session) {
            return collect();
        }
        $threshold = AttendanceService::lowAttendanceThreshold($school->id);

        return collect(AttendanceService::belowThreshold($school->id, $session->id, $threshold))
            ->map(fn ($row) => [
                'student' => $row['student']->fullName(), 'class' => $row['student']->schoolClass?->name ?? '—',
                'total' => $row['stats']['total'], 'percentage' => $row['stats']['percentage'], 'threshold' => $threshold,
            ]);
    }

    // ---- Financial reports (reuse ReportService where it exists) ----

    private static function collectionRows(School $school, array $filters, ?array $scopedIds, string $mode): Collection
    {
        if ($mode === 'day') {
            $filters['from'] = $filters['from'] ?? today()->toDateString();
            $filters['to'] = $filters['to'] ?? today()->toDateString();
        } elseif ($mode === 'month') {
            $month = $filters['month'] ?? now()->format('Y-m');
            $filters['from'] = $month.'-01';
            $filters['to'] = date('Y-m-t', strtotime($filters['from']));
        }

        return ReportService::paymentQuery($school, $filters)
            ->when($scopedIds !== null, fn ($q) => $q->whereIn('fee_payments.student_id', $scopedIds))
            ->with('student')->orderByDesc('paid_at')->limit(5000)->get()
            ->map(fn ($p) => [
                'date' => $p->paid_at?->format('d-m-Y') ?? '—', 'receipt' => $p->receipt_no,
                'student' => $p->student?->fullName() ?? '—', 'method' => ucfirst(str_replace('_', ' ', $p->method)),
                'amount' => self::money((int) $p->amount_paise), 'status' => ucfirst($p->status),
            ]);
    }

    private static function feeHeadRows(School $school, array $filters): Collection
    {
        return collect(ReportService::byHead($school, $filters)['rows'])
            ->map(fn ($r) => ['head' => $r->head, 'payments' => (int) $r->payments, 'amount' => self::money((int) $r->total_paise)]);
    }

    private static function outstandingRows(School $school, array $filters, ?array $scopedIds, bool $defaultersOnly): Collection
    {
        $data = $defaultersOnly ? ReportService::defaulters($school, $filters) : ReportService::outstanding($school, $filters);

        return collect($data['rows'])
            ->when($scopedIds !== null, fn ($c) => $c->filter(fn ($r) => in_array($r['student']->id, $scopedIds, true)))
            ->values()
            ->map(fn ($r) => [
                'student' => $r['student']->fullName(), 'admission_no' => $r['student']->admission_no,
                'demanded' => self::money((int) $r['demanded_paise']), 'paid' => self::money((int) $r['paid_paise']),
                'outstanding' => self::money((int) $r['outstanding_paise']), 'overdue' => self::money((int) $r['overdue_paise']),
            ]);
    }

    private static function ledgerRows(School $school, array $filters, ?array $scopedIds): Collection
    {
        [$from, $to] = self::dateRange($filters);

        return FeeLedgerEntry::where('school_id', $school->id)
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('academic_session_id', $v))
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->when($scopedIds !== null, fn ($q) => $q->whereIn('student_id', $scopedIds))
            ->with('student')->orderByDesc('created_at')->limit(5000)->get()
            ->map(fn ($e) => [
                'date' => $e->created_at?->format('d-m-Y') ?? '—', 'student' => $e->student?->fullName() ?? '—',
                'type' => ucfirst($e->entry_type), 'narration' => $e->narration ?? '—',
                'amount' => self::money((int) $e->amount_paise), 'balance' => self::money((int) $e->balance_paise),
            ]);
    }

    private static function concessionRows(School $school, array $filters, ?array $scopedIds): Collection
    {
        return FeeConcession::where('school_id', $school->id)
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('academic_session_id', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($scopedIds !== null, fn ($q) => $q->whereIn('student_id', $scopedIds))
            ->with('student')->orderByDesc('created_at')->limit(5000)->get()
            ->map(fn ($c) => [
                'student' => $c->student?->fullName() ?? '—', 'type' => ucfirst($c->type),
                'value' => $c->type === 'percentage' ? $c->percent.'%' : self::money((int) $c->amount_paise),
                'status' => ucfirst($c->status), 'requested' => $c->created_at?->format('d-m-Y') ?? '—',
            ]);
    }

    private static function refundRows(School $school, array $filters, ?array $scopedIds): Collection
    {
        return FeeRefund::where('school_id', $school->id)
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('academic_session_id', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($scopedIds !== null, fn ($q) => $q->whereIn('student_id', $scopedIds))
            ->with(['student', 'payment'])->orderByDesc('created_at')->limit(5000)->get()
            ->map(fn ($r) => [
                'student' => $r->student?->fullName() ?? '—', 'receipt' => $r->payment?->receipt_no ?? '—',
                'amount' => self::money((int) $r->amount_paise), 'status' => ucfirst($r->status),
                'requested' => $r->created_at?->format('d-m-Y') ?? '—',
            ]);
    }

    private static function incomeExpenseRows(School $school, array $filters): Collection
    {
        [$from, $to] = self::dateRange($filters);
        $rows = collect();

        $payments = ReportService::paymentQuery($school, $filters)
            ->when($from, fn ($q) => $q->whereDate('fee_payments.paid_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('fee_payments.paid_at', '<=', $to))
            ->with('student')->orderByDesc('paid_at')->limit(2500)->get();
        foreach ($payments as $p) {
            $rows->push(['date' => $p->paid_at?->format('d-m-Y') ?? '—', 'type' => 'Income',
                'description' => 'Fee collection — '.($p->student?->fullName() ?? '—').' ('.$p->receipt_no.')',
                'amount' => self::money((int) $p->amount_paise)]);
        }

        $expenses = Expense::where('school_id', $school->id)
            ->when($from, fn ($q) => $q->whereDate('bill_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('bill_date', '<=', $to))
            ->with('category')->orderByDesc('bill_date')->limit(2500)->get();
        foreach ($expenses as $e) {
            $rows->push(['date' => $e->bill_date?->format('d-m-Y') ?? '—', 'type' => 'Expense',
                'description' => ($e->category?->name ?? 'Expense').' — '.($e->vendor_name ?? '—'),
                'amount' => self::money((int) $e->amount_paise)]);
        }

        return $rows->sortByDesc('date')->values();
    }

    // ---- Academic reports ----

    private static function examResults(School $school, array $filters, ?array $scopedIds): Collection
    {
        return ExamResult::query()
            ->whereHas('exam', fn ($q) => $q->where('school_id', $school->id)
                ->when($filters['academic_session_id'] ?? null, fn ($qq, $v) => $qq->where('academic_session_id', $v))
                ->when($filters['exam_id'] ?? null, fn ($qq, $v) => $qq->where('id', $v)))
            ->when($scopedIds !== null, fn ($q) => $q->whereIn('student_id', $scopedIds))
            ->with(['exam', 'student'])->orderByDesc('percentage')->limit(5000)->get()
            ->map(fn ($r) => [
                'student' => $r->student?->fullName() ?? '—', 'exam' => $r->exam?->name ?? '—',
                'total' => $r->total_marks, 'percentage' => round((float) $r->percentage, 1),
                'grade' => $r->grade ?? '—', 'rank' => $r->rank ?? '—', 'result' => ucfirst($r->status),
            ]);
    }

    private static function classPerformance(School $school, array $filters): Collection
    {
        $exams = Exam::where('school_id', $school->id)
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('academic_session_id', $v))
            ->when($filters['exam_id'] ?? null, fn ($q, $v) => $q->where('id', $v))
            ->when($filters['class_id'] ?? null, fn ($q, $v) => $q->where('class_id', $v))
            ->with('schoolClass')->get();

        return $exams->map(function ($exam) {
            $results = ExamResult::where('exam_id', $exam->id)->get();
            $pass = $results->where('status', 'pass')->count();

            return [
                'exam' => $exam->name, 'class' => $exam->schoolClass?->name ?? '—',
                'students' => $results->count(),
                'average' => $results->count() ? round($results->avg('percentage'), 1) : null,
                'pass' => $results->count() ? round($pass / $results->count() * 100, 1) : null,
            ];
        });
    }

    private static function subjectPerformance(School $school, array $filters): Collection
    {
        return ExamMark::query()
            ->whereHas('exam', fn ($q) => $q->where('school_id', $school->id)
                ->when($filters['academic_session_id'] ?? null, fn ($qq, $v) => $qq->where('academic_session_id', $v))
                ->when($filters['exam_id'] ?? null, fn ($qq, $v) => $qq->where('id', $v)))
            ->with(['examSubject.subject', 'exam'])
            ->get()->groupBy(fn ($m) => $m->exam_id.'|'.$m->examSubject?->subject_id)
            ->map(function ($marks) {
                $first = $marks->first();

                return [
                    'exam' => $first->exam?->name ?? '—',
                    'subject' => $first->examSubject?->subject?->name ?? '—',
                    'students' => $marks->count(),
                    'average' => round($marks->avg('marks_obtained'), 1),
                    'max' => $first->examSubject?->max_marks ?? '—',
                ];
            })->values();
    }

    private static function studentProgress(School $school, array $filters, ?array $scopedIds): Collection
    {
        return AcademicProgress::where('school_id', $school->id)
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('academic_session_id', $v))
            ->when($scopedIds !== null, fn ($q) => $q->whereIn('student_id', $scopedIds))
            ->with(['student', 'subject'])->orderByDesc('created_at')->limit(5000)->get()
            ->map(fn ($p) => [
                'student' => $p->student?->fullName() ?? '—', 'subject' => $p->subject?->name ?? '—',
                'term' => $p->term ?? '—', 'completed' => $p->syllabus_completed, 'total' => $p->syllabus_total,
                'percentage' => $p->syllabus_total > 0 ? round($p->syllabus_completed / $p->syllabus_total * 100, 1) : null,
            ]);
    }

    private static function gradeDistribution(School $school, array $filters): Collection
    {
        $examId = $filters['exam_id'] ?? null;
        $rows = ExamResult::query()
            ->whereHas('exam', fn ($q) => $q->where('school_id', $school->id)
                ->when($filters['academic_session_id'] ?? null, fn ($qq, $v) => $qq->where('academic_session_id', $v))
                ->when($examId, fn ($qq, $v) => $qq->where('id', $v)))
            ->selectRaw('exam_id, grade, COUNT(*) as n')->groupBy('exam_id', 'grade')->orderBy('exam_id')->orderBy('grade')->get();
        $exams = Exam::where('school_id', $school->id)->pluck('name', 'id');

        return $rows->map(fn ($r) => ['exam' => $exams[$r->exam_id] ?? '—', 'grade' => $r->grade ?? '—', 'students' => (int) $r->n]);
    }

    private static function rankList(School $school, array $filters, ?array $scopedIds): Collection
    {
        $examId = $filters['exam_id'] ?? null;
        if (! $examId) {
            return collect();
        }
        $exam = Exam::where('school_id', $school->id)->where('id', $examId)->first();
        if (! $exam) {
            return collect();
        }

        return ExamResult::where('exam_id', $exam->id)
            ->when($scopedIds !== null, fn ($q) => $q->whereIn('student_id', $scopedIds))
            ->with('student')->orderBy('rank')->limit(5000)->get()
            ->map(fn ($r) => [
                'rank' => $r->rank ?? '—', 'student' => $r->student?->fullName() ?? '—',
                'total' => $r->total_marks, 'percentage' => round((float) $r->percentage, 1), 'grade' => $r->grade ?? '—',
            ]);
    }

    private static function homeworkCompletion(School $school, array $filters): Collection
    {
        return Homework::where('school_id', $school->id)
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('academic_session_id', $v))
            ->when($filters['class_id'] ?? null, fn ($q, $v) => $q->where('class_id', $v))
            ->when($filters['section_id'] ?? null, fn ($q, $v) => $q->where('section_id', $v))
            ->with(['schoolClass', 'submissions'])->orderByDesc('assigned_date')->limit(5000)->get()
            ->map(function ($hw) {
                $assigned = Student::where('school_id', $hw->school_id)->where('class_id', $hw->class_id)
                    ->when($hw->section_id, fn ($q) => $q->where('section_id', $hw->section_id))
                    ->where('status', 'active')->count();
                $submitted = $hw->submissions->count();

                return [
                    'homework' => $hw->title, 'class' => $hw->schoolClass?->name ?? '—',
                    'assigned' => $assigned, 'submitted' => $submitted,
                    'completion' => $assigned > 0 ? round($submitted / $assigned * 100, 1) : null,
                ];
            });
    }

    // ---- HR reports ----

    private static function employeeDirectory(School $school, array $filters): Collection
    {
        return Employee::where('school_id', $school->id)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->with('department')->orderBy('first_name')->get()
            ->map(fn ($e) => [
                'employee' => trim($e->first_name.' '.$e->last_name), 'employee_id' => $e->employee_id,
                'type' => ucfirst($e->employment_type ?? '—'), 'department' => $e->department?->name ?? '—',
                'status' => ucfirst($e->status), 'joining_date' => $e->joining_date?->format('d-m-Y') ?? '—',
            ]);
    }

    private static function staffAttendanceSummary(School $school, array $filters): Collection
    {
        [$from, $to] = self::dateRange($filters);
        $employees = Employee::where('school_id', $school->id)->where('status', 'active')->orderBy('first_name')->get();

        return $employees->map(function ($e) use ($school, $from, $to) {
            $q = StaffAttendance::where('school_id', $school->id)->where('employee_id', $e->id)
                ->when($from, fn ($qq) => $qq->whereDate('date', '>=', $from))
                ->when($to, fn ($qq) => $qq->whereDate('date', '<=', $to));
            $total = (clone $q)->count();

            return [
                'employee' => trim($e->first_name.' '.$e->last_name),
                'total' => $total,
                'present' => (clone $q)->where('status', 'present')->count(),
                'absent' => (clone $q)->where('status', 'absent')->count(),
                'late' => (clone $q)->where('status', 'late')->count(),
            ];
        });
    }

    private static function leaveRows(School $school, array $filters): Collection
    {
        return LeaveRequest::query()
            ->whereHas('employee', fn ($q) => $q->where('school_id', $school->id))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->with(['employee', 'leaveType'])->orderByDesc('created_at')->limit(5000)->get()
            ->map(fn ($l) => [
                'employee' => trim(($l->employee?->first_name ?? '').' '.($l->employee?->last_name ?? '')) ?: '—',
                'leave_type' => $l->leaveType?->name ?? '—',
                'from' => $l->start_date?->format('d-m-Y') ?? '—', 'to' => $l->end_date?->format('d-m-Y') ?? '—',
                'days' => $l->days, 'status' => ucfirst($l->status),
            ]);
    }

    private static function payrollRows(School $school, array $filters): Collection
    {
        return PayrollItem::query()
            ->whereHas('run', fn ($q) => $q->where('school_id', $school->id)
                ->when($filters['month'] ?? null, fn ($qq, $v) => $qq->where('month', $v)))
            ->with(['employee', 'run'])->orderByDesc('created_at')->limit(5000)->get()
            ->map(fn ($i) => [
                'employee' => trim(($i->employee?->first_name ?? '').' '.($i->employee?->last_name ?? '')) ?: '—',
                'month' => $i->run?->month ?? '—',
                'gross' => self::money((int) $i->gross_paise),
                'deductions' => self::money((int) $i->deductions_paise),
                'net' => self::money((int) $i->net_paise), 'status' => ucfirst($i->status),
            ]);
    }

    private static function salaryHistory(School $school, array $filters): Collection
    {
        return PayrollItem::query()
            ->whereHas('run', fn ($q) => $q->where('school_id', $school->id))
            ->with(['employee', 'run'])->orderByDesc('created_at')->limit(5000)->get()
            ->map(fn ($i) => [
                'employee' => trim(($i->employee?->first_name ?? '').' '.($i->employee?->last_name ?? '')) ?: '—',
                'month' => $i->run?->month ?? '—',
                'basic' => self::money((int) $i->basic_paise),
                'gross' => self::money((int) $i->gross_paise),
                'net' => self::money((int) $i->net_paise),
            ]);
    }

    // ---- Operational reports ----

    private static function transportRows(School $school, array $filters, ?array $scopedIds): Collection
    {
        return TransportAllocation::query()
            ->whereHas('route', fn ($q) => $q->where('school_id', $school->id))
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('academic_session_id', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($scopedIds !== null, fn ($q) => $q->whereIn('student_id', $scopedIds))
            ->with(['student', 'route', 'vehicle'])->orderByDesc('created_at')->limit(5000)->get()
            ->map(fn ($a) => [
                'student' => $a->student?->fullName() ?? '—', 'route' => $a->route?->name ?? '—',
                'vehicle' => $a->vehicle?->registration_no ?? '—', 'status' => ucfirst($a->status),
            ]);
    }

    private static function libraryRows(School $school, array $filters, ?array $scopedIds): Collection
    {
        return BookIssue::where('school_id', $school->id)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($scopedIds !== null, fn ($q) => $q->whereIn('student_id', $scopedIds))
            ->with(['student', 'book'])->orderByDesc('issue_date')->limit(5000)->get()
            ->map(fn ($i) => [
                'student' => $i->student?->fullName() ?? '—', 'book' => $i->book?->title ?? '—',
                'issue_date' => $i->issue_date?->format('d-m-Y') ?? '—',
                'due_date' => $i->due_date?->format('d-m-Y') ?? '—',
                'status' => ucfirst($i->status), 'fine' => self::money((int) $i->fine_paise),
            ]);
    }

    private static function hostelRows(School $school, array $filters, ?array $scopedIds): Collection
    {
        return HostelAllocation::query()
            ->whereHas('bed.room.hostel', fn ($q) => $q->where('school_id', $school->id))
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('academic_session_id', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($scopedIds !== null, fn ($q) => $q->whereIn('student_id', $scopedIds))
            ->with(['student', 'bed.room.hostel', 'room'])->orderByDesc('allocated_date')->limit(5000)->get()
            ->map(fn ($a) => [
                'student' => $a->student?->fullName() ?? '—',
                'hostel' => $a->bed?->room?->hostel?->name ?? '—',
                'room' => $a->room?->room_no ?? $a->bed?->room?->room_no ?? '—',
                'status' => ucfirst($a->status),
                'allocated' => $a->allocated_date?->format('d-m-Y') ?? '—',
            ]);
    }

    private static function inventoryRows(School $school, array $filters): Collection
    {
        return InventoryItem::where('school_id', $school->id)
            ->when(($filters['status'] ?? null) === 'low_stock', fn ($q) => $q->whereColumn('stock_qty', '<=', 'reorder_level'))
            ->orderBy('name')->get()
            ->map(fn ($i) => [
                'item' => $i->name, 'sku' => $i->sku, 'stock' => $i->stock_qty,
                'reorder_level' => $i->reorder_level, 'unit_price' => self::money((int) $i->unit_price_paise),
                'low_stock' => $i->stock_qty <= $i->reorder_level ? 'Yes' : 'No',
            ]);
    }

    private static function procurementRows(School $school, array $filters): Collection
    {
        return PurchaseOrder::where('school_id', $school->id)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->with('vendor')->orderByDesc('order_date')->limit(5000)->get()
            ->map(fn ($p) => [
                'po' => $p->po_number, 'vendor' => $p->vendor?->name ?? '—',
                'order_date' => $p->order_date?->format('d-m-Y') ?? '—',
                'total' => self::money((int) $p->total_paise), 'status' => ucfirst($p->status),
            ]);
    }

    private static function assetRows(School $school, array $filters): Collection
    {
        return Asset::where('school_id', $school->id)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->orderBy('name')->get()
            ->map(fn ($a) => [
                'asset' => $a->name, 'tag' => $a->asset_tag, 'category' => $a->category ?? '—',
                'location' => $a->location ?? '—', 'status' => ucfirst($a->status),
            ]);
    }
}
