<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RouteStop extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'transport_route_id',
        'name',
        'sort_order',
        'distance_km',
        'pickup_time',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'distance_km' => 'decimal:2',
        ];
    }

    public function route(): BelongsTo
    {
        return $this->belongsto(TransportRoute::class, 'transport_route_id');
    }

}
