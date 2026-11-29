<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BehaviourRecord extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id',
        'academic_session_id',
        'student_id',
        'reported_by',
        'type',
        'category',
        'incident_date',
        'description',
        'action_taken',
        'severity',
        'status',
        'parent_notified',
        'is_restricted',
        'restricted_note'
    ];

    protected function casts(): array
    {
        return [
            'incident_date' => 'date',
        ];
    }


    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }


    public function followUps(): HasMany
    {
        return $this->hasMany(BehaviourFollowUp::class);
    }

    public function counsellingRecords(): HasMany
    {
        return $this->hasMany(CounsellingRecord::class);
    }
}
