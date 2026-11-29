<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\PromotionRun;
use App\Models\SchoolClass;
use App\Services\RolloverService;
use Illuminate\Http\Request;

class RolloverController extends Controller
{
    public function index(Request $request)
    {
        [$school] = DashboardController::context($request);
        $runs = PromotionRun::query()->with(['fromSession', 'toSession'])
            ->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->orderByDesc('created_at')->paginate(15);
        $sessions = $school ? AcademicSession::where('school_id', $school->id)->orderByDesc('start_date')->get() : collect();
        return view('rollover.index', ['runs' => $runs, 'sessions' => $sessions]);
    }

    public function create(Request $request)
    {
        [$school] = DashboardController::context($request);
        $sessions = $school ? AcademicSession::where('school_id', $school->id)->orderByDesc('start_date')->get() : collect();
        $classes = $school ? SchoolClass::where('school_id', $school->id)->orderBy('numeric_level')->get() : collect();
        return view('rollover.form', ['sessions' => $sessions, 'classes' => $classes]);
    }

    public function store(Request $request)
    {
        $v = $request->validate(['from_session_id' => ['required', 'uuid', 'exists:academic_sessions,id'],
            'to_session_id' => ['required', 'uuid', 'exists:academic_sessions,id', 'different:from_session_id'],
            'mapping' => ['required', 'array'], 'mapping.*' => ['nullable', 'uuid', 'exists:classes,id']]);
        $from = AcademicSession::findOrFail($v['from_session_id']);
        $to = AcademicSession::findOrFail($v['to_session_id']);
        $this->ensureSchoolScope($from);
        $this->ensureSchoolScope($to);
        if ($to->status === 'closed') {
            return back()->withErrors(['to_session_id' => 'The target session is closed. Pick an open session.'])->withInput();
        }
        try {
            $run = RolloverService::run($from, $to, array_filter($v['mapping']), $request->user()->id);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['rollover' => $e->getMessage()])->withInput();
        }
        return redirect()->route('rollover.show', $run)->with('success',
            "Rollover complete: {$run->students_promoted} promoted, {$run->students_retained} retained (no mapping). History preserved.");
    }

    public function show(PromotionRun $run)
    {
        $this->ensureSchoolScope($run);
        $run->load(['fromSession', 'toSession', 'school']);
        $histories = \App\Models\StudentAcademicHistory::with(['student', 'schoolClass'])
            ->where('academic_session_id', $run->from_session_id)->orderByDesc('created_at')->paginate(20);
        return view('rollover.show', ['run' => $run, 'histories' => $histories]);
    }
}
