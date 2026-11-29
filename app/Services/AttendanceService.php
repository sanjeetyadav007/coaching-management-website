<?php

namespace App\Services;

use App\Models\AttendanceLock;
use App\Models\AttendanceRecord;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public const STATUSES = ['present', 'absent', 'late', 'half_day', 'leave', 'holiday'];

    /** Present + late count as full attendance, half-day as 0.5; holidays excluded. */
    public static function percentage(Student $student, ?string $sessionId = null, ?string $from = null, ?string $to = null): array
    {
        $q = AttendanceRecord::where('attendable_type', Student::class)
            ->where('attendable_id', $student->id)
            ->where('status', '!=', 'holiday')
            ->when($sessionId, fn ($qq) => $qq->where('academic_session_id', $sessionId))
            ->when($from, fn ($qq) => $qq->whereDate('date', '>=', $from))
            ->when($to, fn ($qq) => $qq->whereDate('date', '<=', $to));
        $total = (clone $q)->count();
        $present = (clone $q)->whereIn('status', ['present', 'late'])->count();
        $half = (clone $q)->where('status', 'half_day')->count();
        $absent = (clone $q)->where('status', 'absent')->count();
        $late = (clone $q)->where('status', 'late')->count();
        $leave = (clone $q)->where('status', 'leave')->count();
        $attended = $present + $half * 0.5;
        $pct = $total > 0 ? round($attended / $total * 100, 2) : null;

        return ['total' => $total, 'present' => $present, 'absent' => $absent, 'late' => $late,
            'half_day' => $half, 'leave' => $leave, 'percentage' => $pct];
    }

    /**
     * Upsert one attendance record. updateOrCreate() cannot be used here:
     * the model's date cast serialises to a datetime string that never
     * matches the stored DATE value in SQLite, so it would duplicate-insert.
     */
    public static function upsertRecord(array $lookup, array $values): AttendanceRecord
    {
        $record = AttendanceRecord::where('attendable_type', $lookup['attendable_type'])
            ->where('attendable_id', $lookup['attendable_id'])
            ->whereDate('date', $lookup['date'])
            ->first();
        if ($record) {
            $record->update($values);
            return $record->fresh();
        }

        return AttendanceRecord::create(array_merge($lookup, $values));
    }

    public static function isLocked(string $schoolId, ?string $classId, ?string $sectionId, string $date): bool
    {
        return AttendanceLock::where('school_id', $schoolId)
            ->whereDate('date_from', '<=', $date)->whereDate('date_to', '>=', $date)
            ->where(function ($q) use ($classId, $sectionId) {
                $q->whereNull('class_id')->whereNull('section_id')
                    ->orWhere(function ($qq) use ($classId) { $qq->where('class_id', $classId)->whereNull('section_id'); })
                    ->orWhere('section_id', $sectionId);
            })->exists();
    }

    public static function lowAttendanceThreshold(string $schoolId): int
    {
        return (int) SettingsService::get($schoolId, 'attendance_low_threshold', 75);
    }

    /** Students in a school/session whose attendance % is below the threshold. */
    public static function belowThreshold(string $schoolId, string $sessionId, ?int $threshold = null): array
    {
        $threshold ??= self::lowAttendanceThreshold($schoolId);
        $out = [];
        foreach (Student::where('school_id', $schoolId)->where('academic_session_id', $sessionId)->where('status', 'active')->get() as $student) {
            $stats = self::percentage($student, $sessionId);
            if ($stats['total'] >= 5 && $stats['percentage'] !== null && $stats['percentage'] < $threshold) {
                $out[] = ['student' => $student, 'stats' => $stats];
            }
        }
        return $out;
    }

    /** Resolve a student from an ID-card QR payload (SCHOOLOS:STUDENT:STU-...|ADM-...|Name) or a bare student/admission id. */
    public static function resolveFromQr(string $schoolId, string $payload): ?Student
    {
        $payload = trim($payload);
        if (str_starts_with($payload, 'SCHOOLOS:STUDENT:')) {
            $parts = explode('|', substr($payload, strlen('SCHOOLOS:STUDENT:')));
            $studentId = trim($parts[0] ?? '');
            if ($studentId !== '') {
                return Student::where('school_id', $schoolId)->where('student_id', $studentId)->first();
            }
        }
        return Student::where('school_id', $schoolId)
            ->where(function ($q) use ($payload) {
                $q->where('student_id', $payload)->orWhere('admission_no', $payload);
            })->first();
    }
}
