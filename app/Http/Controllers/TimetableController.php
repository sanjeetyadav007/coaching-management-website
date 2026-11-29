<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\Period;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\SubstituteAssignment;
use App\Models\TimetableEntry;
use App\Services\TimetableService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TimetableController extends Controller
{
    public function index(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        $sections = $school ? Section::whereIn('class_id', SchoolClass::where('school_id', $school->id)->pluck('id'))->with('schoolClass')->get() : collect();
        $section = $request->input('section_id') ? Section::find($request->input('section_id')) : $sections->first();
        $periods = $school ? Period::where('school_id', $school->id)->orderBy('sort_order')->get() : collect();
        $grid = ($session && $section) ? TimetableService::sectionGrid($session->id, $section->id) : collect();
        return view('timetable.index', ['sections' => $sections, 'section' => $section, 'periods' => $periods, 'grid' => $grid, 'session' => $session]);
    }

    public function entryForm(Request $request, ?TimetableEntry $entry = null)
    {
        $this->ensureSchoolScope($entry);
        [$school, $session] = DashboardController::context($request);
        return view('timetable.entry-form', ['entry' => $entry ?? new TimetableEntry(['status' => 'draft']),
            'sections' => $school ? Section::whereIn('class_id', SchoolClass::where('school_id', $school->id)->pluck('id'))->with('schoolClass')->get() : collect(),
            'periods' => $school ? Period::where('school_id', $school->id)->orderBy('sort_order')->get() : collect(),
            'subjects' => $school ? Subject::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'teachers' => $school ? Employee::where('school_id', $school->id)->where('employment_type', 'teaching')->orderBy('first_name')->get() : collect(),
            'classrooms' => $school ? Classroom::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'session' => $session]);
    }

    public function entryStore(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school || ! $session, 404);
        $v = $this->entryRules($request);
        $v['school_id'] = $school->id;
        $v['academic_session_id'] = $session->id;
        $v['class_id'] = Section::findOrFail($v['section_id'])->class_id;
        $conflicts = TimetableService::conflicts($v);
        if ($conflicts) {
            return back()->withErrors(['conflict' => implode(' ', $conflicts)])->withInput();
        }
        TimetableEntry::create($v);
        return redirect()->route('timetable.index', ['section_id' => $v['section_id']])->with('success', 'Timetable entry added.');
    }

    public function entryUpdate(Request $request, TimetableEntry $entry)
    {
        $this->ensureSchoolScope($entry);
        $v = $this->entryRules($request);
        $v['class_id'] = Section::findOrFail($v['section_id'])->class_id;
        $v['academic_session_id'] = $entry->academic_session_id;
        $conflicts = TimetableService::conflicts($v, $entry->id);
        if ($conflicts) {
            return back()->withErrors(['conflict' => implode(' ', $conflicts)])->withInput();
        }
        $entry->update($v);
        return redirect()->route('timetable.index', ['section_id' => $v['section_id']])->with('success', 'Timetable entry updated.');
    }

    public function entryDestroy(TimetableEntry $entry)
    {
        $this->ensureSchoolScope($entry);
        $sectionId = $entry->section_id;
        $entry->delete();
        return redirect()->route('timetable.index', ['section_id' => $sectionId])->with('success', 'Timetable entry removed.');
    }

    public function publish(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        $v = $request->validate(['section_id' => ['required', 'uuid', 'exists:sections,id']]);
        abort_if(! $session, 404);
        $n = TimetableService::publish($session->id, $v['section_id']);
        return redirect()->route('timetable.index', ['section_id' => $v['section_id']])->with('success', $n.' draft entr'.($n === 1 ? 'y' : 'ies').' published.');
    }

    public function printable(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        $section = Section::findOrFail($request->input('section_id'));
        $periods = $school ? Period::where('school_id', $school->id)->orderBy('sort_order')->get() : collect();
        $grid = $session ? TimetableService::sectionGrid($session->id, $section->id) : collect();
        return view('timetable.printable', ['section' => $section, 'periods' => $periods, 'grid' => $grid, 'session' => $session, 'school' => $school]);
    }

    public function myTimetable(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        $employeeIds = Employee::where('user_id', $request->user()->id)->pluck('id');
        $entries = TimetableEntry::with(['period', 'subject', 'section.schoolClass', 'classroom'])
            ->when($session, fn ($q) => $q->where('academic_session_id', $session->id))
            ->whereIn('teacher_id', $employeeIds)->orderBy('day_of_week')->orderBy('period_id')->get()
            ->groupBy('day_of_week');
        $periods = $school ? Period::where('school_id', $school->id)->orderBy('sort_order')->get() : collect();
        return view('timetable.teacher', ['entries' => $entries, 'periods' => $periods, 'session' => $session]);
    }

    // ---- Periods ----
    public function periods(Request $request)
    {
        [$school] = DashboardController::context($request);
        $periods = Period::query()->when($school, fn ($q) => $q->where('school_id', $school->id))->orderBy('sort_order')->paginate(15);
        return view('timetable.periods', ['periods' => $periods]);
    }
    public function periodStore(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school, 404);
        $v = $request->validate(['name' => ['required', 'string', 'max:100'], 'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'], 'type' => ['required', Rule::in(['lecture', 'break', 'lunch', 'assembly'])],
            'sort_order' => ['nullable', 'integer', 'min:0']]);
        $v['school_id'] = $school->id;
        $v['academic_session_id'] = $session?->id;
        Period::create($v);
        return redirect()->route('timetable.periods')->with('success', 'Period added.');
    }
    public function periodDestroy(Period $period)
    {
        $this->ensureSchoolScope($period);
        if ($period->timetableEntries()->count() > 0) {
            return back()->withErrors(['period' => 'Period is used in the timetable. Remove those entries first.']);
        }
        $period->delete();
        return redirect()->route('timetable.periods')->with('success', 'Period removed.');
    }

    // ---- Classrooms ----
    public function classrooms(Request $request)
    {
        [$school] = DashboardController::context($request);
        $rooms = Classroom::query()->when($school, fn ($q) => $q->where('school_id', $school->id))->orderBy('name')->paginate(15);
        return view('timetable.classrooms', ['rooms' => $rooms]);
    }
    public function classroomStore(Request $request)
    {
        [$school] = DashboardController::context($request);
        abort_if(! $school, 404);
        $v = $request->validate(['name' => ['required', 'string', 'max:255', Rule::unique('classrooms', 'name')->where('school_id', $school->id)],
            'room_no' => ['nullable', 'string', 'max:50'], 'building' => ['nullable', 'string', 'max:100'],
            'capacity' => ['nullable', 'integer', 'min:1'], 'status' => ['required', Rule::in(['active', 'inactive'])]]);
        $v['school_id'] = $school->id;
        $v['campus_id'] = $school->campuses()->where('is_main', true)->first()?->id;
        Classroom::create($v);
        return redirect()->route('timetable.classrooms')->with('success', 'Classroom added.');
    }
    public function classroomDestroy(Classroom $room)
    {
        $this->ensureSchoolScope($room);
        if ($room->timetableEntries()->count() > 0) {
            return back()->withErrors(['classroom' => 'Classroom is used in the timetable. Remove those entries first.']);
        }
        $room->delete();
        return redirect()->route('timetable.classrooms')->with('success', 'Classroom removed.');
    }

    // ---- Substitutes ----
    public function substitutes(Request $request)
    {
        [$school] = DashboardController::context($request);
        $subs = SubstituteAssignment::query()->with(['entry.section.schoolClass', 'absentTeacher', 'substituteTeacher'])
            ->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->orderByDesc('date')->paginate(15);
        $entries = TimetableEntry::with(['section.schoolClass', 'subject', 'teacher'])
            ->when($school, fn ($q) => $q->where('school_id', $school->id))->where('status', 'published')->orderBy('day_of_week')->limit(200)->get();
        $teachers = $school ? Employee::where('school_id', $school->id)->where('employment_type', 'teaching')->orderBy('first_name')->get() : collect();
        return view('timetable.substitutes', ['subs' => $subs, 'entries' => $entries, 'teachers' => $teachers]);
    }
    public function substituteStore(Request $request)
    {
        [$school] = DashboardController::context($request);
        abort_if(! $school, 404);
        $v = $request->validate(['timetable_entry_id' => ['required', 'uuid', 'exists:timetable_entries,id'],
            'substitute_teacher_id' => ['required', 'uuid', 'exists:employees,id'],
            'date' => ['required', 'date'], 'reason' => ['nullable', 'string']]);
        $entry = TimetableEntry::findOrFail($v['timetable_entry_id']);
        if ($entry->teacher_id === $v['substitute_teacher_id']) {
            return back()->withErrors(['substitute_teacher_id' => 'The substitute cannot be the same teacher who is absent.'])->withInput();
        }
        // Substitute must not already be booked that day/period.
        $clash = TimetableEntry::where('academic_session_id', $entry->academic_session_id)
            ->where('day_of_week', (int) \Carbon\Carbon::parse($v['date'])->dayOfWeekIso)
            ->where('period_id', $entry->period_id)->where('teacher_id', $v['substitute_teacher_id'])
            ->where('id', '!=', $entry->id)->exists();
        if ($clash) {
            return back()->withErrors(['substitute_teacher_id' => 'Substitute teacher is already teaching in that period.'])->withInput();
        }
        $v['school_id'] = $school->id;
        $v['absent_teacher_id'] = $entry->teacher_id;
        $v['assigned_by'] = $request->user()->id;
        SubstituteAssignment::create($v);
        return redirect()->route('timetable.substitutes')->with('success', 'Substitute teacher assigned.');
    }
    public function substituteStatus(Request $request, SubstituteAssignment $substitute)
    {
        $this->ensureSchoolScope($substitute);
        $v = $request->validate(['status' => ['required', Rule::in(['assigned', 'completed', 'cancelled'])]]);
        $substitute->update($v);
        return back()->with('success', 'Substitute assignment updated.');
    }

    private function entryRules(Request $request): array
    {
        return $request->validate(['section_id' => ['required', 'uuid', 'exists:sections,id'],
            'day_of_week' => ['required', 'integer', 'between:1,6'], 'period_id' => ['required', 'uuid', 'exists:periods,id'],
            'subject_id' => ['nullable', 'uuid', 'exists:subjects,id'], 'teacher_id' => ['nullable', 'uuid', 'exists:employees,id'],
            'classroom_id' => ['nullable', 'uuid', 'exists:classrooms,id'], 'status' => ['required', Rule::in(['draft', 'published'])]]);
    }
}
