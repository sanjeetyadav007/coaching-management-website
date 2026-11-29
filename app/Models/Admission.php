<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Admission extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    public $incrementing = false;

    protected $keyType = 'string';

    public const STATUSES = ['enquiry', 'applied', 'documents_pending', 'verified', 'assessment', 'approved', 'rejected', 'waitlisted', 'enrolled'];

    protected $fillable = [
        'school_id', 'campus_id', 'academic_session_id', 'application_no',
        'first_name', 'last_name', 'gender', 'date_of_birth', 'class_id',
        'phone', 'email', 'father_name', 'father_phone', 'mother_name', 'mother_phone',
        'previous_school', 'status', 'assessment_score', 'assessment_remarks',
        'admission_fee', 'notes', 'enrolled_student_id', 'created_by_id',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'assessment_score' => 'decimal:2',
            'admission_fee' => 'decimal:2',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function enrolledStudent(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'enrolled_student_id');
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(AdmissionFollowUp::class)->latest();
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function fullName(): string
    {
        return trim(($this->first_name ?? '').' '.($this->last_name ?? ''));
    }
}
