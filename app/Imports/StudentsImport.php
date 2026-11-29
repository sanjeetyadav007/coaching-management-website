<?php

namespace App\Imports;

use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Services\StudentService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Bulk student import. Expected headings (case-insensitive, spaces become _):
 * first_name, last_name, gender, date_of_birth (YYYY-MM-DD), class_name,
 * section_name, phone, email, admission_date. Rows that fail validation are
 * collected in $failures and skipped; valid rows are created.
 */
class StudentsImport implements ToCollection, WithHeadingRow
{
    public int $imported = 0;

    /** @var array<int, array{row:int, message:string}> */
    public array $failures = [];

    public function __construct(private string $schoolId, private ?string $sessionId) {}

    public function collection(Collection $rows): void
    {
        $school = \App\Models\School::findOrFail($this->schoolId);

        foreach ($rows as $index => $row) {
            $rowNo = $index + 2; // + header row
            $first = trim((string) ($row['first_name'] ?? ''));
            $dob = trim((string) ($row['date_of_birth'] ?? ''));
            $className = trim((string) ($row['class_name'] ?? ''));

            if ($first === '' || $dob === '' || $className === '') {
                $this->failures[] = ['row' => $rowNo, 'message' => 'first_name, date_of_birth and class_name are required.'];

                continue;
            }
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
                $this->failures[] = ['row' => $rowNo, 'message' => 'date_of_birth must be YYYY-MM-DD.'];

                continue;
            }
            $class = SchoolClass::where('school_id', $this->schoolId)->where('name', $className)->first();
            if (! $class) {
                $this->failures[] = ['row' => $rowNo, 'message' => "Class '{$className}' does not exist."];

                continue;
            }
            $section = null;
            $sectionName = trim((string) ($row['section_name'] ?? ''));
            if ($sectionName !== '') {
                $section = Section::where('class_id', $class->id)->where('name', $sectionName)->first();
                if (! $section) {
                    $this->failures[] = ['row' => $rowNo, 'message' => "Section '{$sectionName}' does not exist for {$className}."];

                    continue;
                }
            }
            $gender = strtolower(trim((string) ($row['gender'] ?? '')));
            if ($gender !== '' && ! in_array($gender, ['male', 'female', 'other'], true)) {
                $this->failures[] = ['row' => $rowNo, 'message' => "gender must be male, female or other."];

                continue;
            }
            $phone = trim((string) ($row['phone'] ?? ''));
            $dups = StudentService::findDuplicates($school, $first, trim((string) ($row['last_name'] ?? '')), $dob, $phone ?: null);
            if ($dups->isNotEmpty()) {
                $this->failures[] = ['row' => $rowNo, 'message' => 'Possible duplicate of '.$dups->first()->admission_no.'.'];

                continue;
            }

            Student::create([
                'school_id' => $this->schoolId,
                'campus_id' => $school->campuses()->where('is_main', true)->first()?->id,
                'academic_session_id' => $this->sessionId,
                'admission_no' => StudentService::nextAdmissionNo($school),
                'student_id' => StudentService::nextStudentId($school),
                'first_name' => $first,
                'last_name' => trim((string) ($row['last_name'] ?? '')) ?: null,
                'gender' => $gender ?: null,
                'date_of_birth' => $dob,
                'phone' => $phone ?: null,
                'email' => trim((string) ($row['email'] ?? '')) ?: null,
                'class_id' => $class->id,
                'section_id' => $section?->id,
                'status' => 'active',
                'admission_date' => trim((string) ($row['admission_date'] ?? '')) ?: now()->toDateString(),
            ]);
            $this->imported++;
        }
    }
}
