<?php

namespace App\Services;

use App\Models\NotificationRule;
use App\Models\Student;
use Illuminate\Support\Facades\Log;

/**
 * Configurable event-based notification rules. Real events in the app call
 * handle() with a context array; every active rule for that event whose
 * conditions hold dispatches to its configured recipient via
 * NotificationService (which writes the delivery log).
 *
 * Context keys (all optional except school): school (School model),
 * student (Student), employee (Employee), user (User), plus scalar values
 * used by rule conditions and {placeholders} in templates
 * (student_name, date, exam_name, percentage, grade, amount, receipt_no,
 * homework_title, due_date, leave_type, admission_no, days_overdue, ...).
 */
class NotificationRuleEngine
{
    /** Fire every active rule for an event. Returns the rules that fired. */
    public static function handle(string $event, array $context): array
    {
        $school = $context['school'] ?? $context['student']?->school ?? null;
        if (! $school) {
            return [];
        }

        $fired = [];
        $rules = NotificationRule::where('school_id', $school->id)
            ->where('event', $event)->where('is_active', true)->get();

        foreach ($rules as $rule) {
            if (! $rule->conditionsMet($context)) {
                continue;
            }
            try {
                self::dispatch($rule, $event, $context);
                $fired[] = $rule->id;
            } catch (\Throwable $e) {
                Log::warning('Notification rule failed', ['rule' => $rule->id, 'event' => $event, 'error' => $e->getMessage()]);
            }
        }

        return $fired;
    }

    private static function dispatch(NotificationRule $rule, string $event, array $context): void
    {
        $title = $rule->render($rule->title_template ?: self::defaultTitle($event, $context), $context);
        $body = $rule->render($rule->body_template ?: self::defaultBody($event, $context), $context);
        $channels = $rule->channels ?: ['in_app'];
        $school = $context['school'] ?? $context['student']?->school ?? null;
        $schoolId = $school?->id;
        $student = $context['student'] ?? null;
        $relatedType = $student ? Student::class : null;
        $relatedId = $student?->id;

        $recipients = match ($rule->action) {
            'student' => $student ? NotificationService::notifyStudentUser($student, $event, $title, $body, $channels) : [],
            'class_teacher' => $student ? NotificationService::notifyClassTeacher($student, $event, $title, $body, $channels) : [],
            'employee' => isset($context['employee'])
                ? NotificationService::notifyEmployee($context['employee'], $event, $title, $body, $channels)
                : [],
            'user' => isset($context['user'])
                ? [$context['user']->id => NotificationService::notify($context['user'], $event, $title, $body, [], $channels, $schoolId, $relatedType, $relatedId)]
                : [],
            default => $student ? NotificationService::notifyParents($student, $event, $title, $body, $channels) : [],
        };

        // No recipient user exists (e.g. parent has no login yet): still log
        // the attempt so the rule run is visible in the delivery log.
        if ($recipients === []) {
            NotificationService::log($schoolId, null, $channels[0] ?? 'in_app', $event, $title, $body, 'failed', 'No recipient user found for this rule action.', $relatedType, $relatedId);
        }
    }

    public static function defaultTitle(string $event, array $context): string
    {
        return match ($event) {
            'student.absent' => 'Absent — {student_name}',
            'fee.due' => 'Fee due — {student_name}',
            'fee.overdue' => 'Fee overdue — {student_name}',
            'payment.successful' => 'Payment received — {student_name}',
            'result.published' => 'Result published — {student_name}',
            'homework.assigned' => 'New homework — {homework_title}',
            'leave.approved' => 'Leave approved',
            'admission.approved' => 'Admission approved — {student_name}',
            default => 'School notification',
        };
    }

    public static function defaultBody(string $event, array $context): string
    {
        return match ($event) {
            'student.absent' => '{student_name} was marked absent on {date}.',
            'fee.due' => 'A fee of {amount} is due for {student_name} on {due_date}.',
            'fee.overdue' => 'A fee of {amount} for {student_name} is overdue by {days_overdue} day(s). Please pay at the earliest.',
            'payment.successful' => 'Payment of {amount} received for {student_name} (Receipt {receipt_no}).',
            'result.published' => '{exam_name}: {student_name} scored {percentage}% ({grade}).',
            'homework.assigned' => 'Homework "{homework_title}" has been assigned. Due {due_date}.',
            'leave.approved' => 'Your {leave_type} leave ({start_date} to {end_date}) has been approved.',
            'admission.approved' => 'Admission application {admission_no} for {student_name} has been approved.',
            default => 'You have a new school notification.',
        };
    }
}
