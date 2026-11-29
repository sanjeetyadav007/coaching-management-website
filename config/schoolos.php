<?php

return [
    'version' => '1.1.0-phase2',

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
            ['label' => 'Classes & Sections', 'route' => 'classes.index', 'permission' => 'classes.view'],
            ['label' => 'Subjects', 'route' => 'subjects.index', 'permission' => 'subjects.view'],
            ['label' => 'Academic Sessions', 'route' => 'sessions.index', 'permission' => 'sessions.view'],
        ]],
        ['label' => 'Teachers', 'icon' => 'graduation-cap', 'permission' => 'teachers.view', 'section' => 'School', 'route' => 'teachers.index'],
        ['label' => 'Employees', 'icon' => 'briefcase', 'permission' => 'employees.view', 'section' => 'School', 'route' => 'employees.index'],
        ['label' => 'Attendance', 'icon' => 'calendar-check', 'permission' => 'attendance.view', 'section' => 'School', 'phase' => 3, 'children' => [
            ['label' => 'Student Attendance', 'route' => 'placeholder.show', 'route_params' => ['module' => 'attendance'], 'permission' => 'attendance.view', 'phase' => 3],
            ['label' => 'Staff Attendance', 'route' => 'placeholder.show', 'route_params' => ['module' => 'staff-attendance'], 'permission' => 'attendance.view', 'phase' => 3],
        ]],
        ['label' => 'Fees & Finance', 'icon' => 'wallet', 'permission' => 'fees.view', 'section' => 'School', 'phase' => 4, 'children' => [
            ['label' => 'Fee Collection', 'route' => 'placeholder.show', 'route_params' => ['module' => 'fees'], 'permission' => 'fees.view', 'phase' => 4],
            ['label' => 'Accounting', 'route' => 'placeholder.show', 'route_params' => ['module' => 'accounting'], 'permission' => 'fees.view', 'phase' => 4],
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
