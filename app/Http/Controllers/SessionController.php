<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SessionController extends Controller
{
    public function index(Request $request)
    {
        [$school] = DashboardController::context($request);
        $sessions = AcademicSession::query()
            ->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->withCount(['classes', 'students'])
            ->orderByDesc('start_date')
            ->paginate(15);

        return view('sessions.index', ['sessions' => $sessions, 'school' => $school]);
    }

    public function create(Request $request)
    {
        [$school] = DashboardController::context($request);

        return view('sessions.form', ['session' => new AcademicSession(['status' => 'active']), 'school' => $school]);
    }

    public function store(Request $request)
    {
        [$school] = DashboardController::context($request);
        abort_if(! $school, 404);
        $validated = $request->validate($this->rules($school->id));
        $validated['school_id'] = $school->id;
        $session = AcademicSession::create($validated);
        if ($validated['is_current'] ?? false) {
            $this->markCurrent($session);
        }

        return redirect()->route('sessions.index')->with('success', 'Academic session created.');
    }

    public function edit(AcademicSession $session)
    {
        $this->ensureSchoolScope($session);
        return view('sessions.form', ['session' => $session, 'school' => $session->school]);
    }

    public function update(Request $request, AcademicSession $session)
    {
        $validated = $request->validate($this->rules($session->school_id, $session->id));
        $session->update($validated);
        if ($validated['is_current'] ?? false) {
            $this->markCurrent($session);
        }

        return redirect()->route('sessions.index')->with('success', 'Academic session updated.');
    }

    public function activate(AcademicSession $session)
    {
        $this->markCurrent($session);

        return back()->with('success', $session->name.' is now the current session.');
    }

    public function close(AcademicSession $session)
    {
        $session->update(['status' => 'closed', 'is_current' => false]);

        return back()->with('success', 'Session closed. Historical records are preserved.');
    }

    public function destroy(AcademicSession $session)
    {
        if ($session->students()->count() > 0 || $session->classes()->count() > 0) {
            return back()->withErrors(['session' => 'Cannot delete a session with classes or students. Close it instead.']);
        }
        $session->delete();

        return redirect()->route('sessions.index')->with('success', 'Session removed (soft-deleted).');
    }

    private function markCurrent(AcademicSession $session): void
    {
        DB::transaction(function () use ($session) {
            AcademicSession::where('school_id', $session->school_id)->where('id', '!=', $session->id)->update(['is_current' => false]);
            $session->update(['is_current' => true, 'status' => 'active']);
        });
    }

    private function rules(string $schoolId, ?string $ignoreId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('academic_sessions', 'name')->where('school_id', $schoolId)->ignore($ignoreId)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_current' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::in(['active', 'closed', 'upcoming'])],
        ];
    }
}
