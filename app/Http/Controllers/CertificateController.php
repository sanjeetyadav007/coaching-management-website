<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\Student;
use App\Services\CertificateService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class CertificateController extends Controller
{
    private function school(Request $request)
    {
        [$school] = DashboardController::context($request);

        return $school;
    }

    public function index(Request $request)
    {
        $school = $this->school($request);
        $user = $request->user();
        $certificates = Certificate::query()->with('student')->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('type'), fn ($q, $v) => $q->where('type', $v))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('search'), fn ($q, $v) => $q->where('certificate_no', 'like', "%{$v}%"))
            ->when($user->hasRoleName('Parent/Guardian'), fn ($q) => $q->whereIn('student_id', $user->linkedStudentIds() ?: ['__none__']))
            ->when($user->hasRoleName('Student'), function ($q) use ($user) {
                $student = Student::where('user_id', $user->id)->first();
                $q->where('student_id', $student?->id ?? '__none__');
            })
            ->orderByDesc('issued_date')->paginate(15)->withQueryString();

        return view('certificates.index', ['certificates' => $certificates, 'school' => $school,
            'types' => CertificateService::TYPES,
            'students' => $school ? Student::where('school_id', $school->id)->where('status', 'active')->orderBy('first_name')->limit(300)->get() : collect()]);
    }

    public function store(Request $request)
    {
        $v = $request->validate(['student_id' => 'required|exists:students,id', 'type' => 'required|in:bonafide,transfer,leaving,character,study,fee,admission,custom',
            'details' => 'nullable|array']);
        $student = Student::findOrFail($v['student_id']);
        $this->ensureSchoolScope($student);
        $certificate = CertificateService::issue($student, $v['type'], $v['details'] ?? [], $request->user());

        return redirect()->route('certificates.show', $certificate)->with('success', 'Certificate issued: '.$certificate->certificate_no);
    }

    public function show(Certificate $certificate)
    {
        $this->ensureSchoolScope($certificate);
        $this->authorize('view', $certificate);

        return view('certificates.show', ['certificate' => $certificate->load(['student', 'school'])]);
    }

    public function pdf(Certificate $certificate)
    {
        $this->ensureSchoolScope($certificate);
        $certificate->load(['student', 'school']);
        $template = CertificateTemplate::where('school_id', $certificate->school_id)->where('type', $certificate->type)->first();
        $html = view('certificates.certificate-pdf', ['certificate' => $certificate, 'template' => $template])->render();

        return Pdf::loadHTML($html)->setPaper('a4')->download('certificate-'.$certificate->certificate_no.'.pdf');
    }

    public function revoke(Request $request, Certificate $certificate)
    {
        $this->ensureSchoolScope($certificate);
        CertificateService::revoke($certificate, $request->user());

        return back()->with('success', 'Certificate revoked. It will now fail verification.');
    }

    // --- Templates ---
    public function templates(Request $request)
    {
        $school = $this->school($request);
        $templates = CertificateTemplate::query()->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->orderBy('type')->get();

        return view('certificates.templates', ['templates' => $templates, 'school' => $school, 'types' => CertificateService::TYPES]);
    }

    public function templateStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['type' => 'required|in:bonafide,transfer,leaving,character,study,fee,admission,custom',
            'title' => 'required|string|max:255', 'body_template' => 'required|string',
            'signature_label_1' => 'nullable|string|max:100', 'signature_label_2' => 'nullable|string|max:100']);
        CertificateTemplate::updateOrCreate(
            ['school_id' => $school->id, 'type' => $v['type']],
            array_merge($v, ['school_id' => $school->id, 'is_active' => true])
        );

        return back()->with('success', 'Certificate template saved. Use {student_name}, {class}, {admission_no}, {certificate_no}, {issued_date} as placeholders.');
    }

    // --- Public verification (no login) ---
    public function verifyForm(Request $request)
    {
        $certificate = null;
        $searched = false;
        if ($request->filled('number')) {
            $searched = true;
            $certificate = CertificateService::verify($request->input('number'));
        }

        return view('certificates.verify', ['certificate' => $certificate, 'searched' => $searched, 'query' => $request->input('number')]);
    }
}
