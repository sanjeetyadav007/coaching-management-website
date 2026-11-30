<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\BookCategory;
use App\Models\CertificateTemplate;
use App\Models\GradeScale;
use App\Models\InventoryCategory;
use App\Models\LeaveType;
use App\Models\School;
use App\Models\SystemSetting;
use App\Services\CertificateService;
use App\Services\GradingService;
use Illuminate\Database\Seeder;

class Phase5Seeder extends Seeder
{
    public function run(): void
    {
        $school = School::first();
        if (! $school) {
            return;
        }

        // 1. Default grading scale (from config bands — the single source).
        GradingService::seedDefaultScale($school->id);

        // 2. Leave types.
        foreach ([
            ['name' => 'Casual Leave', 'code' => 'CL', 'days_per_year' => 12],
            ['name' => 'Sick Leave', 'code' => 'SL', 'days_per_year' => 10],
            ['name' => 'Earned Leave', 'code' => 'EL', 'days_per_year' => 15, 'carry_forward' => true],
            ['name' => 'Maternity Leave', 'code' => 'ML', 'days_per_year' => 180],
        ] as $type) {
            LeaveType::firstOrCreate(
                ['school_id' => $school->id, 'code' => $type['code']],
                ['name' => $type['name'], 'days_per_year' => $type['days_per_year'],
                    'carry_forward' => $type['carry_forward'] ?? false, 'is_paid' => true]
            );
        }

        // 3. Payroll statutory defaults (editable in payroll settings; rates
        // live in settings, never hardcoded in the payroll maths).
        foreach ([
            'payroll_pf_rate' => config('schoolos.payroll.pf_rate', 12),
            'payroll_esi_rate' => config('schoolos.payroll.esi_rate', 0.75),
            'payroll_esi_threshold_paise' => config('schoolos.payroll.esi_threshold_paise', 2100000),
            'payroll_professional_tax_paise' => config('schoolos.payroll.professional_tax_paise', 20000),
            'payroll_standard_deduction_paise' => config('schoolos.payroll.standard_deduction_paise', 5000000),
            'payroll_tds_slabs' => json_encode(config('schoolos.payroll.tds_slabs', [])),
            'library_loan_days' => config('schoolos.library.loan_days', 14),
            'library_fine_per_day_paise' => config('schoolos.library.fine_per_day_paise', 500),
        ] as $key => $value) {
            SystemSetting::firstOrCreate(
                ['school_id' => $school->id, 'key' => $key],
                ['value' => (string) $value]
            );
        }

        // 4. Library categories.
        foreach ([
            ['name' => 'Textbooks', 'code' => 'TEXT'],
            ['name' => 'Reference', 'code' => 'REF'],
            ['name' => 'Fiction', 'code' => 'FIC'],
            ['name' => 'Science', 'code' => 'SCI'],
            ['name' => 'Mathematics', 'code' => 'MATH'],
        ] as $cat) {
            BookCategory::firstOrCreate(['school_id' => $school->id, 'code' => $cat['code']], ['name' => $cat['name']]);
        }

        // 5. Inventory categories.
        foreach ([
            ['name' => 'Stationery', 'code' => 'STAT'],
            ['name' => 'Laboratory', 'code' => 'LAB'],
            ['name' => 'Sports', 'code' => 'SPORT'],
            ['name' => 'Furniture', 'code' => 'FURN'],
            ['name' => 'Electronics', 'code' => 'ELEC'],
        ] as $cat) {
            InventoryCategory::firstOrCreate(['school_id' => $school->id, 'code' => $cat['code']], ['name' => $cat['name']]);
        }

        // 6. Certificate templates for every certificate type.
        foreach (CertificateService::TYPES as $type => $title) {
            CertificateTemplate::firstOrCreate(
                ['school_id' => $school->id, 'type' => $type],
                ['title' => $title,
                    'body_template' => "This is to certify that {student_name} (Admission No. {admission_no}), a student of Class {class}, is a bonafide student of this school for the academic session {session}. Certificate No. {certificate_no}, issued on {issued_date}.",
                    'is_active' => true]
            );
        }

        // 7. Exam categories.
        foreach ([
            ['name' => 'Unit Test', 'code' => 'UT'],
            ['name' => 'Monthly Test', 'code' => 'MT'],
            ['name' => 'Half-Yearly Examination', 'code' => 'HY'],
            ['name' => 'Annual Examination', 'code' => 'AN'],
            ['name' => 'Practical Examination', 'code' => 'PR'],
        ] as $cat) {
            \App\Models\ExamCategory::firstOrCreate(
                ['school_id' => $school->id, 'code' => $cat['code']],
                ['name' => $cat['name'], 'is_active' => true]
            );
        }
    }
}
