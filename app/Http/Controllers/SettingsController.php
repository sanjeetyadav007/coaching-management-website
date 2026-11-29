<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\AuditLog;
use App\Models\FileMetadata;
use App\Models\School;
use App\Models\SchoolEvent;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    public function index(Request $request)
    {
        [$school, $session] = DashboardController::context($request);

        if (! $school) {
            abort(404, 'No school has been configured yet. Run the database seeder first.');
        }

        return view('settings.index', [
            'school' => $school,
            'settings' => SettingsService::all($school->id),
            'holidays' => SchoolEvent::where('school_id', $school->id)
                ->where('event_type', 'holiday')
                ->orderBy('event_date')
                ->get(),
            'sessions' => $school->academicSessions()->orderByDesc('start_date')->get(),
        ]);
    }

    public function update(Request $request)
    {
        [$school] = DashboardController::context($request);

        if (! $school) {
            abort(404, 'No school has been configured yet.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'registration_no' => ['nullable', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg', 'max:2048'],
            'principal_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'country' => ['nullable', 'string', 'size:2'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'established_year' => ['nullable', 'integer', 'min:1800', 'max:2100'],
            'affiliation_board' => ['nullable', 'string', 'max:100'],
            'affiliation_no' => ['nullable', 'string', 'max:100'],
            'academic_session_id' => ['nullable', 'uuid', 'exists:academic_sessions,id'],
            'session_start_date' => ['nullable', 'date'],
            'session_end_date' => ['nullable', 'date', 'after_or_equal:session_start_date'],
            'school_start_time' => ['nullable', 'date_format:H:i'],
            'school_end_time' => ['nullable', 'date_format:H:i', 'after:school_start_time'],
            'timezone' => ['nullable', 'string', 'max:100'],
            'currency' => ['nullable', 'string', 'size:3'],
            'date_format' => ['nullable', 'string', 'max:20'],
            'working_days' => ['nullable', 'array'],
            'working_days.*' => ['string', 'in:Mon,Tue,Wed,Thu,Fri,Sat,Sun'],
            'class_levels' => ['nullable', 'array'],
            'class_levels.*' => ['string', 'max:30'],
            'receipt_prefix' => ['nullable', 'string', 'max:20'],
            'receipt_next_no' => ['nullable', 'integer', 'min:1'],
            'admission_prefix' => ['nullable', 'string', 'max:20'],
            'student_id_format' => ['nullable', 'string', 'max:100'],
            'employee_id_format' => ['nullable', 'string', 'max:100'],
            'grading_scale' => ['nullable', 'string', 'in:percentage,grades,gpa'],
            'pass_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'grade_bands' => ['nullable', 'array'],
            'grade_bands.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'holidays' => ['nullable', 'array'],
            'holidays.*.title' => ['required_with:holidays', 'string', 'max:255'],
            'holidays.*.event_date' => ['required_with:holidays', 'date'],
        ]);

        DB::transaction(function () use ($request, $validated, $school) {
            // School profile fields live on the schools row.
            $school->update([
                'name' => $validated['name'],
                'registration_no' => $validated['registration_no'] ?? null,
                'principal_name' => $validated['principal_name'] ?? null,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? null,
                'state' => $validated['state'] ?? null,
                'pincode' => $validated['pincode'] ?? null,
                'country' => $validated['country'] ?? 'IN',
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'website' => $validated['website'] ?? null,
                'established_year' => $validated['established_year'] ?? null,
                'affiliation_board' => $validated['affiliation_board'] ?? null,
                'affiliation_no' => $validated['affiliation_no'] ?? null,
                'timezone' => $validated['timezone'] ?? 'Asia/Kolkata',
                'currency' => $validated['currency'] ?? 'INR',
                'date_format' => $validated['date_format'] ?? 'd-m-Y',
            ]);

            // Logo upload (stored locally in Phase 1; cloud storage is Phase 7).
            if ($request->hasFile('logo')) {
                $file = $request->file('logo');
                $path = $file->store('school-logos', 'public');

                FileMetadata::create([
                    'school_id' => $school->id,
                    'uploaded_by' => $request->user()->id,
                    'original_name' => $file->getClientOriginalName(),
                    'stored_path' => $path,
                    'disk' => 'public',
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                    'fileable_type' => School::class,
                    'fileable_id' => $school->id,
                    'purpose' => 'school_logo',
                ]);

                $school->update(['logo_path' => $path]);
            }

            // Configurable settings live in system_settings.
            $settings = [
                'school_start_time' => $validated['school_start_time'] ?? null,
                'school_end_time' => $validated['school_end_time'] ?? null,
                'working_days' => $validated['working_days'] ?? [],
                'class_levels' => $validated['class_levels'] ?? [],
                'receipt_prefix' => $validated['receipt_prefix'] ?? null,
                'receipt_next_no' => $validated['receipt_next_no'] ?? null,
                'admission_prefix' => $validated['admission_prefix'] ?? null,
                'student_id_format' => $validated['student_id_format'] ?? null,
                'employee_id_format' => $validated['employee_id_format'] ?? null,
                'grading_scale' => $validated['grading_scale'] ?? 'percentage',
                'pass_percentage' => $validated['pass_percentage'] ?? null,
                'grade_bands' => $validated['grade_bands'] ?? [],
            ];

            foreach ($settings as $key => $value) {
                if ($value !== null) {
                    SettingsService::put($school->id, $key, $value, 'school');
                }
            }

            // Academic session: switch current + update its dates.
            if (! empty($validated['academic_session_id'])) {
                $session = AcademicSession::find($validated['academic_session_id']);

                if ($session && $session->school_id === $school->id) {
                    AcademicSession::where('school_id', $school->id)->update(['is_current' => false]);
                    $session->update([
                        'is_current' => true,
                        'start_date' => $validated['session_start_date'] ?? $session->start_date,
                        'end_date' => $validated['session_end_date'] ?? $session->end_date,
                    ]);
                }
            }

            // Holidays replace the stored holiday list for this school.
            SchoolEvent::where('school_id', $school->id)->where('event_type', 'holiday')->delete();

            foreach ($validated['holidays'] ?? [] as $holiday) {
                if (empty($holiday['title']) || empty($holiday['event_date'])) {
                    continue;
                }

                SchoolEvent::create([
                    'school_id' => $school->id,
                    'title' => $holiday['title'],
                    'event_date' => $holiday['event_date'],
                    'event_type' => 'holiday',
                    'status' => 'active',
                ]);
            }

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'updated',
                'module' => 'settings',
                'record_type' => 'school',
                'record_id' => $school->id,
                'new_values' => ['name' => $school->name],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return redirect()->route('settings.index')->with('success', 'School settings saved successfully.');
    }
}
