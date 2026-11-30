<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportRoute extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id',
        'name',
        'code',
        'vehicle_id',
        'driver_id',
        'start_point',
        'end_point',
        'fee_paise',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'fee_paise' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsto(School::class, 'school_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsto(Vehicle::class, 'vehicle_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsto(Driver::class, 'driver_id');
    }

    public function stops(): HasMany
    {
        return $this->hasmany(RouteStop::class, 'transport_route_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasmany(TransportAllocation::class, 'transport_route_id');
    }

}
