<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id',
        'inventory_item_id',
        'asset_tag',
        'name',
        'category',
        'purchase_date',
        'cost_paise',
        'status',
        'location',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'cost_paise' => 'integer',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsto(School::class, 'school_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasmany(AssetAllocation::class, 'asset_id');
    }

    public function maintenance(): HasMany
    {
        return $this->hasMany(AssetMaintenance::class, 'asset_id');
    }

}
