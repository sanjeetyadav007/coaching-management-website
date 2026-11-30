<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HostelAllocation extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'student_id',
        'hostel_bed_id',
        'hostel_room_id',
        'academic_session_id',
        'allocated_date',
        'vacated_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'allocated_date' => 'date',
            'vacated_date' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsto(Student::class, 'student_id');
    }

    public function bed(): BelongsTo
    {
        return $this->belongsto(HostelBed::class, 'hostel_bed_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsto(HostelRoom::class, 'hostel_room_id');
    }

}
