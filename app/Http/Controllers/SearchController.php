<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /**
     * Global search over students, employees, classes and subjects.
     * Scoped to the signed-in user's school; results link to the module's
     * Phase 2+ placeholder page until the real module ships.
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $schoolId = $request->user()?->school_id;
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
        $results = [];

        $students = Student::query()
            ->when($schoolId, fn ($query) => $query->where('school_id', $schoolId))
            ->where(function ($query) use ($like) {
                $query->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('admission_no', 'like', $like);
            })
            ->limit(5)->get();

        foreach ($students as $s) {
            $results[] = [
                'type' => 'Student',
                'title' => trim($s->first_name.' '.$s->last_name),
                'subtitle' => 'Admission no. '.$s->admission_no,
                'url' => route('placeholder.show', ['module' => 'students']),
            ];
        }

        $employees = Employee::query()
            ->when($schoolId, fn ($query) => $query->where('school_id', $schoolId))
            ->where(function ($query) use ($like) {
                $query->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('employee_id', 'like', $like);
            })
            ->limit(5)->get();

        foreach ($employees as $e) {
            $results[] = [
                'type' => 'Employee',
                'title' => trim($e->first_name.' '.$e->last_name),
                'subtitle' => trim(($e->designation ?? '').' · '.$e->employee_id),
                'url' => route('placeholder.show', ['module' => 'employees']),
            ];
        }

        $classes = SchoolClass::query()
            ->when($schoolId, fn ($query) => $query->where('school_id', $schoolId))
            ->where('name', 'like', $like)
            ->limit(5)->get();

        foreach ($classes as $c) {
            $results[] = [
                'type' => 'Class',
                'title' => $c->name,
                'subtitle' => 'Class',
                'url' => route('placeholder.show', ['module' => 'classes']),
            ];
        }

        $subjects = Subject::query()
            ->when($schoolId, fn ($query) => $query->where('school_id', $schoolId))
            ->where('name', 'like', $like)
            ->limit(5)->get();

        foreach ($subjects as $s) {
            $results[] = [
                'type' => 'Subject',
                'title' => $s->name,
                'subtitle' => $s->code ?? 'Subject',
                'url' => route('placeholder.show', ['module' => 'subjects']),
            ];
        }

        return response()->json(['results' => array_slice($results, 0, 10)]);
    }
}
