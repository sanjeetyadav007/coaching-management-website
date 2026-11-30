<?php

namespace App\Jobs;

use App\Models\Message;
use App\Models\MessageRecipient;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Deliver one message to all resolved recipients, recording per-recipient status. */
class SendMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public Message $message) {}

    public function handle(): void
    {
        $message = $this->message->fresh();
        if (! $message || $message->status === 'sent') {
            return;
        }

        $message->update(['status' => 'queued']);
        $channels = $message->channels ?: ['in_app'];
        $userIds = $message->resolveRecipients();
        $failed = false;

        DB::transaction(function () use ($message, $channels, $userIds, &$failed) {
            foreach ($userIds as $userId) {
                $user = \App\Models\User::find($userId);
                if (! $user) {
                    continue;
                }
                foreach ($channels as $channel) {
                    $recipient = MessageRecipient::firstOrCreate(
                        ['message_id' => $message->id, 'user_id' => $userId, 'channel' => $channel],
                        ['status' => 'queued']
                    );
                    $outcomes = NotificationService::notify(
                        $user, 'message.'.$message->type, $message->subject, $message->body,
                        ['message_id' => $message->id], [$channel], $message->school_id,
                        Message::class, $message->id, $message->id
                    );
                    $outcome = $outcomes[$channel] ?? 'failed';
                    if ($outcome === 'failed') {
                        $failed = true;
                        $error = \App\Models\DeliveryLog::where('message_id', $message->id)
                            ->where('user_id', $userId)->where('channel', $channel)
                            ->latest()->first()?->error;
                        $recipient->update(['status' => 'failed', 'error' => $error]);
                    } else {
                        $recipient->update([
                            'status' => $outcome === 'delivered' ? 'delivered' : 'sent',
                            'sent_at' => now(),
                            'delivered_at' => $outcome === 'delivered' ? now() : null,
                        ]);
                    }
                }
            }
        });

        $message->update([
            'status' => $failed && $message->recipients()->where('status', 'sent')->doesntExist()
                && $message->recipients()->where('status', 'delivered')->doesntExist() ? 'failed' : 'sent',
            'sent_at' => now(),
        ]);
        Log::info('Message delivered', ['message' => $message->id, 'recipients' => count($userIds)]);
    }
}
