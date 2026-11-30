<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AutomationRule extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public const TRIGGERS = [
        'attendance_below_threshold', 'fee_overdue', 'admission_approved',
        'leave_approved', 'student_passed',
    ];

    public const ACTIONS = [
        'notify_class_teacher', 'notify_parent', 'send_fee_reminder',
        'create_enrolment', 'update_leave_balance', 'mark_promotion_eligible',
    ];

    protected $fillable = ['school_id', 'name', 'trigger', 'conditions', 'actions', 'is_active', 'created_by'];

    protected function casts(): array
    {
        return ['conditions' => 'array', 'actions' => 'array', 'is_active' => 'boolean'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function runs(): HasMany
    {
        return $this->hasMany(AutomationRun::class);
    }

    /** Conditions use the same min_/max_/equals semantics as notification rules.
     *  A `min_X` / `max_X` condition compares the X metric in the context
     *  (e.g. `min_percentage` reads `$context['percentage']`). */
    public function conditionsMet(array $context): bool
    {
        foreach ($this->conditions ?? [] as $key => $expected) {
            $metric = preg_replace('/^(min|max)_/', '', $key);
            $actual = $context[$metric] ?? $context[$key] ?? null;
            if (str_starts_with($key, 'min_')) {
                if ($actual === null || (float) $actual < (float) $expected) {
                    return false;
                }
            } elseif (str_starts_with($key, 'max_')) {
                if ($actual !== null && (float) $actual > (float) $expected) {
                    return false;
                }
            } elseif ($actual != $expected) {
                return false;
            }
        }

        return true;
    }
}
