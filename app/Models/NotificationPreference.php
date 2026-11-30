<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public const CHANNELS = ['in_app', 'email', 'sms', 'whatsapp', 'push'];

    protected $fillable = ['user_id', 'in_app', 'email', 'sms', 'whatsapp', 'push', 'events'];

    protected function casts(): array
    {
        return [
            'in_app' => 'boolean', 'email' => 'boolean', 'sms' => 'boolean',
            'whatsapp' => 'boolean', 'push' => 'boolean', 'events' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function channelEnabled(string $channel): bool
    {
        return (bool) ($this->getAttribute($channel) ?? false);
    }

    public function eventEnabled(string $event): bool
    {
        $events = $this->events;
        if (! is_array($events)) {
            return true;
        }

        return $events[$event] ?? true;
    }
}
