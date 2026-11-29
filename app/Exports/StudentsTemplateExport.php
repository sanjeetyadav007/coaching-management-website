<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** Downloadable import template: headings + one example row. */
class StudentsTemplateExport implements FromArray, WithHeadings
{
    public function headings(): array
    {
        return ['first_name', 'last_name', 'gender', 'date_of_birth', 'class_name', 'section_name', 'phone', 'email', 'admission_date'];
    }

    public function array(): array
    {
        return [['Aarav', 'Sharma', 'male', '2019-05-12', 'Class 1', 'A', '9876543210', 'aarav@example.com', '2026-04-01']];
    }
}
