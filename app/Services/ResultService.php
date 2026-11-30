<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamResult;
use App\Models\ExamSubject;
use App\Models\ResultCorrection;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Result engine: subject totals, aggregate, percentage, grade, GPA,
 * class ranks (competition ranking — ties share a rank), pass/fail.
 *
 * A published exam's marks can ONLY change through the correction workflow
 * (ResultCorrection + audit trail); direct marks entry is blocked once
 * the exam is published.
 */
class ResultService
{
    /**
     * Enter/verify marks for one exam subject. Blocked when the exam is
     * published — use requestCorrection() instead.
     *
     * @param  array<int, array{student_id: string, marks_obtained: float|null, is_absent: bool}>  $rows
     */
    public static function enterMarks(ExamSubject $examSubject, array $rows, User $user): int
    {
        // Refresh: the subject may have been loaded before the exam was
        // published, and a cached relation would bypass the publish guard.
        $examSubject->refresh();
        $exam = $examSubject->exam;
        if ($exam->status === 'published') {
            throw new InvalidArgumentException('This exam is published. Marks can only change through the result-correction workflow.');
        }
        $count = 0;
        $changedStudentIds = [];
        DB::transaction(function () use ($examSubject, $rows, $user, $exam, &$count, &$changedStudentIds) {
            foreach ($rows as $row) {
                $student = Student::findOrFail($row['student_id']);
                if ($student->school_id !== $exam->school_id) {
                    throw new InvalidArgumentException('A student belongs to another school.');
                }
                $marks = $row['is_absent'] ? null : $row['marks_obtained'];
                if ($marks !== null && ((float) $marks < 0 || (float) $marks > (float) $examSubject->max_marks)) {
                    throw new InvalidArgumentException("Marks for {$student->fullName()} must be between 0 and {$examSubject->max_marks}.");
                }
                $previous = ExamMark::where('exam_subject_id', $examSubject->id)->where('student_id', $student->id)->first();
                ExamMark::updateOrCreate(
                    ['exam_subject_id' => $examSubject->id, 'student_id' => $student->id],
                    ['exam_id' => $exam->id, 'marks_obtained' => $marks, 'is_absent' => (bool) $row['is_absent'], 'entered_by' => $user->id]
                );
                $count++;
                $changedStudentIds[] = $student->id;
                // Marks changes are sensitive: record the previous value
                // per student so a later correction can be traced.
                if ($previous && ((string) $previous->marks_obtained !== (string) $marks || (bool) $previous->is_absent !== (bool) $row['is_absent'])) {
                    AuditLog::create(['user_id' => $user->id, 'action' => 'exam.marks.change', 'module' => 'exams',
                        'record_type' => ExamMark::class, 'record_id' => $previous->id,
                        'old_values' => ['marks_obtained' => $previous->marks_obtained, 'is_absent' => $previous->is_absent],
                        'new_values' => ['marks_obtained' => $marks, 'is_absent' => (bool) $row['is_absent'], 'exam_subject_id' => $examSubject->id]]);
                }
            }
        });
        AuditLog::create(['user_id' => $user->id, 'action' => 'exam.marks.enter', 'module' => 'exams',
            'record_type' => ExamSubject::class, 'record_id' => $examSubject->id,
            'new_values' => ['exam_id' => $exam->id, 'marks_entered' => $count, 'student_ids' => $changedStudentIds]]);

        return $count;
    }

    /** Verify (lock) all entered marks for one exam subject. */
    public static function verifyMarks(ExamSubject $examSubject, User $user): int
    {
        $count = ExamMark::where('exam_subject_id', $examSubject->id)
            ->update(['verified' => true, 'verified_by' => $user->id, 'verified_at' => now()]);
        AuditLog::create(['user_id' => $user->id, 'action' => 'exam.marks.verify', 'module' => 'exams',
            'record_type' => ExamSubject::class, 'record_id' => $examSubject->id,
            'new_values' => ['marks_verified' => $count]]);

        return $count;
    }

    /** Compute (or recompute) the result row for one student in one exam. */
    public static function computeFor(Exam $exam, Student $student): ExamResult
    {
        $subjects = $exam->subjects()->get();
        $total = 0.0;
        $max = 0.0;
        $gradePoints = [];
        $passed = true;
        foreach ($subjects as $subject) {
            $max += (float) $subject->max_marks;
            $mark = ExamMark::where('exam_subject_id', $subject->id)->where('student_id', $student->id)->first();
            $obtained = $mark && ! $mark->is_absent ? (float) $mark->marks_obtained : 0.0;
            $total += $obtained;
            if ($mark === null || $mark->is_absent || $obtained < (float) $subject->passing_marks) {
                $passed = false;
            }
            $pct = (float) $subject->max_marks > 0 ? $obtained / (float) $subject->max_marks * 100 : 0;
            $gradePoints[] = GradingService::gradeFor($pct, $exam->school_id)['grade_point'];
        }
        $percentage = $max > 0 ? round($total / $max * 100, 2) : 0.0;
        if ($percentage < GradingService::passPercentage($exam->school_id)) {
            $passed = false;
        }
        $grade = GradingService::gradeFor($percentage, $exam->school_id);
        $gpa = null;
        if (config('schoolos.default_settings.grading_scale') === 'gpa' || $gradePoints !== []) {
            $gpa = $gradePoints !== [] ? round(array_sum($gradePoints) / count($gradePoints), 2) : null;
        }

        return ExamResult::updateOrCreate(
            ['exam_id' => $exam->id, 'student_id' => $student->id],
            [
                'total_marks' => $total, 'max_marks' => $max, 'percentage' => $percentage,
                'grade' => $grade['grade'], 'gpa' => $gpa, 'status' => $passed ? 'pass' : 'fail',
                'attendance_percentage' => self::attendancePercentage($exam, $student),
                'published' => $exam->status === 'published',
            ]
        );
    }

    /** Recompute every result for an exam, then assign competition ranks. */
    public static function computeAll(Exam $exam): void
    {
        $students = Student::where('school_id', $exam->school_id)
            ->where('class_id', $exam->class_id)
            ->when($exam->section_id, fn ($q) => $q->where('section_id', $exam->section_id))
            ->where('status', 'active')->get();
        foreach ($students as $student) {
            self::computeFor($exam, $student);
        }
        self::assignRanks($exam);
    }

    /** Competition ranking: equal totals share a rank; the next rank skips. */
    public static function assignRanks(Exam $exam): void
    {
        $results = ExamResult::where('exam_id', $exam->id)->orderByDesc('total_marks')->orderBy('student_id')->get();
        $rank = 0;
        $prevTotal = null;
        $position = 0;
        foreach ($results as $result) {
            $position++;
            if ($prevTotal === null || (float) $result->total_marks !== (float) $prevTotal) {
                $rank = $position;
                $prevTotal = $result->total_marks;
            }
            $result->update(['rank' => $rank]);
        }
    }

    /** Publish: compute all results, mark the exam published, notify parents. */
    public static function publish(Exam $exam, User $user): Exam
    {
        return DB::transaction(function () use ($exam, $user) {
            self::computeAll($exam);
            $exam->update(['status' => 'published', 'published_at' => now(), 'published_by' => $user->id]);
            ExamResult::where('exam_id', $exam->id)->update(['published' => true]);
            AuditLog::create(['user_id' => $user->id, 'action' => 'exam.publish', 'module' => 'exams',
                'record_type' => Exam::class, 'record_id' => $exam->id,
                'new_values' => ['status' => 'published']]);
            foreach (ExamResult::where('exam_id', $exam->id)->with('student')->get() as $result) {
                $student = $result->student;
                if (! $student) {
                    continue;
                }
                // Phase 6: result published → notify parents via the
                // notification rules (in-app + email; delivery logged).
                \App\Services\NotificationRuleEngine::handle('result.published', [
                    'school' => $exam->school, 'student' => $student,
                    'student_name' => $student->fullName(), 'exam_name' => $exam->name,
                    'percentage' => $result->percentage, 'grade' => $result->grade,
                ]);
                // Phase 6: a pass marks the student eligible for promotion.
                if ($result->status === 'pass') {
                    \App\Services\AutomationService::evaluate('student_passed', [
                        'school' => $exam->school, 'student' => $student,
                        'percentage' => $result->percentage,
                        'academic_session_id' => $exam->academic_session_id,
                    ]);
                }
            }

            return $exam->fresh();
        });
    }

    /** Request a correction to a published result (marks change + audit trail). */
    public static function requestCorrection(Exam $exam, Student $student, ?string $subjectId, ?float $oldMarks, float $newMarks, string $reason, User $user): ResultCorrection
    {
        if ($exam->status !== 'published') {
            throw new InvalidArgumentException('Corrections apply to published results. Use marks entry for unpublished exams.');
        }
        $mark = null;
        if ($subjectId) {
            $examSubject = ExamSubject::where('exam_id', $exam->id)->where('subject_id', $subjectId)->firstOrFail();
            $mark = ExamMark::where('exam_subject_id', $examSubject->id)->where('student_id', $student->id)->first();
            if ($newMarks < 0 || $newMarks > (float) $examSubject->max_marks) {
                throw new InvalidArgumentException("Corrected marks must be between 0 and {$examSubject->max_marks}.");
            }
        }

        return ResultCorrection::create([
            'exam_id' => $exam->id, 'student_id' => $student->id, 'subject_id' => $subjectId,
            'exam_mark_id' => $mark?->id, 'old_marks' => $oldMarks ?? $mark?->marks_obtained,
            'new_marks' => $newMarks, 'reason' => $reason, 'status' => 'pending', 'requested_by' => $user->id,
        ]);
    }

    /** Approve/reject a correction. Approval applies the marks change, recomputes the result + ranks, and logs the audit trail. */
    public static function reviewCorrection(ResultCorrection $correction, bool $approve, User $user, ?string $notes = null): ResultCorrection
    {
        if ($correction->status !== 'pending') {
            throw new InvalidArgumentException('Only a pending correction can be reviewed.');
        }

        return DB::transaction(function () use ($correction, $approve, $user, $notes) {
            $correction->update(['status' => $approve ? 'approved' : 'rejected', 'reviewed_by' => $user->id, 'reviewed_at' => now(), 'review_notes' => $notes]);
            if ($approve && $correction->exam_mark_id) {
                $mark = $correction->mark;
                $old = $mark->marks_obtained;
                $mark->update(['marks_obtained' => $correction->new_marks, 'is_absent' => false, 'verified' => true, 'verified_by' => $user->id, 'verified_at' => now()]);
                $correction->update(['exam_result_id' => self::computeFor($correction->exam, $correction->student)->id]);
                self::assignRanks($correction->exam);
                AuditLog::create(['user_id' => $user->id, 'action' => 'exam.correction.approve', 'module' => 'exams',
                    'record_type' => ResultCorrection::class, 'record_id' => $correction->id,
                    'old_values' => ['marks' => $old], 'new_values' => ['marks' => $correction->new_marks, 'reason' => $correction->reason]]);
            } else {
                AuditLog::create(['user_id' => $user->id, 'action' => 'exam.correction.'.($approve ? 'approve' : 'reject'), 'module' => 'exams',
                    'record_type' => ResultCorrection::class, 'record_id' => $correction->id]);
            }

            return $correction->fresh();
        });
    }

    /** Attendance % for the student over the exam's session (present / total). */
    public static function attendancePercentage(Exam $exam, Student $student): ?float
    {
        $session = $exam->academicSession;
        if (! $session) {
            return null;
        }
        $query = AttendanceRecord::where('attendable_type', Student::class)->where('attendable_id', $student->id);
        if ($session->start_date) {
            $query->whereDate('date', '>=', $session->start_date);
        }
        if ($session->end_date) {
            $query->whereDate('date', '<=', $session->end_date);
        }
        $records = $query->get();
        if ($records->isEmpty()) {
            return null;
        }
        $present = $records->whereIn('status', ['present', 'late', 'half_day'])->count();

        return round($present / $records->count() * 100, 2);
    }
}
