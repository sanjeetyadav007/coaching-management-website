<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportAllocation extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'student_id',
        'transport_route_id',
        'route_stop_id',
        'vehicle_id',
        'academic_session_id',
        'status',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsto(Student::class, 'student_id');
    }

    public function route(): BelongsTo
    {
        return $this->belongsto(TransportRoute::class, 'transport_route_id');
    }

    public function stop(): BelongsTo
    {
        return $this->belongsto(RouteStop::class, 'route_stop_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsto(Vehicle::class, 'vehicle_id');
    }

}
