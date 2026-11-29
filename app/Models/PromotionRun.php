<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromotionRun extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id',
        'from_session_id',
        'to_session_id',
        'students_promoted',
        'students_retained',
        'students_skipped',
        'class_mapping',
        'run_by',
        'status'
    ];

    protected function casts(): array
    {
        return [
            'class_mapping' => 'array',
        ];
    }



    public function fromSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'from_session_id');
    }

    public function toSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'to_session_id');
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
