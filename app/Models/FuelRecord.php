<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FuelRecord extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'vehicle_id',
        'fuel_date',
        'litres',
        'cost_paise',
        'odometer_km',
    ];

    protected function casts(): array
    {
        return [
            'fuel_date' => 'date',
            'litres' => 'decimal:2',
            'cost_paise' => 'integer',
            'odometer_km' => 'integer',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsto(Vehicle::class, 'vehicle_id');
    }

}
