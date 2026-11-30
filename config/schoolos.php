<?php

return [
    'version' => '1.6.0-phase7',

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
            ['label' => 'Staff Attendance', 'route' => 'hr.staff-attendance', 'permission' => 'hr.view'],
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
        ['label' => 'Examinations', 'icon' => 'file-text', 'permission' => 'exams.view', 'section' => 'School', 'children' => [
            ['label' => 'Exams', 'route' => 'exams.index', 'permission' => 'exams.view'],
            ['label' => 'Exam Categories', 'route' => 'exams.categories', 'permission' => 'exams.view'],
            ['label' => 'Grading Scales', 'route' => 'exams.grading-scales', 'permission' => 'exams.view'],
            ['label' => 'Result Corrections', 'route' => 'exams.corrections', 'permission' => 'exams.view'],
            ['label' => 'Certificates', 'route' => 'certificates.index', 'permission' => 'certificates.view'],
            ['label' => 'Certificate Templates', 'route' => 'certificates.templates', 'permission' => 'certificates.manage'],
        ]],
        ['label' => 'HR & Payroll', 'icon' => 'briefcase', 'permission' => 'hr.view', 'section' => 'School', 'children' => [
            ['label' => 'HR Overview', 'route' => 'hr.index', 'permission' => 'hr.view'],
            ['label' => 'Designations', 'route' => 'hr.designations', 'permission' => 'hr.view'],
            ['label' => 'Recruitment', 'route' => 'hr.jobs', 'permission' => 'hr.view'],
            ['label' => 'Staff Attendance', 'route' => 'hr.staff-attendance', 'permission' => 'hr.view'],
            ['label' => 'Leave Management', 'route' => 'hr.leaves', 'permission' => 'hr.view'],
            ['label' => 'Appraisals', 'route' => 'hr.appraisals', 'permission' => 'hr.view'],
            ['label' => 'Resignations & Exits', 'route' => 'hr.exits', 'permission' => 'hr.view'],
            ['label' => 'Payroll Runs', 'route' => 'payroll.index', 'permission' => 'payroll.view'],
            ['label' => 'Salary Structures', 'route' => 'payroll.structures', 'permission' => 'payroll.view'],
            ['label' => 'Payroll Report', 'route' => 'payroll.report', 'permission' => 'payroll.view'],
            ['label' => 'Payroll Settings', 'route' => 'payroll.settings', 'permission' => 'payroll.manage'],
        ]],
        ['label' => 'Library', 'icon' => 'library', 'permission' => 'library.view', 'section' => 'Operations', 'children' => [
            ['label' => 'Book Catalogue', 'route' => 'library.index', 'permission' => 'library.view'],
            ['label' => 'Members', 'route' => 'library.members', 'permission' => 'library.view'],
            ['label' => 'Issue & Return', 'route' => 'library.issues', 'permission' => 'library.view'],
            ['label' => 'Reservations', 'route' => 'library.reservations', 'permission' => 'library.view'],
            ['label' => 'Library Reports', 'route' => 'library.reports', 'permission' => 'library.view'],
        ]],
        ['label' => 'Transport', 'icon' => 'bus', 'permission' => 'transport.view', 'section' => 'Operations', 'children' => [
            ['label' => 'Routes', 'route' => 'transport.index', 'permission' => 'transport.view'],
            ['label' => 'Vehicles', 'route' => 'transport.vehicles', 'permission' => 'transport.view'],
            ['label' => 'Drivers', 'route' => 'transport.drivers', 'permission' => 'transport.view'],
            ['label' => 'Transport Attendance', 'route' => 'transport.attendance', 'permission' => 'transport.view'],
            ['label' => 'GPS Tracking (not connected)', 'route' => 'transport.gps', 'permission' => 'transport.view'],
        ]],
        ['label' => 'Hostel', 'icon' => 'bed-double', 'permission' => 'hostel.view', 'section' => 'Operations', 'children' => [
            ['label' => 'Hostels', 'route' => 'hostel.index', 'permission' => 'hostel.view'],
            ['label' => 'Hostel Attendance', 'route' => 'hostel.attendance', 'permission' => 'hostel.view'],
            ['label' => 'Visitors', 'route' => 'hostel.visitors', 'permission' => 'hostel.view'],
            ['label' => 'Maintenance', 'route' => 'hostel.maintenance', 'permission' => 'hostel.view'],
        ]],
        ['label' => 'Inventory', 'icon' => 'boxes', 'permission' => 'inventory.view', 'section' => 'Operations', 'children' => [
            ['label' => 'Stock', 'route' => 'inventory.index', 'permission' => 'inventory.view'],
            ['label' => 'Vendors', 'route' => 'inventory.vendors', 'permission' => 'inventory.view'],
            ['label' => 'Purchase Requests', 'route' => 'inventory.purchase-requests', 'permission' => 'inventory.view'],
            ['label' => 'Purchase Orders', 'route' => 'inventory.purchase-orders', 'permission' => 'inventory.view'],
            ['label' => 'Assets', 'route' => 'inventory.assets', 'permission' => 'inventory.view'],
        ]],
        ['label' => 'Communication', 'icon' => 'message-square', 'permission' => 'communication.view', 'section' => 'Insights', 'children' => [
            ['label' => 'Communication Centre', 'route' => 'communication.index', 'permission' => 'communication.view'],
            ['label' => 'Message Templates', 'route' => 'communication.templates', 'permission' => 'communication.view'],
            ['label' => 'Providers & Channels', 'route' => 'communication.providers', 'permission' => 'communication.view'],
            ['label' => 'Notification Rules', 'route' => 'notification-rules.index', 'permission' => 'communication.view'],
            ['label' => 'Delivery Log', 'route' => 'notification-rules.logs', 'permission' => 'communication.view'],
            ['label' => 'My Notification Preferences', 'route' => 'notification-rules.preferences'],
            ['label' => 'Automation Rules', 'route' => 'automation.index', 'permission' => 'automation.view'],
            ['label' => 'Automation Runs', 'route' => 'automation.runs', 'permission' => 'automation.view'],
        ]],
        ['label' => 'Reports', 'icon' => 'bar-chart-3', 'permission' => 'reports.view', 'section' => 'Insights', 'route' => 'reports.index'],
        ['label' => 'Analytics', 'icon' => 'trending-up', 'permission' => 'analytics.view', 'section' => 'Insights', 'route' => 'analytics.index'],
        ['label' => 'Calendar', 'icon' => 'calendar', 'permission' => 'calendar.view', 'section' => 'Insights', 'route' => 'calendar.index'],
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
        ['label' => 'Integrations', 'icon' => 'plug', 'route' => 'integrations.index', 'permission' => 'settings.view', 'section' => 'System'],
        ['label' => 'Design System', 'icon' => 'palette', 'route' => 'design-system', 'permission' => null, 'section' => 'System'],
    ],

    'class_levels' => ['Nursery', 'LKG', 'UKG', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12'],

    'working_days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],

    'currencies' => ['INR' => 'Indian Rupee (INR)', 'USD' => 'US Dollar (USD)', 'EUR' => 'Euro (EUR)', 'GBP' => 'British Pound (GBP)'],

    'date_formats' => ['d-m-Y' => 'DD-MM-YYYY', 'd/m/Y' => 'DD/MM/YYYY', 'Y-m-d' => 'YYYY-MM-DD', 'd M Y' => 'DD Mon YYYY'],

    'timezones' => ['Asia/Kolkata' => 'Asia/Kolkata (IST)', 'Asia/Dubai' => 'Asia/Dubai', 'UTC' => 'UTC'],

    'grading_scales' => ['percentage' => 'Percentage', 'grades' => 'Grades (A–F)', 'gpa' => 'GPA (10-point)'],

    /*
    | Default grade bands (CBSE-style). These are the fallback used when a
    | school has no grade scale saved in the database; schools manage their
    | own scales under Examinations → Grading Scales. Boundaries live here
    | and in the DB — never hardcoded in controllers or services.
    */
    'grading_bands' => [
        ['min_percentage' => 91, 'max_percentage' => 100, 'grade' => 'A1', 'grade_point' => 10, 'remarks' => 'Outstanding'],
        ['min_percentage' => 81, 'max_percentage' => 90, 'grade' => 'A2', 'grade_point' => 9, 'remarks' => 'Excellent'],
        ['min_percentage' => 71, 'max_percentage' => 80, 'grade' => 'B1', 'grade_point' => 8, 'remarks' => 'Very Good'],
        ['min_percentage' => 61, 'max_percentage' => 70, 'grade' => 'B2', 'grade_point' => 7, 'remarks' => 'Good'],
        ['min_percentage' => 51, 'max_percentage' => 60, 'grade' => 'C1', 'grade_point' => 6, 'remarks' => 'Above Average'],
        ['min_percentage' => 41, 'max_percentage' => 50, 'grade' => 'C2', 'grade_point' => 5, 'remarks' => 'Average'],
        ['min_percentage' => 33, 'max_percentage' => 40, 'grade' => 'D', 'grade_point' => 4, 'remarks' => 'Pass'],
        ['min_percentage' => 0, 'max_percentage' => 32, 'grade' => 'E', 'grade_point' => 0, 'remarks' => 'Needs Improvement'],
    ],

    /*
    | Payroll statutory defaults (paise where money). These are DEFAULTS only:
    | the live values live in SystemSettings, editable by an admin under
    | Payroll Settings. Changing legal rates never requires a code change.
    */
    'payroll' => [
        'pf_rate' => 12, // % of basic
        'esi_rate' => 0.75, // % of gross, up to the threshold below
        'esi_threshold_paise' => 2100000, // ₹21,000 monthly gross
        'professional_tax_paise' => 20000, // ₹200/month
        'standard_deduction_paise' => 5000000, // ₹50,000/year
        // Annual income-tax slabs (new regime style): upto is annual paise, null = no upper limit.
        'tds_slabs' => [
            ['upto' => 30000000, 'rate' => 0],
            ['upto' => 70000000, 'rate' => 5],
            ['upto' => 100000000, 'rate' => 10],
            ['upto' => 120000000, 'rate' => 15],
            ['upto' => 150000000, 'rate' => 20],
            ['upto' => null, 'rate' => 30],
        ],
    ],

    'library' => [
        'loan_days' => 14,
        'fine_per_day_paise' => 500, // ₹5/day
    ],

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
