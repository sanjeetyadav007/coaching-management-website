<?php

return [
    'version' => '1.3.0-phase4',

    /*
    | Sidebar menu. Each item may carry a `permission` key (permission slug).
    | MenuService filters items the signed-in user may not see; Phase 1 the
    | admin role sees everything. Modules not built in Phase 1 use
    | route('placeholder.show', ['module' => ...]) — never a dead link.
    | `phase` marks the phase a module ships in (used by the placeholder page).
    */
    'menu' => [
        ['label' => 'Dashboard', 'icon' => 'layout-dashboard', 'route' => 'dashboard', 'permission' => 'dashboard.view', 'section' => 'Main'],
        ['label' => 'Students', 'icon' => 'users', 'permission' => 'students.view', 'section' => 'School', 'children' => [
            ['label' => 'All Students', 'route' => 'students.index', 'permission' => 'students.view'],
            ['label' => 'Admissions', 'route' => 'admissions.index', 'permission' => 'admissions.view'],
            ['label' => 'Parents', 'route' => 'parents.index', 'permission' => 'parents.view'],
        ]],
        ['label' => 'Academics', 'icon' => 'book-open', 'permission' => 'classes.view', 'section' => 'School', 'children' => [
            ['label' => 'Academics Overview', 'route' => 'academics.index', 'permission' => 'academics.view'],
            ['label' => 'Classes & Sections', 'route' => 'classes.index', 'permission' => 'classes.view'],
            ['label' => 'Subjects', 'route' => 'subjects.index', 'permission' => 'subjects.view'],
            ['label' => 'Subject Groups', 'route' => 'academics.groups', 'permission' => 'academics.view'],
            ['label' => 'Syllabus', 'route' => 'academics.syllabus', 'permission' => 'academics.view'],
            ['label' => 'Lesson Plans', 'route' => 'academics.lesson-plans', 'permission' => 'academics.view'],
            ['label' => 'Class Diaries', 'route' => 'academics.diaries', 'permission' => 'academics.view'],
            ['label' => 'Academic Calendar', 'route' => 'academics.calendar', 'permission' => 'academics.view'],
            ['label' => 'Academic Progress', 'route' => 'academics.progress', 'permission' => 'academics.view'],
            ['label' => 'Academic Sessions', 'route' => 'sessions.index', 'permission' => 'sessions.view'],
            ['label' => 'Session Rollover', 'route' => 'rollover.index', 'permission' => 'sessions.manage'],
        ]],
        ['label' => 'Timetable', 'icon' => 'calendar-days', 'permission' => 'timetable.view', 'section' => 'School', 'children' => [
            ['label' => 'Class Timetables', 'route' => 'timetable.index', 'permission' => 'timetable.view'],
            ['label' => 'My Timetable', 'route' => 'timetable.my', 'permission' => 'timetable.view'],
            ['label' => 'Periods', 'route' => 'timetable.periods', 'permission' => 'timetable.view'],
            ['label' => 'Classrooms', 'route' => 'timetable.classrooms', 'permission' => 'timetable.view'],
            ['label' => 'Substitutes', 'route' => 'timetable.substitutes', 'permission' => 'timetable.view'],
        ]],
        ['label' => 'Homework', 'icon' => 'book-open-check', 'permission' => 'homework.view', 'section' => 'School', 'route' => 'homework.index'],
        ['label' => 'Discipline', 'icon' => 'shield-alert', 'permission' => 'discipline.view', 'section' => 'School', 'route' => 'discipline.index'],
        ['label' => 'Teachers', 'icon' => 'graduation-cap', 'permission' => 'teachers.view', 'section' => 'School', 'route' => 'teachers.index'],
        ['label' => 'Employees', 'icon' => 'briefcase', 'permission' => 'employees.view', 'section' => 'School', 'route' => 'employees.index'],
        ['label' => 'Attendance', 'icon' => 'calendar-check', 'permission' => 'attendance.view', 'section' => 'School', 'children' => [
            ['label' => 'Mark Attendance', 'route' => 'attendance.index', 'permission' => 'attendance.view'],
            ['label' => 'Analytics', 'route' => 'attendance.analytics', 'permission' => 'attendance.view'],
            ['label' => 'QR Check-in', 'route' => 'attendance.qr', 'permission' => 'attendance.view'],
            ['label' => 'Corrections', 'route' => 'attendance.corrections', 'permission' => 'attendance.view'],
            ['label' => 'Locks', 'route' => 'attendance.locks', 'permission' => 'attendance.view'],
            ['label' => 'Biometric (not connected)', 'route' => 'attendance.biometric', 'permission' => 'attendance.view'],
            ['label' => 'Staff Attendance', 'route' => 'placeholder.show', 'route_params' => ['module' => 'staff-attendance'], 'permission' => 'attendance.view', 'phase' => 3],
        ]],
        ['label' => 'Fees & Finance', 'icon' => 'wallet', 'permission' => 'fees.view', 'section' => 'School', 'children' => [
            ['label' => 'Fees Overview', 'route' => 'fees.dashboard', 'permission' => 'fees.view'],
            ['label' => 'Fee Heads', 'route' => 'fees.heads.index', 'permission' => 'fees.view'],
            ['label' => 'Fee Structures', 'route' => 'fees.structures.index', 'permission' => 'fees.view'],
            ['label' => 'Fee Demands', 'route' => 'fees.demands.index', 'permission' => 'fees.view'],
            ['label' => 'Payments & Receipts', 'route' => 'fees.payments.index', 'permission' => 'fees.view'],
            ['label' => 'Concessions', 'route' => 'fees.concessions.index', 'permission' => 'fees.view'],
            ['label' => 'Refunds', 'route' => 'fees.refunds.index', 'permission' => 'fees.view'],
            ['label' => 'Fee Reports', 'route' => 'fees.reports.index', 'permission' => 'fees.view'],
            ['label' => 'Parent Fee Portal', 'route' => 'fees.parent-portal', 'permission' => 'fees.view'],
            ['label' => 'Accounting', 'route' => 'accounting.dashboard', 'permission' => 'accounting.view'],
            ['label' => 'Chart of Accounts', 'route' => 'accounting.accounts.index', 'permission' => 'accounting.view'],
            ['label' => 'Journal & Vouchers', 'route' => 'accounting.journals.index', 'permission' => 'accounting.view'],
            ['label' => 'Trial Balance', 'route' => 'accounting.trial-balance', 'permission' => 'accounting.view'],
            ['label' => 'Profit & Loss', 'route' => 'accounting.profit-loss', 'permission' => 'accounting.view'],
            ['label' => 'Balance Sheet', 'route' => 'accounting.balance-sheet', 'permission' => 'accounting.view'],
            ['label' => 'Expenses', 'route' => 'expenses.index', 'permission' => 'accounting.view'],
            ['label' => 'Razorpay Settings', 'route' => 'razorpay.settings', 'permission' => 'fees.manage'],
        ]],
        ['label' => 'Examinations', 'icon' => 'file-text', 'permission' => 'exams.view', 'section' => 'School', 'phase' => 5, 'children' => [
            ['label' => 'Exams', 'route' => 'placeholder.show', 'route_params' => ['module' => 'examinations'], 'permission' => 'exams.view', 'phase' => 5],
            ['label' => 'Report Cards', 'route' => 'placeholder.show', 'route_params' => ['module' => 'report-cards'], 'permission' => 'exams.view', 'phase' => 5],
        ]],
        ['label' => 'Library', 'icon' => 'library', 'permission' => 'library.view', 'section' => 'Operations', 'phase' => 5, 'route' => 'placeholder.show', 'route_params' => ['module' => 'library']],
        ['label' => 'Transport', 'icon' => 'bus', 'permission' => 'transport.view', 'section' => 'Operations', 'phase' => 5, 'route' => 'placeholder.show', 'route_params' => ['module' => 'transport']],
        ['label' => 'Hostel', 'icon' => 'bed-double', 'permission' => 'hostel.view', 'section' => 'Operations', 'phase' => 5, 'route' => 'placeholder.show', 'route_params' => ['module' => 'hostel']],
        ['label' => 'Inventory', 'icon' => 'boxes', 'permission' => 'inventory.view', 'section' => 'Operations', 'phase' => 5, 'route' => 'placeholder.show', 'route_params' => ['module' => 'inventory']],
        ['label' => 'Reports', 'icon' => 'bar-chart-3', 'permission' => 'reports.view', 'section' => 'Insights', 'phase' => 6, 'route' => 'placeholder.show', 'route_params' => ['module' => 'reports']],
        ['label' => 'Users & Roles', 'icon' => 'shield-check', 'permission' => 'users.view', 'section' => 'System', 'children' => [
            ['label' => 'All Users', 'route' => 'users.index', 'permission' => 'users.view'],
            ['label' => 'Roles & Permissions', 'route' => 'roles.index', 'permission' => 'users.manage'],
        ]],
        ['label' => 'Security', 'icon' => 'lock', 'section' => 'System', 'children' => [
            ['label' => 'My Sessions', 'route' => 'security.sessions'],
            ['label' => 'Login History', 'route' => 'security.login-history'],
            ['label' => 'Two-Factor Auth', 'route' => 'security.mfa'],
            ['label' => 'Change Password', 'route' => 'security.password'],
        ]],
        ['label' => 'Settings', 'icon' => 'settings', 'route' => 'settings.index', 'permission' => 'settings.manage', 'section' => 'System'],
        ['label' => 'Design System', 'icon' => 'palette', 'route' => 'design-system', 'permission' => null, 'section' => 'System'],
    ],

    'class_levels' => ['Nursery', 'LKG', 'UKG', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12'],

    'working_days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],

    'currencies' => ['INR' => 'Indian Rupee (INR)', 'USD' => 'US Dollar (USD)', 'EUR' => 'Euro (EUR)', 'GBP' => 'British Pound (GBP)'],

    'date_formats' => ['d-m-Y' => 'DD-MM-YYYY', 'd/m/Y' => 'DD/MM/YYYY', 'Y-m-d' => 'YYYY-MM-DD', 'd M Y' => 'DD Mon YYYY'],

    'timezones' => ['Asia/Kolkata' => 'Asia/Kolkata (IST)', 'Asia/Dubai' => 'Asia/Dubai', 'UTC' => 'UTC'],

    'grading_scales' => ['percentage' => 'Percentage', 'grades' => 'Grades (A–F)', 'gpa' => 'GPA (10-point)'],

    'affiliation_boards' => ['CBSE' => 'CBSE', 'ICSE' => 'ICSE', 'State Board' => 'State Board', 'IB' => 'IB', 'Other' => 'Other'],

    'default_settings' => [
        'currency' => 'INR',
        'date_format' => 'd-m-Y',
        'timezone' => 'Asia/Kolkata',
        'receipt_prefix' => 'RCPT',
        'receipt_next_no' => 1,
        'admission_prefix' => 'ADM',
        'student_id_format' => 'STU-{YEAR}-{SEQ}',
        'employee_id_format' => 'EMP-{YEAR}-{SEQ}',
        'grading_scale' => 'percentage',
        'pass_percentage' => 33,
        'school_start_time' => '08:00',
        'school_end_time' => '15:00',
        'working_days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
        'class_levels' => ['Nursery', 'LKG', 'UKG', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12'],
    ],
];
