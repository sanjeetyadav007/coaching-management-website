<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Phase 6: scheduled message dispatch + fee reminders. (Phase 7 fix:
// these commands existed since Phase 6 but were never scheduled —
// nothing ever ran them. They are wired here now.)
Schedule::command('messages:dispatch-scheduled')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('fees:send-reminders')->dailyAt('07:00')->withoutOverlapping();

// Phase 7: database backup (02:00) + verification of the newest backup
// (02:30). Retention is BACKUP_RETENTION_DAYS (default 30) — see
// docs/BACKUP_RECOVERY.md. On Render the scheduler needs a cron entry
// (`php artisan schedule:run` every minute); see docs/DEPLOYMENT.md.
Schedule::command('backup:database')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('backup:verify --latest')->dailyAt('02:30')->withoutOverlapping();
