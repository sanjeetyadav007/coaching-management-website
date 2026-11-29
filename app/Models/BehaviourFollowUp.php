<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BehaviourFollowUp extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'behaviour_record_id',
        'created_by',
        'follow_up_date',
        'note',
        'status'
    ];

    protected function casts(): array
    {
        return [
            'follow_up_date' => 'date',
        ];
    }


}
