<?php

namespace App\Http\Controllers;

use App\Exports\StudentsExport;
use App\Exports\StudentsTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\StudentsImport;
use App\Models\AcademicSession;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Services\QrService;
use App\Services\StudentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        $query = Student::query()->with(['schoolClass', 'section'])
            ->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->visibleTo($request->user())
            ->when($request->input('q'), fn ($q, $v) => $q->where(function ($qq) use ($v) {
                $qq->where('first_name', 'like', "%{$v}%")->orWhere('last_name', 'like', "%{$v}%")
                    ->orWhere('admission_no', 'like', "%{$v}%")->orWhere('student_id', 'like', "%{$v}%");
            }))
            ->when($request->input('class_id'), fn ($q, $v) => $q->where('class_id', $v))
            ->when($request->input('section_id'), fn ($q, $v) => $q->where('section_id', $v))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('gender'), fn ($q, $v) => $q->where('gender', $v));

        $sort = $request->input('sort', 'first_name');
        $dir = $request->input('dir', 'asc') === 'desc' ? 'desc' : 'asc';
        if (in_array($sort, ['first_name', 'admission_no', 'admission_date', 'created_at'], true)) {
            $query->orderBy($sort, $dir);
        }

        return view('students.index', [
            'students' => $query->paginate(15)->withQueryString(),
            'classes' => $school ? SchoolClass::where('school_id', $school->id)->orderBy('numeric_level')->orderBy('name')->get() : collect(),
            'sections' => Section::whereIn('class_id', SchoolClass::where('school_id', $school?->id)->pluck('id'))->get(),
            'filters' => $request->only(['q', 'class_id', 'section_id', 'status', 'gender', 'sort', 'dir']),
        ]);
    }

    public function create(Request $request)
    {
        [$school, $session] = DashboardController::context($request);

        return view('students.form', [
            'student' => new Student(['school_id' => $school?->id, 'status' => 'active', 'admission_date' => now()->toDateString()]),
            'classes' => $school ? SchoolClass::where('school_id', $school->id)->orderBy('numeric_level')->orderBy('name')->get() : collect(),
            'sections' => Section::whereIn('class_id', SchoolClass::where('school_id', $school?->id)->pluck('id'))->get(),
            'session' => $session,
        ]);
    }

    public function store(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school, 404, 'No school configured. Run the seeder first.');
        $validated = $request->validate($this->rules($school->id));

        $dups = StudentService::findDuplicates(
            $school,
            $validated['first_name'],
            $validated['last_name'] ?? null,
            $validated['date_of_birth'] ?? null,
            $validated['emergency_contact_phone'] ?? null
        );
        if ($dups->isNotEmpty() && ! $request->boolean('confirm_duplicate')) {
            return back()
                ->withErrors(['duplicate' => 'Possible duplicate student(s) found: '.$dups->map(fn ($s) => $s->fullName().' ('.$s->admission_no.')')->implode(', ').'. Tick "Create anyway" to proceed.'])
                ->withInput();
        }

        $validated['school_id'] = $school->id;
        $validated['campus_id'] = $school->campuses()->where('is_main', true)->first()?->id;
        $validated['academic_session_id'] = $session?->id;
        $validated['admission_no'] = StudentService::nextAdmissionNo($school);
        $validated['student_id'] = StudentService::nextStudentId($school);
        if ($request->hasFile('photo')) {
            $validated['photo_path'] = $request->file('photo')->store('students/photos', 'public');
        }

        $student = Student::create($validated);
        AuditLog::create([
            'user_id' => $request->user()->id, 'action' => 'create', 'module' => 'students',
            'record_type' => 'student', 'record_id' => $student->id,
            'new_values' => ['admission_no' => $student->admission_no, 'name' => $student->fullName()],
        ]);

        return redirect()->route('students.show', $student)->with('success', 'Student registered: '.$student->admission_no.'.');
    }

    public function show(Request $request, Student $student)
    {
        $this->authorize('view', $student);
        $student->load(['schoolClass', 'section', 'parents', 'documents.uploadedBy', 'feeDemands', 'attendanceRecords', 'academicSession']);
        $tab = $request->query('tab', 'overview');
        $canViewMedical = $request->user()->can('viewMedical', $student);
        $activities = AuditLog::where('record_type', 'student')->where('record_id', $student->id)->with('user')->latest()->limit(50)->get();

        return view('students.show', [
            'student' => $student,
            'tab' => in_array($tab, ['overview', 'personal', 'parents', 'academic', 'attendance', 'fees', 'examinations', 'homework', 'documents', 'discipline', 'activity'], true) ? $tab : 'overview',
            'canViewMedical' => $canViewMedical,
            'activities' => $activities,
            'classes' => SchoolClass::where('school_id', $student->school_id)->orderBy('numeric_level')->orderBy('name')->get(),
            'qrDataUri' => QrService::svgDataUri(QrService::studentPayload($student)),
        ]);
    }

    public function edit(Student $student)
    {
        $this->authorize('update', $student);

        return view('students.form', [
            'student' => $student,
            'classes' => SchoolClass::where('school_id', $student->school_id)->orderBy('numeric_level')->orderBy('name')->get(),
            'sections' => Section::whereIn('class_id', SchoolClass::where('school_id', $student->school_id)->pluck('id'))->get(),
            'session' => $student->academicSession,
        ]);
    }

    public function update(Request $request, Student $student)
    {
        $this->authorize('update', $student);
        $validated = $request->validate($this->rules($student->school_id, $student->id));
        if ($request->hasFile('photo')) {
            if ($student->photo_path) {
                Storage::disk('public')->delete($student->photo_path);
            }
            $validated['photo_path'] = $request->file('photo')->store('students/photos', 'public');
        }
        $student->update($validated);

        return redirect()->route('students.show', $student)->with('success', 'Student updated.');
    }

    public function destroy(Student $student)
    {
        $this->authorize('delete', $student);
        $student->delete();

        return redirect()->route('students.index')->with('success', 'Student record removed (soft-deleted).');
    }

    /** Authorised download of a student document (private disk, scoped by policy). */
    public function downloadDocument(Student $student, Document $document)
    {
        $this->authorize('view', $student);
        abort_if($document->documentable_id !== $student->id || $document->documentable_type !== Student::class, 404);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->title);
    }

    public function transfer(Request $request, Student $student)
    {
        $this->authorize('update', $student);
        $validated = $request->validate([
            'class_id' => ['required', 'uuid', 'exists:classes,id'],
            'section_id' => ['nullable', 'uuid', 'exists:sections,id'],
        ]);
        $old = $student->only(['class_id', 'section_id']);
        $student->update(['class_id' => $validated['class_id'], 'section_id' => $validated['section_id'] ?? null]);
        AuditLog::create([
            'user_id' => $request->user()->id, 'action' => 'transfer', 'module' => 'students',
            'record_type' => 'student', 'record_id' => $student->id,
            'old_values' => $old, 'new_values' => $student->only(['class_id', 'section_id']),
        ]);

        return back()->with('success', 'Student transferred.');
    }

    public function withdraw(Request $request, Student $student)
    {
        $this->authorize('update', $student);
        StudentService::changeStatus($student, 'withdrawn', $request->user()->id);

        return back()->with('success', 'Student marked as withdrawn.');
    }

    public function promote(Request $request, Student $student)
    {
        $this->authorize('update', $student);
        $validated = $request->validate([
            'class_id' => ['required', 'uuid', 'exists:classes,id'],
            'section_id' => ['nullable', 'uuid', 'exists:sections,id'],
            'academic_session_id' => ['nullable', 'uuid', 'exists:academic_sessions,id'],
        ]);
        StudentService::promote($student, $validated['class_id'], $validated['section_id'] ?? null, $validated['academic_session_id'] ?? null, $request->user()->id);

        return back()->with('success', 'Student promoted.');
    }

    public function makeAlumni(Request $request, Student $student)
    {
        $this->authorize('update', $student);
        StudentService::changeStatus($student, 'alumni', $request->user()->id);

        return back()->with('success', 'Student moved to alumni.');
    }

    public function showImport()
    {
        return view('students.import');
    }

    public function import(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school, 404);
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,csv,ods', 'max:5120']]);
        $import = new StudentsImport($school->id, $session?->id);
        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => 'Could not read this file: '.$e->getMessage()]);
        }

        return redirect()->route('students.index')->with('success', "Imported {$import->imported} student(s).")
            ->with('import_failures', $import->failures);
    }

    public function export(Request $request)
    {
        [$school] = DashboardController::context($request);
        abort_if(! $school, 404);
        $format = $request->query('format', 'xlsx');
        $filename = 'students-'.now()->format('Y-m-d').'.'.($format === 'csv' ? 'csv' : 'xlsx');

        return Excel::download(new StudentsExport($school->id, $request->only(['q', 'class_id', 'status'])), $filename);
    }

    public function template()
    {
        return Excel::download(new StudentsTemplateExport(), 'students-import-template.xlsx');
    }

    public function idCard(Student $student)
    {
        $this->authorize('view', $student);
        $student->load(['schoolClass', 'section', 'school']);

        return view('students.id-card', [
            'student' => $student,
            'qrDataUri' => QrService::svgDataUri(QrService::studentPayload($student)),
        ]);
    }

    public function storeDocument(Request $request, Student $student)
    {
        $this->authorize('update', $student);
        $validated = $request->validate([
            'type' => ['required', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);
        $path = $request->file('file')->store('students/documents', 'local');
        $student->documents()->create([
            'type' => $validated['type'],
            'title' => $validated['title'],
            'file_path' => $path,
            'mime_type' => $request->file('file')->getMimeType(),
            'file_size' => $request->file('file')->getSize(),
            'uploaded_by_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Document uploaded.');
    }

    public function destroyDocument(Student $student, Document $document)
    {
        $this->authorize('update', $student);
        abort_if($document->documentable_id !== $student->id || $document->documentable_type !== Student::class, 404);
        Storage::disk('local')->delete($document->file_path);
        $document->delete();

        return back()->with('success', 'Document removed.');
    }

    /** @return array<string, mixed> */
    private function rules(string $schoolId, ?string $ignoreId = null): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'blood_group' => ['nullable', 'string', 'max:5'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'house' => ['nullable', 'string', 'max:100'],
            'previous_school' => ['nullable', 'string', 'max:255'],
            'previous_class' => ['nullable', 'string', 'max:100'],
            'medical_info' => ['nullable', 'string', 'max:2000'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
            'class_id' => ['required', 'uuid', Rule::exists('classes', 'id')->where('school_id', $schoolId)],
            'section_id' => ['nullable', 'uuid', 'exists:sections,id'],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'transferred', 'withdrawn', 'alumni', 'suspended'])],
            'admission_date' => ['nullable', 'date'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }
}
