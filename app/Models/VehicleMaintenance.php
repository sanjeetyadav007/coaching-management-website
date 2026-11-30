<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VehicleMaintenance extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $table = 'vehicle_maintenance';

    protected $fillable = [
        'vehicle_id',
        'type',
        'description',
        'cost_paise',
        'service_date',
        'next_service_date',
        'vendor',
    ];

    protected function casts(): array
    {
        return [
            'cost_paise' => 'integer',
            'service_date' => 'date',
            'next_service_date' => 'date',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsto(Vehicle::class, 'vehicle_id');
    }

}
