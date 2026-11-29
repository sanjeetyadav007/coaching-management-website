<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id',
        'campus_id',
        'academic_session_id',
        'admission_id',
        'admission_no',
        'student_id',
        'photo_path',
        'first_name',
        'last_name',
        'gender',
        'blood_group',
        'date_of_birth',
        'phone',
        'email',
        'address',
        'city',
        'state',
        'pincode',
        'house',
        'previous_school',
        'previous_class',
        'medical_info',
        'emergency_contact_name',
        'emergency_contact_phone',
        'user_id',
        'class_id',
        'section_id',
        'status',
        'admission_date',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'admission_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function fullName(): string
    {
        return trim(($this->first_name ?? '').' '.($this->last_name ?? ''));
    }

    public function parents(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(ParentGuardian::class, 'student_parent')
            ->withPivot(['relationship', 'is_primary', 'is_emergency_contact'])
            ->withTimestamps();
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    /**
     * Scope a student query to what the user may see. Parents see only
     * linked children; teachers see only students in classes/sections they
     * are assigned to; everyone else with students.view sees the school.
     */
    public function scopeVisibleTo($query, User $user)
    {
        if ($user->hasRoleName('Student')) {
            return $query->where('user_id', $user->id);
        }
        if ($user->hasRoleName('Parent/Guardian')) {
            return $query->whereIn('id', $user->linkedStudentIds() ?: ['__none__']);
        }
        if ($user->hasRoleName('Teacher') || $user->hasRoleName('Class Teacher')) {
            $employeeIds = Employee::where('user_id', $user->id)->pluck('id');
            $classIds = TeacherAssignment::whereIn('employee_id', $employeeIds)->pluck('class_id');
            $sectionIds = Section::whereIn('class_teacher_employee_id', $employeeIds)->pluck('id');
            return $query->where(function ($q) use ($classIds, $sectionIds) {
                $q->whereIn('class_id', $classIds)->orWhereIn('section_id', $sectionIds);
            });
        }
        return $query;
    }

    public function feeDemands(): HasMany
    {
        return $this->hasMany(FeeDemand::class);
    }

    public function attendanceRecords(): MorphMany
    {
        return $this->morphMany(AttendanceRecord::class, 'attendable');
    }

    public function academicHistory(): HasMany
    {
        return $this->hasMany(StudentAcademicHistory::class);
    }

    public function homeworkSubmissions(): HasMany
    {
        return $this->hasMany(HomeworkSubmission::class);
    }

    public function behaviourRecords(): HasMany
    {
        return $this->hasMany(BehaviourRecord::class);
    }
}
