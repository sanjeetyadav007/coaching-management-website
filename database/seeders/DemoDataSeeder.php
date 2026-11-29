<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\AppNotification;
use App\Models\ParentGuardian;
use App\Models\Role;
use App\Models\Classroom;
use App\Models\Holiday;
use App\Models\Homework;
use App\Models\Period;
use App\Models\SubjectGroup;
use App\Models\SyllabusChapter;
use App\Models\TeacherAssignment;
use App\Models\TimetableEntry;
use App\Models\AttendanceRecord;
use App\Models\Campus;
use App\Models\Department;
use App\Models\Employee;
use App\Models\FeeDemand;
use App\Models\FeePayment;
use App\Services\LedgerService;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolEvent;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // Small DEMO data set so the Phase 1 dashboard is demonstrable.
        // All records are clearly demo (DEMO- admission numbers, demo names).
        $school = School::where('slug', 'demo-public-school')->firstOrFail();
        $campus = Campus::where('school_id', $school->id)->where('is_main', true)->first();
        $session = AcademicSession::where('school_id', $school->id)->where('is_current', true)->firstOrFail();
        $admin = User::where('email', 'admin@schoolos.local')->first();

        $classByName = SchoolClass::where('school_id', $school->id)->get()->keyBy('name');
        $sectionId = function (string $className, string $sectionName) use ($classByName) {
            return Section::where('class_id', $classByName[$className]->id)
                ->where('name', $sectionName)
                ->first()?->id;
        };

        // ~12 demo students across classes.
        $studentsData = [
            ['Aarav', 'Sharma', 'male', 'Class 1', 'A', '2019-05-12'],
            ['Diya', 'Patel', 'female', 'Class 1', 'B', '2019-08-03'],
            ['Kabir', 'Singh', 'male', 'Class 2', null, '2018-11-21'],
            ['Ananya', 'Gupta', 'female', 'Class 5', null, '2015-02-14'],
            ['Rohan', 'Mehta', 'male', 'Class 6', 'A', '2014-07-30'],
            ['Ishita', 'Verma', 'female', 'Class 6', 'B', '2014-09-17'],
            ['Arjun', 'Nair', 'male', 'Class 6', 'A', '2014-03-08'],
            ['Sana', 'Khan', 'female', 'Class 8', null, '2012-12-25'],
            ['Dev', 'Joshi', 'male', 'Class 10', 'A', '2010-06-19'],
            ['Meera', 'Iyer', 'female', 'Class 10', 'B', '2010-10-02'],
            ['Yash', 'Reddy', 'male', 'Class 12', null, '2008-04-11'],
            ['Tara', 'Das', 'female', 'Nursery', 'A', '2021-01-27'],
        ];

        $students = [];
        foreach ($studentsData as $i => [$first, $last, $gender, $className, $sectionName, $dob]) {
            $students[] = Student::firstOrCreate(
                ['admission_no' => sprintf('DEMO-2026-%03d', $i + 1)],
                [
                    'school_id' => $school->id,
                    'campus_id' => $campus?->id,
                    'academic_session_id' => $session->id,
                    'student_id' => sprintf('STU-2026-%04d', $i + 1),
                    'first_name' => $first,
                    'last_name' => $last,
                    'gender' => $gender,
                    'date_of_birth' => $dob,
                    'class_id' => $classByName[$className]->id,
                    'section_id' => $sectionName ? $sectionId($className, $sectionName) : null,
                    'status' => 'active',
                    // One demo admission dated today so "today's admissions" is demonstrable.
                    'admission_date' => $i === 0 ? now()->toDateString() : '2026-04-01',
                ]
            );
        }

        // ~6 demo employees, 4 teaching + 2 non-teaching.
        $academics = Department::where('school_id', $school->id)->where('name', 'Academics')->first();
        $accounts = Department::where('school_id', $school->id)->where('name', 'Accounts')->first();
        $adminDept = Department::where('school_id', $school->id)->where('name', 'Administration')->first();

        $employeesData = [
            ['Priya', 'Sharma', 'Mathematics Teacher', 'teaching', $academics?->id],
            ['Rahul', 'Verma', 'English Teacher', 'teaching', $academics?->id],
            ['Sneha', 'Patel', 'Science Teacher', 'teaching', $academics?->id],
            ['Amit', 'Singh', 'Computer Science Teacher', 'teaching', $academics?->id],
            ['Vikram', 'Mehta', 'Accountant', 'non-teaching', $accounts?->id],
            ['Neha', 'Gupta', 'Receptionist', 'non-teaching', $adminDept?->id],
        ];
        foreach ($employeesData as $i => [$first, $last, $designation, $type, $deptId]) {
            Employee::firstOrCreate(
                ['employee_id' => sprintf('EMP-%03d', $i + 1)],
                [
                    'school_id' => $school->id,
                    'first_name' => $first,
                    'last_name' => $last,
                    'department_id' => $deptId,
                    'designation' => $designation,
                    'employment_type' => $type,
                    'status' => 'active',
                ]
            );
        }

        // Attendance for today + the last 6 days (deterministic demo pattern).
        foreach ($students as $sIndex => $student) {
            for ($d = 6; $d >= 0; $d--) {
                $date = now()->subDays($d)->toDateString();
                $status = 'present';
                if (($d + $sIndex) % 9 === 0) {
                    $status = 'absent';
                } elseif (($d + $sIndex) % 7 === 0) {
                    $status = 'late';
                }
                // whereDate() lookup: the model's 'date' cast serialises to a
                // datetime string, which never matches the stored DATE value
                // in SQLite, so updateOrCreate() would try a duplicate insert.
                $record = AttendanceRecord::where('attendable_type', Student::class)
                    ->where('attendable_id', $student->id)
                    ->whereDate('date', $date)
                    ->first();
                if ($record) {
                    $record->update(['status' => $status]);
                } else {
                    AttendanceRecord::create([
                        'school_id' => $school->id,
                        'academic_session_id' => $session->id,
                        'attendable_type' => Student::class,
                        'attendable_id' => $student->id,
                        'date' => $date,
                        'status' => $status,
                    ]);
                }
            }
        }

        // Fee demands for 8 students; first 5 paid, rest outstanding.
        $billingMonth = now()->startOfMonth()->toDateString();
        foreach (array_slice($students, 0, 8) as $i => $student) {
            // billing_month is kept out of the lookup: the model's 'date' cast
            // serialises it to a datetime string, which never matches the
            // stored DATE value in SQLite on a repeat seed run.
            $demand = FeeDemand::firstOrCreate(
                [
                    'student_id' => $student->id,
                    'academic_session_id' => $session->id,
                    'fee_head' => 'Tuition Fee',
                ],
                [
                    'school_id' => $school->id,
                    'billing_month' => $billingMonth,
                    'billing_period' => now()->startOfMonth()->format('Y-m'),
                    'amount' => 2500.00,
                    'amount_paise' => 250000,
                    'due_date' => now()->startOfMonth()->addDays(9)->toDateString(),
                    'status' => $i < 5 ? 'paid' : 'unpaid',
                ]
            );

            // Keep the student ledger in sync: a seeded demand is a ledger
            // charge and a seeded payment is a ledger credit (only on first create).
            if ($demand->wasRecentlyCreated) {
                LedgerService::append($school->id, $student->id, $session->id, 'demand', 250000, FeeDemand::class, $demand->id, 'Fee demand — Tuition Fee ('.now()->startOfMonth()->format('Y-m').')');
            }

            if ($i < 5) {
                $payment = FeePayment::firstOrCreate(
                    ['receipt_no' => sprintf('RCP-2026-%03d', $i + 1)],
                    [
                        'school_id' => $school->id,
                        'student_id' => $student->id,
                        'academic_session_id' => $session->id,
                        'fee_demand_id' => $demand->id,
                        'amount' => 2500.00,
                        'amount_paise' => 250000,
                        'method' => $i % 2 === 0 ? 'upi' : 'cash',
                        'status' => 'verified',
                        'paid_at' => now()->subDays($i),
                    ]
                );
                if ($payment->wasRecentlyCreated) {
                    LedgerService::append($school->id, $student->id, $session->id, 'payment', -250000, FeePayment::class, $payment->id, 'Payment against fee demands — receipt '.$payment->receipt_no);
                }
            }
        }

        // 2 upcoming events + 1 holiday.
        SchoolEvent::firstOrCreate(
            ['school_id' => $school->id, 'title' => 'Annual Sports Day (Demo)'],
            [
                'description' => 'Demo event seeded for the Phase 1 dashboard.',
                'event_date' => now()->addDays(5)->toDateString(),
                'event_type' => 'event',
                'status' => 'active',
            ]
        );
        SchoolEvent::firstOrCreate(
            ['school_id' => $school->id, 'title' => 'Parent-Teacher Meeting (Demo)'],
            [
                'description' => 'Demo event seeded for the Phase 1 dashboard.',
                'event_date' => now()->addDays(12)->toDateString(),
                'event_type' => 'meeting',
                'status' => 'active',
            ]
        );
        SchoolEvent::firstOrCreate(
            ['school_id' => $school->id, 'title' => 'Christmas Holiday (Demo)'],
            [
                'description' => 'Demo holiday seeded for the Phase 1 dashboard.',
                'event_date' => '2026-12-25',
                'event_type' => 'holiday',
                'status' => 'active',
            ]
        );

        // Demo parent account: linked ONLY to Aarav (parent-scope demo).
        $aarav = $students[0];
        // SECURITY: demo login passwords come from SEED_DEMO_PASSWORD; they are
        // never printed. Outside testing the seeder refuses to run without it;
        // in tests a per-run random value is used (never printed, never committed).
        $demoPassword = env('SEED_DEMO_PASSWORD');
        if (empty($demoPassword)) {
            if (app()->environment('testing')) {
                $demoPassword = \Illuminate\Support\Str::random(16);
            } else {
                throw new \RuntimeException(
                    'SEED_DEMO_PASSWORD is not set. Refusing to seed demo login accounts without an explicit password. '.
                    'Set SEED_DEMO_PASSWORD in the environment and re-run the seeder.'
                );
            }
        }
        $parentUser = User::firstOrCreate(
            ['email' => 'parent@schoolos.local'],
            [
                'name' => 'Rajesh Sharma',
                'password' => $demoPassword,
                'organization_id' => $school->organization_id,
                'school_id' => $school->id,
                'campus_id' => $campus?->id,
                'phone' => '+91-98765-00001',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        $parentRole = Role::where('slug', 'parentguardian')->first();
        if ($parentRole) {
            $parentUser->assignRole($parentRole);
        }
        $guardian = ParentGuardian::firstOrCreate(
            ['school_id' => $school->id, 'phone' => '+91-98765-00001'],
            [
                'user_id' => $parentUser->id,
                'first_name' => 'Rajesh',
                'last_name' => 'Sharma',
                'email' => 'parent@schoolos.local',
                'occupation' => 'Engineer',
                'status' => 'active',
            ]
        );
        $aarav->parents()->syncWithoutDetaching([
            $guardian->id => ['relationship' => 'father', 'is_primary' => true, 'is_emergency_contact' => true],
        ]);

        // Demo teacher account: Priya Sharma teaches Class 1 (teacher-scope demo).
        $teacherUser = User::firstOrCreate(
            ['email' => 'teacher@schoolos.local'],
            [
                'name' => 'Priya Sharma',
                'password' => $demoPassword,
                'organization_id' => $school->organization_id,
                'school_id' => $school->id,
                'campus_id' => $campus?->id,
                'phone' => '+91-98765-00002',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        $teacherRole = Role::where('slug', 'teacher')->first();
        if ($teacherRole) {
            $teacherUser->assignRole($teacherRole);
        }
        $priya = Employee::where('school_id', $school->id)->where('first_name', 'Priya')->first();
        if ($priya) {
            $priya->update(['user_id' => $teacherUser->id]);
            $class1 = $classByName['Class 1'];
            $english = \App\Models\Subject::where('school_id', $school->id)->where('code', 'ENG')->first();
            TeacherAssignment::firstOrCreate(
                ['employee_id' => $priya->id, 'class_id' => $class1->id, 'subject_id' => $english?->id, 'assignment_type' => 'subject'],
                ['academic_session_id' => $session->id]
            );
        }

        // ---- Phase 3 demo data ----
        // Demo student account: linked to Aarav (student self-view demo).
        $studentUser = User::firstOrCreate(
            ['email' => 'student@schoolos.local'],
            [
                'name' => 'Aarav Sharma',
                'password' => $demoPassword,
                'organization_id' => $school->organization_id,
                'school_id' => $school->id,
                'campus_id' => $campus?->id,
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        $studentRole = Role::where('slug', 'student')->first();
        if ($studentRole) {
            $studentUser->assignRole($studentRole);
        }
        $aarav->update(['user_id' => $studentUser->id]);

        $group = SubjectGroup::firstOrCreate(['school_id' => $school->id, 'name' => 'Languages']);
        $english = \App\Models\Subject::where('school_id', $school->id)->where('code', 'ENG')->first();
        if ($english) {
            $english->update(['subject_group_id' => $group->id]);
            SyllabusChapter::firstOrCreate(
                ['school_id' => $school->id, 'subject_id' => $english->id, 'title' => 'Alphabet and Sounds'],
                ['class_id' => $classByName['Class 1']->id, 'sort_order' => 1, 'status' => 'in_progress']
            );
        }
        $p1 = Period::firstOrCreate(['school_id' => $school->id, 'academic_session_id' => $session->id, 'name' => 'Period 1'],
            ['start_time' => '08:00', 'end_time' => '08:45', 'type' => 'lecture', 'sort_order' => 1]);
        Period::firstOrCreate(['school_id' => $school->id, 'academic_session_id' => $session->id, 'name' => 'Break'],
            ['start_time' => '08:45', 'end_time' => '09:00', 'type' => 'break', 'sort_order' => 2]);
        $room = Classroom::firstOrCreate(['school_id' => $school->id, 'name' => 'Room A-101'],
            ['room_no' => 'A-101', 'building' => 'Block A', 'capacity' => 40, 'status' => 'active']);
        $sectionA = $sectionId('Class 1', 'A');
        if ($sectionA && $priya && $english) {
            TimetableEntry::firstOrCreate(
                ['academic_session_id' => $session->id, 'section_id' => $sectionA, 'day_of_week' => 1, 'period_id' => $p1->id],
                ['school_id' => $school->id, 'class_id' => $classByName['Class 1']->id, 'subject_id' => $english->id,
                 'teacher_id' => $priya->id, 'classroom_id' => $room->id, 'status' => 'published']
            );
            Homework::firstOrCreate(
                ['school_id' => $school->id, 'title' => 'Write the alphabet A–Z'],
                ['academic_session_id' => $session->id, 'subject_id' => $english->id, 'class_id' => $classByName['Class 1']->id,
                 'section_id' => $sectionA, 'teacher_id' => $priya->id, 'description' => 'Write capital and small letters A to Z in your notebook.',
                 'assigned_date' => now()->toDateString(), 'due_date' => now()->addDays(7)->toDateString(), 'max_marks' => 10, 'status' => 'active']
            );
        }
        Holiday::firstOrCreate(['school_id' => $school->id, 'title' => 'Winter Break'],
            ['academic_session_id' => $session->id, 'date_from' => '2026-12-24', 'date_to' => '2027-01-02', 'type' => 'vacation']);

        // 2 notifications for the admin.
        if ($admin) {
            AppNotification::firstOrCreate(
                ['user_id' => $admin->id, 'title' => 'Welcome to SCHOOL OS (Demo)'],
                [
                    'type' => 'info',
                    'body' => 'Demo seed data has been loaded for Phase 1.',
                    'data' => ['demo' => true],
                ]
            );
            AppNotification::firstOrCreate(
                ['user_id' => $admin->id, 'title' => 'Fee collection update (Demo)'],
                [
                    'type' => 'fee',
                    'body' => '5 of 8 demo fee demands for this month have been paid.',
                    'data' => ['demo' => true],
                ]
            );
        }
    }
}
