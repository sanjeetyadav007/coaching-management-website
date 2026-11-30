<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockIssue extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'inventory_item_id',
        'issued_to_type',
        'issued_to_id',
        'issued_to_name',
        'quantity',
        'issue_date',
        'return_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'issue_date' => 'date',
            'return_date' => 'date',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsto(InventoryItem::class, 'inventory_item_id');
    }

}
