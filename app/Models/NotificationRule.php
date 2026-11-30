<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationRule extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public const EVENTS = [
        'student.absent', 'fee.due', 'fee.overdue', 'payment.successful',
        'result.published', 'homework.assigned', 'leave.approved', 'admission.approved',
    ];

    public const ACTIONS = ['parent', 'student', 'class_teacher', 'employee', 'user'];

    protected $fillable = [
        'school_id', 'name', 'event', 'action', 'channels', 'conditions',
        'title_template', 'body_template', 'is_active', 'created_by',
    ];

    protected function casts(): array
    {
        return ['channels' => 'array', 'conditions' => 'array', 'is_active' => 'boolean'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /** Do the rule's conditions hold for this event context?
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

    public function render(?string $text, array $context = []): string
    {
        $text ??= '';
        $replacements = [];
        foreach ($context as $key => $value) {
            if (is_scalar($value)) {
                $replacements['{'.$key.'}'] = (string) $value;
            }
        }

        return strtr($text, $replacements);
    }
}
