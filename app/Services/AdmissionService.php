<?php

namespace App\Services;

use App\Models\Admission;
use App\Models\ParentGuardian;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class AdmissionService
{
    public static function nextApplicationNo($school): string
    {
        $year = now()->year;
        $count = Admission::where('school_id', $school->id)
            ->where('application_no', 'like', 'APP-'.$year.'-%')->count();
        $seq = $count + 1;
        do {
            $no = sprintf('APP-%s-%04d', $year, $seq++);
        } while (Admission::where('application_no', $no)->exists());

        return $no;
    }

    /** Approve -> enrol: creates the Student + linked parent records in one transaction. */
    public static function enrol(Admission $admission, ?string $byUserId): Student
    {
        return DB::transaction(function () use ($admission, $byUserId) {
            $school = $admission->school;
            $student = Student::create([
                'school_id' => $school->id,
                'campus_id' => $admission->campus_id,
                'academic_session_id' => $admission->academic_session_id,
                'admission_id' => $admission->id,
                'admission_no' => StudentService::nextAdmissionNo($school),
                'student_id' => StudentService::nextStudentId($school),
                'first_name' => $admission->first_name,
                'last_name' => $admission->last_name,
                'gender' => $admission->gender,
                'date_of_birth' => $admission->date_of_birth,
                'phone' => $admission->phone,
                'email' => $admission->email,
                'previous_school' => $admission->previous_school,
                'emergency_contact_name' => $admission->father_name,
                'emergency_contact_phone' => $admission->father_phone,
                'class_id' => $admission->class_id,
                'status' => 'active',
                'admission_date' => now()->toDateString(),
            ]);

            foreach ([
                ['name' => $admission->father_name, 'phone' => $admission->father_phone, 'relationship' => 'father', 'primary' => true],
                ['name' => $admission->mother_name, 'phone' => $admission->mother_phone, 'relationship' => 'mother', 'primary' => false],
            ] as $parent) {
                if (empty($parent['name']) || empty($parent['phone'])) {
                    continue;
                }
                $parts = preg_split('/\s+/', trim($parent['name']), 2);
                $guardian = ParentGuardian::firstOrCreate(
                    ['school_id' => $school->id, 'phone' => $parent['phone']],
                    ['first_name' => $parts[0], 'last_name' => $parts[1] ?? null, 'status' => 'active']
                );
                $student->parents()->syncWithoutDetaching([
                    $guardian->id => ['relationship' => $parent['relationship'], 'is_primary' => $parent['primary'], 'is_emergency_contact' => $parent['primary']],
                ]);
            }

            $admission->update(['status' => 'enrolled', 'enrolled_student_id' => $student->id]);

            \App\Models\AuditLog::create([
                'user_id' => $byUserId, 'action' => 'enrol', 'module' => 'admissions',
                'record_type' => 'admission', 'record_id' => $admission->id,
                'new_values' => ['student_id' => $student->id, 'admission_no' => $student->admission_no],
            ]);

            return $student;
        });
    }

    /** Real funnel counts only — no invented numbers. */
    public static function funnel($school): array
    {
        $counts = Admission::where('school_id', $school->id)
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');
        $out = [];
        foreach (Admission::STATUSES as $status) {
            $out[$status] = (int) ($counts[$status] ?? 0);
        }
        $out['total'] = array_sum($out);

        return $out;
    }
}
