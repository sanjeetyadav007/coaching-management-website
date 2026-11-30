<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ResultCorrection extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'exam_id',
        'exam_result_id',
        'exam_mark_id',
        'student_id',
        'subject_id',
        'old_marks',
        'new_marks',
        'reason',
        'status',
        'requested_by',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'old_marks' => 'decimal:2',
            'new_marks' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsto(Exam::class, 'exam_id');
    }

    public function result(): BelongsTo
    {
        return $this->belongsto(ExamResult::class, 'exam_result_id');
    }

    public function mark(): BelongsTo
    {
        return $this->belongsto(ExamMark::class, 'exam_mark_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsto(Student::class, 'student_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsto(Subject::class, 'subject_id');
    }

}
