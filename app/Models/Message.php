<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public const TYPES = ['announcement', 'circular', 'notice', 'message'];

    public const AUDIENCES = ['all', 'class', 'section', 'user', 'parents_of_class', 'teachers'];

    public const CHANNELS = ['in_app', 'email', 'sms', 'whatsapp', 'push'];

    public const STATUSES = ['draft', 'scheduled', 'queued', 'sent', 'failed'];

    protected $fillable = [
        'school_id', 'sender_user_id', 'message_template_id', 'type', 'audience_type',
        'class_id', 'section_id', 'recipient_user_id', 'subject', 'body', 'channels',
        'status', 'scheduled_at', 'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'channels' => 'array',
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(MessageTemplate::class, 'message_template_id');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(MessageRecipient::class);
    }

    /** Resolve the users this message is addressed to (school-scoped). */
    public function resolveRecipients(): array
    {
        $schoolId = $this->school_id;

        return match ($this->audience_type) {
            'user' => $this->recipient_user_id
                ? User::where('id', $this->recipient_user_id)->where('school_id', $schoolId)->pluck('id')->all()
                : [],
            'class' => $this->class_id
                ? User::where('school_id', $schoolId)
                    ->where(function ($q) {
                        $q->whereIn('id', Student::where('class_id', $this->class_id)->whereNotNull('user_id')->pluck('user_id'))
                            ->orWhereIn('id', ParentGuardian::whereIn('id', function ($sq) {
                                $sq->select('parent_guardian_id')->from('student_parent')
                                    ->whereIn('student_id', Student::where('class_id', $this->class_id)->pluck('id'));
                            })->whereNotNull('user_id')->pluck('user_id'));
                    })->pluck('id')->all()
                : [],
            'section' => $this->section_id
                ? User::where('school_id', $schoolId)
                    ->where(function ($q) {
                        $q->whereIn('id', Student::where('section_id', $this->section_id)->whereNotNull('user_id')->pluck('user_id'))
                            ->orWhereIn('id', ParentGuardian::whereIn('id', function ($sq) {
                                $sq->select('parent_guardian_id')->from('student_parent')
                                    ->whereIn('student_id', Student::where('section_id', $this->section_id)->pluck('id'));
                            })->whereNotNull('user_id')->pluck('user_id'));
                    })->pluck('id')->all()
                : [],
            'parents_of_class' => $this->class_id
                ? ParentGuardian::where('school_id', $schoolId)->whereNotNull('user_id')
                    ->whereIn('id', function ($q) {
                        $q->select('parent_guardian_id')->from('student_parent')
                            ->whereIn('student_id', Student::where('class_id', $this->class_id)->pluck('id'));
                    })->pluck('user_id')->all()
                : [],
            'teachers' => Employee::where('school_id', $schoolId)
                ->where('employment_type', 'teaching')->where('status', 'active')
                ->whereNotNull('user_id')->pluck('user_id')->all(),
            default => User::where('school_id', $schoolId)->where('status', 'active')->pluck('id')->all(),
        };
    }
}
