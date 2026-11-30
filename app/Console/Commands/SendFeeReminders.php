<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Services\AutomationService;
use App\Services\NotificationRuleEngine;
use Illuminate\Console\Command;

/**
 * Fee reminders: for every school, fire the fee.due / fee.overdue
 * notification rules and the fee_overdue automation rules. Safe to run
 * daily — rules dedupe by their own conditions; notifications are logged.
 */
class SendFeeReminders extends Command
{
    protected $signature = 'fees:send-reminders {--min-days=1 : Minimum days overdue before the escalation reminder fires}';

    protected $description = 'Send fee due and overdue reminders via the notification rules and automation engine.';

    public function handle(): int
    {
        $minDays = (int) $this->option('min-days');
        $notified = 0;

        foreach (School::all() as $school) {
            $demands = \App\Models\FeeDemand::where('school_id', $school->id)
                ->whereIn('status', ['unpaid', 'partial'])
                ->whereNotNull('due_date')->with('student')->get();

            foreach ($demands as $demand) {
                $student = $demand->student;
                if (! $student) {
                    continue;
                }
                // Carbon 3 diffInDays is signed: today()->diffInDays(past)
                // returns a NEGATIVE number, so measure from the due date
                // forward to today to get a positive overdue count.
                $daysOverdue = $demand->due_date->isPast() ? (int) $demand->due_date->diffInDays(today()) : 0;
                $event = $daysOverdue > 0 ? 'fee.overdue' : 'fee.due';
                if ($event === 'fee.overdue' && $daysOverdue < $minDays) {
                    continue;
                }
                NotificationRuleEngine::handle($event, [
                    'school' => $school, 'student' => $student,
                    'student_name' => $student->fullName(),
                    'amount' => \App\Support\Money::format((int) $demand->outstandingPaise()),
                    'due_date' => $demand->due_date?->format('d-m-Y'),
                    'days_overdue' => $daysOverdue,
                ]);
                $notified++;
            }

            AutomationService::scanFeeOverdue($school, $minDays);
        }

        $this->info("Processed fee reminders for {$notified} demand(s).");

        return self::SUCCESS;
    }
}
