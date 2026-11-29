<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeePayment extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public const METHODS = ['cash', 'upi', 'bank_transfer', 'cheque', 'online_gateway', 'other'];

    protected $fillable = [
        'school_id',
        'student_id',
        'academic_session_id',
        'fee_demand_id',
        'amount',
        'amount_paise',
        'method',
        'status',
        'reference_no',
        'cheque_no',
        'cheque_date',
        'gateway_order_id',
        'gateway_payment_id',
        'idempotency_key',
        'paid_at',
        'receipt_no',
        'verified_by',
        'verified_at',
        'cancelled_at',
        'cancelled_by',
        'remarks',
        'is_advance',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'amount_paise' => 'integer',
            'paid_at' => 'datetime',
            'cheque_date' => 'date',
            'verified_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'is_advance' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (FeePayment $payment) {
            if ($payment->isDirty('amount_paise')) {
                $payment->amount = Money::fromPaise((int) $payment->amount_paise);
            } elseif ($payment->isDirty('amount')) {
                $payment->amount_paise = Money::toPaise($payment->amount);
            }
        });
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

    public function feeDemand(): BelongsTo
    {
        return $this->belongsTo(FeeDemand::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(FeePaymentAllocation::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(FeeRefund::class);
    }

    public function isVoided(): bool
    {
        return in_array($this->status, ['cancelled', 'refunded'], true);
    }
}
