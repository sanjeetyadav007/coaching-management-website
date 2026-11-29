<?php

namespace App\Http\Controllers;

use App\Models\ParentGuardian;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

class ParentController extends Controller
{
    public function index(Request $request)
    {
        [$school] = DashboardController::context($request);
        $query = ParentGuardian::query()->with(['students', 'user'])
            ->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('q'), fn ($q, $v) => $q->where(function ($qq) use ($v) {
                $qq->where('first_name', 'like', "%{$v}%")->orWhere('last_name', 'like', "%{$v}%")
                    ->orWhere('phone', 'like', "%{$v}%")->orWhere('email', 'like', "%{$v}%");
            }))
            ->orderBy('first_name');

        // A signed-in parent sees only their own profile.
        if ($request->user()->hasRoleName('Parent/Guardian') && ! $request->user()->can('parents.manage')) {
            $query->where('user_id', $request->user()->id);
        }

        return view('parents.index', ['parents' => $query->paginate(15)->withQueryString()]);
    }

    public function create(Request $request)
    {
        [$school] = DashboardController::context($request);

        return view('parents.form', [
            'parent' => new ParentGuardian(['school_id' => $school?->id, 'status' => 'active']),
            'students' => $school ? Student::where('school_id', $school->id)->orderBy('first_name')->get() : collect(),
            'selectedStudents' => [],
        ]);
    }

    public function store(Request $request)
    {
        [$school] = DashboardController::context($request);
        abort_if(! $school, 404);
        $validated = $request->validate($this->rules());
        $validated['school_id'] = $school->id;

        $parent = ParentGuardian::create($validated);
        $this->syncChildren($parent, $request->input('students', []), $request->input('relationships', []));
        if ($request->filled('account_email')) {
            $this->createAccount($request, $parent);
        }

        return redirect()->route('parents.show', $parent)->with('success', 'Parent profile created.');
    }

    public function show(ParentGuardian $parent)
    {
        $this->authorize('view', $parent);
        $parent->load(['students.schoolClass', 'students.section', 'user']);

        return view('parents.show', ['parent' => $parent]);
    }

    public function edit(Request $request, ParentGuardian $parent)
    {
        $this->authorize('view', $parent);

        return view('parents.form', [
            'parent' => $parent,
            'students' => Student::where('school_id', $parent->school_id)->orderBy('first_name')->get(),
            'selectedStudents' => $parent->students->pluck('id')->all(),
        ]);
    }

    public function update(Request $request, ParentGuardian $parent)
    {
        $this->authorize('view', $parent);
        $parent->update($request->validate($this->rules($parent->id)));
        $this->syncChildren($parent, $request->input('students', []), $request->input('relationships', []));

        return redirect()->route('parents.show', $parent)->with('success', 'Parent profile updated.');
    }

    public function linkChild(Request $request, ParentGuardian $parent)
    {
        $this->authorize('view', $parent);
        $validated = $request->validate([
            'student_id' => ['required', 'uuid', 'exists:students,id'],
            'relationship' => ['required', Rule::in(['father', 'mother', 'guardian', 'parent', 'other'])],
        ]);
        $student = Student::findOrFail($validated['student_id']);
        $this->ensureSchoolScope($parent);
        $this->ensureSchoolScope($student);
        abort_if($student->school_id !== $parent->school_id, 422, 'Student belongs to a different school.');
        $parent->students()->syncWithoutDetaching([
            $student->id => ['relationship' => $validated['relationship'], 'is_primary' => false, 'is_emergency_contact' => false],
        ]);

        return back()->with('success', 'Child linked.');
    }

    public function unlinkChild(ParentGuardian $parent, Student $student)
    {
        $this->authorize('view', $parent);
        $parent->students()->detach($student->id);

        return back()->with('success', 'Child unlinked.');
    }

    public function destroy(ParentGuardian $parent)
    {
        $parent->delete();

        return redirect()->route('parents.index')->with('success', 'Parent profile removed (soft-deleted).');
    }

    private function syncChildren(ParentGuardian $parent, array $studentIds, array $relationships): void
    {
        $sync = [];
        foreach ($studentIds as $studentId) {
            $sync[$studentId] = [
                'relationship' => $relationships[$studentId] ?? 'parent',
                'is_primary' => false,
                'is_emergency_contact' => false,
            ];
        }
        $parent->students()->sync($sync);
    }

    private function createAccount(Request $request, ParentGuardian $parent): void
    {
        $request->validate([
            'account_email' => ['required', 'email', Rule::unique('users', 'email')],
            'account_password' => ['required', PasswordRule::min(8)->mixedCase()->numbers()],
        ]);
        $user = User::create([
            'school_id' => $parent->school_id,
            'name' => $parent->fullName(),
            'email' => $request->input('account_email'),
            'phone' => $parent->phone,
            'password' => Hash::make($request->input('account_password')),
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        $role = Role::where('slug', 'parentguardian')->first();
        if ($role) {
            $user->assignRole($role);
        }
        $parent->update(['user_id' => $user->id]);
    }

    private function rules(?string $ignoreId = null): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'communication_preference' => ['nullable', Rule::in(['all', 'email', 'sms', 'whatsapp', 'none'])],
            'sms_opt_in' => ['nullable', 'boolean'],
            'email_opt_in' => ['nullable', 'boolean'],
            'whatsapp_opt_in' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ];
    }
}
