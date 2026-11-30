<?php

namespace App\Policies;

use App\Models\Certificate;
use App\Models\Student;
use App\Models\User;

class CertificatePolicy
{
    public function view(User $user, Certificate $certificate): bool
    {
        if (! $user->can('certificates.view')) {
            return false;
        }
        if ($user->hasRoleName('Parent/Guardian')) {
            return in_array($certificate->student_id, $user->linkedStudentIds(), true);
        }
        if ($user->hasRoleName('Student')) {
            $student = Student::where('user_id', $user->id)->first();

            return $student && $certificate->student_id === $student->id;
        }

        return $user->school_id === null || $certificate->school_id === $user->school_id;
    }
}
