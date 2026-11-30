<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id',
        'inventory_category_id',
        'name',
        'sku',
        'unit',
        'stock_qty',
        'reorder_level',
        'unit_price_paise',
        'location',
    ];

    protected function casts(): array
    {
        return [
            'stock_qty' => 'decimal:2',
            'reorder_level' => 'decimal:2',
            'unit_price_paise' => 'integer',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsto(School::class, 'school_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsto(InventoryCategory::class, 'inventory_category_id');
    }

}
