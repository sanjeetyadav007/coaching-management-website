<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamResult extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'exam_id',
        'student_id',
        'total_marks',
        'max_marks',
        'percentage',
        'grade',
        'gpa',
        'rank',
        'status',
        'attendance_percentage',
        'teacher_remarks',
        'principal_remarks',
        'published',
    ];

    protected function casts(): array
    {
        return [
            'total_marks' => 'decimal:2',
            'max_marks' => 'decimal:2',
            'percentage' => 'decimal:2',
            'gpa' => 'decimal:2',
            'rank' => 'integer',
            'attendance_percentage' => 'decimal:2',
            'published' => 'boolean',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsto(Exam::class, 'exam_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsto(Student::class, 'student_id');
    }

}
