<?php

namespace App\Http\Controllers;

use App\Models\AutomationRule;
use App\Models\AutomationRun;
use App\Services\AutomationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AutomationController extends Controller
{
    private function school(Request $request)
    {
        [$school] = DashboardController::context($request);

        return $school;
    }

    public function index(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $rules = AutomationRule::where('school_id', $school->id)
            ->when($request->input('trigger'), fn ($q, $v) => $q->where('trigger', $v))
            ->orderBy('trigger')->paginate(20)->withQueryString();
        $recentRuns = AutomationRun::whereHas('rule', fn ($q) => $q->where('school_id', $school->id))
            ->with('rule')->latest()->limit(10)->get();

        return view('automation.index', ['rules' => $rules, 'recentRuns' => $recentRuns]);
    }

    public function create()
    {
        return view('automation.form', ['rule' => new AutomationRule()]);
    }

    public function store(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $this->rules($request);
        $v['school_id'] = $school->id;
        $v['created_by'] = $request->user()->id;
        $v['is_active'] = (bool) ($v['is_active'] ?? true);
        AutomationRule::create($v);

        return redirect()->route('automation.index')->with('success', 'Automation rule created.');
    }

    public function edit(AutomationRule $rule)
    {
        $this->ensureSchoolScope($rule);

        return view('automation.form', ['rule' => $rule]);
    }

    public function update(Request $request, AutomationRule $rule)
    {
        $this->ensureSchoolScope($rule);
        $v = $this->rules($request);
        $v['is_active'] = (bool) ($v['is_active'] ?? false);
        $rule->update($v);

        return redirect()->route('automation.index')->with('success', 'Automation rule updated.');
    }

    public function destroy(AutomationRule $rule)
    {
        $this->ensureSchoolScope($rule);
        $rule->delete();

        return redirect()->route('automation.index')->with('success', 'Automation rule deleted.');
    }

    public function toggle(AutomationRule $rule)
    {
        $this->ensureSchoolScope($rule);
        $rule->update(['is_active' => ! $rule->is_active]);

        return back()->with('success', $rule->is_active ? 'Rule enabled.' : 'Rule disabled.');
    }

    private function rules(Request $request): array
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'trigger' => ['required', Rule::in(AutomationRule::TRIGGERS)],
            'actions' => ['required', 'array', 'min:1'],
            'actions.*' => [Rule::in(AutomationRule::ACTIONS)],
            'threshold' => ['nullable', 'integer', 'min:0', 'max:100'],
            'min_days_overdue' => ['nullable', 'integer', 'min:0', 'max:365'],
            'min_percentage' => ['nullable', 'integer', 'min:0', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $conditions = [];
        foreach (['threshold', 'min_days_overdue', 'min_percentage'] as $key) {
            if ($request->filled($key)) {
                $conditions[$key] = (int) $request->input($key);
            }
        }
        $v['conditions'] = $conditions ?: null;

        return $v;
    }

    /** Execution history (all runs, with failures). */
    public function runs(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $runs = AutomationRun::whereHas('rule', fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('rule_id'), fn ($q, $v) => $q->where('automation_rule_id', $v))
            ->with('rule')->latest()->paginate(25)->withQueryString();

        return view('automation.runs', ['runs' => $runs]);
    }

    public function retry(AutomationRun $run)
    {
        $this->ensureSchoolScope($run->rule);
        $run = AutomationService::retry($run);

        return back()->with('success', "Run retried — now {$run->status} (attempt {$run->attempts}).");
    }

    /** Manually run the scan-type triggers (fee overdue / low attendance). */
    public function runNow(Request $request, AutomationRule $rule)
    {
        $this->ensureSchoolScope($rule);
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school, 404);

        $runs = match ($rule->trigger) {
            'fee_overdue' => AutomationService::scanFeeOverdue($school, (int) ($rule->conditions['min_days_overdue'] ?? 1)),
            'attendance_below_threshold' => $session
                ? AutomationService::scanLowAttendance($school, $session)
                : [],
            default => null,
        };

        if ($runs === null) {
            return back()->withErrors(['trigger' => 'This trigger only runs when its event happens (admission approved, leave approved, student passed).']);
        }
        if ($runs === [] && $rule->trigger === 'attendance_below_threshold' && ! $session) {
            return back()->withErrors(['trigger' => 'No current academic session — cannot scan attendance.']);
        }

        $failed = collect($runs)->where('status', 'failed')->count();

        return back()->with('success', "Ran {$rule->name}: ".count($runs)." execution(s), {$failed} failed.");
    }
}
