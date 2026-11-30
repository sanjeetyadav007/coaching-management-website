<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\User;

class PayrollItemPolicy
{
    /** Payroll staff + leadership, or the employee the payslip belongs to. */
    public function view(User $user, PayrollItem $item): bool
    {
        if ($user->can('payroll.view') && (
            $user->hasRoleName('Super Admin') || $user->hasRoleName('School Admin')
            || $user->hasRoleName('Principal') || $user->hasRoleName('HR Manager')
            || $user->hasRoleName('Accountant') || $user->hasRoleName('Auditor')
        )) {
            return $user->school_id === null || $item->run->school_id === $user->school_id;
        }
        $employee = Employee::where('user_id', $user->id)->first();

        return $employee !== null && $item->employee_id === $employee->id;
    }
}
