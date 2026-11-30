<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Designation extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id',
        'department_id',
        'title',
        'code',
        'description',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsto(School::class, 'school_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsto(Department::class, 'department_id');
    }

}
