<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    public function view(User $user, Employee $employee): bool
    {
        return ($user->can('employees.view') || $user->can('teachers.view'))
            && ($user->school_id === null || $employee->school_id === $user->school_id);
    }

    public function update(User $user, Employee $employee): bool
    {
        return $user->can('employees.edit') && $this->view($user, $employee);
    }
}
