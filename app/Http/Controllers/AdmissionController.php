<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\SchoolClass;
use App\Services\AdmissionService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdmissionController extends Controller
{
    public function index(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        $query = Admission::query()->with(['schoolClass'])
            ->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('q'), fn ($q, $v) => $q->where(function ($qq) use ($v) {
                $qq->where('first_name', 'like', "%{$v}%")->orWhere('last_name', 'like', "%{$v}%")
                    ->orWhere('application_no', 'like', "%{$v}%");
            }))
            ->orderByDesc('created_at');

        return view('admissions.index', [
            'admissions' => $query->paginate(15)->withQueryString(),
            'funnel' => $school ? AdmissionService::funnel($school) : [],
        ]);
    }

    public function create(Request $request)
    {
        [$school] = DashboardController::context($request);

        return view('admissions.form', [
            'admission' => new Admission(['status' => 'enquiry']),
            'classes' => $school ? SchoolClass::where('school_id', $school->id)->orderBy('numeric_level')->orderBy('name')->get() : collect(),
        ]);
    }

    public function store(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school, 404);
        $validated = $request->validate($this->rules());
        $validated['school_id'] = $school->id;
        $validated['campus_id'] = $school->campuses()->where('is_main', true)->first()?->id;
        $validated['academic_session_id'] = $session?->id;
        $validated['application_no'] = AdmissionService::nextApplicationNo($school);
        $validated['created_by_id'] = $request->user()->id;
        $admission = Admission::create($validated);

        return redirect()->route('admissions.show', $admission)->with('success', 'Admission registered: '.$admission->application_no.'.');
    }

    public function show(Admission $admission)
    {
        $this->authorize('view', $admission);
        $admission->load(['schoolClass', 'followUps.user', 'enrolledStudent', 'documents']);

        return view('admissions.show', ['admission' => $admission]);
    }

    public function edit(Admission $admission)
    {
        $this->authorize('update', $admission);

        return view('admissions.form', [
            'admission' => $admission,
            'classes' => SchoolClass::where('school_id', $admission->school_id)->orderBy('numeric_level')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Admission $admission)
    {
        $this->authorize('update', $admission);
        $admission->update($request->validate($this->rules()));

        return redirect()->route('admissions.show', $admission)->with('success', 'Application updated.');
    }

    public function destroy(Admission $admission)
    {
        $this->authorize('update', $admission);
        $admission->delete();

        return redirect()->route('admissions.index')->with('success', 'Application removed (soft-deleted).');
    }

    public function storeFollowUp(Request $request, Admission $admission)
    {
        $this->authorize('update', $admission);
        $validated = $request->validate([
            'note' => ['required', 'string', 'max:2000'],
            'method' => ['required', Rule::in(['call', 'email', 'visit', 'whatsapp', 'other'])],
            'next_follow_up_date' => ['nullable', 'date'],
        ]);
        $validated['user_id'] = $request->user()->id;
        $admission->followUps()->create($validated);

        return back()->with('success', 'Follow-up note saved.');
    }

    public function setStatus(Request $request, Admission $admission)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['verified', 'assessment', 'waitlisted', 'rejected', 'documents_pending'])],
        ]);
        if ($validated['status'] === 'rejected' && ! $request->user()->can('admissions.reject')) {
            abort(403);
        }
        $this->authorize('update', $admission);
        $admission->update(['status' => $validated['status']]);

        return back()->with('success', 'Application moved to '.$validated['status'].'.');
    }

    public function assess(Request $request, Admission $admission)
    {
        $this->authorize('update', $admission);
        $validated = $request->validate([
            'assessment_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'assessment_remarks' => ['nullable', 'string', 'max:2000'],
        ]);
        $admission->update([...$validated, 'status' => 'assessment']);

        return back()->with('success', 'Entrance assessment recorded.');
    }

    public function approve(Request $request, Admission $admission)
    {
        $this->authorize('approve', $admission);
        $admission->update(['status' => 'approved']);

        // Phase 6: admission approved → notify (parent user is linked at enrolment).
        \App\Services\NotificationRuleEngine::handle('admission.approved', [
            'school' => $admission->school, 'admission' => $admission,
            'student_name' => trim($admission->first_name.' '.$admission->last_name),
            'admission_no' => $admission->application_no,
        ]);

        return back()->with('success', 'Application approved. You can now enrol the student.');
    }

    public function enrol(Request $request, Admission $admission)
    {
        $this->authorize('approve', $admission);
        if ($admission->status !== 'approved') {
            return back()->withErrors(['status' => 'Only an approved application can be enrolled.']);
        }
        if (! $admission->class_id) {
            return back()->withErrors(['status' => 'Set the applied class before enrolling.']);
        }
        $student = AdmissionService::enrol($admission, $request->user()->id);

        // Phase 6: enrolment wires the admission-approved automation
        // (create_enrolment is a no-op here — the record already exists — and
        // the parent notification now reaches the linked parent login).
        \App\Services\NotificationRuleEngine::handle('admission.approved', [
            'school' => $admission->school, 'student' => $student, 'admission' => $admission,
            'student_name' => $student->fullName(), 'admission_no' => $admission->application_no,
        ]);
        \App\Services\AutomationService::evaluate('admission_approved', [
            'school' => $admission->school, 'student' => $student, 'admission' => $admission->fresh(),
            'by_user_id' => $request->user()->id,
            'notification_title' => 'Admission approved — '.$student->fullName(),
            'notification_body' => 'Admission application '.$admission->application_no.' for '.$student->fullName().' has been approved and enrolled as '.$student->admission_no.'.',
            'notification_event' => 'admission.approved',
        ]);

        return redirect()->route('students.show', $student)->with('success', 'Enrolled as '.$student->admission_no.'.');
    }

    private function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'class_id' => ['nullable', 'uuid', 'exists:classes,id'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'father_phone' => ['nullable', 'string', 'max:30'],
            'mother_name' => ['nullable', 'string', 'max:255'],
            'mother_phone' => ['nullable', 'string', 'max:30'],
            'previous_school' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(Admission::STATUSES)],
            'admission_fee' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
