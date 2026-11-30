<?php

namespace App\Policies;

use App\Models\Exam;
use App\Models\User;

class ExamPolicy
{
    public function publish(User $user, Exam $exam): bool
    {
        return $user->can('exams.approve')
            && ($user->school_id === null || $exam->school_id === $user->school_id);
    }

    public function correct(User $user, Exam $exam): bool
    {
        return $user->can('exams.approve')
            && ($user->school_id === null || $exam->school_id === $user->school_id);
    }
}
