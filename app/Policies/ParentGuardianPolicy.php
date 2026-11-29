<?php

namespace App\Policies;

use App\Models\ParentGuardian;
use App\Models\User;

class ParentGuardianPolicy
{
    public function view(User $user, ParentGuardian $guardian): bool
    {
        if (! $user->can('parents.view')) {
            return false;
        }
        if ($user->hasRoleName('Parent/Guardian')) {
            return $guardian->user_id === $user->id;
        }

        return $user->school_id === null || $guardian->school_id === $user->school_id;
    }
}
