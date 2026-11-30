<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HostelMaintenanceRequest extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'hostel_id',
        'hostel_room_id',
        'requested_by_student_id',
        'requested_by_employee_id',
        'title',
        'description',
        'status',
        'priority',
    ];

    public function hostel(): BelongsTo
    {
        return $this->belongsto(Hostel::class, 'hostel_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsto(HostelRoom::class, 'hostel_room_id');
    }

}
