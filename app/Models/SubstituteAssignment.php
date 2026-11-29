<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubstituteAssignment extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id',
        'timetable_entry_id',
        'absent_teacher_id',
        'substitute_teacher_id',
        'date',
        'reason',
        'status',
        'assigned_by'
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }



    public function entry(): BelongsTo
    {
        return $this->belongsTo(TimetableEntry::class, 'timetable_entry_id');
    }

    public function absentTeacher(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'absent_teacher_id');
    }

    public function substituteTeacher(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'substitute_teacher_id');
    }
}
