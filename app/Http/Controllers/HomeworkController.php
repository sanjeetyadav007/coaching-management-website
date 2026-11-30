<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class HomeworkController extends Controller
{
    public function index(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        $user = $request->user();
        $query = Homework::query()->with(['subject', 'schoolClass', 'section'])
            ->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($session, fn ($q) => $q->where('academic_session_id', $session->id));
        if ($user->hasRoleName('Parent/Guardian')) {
            $children = Student::whereIn('id', $user->linkedStudentIds() ?: ['__none__'])->get();
            $query->where(function ($q) use ($children) {
                foreach ($children as $c) {
                    $q->orWhere(function ($qq) use ($c) {
                        $qq->where('class_id', $c->class_id)
                            ->where(function ($qqq) use ($c) { $qqq->whereNull('section_id')->orWhere('section_id', $c->section_id); });
                    });
                }
            });
        } elseif ($user->hasRoleName('Student')) {
            $student = Student::where('user_id', $user->id)->first();
            if ($student) {
                $query->where('class_id', $student->class_id)
                    ->where(function ($q) use ($student) { $q->whereNull('section_id')->orWhere('section_id', $student->section_id); });
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($user->hasRoleName('Teacher') || $user->hasRoleName('Class Teacher')) {
            $employeeIds = Employee::where('user_id', $user->id)->pluck('id');
            $classIds = TeacherAssignment::whereIn('employee_id', $employeeIds)->pluck('class_id');
            $query->whereIn('class_id', $classIds);
        }
        $homeworks = $query->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('subject_id'), fn ($q, $v) => $q->where('subject_id', $v))
            ->orderByDesc('due_date')->paginate(15)->withQueryString();
        // Pending counts for the signed-in student.
        $pending = 0;
        if ($user->hasRoleName('Student')) {
            $student = Student::where('user_id', $user->id)->first();
            if ($student) {
                $ids = (clone $query)->pluck('id');
                $submitted = HomeworkSubmission::where('student_id', $student->id)->whereIn('homework_id', $ids)->pluck('homework_id');
                $pending = $ids->diff($submitted)->count();
            }
        }
        return view('homework.index', ['homeworks' => $homeworks, 'pending' => $pending,
            'subjects' => $school ? Subject::where('school_id', $school->id)->orderBy('name')->get() : collect()]);
    }

    public function create(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        return view('homework.form', ['homework' => new Homework(['status' => 'active', 'assigned_date' => now()->toDateString(), 'due_date' => now()->addWeek()->toDateString()]),
            'subjects' => $school ? Subject::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'classes' => $school ? SchoolClass::where('school_id', $school->id)->orderBy('numeric_level')->get() : collect(),
            'sections' => $school ? Section::whereIn('class_id', SchoolClass::where('school_id', $school->id)->pluck('id'))->with('schoolClass')->get() : collect(),
            'session' => $session]);
    }

    public function store(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school || ! $session, 404);
        $v = $this->rules($request);
        $v['school_id'] = $school->id;
        $v['academic_session_id'] = $session->id;
        $v['teacher_id'] = $request->user()->employeeProfiles()->first()?->id;
        if ($request->hasFile('attachment')) {
            $v['attachment_path'] = $request->file('attachment')->store('homework/attachments', 'local');
        }
        $homework = Homework::create($v);
        // Phase 6: homework assigned → notify every student in the class/section.
        $students = Student::where('school_id', $school->id)->where('class_id', $v['class_id'])
            ->when($v['section_id'] ?? null, fn ($q, $id) => $q->where('section_id', $id))
            ->where('status', 'active')->get();
        foreach ($students as $student) {
            \App\Services\NotificationRuleEngine::handle('homework.assigned', [
                'school' => $school, 'student' => $student,
                'student_name' => $student->fullName(),
                'homework_title' => $v['title'], 'due_date' => $v['due_date'] ?? null,
            ]);
        }
        return redirect()->route('homework.index')->with('success', 'Homework assigned.');
    }

    public function show(Request $request, Homework $homework)
    {
        $this->ensureSchoolScope($homework);
        $this->scopeCheck($request, $homework);
        $homework->load(['subject', 'schoolClass', 'section', 'submissions.student']);
        $students = Student::where('class_id', $homework->class_id)
            ->when($homework->section_id, fn ($q) => $q->where('section_id', $homework->section_id))
            ->where('status', 'active')->orderBy('first_name')->get();
        $submittedIds = $homework->submissions->pluck('student_id')->all();
        $pending = $students->whereNotIn('id', $submittedIds);
        return view('homework.show', ['homework' => $homework, 'students' => $students, 'pending' => $pending]);
    }

    public function edit(Homework $homework)
    {
        $this->ensureSchoolScope($homework);
        [$school] = DashboardController::context(request());
        return view('homework.form', ['homework' => $homework,
            'subjects' => Subject::where('school_id', $homework->school_id)->orderBy('name')->get(),
            'classes' => SchoolClass::where('school_id', $homework->school_id)->orderBy('numeric_level')->get(),
            'sections' => Section::whereIn('class_id', SchoolClass::where('school_id', $homework->school_id)->pluck('id'))->with('schoolClass')->get(),
            'session' => $homework->academicSession]);
    }

    public function update(Request $request, Homework $homework)
    {
        $this->ensureSchoolScope($homework);
        $v = $this->rules($request);
        if ($request->hasFile('attachment')) {
            if ($homework->attachment_path) Storage::disk('local')->delete($homework->attachment_path);
            $v['attachment_path'] = $request->file('attachment')->store('homework/attachments', 'local');
        }
        $homework->update($v);
        return redirect()->route('homework.show', $homework)->with('success', 'Homework updated.');
    }

    public function destroy(Homework $homework)
    {
        $this->ensureSchoolScope($homework);
        $homework->delete();
        return redirect()->route('homework.index')->with('success', 'Homework removed.');
    }

    /** Student submits their answer (text and/or file). */
    public function submit(Request $request, Homework $homework)
    {
        $this->ensureSchoolScope($homework);
        $student = Student::where('user_id', $request->user()->id)->firstOrFail();
        abort_unless($student->class_id === $homework->class_id, 403);
        $v = $request->validate(['answer_text' => ['nullable', 'string', 'max:10000'], 'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,txt', 'max:10240']]);
        $data = ['answer_text' => $v['answer_text'] ?? null, 'submitted_at' => now(),
            'status' => now()->toDateString() > $homework->due_date->toDateString() ? 'late' : 'submitted'];
        $existing = HomeworkSubmission::where('homework_id', $homework->id)->where('student_id', $student->id)->first();
        if ($request->hasFile('attachment')) {
            if ($existing?->attachment_path) Storage::disk('local')->delete($existing->attachment_path);
            $data['attachment_path'] = $request->file('attachment')->store('homework/submissions', 'local');
        }
        HomeworkSubmission::updateOrCreate(['homework_id' => $homework->id, 'student_id' => $student->id], $data);
        return redirect()->route('homework.show', $homework)->with('success', 'Submission saved.');
    }

    /** Teacher grades a submission with marks + feedback. */
    public function grade(Request $request, HomeworkSubmission $submission)
    {
        $this->ensureSchoolScope($submission);
        $v = $request->validate(['marks' => ['nullable', 'integer', 'min:0', 'max:1000'], 'feedback' => ['nullable', 'string', 'max:2000']]);
        $max = $submission->homework->max_marks;
        if ($max !== null && ($v['marks'] ?? 0) > $max) {
            return back()->withErrors(['marks' => "Marks cannot exceed the maximum ({$max})."]);
        }
        $submission->update(['marks' => $v['marks'] ?? null, 'feedback' => $v['feedback'] ?? null,
            'graded_by' => $request->user()->id, 'status' => 'graded']);
        return back()->with('success', 'Submission graded.');
    }

    private function scopeCheck(Request $request, Homework $homework): void
    {
        $user = $request->user();
        if ($user->hasRoleName('Parent/Guardian')) {
            $children = Student::whereIn('id', $user->linkedStudentIds() ?: ['__none__'])->get();
            $ok = $children->contains(fn ($c) => $c->class_id === $homework->class_id && (! $homework->section_id || $c->section_id === $homework->section_id));
            abort_unless($ok, 403);
        }
        if ($user->hasRoleName('Student')) {
            $student = Student::where('user_id', $user->id)->first();
            abort_unless($student && $student->class_id === $homework->class_id, 403);
        }
    }

    private function rules(Request $request): array
    {
        return $request->validate(['subject_id' => ['required', 'uuid', 'exists:subjects,id'], 'class_id' => ['required', 'uuid', 'exists:classes,id'],
            'section_id' => ['nullable', 'uuid', 'exists:sections,id'], 'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'], 'assigned_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:assigned_date'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,txt', 'max:10240'], 'max_marks' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'closed'])]]);
    }

    /** Authorised download of a homework attachment (private disk). */
    public function downloadAttachment(Request $request, Homework $homework)
    {
        $this->ensureSchoolScope($homework);
        $this->scopeCheck($request, $homework);
        abort_unless($homework->attachment_path && Storage::disk('local')->exists($homework->attachment_path), 404);

        return Storage::disk('local')->download($homework->attachment_path);
    }

    /** Authorised download of a submission file (teacher, or the owning student / their parent). */
    public function downloadSubmission(Request $request, HomeworkSubmission $submission)
    {
        $this->ensureSchoolScope($submission);
        $user = $request->user();
        if ($user->hasRoleName('Student')) {
            abort_unless($submission->student?->user_id === $user->id, 403);
        } elseif ($user->hasRoleName('Parent/Guardian')) {
            abort_unless(in_array($submission->student_id, $user->linkedStudentIds(), true), 403);
        }
        abort_unless($submission->attachment_path && Storage::disk('local')->exists($submission->attachment_path), 404);

        return Storage::disk('local')->download($submission->attachment_path);
    }
}
