<?php

namespace App\Policies;

use App\Models\FeeConcession;
use App\Models\User;

class FeeConcessionPolicy
{
    public function view(User $user, FeeConcession $concession): bool
    {
        if (! $user->can('fees.view')) {
            return false;
        }
        if ($user->hasRoleName('Parent/Guardian')) {
            return in_array($concession->student_id, $user->linkedStudentIds(), true);
        }

        return $user->school_id === null || $concession->school_id === $user->school_id;
    }

    public function approve(User $user, FeeConcession $concession): bool
    {
        return $user->can('fees.approve')
            && $concession->requested_by !== $user->id
            && ($user->school_id === null || $concession->school_id === $user->school_id);
    }
}
