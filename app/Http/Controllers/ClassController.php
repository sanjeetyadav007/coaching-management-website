<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Employee;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClassController extends Controller
{
    public function index(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        $classes = SchoolClass::query()->with(['sections', 'subjects'])
            ->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('academic_session_id'), fn ($q, $v) => $q->where('academic_session_id', $v))
            ->withCount('students')
            ->orderBy('numeric_level')->orderBy('name')
            ->paginate(15)->withQueryString();

        return view('classes.index', [
            'classes' => $classes,
            'sessions' => $school ? $school->academicSessions()->orderByDesc('start_date')->get() : collect(),
            'currentSession' => $session,
        ]);
    }

    public function create(Request $request)
    {
        [$school, $session] = DashboardController::context($request);

        return view('classes.form', [
            'class' => new SchoolClass(['status' => 'active', 'capacity' => 40]),
            'sessions' => $school ? $school->academicSessions()->orderByDesc('start_date')->get() : collect(),
            'session' => $session,
            'levels' => config('schoolos.class_levels', []),
        ]);
    }

    public function store(Request $request)
    {
        [$school] = DashboardController::context($request);
        abort_if(! $school, 404);
        $validated = $request->validate($this->rules($school->id));
        $validated['school_id'] = $school->id;
        $class = SchoolClass::create($validated);

        return redirect()->route('classes.show', $class)->with('success', 'Class created.');
    }

    public function show(SchoolClass $class)
    {
        $this->ensureSchoolScope($class);
        $class->load(['sections.classTeacherEmployee', 'sections.students', 'subjects', 'students', 'academicSession']);

        return view('classes.show', [
            'class' => $class,
            'teachers' => Employee::where('school_id', $class->school_id)->where('employment_type', 'teaching')->where('status', 'active')->orderBy('first_name')->get(),
            'subjects' => Subject::where('school_id', $class->school_id)->orderBy('name')->get(),
        ]);
    }

    public function edit(SchoolClass $class)
    {
        return view('classes.form', [
            'class' => $class,
            'sessions' => $class->school->academicSessions()->orderByDesc('start_date')->get(),
            'session' => $class->academicSession,
            'levels' => config('schoolos.class_levels', []),
        ]);
    }

    public function update(Request $request, SchoolClass $class)
    {
        $class->update($request->validate($this->rules($class->school_id, $class->id)));

        return redirect()->route('classes.show', $class)->with('success', 'Class updated.');
    }

    public function destroy(SchoolClass $class)
    {
        if ($class->students()->count() > 0) {
            return back()->withErrors(['class' => 'Cannot delete a class that has students. Transfer them first.']);
        }
        $class->delete();

        return redirect()->route('classes.index')->with('success', 'Class removed (soft-deleted).');
    }

    public function allocateSubject(Request $request, SchoolClass $class)
    {
        $validated = $request->validate([
            'subject_id' => ['required', 'uuid', 'exists:subjects,id'],
            'teacher_user_id' => ['nullable', 'uuid', 'exists:users,id'],
        ]);
        $class->subjects()->syncWithoutDetaching([
            $validated['subject_id'] => ['teacher_user_id' => $validated['teacher_user_id'] ?? null],
        ]);

        return back()->with('success', 'Subject allocated to class.');
    }

    public function removeSubject(SchoolClass $class, Subject $subject)
    {
        $this->ensureSchoolScope($class);
        $class->subjects()->detach($subject->id);

        return back()->with('success', 'Subject removed from class.');
    }

    private function rules(string $schoolId, ?string $ignoreId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('classes', 'name')->where('school_id', $schoolId)->ignore($ignoreId)],
            'numeric_level' => ['nullable', 'integer', 'min:0', 'max:12'],
            'academic_session_id' => ['required', 'uuid', Rule::exists('academic_sessions', 'id')->where('school_id', $schoolId)],
            'capacity' => ['required', 'integer', 'min:1', 'max:200'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ];
    }
}
