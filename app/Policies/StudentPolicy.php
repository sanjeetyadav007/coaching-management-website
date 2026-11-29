<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    /** Parent: only linked children. Teacher: only assigned classes/sections. */
    public function view(User $user, Student $student): bool
    {
        if (! $user->can('students.view')) {
            return false;
        }
        if ($user->hasRoleName('Student')) {
            return $student->user_id === $user->id;
        }
        if ($user->hasRoleName('Parent/Guardian')) {
            return in_array($student->id, $user->linkedStudentIds(), true);
        }
        if ($user->hasRoleName('Teacher') || $user->hasRoleName('Class Teacher')) {
            return Student::visibleTo($user)->where('id', $student->id)->exists();
        }

        return $user->school_id === null || $student->school_id === $user->school_id;
    }

    public function update(User $user, Student $student): bool
    {
        return $user->can('students.edit') && $this->view($user, $student);
    }

    public function delete(User $user, Student $student): bool
    {
        return $user->can('students.delete');
    }

    /** Medical info: only senior academic/admin roles, never parents/students. */
    public function viewMedical(User $user, Student $student): bool
    {
        if (! $this->view($user, $student)) {
            return false;
        }

        return $user->can('students.manage')
            || $user->hasRoleName('Principal')
            || $user->hasRoleName('Vice Principal')
            || $user->hasRoleName('Class Teacher')
            || $user->hasRoleName('Admission Officer');
    }
}
