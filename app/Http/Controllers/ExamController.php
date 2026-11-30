<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\ExamCategory;
use App\Models\ExamMark;
use App\Models\ExamResult;
use App\Models\ExamSubject;
use App\Models\GradeScale;
use App\Models\ResultCorrection;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Services\GradingService;
use App\Services\ResultService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ExamController extends Controller
{
    public function index(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        $exams = Exam::query()->with(['category', 'schoolClass', 'section'])
            ->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($session, fn ($q) => $q->where('academic_session_id', $session->id))
            ->when($request->input('exam_category_id'), fn ($q, $v) => $q->where('exam_category_id', $v))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('class_id'), fn ($q, $v) => $q->where('class_id', $v))
            ->when($request->input('search'), fn ($q, $v) => $q->where('name', 'like', "%{$v}%"))
            ->orderByDesc('start_date')->paginate(15)->withQueryString();

        return view('exams.index', ['exams' => $exams, 'school' => $school, 'session' => $session,
            'categories' => $school ? ExamCategory::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'classes' => $school ? SchoolClass::where('school_id', $school->id)->orderBy('name')->get() : collect()]);
    }

    public function create(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school || ! $session, 404);

        return view('exams.form', ['exam' => new Exam(['status' => 'draft', 'start_date' => now()->toDateString(), 'end_date' => now()->toDateString()]),
            'school' => $school, 'session' => $session,
            'categories' => ExamCategory::where('school_id', $school->id)->orderBy('name')->get(),
            'classes' => SchoolClass::where('school_id', $school->id)->orderBy('name')->get(),
            'sections' => Section::whereHas('schoolClass', fn ($q) => $q->where('school_id', $school->id))->orderBy('name')->get(),
            'sessions' => AcademicSession::where('school_id', $school->id)->orderByDesc('start_date')->get()]);
    }

    public function store(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school, 404);
        $v = $request->validate([
            'exam_category_id' => 'required|exists:exam_categories,id',
            'name' => 'required|string|max:255',
            'class_id' => 'required|exists:classes,id',
            'section_id' => 'nullable|exists:sections,id',
            'academic_session_id' => 'required|exists:academic_sessions,id',
            'start_date' => 'required|date', 'end_date' => 'required|date|after_or_equal:start_date',
            'status' => 'required|in:draft,scheduled,ongoing,completed',
            'remarks' => 'nullable|string',
        ]);
        $category = ExamCategory::findOrFail($v['exam_category_id']);
        $this->ensureSchoolScope($category);
        $v['school_id'] = $school->id;
        $exam = Exam::create($v);

        return redirect()->route('exams.show', $exam)->with('success', 'Exam created. Add subjects and schedule next.');
    }

    public function show(Request $request, Exam $exam)
    {
        $this->ensureSchoolScope($exam);
        $exam->load(['category', 'schoolClass', 'section', 'subjects.subject', 'subjects.classroom', 'subjects.invigilator', 'results.student']);

        return view('exams.show', ['exam' => $exam,
            'topResults' => $exam->results()->with('student')->orderBy('rank')->limit(10)->get(),
            'corrections' => ResultCorrection::where('exam_id', $exam->id)->with(['student', 'subject'])->latest()->paginate(10),
            'canPublish' => $request->user()->can('exams.approve')]);
    }

    public function edit(Request $request, Exam $exam)
    {
        $this->ensureSchoolScope($exam);
        [$school] = DashboardController::context($request);

        return view('exams.form', ['exam' => $exam, 'school' => $school, 'session' => $exam->academicSession,
            'categories' => ExamCategory::where('school_id', $school->id)->orderBy('name')->get(),
            'classes' => SchoolClass::where('school_id', $school->id)->orderBy('name')->get(),
            'sections' => Section::whereHas('schoolClass', fn ($q) => $q->where('school_id', $school->id))->orderBy('name')->get(),
            'sessions' => AcademicSession::where('school_id', $school->id)->orderByDesc('start_date')->get()]);
    }

    public function update(Request $request, Exam $exam)
    {
        $this->ensureSchoolScope($exam);
        $v = $request->validate([
            'exam_category_id' => 'required|exists:exam_categories,id',
            'name' => 'required|string|max:255',
            'class_id' => 'required|exists:classes,id',
            'section_id' => 'nullable|exists:sections,id',
            'academic_session_id' => 'required|exists:academic_sessions,id',
            'start_date' => 'required|date', 'end_date' => 'required|date|after_or_equal:start_date',
            'status' => 'required|in:draft,scheduled,ongoing,completed,published',
            'remarks' => 'nullable|string',
        ]);
        if ($exam->status === 'published' && $v['status'] !== 'published') {
            return back()->withErrors('A published exam cannot be moved back to draft — use the correction workflow for changes.');
        }
        $exam->update($v);

        return redirect()->route('exams.show', $exam)->with('success', 'Exam updated.');
    }

    public function destroy(Exam $exam)
    {
        $this->ensureSchoolScope($exam);
        if ($exam->status === 'published') {
            return back()->withErrors('A published exam cannot be deleted.');
        }
        $exam->delete();

        return redirect()->route('exams.index')->with('success', 'Exam deleted.');
    }

    // --- Categories ---
    public function categories(Request $request)
    {
        [$school] = DashboardController::context($request);
        $categories = ExamCategory::query()->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('exams.categories', ['categories' => $categories, 'school' => $school]);
    }

    public function categoryStore(Request $request)
    {
        [$school] = DashboardController::context($request);
        abort_if(! $school, 404);
        $v = $request->validate(['name' => 'required|string|max:255', 'code' => 'required|string|max:50', 'description' => 'nullable|string']);
        $v['school_id'] = $school->id;
        ExamCategory::create($v);

        return back()->with('success', 'Exam category added.');
    }

    // --- Exam subjects (schedule, room, invigilator) ---
    public function subjectForm(Request $request, Exam $exam)
    {
        $this->ensureSchoolScope($exam);

        return view('exams.subject-form', ['exam' => $exam, 'subject' => new ExamSubject(['max_marks' => 100, 'passing_marks' => 33]),
            'subjects' => Subject::where('school_id', $exam->school_id)->orderBy('name')->get(),
            'classrooms' => Classroom::where('school_id', $exam->school_id)->orderBy('name')->get(),
            'employees' => Employee::where('school_id', $exam->school_id)->where('status', 'active')->orderBy('first_name')->get()]);
    }

    public function subjectStore(Request $request, Exam $exam)
    {
        $this->ensureSchoolScope($exam);
        $v = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'max_marks' => 'required|integer|min:1|max:1000',
            'passing_marks' => 'required|integer|min:0',
            'exam_date' => 'nullable|date', 'start_time' => 'nullable', 'end_time' => 'nullable',
            'classroom_id' => 'nullable|exists:classrooms,id',
            'invigilator_employee_id' => 'nullable|exists:employees,id',
        ]);
        if ($v['passing_marks'] > $v['max_marks']) {
            return back()->withErrors('Passing marks cannot exceed maximum marks.')->withInput();
        }
        $v['exam_id'] = $exam->id;
        // Room double-booking guard: same room + date + overlapping time.
        if (! empty($v['classroom_id']) && ! empty($v['exam_date']) && ! empty($v['start_time']) && ! empty($v['end_time'])) {
            $clash = ExamSubject::where('classroom_id', $v['classroom_id'])->where('exam_date', $v['exam_date'])
                ->where('exam_id', '!=', $exam->id)
                ->where(function ($q) use ($v) {
                    $q->whereBetween('start_time', [$v['start_time'], $v['end_time']])
                        ->orWhereBetween('end_time', [$v['start_time'], $v['end_time']]);
                })->exists();
            if ($clash) {
                return back()->withErrors('That room is already booked for another exam at this time.')->withInput();
            }
        }
        ExamSubject::updateOrCreate(['exam_id' => $exam->id, 'subject_id' => $v['subject_id']], $v);

        return redirect()->route('exams.show', $exam)->with('success', 'Subject added to the exam schedule.');
    }

    public function subjectDestroy(Exam $exam, ExamSubject $subject)
    {
        $this->ensureSchoolScope($exam);
        abort_if($subject->exam_id !== $exam->id, 404);
        if ($exam->status === 'published') {
            return back()->withErrors('A published exam cannot be changed.');
        }
        $subject->delete();

        return back()->with('success', 'Subject removed from the exam.');
    }

    // --- Marks entry ---
    public function marksForm(Request $request, Exam $exam, ExamSubject $subject)
    {
        $this->ensureSchoolScope($exam);
        abort_if($subject->exam_id !== $exam->id, 404);
        $students = Student::where('school_id', $exam->school_id)->where('class_id', $exam->class_id)
            ->when($exam->section_id, fn ($q) => $q->where('section_id', $exam->section_id))
            ->where('status', 'active')->orderBy('first_name')->get();
        $marks = ExamMark::where('exam_subject_id', $subject->id)->get()->keyBy('student_id');

        return view('exams.marks-form', ['exam' => $exam, 'subject' => $subject, 'students' => $students, 'marks' => $marks]);
    }

    public function marksStore(Request $request, Exam $exam, ExamSubject $subject)
    {
        $this->ensureSchoolScope($exam);
        abort_if($subject->exam_id !== $exam->id, 404);
        $v = $request->validate([
            'marks' => 'required|array',
            'marks.*.marks_obtained' => 'nullable|numeric|min:0',
            'marks.*.is_absent' => 'nullable|boolean',
        ]);
        $rows = [];
        foreach ($v['marks'] as $studentId => $row) {
            $rows[] = ['student_id' => $studentId, 'marks_obtained' => $row['marks_obtained'] ?? null, 'is_absent' => ! empty($row['is_absent'])];
        }
        try {
            $count = ResultService::enterMarks($subject, $rows, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors($e->getMessage())->withInput();
        }

        return redirect()->route('exams.show', $exam)->with('success', "Marks saved for {$count} students.");
    }

    public function marksVerify(Request $request, Exam $exam, ExamSubject $subject)
    {
        $this->ensureSchoolScope($exam);
        abort_if($subject->exam_id !== $exam->id, 404);
        $count = ResultService::verifyMarks($subject, $request->user());

        return back()->with('success', "Verified {$count} marks entries.");
    }

    // --- Results, publish, corrections ---
    public function results(Request $request, Exam $exam)
    {
        $this->ensureSchoolScope($exam);
        $user = $request->user();
        $query = ExamResult::where('exam_id', $exam->id)->with('student');
        if ($user->hasRoleName('Parent/Guardian')) {
            $query->whereIn('student_id', $user->linkedStudentIds() ?: ['__none__']);
        } elseif ($user->hasRoleName('Student')) {
            $student = Student::where('user_id', $user->id)->first();
            $query->where('student_id', $student?->id ?? '__none__');
        }
        $results = $query->orderBy('rank')->paginate(25)->withQueryString();

        return view('exams.results', ['exam' => $exam, 'results' => $results]);
    }

    public function publish(Request $request, Exam $exam)
    {
        $this->ensureSchoolScope($exam);
        $this->authorize('publish', $exam);
        if ($exam->status === 'published') {
            return back()->withErrors('This exam is already published.');
        }
        ResultService::publish($exam, $request->user());

        return redirect()->route('exams.results', $exam)->with('success', 'Results published. Parents have been notified.');
    }

    public function correctionStore(Request $request, Exam $exam)
    {
        $this->ensureSchoolScope($exam);
        $v = $request->validate([
            'student_id' => 'required|exists:students,id',
            'subject_id' => 'nullable|exists:subjects,id',
            'new_marks' => 'required|numeric|min:0',
            'reason' => 'required|string|max:1000',
        ]);
        $student = Student::findOrFail($v['student_id']);
        $this->ensureSchoolScope($student);
        try {
            ResultService::requestCorrection($exam, $student, $v['subject_id'] ?? null, null, (float) $v['new_marks'], $v['reason'], $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors($e->getMessage())->withInput();
        }

        return back()->with('success', 'Correction requested. It will apply only after approval.');
    }

    public function correctionReview(Request $request, Exam $exam, ResultCorrection $correction)
    {
        $this->ensureSchoolScope($exam);
        $this->authorize('correct', $exam);
        abort_if($correction->exam_id !== $exam->id, 404);
        $v = $request->validate(['approve' => 'required|boolean', 'review_notes' => 'nullable|string']);
        try {
            ResultService::reviewCorrection($correction, (bool) $v['approve'], $request->user(), $v['review_notes'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('success', $v['approve'] ? 'Correction approved and result recomputed.' : 'Correction rejected.');
    }

    public function correctionsIndex(Request $request)
    {
        [$school] = DashboardController::context($request);
        $corrections = ResultCorrection::query()->with(['exam', 'student', 'subject'])
            ->when($school, fn ($q) => $q->whereHas('exam', fn ($e) => $e->where('school_id', $school->id)))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->latest()->paginate(15)->withQueryString();

        return view('exams.corrections', ['corrections' => $corrections]);
    }

    // --- Report cards ---
    public function reportCard(Request $request, Exam $exam, Student $student)
    {
        $this->ensureSchoolScope($exam);
        $this->ensureSchoolScope($student);
        $this->authorizeReportCard($request, $student);
        $result = ResultService::computeFor($exam, $student);
        $this->authorize('view', $result);
        $marks = ExamMark::where('exam_id', $exam->id)->where('student_id', $student->id)
            ->with('examSubject.subject')->get();

        return view('exams.report-card', ['exam' => $exam, 'student' => $student, 'result' => $result, 'marks' => $marks]);
    }

    public function reportCardPdf(Request $request, Exam $exam, Student $student)
    {
        $this->ensureSchoolScope($exam);
        $this->ensureSchoolScope($student);
        $this->authorizeReportCard($request, $student);
        $result = ResultService::computeFor($exam, $student);
        $this->authorize('view', $result);
        $marks = ExamMark::where('exam_id', $exam->id)->where('student_id', $student->id)
            ->with('examSubject.subject')->get();
        $html = view('exams.report-card-pdf', ['exam' => $exam, 'student' => $student, 'result' => $result, 'marks' => $marks])->render();

        return Pdf::loadHTML($html)->setPaper('a4')->download('report-card-'.$student->admission_no.'-'.$exam->id.'.pdf');
    }

    private function authorizeReportCard(Request $request, Student $student): void
    {
        $user = $request->user();
        if ($user->hasRoleName('Parent/Guardian') && ! in_array($student->id, $user->linkedStudentIds(), true)) {
            abort(403, 'This report card is not for one of your children.');
        }
        if ($user->hasRoleName('Student') && $student->user_id !== $user->id) {
            abort(403, 'You can only view your own report card.');
        }
    }

    // --- Grading scales ---
    public function gradingScales(Request $request)
    {
        [$school] = DashboardController::context($request);
        $scales = GradeScale::query()->with('bands')->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->orderByDesc('is_default')->get();
        // Sort bands in PHP: Blade @foreach cannot parse nested parentheses.
        foreach ($scales as $scale) {
            $scale->setRelation('bands', $scale->bands->sortByDesc('min_percentage')->values());
        }

        return view('exams.grading-scales', ['scales' => $scales, 'school' => $school,
            'defaultBands' => config('schoolos.grading_bands', [])]);
    }

    public function gradingScaleStore(Request $request)
    {
        [$school] = DashboardController::context($request);
        abort_if(! $school, 404);
        $v = $request->validate([
            'name' => 'required|string|max:255',
            'bands' => 'required|array|min:1',
            'bands.*.min_percentage' => 'required|numeric|min:0|max:100',
            'bands.*.max_percentage' => 'required|numeric|min:0|max:100',
            'bands.*.grade' => 'required|string|max:5',
            'bands.*.grade_point' => 'required|numeric|min:0|max:10',
        ]);
        $scale = GradeScale::create(['school_id' => $school->id, 'name' => $v['name'], 'is_default' => ! GradeScale::where('school_id', $school->id)->exists()]);
        foreach ($v['bands'] as $band) {
            $scale->bands()->create($band);
        }

        return back()->with('success', 'Grading scale saved.');
    }

    public function gradingScaleDefault(Request $request, GradeScale $scale)
    {
        $this->ensureSchoolScope($scale);
        GradeScale::where('school_id', $scale->school_id)->update(['is_default' => false]);
        $scale->update(['is_default' => true]);

        return back()->with('success', 'Default grading scale updated.');
    }
}
