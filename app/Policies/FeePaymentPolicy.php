<?php

namespace App\Policies;

use App\Models\FeePayment;
use App\Models\User;

class FeePaymentPolicy
{
    public function view(User $user, FeePayment $payment): bool
    {
        if (! $user->can('fees.view')) {
            return false;
        }
        if ($user->hasRoleName('Parent/Guardian')) {
            return in_array($payment->student_id, $user->linkedStudentIds(), true);
        }
        if ($user->hasRoleName('Student')) {
            return $payment->student?->user_id === $user->id;
        }

        return $user->school_id === null || $payment->school_id === $user->school_id;
    }

    public function create(User $user): bool
    {
        return $user->can('fees.create');
    }

    public function update(User $user, FeePayment $payment): bool
    {
        return $user->can('fees.edit') && $this->view($user, $payment);
    }
}
