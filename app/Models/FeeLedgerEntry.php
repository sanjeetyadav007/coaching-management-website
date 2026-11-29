<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeLedgerEntry extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public const TYPES = ['demand', 'payment', 'concession', 'adjustment', 'refund', 'late_fee', 'advance'];

    protected $fillable = [
        'school_id', 'student_id', 'academic_session_id', 'entry_type',
        'reference_type', 'reference_id', 'amount_paise', 'balance_paise',
        'narration', 'created_by',
    ];

    protected function casts(): array
    {
        return ['amount_paise' => 'integer', 'balance_paise' => 'integer'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }
}
