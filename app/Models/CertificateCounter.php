<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CertificateCounter extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id',
        'type',
        'prefix',
        'next_no',
    ];

    protected function casts(): array
    {
        return [
            'next_no' => 'integer',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsto(School::class, 'school_id');
    }

}
