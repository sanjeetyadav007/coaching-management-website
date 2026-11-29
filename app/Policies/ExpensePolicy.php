<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;

class ExpensePolicy
{
    public function view(User $user, Expense $expense): bool
    {
        return $user->can('accounting.view') && ($user->school_id === null || $expense->school_id === $user->school_id);
    }

    public function approve(User $user, Expense $expense): bool
    {
        return $user->can('accounting.approve')
            && $expense->requested_by !== $user->id
            && ($user->school_id === null || $expense->school_id === $user->school_id);
    }
}
