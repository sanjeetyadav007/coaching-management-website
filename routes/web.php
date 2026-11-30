<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AutomationController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CommunicationController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FeeController;
use App\Http\Controllers\HostelController;
use App\Http\Controllers\HrController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\NotificationRuleController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\RazorpayController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransportController;
use App\Http\Controllers\AcademicsController;
use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\DisciplineController;
use App\Http\Controllers\HomeworkController;
use App\Http\Controllers\RolloverController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClassController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ParentController;
use App\Http\Controllers\PlaceholderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

// Razorpay webhook: public, signature-verified inside the controller.
// CSRF does not apply (Razorpay cannot send a CSRF token).
Route::post('/razorpay/webhook', [RazorpayController::class, 'webhook'])
    ->name('razorpay.webhook')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\EnsurePasswordChanged::class,
    ]);

// Public certificate verification (no login): anyone with a certificate
// number or verification code can check authenticity.
Route::get('/certificates/verify', [\App\Http\Controllers\CertificateController::class, 'verifyForm'])->name('certificates.verify');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt')->middleware('throttle:10,1');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update')->middleware('throttle:5,1');
    Route::get('/mfa/challenge', [AuthController::class, 'showMfaChallenge'])->name('mfa.challenge');
    Route::post('/mfa/challenge', [AuthController::class, 'verifyMfaChallenge'])->name('mfa.challenge.verify')->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard')->middleware('permission:dashboard.view');
    Route::get('/api/v1/dashboard', [DashboardController::class, 'api'])->name('api.dashboard')->middleware('permission:dashboard.view');

    // --- Account security (every signed-in user) ---
    Route::get('/security/sessions', [AuthController::class, 'sessions'])->name('security.sessions');
    Route::delete('/security/sessions/{id}', [AuthController::class, 'revokeSession'])->name('security.sessions.revoke');
    Route::post('/security/sessions/revoke-others', [AuthController::class, 'revokeOtherSessions'])->name('security.sessions.revoke-others');
    Route::get('/security/login-history', [AuthController::class, 'loginHistory'])->name('security.login-history');
    Route::get('/security/mfa', [AuthController::class, 'showMfa'])->name('security.mfa');
    Route::post('/security/mfa/setup', [AuthController::class, 'setupMfa'])->name('security.mfa.setup');
    Route::post('/security/mfa/confirm', [AuthController::class, 'confirmMfa'])->name('security.mfa.confirm');
    Route::post('/security/mfa/disable', [AuthController::class, 'disableMfa'])->name('security.mfa.disable');
    Route::get('/security/mfa/recovery-codes', [AuthController::class, 'showRecoveryCodes'])->name('security.mfa.recovery-codes');
    Route::post('/security/mfa/recovery-codes/regenerate', [AuthController::class, 'regenerateRecoveryCodes'])->name('security.mfa.recovery-codes.regenerate');
    Route::get('/security/password', [AuthController::class, 'showChangePassword'])->name('security.password');
    Route::put('/security/password', [AuthController::class, 'changePassword'])->name('security.password.update');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index')->middleware('permission:settings.view');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update')->middleware('permission:settings.manage');

    // --- Phase 7: Integrations hub (one settings area for every provider) ---
    Route::get('/integrations', [\App\Http\Controllers\IntegrationController::class, 'index'])->name('integrations.index')->middleware('permission:settings.view');
    Route::get('/integrations/errors', [\App\Http\Controllers\IntegrationController::class, 'errors'])->name('integrations.errors')->middleware('permission:settings.view');
    Route::get('/integrations/{key}', [\App\Http\Controllers\IntegrationController::class, 'show'])->name('integrations.show')->middleware('permission:settings.view');

    Route::get('/search', [SearchController::class, 'index'])->name('search');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    // --- Phase 6: Communication centre ---
    Route::middleware('permission:communication.view')->group(function () {
        Route::get('/communication', [CommunicationController::class, 'index'])->name('communication.index');
        Route::get('/communication/templates', [CommunicationController::class, 'templates'])->name('communication.templates');
        Route::get('/communication/providers', [CommunicationController::class, 'providers'])->name('communication.providers');
        Route::get('/communication/{message}', [CommunicationController::class, 'show'])->name('communication.show');
    });
    Route::middleware('permission:communication.create')->group(function () {
        Route::get('/communication-create', [CommunicationController::class, 'create'])->name('communication.create');
        Route::post('/communication', [CommunicationController::class, 'store'])->name('communication.store');
        Route::get('/communication/templates/create', [CommunicationController::class, 'templateCreate'])->name('communication.templates.create');
        Route::post('/communication/templates', [CommunicationController::class, 'templateStore'])->name('communication.templates.store');
    });
    Route::middleware('permission:communication.edit')->group(function () {
        Route::get('/communication/templates/{template}/edit', [CommunicationController::class, 'templateEdit'])->name('communication.templates.edit');
        Route::put('/communication/templates/{template}', [CommunicationController::class, 'templateUpdate'])->name('communication.templates.update');
    });
    Route::middleware('permission:communication.delete')->group(function () {
        Route::delete('/communication/templates/{template}', [CommunicationController::class, 'templateDestroy'])->name('communication.templates.destroy');
    });
    Route::middleware('permission:communication.manage')->group(function () {
        Route::put('/communication/providers', [CommunicationController::class, 'providersUpdate'])->name('communication.providers.update');
        Route::post('/communication/{message}/send-now', [CommunicationController::class, 'sendNow'])->name('communication.send-now');
    });

    // --- Phase 6: Notification rules, preferences & delivery log ---
    Route::middleware('permission:communication.view')->group(function () {
        Route::get('/notification-rules', [NotificationRuleController::class, 'index'])->name('notification-rules.index');
        Route::get('/notification-rules/logs', [NotificationRuleController::class, 'logs'])->name('notification-rules.logs');
    });
    Route::middleware('permission:communication.create')->group(function () {
        Route::get('/notification-rules/create', [NotificationRuleController::class, 'create'])->name('notification-rules.create');
        Route::post('/notification-rules', [NotificationRuleController::class, 'store'])->name('notification-rules.store');
    });
    Route::middleware('permission:communication.edit')->group(function () {
        Route::get('/notification-rules/{rule}/edit', [NotificationRuleController::class, 'edit'])->name('notification-rules.edit');
        Route::put('/notification-rules/{rule}', [NotificationRuleController::class, 'update'])->name('notification-rules.update');
        Route::post('/notification-rules/{rule}/toggle', [NotificationRuleController::class, 'toggle'])->name('notification-rules.toggle');
    });
    Route::middleware('permission:communication.delete')->group(function () {
        Route::delete('/notification-rules/{rule}', [NotificationRuleController::class, 'destroy'])->name('notification-rules.destroy');
    });
    Route::get('/notification-preferences', [NotificationRuleController::class, 'preferences'])->name('notification-rules.preferences');
    Route::put('/notification-preferences', [NotificationRuleController::class, 'preferencesUpdate'])->name('notification-rules.preferences.update');

    // --- Phase 6: Workflow automation ---
    Route::middleware('permission:automation.view')->group(function () {
        Route::get('/automation', [AutomationController::class, 'index'])->name('automation.index');
        Route::get('/automation/runs', [AutomationController::class, 'runs'])->name('automation.runs');
    });
    Route::middleware('permission:automation.create')->group(function () {
        Route::get('/automation/create', [AutomationController::class, 'create'])->name('automation.create');
        Route::post('/automation', [AutomationController::class, 'store'])->name('automation.store');
    });
    Route::middleware('permission:automation.edit')->group(function () {
        Route::get('/automation/{rule}/edit', [AutomationController::class, 'edit'])->name('automation.edit');
        Route::put('/automation/{rule}', [AutomationController::class, 'update'])->name('automation.update');
        Route::post('/automation/{rule}/toggle', [AutomationController::class, 'toggle'])->name('automation.toggle');
    });
    Route::middleware('permission:automation.delete')->group(function () {
        Route::delete('/automation/{rule}', [AutomationController::class, 'destroy'])->name('automation.destroy');
    });
    Route::middleware('permission:automation.manage')->group(function () {
        Route::post('/automation/runs/{run}/retry', [AutomationController::class, 'retry'])->name('automation.runs.retry');
        Route::post('/automation/{rule}/run-now', [AutomationController::class, 'runNow'])->name('automation.run-now');
    });

    // --- Phase 6: Reporting centre & analytics ---
    Route::middleware('permission:reports.view')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/{key}', [ReportController::class, 'show'])->name('reports.show');
    });
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index')->middleware('permission:analytics.view');

    // --- Phase 6: Calendar & events ---
    Route::middleware('permission:calendar.view')->group(function () {
        Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    });
    Route::middleware('permission:calendar.create')->group(function () {
        Route::get('/calendar/create', [CalendarController::class, 'create'])->name('calendar.create');
        Route::post('/calendar', [CalendarController::class, 'store'])->name('calendar.store');
    });
    Route::middleware('permission:calendar.delete')->group(function () {
        Route::delete('/calendar/{event}', [CalendarController::class, 'destroy'])->name('calendar.destroy');
    });

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/design-system', function () {
        return view('design-system.index');
    })->name('design-system');

    // --- Users & roles ---
    Route::middleware('permission:users.view')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
    });
    Route::middleware('permission:users.create')->group(function () {
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
    });
    Route::middleware('permission:users.edit')->group(function () {
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    });
    Route::middleware('permission:users.manage')->group(function () {
        Route::post('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    });

    // --- Students ---
    Route::get('/students/import', [StudentController::class, 'showImport'])->name('students.import')->middleware('permission:students.create');
    Route::post('/students/import', [StudentController::class, 'import'])->name('students.import.store')->middleware('permission:students.create');
    Route::get('/students/import-template', [StudentController::class, 'template'])->name('students.template')->middleware('permission:students.create');
    Route::get('/students/export', [StudentController::class, 'export'])->name('students.export')->middleware('permission:students.export');
    Route::middleware('permission:students.create')->group(function () {
        Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
        Route::post('/students', [StudentController::class, 'store'])->name('students.store');
    });
Route::middleware('permission:students.view')->group(function () {
        Route::get('/students', [StudentController::class, 'index'])->name('students.index');
        Route::get('/students/{student}', [StudentController::class, 'show'])->name('students.show');
        Route::get('/students/{student}/id-card', [StudentController::class, 'idCard'])->name('students.id-card');
        Route::get('/students/{student}/documents/{document}/download', [StudentController::class, 'downloadDocument'])->name('students.documents.download');
    });
    Route::middleware('permission:students.edit')->group(function () {
        Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
        Route::put('/students/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::post('/students/{student}/transfer', [StudentController::class, 'transfer'])->name('students.transfer');
        Route::post('/students/{student}/withdraw', [StudentController::class, 'withdraw'])->name('students.withdraw');
        Route::post('/students/{student}/promote', [StudentController::class, 'promote'])->name('students.promote');
        Route::post('/students/{student}/alumni', [StudentController::class, 'makeAlumni'])->name('students.alumni');
        Route::post('/students/{student}/documents', [StudentController::class, 'storeDocument'])->name('students.documents.store');
        Route::delete('/students/{student}/documents/{document}', [StudentController::class, 'destroyDocument'])->name('students.documents.destroy');
    });
    Route::delete('/students/{student}', [StudentController::class, 'destroy'])->name('students.destroy')->middleware('permission:students.delete');

    // --- Admissions ---
    Route::middleware('permission:admissions.create')->group(function () {
        Route::get('/admissions/create', [AdmissionController::class, 'create'])->name('admissions.create');
        Route::post('/admissions', [AdmissionController::class, 'store'])->name('admissions.store');
    });
Route::middleware('permission:admissions.view')->group(function () {
        Route::get('/admissions', [AdmissionController::class, 'index'])->name('admissions.index');
        Route::get('/admissions/{admission}', [AdmissionController::class, 'show'])->name('admissions.show');
    });
    Route::middleware('permission:admissions.edit')->group(function () {
        Route::get('/admissions/{admission}/edit', [AdmissionController::class, 'edit'])->name('admissions.edit');
        Route::put('/admissions/{admission}', [AdmissionController::class, 'update'])->name('admissions.update');
        Route::post('/admissions/{admission}/follow-ups', [AdmissionController::class, 'storeFollowUp'])->name('admissions.follow-ups.store');
        Route::post('/admissions/{admission}/status', [AdmissionController::class, 'setStatus'])->name('admissions.status');
        Route::post('/admissions/{admission}/assess', [AdmissionController::class, 'assess'])->name('admissions.assess');
        Route::delete('/admissions/{admission}', [AdmissionController::class, 'destroy'])->name('admissions.destroy');
    });
    Route::middleware('permission:admissions.approve')->group(function () {
        Route::post('/admissions/{admission}/approve', [AdmissionController::class, 'approve'])->name('admissions.approve');
        Route::post('/admissions/{admission}/enrol', [AdmissionController::class, 'enrol'])->name('admissions.enrol');
    });

    // --- Parents ---
    Route::middleware('permission:parents.create')->group(function () {
        Route::get('/parents/create', [ParentController::class, 'create'])->name('parents.create');
        Route::post('/parents', [ParentController::class, 'store'])->name('parents.store');
    });
Route::middleware('permission:parents.view')->group(function () {
        Route::get('/parents', [ParentController::class, 'index'])->name('parents.index');
        Route::get('/parents/{parent}', [ParentController::class, 'show'])->name('parents.show');
    });
    Route::middleware('permission:parents.edit')->group(function () {
        Route::get('/parents/{parent}/edit', [ParentController::class, 'edit'])->name('parents.edit');
        Route::put('/parents/{parent}', [ParentController::class, 'update'])->name('parents.update');
        Route::post('/parents/{parent}/link-child', [ParentController::class, 'linkChild'])->name('parents.link-child');
        Route::delete('/parents/{parent}/children/{student}', [ParentController::class, 'unlinkChild'])->name('parents.unlink-child');
    });
    Route::delete('/parents/{parent}', [ParentController::class, 'destroy'])->name('parents.destroy')->middleware('permission:parents.delete');

    // --- Teachers ---
    Route::middleware('permission:teachers.create')->group(function () {
        Route::get('/teachers/create', [TeacherController::class, 'create'])->name('teachers.create');
        Route::post('/teachers', [TeacherController::class, 'store'])->name('teachers.store');
    });
Route::middleware('permission:teachers.view')->group(function () {
        Route::get('/teachers', [TeacherController::class, 'index'])->name('teachers.index');
        Route::get('/teachers/{employee}', [TeacherController::class, 'show'])->name('teachers.show');
    });
    Route::middleware('permission:teachers.edit')->group(function () {
        Route::get('/teachers/{employee}/edit', [TeacherController::class, 'edit'])->name('teachers.edit');
        Route::put('/teachers/{employee}', [TeacherController::class, 'update'])->name('teachers.update');
        Route::get('/teachers/{employee}/assign', [TeacherController::class, 'assignForm'])->name('teachers.assign');
        Route::post('/teachers/{employee}/assign', [TeacherController::class, 'assign'])->name('teachers.assign.store');
        Route::delete('/teachers/{employee}/assignments/{assignment}', [TeacherController::class, 'unassign'])->name('teachers.unassign');
    });
    Route::delete('/teachers/{employee}', [TeacherController::class, 'destroy'])->name('teachers.destroy')->middleware('permission:teachers.delete');

    // --- Employees ---
    Route::middleware('permission:employees.create')->group(function () {
        Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
        Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    });
Route::middleware('permission:employees.view')->group(function () {
        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->name('employees.show');
    });
    Route::middleware('permission:employees.edit')->group(function () {
        Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
        Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    });
    Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy')->middleware('permission:employees.delete');

    // --- Classes, sections, subjects, sessions ---
    Route::middleware('permission:classes.create')->group(function () {
        Route::get('/classes/create', [ClassController::class, 'create'])->name('classes.create');
        Route::post('/classes', [ClassController::class, 'store'])->name('classes.store');
    });
Route::middleware('permission:classes.view')->group(function () {
        Route::get('/classes', [ClassController::class, 'index'])->name('classes.index');
        Route::get('/classes/{class}', [ClassController::class, 'show'])->name('classes.show');
    });
    Route::middleware('permission:classes.edit')->group(function () {
        Route::get('/classes/{class}/edit', [ClassController::class, 'edit'])->name('classes.edit');
        Route::put('/classes/{class}', [ClassController::class, 'update'])->name('classes.update');
        Route::post('/classes/{class}/subjects', [ClassController::class, 'allocateSubject'])->name('classes.subjects.store');
        Route::delete('/classes/{class}/subjects/{subject}', [ClassController::class, 'removeSubject'])->name('classes.subjects.destroy');
        Route::get('/classes/{class}/sections/create', [SectionController::class, 'create'])->name('sections.create');
        Route::post('/classes/{class}/sections', [SectionController::class, 'store'])->name('sections.store');
        Route::get('/classes/{class}/sections/{section}/edit', [SectionController::class, 'edit'])->name('sections.edit');
        Route::put('/classes/{class}/sections/{section}', [SectionController::class, 'update'])->name('sections.update');
        Route::delete('/classes/{class}/sections/{section}', [SectionController::class, 'destroy'])->name('sections.destroy');
    });
    Route::delete('/classes/{class}', [ClassController::class, 'destroy'])->name('classes.destroy')->middleware('permission:classes.delete');

    Route::middleware('permission:subjects.create')->group(function () {
        Route::get('/subjects/create', [SubjectController::class, 'create'])->name('subjects.create');
        Route::post('/subjects', [SubjectController::class, 'store'])->name('subjects.store');
    });
Route::middleware('permission:subjects.view')->group(function () {
        Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');
    });
    Route::middleware('permission:subjects.edit')->group(function () {
        Route::get('/subjects/{subject}/edit', [SubjectController::class, 'edit'])->name('subjects.edit');
        Route::put('/subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
    });
    Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy')->middleware('permission:subjects.delete');

    Route::middleware('permission:sessions.create')->group(function () {
        Route::get('/sessions/create', [SessionController::class, 'create'])->name('sessions.create');
        Route::post('/sessions', [SessionController::class, 'store'])->name('sessions.store');
    });
Route::middleware('permission:sessions.view')->group(function () {
        Route::get('/sessions', [SessionController::class, 'index'])->name('sessions.index');
    });
    Route::middleware('permission:sessions.edit')->group(function () {
        Route::get('/sessions/{session}/edit', [SessionController::class, 'edit'])->name('sessions.edit');
        Route::put('/sessions/{session}', [SessionController::class, 'update'])->name('sessions.update');
    });
    Route::middleware('permission:sessions.manage')->group(function () {
        Route::post('/sessions/{session}/activate', [SessionController::class, 'activate'])->name('sessions.activate');
        Route::post('/sessions/{session}/close', [SessionController::class, 'close'])->name('sessions.close');
    });
    Route::delete('/sessions/{session}', [SessionController::class, 'destroy'])->name('sessions.destroy')->middleware('permission:sessions.delete');


    // --- Phase 3: Academics ---
    Route::middleware('permission:academics.view')->group(function () {
        Route::get('/academics', [AcademicsController::class, 'index'])->name('academics.index');
        Route::get('/academics/groups', [AcademicsController::class, 'groups'])->name('academics.groups');
        Route::get('/academics/syllabus', [AcademicsController::class, 'syllabus'])->name('academics.syllabus');
        Route::get('/academics/objectives', [AcademicsController::class, 'objectives'])->name('academics.objectives');
        Route::get('/academics/lesson-plans', [AcademicsController::class, 'lessonPlans'])->name('academics.lesson-plans');
        Route::get('/academics/diaries', [AcademicsController::class, 'diaries'])->name('academics.diaries');
        Route::get('/academics/calendar', [AcademicsController::class, 'calendar'])->name('academics.calendar');
        Route::get('/academics/progress', [AcademicsController::class, 'progress'])->name('academics.progress');
    });
    Route::middleware('permission:academics.create')->group(function () {
        Route::get('/academics/groups/create', [AcademicsController::class, 'groupForm'])->name('academics.groups.create');
        Route::post('/academics/groups', [AcademicsController::class, 'groupStore'])->name('academics.groups.store');
        Route::get('/academics/chapters/create', [AcademicsController::class, 'chapterForm'])->name('academics.chapters.create');
        Route::post('/academics/chapters', [AcademicsController::class, 'chapterStore'])->name('academics.chapters.store');
        Route::post('/academics/objectives', [AcademicsController::class, 'objectiveStore'])->name('academics.objectives.store');
        Route::get('/academics/lesson-plans/create', [AcademicsController::class, 'lessonPlanForm'])->name('academics.lesson-plans.create');
        Route::post('/academics/lesson-plans', [AcademicsController::class, 'lessonPlanStore'])->name('academics.lesson-plans.store');
        Route::get('/academics/diaries/create', [AcademicsController::class, 'diaryForm'])->name('academics.diaries.create');
        Route::post('/academics/diaries', [AcademicsController::class, 'diaryStore'])->name('academics.diaries.store');
        Route::post('/academics/holidays', [AcademicsController::class, 'holidayStore'])->name('academics.holidays.store');
        Route::post('/academics/progress', [AcademicsController::class, 'progressStore'])->name('academics.progress.store');
    });
    Route::middleware('permission:academics.edit')->group(function () {
        Route::get('/academics/groups/{group}/edit', [AcademicsController::class, 'groupForm'])->name('academics.groups.edit');
        Route::put('/academics/groups/{group}', [AcademicsController::class, 'groupUpdate'])->name('academics.groups.update');
        Route::get('/academics/chapters/{chapter}/edit', [AcademicsController::class, 'chapterForm'])->name('academics.chapters.edit');
        Route::put('/academics/chapters/{chapter}', [AcademicsController::class, 'chapterUpdate'])->name('academics.chapters.update');
        Route::get('/academics/lesson-plans/{plan}/edit', [AcademicsController::class, 'lessonPlanForm'])->name('academics.lesson-plans.edit');
        Route::put('/academics/lesson-plans/{plan}', [AcademicsController::class, 'lessonPlanUpdate'])->name('academics.lesson-plans.update');
        Route::get('/academics/diaries/{diary}/edit', [AcademicsController::class, 'diaryForm'])->name('academics.diaries.edit');
        Route::put('/academics/diaries/{diary}', [AcademicsController::class, 'diaryUpdate'])->name('academics.diaries.update');
    });
    Route::middleware('permission:academics.approve')->group(function () {
        Route::post('/academics/lesson-plans/{plan}/status', [AcademicsController::class, 'lessonPlanStatus'])->name('academics.lesson-plans.status');
    });
    Route::middleware('permission:academics.delete')->group(function () {
        Route::delete('/academics/groups/{group}', [AcademicsController::class, 'groupDestroy'])->name('academics.groups.destroy');
        Route::delete('/academics/chapters/{chapter}', [AcademicsController::class, 'chapterDestroy'])->name('academics.chapters.destroy');
        Route::delete('/academics/objectives/{objective}', [AcademicsController::class, 'objectiveDestroy'])->name('academics.objectives.destroy');
        Route::delete('/academics/lesson-plans/{plan}', [AcademicsController::class, 'lessonPlanDestroy'])->name('academics.lesson-plans.destroy');
        Route::delete('/academics/diaries/{diary}', [AcademicsController::class, 'diaryDestroy'])->name('academics.diaries.destroy');
        Route::delete('/academics/holidays/{holiday}', [AcademicsController::class, 'holidayDestroy'])->name('academics.holidays.destroy');
    });

    // --- Phase 3: Timetable ---
    Route::middleware('permission:timetable.view')->group(function () {
        Route::get('/timetable', [TimetableController::class, 'index'])->name('timetable.index');
        Route::get('/timetable/my', [TimetableController::class, 'myTimetable'])->name('timetable.my');
        Route::get('/timetable/printable', [TimetableController::class, 'printable'])->name('timetable.printable');
        Route::get('/timetable/periods', [TimetableController::class, 'periods'])->name('timetable.periods');
        Route::get('/timetable/classrooms', [TimetableController::class, 'classrooms'])->name('timetable.classrooms');
        Route::get('/timetable/substitutes', [TimetableController::class, 'substitutes'])->name('timetable.substitutes');
    });
    Route::middleware('permission:timetable.create')->group(function () {
        Route::get('/timetable/entries/create', [TimetableController::class, 'entryForm'])->name('timetable.entries.create');
        Route::post('/timetable/entries', [TimetableController::class, 'entryStore'])->name('timetable.entries.store');
        Route::post('/timetable/periods', [TimetableController::class, 'periodStore'])->name('timetable.periods.store');
        Route::post('/timetable/classrooms', [TimetableController::class, 'classroomStore'])->name('timetable.classrooms.store');
        Route::post('/timetable/substitutes', [TimetableController::class, 'substituteStore'])->name('timetable.substitutes.store');
    });
    Route::middleware('permission:timetable.edit')->group(function () {
        Route::get('/timetable/entries/{entry}/edit', [TimetableController::class, 'entryForm'])->name('timetable.entries.edit');
        Route::put('/timetable/entries/{entry}', [TimetableController::class, 'entryUpdate'])->name('timetable.entries.update');
        Route::post('/timetable/substitutes/{substitute}/status', [TimetableController::class, 'substituteStatus'])->name('timetable.substitutes.status');
    });
    Route::middleware('permission:timetable.manage')->group(function () {
        Route::post('/timetable/publish', [TimetableController::class, 'publish'])->name('timetable.publish');
    });
    Route::middleware('permission:timetable.delete')->group(function () {
        Route::delete('/timetable/entries/{entry}', [TimetableController::class, 'entryDestroy'])->name('timetable.entries.destroy');
        Route::delete('/timetable/periods/{period}', [TimetableController::class, 'periodDestroy'])->name('timetable.periods.destroy');
        Route::delete('/timetable/classrooms/{room}', [TimetableController::class, 'classroomDestroy'])->name('timetable.classrooms.destroy');
    });

    // --- Phase 3: Attendance ---
    Route::middleware('permission:attendance.view')->group(function () {
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/analytics', [AttendanceController::class, 'analytics'])->name('attendance.analytics');
        Route::get('/attendance/student/{student}', [AttendanceController::class, 'student'])->name('attendance.student');
        Route::get('/attendance/export', [AttendanceController::class, 'export'])->name('attendance.export');
        Route::get('/attendance/qr', [AttendanceController::class, 'qrForm'])->name('attendance.qr');
        Route::get('/attendance/corrections', [AttendanceController::class, 'corrections'])->name('attendance.corrections');
        Route::get('/attendance/locks', [AttendanceController::class, 'locks'])->name('attendance.locks');
        Route::get('/attendance/biometric', [AttendanceController::class, 'biometric'])->name('attendance.biometric');
    });
    Route::middleware('permission:attendance.create')->group(function () {
        Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::post('/attendance/qr', [AttendanceController::class, 'qrStore'])->name('attendance.qr.store');
        Route::post('/attendance/corrections', [AttendanceController::class, 'correctionStore'])->name('attendance.corrections.store');
        Route::post('/attendance/biometric/consents', [AttendanceController::class, 'consentStore'])->name('attendance.biometric.consents.store');
    });
    Route::middleware('permission:attendance.approve')->group(function () {
        Route::post('/attendance/corrections/{correction}/review', [AttendanceController::class, 'correctionReview'])->name('attendance.corrections.review');
    });
    Route::middleware('permission:attendance.manage')->group(function () {
        Route::post('/attendance/locks', [AttendanceController::class, 'lockStore'])->name('attendance.locks.store');
        Route::delete('/attendance/locks/{lock}', [AttendanceController::class, 'lockDestroy'])->name('attendance.locks.destroy');
        Route::post('/attendance/biometric/settings', [AttendanceController::class, 'biometricSettings'])->name('attendance.biometric.settings');
    });

    // --- Phase 3: Homework ---
    Route::middleware('permission:homework.view')->group(function () {
        Route::get('/homework', [HomeworkController::class, 'index'])->name('homework.index');
        Route::get('/homework/{homework}', [HomeworkController::class, 'show'])->name('homework.show');
        Route::get('/homework/{homework}/attachment', [HomeworkController::class, 'downloadAttachment'])->name('homework.attachment.download');
        Route::get('/homework/submissions/{submission}/attachment', [HomeworkController::class, 'downloadSubmission'])->name('homework.submission.download');
    });
    Route::middleware('permission:homework.create')->group(function () {
        Route::get('/homework-create', [HomeworkController::class, 'create'])->name('homework.create');
        Route::post('/homework', [HomeworkController::class, 'store'])->name('homework.store');
    });
    Route::middleware('permission:homework.edit')->group(function () {
        Route::get('/homework/{homework}/edit', [HomeworkController::class, 'edit'])->name('homework.edit');
        Route::put('/homework/{homework}', [HomeworkController::class, 'update'])->name('homework.update');
        Route::post('/homework/submissions/{submission}/grade', [HomeworkController::class, 'grade'])->name('homework.grade');
    });
    Route::delete('/homework/{homework}', [HomeworkController::class, 'destroy'])->name('homework.destroy')->middleware('permission:homework.delete');
    Route::post('/homework/{homework}/submit', [HomeworkController::class, 'submit'])->name('homework.submit')->middleware('permission:homework.create');

    // --- Phase 3: Discipline ---
    Route::middleware('permission:discipline.view')->group(function () {
        Route::get('/discipline', [DisciplineController::class, 'index'])->name('discipline.index');
        Route::get('/discipline/{record}', [DisciplineController::class, 'show'])->name('discipline.show');
    });
    Route::middleware('permission:discipline.create')->group(function () {
        Route::get('/discipline-create', [DisciplineController::class, 'create'])->name('discipline.create');
        Route::post('/discipline', [DisciplineController::class, 'store'])->name('discipline.store');
    });
    Route::middleware('permission:discipline.edit')->group(function () {
        Route::put('/discipline/{record}', [DisciplineController::class, 'update'])->name('discipline.update');
        Route::post('/discipline/{record}/status', [DisciplineController::class, 'setStatus'])->name('discipline.status');
        Route::post('/discipline/{record}/notify-parent', [DisciplineController::class, 'notifyParent'])->name('discipline.notify');
        Route::post('/discipline/{record}/follow-ups', [DisciplineController::class, 'followUpStore'])->name('discipline.follow-ups.store');
        Route::post('/discipline/follow-ups/{followUp}/done', [DisciplineController::class, 'followUpDone'])->name('discipline.follow-ups.done');
        Route::post('/discipline/{record}/counselling', [DisciplineController::class, 'counsellingStore'])->name('discipline.counselling.store');
    });

    // --- Phase 3: Session rollover ---
    Route::middleware('permission:sessions.manage')->group(function () {
        Route::get('/rollover', [RolloverController::class, 'index'])->name('rollover.index');
        Route::get('/rollover/create', [RolloverController::class, 'create'])->name('rollover.create');
        Route::post('/rollover', [RolloverController::class, 'store'])->name('rollover.store');
        Route::get('/rollover/{run}', [RolloverController::class, 'show'])->name('rollover.show');
    });

    // --- Phase 4: Fees & Finance ---
    // Literal /create routes register BEFORE /{id} show routes (route order matters).
    Route::middleware('permission:fees.create')->group(function () {
        Route::get('/fees/structures/create', [FeeController::class, 'structureForm'])->name('fees.structures.create');
        Route::get('/fees/payments/create', [FeeController::class, 'paymentForm'])->name('fees.payments.create');
        Route::get('/fees/generate', [FeeController::class, 'generateForm'])->name('fees.generate.form');
    });
    Route::middleware('permission:fees.view')->group(function () {
        Route::get('/fees', [FeeController::class, 'dashboard'])->name('fees.dashboard');
        Route::get('/fees/heads', [FeeController::class, 'heads'])->name('fees.heads.index');
        Route::get('/fees/structures', [FeeController::class, 'structures'])->name('fees.structures.index');
        Route::get('/fees/demands', [FeeController::class, 'demands'])->name('fees.demands.index');
        Route::get('/fees/demands/{demand}', [FeeController::class, 'demandShow'])->name('fees.demands.show');
        Route::get('/fees/payments', [FeeController::class, 'payments'])->name('fees.payments.index');
        Route::get('/fees/payments/{payment}', [FeeController::class, 'paymentShow'])->name('fees.payments.show');
        Route::get('/fees/payments/{payment}/receipt.pdf', [FeeController::class, 'receiptPdf'])->name('fees.payments.receipt-pdf');
        Route::get('/fees/payments/{payment}/receipt', [FeeController::class, 'receiptPrint'])->name('fees.payments.receipt-print');
        Route::get('/fees/ledger/{student}', [FeeController::class, 'ledger'])->name('fees.ledger');
        Route::get('/fees/concessions', [FeeController::class, 'concessions'])->name('fees.concessions.index');
        Route::get('/fees/refunds', [FeeController::class, 'refunds'])->name('fees.refunds.index');
        Route::get('/fees/reports', [FeeController::class, 'reports'])->name('fees.reports.index');
        Route::get('/fees/parent-portal', [FeeController::class, 'parentPortal'])->name('fees.parent-portal');
        Route::get('/fees/razorpay/reconciliation', [RazorpayController::class, 'reconciliation'])->name('razorpay.reconciliation');
    });
    Route::middleware('permission:fees.create')->group(function () {
        Route::post('/fees/structures', [FeeController::class, 'structureStore'])->name('fees.structures.store');
        Route::post('/fees/payments', [FeeController::class, 'paymentStore'])->name('fees.payments.store');
        Route::post('/fees/concessions', [FeeController::class, 'concessionStore'])->name('fees.concessions.store');
        Route::post('/fees/generate', [FeeController::class, 'generate'])->name('fees.generate');
    });
    Route::middleware('permission:fees.edit')->group(function () {
        Route::post('/fees/heads', [FeeController::class, 'headStore'])->name('fees.heads.store');
        Route::put('/fees/heads/{head}', [FeeController::class, 'headUpdate'])->name('fees.heads.update');
        Route::get('/fees/structures/{structure}/edit', [FeeController::class, 'structureForm'])->name('fees.structures.edit');
        Route::put('/fees/structures/{structure}', [FeeController::class, 'structureUpdate'])->name('fees.structures.update');
        Route::post('/fees/demands/{demand}/waive', [FeeController::class, 'demandWaive'])->name('fees.demands.waive');
        Route::post('/fees/demands/{demand}/cancel', [FeeController::class, 'demandCancel'])->name('fees.demands.cancel');
        Route::post('/fees/payments/{payment}/verify', [FeeController::class, 'paymentVerify'])->name('fees.payments.verify');
        Route::post('/fees/payments/{payment}/cancel', [FeeController::class, 'paymentCancel'])->name('fees.payments.cancel');
        Route::post('/fees/payments/{payment}/apply-advance', [FeeController::class, 'paymentApplyAdvance'])->name('fees.payments.apply-advance');
        Route::post('/fees/payments/{payment}/refunds', [FeeController::class, 'refundStore'])->name('fees.refunds.store');
        Route::post('/fees/late-fees/apply', [FeeController::class, 'applyLateFees'])->name('fees.late-fees.apply');
        Route::post('/fees/reminders', [FeeController::class, 'sendReminders'])->name('fees.reminders');
    });
    Route::middleware('permission:fees.approve')->group(function () {
        Route::post('/fees/concessions/{concession}/approve', [FeeController::class, 'concessionApprove'])->name('fees.concessions.approve');
        Route::post('/fees/concessions/{concession}/reject', [FeeController::class, 'concessionReject'])->name('fees.concessions.reject');
        Route::post('/fees/refunds/{refund}/process', [FeeController::class, 'refundProcess'])->name('fees.refunds.process');
    });
    Route::middleware('permission:fees.delete')->group(function () {
        Route::delete('/fees/heads/{head}', [FeeController::class, 'headDestroy'])->name('fees.heads.destroy');
        Route::delete('/fees/structures/{structure}', [FeeController::class, 'structureDestroy'])->name('fees.structures.destroy');
    });
    Route::middleware('permission:fees.view')->group(function () {
        Route::post('/fees/razorpay/orders', [RazorpayController::class, 'createOrder'])->name('razorpay.orders.store');
        Route::post('/fees/razorpay/callback', [RazorpayController::class, 'callback'])->name('razorpay.callback');
    });
    Route::middleware('permission:fees.manage')->group(function () {
        Route::get('/fees/razorpay/settings', [RazorpayController::class, 'settings'])->name('razorpay.settings');
        Route::put('/fees/razorpay/settings', [RazorpayController::class, 'settingsUpdate'])->name('razorpay.settings.update');
    });

    // --- Phase 4: Accounting ---
    Route::middleware('permission:accounting.create')->group(function () {
        Route::get('/accounting/journals/create', [AccountingController::class, 'journalForm'])->name('accounting.journals.create');
    });
    Route::middleware('permission:accounting.view')->group(function () {
        Route::get('/accounting', [AccountingController::class, 'dashboard'])->name('accounting.dashboard');
        Route::get('/accounting/accounts', [AccountingController::class, 'accounts'])->name('accounting.accounts.index');
        Route::get('/accounting/journals', [AccountingController::class, 'journals'])->name('accounting.journals.index');
        Route::get('/accounting/journals/{entry}', [AccountingController::class, 'journalShow'])->name('accounting.journals.show');
        Route::get('/accounting/ledger', [AccountingController::class, 'generalLedger'])->name('accounting.ledger');
        Route::get('/accounting/ledger/{account}', [AccountingController::class, 'generalLedger'])->name('accounting.ledger.account');
        Route::get('/accounting/trial-balance', [AccountingController::class, 'trialBalance'])->name('accounting.trial-balance');
        Route::get('/accounting/profit-loss', [AccountingController::class, 'profitLoss'])->name('accounting.profit-loss');
        Route::get('/accounting/balance-sheet', [AccountingController::class, 'balanceSheet'])->name('accounting.balance-sheet');
        Route::get('/accounting/cash-flow', [AccountingController::class, 'cashFlow'])->name('accounting.cash-flow');
        Route::get('/accounting/reconciliations', [AccountingController::class, 'reconciliations'])->name('accounting.reconciliations.index');
    });
    Route::middleware('permission:accounting.create')->group(function () {
        Route::post('/accounting/accounts', [AccountingController::class, 'accountStore'])->name('accounting.accounts.store');
        Route::post('/accounting/journals', [AccountingController::class, 'journalStore'])->name('accounting.journals.store');
        Route::post('/accounting/reconciliations', [AccountingController::class, 'reconciliationStore'])->name('accounting.reconciliations.store');
    });
    Route::middleware('permission:accounting.edit')->group(function () {
        Route::put('/accounting/accounts/{account}', [AccountingController::class, 'accountUpdate'])->name('accounting.accounts.update');
    });

    // --- Phase 4: Expenses ---
    Route::middleware('permission:accounting.view')->group(function () {
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::get('/expenses/{expense}', [ExpenseController::class, 'show'])->name('expenses.show');
        Route::get('/expenses/{expense}/attachment', [ExpenseController::class, 'downloadAttachment'])->name('expenses.attachment.download');
    });
    Route::middleware('permission:accounting.create')->group(function () {
        Route::get('/expenses-create', [ExpenseController::class, 'create'])->name('expenses.create');
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    });
    Route::middleware('permission:accounting.approve')->group(function () {
        Route::post('/expenses/{expense}/approve', [ExpenseController::class, 'approve'])->name('expenses.approve');
        Route::post('/expenses/{expense}/reject', [ExpenseController::class, 'reject'])->name('expenses.reject');
    });
    Route::middleware('permission:accounting.edit')->group(function () {
        Route::post('/expenses/{expense}/pay', [ExpenseController::class, 'pay'])->name('expenses.pay');
    });

    // --- Phase 5: Examinations ---
    Route::middleware('permission:exams.view')->group(function () {
        Route::get('/exams', [ExamController::class, 'index'])->name('exams.index');
        Route::get('/exams/categories', [ExamController::class, 'categories'])->name('exams.categories');
        Route::get('/exams/grading-scales', [ExamController::class, 'gradingScales'])->name('exams.grading-scales');
        Route::get('/exams/corrections', [ExamController::class, 'correctionsIndex'])->name('exams.corrections');
        Route::get('/exams/{exam}', [ExamController::class, 'show'])->name('exams.show');
        Route::get('/exams/{exam}/results', [ExamController::class, 'results'])->name('exams.results');
        Route::get('/exams/{exam}/report-card/{student}', [ExamController::class, 'reportCard'])->name('exams.report-card');
        Route::get('/exams/{exam}/report-card/{student}/pdf', [ExamController::class, 'reportCardPdf'])->name('exams.report-card.pdf');
        Route::get('/exams/{exam}/subjects/{subject}/marks', [ExamController::class, 'marksForm'])->name('exams.marks.form');
    });
    Route::middleware('permission:exams.create')->group(function () {
        Route::get('/exams-create', [ExamController::class, 'create'])->name('exams.create');
        Route::post('/exams', [ExamController::class, 'store'])->name('exams.store');
        Route::post('/exams/categories', [ExamController::class, 'categoryStore'])->name('exams.categories.store');
        Route::post('/exams/grading-scales', [ExamController::class, 'gradingScaleStore'])->name('exams.grading-scales.store');
        Route::get('/exams/{exam}/subjects/create', [ExamController::class, 'subjectForm'])->name('exams.subjects.create');
        Route::post('/exams/{exam}/subjects', [ExamController::class, 'subjectStore'])->name('exams.subjects.store');
        Route::post('/exams/{exam}/subjects/{subject}/marks', [ExamController::class, 'marksStore'])->name('exams.marks.store');
        Route::post('/exams/{exam}/corrections', [ExamController::class, 'correctionStore'])->name('exams.corrections.store');
    });
    Route::middleware('permission:exams.edit')->group(function () {
        Route::get('/exams/{exam}/edit', [ExamController::class, 'edit'])->name('exams.edit');
        Route::put('/exams/{exam}', [ExamController::class, 'update'])->name('exams.update');
        Route::post('/exams/{exam}/subjects/{subject}/verify-marks', [ExamController::class, 'marksVerify'])->name('exams.marks.verify');
    });
    Route::middleware('permission:exams.approve')->group(function () {
        Route::post('/exams/{exam}/publish', [ExamController::class, 'publish'])->name('exams.publish');
        Route::post('/exams/{exam}/corrections/{correction}/review', [ExamController::class, 'correctionReview'])->name('exams.corrections.review');
        Route::post('/exams/grading-scales/{scale}/default', [ExamController::class, 'gradingScaleDefault'])->name('exams.grading-scales.default');
    });
    Route::middleware('permission:exams.delete')->group(function () {
        Route::delete('/exams/{exam}', [ExamController::class, 'destroy'])->name('exams.destroy');
        Route::delete('/exams/{exam}/subjects/{subject}', [ExamController::class, 'subjectDestroy'])->name('exams.subjects.destroy');
    });

    // --- Phase 5: HR ---
    Route::middleware('permission:hr.view')->group(function () {
        Route::get('/hr', [HrController::class, 'index'])->name('hr.index');
        Route::get('/hr/designations', [HrController::class, 'designations'])->name('hr.designations');
        Route::get('/hr/jobs', [HrController::class, 'jobs'])->name('hr.jobs');
        Route::get('/hr/jobs/{job}', [HrController::class, 'jobShow'])->name('hr.jobs.show');
        Route::get('/hr/staff-attendance', [HrController::class, 'staffAttendance'])->name('hr.staff-attendance');
        Route::get('/hr/leaves', [HrController::class, 'leaves'])->name('hr.leaves');
        Route::get('/hr/leaves/{employee}/balances', [HrController::class, 'leaveBalances'])->name('hr.leave-balances');
        Route::get('/hr/appraisals', [HrController::class, 'appraisals'])->name('hr.appraisals');
        Route::get('/hr/exits', [HrController::class, 'exits'])->name('hr.exits');
        Route::get('/hr/employees/{employee}/contracts', [HrController::class, 'contracts'])->name('hr.contracts');
    });
    Route::middleware('permission:hr.create')->group(function () {
        Route::post('/hr/designations', [HrController::class, 'designationStore'])->name('hr.designations.store');
        Route::post('/hr/jobs', [HrController::class, 'jobStore'])->name('hr.jobs.store');
        Route::post('/hr/jobs/{job}/applications', [HrController::class, 'applicationStore'])->name('hr.applications.store');
        Route::post('/hr/applications/{application}/interviews', [HrController::class, 'interviewStore'])->name('hr.interviews.store');
        Route::post('/hr/employees/{employee}/contracts', [HrController::class, 'contractStore'])->name('hr.contracts.store');
        Route::post('/hr/staff-attendance', [HrController::class, 'staffAttendanceStore'])->name('hr.staff-attendance.store');
        Route::post('/hr/leaves', [HrController::class, 'leaveStore'])->name('hr.leaves.store');
        Route::post('/hr/leave-types', [HrController::class, 'leaveTypeStore'])->name('hr.leave-types.store');
        Route::post('/hr/appraisals', [HrController::class, 'appraisalStore'])->name('hr.appraisals.store');
        Route::post('/hr/exits', [HrController::class, 'exitStore'])->name('hr.exits.store');
    });
    Route::middleware('permission:hr.edit')->group(function () {
        Route::post('/hr/applications/{application}/status', [HrController::class, 'applicationStatus'])->name('hr.applications.status');
        Route::post('/hr/interviews/{interview}/status', [HrController::class, 'interviewStatus'])->name('hr.interviews.status');
    });
    Route::middleware('permission:hr.approve')->group(function () {
        Route::post('/hr/leaves/{leave}/review', [HrController::class, 'leaveReview'])->name('hr.leaves.review');
        Route::post('/hr/exits/{exit}/review', [HrController::class, 'exitReview'])->name('hr.exits.review');
    });

    // --- Phase 5: Payroll ---
    Route::middleware('permission:payroll.view')->group(function () {
        Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
        Route::get('/payroll/runs/{run}', [PayrollController::class, 'show'])->name('payroll.runs.show');
        Route::get('/payroll/items/{item}', [PayrollController::class, 'payslip'])->name('payroll.payslip');
        Route::get('/payroll/items/{item}/pdf', [PayrollController::class, 'payslipPdf'])->name('payroll.payslip.pdf');
        Route::get('/payroll/structures', [PayrollController::class, 'structures'])->name('payroll.structures');
        Route::get('/payroll/report', [PayrollController::class, 'report'])->name('payroll.report');
        Route::get('/payroll/employees/{employee}/history', [PayrollController::class, 'history'])->name('payroll.history');
    });
    Route::middleware('permission:payroll.create')->group(function () {
        Route::post('/payroll/runs', [PayrollController::class, 'store'])->name('payroll.runs.store');
        Route::post('/payroll/runs/{run}/process', [PayrollController::class, 'process'])->name('payroll.runs.process');
        Route::post('/payroll/structures', [PayrollController::class, 'structureStore'])->name('payroll.structures.store');
        Route::post('/payroll/structures/{structure}/components', [PayrollController::class, 'componentStore'])->name('payroll.components.store');
    });
    Route::middleware('permission:payroll.approve')->group(function () {
        Route::post('/payroll/runs/{run}/approve', [PayrollController::class, 'approve'])->name('payroll.runs.approve');
        Route::post('/payroll/runs/{run}/mark-paid', [PayrollController::class, 'markPaid'])->name('payroll.runs.mark-paid');
    });
    Route::middleware('permission:payroll.manage')->group(function () {
        Route::get('/payroll/settings', [PayrollController::class, 'settings'])->name('payroll.settings');
        Route::put('/payroll/settings', [PayrollController::class, 'settingsUpdate'])->name('payroll.settings.update');
    });
    Route::middleware('permission:payroll.delete')->group(function () {
        Route::delete('/payroll/components/{component}', [PayrollController::class, 'componentDestroy'])->name('payroll.components.destroy');
    });

    // --- Phase 5: Transport ---
    Route::middleware('permission:transport.view')->group(function () {
        Route::get('/transport', [TransportController::class, 'index'])->name('transport.index');
        Route::get('/transport/routes/{route}', [TransportController::class, 'routeShow'])->name('transport.routes.show');
        Route::get('/transport/vehicles', [TransportController::class, 'vehicles'])->name('transport.vehicles');
        Route::get('/transport/vehicles/{vehicle}', [TransportController::class, 'vehicleShow'])->name('transport.vehicles.show');
        Route::get('/transport/drivers', [TransportController::class, 'drivers'])->name('transport.drivers');
        Route::get('/transport/attendance', [TransportController::class, 'attendance'])->name('transport.attendance');
        Route::get('/transport/gps', [TransportController::class, 'gps'])->name('transport.gps');
    });
    Route::middleware('permission:transport.create')->group(function () {
        Route::post('/transport/routes', [TransportController::class, 'routeStore'])->name('transport.routes.store');
        Route::post('/transport/routes/{route}/stops', [TransportController::class, 'stopStore'])->name('transport.stops.store');
        Route::post('/transport/allocate', [TransportController::class, 'allocate'])->name('transport.allocate');
        Route::post('/transport/vehicles', [TransportController::class, 'vehicleStore'])->name('transport.vehicles.store');
        Route::post('/transport/vehicles/{vehicle}/maintenance', [TransportController::class, 'maintenanceStore'])->name('transport.maintenance.store');
        Route::post('/transport/vehicles/{vehicle}/fuel', [TransportController::class, 'fuelStore'])->name('transport.fuel.store');
        Route::post('/transport/vehicles/{vehicle}/insurance', [TransportController::class, 'insuranceStore'])->name('transport.insurance.store');
        Route::post('/transport/drivers', [TransportController::class, 'driverStore'])->name('transport.drivers.store');
        Route::post('/transport/attendance', [TransportController::class, 'attendanceStore'])->name('transport.attendance.store');
    });
    Route::middleware('permission:transport.edit')->group(function () {
        Route::post('/transport/allocations/{allocation}/deallocate', [TransportController::class, 'deallocate'])->name('transport.allocations.deallocate');
        Route::post('/transport/gps', [TransportController::class, 'gpsUpdate'])->name('transport.gps.update');
    });

    // --- Phase 5: Library ---
    Route::middleware('permission:library.view')->group(function () {
        Route::get('/library', [LibraryController::class, 'index'])->name('library.index');
        Route::get('/library/books/{book}', [LibraryController::class, 'bookShow'])->name('library.books.show');
        Route::get('/library/members', [LibraryController::class, 'members'])->name('library.members');
        Route::get('/library/issues', [LibraryController::class, 'issues'])->name('library.issues');
        Route::get('/library/reservations', [LibraryController::class, 'reservations'])->name('library.reservations');
        Route::get('/library/reports', [LibraryController::class, 'reports'])->name('library.reports');
    });
    Route::middleware('permission:library.create')->group(function () {
        Route::post('/library/books', [LibraryController::class, 'bookStore'])->name('library.books.store');
        Route::post('/library/categories', [LibraryController::class, 'categoryStore'])->name('library.categories.store');
        Route::post('/library/members', [LibraryController::class, 'memberStore'])->name('library.members.store');
        Route::post('/library/issues', [LibraryController::class, 'issueStore'])->name('library.issues.store');
        Route::post('/library/reservations', [LibraryController::class, 'reservationStore'])->name('library.reservations.store');
    });
    Route::middleware('permission:library.edit')->group(function () {
        Route::post('/library/issues/{issue}/return', [LibraryController::class, 'returnBook'])->name('library.issues.return');
        Route::post('/library/issues/{issue}/renew', [LibraryController::class, 'renew'])->name('library.issues.renew');
        Route::post('/library/reservations/{reservation}/status', [LibraryController::class, 'reservationStatus'])->name('library.reservations.status');
    });

    // --- Phase 5: Hostel ---
    Route::middleware('permission:hostel.view')->group(function () {
        Route::get('/hostel', [HostelController::class, 'index'])->name('hostel.index');
        Route::get('/hostel/{hostel}', [HostelController::class, 'show'])->name('hostel.show');
        Route::get('/hostel/{hostel}/allocate', [HostelController::class, 'allocateForm'])->name('hostel.allocate.form');
        Route::get('/hostel/attendance/list', [HostelController::class, 'attendance'])->name('hostel.attendance');
        Route::get('/hostel/visitors/list', [HostelController::class, 'visitors'])->name('hostel.visitors');
        Route::get('/hostel/maintenance/list', [HostelController::class, 'maintenance'])->name('hostel.maintenance');
    });
    Route::middleware('permission:hostel.create')->group(function () {
        Route::post('/hostel', [HostelController::class, 'store'])->name('hostel.store');
        Route::post('/hostel/{hostel}/rooms', [HostelController::class, 'roomStore'])->name('hostel.rooms.store');
        Route::post('/hostel/{hostel}/allocate', [HostelController::class, 'allocate'])->name('hostel.allocate');
        Route::post('/hostel/attendance', [HostelController::class, 'attendanceStore'])->name('hostel.attendance.store');
        Route::post('/hostel/visitors', [HostelController::class, 'visitorStore'])->name('hostel.visitors.store');
        Route::post('/hostel/maintenance', [HostelController::class, 'maintenanceStore'])->name('hostel.maintenance.store');
    });
    Route::middleware('permission:hostel.edit')->group(function () {
        Route::post('/hostel/allocations/{allocation}/vacate', [HostelController::class, 'vacate'])->name('hostel.allocations.vacate');
        Route::post('/hostel/maintenance/{maintenance}/status', [HostelController::class, 'maintenanceStatus'])->name('hostel.maintenance.status');
    });

    // --- Phase 5: Inventory ---
    Route::middleware('permission:inventory.view')->group(function () {
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('/inventory/items/{item}', [InventoryController::class, 'itemShow'])->name('inventory.items.show');
        Route::get('/inventory/vendors', [InventoryController::class, 'vendors'])->name('inventory.vendors');
        Route::get('/inventory/purchase-requests', [InventoryController::class, 'purchaseRequests'])->name('inventory.purchase-requests');
        Route::get('/inventory/purchase-orders', [InventoryController::class, 'purchaseOrders'])->name('inventory.purchase-orders');
        Route::get('/inventory/assets', [InventoryController::class, 'assets'])->name('inventory.assets');
    });
    Route::middleware('permission:inventory.create')->group(function () {
        Route::post('/inventory/items', [InventoryController::class, 'itemStore'])->name('inventory.items.store');
        Route::post('/inventory/categories', [InventoryController::class, 'categoryStore'])->name('inventory.categories.store');
        Route::post('/inventory/vendors', [InventoryController::class, 'vendorStore'])->name('inventory.vendors.store');
        Route::post('/inventory/purchase-requests', [InventoryController::class, 'purchaseRequestStore'])->name('inventory.purchase-requests.store');
        Route::post('/inventory/purchase-orders', [InventoryController::class, 'purchaseOrderStore'])->name('inventory.purchase-orders.store');
        Route::post('/inventory/assets', [InventoryController::class, 'assetStore'])->name('inventory.assets.store');
    });
    Route::middleware('permission:inventory.edit')->group(function () {
        Route::post('/inventory/items/{item}/adjust', [InventoryController::class, 'adjust'])->name('inventory.items.adjust');
        Route::post('/inventory/items/{item}/issue', [InventoryController::class, 'issueStore'])->name('inventory.items.issue');
        Route::post('/inventory/issues/{issue}/return', [InventoryController::class, 'issueReturn'])->name('inventory.issues.return');
        Route::post('/inventory/purchase-requests/{pr}/review', [InventoryController::class, 'purchaseRequestReview'])->name('inventory.purchase-requests.review');
        Route::post('/inventory/purchase-orders/{order}/receive', [InventoryController::class, 'purchaseOrderReceive'])->name('inventory.purchase-orders.receive');
        Route::post('/inventory/purchase-orders/{order}/status', [InventoryController::class, 'purchaseOrderStatus'])->name('inventory.purchase-orders.status');
        Route::post('/inventory/assets/{asset}/allocate', [InventoryController::class, 'assetAllocate'])->name('inventory.assets.allocate');
        Route::post('/inventory/assets/allocations/{allocation}/return', [InventoryController::class, 'assetReturn'])->name('inventory.assets.return');
        Route::post('/inventory/assets/{asset}/maintenance', [InventoryController::class, 'assetMaintenanceStore'])->name('inventory.assets.maintenance');
    });

    // --- Phase 5: Certificates ---
    Route::middleware('permission:certificates.view')->group(function () {
        Route::get('/certificates', [CertificateController::class, 'index'])->name('certificates.index');
        Route::get('/certificates/templates', [CertificateController::class, 'templates'])->name('certificates.templates');
        Route::get('/certificates/{certificate}', [CertificateController::class, 'show'])->name('certificates.show');
        Route::get('/certificates/{certificate}/pdf', [CertificateController::class, 'pdf'])->name('certificates.pdf');
    });
    Route::middleware('permission:certificates.create')->group(function () {
        Route::post('/certificates', [CertificateController::class, 'store'])->name('certificates.store');
    });
    Route::middleware('permission:certificates.manage')->group(function () {
        Route::post('/certificates/templates', [CertificateController::class, 'templateStore'])->name('certificates.templates.store');
        Route::post('/certificates/{certificate}/revoke', [CertificateController::class, 'revoke'])->name('certificates.revoke');
    });

    Route::get('/placeholder/{module}', [PlaceholderController::class, 'show'])->name('placeholder.show');
});
