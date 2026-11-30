<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamMark extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'exam_id',
        'exam_subject_id',
        'student_id',
        'marks_obtained',
        'is_absent',
        'verified',
        'verified_by',
        'verified_at',
        'entered_by',
    ];

    protected function casts(): array
    {
        return [
            'marks_obtained' => 'decimal:2',
            'is_absent' => 'boolean',
            'verified' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsto(Exam::class, 'exam_id');
    }

    public function examSubject(): BelongsTo
    {
        return $this->belongsto(ExamSubject::class, 'exam_subject_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsto(Student::class, 'student_id');
    }

}
