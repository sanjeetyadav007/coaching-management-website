<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    protected function baseQuery(Request $request, ?string $type = null)
    {
        [$school] = DashboardController::context($request);

        return Employee::query()->with(['department', 'user'])
            ->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($type, fn ($q) => $q->where('employment_type', $type))
            ->when($request->input('q'), fn ($q, $v) => $q->where(function ($qq) use ($v) {
                $qq->where('first_name', 'like', "%{$v}%")->orWhere('last_name', 'like', "%{$v}%")
                    ->orWhere('employee_id', 'like', "%{$v}%")->orWhere('designation', 'like', "%{$v}%");
            }))
            ->when($request->input('department_id'), fn ($q, $v) => $q->where('department_id', $v))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->orderBy('first_name');
    }

    public function index(Request $request)
    {
        [$school] = DashboardController::context($request);

        return view('employees.index', [
            'employees' => $this->baseQuery($request)->paginate(15)->withQueryString(),
            'departments' => $school ? Department::where('school_id', $school->id)->get() : collect(),
            'title' => 'Employees',
            'isTeacherList' => false,
        ]);
    }

    public function create(Request $request)
    {
        [$school] = DashboardController::context($request);

        return view('employees.form', [
            'employee' => new Employee(['status' => 'active', 'employment_type' => 'non-teaching']),
            'departments' => $school ? Department::where('school_id', $school->id)->get() : collect(),
            'users' => $school ? User::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'isTeacherForm' => false,
        ]);
    }

    public function store(Request $request)
    {
        [$school] = DashboardController::context($request);
        abort_if(! $school, 404);
        $validated = $request->validate($this->rules($school->id));
        $validated['school_id'] = $school->id;
        $validated['employee_id'] = $this->nextEmployeeId($school->id);
        $employee = Employee::create($validated);

        return redirect()->route('employees.show', $employee)->with('success', 'Employee registered: '.$employee->employee_id.'.');
    }

    public function show(Employee $employee)
    {
        $this->authorize('view', $employee);
        $employee->load(['department', 'user', 'assignments.schoolClass', 'assignments.subject', 'documents.uploadedBy', 'sectionsAsClassTeacher.schoolClass']);

        return view('employees.show', ['employee' => $employee, 'isTeacher' => $employee->isTeacher()]);
    }

    public function edit(Employee $employee)
    {
        $this->authorize('update', $employee);

        return view('employees.form', [
            'employee' => $employee,
            'departments' => Department::where('school_id', $employee->school_id)->get(),
            'users' => User::where('school_id', $employee->school_id)->orderBy('name')->get(),
            'isTeacherForm' => $employee->isTeacher(),
        ]);
    }

    public function update(Request $request, Employee $employee)
    {
        $this->authorize('update', $employee);
        $employee->update($request->validate($this->rules($employee->school_id, $employee->id)));

        return redirect()->route('employees.show', $employee)->with('success', 'Employee updated.');
    }

    public function destroy(Employee $employee)
    {
        $employee->delete();

        return redirect()->route('employees.index')->with('success', 'Employee removed (soft-deleted).');
    }

    public static function nextEmployeeId(string $schoolId): string
    {
        $year = now()->year;
        $count = Employee::where('school_id', $schoolId)->where('employee_id', 'like', "EMP-{$year}-%")->count();
        $seq = $count + 1;
        do {
            $id = sprintf('EMP-%s-%04d', $year, $seq++);
        } while (Employee::where('employee_id', $id)->exists());

        return $id;
    }

    protected function rules(string $schoolId, ?string $ignoreId = null): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'blood_group' => ['nullable', 'string', 'max:5'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'department_id' => ['nullable', 'uuid', Rule::exists('departments', 'id')->where('school_id', $schoolId)],
            'designation' => ['required', 'string', 'max:255'],
            'qualifications' => ['nullable', 'string', 'max:2000'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:60'],
            'joining_date' => ['nullable', 'date'],
            'leaving_date' => ['nullable', 'date', 'after_or_equal:joining_date'],
            'contract_type' => ['nullable', Rule::in(['permanent', 'contract', 'probation', 'part-time'])],
            'contract_end_date' => ['nullable', 'date'],
            'staff_category' => ['nullable', 'string', 'max:100'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
            'employment_type' => ['required', Rule::in(['teaching', 'non-teaching'])],
            'user_id' => ['nullable', 'uuid', 'exists:users,id'],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'on-leave', 'resigned', 'terminated'])],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }
}
