<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id',
        'registration_no',
        'name',
        'type',
        'make_model',
        'capacity',
        'fuel_type',
        'status',
        'insurance_expiry',
        'fitness_expiry',
        'gps_device_id',
        'gps_status',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'insurance_expiry' => 'date',
            'fitness_expiry' => 'date',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsto(School::class, 'school_id');
    }

    public function routes(): HasMany
    {
        return $this->hasmany(TransportRoute::class, 'vehicle_id');
    }

    public function maintenance(): HasMany
    {
        return $this->hasmany(VehicleMaintenance::class, 'vehicle_id');
    }

    public function fuelRecords(): HasMany
    {
        return $this->hasmany(FuelRecord::class, 'vehicle_id');
    }

    public function insuranceRecords(): HasMany
    {
        return $this->hasmany(InsuranceRecord::class, 'vehicle_id');
    }

}
