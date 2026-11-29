<?php

namespace App\Policies;

use App\Models\Admission;
use App\Models\User;

class AdmissionPolicy
{
    public function view(User $user, Admission $admission): bool
    {
        return $user->can('admissions.view')
            && ($user->school_id === null || $admission->school_id === $user->school_id);
    }

    public function update(User $user, Admission $admission): bool
    {
        return $user->can('admissions.edit') && $this->view($user, $admission);
    }

    public function approve(User $user, Admission $admission): bool
    {
        return $user->can('admissions.approve') && $this->view($user, $admission);
    }
}
