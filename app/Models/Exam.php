<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id',
        'academic_session_id',
        'exam_category_id',
        'name',
        'class_id',
        'section_id',
        'start_date',
        'end_date',
        'status',
        'published_at',
        'published_by',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'published_at' => 'datetime',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsto(School::class, 'school_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsto(AcademicSession::class, 'academic_session_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsto(ExamCategory::class, 'exam_category_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsto(SchoolClass::class, 'class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsto(Section::class, 'section_id');
    }

    public function subjects(): HasMany
    {
        return $this->hasmany(ExamSubject::class, 'exam_id');
    }

    public function marks(): HasMany
    {
        return $this->hasmany(ExamMark::class, 'exam_id');
    }

    public function results(): HasMany
    {
        return $this->hasmany(ExamResult::class, 'exam_id');
    }

}
