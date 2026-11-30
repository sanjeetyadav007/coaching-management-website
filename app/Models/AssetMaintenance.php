<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetMaintenance extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $table = 'asset_maintenance';

    protected $fillable = [
        'asset_id',
        'type',
        'description',
        'cost_paise',
        'maintenance_date',
        'next_date',
    ];

    protected function casts(): array
    {
        return [
            'cost_paise' => 'integer',
            'maintenance_date' => 'date',
            'next_date' => 'date',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsto(Asset::class, 'asset_id');
    }

}
