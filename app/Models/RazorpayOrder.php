<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RazorpayOrder extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id', 'student_id', 'razorpay_order_id', 'amount_paise', 'currency',
        'status', 'fee_demand_ids', 'receipt_no', 'razorpay_payment_id',
        'razorpay_signature', 'fee_payment_id', 'error_message',
    ];

    protected function casts(): array
    {
        return ['amount_paise' => 'integer', 'fee_demand_ids' => 'array'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function feePayment(): BelongsTo
    {
        return $this->belongsTo(FeePayment::class);
    }
}
