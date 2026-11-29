<?php

namespace App\Policies;

use App\Models\Account;
use App\Models\User;

class AccountPolicy
{
    public function view(User $user, Account $account): bool
    {
        return $user->can('accounting.view') && ($user->school_id === null || $account->school_id === $user->school_id);
    }

    public function manage(User $user): bool
    {
        return $user->can('accounting.manage');
    }
}
