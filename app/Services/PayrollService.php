<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\SalaryStructure;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Payroll: all money in integer paise. Every payslip carries its full
 * breakdown (each allowance/deduction component + statutory lines), so the
 * net is traceable, never a black-box total.
 *
 * Statutory rates are NOT hardcoded: they come from SystemSettings
 * (payroll_pf_rate, payroll_esi_rate, payroll_esi_threshold_paise,
 * payroll_professional_tax_paise, payroll_tds_slabs JSON, payroll_standard_deduction_paise)
 * with config defaults in config/schoolos.php `payroll`.
 */
class PayrollService
{
    public static function setting(string $schoolId, string $key, mixed $default): mixed
    {
        $v = SystemSetting::where('school_id', $schoolId)->where('key', $key)->value('value');

        return $v !== null ? $v : $default;
    }

    /**
     * Compute one employee's pay for a month.
     * $inputs: bonus_paise, overtime_hours, overtime_rate_paise, unpaid_leave_days.
     *
     * @return array{...} all paise fields + breakdown lines
     */
    public static function computeItem(SalaryStructure $structure, Employee $employee, string $month, array $inputs = []): array
    {
        $schoolId = $structure->school_id;
        $basic = (int) $structure->basic_paise;
        $breakdown = [];
        $allowances = 0;
        $deductions = 0;
        foreach ($structure->components()->get() as $component) {
            $amount = $component->calculation_type === 'percentage_of_basic'
                ? (int) round($basic * (float) $component->percent / 100)
                : (int) $component->amount_paise;
            $label = $component->name.($component->calculation_type === 'percentage_of_basic' ? " ({$component->percent}% of basic)" : '');
            if ($component->kind === 'allowance') {
                $allowances += $amount;
            } else {
                $deductions += $amount;
            }
            $breakdown[] = ['label' => $label, 'kind' => $component->kind, 'amount_paise' => $amount];
        }
        $bonus = (int) ($inputs['bonus_paise'] ?? 0);
        $overtime = (int) round(((float) ($inputs['overtime_hours'] ?? 0)) * (int) ($inputs['overtime_rate_paise'] ?? 0));
        $daysInMonth = (int) now()->parse($month.'-01')->daysInMonth;
        $grossBeforeLeave = $basic + $allowances + $bonus + $overtime;
        $leaveDeduction = (int) round($grossBeforeLeave / $daysInMonth * (float) ($inputs['unpaid_leave_days'] ?? 0));
        $gross = $grossBeforeLeave - $leaveDeduction;

        // Statutory lines (rates from settings, never hardcoded).
        $pfRate = (float) self::setting($schoolId, 'payroll_pf_rate', config('schoolos.payroll.pf_rate', 12));
        $pf = (int) round($basic * $pfRate / 100);
        $breakdown[] = ['label' => "Provident Fund ({$pfRate}% of basic)", 'kind' => 'deduction', 'amount_paise' => $pf];
        $esiRate = (float) self::setting($schoolId, 'payroll_esi_rate', config('schoolos.payroll.esi_rate', 0.75));
        $esiThreshold = (int) self::setting($schoolId, 'payroll_esi_threshold_paise', config('schoolos.payroll.esi_threshold_paise', 2100000));
        $esi = $gross <= $esiThreshold ? (int) round($gross * $esiRate / 100) : 0;
        $breakdown[] = ['label' => "ESI ({$esiRate}% of gross".($esi === 0 ? ', not applicable above threshold' : '').')', 'kind' => 'deduction', 'amount_paise' => $esi];
        $pt = (int) self::setting($schoolId, 'payroll_professional_tax_paise', config('schoolos.payroll.professional_tax_paise', 20000));
        $breakdown[] = ['label' => 'Professional Tax', 'kind' => 'deduction', 'amount_paise' => $pt];
        $tax = self::monthlyTds($schoolId, $gross);
        $breakdown[] = ['label' => 'TDS (income tax, monthly)', 'kind' => 'deduction', 'amount_paise' => $tax];

        $totalDeductions = $deductions + $pf + $esi + $pt + $tax;
        $net = $gross - $totalDeductions;

        return [
            'basic_paise' => $basic, 'allowances_paise' => $allowances, 'deductions_paise' => $totalDeductions,
            'bonus_paise' => $bonus, 'overtime_paise' => $overtime, 'leave_deduction_paise' => $leaveDeduction,
            'tax_paise' => $tax, 'gross_paise' => $gross, 'net_paise' => $net, 'breakdown' => $breakdown,
        ];
    }

    /** Monthly TDS from annual slabs on projected annual income (gross x 12 less standard deduction). */
    public static function monthlyTds(string $schoolId, int $monthlyGrossPaise): int
    {
        $slabsJson = self::setting($schoolId, 'payroll_tds_slabs', null);
        $slabs = $slabsJson ? json_decode($slabsJson, true) : config('schoolos.payroll.tds_slabs', []);
        if (! is_array($slabs) || $slabs === []) {
            return 0;
        }
        $stdDeduction = (int) self::setting($schoolId, 'payroll_standard_deduction_paise', config('schoolos.payroll.standard_deduction_paise', 5000000));
        $annual = max(0, $monthlyGrossPaise * 12 - $stdDeduction);
        $tax = 0;
        $prevUpto = 0;
        foreach ($slabs as $slab) {
            $upto = $slab['upto'] === null ? null : (int) $slab['upto'];
            $rate = (float) $slab['rate'];
            $taxableInSlab = $upto === null ? $annual - $prevUpto : max(0, min($annual, $upto) - $prevUpto);
            $tax += (int) round($taxableInSlab * $rate / 100);
            if ($upto !== null) {
                $prevUpto = $upto;
            }
            if ($upto !== null && $annual <= $upto) {
                break;
            }
        }

        return (int) round($tax / 12);
    }

    /** Process a draft run: create one item per employee with an active structure. */
    public static function processRun(PayrollRun $run, User $user, array $perEmployeeInputs = []): PayrollRun
    {
        if ($run->status !== 'draft') {
            throw new InvalidArgumentException('Only a draft payroll run can be processed.');
        }

        return DB::transaction(function () use ($run, $user, $perEmployeeInputs) {
            $structures = SalaryStructure::where('school_id', $run->school_id)->where('is_active', true)->get();
            foreach ($structures as $structure) {
                $employees = $structure->employee_id
                    ? Employee::where('id', $structure->employee_id)->where('status', 'active')->get()
                    : Employee::where('school_id', $run->school_id)->where('status', 'active')
                        ->whereDoesntHave('salaryStructures')->get();
                foreach ($employees as $employee) {
                    $calc = self::computeItem($structure, $employee, $run->month, $perEmployeeInputs[$employee->id] ?? []);
                    PayrollItem::updateOrCreate(
                        ['payroll_run_id' => $run->id, 'employee_id' => $employee->id],
                        array_merge($calc, ['salary_structure_id' => $structure->id, 'status' => 'draft'])
                    );
                }
            }
            $run->update(['processed_by' => $user->id]);

            return $run->fresh();
        });
    }

    /** Approve a processed run. Approver must differ from the processor. */
    public static function approveRun(PayrollRun $run, User $approver): PayrollRun
    {
        if ($run->status !== 'draft') {
            throw new InvalidArgumentException('Only a draft payroll run can be approved.');
        }
        if ($run->processed_by === $approver->id) {
            throw new InvalidArgumentException('A payroll run cannot be approved by the person who processed it.');
        }
        if ($run->items()->count() === 0) {
            throw new InvalidArgumentException('Cannot approve an empty payroll run. Process it first.');
        }

        return DB::transaction(function () use ($run, $approver) {
            $run->update(['status' => 'approved', 'approved_by' => $approver->id, 'approved_at' => now()]);
            $run->items()->update(['status' => 'approved']);

            return $run->fresh();
        });
    }

    public static function markPaid(PayrollRun $run): PayrollRun
    {
        if ($run->status !== 'approved') {
            throw new InvalidArgumentException('Only an approved payroll run can be marked paid.');
        }
        $run->update(['status' => 'paid']);
        $run->items()->update(['status' => 'paid']);

        return $run->fresh();
    }
}
