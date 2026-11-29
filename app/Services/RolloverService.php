<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\AuditLog;
use App\Models\PromotionRun;
use App\Models\Student;
use App\Models\StudentAcademicHistory;
use Illuminate\Support\Facades\DB;

class RolloverService
{
    /**
     * Promote a whole session's students into the next session.
     * History rows are written BEFORE each student is moved, so the old
     * class/section/session and attendance snapshot are never overwritten.
     * $mapping: [from_class_id => to_class_id]; students whose class has no
     * mapping are retained in place and counted as retained.
     */
    public static function run(AcademicSession $from, AcademicSession $to, array $mapping, ?string $byUserId): PromotionRun
    {
        if ($from->id === $to->id) {
            throw new \InvalidArgumentException('Source and target sessions must be different.');
        }
        if (PromotionRun::where('from_session_id', $from->id)->where('to_session_id', $to->id)->exists()) {
            throw new \InvalidArgumentException('This rollover has already been run for these sessions.');
        }

        $run = null;
        DB::transaction(function () use ($from, $to, $mapping, $byUserId, &$run) {
            $run = PromotionRun::create([
                'school_id' => $from->school_id, 'from_session_id' => $from->id,
                'to_session_id' => $to->id, 'class_mapping' => $mapping, 'run_by' => $byUserId,
            ]);
            $promoted = $retained = $skipped = 0;
            $students = Student::where('school_id', $from->school_id)
                ->where('academic_session_id', $from->id)->where('status', 'active')->get();
            foreach ($students as $student) {
                $stats = AttendanceService::percentage($student, $from->id);
                StudentAcademicHistory::firstOrCreate(
                    ['student_id' => $student->id, 'academic_session_id' => $from->id],
                    ['class_id' => $student->class_id, 'section_id' => $student->section_id,
                     'result' => 'promoted', 'attendance_percentage' => $stats['percentage'],
                     'remarks' => 'Rollover to '.$to->name]
                );
                $toClass = $mapping[$student->class_id] ?? null;
                if (! $toClass) {
                    $retained++;
                    StudentAcademicHistory::where('student_id', $student->id)
                        ->where('academic_session_id', $from->id)->update(['result' => 'retained']);
                    continue;
                }
                // Keep the student in the same section name where possible.
                $toSection = null;
                if ($student->section_id) {
                    $sectionName = $student->section?->name;
                    $toSection = \App\Models\Section::where('class_id', $toClass)->where('name', $sectionName)->first()?->id;
                }
                StudentService::promote($student, $toClass, $toSection, $to->id, $byUserId);
                $promoted++;
            }
            $run->update(['students_promoted' => $promoted, 'students_retained' => $retained, 'students_skipped' => $skipped]);
            AuditLog::create(['user_id' => $byUserId, 'action' => 'rollover', 'module' => 'sessions',
                'record_type' => 'promotion_run', 'record_id' => $run->id,
                'new_values' => ['from' => $from->name, 'to' => $to->name, 'promoted' => $promoted, 'retained' => $retained]]);
        });

        return $run->fresh();
    }
}
