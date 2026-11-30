<?php

namespace Database\Seeders;

use App\Models\AutomationRule;
use App\Models\MessageTemplate;
use App\Models\NotificationRule;
use App\Models\School;
use Illuminate\Database\Seeder;

class Phase6Seeder extends Seeder
{
    public function run(): void
    {
        $school = School::first();
        if (! $school) {
            return;
        }

        // Message templates (placeholders: {student_name}, {date}, {amount}, {exam_name}, ...).
        $templates = [
            ['name' => 'Absence Alert', 'category' => 'attendance', 'channel' => 'in_app', 'subject' => 'Absent — {student_name}', 'body' => '{student_name} was marked absent on {date}. Please contact the school if this is unexpected.'],
            ['name' => 'Fee Due Reminder', 'category' => 'fee', 'channel' => 'email', 'subject' => 'Fee due — {student_name}', 'body' => 'A fee of {amount} is due for {student_name} on {due_date}.'],
            ['name' => 'Fee Overdue Reminder', 'category' => 'fee', 'channel' => 'email', 'subject' => 'Fee overdue — {student_name}', 'body' => 'A fee of {amount} for {student_name} is overdue by {days_overdue} day(s). Please pay at the earliest.'],
            ['name' => 'Payment Receipt', 'category' => 'fee', 'channel' => 'in_app', 'subject' => 'Payment received — {student_name}', 'body' => 'Payment of {amount} received for {student_name} (Receipt {receipt_no}).'],
            ['name' => 'Result Published', 'category' => 'exam', 'channel' => 'in_app', 'subject' => 'Result published — {student_name}', 'body' => '{exam_name}: {student_name} scored {percentage}% ({grade}).'],
            ['name' => 'Homework Assigned', 'category' => 'general', 'channel' => 'in_app', 'subject' => 'New homework — {homework_title}', 'body' => 'Homework "{homework_title}" has been assigned. Due {due_date}.'],
            ['name' => 'General Announcement', 'category' => 'announcement', 'channel' => 'in_app', 'subject' => 'Announcement', 'body' => 'Dear parents and students, '],
            ['name' => 'School Circular', 'category' => 'circular', 'channel' => 'email', 'subject' => 'Circular', 'body' => ''],
        ];
        foreach ($templates as $t) {
            MessageTemplate::firstOrCreate(
                ['school_id' => $school->id, 'name' => $t['name']],
                array_merge($t, ['school_id' => $school->id])
            );
        }

        // Default notification rules — one per wired event.
        $rules = [
            ['name' => 'Student absent → notify parent', 'event' => 'student.absent', 'action' => 'parent'],
            ['name' => 'Fee due → remind parent', 'event' => 'fee.due', 'action' => 'parent'],
            ['name' => 'Fee overdue → escalate to parent', 'event' => 'fee.overdue', 'action' => 'parent', 'conditions' => ['min_days_overdue' => 1]],
            ['name' => 'Payment successful → receipt to parent', 'event' => 'payment.successful', 'action' => 'parent'],
            ['name' => 'Result published → notify parent', 'event' => 'result.published', 'action' => 'parent'],
            ['name' => 'Homework assigned → notify student', 'event' => 'homework.assigned', 'action' => 'student'],
            ['name' => 'Leave approved → notify employee', 'event' => 'leave.approved', 'action' => 'employee'],
            ['name' => 'Admission approved → notify parent', 'event' => 'admission.approved', 'action' => 'parent'],
        ];
        foreach ($rules as $r) {
            NotificationRule::firstOrCreate(
                ['school_id' => $school->id, 'event' => $r['event'], 'name' => $r['name']],
                array_merge($r, ['school_id' => $school->id, 'channels' => ['in_app', 'email'], 'is_active' => true])
            );
        }

        // Default automation rules — the brief's example rules.
        $automations = [
            ['name' => 'Low attendance → notify class teacher + parent', 'trigger' => 'attendance_below_threshold',
                'conditions' => ['threshold' => 75], 'actions' => ['notify_class_teacher', 'notify_parent']],
            ['name' => 'Monthly fee overdue → payment reminder', 'trigger' => 'fee_overdue',
                'conditions' => ['min_days_overdue' => 1], 'actions' => ['send_fee_reminder']],
            ['name' => 'Admission approved → create enrolment', 'trigger' => 'admission_approved',
                'conditions' => [], 'actions' => ['create_enrolment', 'notify_parent']],
            ['name' => 'Leave approved → update leave balance', 'trigger' => 'leave_approved',
                'conditions' => [], 'actions' => ['update_leave_balance']],
            ['name' => 'Student passes → eligible for promotion', 'trigger' => 'student_passed',
                'conditions' => ['min_percentage' => 33], 'actions' => ['mark_promotion_eligible']],
        ];
        foreach ($automations as $a) {
            AutomationRule::firstOrCreate(
                ['school_id' => $school->id, 'trigger' => $a['trigger'], 'name' => $a['name']],
                array_merge($a, ['school_id' => $school->id, 'is_active' => true])
            );
        }
    }
}
