<?php

namespace App\Http\Controllers;

use App\Models\Appraisal;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\EmployeeExit;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\StaffAttendance;
use App\Services\LeaveService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class HrController extends Controller
{
    private function school(Request $request)
    {
        [$school] = DashboardController::context($request);

        return $school;
    }

    // --- Dashboard ---
    public function index(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);

        return view('hr.index', ['school' => $school,
            'employees' => Employee::where('school_id', $school->id)->where('status', 'active')->count(),
            'pendingLeaves' => LeaveRequest::whereHas('employee', fn ($q) => $q->where('school_id', $school->id))->where('status', 'pending')->count(),
            'openJobs' => JobPosting::where('school_id', $school->id)->where('status', 'open')->count(),
            'pendingExits' => EmployeeExit::whereHas('employee', fn ($q) => $q->where('school_id', $school->id))->where('status', 'pending')->count(),
            'recentLeaves' => LeaveRequest::whereHas('employee', fn ($q) => $q->where('school_id', $school->id))->with(['employee', 'leaveType'])->latest()->limit(8)->get(),
            'recentApplications' => JobApplication::whereHas('posting', fn ($q) => $q->where('school_id', $school->id))->with('posting')->latest()->limit(8)->get(),
        ]);
    }

    // --- Designations ---
    public function designations(Request $request)
    {
        $school = $this->school($request);
        $designations = Designation::query()->with('department')->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->orderBy('title')->paginate(15)->withQueryString();

        return view('hr.designations', ['designations' => $designations, 'school' => $school,
            'departments' => $school ? Department::where('school_id', $school->id)->orderBy('name')->get() : collect()]);
    }

    public function designationStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['title' => 'required|string|max:255', 'code' => 'required|string|max:50', 'department_id' => 'nullable|exists:departments,id', 'description' => 'nullable|string']);
        $v['school_id'] = $school->id;
        Designation::create($v);

        return back()->with('success', 'Designation added.');
    }

    // --- Recruitment ---
    public function jobs(Request $request)
    {
        $school = $this->school($request);
        $jobs = JobPosting::query()->with(['department', 'designation'])->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('created_at')->paginate(15)->withQueryString();

        return view('hr.jobs', ['jobs' => $jobs, 'school' => $school,
            'departments' => $school ? Department::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'designations' => $school ? Designation::where('school_id', $school->id)->orderBy('title')->get() : collect()]);
    }

    public function jobStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['title' => 'required|string|max:255', 'department_id' => 'nullable|exists:departments,id',
            'designation_id' => 'nullable|exists:designations,id', 'description' => 'nullable|string',
            'vacancies' => 'required|integer|min:1', 'closing_date' => 'nullable|date', 'status' => 'required|in:open,closed']);
        $v['school_id'] = $school->id;
        JobPosting::create($v);

        return back()->with('success', 'Job posting created.');
    }

    public function jobShow(JobPosting $job)
    {
        $this->ensureSchoolScope($job);

        return view('hr.job-show', ['job' => $job->load(['applications.interviews', 'department', 'designation'])]);
    }

    public function applicationStore(Request $request, JobPosting $job)
    {
        $this->ensureSchoolScope($job);
        $v = $request->validate(['applicant_name' => 'required|string|max:255', 'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20', 'notes' => 'nullable|string']);
        $v['job_posting_id'] = $job->id;
        if ($request->hasFile('resume')) {
            $v['resume_path'] = $request->file('resume')->store('hr/resumes', 'local');
        }
        JobApplication::create($v);

        return back()->with('success', 'Application recorded.');
    }

    public function applicationStatus(Request $request, JobApplication $application)
    {
        $this->ensureSchoolScope($application->posting);
        $v = $request->validate(['status' => 'required|in:applied,shortlisted,interviewed,selected,rejected', 'notes' => 'nullable|string']);
        $application->update($v);

        return back()->with('success', 'Application status updated.');
    }

    public function interviewStore(Request $request, JobApplication $application)
    {
        $this->ensureSchoolScope($application->posting);
        $v = $request->validate(['interviewer_employee_id' => 'nullable|exists:employees,id', 'scheduled_at' => 'required|date',
            'mode' => 'required|in:in-person,video,phone', 'feedback' => 'nullable|string', 'rating' => 'nullable|numeric|min:0|max:10']);
        $v['job_application_id'] = $application->id;
        Interview::create($v);

        return back()->with('success', 'Interview scheduled.');
    }

    public function interviewStatus(Request $request, Interview $interview)
    {
        $this->ensureSchoolScope($interview->application->posting);
        $v = $request->validate(['status' => 'required|in:scheduled,completed,cancelled', 'feedback' => 'nullable|string', 'rating' => 'nullable|numeric|min:0|max:10']);
        $interview->update($v);

        return back()->with('success', 'Interview updated.');
    }

    // --- Contracts & documents ---
    public function contracts(Request $request, Employee $employee)
    {
        $this->ensureSchoolScope($employee);

        return view('hr.contracts', ['employee' => $employee, 'contracts' => $employee->contracts()->latest()->paginate(10)]);
    }

    public function contractStore(Request $request, Employee $employee)
    {
        $this->ensureSchoolScope($employee);
        $v = $request->validate(['contract_type' => 'required|string|max:100', 'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date', 'salary_paise' => 'nullable|integer|min:0',
            'terms' => 'nullable|string', 'status' => 'required|in:active,expired,terminated']);
        $v['employee_id'] = $employee->id;
        $v['salary_paise'] = $v['salary_paise'] ?? 0;
        if ($request->hasFile('document')) {
            $v['document_path'] = $request->file('document')->store('hr/contracts', 'local');
        }
        EmployeeContract::create($v);

        return back()->with('success', 'Contract saved.');
    }

    // --- Staff attendance ---
    public function staffAttendance(Request $request)
    {
        $school = $this->school($request);
        $date = $request->input('date', today()->toDateString());
        $records = StaffAttendance::query()->with('employee')->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->whereDate('date', $date)->orderBy('employee_id')->paginate(25)->withQueryString();

        return view('hr.staff-attendance', ['records' => $records, 'school' => $school, 'date' => $date,
            'employees' => $school ? Employee::where('school_id', $school->id)->where('status', 'active')->orderBy('first_name')->get() : collect()]);
    }

    public function staffAttendanceStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['employee_id' => 'required|exists:employees,id', 'date' => 'required|date',
            'status' => 'required|in:present,absent,late,half_day,leave', 'check_in' => 'nullable', 'check_out' => 'nullable', 'remarks' => 'nullable|string']);
        $employee = Employee::findOrFail($v['employee_id']);
        $this->ensureSchoolScope($employee);
        StaffAttendance::updateOrCreate(
            ['employee_id' => $employee->id, 'date' => $v['date']],
            array_merge($v, ['school_id' => $school->id])
        );

        return back()->with('success', 'Staff attendance marked.');
    }

    // --- Leave ---
    public function leaves(Request $request)
    {
        $school = $this->school($request);
        $leaves = LeaveRequest::query()->with(['employee', 'leaveType'])->whereHas('employee', fn ($q) => $q->when($school, fn ($s) => $s->where('school_id', $school->id)))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('employee_id'), fn ($q, $v) => $q->where('employee_id', $v))
            ->latest()->paginate(15)->withQueryString();

        return view('hr.leaves', ['leaves' => $leaves, 'school' => $school,
            'employees' => $school ? Employee::where('school_id', $school->id)->orderBy('first_name')->get() : collect(),
            'leaveTypes' => $school ? LeaveType::where('school_id', $school->id)->orderBy('name')->get() : collect()]);
    }

    public function leaveTypeStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['name' => 'required|string|max:255', 'code' => 'required|string|max:50',
            'days_per_year' => 'required|numeric|min:0', 'carry_forward' => 'nullable|boolean', 'is_paid' => 'nullable|boolean']);
        $v['school_id'] = $school->id;
        $v['carry_forward'] = (bool) ($v['carry_forward'] ?? false);
        $v['is_paid'] = (bool) ($v['is_paid'] ?? true);
        LeaveType::create($v);

        return back()->with('success', 'Leave type added.');
    }

    public function leaveBalances(Request $request, Employee $employee)
    {
        $this->ensureSchoolScope($employee);
        $year = $request->input('year', (string) now()->year);
        $types = LeaveType::where('school_id', $employee->school_id)->orderBy('name')->get();
        $balances = [];
        foreach ($types as $type) {
            $balances[] = LeaveService::balanceFor($employee, $type, $year);
        }

        return view('hr.leave-balances', ['employee' => $employee, 'balances' => $balances, 'year' => $year]);
    }

    public function leaveStore(Request $request)
    {
        $v = $request->validate(['employee_id' => 'required|exists:employees,id', 'leave_type_id' => 'required|exists:leave_types,id',
            'start_date' => 'required|date', 'end_date' => 'required|date|after_or_equal:start_date', 'reason' => 'required|string|max:1000']);
        $employee = Employee::findOrFail($v['employee_id']);
        $this->ensureSchoolScope($employee);
        $type = LeaveType::findOrFail($v['leave_type_id']);
        try {
            LeaveService::requestLeave($employee, $type, $v['start_date'], $v['end_date'], $v['reason']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors($e->getMessage())->withInput();
        }

        return back()->with('success', 'Leave request submitted for approval.');
    }

    public function leaveReview(Request $request, LeaveRequest $leave)
    {
        $this->ensureSchoolScope($leave->employee);
        $v = $request->validate(['approve' => 'required|boolean', 'review_notes' => 'nullable|string']);
        try {
            $leave = LeaveService::reviewLeave($leave, (bool) $v['approve'], $request->user(), $v['review_notes'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors($e->getMessage());
        }

        // Phase 6: leave approved → notify the employee + update leave balance via automation.
        if ($leave->status === 'approved') {
            $leave->load(['employee', 'leaveType']);
            \App\Services\NotificationRuleEngine::handle('leave.approved', [
                'school' => $request->user()->school, 'employee' => $leave->employee,
                'leave_type' => $leave->leaveType?->name,
                'start_date' => $leave->start_date?->format('d-m-Y'),
                'end_date' => $leave->end_date?->format('d-m-Y'),
            ]);
            \App\Services\AutomationService::evaluate('leave_approved', [
                'school' => $request->user()->school, 'leave_request' => $leave,
                'employee' => $leave->employee,
            ]);
        }

        return back()->with('success', $v['approve'] ? 'Leave approved and balance deducted.' : 'Leave rejected.');
    }

    // --- Appraisals ---
    public function appraisals(Request $request)
    {
        $school = $this->school($request);
        $appraisals = Appraisal::query()->with(['employee', 'reviewer'])->whereHas('employee', fn ($q) => $q->when($school, fn ($s) => $s->where('school_id', $school->id)))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->latest()->paginate(15)->withQueryString();

        return view('hr.appraisals', ['appraisals' => $appraisals, 'school' => $school,
            'employees' => $school ? Employee::where('school_id', $school->id)->orderBy('first_name')->get() : collect()]);
    }

    public function appraisalStore(Request $request)
    {
        $v = $request->validate(['employee_id' => 'required|exists:employees,id', 'period' => 'required|string|max:100',
            'rating' => 'nullable|numeric|min:0|max:10', 'strengths' => 'nullable|string', 'improvements' => 'nullable|string',
            'reviewer_employee_id' => 'nullable|exists:employees,id', 'status' => 'required|in:draft,submitted,approved',
            'academic_session_id' => 'nullable|exists:academic_sessions,id']);
        $employee = Employee::findOrFail($v['employee_id']);
        $this->ensureSchoolScope($employee);
        Appraisal::create($v);

        return back()->with('success', 'Appraisal saved.');
    }

    // --- Resignation / exit ---
    public function exits(Request $request)
    {
        $school = $this->school($request);
        $exits = EmployeeExit::query()->with('employee')->whereHas('employee', fn ($q) => $q->when($school, fn ($s) => $s->where('school_id', $school->id)))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->latest()->paginate(15)->withQueryString();

        return view('hr.exits', ['exits' => $exits, 'school' => $school,
            'employees' => $school ? Employee::where('school_id', $school->id)->orderBy('first_name')->get() : collect()]);
    }

    public function exitStore(Request $request)
    {
        $v = $request->validate(['employee_id' => 'required|exists:employees,id', 'resignation_date' => 'required|date',
            'last_working_date' => 'nullable|date', 'reason' => 'nullable|string', 'type' => 'required|in:resignation,termination,retirement',
            'exit_notes' => 'nullable|string']);
        $employee = Employee::findOrFail($v['employee_id']);
        $this->ensureSchoolScope($employee);
        EmployeeExit::create(array_merge($v, ['status' => 'pending']));

        return back()->with('success', 'Resignation / exit recorded.');
    }

    public function exitReview(Request $request, EmployeeExit $exit)
    {
        $this->ensureSchoolScope($exit->employee);
        $v = $request->validate(['status' => 'required|in:approved,completed', 'clearance_status' => 'nullable|in:pending,cleared', 'exit_notes' => 'nullable|string']);
        $exit->update($v);
        if ($v['status'] === 'completed') {
            $exit->employee->update(['status' => 'inactive', 'leaving_date' => $exit->last_working_date ?? today()->toDateString()]);
        }

        return back()->with('success', 'Exit updated.');
    }
}
