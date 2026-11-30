<?php

namespace App\Console\Commands;

use App\Jobs\SendMessageJob;
use App\Models\Message;
use Illuminate\Console\Command;

/** Dispatch messages whose scheduled time has arrived. Run via scheduler/cron. */
class DispatchScheduledMessages extends Command
{
    protected $signature = 'messages:dispatch-scheduled';

    protected $description = 'Send scheduled messages whose scheduled time has arrived.';

    public function handle(): int
    {
        $due = Message::where('status', 'scheduled')
            ->whereNotNull('scheduled_at')->where('scheduled_at', '<=', now())->get();

        foreach ($due as $message) {
            SendMessageJob::dispatch($message);
            $this->info("Queued scheduled message {$message->id} ({$message->subject}).");
        }

        $this->info("Dispatched {$due->count()} scheduled message(s).");

        return self::SUCCESS;
    }
}
