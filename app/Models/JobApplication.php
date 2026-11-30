<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobApplication extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'job_posting_id',
        'applicant_name',
        'email',
        'phone',
        'resume_path',
        'status',
        'notes',
    ];

    public function posting(): BelongsTo
    {
        return $this->belongsto(JobPosting::class, 'job_posting_id');
    }

    public function interviews(): HasMany
    {
        return $this->hasmany(Interview::class, 'job_application_id');
    }

}
