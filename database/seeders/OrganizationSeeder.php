<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\Campus;
use App\Models\Department;
use App\Models\Organization;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use Illuminate\Database\Seeder;

class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        // Demo data only — clearly labelled, generic, no real institution.
        $organization = Organization::firstOrCreate(
            ['slug' => 'demo-education-trust'],
            [
                'name' => 'Demo Education Trust',
                'type' => 'trust',
                'email' => 'demo@schoolos.local',
                'phone' => '+91-00000-00000',
                'address' => 'Demo Address, India',
                'status' => 'active',
            ]
        );

        $school = School::firstOrCreate(
            ['slug' => 'demo-public-school'],
            [
                'organization_id' => $organization->id,
                'name' => 'Demo Public School',
                'code' => 'DEMO001',
                'address' => 'Demo Campus Road',
                'city' => 'Demo City',
                'state' => 'Demo State',
                'country' => 'IN',
                'pincode' => '000000',
                'phone' => '+91-00000-00000',
                'email' => 'demo@schoolos.local',
                'principal_name' => 'Demo Principal',
                'established_year' => 2020,
                'timezone' => 'Asia/Kolkata',
                'currency' => 'INR',
                'date_format' => 'd-m-Y',
                'status' => 'active',
            ]
        );

        Campus::firstOrCreate(
            ['school_id' => $school->id, 'name' => 'Main Campus'],
            [
                'code' => 'MAIN',
                'address' => 'Demo Campus Road',
                'phone' => '+91-00000-00000',
                'email' => 'demo@schoolos.local',
                'is_main' => true,
                'status' => 'active',
            ]
        );

        $session = AcademicSession::firstOrCreate(
            ['school_id' => $school->id, 'name' => '2026-2027'],
            [
                'start_date' => '2026-04-01',
                'end_date' => '2027-03-31',
                'is_current' => true,
                'status' => 'active',
            ]
        );

        $departments = [];
        foreach ([
            ['name' => 'Academics', 'code' => 'ACAD'],
            ['name' => 'Administration', 'code' => 'ADMIN'],
            ['name' => 'Accounts', 'code' => 'ACCT'],
        ] as $dept) {
            $departments[$dept['name']] = Department::firstOrCreate(
                ['school_id' => $school->id, 'name' => $dept['name']],
                ['code' => $dept['code'], 'status' => 'active']
            );
        }

        // Nursery–12.
        $classNames = array_merge(['Nursery', 'LKG', 'UKG'], array_map(fn ($n) => "Class {$n}", range(1, 12)));
        $classes = [];
        foreach ($classNames as $className) {
            $numericLevel = str_starts_with($className, 'Class ')
                ? (int) str_replace('Class ', '', $className)
                : null;
            $classes[$className] = SchoolClass::firstOrCreate(
                ['school_id' => $school->id, 'academic_session_id' => $session->id, 'name' => $className],
                ['numeric_level' => $numericLevel, 'capacity' => 40, 'status' => 'active']
            );
        }

        // Sections A/B for a few classes only.
        foreach (['Nursery', 'Class 1', 'Class 6', 'Class 10'] as $className) {
            foreach (['A', 'B'] as $sectionName) {
                Section::firstOrCreate(
                    ['class_id' => $classes[$className]->id, 'name' => $sectionName],
                    ['capacity' => 40, 'status' => 'active']
                );
            }
        }

        $subjects = [];
        foreach ([
            ['name' => 'English', 'code' => 'ENG', 'type' => 'core', 'department' => 'Academics'],
            ['name' => 'Mathematics', 'code' => 'MAT', 'type' => 'core', 'department' => 'Academics'],
            ['name' => 'Science', 'code' => 'SCI', 'type' => 'core', 'department' => 'Academics'],
            ['name' => 'Social Science', 'code' => 'SOC', 'type' => 'core', 'department' => 'Academics'],
            ['name' => 'Hindi', 'code' => 'HIN', 'type' => 'core', 'department' => 'Academics'],
            ['name' => 'Computer Science', 'code' => 'CSC', 'type' => 'practical', 'department' => 'Academics'],
        ] as $subject) {
            $subjects[$subject['name']] = Subject::firstOrCreate(
                ['school_id' => $school->id, 'code' => $subject['code']],
                [
                    'name' => $subject['name'],
                    'type' => $subject['type'],
                    'department_id' => $departments[$subject['department']]->id,
                    'status' => 'active',
                ]
            );
        }

        // Link subjects to classes: pre-primary gets English + Mathematics only.
        foreach ($classes as $className => $class) {
            $names = in_array($className, ['Nursery', 'LKG', 'UKG'], true)
                ? ['English', 'Mathematics']
                : array_keys($subjects);
            foreach ($names as $subjectName) {
                $class->subjects()->syncWithoutDetaching([$subjects[$subjectName]->id]);
            }
        }
    }
}
