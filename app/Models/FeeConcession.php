<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeConcession extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public const TYPES = ['percentage', 'fixed', 'sibling', 'staff', 'scholarship', 'assistance'];

    protected $fillable = [
        'school_id', 'student_id', 'academic_session_id', 'fee_head_id', 'type',
        'percent', 'amount_paise', 'status', 'reason', 'requested_by', 'approved_by',
        'approved_at', 'valid_from', 'valid_to',
    ];

    protected function casts(): array
    {
        return [
            'percent' => 'decimal:2',
            'amount_paise' => 'integer',
            'approved_at' => 'datetime',
            'valid_from' => 'date',
            'valid_to' => 'date',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function feeHead(): BelongsTo
    {
        return $this->belongsTo(FeeHead::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Discount in paise for a given demand amount (capped at the amount). */
    public function discountFor(int $amountPaise): int
    {
        if ($this->type === 'percentage' || $this->percent !== null) {
            $discount = \App\Support\Money::percentOf($amountPaise, (float) $this->percent);
        } else {
            $discount = (int) $this->amount_paise;
        }

        return max(0, min($discount, $amountPaise));
    }
}
