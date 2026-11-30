<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalaryComponent extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'salary_structure_id',
        'kind',
        'name',
        'calculation_type',
        'amount_paise',
        'percent',
    ];

    protected function casts(): array
    {
        return [
            'amount_paise' => 'integer',
            'percent' => 'decimal:2',
        ];
    }

    public function structure(): BelongsTo
    {
        return $this->belongsto(SalaryStructure::class, 'salary_structure_id');
    }

}
