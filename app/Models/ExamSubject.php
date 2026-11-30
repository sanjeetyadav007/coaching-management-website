<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSubject extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'exam_id',
        'subject_id',
        'max_marks',
        'passing_marks',
        'exam_date',
        'start_time',
        'end_time',
        'classroom_id',
        'invigilator_employee_id',
    ];

    protected function casts(): array
    {
        return [
            'exam_date' => 'date',
            'max_marks' => 'integer',
            'passing_marks' => 'integer',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsto(Exam::class, 'exam_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsto(Subject::class, 'subject_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsto(Classroom::class, 'classroom_id');
    }

    public function invigilator(): BelongsTo
    {
        return $this->belongsto(Employee::class, 'invigilator_employee_id');
    }

    public function marks(): HasMany
    {
        return $this->hasmany(ExamMark::class, 'exam_subject_id');
    }

}
