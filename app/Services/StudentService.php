<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\School;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class StudentService
{
    /** Next admission number from settings prefix, e.g. ADM-2026-0013. */
    public static function nextAdmissionNo(School $school): string
    {
        $prefix = SettingsService::get($school->id, 'admission_prefix', 'ADM');
        $year = now()->year;
        $count = Student::where('school_id', $school->id)
            ->where('admission_no', 'like', $prefix.'-'.$year.'-%')->count();
        $seq = $count + 1;
        do {
            $no = sprintf('%s-%s-%04d', $prefix, $year, $seq++);
        } while (Student::where('admission_no', $no)->exists());

        return $no;
    }

    /** Student ID from the configured format STU-{YEAR}-{SEQ}. */
    public static function nextStudentId(School $school): string
    {
        $format = SettingsService::get($school->id, 'student_id_format', 'STU-{YEAR}-{SEQ}');
        $year = (string) now()->year;
        $count = Student::where('school_id', $school->id)->whereNotNull('student_id')->count();
        $seq = $count + 1;
        do {
            $id = str_replace(['{YEAR}', '{SEQ}'], [$year, str_pad((string) $seq, 4, '0', STR_PAD_LEFT)], $format);
            $seq++;
        } while (Student::where('student_id', $id)->exists());

        return $id;
    }

    /**
     * Duplicate detection: same first+last name + date of birth + a parent
     * phone (father/mother/guardian phone or emergency phone).
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Student>
     */
    public static function findDuplicates(School $school, string $firstName, ?string $lastName, ?string $dob, ?string $parentPhone)
    {
        $query = Student::where('school_id', $school->id)
            ->whereRaw('LOWER(first_name) = ?', [mb_strtolower(trim($firstName))])
            ->whereRaw('LOWER(COALESCE(last_name, "")) = ?', [mb_strtolower(trim($lastName ?? ''))]);

        if ($dob) {
            $query->whereDate('date_of_birth', $dob);
        }

        if ($parentPhone) {
            $digits = preg_replace('/\D/', '', $parentPhone);
            $query->where(function ($q) use ($digits) {
                $q->where('emergency_contact_phone', 'like', '%'.$digits.'%')
                    ->orWhereHas('parents', fn ($p) => $p->where('phone', 'like', '%'.$digits.'%'));
            });
        }

        return $query->get();
    }

    public static function promote(Student $student, ?string $classId, ?string $sectionId, ?string $sessionId, ?string $byUserId): void
    {
        DB::transaction(function () use ($student, $classId, $sectionId, $sessionId, $byUserId) {
            $old = $student->only(['class_id', 'section_id', 'academic_session_id', 'status']);
            $student->update([
                'class_id' => $classId ?: $student->class_id,
                'section_id' => $sectionId,
                'academic_session_id' => $sessionId ?: $student->academic_session_id,
                'status' => 'active',
            ]);
            AuditLog::create([
                'user_id' => $byUserId, 'action' => 'promote', 'module' => 'students',
                'record_type' => 'student', 'record_id' => $student->id,
                'old_values' => $old, 'new_values' => $student->only(['class_id', 'section_id', 'academic_session_id', 'status']),
            ]);
        });
    }

    public static function changeStatus(Student $student, string $status, ?string $byUserId): void
    {
        $old = $student->status;
        $student->update(['status' => $status]);
        AuditLog::create([
            'user_id' => $byUserId, 'action' => $status, 'module' => 'students',
            'record_type' => 'student', 'record_id' => $student->id,
            'old_values' => ['status' => $old], 'new_values' => ['status' => $status],
        ]);
    }
}
