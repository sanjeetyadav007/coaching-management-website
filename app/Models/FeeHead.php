<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeHead extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public const CATEGORIES = [
        'admission', 'tuition', 'monthly', 'annual', 'development', 'computer',
        'examination', 'library', 'activity', 'transport', 'hostel', 'laboratory',
        'miscellaneous',
    ];

    protected $fillable = ['school_id', 'name', 'code', 'category', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function structures(): HasMany
    {
        return $this->hasMany(FeeStructure::class);
    }
}
