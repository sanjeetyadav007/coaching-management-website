<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollItem extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'payroll_run_id',
        'employee_id',
        'salary_structure_id',
        'basic_paise',
        'allowances_paise',
        'deductions_paise',
        'bonus_paise',
        'overtime_paise',
        'leave_deduction_paise',
        'tax_paise',
        'gross_paise',
        'net_paise',
        'breakdown',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'basic_paise' => 'integer',
            'allowances_paise' => 'integer',
            'deductions_paise' => 'integer',
            'bonus_paise' => 'integer',
            'overtime_paise' => 'integer',
            'leave_deduction_paise' => 'integer',
            'tax_paise' => 'integer',
            'gross_paise' => 'integer',
            'net_paise' => 'integer',
            'breakdown' => 'array',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsto(PayrollRun::class, 'payroll_run_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsto(Employee::class, 'employee_id');
    }

    public function structure(): BelongsTo
    {
        return $this->belongsto(SalaryStructure::class, 'salary_structure_id');
    }

}
