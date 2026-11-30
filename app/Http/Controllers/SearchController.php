<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Document;
use App\Models\Employee;
use App\Models\FeePayment;
use App\Models\JournalEntry;
use App\Models\ParentGuardian;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /**
     * Global search over students, parents, teachers, employees, receipts,
     * admissions, classes, documents, payments and transactions.
     * Scoped to the signed-in user's school and permissions: parents only
     * see their linked children, and a result is only returned when the
     * user may view that module. Cross-school results never leak.
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $user = $request->user();
        $schoolId = $user?->school_id;
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
        $results = [];
        $can = fn (string $permission) => $user?->can($permission) ?? false;
        $linkedIds = $user?->hasRoleName('Parent/Guardian') ? $user->linkedStudentIds() : null;

        $students = Student::query()
            ->when(! $can('students.view'), fn ($query) => $query->whereRaw('1 = 0'))
            ->when($schoolId, fn ($query) => $query->where('school_id', $schoolId))
            ->when($user, fn ($query, $u) => $query->visibleTo($u))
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
                'url' => route('students.show', $s),
            ];
        }

        $parents = ParentGuardian::query()
            ->when(! $can('parents.view'), fn ($query) => $query->whereRaw('1 = 0'))
            ->when($schoolId, fn ($query) => $query->where('school_id', $schoolId))
            ->when($linkedIds !== null, function ($query) use ($linkedIds) {
                $query->whereIn('id', function ($sq) use ($linkedIds) {
                    $sq->select('parent_guardian_id')->from('student_parent')->whereIn('student_id', $linkedIds ?: ['__none__']);
                });
            })
            ->where(function ($query) use ($like) {
                $query->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('email', 'like', $like);
            })
            ->limit(5)->get();

        foreach ($parents as $p) {
            $results[] = [
                'type' => 'Parent',
                'title' => trim($p->first_name.' '.$p->last_name),
                'subtitle' => $p->phone ?? $p->email ?? 'Parent / Guardian',
                'url' => route('parents.show', $p),
            ];
        }

        $employees = Employee::query()
            ->when(! ($can('employees.view') || $can('teachers.view')), fn ($query) => $query->whereRaw('1 = 0'))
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
                'url' => route($e->employment_type === 'teaching' ? 'teachers.show' : 'employees.show', $e),
            ];
        }

        $classes = SchoolClass::query()
            ->when(! $can('classes.view'), fn ($query) => $query->whereRaw('1 = 0'))
            ->when($schoolId, fn ($query) => $query->where('school_id', $schoolId))
            ->where('name', 'like', $like)
            ->limit(5)->get();

        foreach ($classes as $c) {
            $results[] = [
                'type' => 'Class',
                'title' => $c->name,
                'subtitle' => 'Class',
                'url' => route('classes.show', $c),
            ];
        }

        $subjects = Subject::query()
            ->when(! $can('subjects.view'), fn ($query) => $query->whereRaw('1 = 0'))
            ->when($schoolId, fn ($query) => $query->where('school_id', $schoolId))
            ->where('name', 'like', $like)
            ->limit(5)->get();

        foreach ($subjects as $s) {
            $results[] = [
                'type' => 'Subject',
                'title' => $s->name,
                'subtitle' => $s->code ?? 'Subject',
                'url' => route('subjects.index'),
            ];
        }

        // Receipts + payments (parents: only their children's).
        $payments = FeePayment::query()
            ->when(! $can('fees.view'), fn ($query) => $query->whereRaw('1 = 0'))
            ->when($schoolId, fn ($query) => $query->where('school_id', $schoolId))
            ->when($linkedIds !== null, fn ($query) => $query->whereIn('student_id', $linkedIds ?: ['__none__']))
            ->where(function ($query) use ($like) {
                $query->where('receipt_no', 'like', $like)->orWhere('reference_no', 'like', $like);
            })
            ->with('student')->limit(5)->get();

        foreach ($payments as $p) {
            $results[] = [
                'type' => 'Receipt',
                'title' => 'Receipt '.$p->receipt_no,
                'subtitle' => ($p->student?->fullName() ?? '—').' · ₹'.\App\Support\Money::fromPaise((int) $p->amount_paise),
                'url' => route('fees.payments.show', $p),
            ];
        }

        $admissions = Admission::query()
            ->when(! $can('admissions.view'), fn ($query) => $query->whereRaw('1 = 0'))
            ->when($schoolId, fn ($query) => $query->where('school_id', $schoolId))
            ->where(function ($query) use ($like) {
                $query->where('application_no', 'like', $like)
                    ->orWhere('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like);
            })
            ->limit(5)->get();

        foreach ($admissions as $a) {
            $results[] = [
                'type' => 'Admission',
                'title' => trim($a->first_name.' '.$a->last_name),
                'subtitle' => 'Application '.$a->application_no.' · '.ucfirst($a->status),
                'url' => route('admissions.show', $a),
            ];
        }

        // Documents (parents: only their linked children's documents).
        $documents = Document::query()
            ->when(! ($can('students.view') || $can('employees.view')), fn ($query) => $query->whereRaw('1 = 0'))
            ->when($linkedIds !== null, function ($query) use ($linkedIds) {
                $query->where(function ($q) use ($linkedIds) {
                    $q->where(function ($qq) use ($linkedIds) {
                        $qq->where('documentable_type', Student::class)->whereIn('documentable_id', $linkedIds ?: ['__none__']);
                    })->orWhere(function ($qq) {
                        $qq->where('documentable_type', '!=', Student::class)->whereRaw('1 = 0');
                    });
                });
            })
            ->where(function ($query) use ($like) {
                $query->where('title', 'like', $like)->orWhere('type', 'like', $like);
            })
            ->limit(5)->get();

        foreach ($documents as $d) {
            $url = null;
            if ($d->documentable_type === Student::class && ($student = Student::find($d->documentable_id))) {
                $url = route('students.show', $student);
            } elseif ($d->documentable_type === Employee::class && ($employee = Employee::find($d->documentable_id))) {
                $url = route('employees.show', $employee);
            }
            if (! $url) {
                continue;
            }
            $results[] = [
                'type' => 'Document',
                'title' => $d->title,
                'subtitle' => ucfirst($d->type ?? 'Document'),
                'url' => $url,
            ];
        }

        // Accounting transactions (journal entries).
        $entries = JournalEntry::query()
            ->when(! $can('accounting.view'), fn ($query) => $query->whereRaw('1 = 0'))
            ->when($schoolId, fn ($query) => $query->where('school_id', $schoolId))
            ->where(function ($query) use ($like) {
                $query->where('entry_no', 'like', $like)->orWhere('narration', 'like', $like);
            })
            ->limit(5)->get();

        foreach ($entries as $e) {
            $results[] = [
                'type' => 'Transaction',
                'title' => 'Journal '.$e->entry_no,
                'subtitle' => $e->narration ?? ucfirst($e->voucher_type ?? 'entry'),
                'url' => route('accounting.journals.show', $e),
            ];
        }

        return response()->json(['results' => array_slice($results, 0, 20)]);
    }
}
