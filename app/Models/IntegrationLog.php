<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Error/info log for third-party integrations (Razorpay, SMS, WhatsApp,
 * GPS, ...). Surfaced on the Integrations hub so a failed provider call
 * is visible to an admin instead of silent. Write-only from the app's
 * point of view: no update/delete routes exist and the model blocks
 * update/delete attempts (like AuditLog).
 */
class IntegrationLog extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id',
        'integration',
        'level',
        'message',
        'context',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Integration logs are evidence, like audit logs: they may be
        // created and read, never rewritten or deleted through the app.
        static::updating(function () {
            return false;
        });
        static::deleting(function () {
            return false;
        });
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
