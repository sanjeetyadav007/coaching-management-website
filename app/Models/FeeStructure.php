<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeStructure extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public const PLANS = ['monthly', 'quarterly', 'half-yearly', 'annual', 'one-time', 'custom'];

    protected $fillable = [
        'school_id', 'academic_session_id', 'fee_head_id', 'class_id', 'section_id',
        'student_id', 'plan', 'amount_paise', 'due_day', 'installments',
        'first_due_date', 'late_fee_type', 'late_fee_amount_paise', 'late_fee_percent',
        'grace_days', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'amount_paise' => 'integer',
            'late_fee_amount_paise' => 'integer',
            'late_fee_percent' => 'decimal:2',
            'first_due_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function feeHead(): BelongsTo
    {
        return $this->belongsTo(FeeHead::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(FeeStructureInstallment::class)->orderBy('installment_no');
    }

    /** Specificity rank: student > section > class > whole-school. */
    public function specificity(): int
    {
        if ($this->student_id) {
            return 3;
        }
        if ($this->section_id) {
            return 2;
        }
        if ($this->class_id) {
            return 1;
        }

        return 0;
    }
}
