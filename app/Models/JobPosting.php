<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobPosting extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id',
        'title',
        'department_id',
        'designation_id',
        'description',
        'vacancies',
        'status',
        'closing_date',
    ];

    protected function casts(): array
    {
        return [
            'closing_date' => 'date',
            'vacancies' => 'integer',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsto(School::class, 'school_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsto(Department::class, 'department_id');
    }

    public function designation(): BelongsTo
    {
        return $this->belongsto(Designation::class, 'designation_id');
    }

    public function applications(): HasMany
    {
        return $this->hasmany(JobApplication::class, 'job_posting_id');
    }

}
