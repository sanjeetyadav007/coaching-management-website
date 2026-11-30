<?php

namespace App\Policies;

use App\Models\ExamResult;
use App\Models\Student;
use App\Models\User;

class ExamResultPolicy
{
    /** Parent: only linked children. Student: only their own result. */
    public function view(User $user, ExamResult $result): bool
    {
        if (! $user->can('exams.view')) {
            return false;
        }
        if ($user->hasRoleName('Parent/Guardian')) {
            return in_array($result->student_id, $user->linkedStudentIds(), true);
        }
        if ($user->hasRoleName('Student')) {
            $student = Student::where('user_id', $user->id)->first();

            return $student && $result->student_id === $student->id;
        }

        return $user->school_id === null || $result->exam->school_id === $user->school_id;
    }
}
