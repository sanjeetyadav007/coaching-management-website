<?php

namespace App\Exports;

use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/** Bulk student export (xlsx/csv) honouring the same filters as the list. */
class StudentsExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(private string $schoolId, private array $filters = []) {}

    public function query(): Builder
    {
        return Student::query()->where('school_id', $this->schoolId)
            ->when($this->filters['q'] ?? null, fn ($q, $v) => $q->where(function ($qq) use ($v) {
                $qq->where('first_name', 'like', "%{$v}%")->orWhere('last_name', 'like', "%{$v}%")
                    ->orWhere('admission_no', 'like', "%{$v}%")->orWhere('student_id', 'like', "%{$v}%");
            }))
            ->when($this->filters['class_id'] ?? null, fn ($q, $v) => $q->where('class_id', $v))
            ->when($this->filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->with(['schoolClass', 'section'])
            ->orderBy('first_name');
    }

    public function headings(): array
    {
        return ['Admission No', 'Student ID', 'First Name', 'Last Name', 'Gender', 'Date of Birth', 'Class', 'Section', 'Phone', 'Email', 'Status', 'Admission Date'];
    }

    public function map($student): array
    {
        return [
            $student->admission_no,
            $student->student_id,
            $student->first_name,
            $student->last_name,
            $student->gender,
            optional($student->date_of_birth)->format('Y-m-d'),
            $student->schoolClass?->name,
            $student->section?->name,
            $student->phone,
            $student->email,
            $student->status,
            optional($student->admission_date)->format('Y-m-d'),
        ];
    }
}
