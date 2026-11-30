<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceLock;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\BiometricConsent;
use App\Models\Employee;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\TeacherAssignment;
use App\Services\AttendanceService;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    /** Sections the signed-in user may mark attendance for. */
    public static function markableSectionIds(Request $request): array
    {
        $user = $request->user();
        if ($user->can('attendance.manage') || $user->hasRoleName('Principal') || $user->hasRoleName('Vice Principal') || $user->hasRoleName('Academic Coordinator') || $user->hasRoleName('School Admin') || $user->hasRoleName('Super Admin')) {
            $school = $user->school ?? \App\Models\School::first();
            return $school ? Section::whereIn('class_id', SchoolClass::where('school_id', $school->id)->pluck('id'))->pluck('id')->all() : [];
        }
        $employeeIds = Employee::where('user_id', $user->id)->pluck('id');
        $classIds = TeacherAssignment::whereIn('employee_id', $employeeIds)->pluck('class_id');
        $sectionIds = Section::whereIn('class_id', $classIds)->pluck('id')
            ->merge(Section::where('class_teacher_user_id', $user->id)->pluck('id'))->unique()->values()->all();
        return $sectionIds;
    }

    public function index(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        $sectionId = $request->input('section_id');
        $date = $request->input('date', now()->toDateString());
        $sections = Section::whereIn('id', self::markableSectionIds($request))->with('schoolClass')->get();
        $section = $sectionId ? Section::find($sectionId) : $sections->first();
        $students = collect();
        $records = collect();
        if ($section) {
            $students = Student::where('class_id', $section->class_id)->where('section_id', $section->id)
                ->where('status', 'active')->orderBy('first_name')->get();
            $records = AttendanceRecord::where('attendable_type', Student::class)
                ->whereIn('attendable_id', $students->pluck('id'))->whereDate('date', $date)->get()->keyBy('attendable_id');
        }
        return view('attendance.index', ['sections' => $sections, 'section' => $section, 'date' => $date,
            'students' => $students, 'records' => $records, 'session' => $session,
            'locked' => $section && $school ? AttendanceService::isLocked($school->id, $section->class_id, $section->id, $date) : false]);
    }

    public function store(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school || ! $session, 404);
        $v = $request->validate([
            'section_id' => ['required', 'uuid', 'exists:sections,id'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'attendance' => ['required', 'array'],
            'attendance.*.status' => ['required', Rule::in(AttendanceService::STATUSES)],
            'attendance.*.arrival_time' => ['nullable', 'date_format:H:i'],
            'attendance.*.departure_time' => ['nullable', 'date_format:H:i'],
            'attendance.*.remarks' => ['nullable', 'string', 'max:500'],
        ]);
        $section = Section::findOrFail($v['section_id']);
        abort_unless(in_array($section->id, self::markableSectionIds($request)), 403, 'You are not assigned to this section.');
        if (AttendanceService::isLocked($school->id, $section->class_id, $section->id, $v['date'])) {
            return back()->withErrors(['attendance' => 'Attendance for this date is locked. Request a correction instead.'])->withInput();
        }
        $saved = 0;
        $absentStudents = [];
        DB::transaction(function () use ($v, $school, $session, $section, $request, &$saved, &$absentStudents) {
            foreach ($v['attendance'] as $studentId => $row) {
                $student = Student::find($studentId);
                if (! $student || $student->section_id !== $section->id) continue;
                AttendanceService::upsertRecord(
                    ['attendable_type' => Student::class, 'attendable_id' => $student->id, 'date' => $v['date']],
                    ['school_id' => $school->id, 'academic_session_id' => $session->id, 'class_id' => $section->class_id,
                     'section_id' => $section->id, 'status' => $row['status'], 'marked_by' => $request->user()->id,
                     'method' => 'manual', 'arrival_time' => $row['arrival_time'] ?? null,
                     'departure_time' => $row['departure_time'] ?? null, 'remarks' => $row['remarks'] ?? null]);
                $saved++;
                if ($row['status'] === 'absent') {
                    $absentStudents[] = $student;
                }
            }
        });
        // Phase 6: absent → notify parent (notification rules); a student
        // dropping below the threshold fires the low-attendance automation.
        foreach ($absentStudents as $student) {
            \App\Services\NotificationRuleEngine::handle('student.absent', [
                'school' => $school, 'student' => $student,
                'student_name' => $student->fullName(), 'date' => $v['date'],
            ]);
            $stats = AttendanceService::percentage($student, $session->id);
            $threshold = AttendanceService::lowAttendanceThreshold($school->id);
            if ($stats['total'] >= 5 && $stats['percentage'] !== null && $stats['percentage'] < $threshold) {
                \App\Services\AutomationService::evaluate('attendance_below_threshold', [
                    'school' => $school, 'student' => $student,
                    'attendance_percentage' => $stats['percentage'], 'threshold' => $threshold,
                ]);
            }
        }
        return redirect()->route('attendance.index', ['section_id' => $section->id, 'date' => $v['date']])
            ->with('success', "Attendance saved for {$saved} student(s).");
    }

    /** Student-wise attendance + percentage (parent sees only linked children). */
    public function student(Request $request, Student $student)
    {
        $this->ensureSchoolScope($student);
        $user = $request->user();
        if ($user->hasRoleName('Parent/Guardian') && ! in_array($student->id, $user->linkedStudentIds(), true)) abort(403);
        if ($user->hasRoleName('Student') && $student->user_id !== $user->id) abort(403);
        [$school, $session] = DashboardController::context($request);
        $from = $request->input('from');
        $to = $request->input('to');
        $stats = AttendanceService::percentage($student, $session?->id, $from, $to);
        $records = AttendanceRecord::where('attendable_type', Student::class)->where('attendable_id', $student->id)
            ->when($session, fn ($q) => $q->where('academic_session_id', $session->id))
            ->when($from, fn ($q) => $q->whereDate('date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('date', '<=', $to))
            ->orderByDesc('date')->paginate(20)->withQueryString();
        return view('attendance.student', ['student' => $student, 'stats' => $stats, 'records' => $records, 'session' => $session]);
    }

    public function analytics(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school || ! $session, 404);
        $month = $request->input('month', now()->format('Y-m'));
        $from = $month.'-01';
        $to = date('Y-m-t', strtotime($from));
        $classRows = [];
        foreach (SchoolClass::where('school_id', $school->id)->orderBy('numeric_level')->get() as $class) {
            $students = Student::where('school_id', $school->id)->where('class_id', $class->id)->where('status', 'active')->get();
            $tot = $pre = $abs = $late = 0;
            foreach ($students as $s) {
                $st = AttendanceService::percentage($s, $session->id, $from, $to);
                $tot += $st['total']; $pre += $st['present']; $abs += $st['absent']; $late += $st['late'];
            }
            $classRows[] = ['class' => $class, 'students' => $students->count(), 'total' => $tot,
                'present_pct' => $tot ? round($pre / $tot * 100, 1) : null, 'absent' => $abs, 'late' => $late];
        }
        $below = AttendanceService::belowThreshold($school->id, $session->id);
        return view('attendance.analytics', ['classRows' => $classRows, 'below' => $below, 'month' => $month,
            'session' => $session, 'threshold' => AttendanceService::lowAttendanceThreshold($school->id)]);
    }

    public function export(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school || ! $session, 404);
        $v = $request->validate(['section_id' => ['nullable', 'uuid', 'exists:sections,id'],
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $rows = AttendanceRecord::with('attendable')->where('school_id', $school->id)
            ->where('academic_session_id', $session->id)->where('attendable_type', Student::class)
            ->when($v['section_id'] ?? null, fn ($q, $id) => $q->where('section_id', $id))
            ->when($v['from'] ?? null, fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($v['to'] ?? null, fn ($q, $d) => $q->whereDate('date', '<=', $d))
            ->orderBy('date')->get();
        $filename = 'attendance-'.$session->name.'-'.now()->format('Ymd').'.csv';
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Student', 'Admission No', 'Class', 'Status', 'Method', 'Arrival', 'Departure']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->date->format('Y-m-d'), $r->attendable?->fullName(), $r->attendable?->admission_no,
                    $r->attendable?->schoolClass?->name, $r->status, $r->method, $r->arrival_time, $r->departure_time]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    // ---- QR / ID-card check-in ----
    public function qrForm()
    {
        return view('attendance.qr');
    }
    public function qrStore(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school || ! $session, 404);
        $v = $request->validate(['qr_payload' => ['required', 'string', 'max:500'], 'date' => ['nullable', 'date', 'before_or_equal:today']]);
        $student = AttendanceService::resolveFromQr($school->id, $v['qr_payload']);
        if (! $student) {
            return back()->withErrors(['qr_payload' => 'No student matches this QR code / ID. Check the ID card and try again.'])->withInput();
        }
        $date = $v['date'] ?? now()->toDateString();
        if (AttendanceService::isLocked($school->id, $student->class_id, $student->section_id, $date)) {
            return back()->withErrors(['qr_payload' => 'Attendance for this date is locked.'])->withInput();
        }
        $record = AttendanceService::upsertRecord(
            ['attendable_type' => Student::class, 'attendable_id' => $student->id, 'date' => $date],
            ['school_id' => $school->id, 'academic_session_id' => $session->id, 'class_id' => $student->class_id,
             'section_id' => $student->section_id, 'status' => 'present', 'marked_by' => $request->user()->id,
             'method' => 'qr', 'arrival_time' => now()->format('H:i')]);
        return back()->with('success', 'Checked in: '.$student->fullName().' ('.$student->student_id.') — present via QR at '.now()->format('H:i').'.');
    }

    // ---- Corrections ----
    public function corrections(Request $request)
    {
        [$school] = DashboardController::context($request);
        $items = AttendanceCorrection::query()->with(['record.attendable', 'requestedBy'])
            ->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('created_at')->paginate(15)->withQueryString();
        return view('attendance.corrections', ['items' => $items]);
    }
    public function correctionStore(Request $request)
    {
        [$school] = DashboardController::context($request);
        abort_if(! $school, 404);
        $v = $request->validate(['attendance_record_id' => ['required', 'uuid', 'exists:attendance_records,id'],
            'requested_status' => ['required', Rule::in(AttendanceService::STATUSES)], 'reason' => ['required', 'string', 'max:1000']]);
        $record = AttendanceRecord::findOrFail($v['attendance_record_id']);
        if ($record->status === $v['requested_status']) {
            return back()->withErrors(['requested_status' => 'The record already has this status.']);
        }
        $correction = AttendanceCorrection::create(['school_id' => $school->id, 'attendance_record_id' => $record->id,
            'requested_by' => $request->user()->id, 'requested_status' => $v['requested_status'],
            'current_status' => $record->status, 'reason' => $v['reason']]);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'attendance.correction.request', 'module' => 'attendance',
            'record_type' => AttendanceCorrection::class, 'record_id' => $correction->id,
            'old_values' => ['status' => $record->status], 'new_values' => ['requested_status' => $v['requested_status'], 'reason' => $v['reason']],
            'ip_address' => $request->ip()]);

        return redirect()->route('attendance.corrections')->with('success', 'Correction requested. It needs approval before it applies.');
    }
    public function correctionReview(Request $request, AttendanceCorrection $correction)
    {
        $this->ensureSchoolScope($correction);
        $v = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])], 'review_note' => ['nullable', 'string', 'max:500']]);
        if ($correction->status !== 'pending') {
            return back()->withErrors(['correction' => 'This correction has already been reviewed.']);
        }
        DB::transaction(function () use ($correction, $v, $request) {
            $correction->update(['status' => $v['status'], 'reviewed_by' => $request->user()->id, 'review_note' => $v['review_note'] ?? null]);
            if ($v['status'] === 'approved') {
                $correction->record->update(['status' => $correction->requested_status]);
            }
        });
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'attendance.correction.'.($v['status'] === 'approved' ? 'approve' : 'reject'), 'module' => 'attendance',
            'record_type' => AttendanceCorrection::class, 'record_id' => $correction->id,
            'old_values' => ['status' => $correction->current_status], 'new_values' => ['status' => $correction->requested_status, 'review' => $v['status'], 'review_note' => $v['review_note'] ?? null],
            'ip_address' => $request->ip()]);

        return redirect()->route('attendance.corrections')->with('success', 'Correction '.$v['status'].'.');
    }

    // ---- Locks ----
    public function locks(Request $request)
    {
        [$school] = DashboardController::context($request);
        $locks = AttendanceLock::query()->when($school, fn ($q) => $q->where('school_id', $school->id))->orderByDesc('date_from')->paginate(15);
        $classes = $school ? SchoolClass::where('school_id', $school->id)->orderBy('numeric_level')->get() : collect();
        return view('attendance.locks', ['locks' => $locks, 'classes' => $classes]);
    }
    public function lockStore(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school || ! $session, 404);
        $v = $request->validate(['class_id' => ['nullable', 'uuid', 'exists:classes,id'], 'section_id' => ['nullable', 'uuid', 'exists:sections,id'],
            'date_from' => ['required', 'date'], 'date_to' => ['required', 'date', 'after_or_equal:date_from'], 'reason' => ['nullable', 'string']]);
        $v['school_id'] = $school->id;
        $v['academic_session_id'] = $session->id;
        $v['locked_by'] = $request->user()->id;
        AttendanceLock::create($v);
        return redirect()->route('attendance.locks')->with('success', 'Attendance locked for the selected range.');
    }
    public function lockDestroy(AttendanceLock $lock)
    {
        $this->ensureSchoolScope($lock);
        $lock->delete();
        return redirect()->route('attendance.locks')->with('success', 'Attendance lock removed.');
    }

    // ---- Biometric / face recognition: integration-ready only ----
    public function biometric(Request $request)
    {
        [$school] = DashboardController::context($request);
        $consents = BiometricConsent::query()->with('student')
            ->when($school, fn ($q) => $q->where('school_id', $school->id))->orderByDesc('created_at')->paginate(15);
        $students = Student::query()->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->visibleTo($request->user())->orderBy('first_name')->limit(200)->get();
        return view('attendance.biometric', ['consents' => $consents, 'students' => $students,
            'faceEnabled' => SettingsService::get($school?->id ?? '', 'biometric_face_enabled', '0') === '1',
            'fingerprintEnabled' => SettingsService::get($school?->id ?? '', 'biometric_fingerprint_enabled', '0') === '1']);
    }
    public function biometricSettings(Request $request)
    {
        [$school] = DashboardController::context($request);
        abort_if(! $school, 404);
        $v = $request->validate(['biometric_face_enabled' => ['nullable', 'boolean'], 'biometric_fingerprint_enabled' => ['nullable', 'boolean'],
            'biometric_provider' => ['nullable', 'string', 'max:255']]);
        // No provider is connected: enabling the toggle only records intent;
        // the status shown is always "Not connected" until a provider is configured in Phase 7.
        SettingsService::put($school->id, 'biometric_face_enabled', $request->boolean('biometric_face_enabled') ? '1' : '0');
        SettingsService::put($school->id, 'biometric_fingerprint_enabled', $request->boolean('biometric_fingerprint_enabled') ? '1' : '0');
        SettingsService::put($school->id, 'biometric_provider', $v['biometric_provider'] ?? '');
        return redirect()->route('attendance.biometric')->with('success', 'Biometric settings saved. Status remains Not connected — no recognition provider is configured.');
    }
    public function consentStore(Request $request)
    {
        [$school] = DashboardController::context($request);
        abort_if(! $school, 404);
        $v = $request->validate(['student_id' => ['required', 'uuid', 'exists:students,id'], 'method' => ['required', Rule::in(['face', 'fingerprint'])],
            'status' => ['required', Rule::in(['granted', 'withdrawn'])], 'note' => ['nullable', 'string']]);
        $this->ensureSchoolScope(Student::findOrFail($v['student_id']));
        $consent = BiometricConsent::updateOrCreate(
            ['student_id' => $v['student_id'], 'method' => $v['method']],
            ['school_id' => $school->id, 'status' => $v['status'], 'consented_by' => $request->user()->id,
             'consented_at' => $v['status'] === 'granted' ? now() : null,
             'withdrawn_at' => $v['status'] === 'withdrawn' ? now() : null, 'note' => $v['note'] ?? null]);
        return redirect()->route('attendance.biometric')->with('success', 'Consent record saved for '.$consent->student->fullName().'.');
    }
}
