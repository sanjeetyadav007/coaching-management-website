<?php

namespace App\Policies;

use App\Models\FeeDemand;
use App\Models\User;

class FeeDemandPolicy
{
    public function view(User $user, FeeDemand $demand): bool
    {
        if (! $user->can('fees.view')) {
            return false;
        }
        if ($user->hasRoleName('Parent/Guardian')) {
            return in_array($demand->student_id, $user->linkedStudentIds(), true);
        }
        if ($user->hasRoleName('Student')) {
            return $demand->student?->user_id === $user->id;
        }

        return $user->school_id === null || $demand->school_id === $user->school_id;
    }

    public function create(User $user): bool
    {
        return $user->can('fees.create');
    }

    public function update(User $user, FeeDemand $demand): bool
    {
        return $user->can('fees.edit') && $this->view($user, $demand);
    }

    public function delete(User $user, FeeDemand $demand): bool
    {
        return $user->can('fees.delete') && ($user->school_id === null || $demand->school_id === $user->school_id);
    }
}
