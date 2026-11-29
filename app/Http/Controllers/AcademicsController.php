<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AcademicProgress;
use App\Models\ClassDiary;
use App\Models\Holiday;
use App\Models\LearningObjective;
use App\Models\LessonPlan;
use App\Models\SchoolClass;
use App\Models\SchoolEvent;
use App\Models\Section;
use App\Models\Subject;
use App\Models\SubjectGroup;
use App\Models\SyllabusChapter;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AcademicsController extends Controller
{
    public function index(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        $q = fn ($m) => $m::query()->when($school, fn ($qq) => $qq->where('school_id', $school->id));
        return view('academics.index', [
            'school' => $school, 'session' => $session,
            'counts' => [
                'subject_groups' => $q(SubjectGroup::class)->count(),
                'chapters' => $q(SyllabusChapter::class)->count(),
                'lesson_plans' => $q(LessonPlan::class)->count(),
                'diaries' => $q(ClassDiary::class)->count(),
                'holidays' => $q(Holiday::class)->count(),
                'objectives' => $q(LearningObjective::class)->count(),
            ],
            'upcomingHolidays' => $q(Holiday::class)->whereDate('date_from', '>=', now()->toDateString())->orderBy('date_from')->limit(5)->get(),
            'events' => $school ? SchoolEvent::where('school_id', $school->id)->whereDate('event_date', '>=', now()->toDateString())->orderBy('event_date')->limit(5)->get() : collect(),
            'recentPlans' => $q(LessonPlan::class)->with(['subject', 'schoolClass'])->latest()->limit(5)->get(),
        ]);
    }

    // ---- Subject groups ----
    public function groups(Request $request)
    {
        [$school] = DashboardController::context($request);
        $groups = SubjectGroup::query()->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->withCount('subjects')->orderBy('name')->paginate(15)->withQueryString();
        return view('academics.subject-groups', ['groups' => $groups]);
    }
    public function groupForm(Request $request, ?SubjectGroup $group = null)
    {
        $this->ensureSchoolScope($group);
        return view('academics.subject-group-form', ['group' => $group ?? new SubjectGroup()]);
    }
    public function groupStore(Request $request)
    {
        [$school] = DashboardController::context($request);
        abort_if(! $school, 404);
        $v = $request->validate(['name' => ['required', 'string', 'max:255', Rule::unique('subject_groups', 'name')->where('school_id', $school->id)], 'description' => ['nullable', 'string']]);
        $v['school_id'] = $school->id;
        SubjectGroup::create($v);
        return redirect()->route('academics.groups')->with('success', 'Subject group created.');
    }
    public function groupUpdate(Request $request, SubjectGroup $group)
    {
        $this->ensureSchoolScope($group);
        $v = $request->validate(['name' => ['required', 'string', 'max:255', Rule::unique('subject_groups', 'name')->where('school_id', $group->school_id)->ignore($group->id)], 'description' => ['nullable', 'string']]);
        $group->update($v);
        return redirect()->route('academics.groups')->with('success', 'Subject group updated.');
    }
    public function groupDestroy(SubjectGroup $group)
    {
        $this->ensureSchoolScope($group);
        if ($group->subjects()->count() > 0) {
            return back()->withErrors(['group' => 'Group still has subjects. Move them first.']);
        }
        $group->delete();
        return redirect()->route('academics.groups')->with('success', 'Subject group removed.');
    }

    // ---- Syllabus / chapters ----
    public function syllabus(Request $request)
    {
        [$school] = DashboardController::context($request);
        $chapters = SyllabusChapter::query()->with(['subject', 'schoolClass'])
            ->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('subject_id'), fn ($q, $v) => $q->where('subject_id', $v))
            ->when($request->input('class_id'), fn ($q, $v) => $q->where('class_id', $v))
            ->orderBy('subject_id')->orderBy('sort_order')->paginate(15)->withQueryString();
        return view('academics.syllabus', ['chapters' => $chapters,
            'subjects' => $school ? Subject::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'classes' => $school ? SchoolClass::where('school_id', $school->id)->orderBy('numeric_level')->get() : collect()]);
    }
    public function chapterForm(Request $request, ?SyllabusChapter $chapter = null)
    {
        $this->ensureSchoolScope($chapter);
        [$school] = DashboardController::context($request);
        return view('academics.chapter-form', ['chapter' => $chapter ?? new SyllabusChapter(['status' => 'planned']),
            'subjects' => $school ? Subject::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'classes' => $school ? SchoolClass::where('school_id', $school->id)->orderBy('numeric_level')->get() : collect()]);
    }
    public function chapterStore(Request $request)
    {
        [$school] = DashboardController::context($request);
        abort_if(! $school, 404);
        $v = $request->validate(['subject_id' => ['required', 'uuid', 'exists:subjects,id'], 'class_id' => ['nullable', 'uuid', 'exists:classes,id'],
            'title' => ['required', 'string', 'max:255'], 'sort_order' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string'], 'status' => ['required', Rule::in(['planned', 'in_progress', 'completed'])]]);
        $v['school_id'] = $school->id;
        SyllabusChapter::create($v);
        return redirect()->route('academics.syllabus')->with('success', 'Chapter added to the syllabus.');
    }
    public function chapterUpdate(Request $request, SyllabusChapter $chapter)
    {
        $this->ensureSchoolScope($chapter);
        $v = $request->validate(['subject_id' => ['required', 'uuid', 'exists:subjects,id'], 'class_id' => ['nullable', 'uuid', 'exists:classes,id'],
            'title' => ['required', 'string', 'max:255'], 'sort_order' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string'], 'status' => ['required', Rule::in(['planned', 'in_progress', 'completed'])]]);
        $chapter->update($v);
        return redirect()->route('academics.syllabus')->with('success', 'Chapter updated.');
    }
    public function chapterDestroy(SyllabusChapter $chapter)
    {
        $this->ensureSchoolScope($chapter);
        $chapter->delete();
        return redirect()->route('academics.syllabus')->with('success', 'Chapter removed.');
    }

    // ---- Learning objectives ----
    public function objectives(Request $request)
    {
        [$school] = DashboardController::context($request);
        $objectives = LearningObjective::query()->with(['subject', 'schoolClass', 'chapter'])
            ->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('subject_id'), fn ($q, $v) => $q->where('subject_id', $v))
            ->orderBy('subject_id')->paginate(15)->withQueryString();
        return view('academics.objectives', ['objectives' => $objectives,
            'subjects' => $school ? Subject::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'classes' => $school ? SchoolClass::where('school_id', $school->id)->orderBy('numeric_level')->get() : collect(),
            'chapters' => $school ? SyllabusChapter::where('school_id', $school->id)->orderBy('title')->get() : collect()]);
    }
    public function objectiveStore(Request $request)
    {
        [$school] = DashboardController::context($request);
        abort_if(! $school, 404);
        $v = $request->validate(['subject_id' => ['required', 'uuid', 'exists:subjects,id'], 'class_id' => ['nullable', 'uuid', 'exists:classes,id'],
            'syllabus_chapter_id' => ['nullable', 'uuid', 'exists:syllabus_chapters,id'], 'code' => ['nullable', 'string', 'max:50'],
            'description' => ['required', 'string', 'max:2000']]);
        $v['school_id'] = $school->id;
        LearningObjective::create($v);
        return redirect()->route('academics.objectives')->with('success', 'Learning objective added.');
    }
    public function objectiveDestroy(LearningObjective $objective)
    {
        $this->ensureSchoolScope($objective);
        $objective->delete();
        return redirect()->route('academics.objectives')->with('success', 'Learning objective removed.');
    }

    // ---- Lesson plans ----
    public function lessonPlans(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        $plans = LessonPlan::query()->with(['subject', 'schoolClass', 'section'])
            ->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('subject_id'), fn ($q, $v) => $q->where('subject_id', $v))
            ->orderByDesc('plan_date')->paginate(15)->withQueryString();
        return view('academics.lesson-plans', ['plans' => $plans,
            'subjects' => $school ? Subject::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'classes' => $school ? SchoolClass::where('school_id', $school->id)->orderBy('numeric_level')->get() : collect()]);
    }
    public function lessonPlanForm(Request $request, ?LessonPlan $plan = null)
    {
        $this->ensureSchoolScope($plan);
        [$school, $session] = DashboardController::context($request);
        return view('academics.lesson-plan-form', ['plan' => $plan ?? new LessonPlan(['status' => 'draft', 'plan_date' => now()->toDateString()]),
            'subjects' => $school ? Subject::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'classes' => $school ? SchoolClass::where('school_id', $school->id)->orderBy('numeric_level')->get() : collect(),
            'sections' => $school ? Section::whereIn('class_id', SchoolClass::where('school_id', $school->id)->pluck('id'))->get() : collect(),
            'chapters' => $school ? SyllabusChapter::where('school_id', $school->id)->orderBy('title')->get() : collect(),
            'session' => $session]);
    }
    public function lessonPlanStore(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school || ! $session, 404);
        $v = $this->lessonPlanRules($request);
        $v['school_id'] = $school->id;
        $v['academic_session_id'] = $session->id;
        $v['teacher_id'] = $request->user()->employeeProfiles()->first()?->id;
        LessonPlan::create($v);
        return redirect()->route('academics.lesson-plans')->with('success', 'Lesson plan created.');
    }
    public function lessonPlanUpdate(Request $request, LessonPlan $plan)
    {
        $this->ensureSchoolScope($plan);
        $plan->update($this->lessonPlanRules($request));
        return redirect()->route('academics.lesson-plans')->with('success', 'Lesson plan updated.');
    }
    public function lessonPlanStatus(Request $request, LessonPlan $plan)
    {
        $this->ensureSchoolScope($plan);
        $v = $request->validate(['status' => ['required', Rule::in(['draft', 'approved', 'delivered'])]]);
        $plan->update($v);
        return back()->with('success', 'Lesson plan marked '.$v['status'].'.');
    }
    public function lessonPlanDestroy(LessonPlan $plan)
    {
        $this->ensureSchoolScope($plan);
        $plan->delete();
        return redirect()->route('academics.lesson-plans')->with('success', 'Lesson plan removed.');
    }
    private function lessonPlanRules(Request $request): array
    {
        return $request->validate(['subject_id' => ['required', 'uuid', 'exists:subjects,id'], 'class_id' => ['required', 'uuid', 'exists:classes,id'],
            'section_id' => ['nullable', 'uuid', 'exists:sections,id'], 'syllabus_chapter_id' => ['nullable', 'uuid', 'exists:syllabus_chapters,id'],
            'plan_date' => ['required', 'date'], 'topic' => ['required', 'string', 'max:255'],
            'objectives' => ['nullable', 'string'], 'activities' => ['nullable', 'string'], 'materials' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['draft', 'approved', 'delivered'])]]);
    }

    // ---- Class diaries ----
    public function diaries(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        $diaries = ClassDiary::query()->with(['section.schoolClass', 'subject'])
            ->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('section_id'), fn ($q, $v) => $q->where('section_id', $v))
            ->orderByDesc('diary_date')->paginate(15)->withQueryString();
        return view('academics.diaries', ['diaries' => $diaries,
            'sections' => $school ? Section::whereIn('class_id', SchoolClass::where('school_id', $school->id)->pluck('id'))->with('schoolClass')->get() : collect()]);
    }
    public function diaryForm(Request $request, ?ClassDiary $diary = null)
    {
        $this->ensureSchoolScope($diary);
        [$school, $session] = DashboardController::context($request);
        return view('academics.diary-form', ['diary' => $diary ?? new ClassDiary(['diary_date' => now()->toDateString()]),
            'subjects' => $school ? Subject::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'sections' => $school ? Section::whereIn('class_id', SchoolClass::where('school_id', $school->id)->pluck('id'))->with('schoolClass')->get() : collect(),
            'session' => $session]);
    }
    public function diaryStore(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school || ! $session, 404);
        $v = $this->diaryRules($request);
        $v['school_id'] = $school->id;
        $v['academic_session_id'] = $session->id;
        $v['teacher_id'] = $request->user()->employeeProfiles()->first()?->id;
        ClassDiary::create($v);
        return redirect()->route('academics.diaries')->with('success', 'Class diary entry saved.');
    }
    public function diaryUpdate(Request $request, ClassDiary $diary)
    {
        $this->ensureSchoolScope($diary);
        $diary->update($this->diaryRules($request));
        return redirect()->route('academics.diaries')->with('success', 'Class diary updated.');
    }
    public function diaryDestroy(ClassDiary $diary)
    {
        $this->ensureSchoolScope($diary);
        $diary->delete();
        return redirect()->route('academics.diaries')->with('success', 'Diary entry removed.');
    }
    private function diaryRules(Request $request): array
    {
        return $request->validate(['section_id' => ['required', 'uuid', 'exists:sections,id'], 'subject_id' => ['nullable', 'uuid', 'exists:subjects,id'],
            'diary_date' => ['required', 'date'], 'topic' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string'], 'homework_note' => ['nullable', 'string']]);
    }

    // ---- Academic calendar (holidays + school events) ----
    public function calendar(Request $request)
    {
        [$school] = DashboardController::context($request);
        $holidays = Holiday::query()->when($school, fn ($q) => $q->where('school_id', $school->id))->orderBy('date_from')->paginate(15)->withQueryString();
        return view('academics.calendar', ['holidays' => $holidays,
            'events' => $school ? SchoolEvent::where('school_id', $school->id)->orderByDesc('event_date')->limit(10)->get() : collect()]);
    }
    public function holidayStore(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school, 404);
        $v = $request->validate(['title' => ['required', 'string', 'max:255'], 'date_from' => ['required', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'], 'type' => ['required', Rule::in(['holiday', 'event', 'exam', 'vacation'])],
            'description' => ['nullable', 'string']]);
        $v['school_id'] = $school->id;
        $v['academic_session_id'] = $session?->id;
        Holiday::create($v);
        return redirect()->route('academics.calendar')->with('success', 'Calendar entry added.');
    }
    public function holidayDestroy(Holiday $holiday)
    {
        $this->ensureSchoolScope($holiday);
        $holiday->delete();
        return redirect()->route('academics.calendar')->with('success', 'Calendar entry removed.');
    }

    // ---- Academic progress ----
    public function progress(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        $rows = AcademicProgress::query()->with(['student', 'subject'])
            ->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($session, fn ($q) => $q->where('academic_session_id', $session->id))
            ->when($request->input('student_id'), fn ($q, $v) => $q->where('student_id', $v))
            ->orderByDesc('updated_at')->paginate(15)->withQueryString();
        $students = Student::query()->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->visibleTo($request->user())->orderBy('first_name')->limit(200)->get();
        return view('academics.progress', ['rows' => $rows, 'students' => $students,
            'subjects' => $school ? Subject::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'session' => $session]);
    }
    public function progressStore(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school || ! $session, 404);
        $v = $request->validate(['student_id' => ['required', 'uuid', 'exists:students,id'], 'subject_id' => ['required', 'uuid', 'exists:subjects,id'],
            'term' => ['required', 'string', 'max:50'], 'syllabus_total' => ['required', 'integer', 'min:0'],
            'syllabus_completed' => ['required', 'integer', 'min:0', 'lte:syllabus_total'], 'remarks' => ['nullable', 'string']]);
        $v['school_id'] = $school->id;
        $v['academic_session_id'] = $session->id;
        $v['recorded_by'] = $request->user()->id;
        AcademicProgress::updateOrCreate(
            ['academic_session_id' => $session->id, 'student_id' => $v['student_id'], 'subject_id' => $v['subject_id'], 'term' => $v['term']],
            $v);
        return redirect()->route('academics.progress')->with('success', 'Academic progress recorded.');
    }
}
