<?php

namespace App\Services;

use App\Models\Admission;
use App\Models\AutomationRule;
use App\Models\AutomationRun;
use App\Models\Employee;
use App\Models\FeeDemand;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\Student;
use App\Models\StudentAcademicHistory;
use Illuminate\Support\Facades\Log;

/**
 * Configurable workflow automation. Rules have a trigger, conditions and a
 * list of actions. Every evaluation writes an AutomationRun (success /
 * partial / failed) with a summary and error; failed runs can be retried.
 *
 * Actions never duplicate existing logic: create_enrolment delegates to
 * AdmissionService::enrol, update_leave_balance verifies the balance
 * LeaveService already maintains, mark_promotion_eligible writes the
 * promotion record RolloverService consumes.
 */
class AutomationService
{
    /** Evaluate every active rule for a trigger. Returns the runs created. */
    public static function evaluate(string $trigger, array $context): array
    {
        $school = $context['school'] ?? $context['student']?->school ?? null;
        if (! $school) {
            return [];
        }

        $runs = [];
        $rules = AutomationRule::where('school_id', $school->id)
            ->where('trigger', $trigger)->where('is_active', true)->get();

        foreach ($rules as $rule) {
            if (! $rule->conditionsMet($context)) {
                continue;
            }
            $runs[] = self::runRule($rule, $trigger, $context);
        }

        return $runs;
    }

    /** Run one rule once, recording history. Never throws. */
    public static function runRule(AutomationRule $rule, string $trigger, array $context): AutomationRun
    {
        $run = AutomationRun::create([
            'automation_rule_id' => $rule->id, 'trigger_event' => $trigger,
            'status' => 'success', 'attempts' => 1, 'executed_at' => now(),
            'context' => self::serialisableContext($context),
        ]);

        [$status, $summary, $error] = self::executeActions($rule->actions ?? [], $context);
        $run->update(['status' => $status, 'summary' => $summary, 'error' => $error,
            'next_retry_at' => $status === 'success' ? null : now()->addHour()]);

        return $run->fresh();
    }

    /** Retry a failed run with its stored context. Returns the updated run. */
    public static function retry(AutomationRun $run): AutomationRun
    {
        $rule = $run->rule;
        if (! $rule) {
            $run->update(['status' => 'failed', 'error' => 'Automation rule no longer exists.']);

            return $run->fresh();
        }

        $context = self::rehydrateContext($run->context ?? []);
        $run->update(['attempts' => $run->attempts + 1, 'executed_at' => now()]);
        [$status, $summary, $error] = self::executeActions($rule->actions ?? [], $context);
        $run->update(['status' => $status,
            'summary' => ($run->summary ? $run->summary."\n" : '').$summary,
            'error' => $error, 'next_retry_at' => $status === 'success' ? null : now()->addHour()]);

        return $run->fresh();
    }

    /** Execute the action list; returns [status, summary, error]. Never throws. */
    public static function executeActions(array $actions, array $context): array
    {
        $done = [];
        $errors = [];

        foreach ($actions as $action) {
            try {
                $done[] = self::executeAction($action, $context);
            } catch (\Throwable $e) {
                Log::warning('Automation action failed', ['action' => $action, 'error' => $e->getMessage()]);
                $errors[] = $action.': '.$e->getMessage();
            }
        }

        $summary = implode('; ', $done);
        if ($errors === []) {
            return ['success', $summary ?: 'No actions configured.', null];
        }
        if ($done === []) {
            return ['failed', $summary, implode('; ', $errors)];
        }

        return ['partial', $summary, implode('; ', $errors)];
    }

    private static function executeAction(string $action, array $context): string
    {
        $student = $context['student'] ?? null;
        $school = $context['school'] ?? $student?->school ?? null;

        return match ($action) {
            'notify_class_teacher' => self::actNotifyTeacher($student, $context),
            'notify_parent' => self::actNotifyParent($student, $context),
            'send_fee_reminder' => self::actFeeReminder($student, $context),
            'create_enrolment' => self::actCreateEnrolment($context),
            'update_leave_balance' => self::actUpdateLeaveBalance($context),
            'mark_promotion_eligible' => self::actMarkPromotionEligible($student, $context),
            default => throw new \InvalidArgumentException("Unknown automation action '{$action}'."),
        };
    }

    private static function actNotifyTeacher(?Student $student, array $context): string
    {
        if (! $student) {
            throw new \InvalidArgumentException('notify_class_teacher needs a student in context.');
        }
        $title = $context['notification_title'] ?? 'Low attendance — '.$student->fullName();
        $body = $context['notification_body'] ?? $student->fullName().' has attendance of '.($context['attendance_percentage'] ?? '—').'%, below the '.($context['threshold'] ?? 75).'% threshold.';
        NotificationService::notifyClassTeacher($student, $context['notification_event'] ?? 'automation.low_attendance', $title, $body);

        return 'Class teacher notified.';
    }

    private static function actNotifyParent(?Student $student, array $context): string
    {
        if (! $student) {
            throw new \InvalidArgumentException('notify_parent needs a student in context.');
        }
        $title = $context['notification_title'] ?? 'Attendance alert — '.$student->fullName();
        $body = $context['notification_body'] ?? $student->fullName().' has attendance of '.($context['attendance_percentage'] ?? '—').'%, below the '.($context['threshold'] ?? 75).'% threshold.';
        NotificationService::notifyParents($student, $context['notification_event'] ?? 'automation.low_attendance', $title, $body);

        return 'Parent notified.';
    }

    private static function actFeeReminder(?Student $student, array $context): string
    {
        if (! $student) {
            throw new \InvalidArgumentException('send_fee_reminder needs a student in context.');
        }
        $demand = $context['demand'] ?? null;
        $amount = $demand ? \App\Support\Money::format((int) $demand->outstandingPaise()) : '';
        $due = $demand?->due_date?->format('d-m-Y') ?? '';
        $days = $context['days_overdue'] ?? 0;
        NotificationService::notifyParents(
            $student, 'fee.overdue',
            'Fee overdue — '.$student->fullName(),
            "A fee of {$amount} for {$student->fullName()} is overdue by {$days} day(s) (due {$due}). Please pay at the earliest."
        );

        return 'Fee reminder sent to parent.';
    }

    /** Admission approved → create the enrolment via AdmissionService (idempotent). */
    private static function actCreateEnrolment(array $context): string
    {
        $admission = $context['admission'] ?? null;
        if (! $admission instanceof Admission) {
            throw new \InvalidArgumentException('create_enrolment needs an admission in context.');
        }
        if ($admission->status === 'enrolled' && $admission->enrolled_student_id) {
            return 'Student already enrolled ('.$admission->enrolled_student_id.').';
        }
        if ($admission->status !== 'approved') {
            return 'Admission is not approved; enrolment skipped.';
        }
        if (! $admission->class_id) {
            throw new \InvalidArgumentException('Cannot enrol: no class set on the admission.');
        }
        $student = AdmissionService::enrol($admission, $context['by_user_id'] ?? null);

        return 'Student enrolled as '.$student->admission_no.'.';
    }

    /** Leave approved → verify the balance LeaveService maintains (idempotent). */
    private static function actUpdateLeaveBalance(array $context): string
    {
        $request = $context['leave_request'] ?? null;
        if (! $request instanceof LeaveRequest) {
            throw new \InvalidArgumentException('update_leave_balance needs a leave_request in context.');
        }
        if ($request->status !== 'approved') {
            return 'Leave is not approved; balance untouched.';
        }
        $balance = LeaveService::balanceFor($request->employee, $request->leaveType, $request->start_date->format('Y'));
        if ($request->leaveType->is_paid && (float) $balance->used_days < (float) $request->days) {
            $balance->increment('used_days', (float) $request->days - (float) $balance->used_days);
            $balance->refresh();

            return 'Leave balance corrected to '.(float) $balance->used_days.' used day(s).';
        }

        return 'Leave balance already reflects the approval ('.(float) $balance->used_days.' used day(s)).';
    }

    /** Student passed → record promotion eligibility (consumed by rollover). */
    private static function actMarkPromotionEligible(?Student $student, array $context): string
    {
        if (! $student) {
            throw new \InvalidArgumentException('mark_promotion_eligible needs a student in context.');
        }
        $sessionId = $context['academic_session_id'] ?? $student->academic_session_id;
        StudentAcademicHistory::updateOrCreate(
            ['student_id' => $student->id, 'academic_session_id' => $sessionId],
            ['class_id' => $student->class_id, 'section_id' => $student->section_id,
                'result' => 'promotion_eligible',
                'attendance_percentage' => $context['attendance_percentage'] ?? null,
                'remarks' => 'Eligible for promotion (automation, '.($context['percentage'] ?? '—').'%).']
        );

        return 'Student marked eligible for promotion.';
    }

    /** Context may hold models; store only ids + scalars for the run record. */
    private static function serialisableContext(array $context): array
    {
        $out = [];
        foreach ($context as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $out[$key] = $value;
            } elseif ($value instanceof \Illuminate\Database\Eloquent\Model) {
                $out[$key.'_id'] = $value->getKey();
                $out[$key.'_type'] = $value::class;
            }
        }

        return $out;
    }

    private static function rehydrateContext(array $stored): array
    {
        $context = [];
        foreach ($stored as $key => $value) {
            $context[$key] = $value;
        }
        foreach ($stored as $key => $value) {
            if (str_ends_with($key, '_type') && isset($stored[str_replace('_type', '_id', $key)])) {
                $base = substr($key, 0, -5);
                $class = $value;
                if (is_string($class) && class_exists($class)) {
                    $context[$base] = $class::find($stored[$base.'_id']);
                }
            }
        }
        // Re-attach the school for scoping when only a student was stored.
        if (isset($context['student']) && $context['student'] instanceof Student) {
            $context['school'] = $context['student']->school;
        }

        return $context;
    }

    /** Scan for overdue fee demands and fire fee_overdue rules per student. */
    public static function scanFeeOverdue(\App\Models\School $school, int $minDays = 1): array
    {
        $runs = [];
        $demands = FeeDemand::where('school_id', $school->id)
            ->whereIn('status', ['unpaid', 'partial'])
            ->whereNotNull('due_date')->whereDate('due_date', '<', today())
            ->with('student')->get();

        foreach ($demands as $demand) {
            $student = $demand->student;
            if (! $student) {
                continue;
            }
            // Carbon 3 diffInDays is signed: measure from the (past) due
            // date forward to today for a positive overdue count.
            $days = (int) $demand->due_date->diffInDays(today());
            if ($days < $minDays) {
                continue;
            }
            $runs = array_merge($runs, self::evaluate('fee_overdue', [
                'school' => $school, 'student' => $student, 'demand' => $demand,
                'days_overdue' => $days,
            ]));
        }

        return $runs;
    }

    /** Scan for students below the attendance threshold and fire the rule. */
    public static function scanLowAttendance(\App\Models\School $school, \App\Models\AcademicSession $session): array
    {
        $runs = [];
        $threshold = AttendanceService::lowAttendanceThreshold($school->id);
        foreach (AttendanceService::belowThreshold($school->id, $session->id, $threshold) as $row) {
            $runs = array_merge($runs, self::evaluate('attendance_below_threshold', [
                'school' => $school, 'student' => $row['student'],
                'attendance_percentage' => $row['stats']['percentage'], 'threshold' => $threshold,
            ]));
        }

        return $runs;
    }
}
