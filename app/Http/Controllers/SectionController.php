<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\SchoolClass;
use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SectionController extends Controller
{
    public function create(SchoolClass $class)
    {
        return view('sections.form', [
            'class' => $class,
            'section' => new Section(['status' => 'active', 'capacity' => 40]),
            'teachers' => Employee::where('school_id', $class->school_id)->where('employment_type', 'teaching')->where('status', 'active')->orderBy('first_name')->get(),
        ]);
    }

    public function store(Request $request, SchoolClass $class)
    {
        $this->ensureSchoolScope($class);
        $validated = $request->validate($this->rules($class));
        $validated['class_id'] = $class->id;
        $section = Section::create($validated);
        $this->syncClassTeacher($section, $validated['class_teacher_employee_id'] ?? null);

        return redirect()->route('classes.show', $class)->with('success', 'Section created.');
    }

    public function edit(SchoolClass $class, Section $section)
    {
        $this->ensureSchoolScope($class);
        $this->ensureSchoolScope($section);
        abort_if($section->class_id !== $class->id, 404);

        return view('sections.form', [
            'class' => $class,
            'section' => $section,
            'teachers' => Employee::where('school_id', $class->school_id)->where('employment_type', 'teaching')->where('status', 'active')->orderBy('first_name')->get(),
        ]);
    }

    public function update(Request $request, SchoolClass $class, Section $section)
    {
        abort_if($section->class_id !== $class->id, 404);
        $validated = $request->validate($this->rules($class, $section->id));
        $section->update($validated);
        $this->syncClassTeacher($section, $validated['class_teacher_employee_id'] ?? null);

        return redirect()->route('classes.show', $class)->with('success', 'Section updated.');
    }

    public function destroy(SchoolClass $class, Section $section)
    {
        abort_if($section->class_id !== $class->id, 404);
        if ($section->students()->count() > 0) {
            return back()->withErrors(['section' => 'Cannot delete a section that has students. Transfer them first.']);
        }
        $section->delete();

        return redirect()->route('classes.show', $class)->with('success', 'Section removed (soft-deleted).');
    }

    private function syncClassTeacher(Section $section, ?string $employeeId): void
    {
        $employee = $employeeId ? Employee::find($employeeId) : null;
        $section->update(['class_teacher_user_id' => $employee?->user_id]);
    }

    private function rules(SchoolClass $class, ?string $ignoreId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:10', Rule::unique('sections', 'name')->where('class_id', $class->id)->ignore($ignoreId)],
            'capacity' => ['required', 'integer', 'min:1', 'max:200'],
            'room_no' => ['nullable', 'string', 'max:50'],
            'class_teacher_employee_id' => ['nullable', 'uuid', 'exists:employees,id'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ];
    }
}
