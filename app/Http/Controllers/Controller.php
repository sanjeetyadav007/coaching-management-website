<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

abstract class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Cross-school IDOR guard: a signed-in user scoped to a school may only
     * touch records of that school (users with no school — e.g. Super Admin
     * without assignment — are not restricted by this check).
     */
    protected function ensureSchoolScope(mixed $model): void
    {
        $user = auth()->user();
        if (! $user || $user->school_id === null || ! is_object($model)) {
            return;
        }
        $schoolId = $model->school_id ?? null;
        if ($schoolId === null && isset($model->schoolClass)) {
            $schoolId = $model->schoolClass?->school_id;
        }
        if ($schoolId === null && method_exists($model, 'homework')) {
            $schoolId = $model->homework?->school_id;
        }
        if ($schoolId !== null && $schoolId !== $user->school_id) {
            abort(403, 'This record belongs to another school.');
        }
    }

    /** Highest role level of the signed-in user (Super Admin = 100). */
    protected function actorMaxRoleLevel(): int
    {
        $user = auth()->user();
        if (! $user) {
            return 0;
        }

        return (int) ($user->roles()->max('level') ?? 0);
    }
}
