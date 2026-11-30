<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationRun extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public const STATUSES = ['success', 'failed', 'partial'];

    protected $fillable = [
        'automation_rule_id', 'trigger_event', 'status', 'summary', 'error',
        'attempts', 'next_retry_at', 'executed_at', 'context',
    ];

    protected function casts(): array
    {
        return ['context' => 'array', 'next_retry_at' => 'datetime', 'executed_at' => 'datetime'];
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(AutomationRule::class, 'automation_rule_id');
    }
}
