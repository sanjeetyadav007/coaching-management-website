<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\BehaviourFollowUp;
use App\Models\BehaviourRecord;
use App\Models\CounsellingRecord;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DisciplineController extends Controller
{
    /** Restricted notes are visible only to discipline managers / senior leadership. */
    public static function canSeeRestricted(Request $request): bool
    {
        $user = $request->user();
        return $user->can('discipline.manage')
            || $user->hasRoleName('Principal') || $user->hasRoleName('Vice Principal')
            || $user->hasRoleName('Academic Coordinator');
    }

    public function index(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        $user = $request->user();
        $query = BehaviourRecord::query()->with('student')
            ->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($session, fn ($q) => $q->where('academic_session_id', $session->id));
        if ($user->hasRoleName('Parent/Guardian')) {
            $query->whereIn('student_id', $user->linkedStudentIds() ?: ['__none__']);
        } elseif ($user->hasRoleName('Student')) {
            $student = Student::where('user_id', $user->id)->first();
            $query->where('student_id', $student?->id ?? '__none__');
        }
        $records = $query->when($request->input('type'), fn ($q, $v) => $q->where('type', $v))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('incident_date')->paginate(15)->withQueryString();
        $students = Student::query()->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->visibleTo($user)->orderBy('first_name')->limit(200)->get();
        return view('discipline.index', ['records' => $records, 'students' => $students, 'canSeeRestricted' => self::canSeeRestricted($request)]);
    }

    public function create(Request $request)
    {
        [$school] = DashboardController::context($request);
        return view('discipline.form', ['record' => new BehaviourRecord(['type' => 'incident', 'severity' => 'low', 'status' => 'open', 'incident_date' => now()->toDateString()]),
            'students' => $school ? Student::where('school_id', $school->id)->orderBy('first_name')->limit(300)->get() : collect()]);
    }

    public function store(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school || ! $session, 404);
        $v = $this->rules($request);
        $v['school_id'] = $school->id;
        $v['academic_session_id'] = $session->id;
        $v['reported_by'] = $request->user()->id;
        if (! self::canSeeRestricted($request)) {
            $v['is_restricted'] = false;
            $v['restricted_note'] = null;
        }
        BehaviourRecord::create($v);
        return redirect()->route('discipline.index')->with('success', 'Behaviour record saved.');
    }

    public function show(Request $request, BehaviourRecord $record)
    {
        $this->ensureSchoolScope($record);
        $user = $request->user();
        if ($user->hasRoleName('Parent/Guardian') && ! in_array($record->student_id, $user->linkedStudentIds(), true)) abort(403);
        if ($user->hasRoleName('Student') && $record->student->user_id !== $user->id) abort(403);
        $record->load(['student', 'followUps', 'counsellingRecords']);
        return view('discipline.show', ['record' => $record, 'canSeeRestricted' => self::canSeeRestricted($request)]);
    }

    public function update(Request $request, BehaviourRecord $record)
    {
        $this->ensureSchoolScope($record);
        $v = $this->rules($request);
        if (! self::canSeeRestricted($request)) {
            unset($v['is_restricted'], $v['restricted_note']);
        }
        $record->update($v);
        return redirect()->route('discipline.show', $record)->with('success', 'Record updated.');
    }

    public function setStatus(Request $request, BehaviourRecord $record)
    {
        $this->ensureSchoolScope($record);
        $v = $request->validate(['status' => ['required', Rule::in(['open', 'in_review', 'resolved', 'closed'])]]);
        $record->update($v);
        return back()->with('success', 'Record marked '.$v['status'].'.');
    }

    public function notifyParent(Request $request, BehaviourRecord $record)
    {
        $this->ensureSchoolScope($record);
        $record->update(['parent_notified' => true]);
        \App\Models\AppNotification::create(['user_id' => $request->user()->id, 'title' => 'Discipline update for '.$record->student->fullName(),
            'body' => 'A '.$record->type.' record dated '.$record->incident_date->format('d M Y').' was shared with the parent.',
            'type' => 'info', 'data' => ['behaviour_record_id' => $record->id]]);
        return back()->with('success', 'Parent communication logged for this record.');
    }

    public function followUpStore(Request $request, BehaviourRecord $record)
    {
        $this->ensureSchoolScope($record);
        $v = $request->validate(['follow_up_date' => ['required', 'date'], 'note' => ['required', 'string', 'max:2000']]);
        $v['created_by'] = $request->user()->id;
        $record->followUps()->create($v);
        return back()->with('success', 'Follow-up recorded.');
    }

    public function followUpDone(BehaviourFollowUp $followUp)
    {
        $followUp->update(['status' => 'done']);
        return back()->with('success', 'Follow-up marked done.');
    }

    public function counsellingStore(Request $request, BehaviourRecord $record)
    {
        $this->ensureSchoolScope($record);
        $v = $request->validate(['session_date' => ['required', 'date'], 'notes' => ['required', 'string', 'max:5000'],
            'outcome' => ['nullable', 'string'], 'follow_up_date' => ['nullable', 'date']]);
        $v['school_id'] = $record->school_id;
        $v['student_id'] = $record->student_id;
        $v['counsellor_id'] = $request->user()->id;
        $v['behaviour_record_id'] = $record->id;
        CounsellingRecord::create($v);
        return back()->with('success', 'Counselling session recorded.');
    }

    private function rules(Request $request): array
    {
        return $request->validate(['student_id' => ['required', 'uuid', 'exists:students,id'],
            'type' => ['required', Rule::in(['positive', 'incident', 'disciplinary', 'counselling'])],
            'category' => ['nullable', 'string', 'max:100'], 'incident_date' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['required', 'string', 'max:5000'], 'action_taken' => ['nullable', 'string'],
            'severity' => ['required', Rule::in(['low', 'medium', 'high'])],
            'status' => ['required', Rule::in(['open', 'in_review', 'resolved', 'closed'])],
            'is_restricted' => ['nullable', 'boolean'], 'restricted_note' => ['nullable', 'string', 'max:5000']]);
    }
}
