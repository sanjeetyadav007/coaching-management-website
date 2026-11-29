<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\SubjectGroup;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    public function index(Request $request)
    {
        [$school] = DashboardController::context($request);
        $subjects = Subject::query()->with(['department', 'classes'])
            ->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('q'), fn ($q, $v) => $q->where('name', 'like', "%{$v}%")->orWhere('code', 'like', "%{$v}%"))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('subjects.index', ['subjects' => $subjects]);
    }

    public function create(Request $request)
    {
        [$school] = DashboardController::context($request);

        return view('subjects.form', [
            'subject' => new Subject(['status' => 'active', 'type' => 'core']),
            'departments' => $school ? Department::where('school_id', $school->id)->get() : collect(),
            'groups' => $school ? SubjectGroup::where('school_id', $school->id)->orderBy('name')->get() : collect(),
        ]);
    }

    public function store(Request $request)
    {
        [$school] = DashboardController::context($request);
        abort_if(! $school, 404);
        $validated = $request->validate($this->rules($school->id));
        $validated['school_id'] = $school->id;
        Subject::create($validated);

        return redirect()->route('subjects.index')->with('success', 'Subject created.');
    }

    public function edit(Subject $subject)
    {
        $this->ensureSchoolScope($subject);
        return view('subjects.form', [
            'subject' => $subject,
            'departments' => Department::where('school_id', $subject->school_id)->get(),
            'groups' => SubjectGroup::where('school_id', $subject->school_id)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Subject $subject)
    {
        $subject->update($request->validate($this->rules($subject->school_id, $subject->id)));

        return redirect()->route('subjects.index')->with('success', 'Subject updated.');
    }

    public function destroy(Subject $subject)
    {
        if ($subject->classes()->count() > 0) {
            return back()->withErrors(['subject' => 'Subject is allocated to classes. Remove the allocations first.']);
        }
        $subject->delete();

        return redirect()->route('subjects.index')->with('success', 'Subject removed (soft-deleted).');
    }

    private function rules(string $schoolId, ?string $ignoreId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', Rule::unique('subjects', 'code')->where('school_id', $schoolId)->ignore($ignoreId)],
            'type' => ['required', Rule::in(['core', 'elective', 'practical', 'activity'])],
            'department_id' => ['nullable', 'uuid', 'exists:departments,id'],
            'subject_group_id' => ['nullable', 'uuid', 'exists:subject_groups,id'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ];
    }
}
