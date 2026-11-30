<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HostelRoom extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'hostel_id',
        'floor',
        'room_no',
        'capacity',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'floor' => 'integer',
            'capacity' => 'integer',
        ];
    }

    public function hostel(): BelongsTo
    {
        return $this->belongsto(Hostel::class, 'hostel_id');
    }

    public function beds(): HasMany
    {
        return $this->hasmany(HostelBed::class, 'hostel_room_id');
    }

}
