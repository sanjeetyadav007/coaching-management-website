<?php

namespace App\Http\Controllers;

use App\Models\DeliveryLog;
use App\Models\NotificationPreference;
use App\Models\NotificationRule;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NotificationRuleController extends Controller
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
        $rules = NotificationRule::where('school_id', $school->id)
            ->when($request->input('event'), fn ($q, $v) => $q->where('event', $v))
            ->orderBy('event')->paginate(20)->withQueryString();

        return view('notification-rules.index', ['rules' => $rules]);
    }

    public function create()
    {
        return view('notification-rules.form', ['rule' => new NotificationRule()]);
    }

    public function store(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $this->rules($request);
        $v['school_id'] = $school->id;
        $v['created_by'] = $request->user()->id;
        $v['is_active'] = (bool) ($v['is_active'] ?? true);
        NotificationRule::create($v);

        return redirect()->route('notification-rules.index')->with('success', 'Notification rule created.');
    }

    public function edit(NotificationRule $rule)
    {
        $this->ensureSchoolScope($rule);

        return view('notification-rules.form', ['rule' => $rule]);
    }

    public function update(Request $request, NotificationRule $rule)
    {
        $this->ensureSchoolScope($rule);
        $v = $this->rules($request);
        $v['is_active'] = (bool) ($v['is_active'] ?? false);
        $rule->update($v);

        return redirect()->route('notification-rules.index')->with('success', 'Notification rule updated.');
    }

    public function destroy(NotificationRule $rule)
    {
        $this->ensureSchoolScope($rule);
        $rule->delete();

        return redirect()->route('notification-rules.index')->with('success', 'Notification rule deleted.');
    }

    public function toggle(NotificationRule $rule)
    {
        $this->ensureSchoolScope($rule);
        $rule->update(['is_active' => ! $rule->is_active]);

        return back()->with('success', $rule->is_active ? 'Rule enabled.' : 'Rule disabled.');
    }

    private function rules(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'event' => ['required', Rule::in(NotificationRule::EVENTS)],
            'action' => ['required', Rule::in(NotificationRule::ACTIONS)],
            'channels' => ['required', 'array', 'min:1'],
            'channels.*' => [Rule::in(NotificationService::CHANNELS)],
            'min_days_overdue' => ['nullable', 'integer', 'min:0', 'max:365'],
            'title_template' => ['nullable', 'string', 'max:255'],
            'body_template' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['nullable', 'boolean'],
        ]) + ['conditions' => $request->filled('min_days_overdue') ? ['min_days_overdue' => (int) $request->input('min_days_overdue')] : null];
    }

    // ---- Per-user notification preferences ----

    public function preferences(Request $request)
    {
        $prefs = NotificationService::preferencesFor($request->user());

        return view('notification-rules.preferences', ['prefs' => $prefs]);
    }

    public function preferencesUpdate(Request $request)
    {
        $v = $request->validate([
            'in_app' => ['nullable', 'boolean'],
            'email' => ['nullable', 'boolean'],
            'sms' => ['nullable', 'boolean'],
            'whatsapp' => ['nullable', 'boolean'],
            'push' => ['nullable', 'boolean'],
            'events' => ['nullable', 'array'],
            'events.*' => ['boolean'],
        ]);
        $prefs = NotificationService::preferencesFor($request->user());
        $events = [];
        foreach (NotificationRule::EVENTS as $event) {
            $events[$event] = (bool) ($v['events'][$event] ?? true);
        }
        $prefs->update([
            'in_app' => (bool) ($v['in_app'] ?? false),
            'email' => (bool) ($v['email'] ?? false),
            'sms' => (bool) ($v['sms'] ?? false),
            'whatsapp' => (bool) ($v['whatsapp'] ?? false),
            'push' => (bool) ($v['push'] ?? false),
            'events' => $events,
        ]);

        return back()->with('success', 'Notification preferences saved.');
    }

    // ---- Delivery log ----

    public function logs(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $logs = DeliveryLog::where('school_id', $school->id)
            ->when($request->input('channel'), fn ($q, $v) => $q->where('channel', $v))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('event'), fn ($q, $v) => $q->where('event', $v))
            ->with('user')->latest()->paginate(25)->withQueryString();

        return view('notification-rules.logs', ['logs' => $logs]);
    }
}
