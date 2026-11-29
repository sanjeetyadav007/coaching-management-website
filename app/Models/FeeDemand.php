<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeeDemand extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id',
        'student_id',
        'academic_session_id',
        'fee_head',
        'fee_head_id',
        'fee_structure_id',
        'installment_no',
        'billing_month',
        'billing_period',
        'amount',
        'amount_paise',
        'concession_paise',
        'late_fee_paise',
        'due_date',
        'status',
        'waived_at',
        'cancelled_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'billing_month' => 'date',
            'amount' => 'decimal:2',
            'amount_paise' => 'integer',
            'concession_paise' => 'integer',
            'late_fee_paise' => 'integer',
            'due_date' => 'date',
            'waived_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (FeeDemand $demand) {
            // Keep the legacy decimal `amount` in sync with integer paise.
            if ($demand->isDirty('amount_paise')) {
                $demand->amount = Money::fromPaise((int) $demand->amount_paise);
            } elseif ($demand->isDirty('amount')) {
                $demand->amount_paise = Money::toPaise($demand->amount);
            }
            // Derive the billing period (YYYY-MM) used by the uniqueness key.
            if (empty($demand->billing_period) && $demand->billing_month) {
                $demand->billing_period = $demand->billing_month->format('Y-m');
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

    public function feeHead(): BelongsTo
    {
        return $this->belongsTo(FeeHead::class);
    }

    public function feeStructure(): BelongsTo
    {
        return $this->belongsTo(FeeStructure::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FeePayment::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(FeePaymentAllocation::class);
    }

    /** Gross amount due including late fee, after concessions. */
    public function netAmountPaise(): int
    {
        return max(0, (int) $this->amount_paise - (int) $this->concession_paise + (int) $this->late_fee_paise);
    }

    /** Paise allocated to this demand via allocations or the legacy direct link. Only VERIFIED payments count — a cancelled, refunded or still-pending (cheque) payment does not reduce what is owed. */
    public function allocatedPaise(): int
    {
        $viaAllocations = (int) $this->allocations()
            ->whereHas('payment', fn ($q) => $q->where('status', 'verified'))
            ->sum('amount_paise');
        $legacy = (int) $this->payments()
            ->where('status', 'verified')
            ->whereNull('cancelled_at')
            ->whereDoesntHave('allocations')
            ->sum('amount_paise');

        return $viaAllocations + $legacy;
    }

    public function outstandingPaise(): int
    {
        if (in_array($this->status, ['waived', 'cancelled'], true)) {
            return 0;
        }

        return max(0, $this->netAmountPaise() - $this->allocatedPaise());
    }

    public function refreshStatus(): void
    {
        if (in_array($this->status, ['waived', 'cancelled'], true)) {
            return;
        }
        $outstanding = $this->outstandingPaise();
        $paid = $this->allocatedPaise();
        $this->status = $outstanding === 0 && $paid > 0 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid');
        $this->save();
    }
}
