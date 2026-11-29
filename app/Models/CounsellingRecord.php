<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CounsellingRecord extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id',
        'behaviour_record_id',
        'student_id',
        'counsellor_id',
        'session_date',
        'notes',
        'outcome',
        'follow_up_date'
    ];

    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'follow_up_date' => 'date',
        ];
    }


}
