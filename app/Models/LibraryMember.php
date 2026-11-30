<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LibraryMember extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id',
        'member_type',
        'student_id',
        'employee_id',
        'membership_no',
        'status',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsto(School::class, 'school_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsto(Student::class, 'student_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsto(Employee::class, 'employee_id');
    }

    public function issues(): HasMany
    {
        return $this->hasmany(BookIssue::class, 'library_member_id');
    }

}
