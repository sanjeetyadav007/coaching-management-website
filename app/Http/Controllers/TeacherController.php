<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeacherController extends EmployeeController
{
    public function index(Request $request)
    {
        [$school] = DashboardController::context($request);

        return view('employees.index', [
            'employees' => $this->baseQuery($request, 'teaching')->paginate(15)->withQueryString(),
            'departments' => $school ? Department::where('school_id', $school->id)->get() : collect(),
            'title' => 'Teachers',
            'isTeacherList' => true,
        ]);
    }

    public function create(Request $request)
    {
        [$school] = DashboardController::context($request);

        return view('employees.form', [
            'employee' => new Employee(['status' => 'active', 'employment_type' => 'teaching']),
            'departments' => $school ? Department::where('school_id', $school->id)->get() : collect(),
            'users' => $school ? User::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'isTeacherForm' => true,
        ]);
    }

    public function store(Request $request)
    {
        [$school] = DashboardController::context($request);
        abort_if(! $school, 404);
        $validated = $request->validate($this->rules($school->id));
        $validated['school_id'] = $school->id;
        $validated['employment_type'] = 'teaching';
        $validated['employee_id'] = self::nextEmployeeId($school->id);
        $employee = Employee::create($validated);

        return redirect()->route('teachers.show', $employee)->with('success', 'Teacher registered: '.$employee->employee_id.'.');
    }

    public function show(Employee $employee)
    {
        abort_if(! $employee->isTeacher(), 404);
        $this->authorize('view', $employee);
        $employee->load(['department', 'user', 'assignments.schoolClass', 'assignments.subject', 'documents.uploadedBy', 'sectionsAsClassTeacher.schoolClass']);

        return view('employees.show', ['employee' => $employee, 'isTeacher' => true]);
    }

    public function assignForm(Employee $employee)
    {
        $this->authorize('update', $employee);

        return view('teachers.assign', [
            'employee' => $employee,
            'classes' => SchoolClass::where('school_id', $employee->school_id)->orderBy('numeric_level')->orderBy('name')->get(),
            'subjects' => Subject::where('school_id', $employee->school_id)->orderBy('name')->get(),
        ]);
    }

    public function assign(Request $request, Employee $employee)
    {
        $this->authorize('update', $employee);
        $validated = $request->validate([
            'class_id' => ['required', 'uuid', 'exists:classes,id'],
            'subject_id' => ['nullable', 'uuid', 'exists:subjects,id'],
            'assignment_type' => ['required', Rule::in(['subject', 'class-teacher'])],
            'academic_session_id' => ['nullable', 'uuid', 'exists:academic_sessions,id'],
        ]);
        TeacherAssignment::firstOrCreate([
            'employee_id' => $employee->id,
            'class_id' => $validated['class_id'],
            'subject_id' => $validated['subject_id'] ?? null,
            'assignment_type' => $validated['assignment_type'],
        ], ['academic_session_id' => $validated['academic_session_id'] ?? null]);

        return redirect()->route('teachers.show', $employee)->with('success', 'Assignment saved.');
    }

    public function unassign(Employee $employee, TeacherAssignment $assignment)
    {
        $this->authorize('update', $employee);
        abort_if($assignment->employee_id !== $employee->id, 404);
        $assignment->delete();

        return back()->with('success', 'Assignment removed.');
    }
}
